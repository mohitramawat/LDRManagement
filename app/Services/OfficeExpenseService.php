<?php

namespace App\Services;

use App\Enums\BookingPaymentMode;
use App\Models\OfficeExpense;
use App\Models\OfficeExpenseCategory;
use App\Models\User;
use App\Services\Support\MonetaryCalculator;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class OfficeExpenseService
{
    public function create(array $data, User $actor): OfficeExpense
    {
        return DB::transaction(function () use ($data, $actor): OfficeExpense {
            $category = OfficeExpenseCategory::findOrFail((int) ($data['category_id'] ?? 0));
            if (! $category->is_active) {
                throw new DomainException("Expense category [{$category->name}] is inactive.");
            }

            $description = trim((string) ($data['description'] ?? ''));
            if ($description === '') {
                throw new InvalidArgumentException('Expense description is required.');
            }

            $amount = MonetaryCalculator::normalize($data['amount'] ?? '0');
            if (! MonetaryCalculator::isPositive($amount)) {
                throw new InvalidArgumentException('Expense amount must be greater than zero.');
            }

            $expenseDate = $this->normalizeDate($data['expense_date'] ?? null);
            $paymentMode = $this->normalizePaymentMode($data['payment_mode'] ?? null);

            return OfficeExpense::create([
                'expense_date' => $expenseDate,
                'category_id' => $category->id,
                'category_name_snapshot' => $category->name,
                'description' => $description,
                'amount' => $amount,
                'payment_mode' => $paymentMode,
                'paid_to' => $data['paid_to'] ?? null,
                'receipt_path' => $data['receipt_path'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
            ]);
        });
    }

    public function update(int $expenseId, array $data, User $actor): OfficeExpense
    {
        $this->assertAdmin($actor, 'Only Admin can edit office expenses.');

        return DB::transaction(function () use ($expenseId, $data, $actor): OfficeExpense {
            $expense = OfficeExpense::query()->lockForUpdate()->findOrFail($expenseId);

            $category = array_key_exists('category_id', $data)
                ? OfficeExpenseCategory::findOrFail((int) $data['category_id'])
                : OfficeExpenseCategory::findOrFail($expense->category_id);

            $description = trim((string) ($data['description'] ?? $expense->description));
            if ($description === '') {
                throw new InvalidArgumentException('Expense description is required.');
            }

            $amount = array_key_exists('amount', $data)
                ? MonetaryCalculator::normalize($data['amount'])
                : MonetaryCalculator::normalize($expense->amount);
            if (! MonetaryCalculator::isPositive($amount)) {
                throw new InvalidArgumentException('Expense amount must be greater than zero.');
            }

            $expenseDate = array_key_exists('expense_date', $data)
                ? $this->normalizeDate($data['expense_date'])
                : $expense->expense_date->format('Y-m-d');

            $paymentMode = array_key_exists('payment_mode', $data)
                ? $this->normalizePaymentMode($data['payment_mode'])
                : $expense->payment_mode;

            $expense->update([
                'expense_date' => $expenseDate,
                'category_id' => $category->id,
                'category_name_snapshot' => $category->name,
                'description' => $description,
                'amount' => $amount,
                'payment_mode' => $paymentMode,
                'paid_to' => array_key_exists('paid_to', $data) ? $data['paid_to'] : $expense->paid_to,
                'receipt_path' => array_key_exists('receipt_path', $data) ? $data['receipt_path'] : $expense->receipt_path,
                'notes' => array_key_exists('notes', $data) ? $data['notes'] : $expense->notes,
                'updated_by' => $actor->id,
            ]);

            return $expense->fresh('category');
        });
    }

    public function delete(int $expenseId, User $actor): bool
    {
        $this->assertAdmin($actor, 'Only Admin can delete office expenses.');

        return DB::transaction(function () use ($expenseId): bool {
            $expense = OfficeExpense::query()->lockForUpdate()->findOrFail($expenseId);

            return (bool) $expense->delete();
        });
    }

    /**
     * Aggregate monthly expenses strictly by Expense Date reporting month (DEC-E02).
     *
     * @return array<string, mixed>
     */
    public function getMonthlySummary(int $year, int $month): array
    {
        $monthStart = Carbon::createFromDate($year, $month, 1)->startOfMonth()->format('Y-m-d');
        $monthEnd = Carbon::createFromDate($year, $month, 1)->endOfMonth()->format('Y-m-d');

        $expenses = OfficeExpense::query()
            ->whereDate('expense_date', '>=', $monthStart)
            ->whereDate('expense_date', '<=', $monthEnd)
            ->get(['category_id', 'category_name_snapshot', 'amount']);

        $total = '0.00';
        $byCategory = [];

        foreach ($expenses as $expense) {
            $total = MonetaryCalculator::add($total, $expense->amount);
            $key = $expense->category_name_snapshot;
            $byCategory[$key] = MonetaryCalculator::add($byCategory[$key] ?? '0.00', $expense->amount);
        }

        return [
            'year' => $year,
            'month' => $month,
            'period_start' => $monthStart,
            'period_end' => $monthEnd,
            'total_expenses' => $total,
            'by_category' => $byCategory,
        ];
    }

    private function normalizePaymentMode(BookingPaymentMode|string|null $mode): BookingPaymentMode
    {
        if ($mode instanceof BookingPaymentMode) {
            return $mode;
        }
        if (is_string($mode)) {
            $resolved = BookingPaymentMode::tryFrom(trim($mode));
            if ($resolved !== null) {
                return $resolved;
            }
        }

        throw new InvalidArgumentException('Invalid expense payment mode.');
    }

    private function normalizeDate(mixed $date): string
    {
        $value = trim((string) $date);
        if ($value === '' || strtotime($value) === false) {
            throw new InvalidArgumentException('Expense date must be a valid calendar date.');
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
