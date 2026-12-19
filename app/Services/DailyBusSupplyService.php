<?php

namespace App\Services;

use App\Enums\SupplyItemCode;
use App\Models\Bus;
use App\Models\DailyBusSupply;
use App\Models\OwnerVoucher;
use App\Models\SupplyItem;
use App\Models\User;
use App\Services\Support\MonetaryCalculator;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class DailyBusSupplyService
{
    /**
     * Issue a daily supply item (max 1 per bus per day per item) with historical rate snapshot.
     */
    public function issue(array $data, User $actor): DailyBusSupply
    {
        return DB::transaction(function () use ($data, $actor): DailyBusSupply {
            $issueDate = $this->normalizeDate($data['issue_date'] ?? null);
            $bus = Bus::with('owner')->findOrFail((int) ($data['bus_id'] ?? 0));
            if (! $bus->is_active) {
                throw new DomainException("Selected Bus [{$bus->bus_number}] is inactive.");
            }

            $supplyItem = $this->resolveSupplyItem($data);
            if (! $supplyItem->is_active) {
                throw new DomainException("Supply item [{$supplyItem->name}] is inactive.");
            }

            $quantity = (int) ($data['quantity'] ?? 1);
            if ($quantity < 1 || $quantity > $supplyItem->daily_limit) {
                throw new InvalidArgumentException("Quantity for {$supplyItem->name} must be between 1 and {$supplyItem->daily_limit} per bus per day.");
            }

            $exists = DailyBusSupply::query()
                ->where('bus_id', $bus->id)
                ->whereDate('issue_date', $issueDate)
                ->where('supply_item_id', $supplyItem->id)
                ->lockForUpdate()
                ->exists();

            if ($exists) {
                throw new DomainException("{$supplyItem->name} is already recorded for Bus [{$bus->bus_number}] on {$issueDate}.");
            }

            $appliedRate = array_key_exists('applied_rate', $data) && $data['applied_rate'] !== null
                ? MonetaryCalculator::normalize($data['applied_rate'])
                : MonetaryCalculator::normalize($supplyItem->default_rate);

            if (MonetaryCalculator::cmp($appliedRate, '0.00') < 0) {
                throw new InvalidArgumentException('Supply rate cannot be negative.');
            }

            $totalAmount = MonetaryCalculator::mul($quantity, $appliedRate);

            try {
                return DailyBusSupply::create([
                    'issue_date' => $issueDate,
                    'bus_id' => $bus->id,
                    'owner_id' => $bus->owner_id,
                    'supply_item_id' => $supplyItem->id,
                    'bus_number_snapshot' => $bus->bus_number,
                    'owner_name_snapshot' => $bus->owner->name,
                    'supply_item_name_snapshot' => $supplyItem->name,
                    'quantity' => $quantity,
                    'applied_rate' => $appliedRate,
                    'total_amount' => $totalAmount,
                    'notes' => $data['notes'] ?? null,
                    'issued_by' => $actor->id,
                ]);
            } catch (QueryException $exception) {
                if ((string) $exception->getCode() === '23000') {
                    throw new DomainException("{$supplyItem->name} is already recorded for Bus [{$bus->bus_number}] on {$issueDate}.", 0, $exception);
                }

                throw $exception;
            }
        });
    }

    /**
     * Convenience wrapper for Bus Kit Entry (Bedsheet / Water / Both given together).
     *
     * @param  array<int, SupplyItemCode|string>  $itemCodes
     * @return array<int, DailyBusSupply>
     */
    public function issueBatch(int $busId, string $issueDate, array $itemCodes, User $actor, ?string $notes = null): array
    {
        return DB::transaction(function () use ($busId, $issueDate, $itemCodes, $actor, $notes): array {
            $created = [];
            foreach ($itemCodes as $code) {
                $created[] = $this->issue([
                    'bus_id' => $busId,
                    'issue_date' => $issueDate,
                    'supply_item_code' => $code instanceof SupplyItemCode ? $code->value : $code,
                    'quantity' => 1,
                    'notes' => $notes,
                ], $actor);
            }

            return $created;
        });
    }

    /**
     * Admin-only supply edit anytime (DEC-SP01-SP04).
     * Updates live Owner Ledger immediately; preserves already-finalized voucher snapshots unchanged.
     *
     * @return array{supply: DailyBusSupply, affected_finalized_vouchers: Collection<int, OwnerVoucher>}
     */
    public function update(int $supplyId, array $data, User $actor): array
    {
        $this->assertAdmin($actor, 'Only Admin can edit daily bus supplies.');

        return DB::transaction(function () use ($supplyId, $data, $actor): array {
            $supply = DailyBusSupply::query()->with('supplyItem')->lockForUpdate()->findOrFail($supplyId);

            $quantity = array_key_exists('quantity', $data) ? (int) $data['quantity'] : (int) $supply->quantity;
            $limit = (int) $supply->supplyItem->daily_limit;
            if ($quantity < 1 || $quantity > $limit) {
                throw new InvalidArgumentException("Quantity must be between 1 and {$limit}.");
            }

            $appliedRate = array_key_exists('applied_rate', $data)
                ? MonetaryCalculator::normalize($data['applied_rate'])
                : MonetaryCalculator::normalize($supply->applied_rate);

            if (MonetaryCalculator::cmp($appliedRate, '0.00') < 0) {
                throw new InvalidArgumentException('Supply rate cannot be negative.');
            }

            $totalAmount = array_key_exists('total_amount', $data)
                ? MonetaryCalculator::normalize($data['total_amount'])
                : MonetaryCalculator::mul($quantity, $appliedRate);

            if (MonetaryCalculator::cmp($totalAmount, '0.00') < 0) {
                throw new InvalidArgumentException('Supply total amount cannot be negative.');
            }

            $supply->update([
                'quantity' => $quantity,
                'applied_rate' => $appliedRate,
                'total_amount' => $totalAmount,
                'notes' => array_key_exists('notes', $data) ? $data['notes'] : $supply->notes,
                'updated_by' => $actor->id,
            ]);

            $affectedVouchers = $this->findOverlappingFinalizedVouchers(
                $supply->bus_id,
                $supply->issue_date->format('Y-m-d')
            );

            return [
                'supply' => $supply->fresh(),
                'affected_finalized_vouchers' => $affectedVouchers,
            ];
        });
    }

    /**
     * Admin-only supply deletion anytime (DEC-SP01-SP04).
     * Never silently recalculates frozen finalized vouchers.
     *
     * @return array{deleted: bool, affected_finalized_vouchers: Collection<int, OwnerVoucher>}
     */
    public function delete(int $supplyId, User $actor): array
    {
        $this->assertAdmin($actor, 'Only Admin can delete daily bus supplies.');

        return DB::transaction(function () use ($supplyId): array {
            $supply = DailyBusSupply::query()->lockForUpdate()->findOrFail($supplyId);
            $affectedVouchers = $this->findOverlappingFinalizedVouchers(
                $supply->bus_id,
                $supply->issue_date->format('Y-m-d')
            );

            $supply->delete();

            return [
                'deleted' => true,
                'affected_finalized_vouchers' => $affectedVouchers,
            ];
        });
    }

    /**
     * @return Collection<int, OwnerVoucher>
     */
    private function findOverlappingFinalizedVouchers(int $busId, string $issueDate): Collection
    {
        return OwnerVoucher::query()
            ->where('bus_id', $busId)
            ->where('workflow_status', 'finalized')
            ->whereDate('period_start_date', '<=', $issueDate)
            ->whereDate('period_end_date', '>=', $issueDate)
            ->get();
    }

    private function resolveSupplyItem(array $data): SupplyItem
    {
        if (! empty($data['supply_item_id'])) {
            return SupplyItem::findOrFail((int) $data['supply_item_id']);
        }

        if (! empty($data['supply_item_code'])) {
            $code = $data['supply_item_code'] instanceof SupplyItemCode
                ? $data['supply_item_code']->value
                : trim((string) $data['supply_item_code']);

            return SupplyItem::where('code', $code)->firstOrFail();
        }

        throw new InvalidArgumentException('Supply item ID or code is required.');
    }

    private function normalizeDate(mixed $date): string
    {
        $value = trim((string) $date);
        if ($value === '' || strtotime($value) === false) {
            throw new InvalidArgumentException('Issue date must be a valid calendar date.');
        }

        return date('Y-m-d', strtotime($value));
    }

    private function assertAdmin(User $actor, string $message): void
    {
        if (! $actor->hasRole('Admin')) {
            throw new DomainException($message);
        }
    }
}
