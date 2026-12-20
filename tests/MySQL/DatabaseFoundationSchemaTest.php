<?php

namespace Tests\MySQL;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseFoundationSchemaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $driver = DB::connection()->getDriverName();
        $database = DB::connection()->getDatabaseName();

        if ($driver !== 'mysql' || $database !== 'ldr_travels_test') {
            $this->fail("Safety abort: expected mysql/ldr_travels_test, got {$driver}/{$database}");
        }
    }

    public function test_all_18_new_tables_exist_without_passenger_notes_or_email_otps(): void
    {
        $expectedTables = [
            'bus_owners',
            'routes',
            'travel_agents',
            'other_offices',
            'supply_items',
            'office_expense_categories',
            'buses',
            'office_expenses',
            'daily_bus_supplies',
            'bookings',
            'owner_vouchers',
            'booking_seats',
            'booking_payments',
            'customer_credits',
            'owner_voucher_bookings',
            'owner_payments',
            'other_office_payments',
            'booking_deletion_logs',
            'cities',
        ];

        foreach ($expectedTables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing approved table: {$table}");
        }

        $this->assertFalse(Schema::hasColumn('bookings', 'passenger_notes'), 'passenger_notes must not exist (PDR-06)');
        $this->assertFalse(Schema::hasTable('email_otps'), 'ldr_travels_test should match active migrations without email_otps');
    }

    public function test_seeders_are_idempotent_and_do_not_overwrite_existing_rates(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->assertSame(3, DB::table('roles')->count());
        $this->assertSame(2, DB::table('supply_items')->count());
        $this->assertSame(8, DB::table('office_expense_categories')->count());
        $this->assertSame(52, DB::table('cities')->count());
        $this->assertSame(48, DB::table('travel_agents')->count());
        $this->assertSame(48, DB::table('other_offices')->count());
        $this->assertTrue(DB::table('cities')->where('name', 'CHERAI (RAJSTHAN)')->exists());
        $this->assertTrue(DB::table('cities')->where('name', 'MEHSANA (GUJARAT)')->exists());
        $this->assertTrue(DB::table('travel_agents')->where('name', 'APEX CHANDRA TRAVELS')->exists());
        $this->assertTrue(DB::table('other_offices')->where('office_name', 'APEX CHANDRA TRAVELS')->exists());
        $this->assertTrue(DB::table('travel_agents')->where('name', 'Jeetu bhai Laxmi')->exists());
        $this->assertTrue(DB::table('other_offices')->where('office_name', 'Jeetu bhai Laxmi')->exists());

        // Case-insensitive duplicate city insert rejected by uq_cities_name
        $this->assertQueryFails(fn () => DB::table('cities')->insert([
            'name' => 'jodhpur',
            'is_active' => true,
        ]), 'Case-insensitive duplicate city must violate uq_cities_name');

        // Simulate custom rate change; re-running seeder must preserve it without duplicating
        DB::table('supply_items')->where('code', 'bedsheet_set')->update(['default_rate' => '450.00']);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(3, DB::table('roles')->count());
        $this->assertSame(2, DB::table('supply_items')->count());
        $this->assertSame(8, DB::table('office_expense_categories')->count());
        $this->assertSame(52, DB::table('cities')->count());
        $this->assertSame(48, DB::table('travel_agents')->count());
        $this->assertSame(48, DB::table('other_offices')->count());
        $this->assertSame('450.00', DB::table('supply_items')->where('code', 'bedsheet_set')->value('default_rate'));
    }

    public function test_composite_fk_parent_consistency_and_seat_uniqueness_work_on_mysql(): void
    {
        $user = $this->createAdminUser();
        [$ownerId, $busId, $route1Id, $route2Id] = $this->createBaseMasters();

        $bookingId = $this->insertSampleBooking($user->id, $busId, $route1Id, $ownerId, 'BK-0001');

        // Valid seat insertion matching parent booking scope
        DB::table('booking_seats')->insert([
            'booking_id' => $bookingId,
            'bus_id' => $busId,
            'travel_date' => '2026-12-25',
            'route_id' => $route1Id,
            'seat_number' => 'S1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Duplicate (bus_id, travel_date, route_id, seat_number) rejected by uq_booking_seats_slot
        $booking2Id = $this->insertSampleBooking($user->id, $busId, $route1Id, $ownerId, 'BK-0002');
        $this->assertQueryFails(fn () => DB::table('booking_seats')->insert([
            'booking_id' => $booking2Id,
            'bus_id' => $busId,
            'travel_date' => '2026-12-25',
            'route_id' => $route1Id,
            'seat_number' => 'S1',
        ]), 'Duplicate seat slot should violate uq_booking_seats_slot');

        // Mismatched route_id rejected by 4-col composite FK fk_booking_seats_parent_scope
        $this->assertQueryFails(fn () => DB::table('booking_seats')->insert([
            'booking_id' => $booking2Id,
            'bus_id' => $busId,
            'travel_date' => '2026-12-25',
            'route_id' => $route2Id,
            'seat_number' => 'S2',
        ]), 'Child seat mismatching parent route_id must fail composite FK fk_booking_seats_parent_scope');

        // Parent update cascades cleanly to child booking_seats
        DB::table('bookings')->where('id', $bookingId)->update(['travel_date' => '2026-12-26']);
        $this->assertSame('2026-12-26', DB::table('booking_seats')->where('booking_id', $bookingId)->value('travel_date'));
    }

    public function test_unique_constraints_and_fk_delete_policies_are_enforced_by_mysql(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = $this->createAdminUser();
        [$ownerId, $busId, $route1Id, $route2Id] = $this->createBaseMasters();

        // Duplicate bus_number rejected
        $this->assertQueryFails(fn () => DB::table('buses')->insert([
            'owner_id' => $ownerId,
            'bus_number' => 'RJ-19-PA-0001',
            'is_active' => true,
        ]), 'Duplicate bus_number must violate uq_buses_bus_number');

        // Directional route uniqueness (reverse allowed, case-insensitive duplicate rejected)
        $this->assertQueryFails(fn () => DB::table('routes')->insert([
            'route_name' => 'jodhpur - jaipur',
            'origin_city' => 'jodhpur',
            'destination_city' => 'jaipur',
            'is_active' => true,
        ]), 'Case-insensitive duplicate route must violate uq_routes_origin_dest');

        $bookingId = $this->insertSampleBooking($user->id, $busId, $route1Id, $ownerId, 'BK-0003');
        $bedsheetId = DB::table('supply_items')->where('code', 'bedsheet_set')->value('id');

        // Daily supply max 1 per bus/date/item
        DB::table('daily_bus_supplies')->insert([
            'issue_date' => '2026-12-25',
            'bus_id' => $busId,
            'owner_id' => $ownerId,
            'supply_item_id' => $bedsheetId,
            'bus_number_snapshot' => 'RJ-19-PA-0001',
            'owner_name_snapshot' => 'Owner One',
            'supply_item_name_snapshot' => 'Bedsheet Set',
            'quantity' => 1,
            'applied_rate' => '400.00',
            'total_amount' => '400.00',
            'issued_by' => $user->id,
        ]);
        $this->assertQueryFails(fn () => DB::table('daily_bus_supplies')->insert([
            'issue_date' => '2026-12-25',
            'bus_id' => $busId,
            'owner_id' => $ownerId,
            'supply_item_id' => $bedsheetId,
            'bus_number_snapshot' => 'RJ-19-PA-0001',
            'owner_name_snapshot' => 'Owner One',
            'supply_item_name_snapshot' => 'Bedsheet Set',
            'quantity' => 1,
            'applied_rate' => '400.00',
            'total_amount' => '400.00',
            'issued_by' => $user->id,
        ]), 'Duplicate bus/date/supply must violate uq_daily_bus_supplies_slot');

        // Voucher link restricts deleting booking; customer_credit sets source_booking_id NULL
        $voucherId = DB::table('owner_vouchers')->insertGetId([
            'voucher_number' => 'VCH-0001',
            'bus_id' => $busId,
            'owner_id' => $ownerId,
            'period_type' => 'last_7_days',
            'period_start_date' => '2026-12-19',
            'period_end_date' => '2026-12-25',
            'bus_number_snapshot' => 'RJ-19-PA-0001',
            'owner_name_snapshot' => 'Owner One',
            'issue_date' => '2026-12-26',
            'created_by' => $user->id,
        ]);

        // Duplicate voucher period rejected
        $this->assertQueryFails(fn () => DB::table('owner_vouchers')->insert([
            'voucher_number' => 'VCH-0002',
            'bus_id' => $busId,
            'owner_id' => $ownerId,
            'period_type' => 'custom',
            'period_start_date' => '2026-12-19',
            'period_end_date' => '2026-12-25',
            'bus_number_snapshot' => 'RJ-19-PA-0001',
            'owner_name_snapshot' => 'Owner One',
            'issue_date' => '2026-12-26',
            'created_by' => $user->id,
        ]), 'Duplicate voucher period must violate uq_owner_vouchers_bus_period');

        DB::table('owner_voucher_bookings')->insert([
            'owner_voucher_id' => $voucherId,
            'booking_id' => $bookingId,
            'booking_reference_snapshot' => 'BK-0003',
            'travel_date_snapshot' => '2026-12-25',
            'route_id_snapshot' => $route1Id,
            'number_of_seats_snapshot' => 1,
            'gross_fare_snapshot' => '1000.00',
            'ldr_commission_snapshot' => '100.00',
            'agent_commission_snapshot' => '0.00',
            'net_owner_payable_snapshot' => '900.00',
        ]);

        $this->assertQueryFails(
            fn () => DB::table('bookings')->where('id', $bookingId)->delete(),
            'Deleting booking linked to owner_voucher_bookings must fail ON DELETE RESTRICT'
        );

        // Remove voucher bridge link, keep customer credit via ON DELETE SET NULL
        $creditBookingId = $this->insertSampleBooking($user->id, $busId, $route2Id, $ownerId, 'BK-0004');
        $creditId = DB::table('customer_credits')->insertGetId([
            'credit_reference' => 'CRD-0001',
            'source_booking_id' => $creditBookingId,
            'source_booking_reference_snapshot' => 'BK-0004',
            'customer_name' => 'Ramesh',
            'customer_mobile' => '9876543210',
            'credit_date' => '2026-12-25',
            'credit_amount' => '200.00',
            'payment_mode' => 'cash',
            'collection_channel' => 'office_agency',
            'status' => 'unallocated',
            'admin_confirmed_by' => $user->id,
            'admin_confirmed_at' => now(),
        ]);

        DB::table('bookings')->where('id', $creditBookingId)->delete();
        $creditRow = DB::table('customer_credits')->where('id', $creditId)->first();
        $this->assertNotNull($creditRow);
        $this->assertNull($creditRow->source_booking_id);
        $this->assertSame('BK-0004', $creditRow->source_booking_reference_snapshot);
    }

    public function test_mysql_check_constraints_and_reversal_chain_rules_on_booking_payments(): void
    {
        $user = $this->createAdminUser();
        [$ownerId, $busId, $route1Id] = $this->createBaseMasters();
        $bookingId = $this->insertSampleBooking($user->id, $busId, $route1Id, $ownerId, 'BK-0005');

        // Zero amount rejected by chk_bp_amount_nonzero
        $this->assertQueryFails(fn () => DB::table('booking_payments')->insert([
            'payment_reference' => 'PAY-ZERO',
            'booking_id' => $bookingId,
            'entry_type' => 'payment',
            'payment_date' => '2026-12-25',
            'amount' => '0.00',
            'payment_mode' => 'cash',
            'collection_channel' => 'office_agency',
            'recorded_by' => $user->id,
        ]), 'Zero amount must violate chk_bp_amount_nonzero');

        // Negative amount on entry_type = payment rejected by chk_bp_entry_semantics
        $this->assertQueryFails(fn () => DB::table('booking_payments')->insert([
            'payment_reference' => 'PAY-NEG',
            'booking_id' => $bookingId,
            'entry_type' => 'payment',
            'payment_date' => '2026-12-25',
            'amount' => '-100.00',
            'payment_mode' => 'cash',
            'collection_channel' => 'office_agency',
            'recorded_by' => $user->id,
        ]), 'Negative payment must violate chk_bp_entry_semantics');

        // Reversal with positive amount rejected
        $rootId = DB::table('booking_payments')->insertGetId([
            'payment_reference' => 'PAY-0001',
            'booking_id' => $bookingId,
            'entry_type' => 'payment',
            'payment_date' => '2026-12-25',
            'amount' => '1000.00',
            'payment_mode' => 'cash',
            'collection_channel' => 'office_agency',
            'recorded_by' => $user->id,
        ]);

        $this->assertQueryFails(fn () => DB::table('booking_payments')->insert([
            'payment_reference' => 'PAY-REV-BAD',
            'booking_id' => $bookingId,
            'entry_type' => 'reversal',
            'reversed_payment_id' => $rootId,
            'root_payment_id' => $rootId,
            'original_payment_reference_snapshot' => 'PAY-0001',
            'payment_date' => '2026-12-25',
            'amount' => '1000.00',
            'payment_mode' => 'cash',
            'collection_channel' => 'office_agency',
            'correction_reason' => 'Invalid sign',
            'recorded_by' => $user->id,
        ]), 'Positive reversal must violate chk_bp_entry_semantics');

        // Valid reversal + replacement chain
        $reversalId = DB::table('booking_payments')->insertGetId([
            'payment_reference' => 'PAY-0002',
            'booking_id' => $bookingId,
            'entry_type' => 'reversal',
            'reversed_payment_id' => $rootId,
            'root_payment_id' => $rootId,
            'original_payment_reference_snapshot' => 'PAY-0001',
            'payment_date' => '2026-12-25',
            'amount' => '-1000.00',
            'payment_mode' => 'cash',
            'collection_channel' => 'office_agency',
            'correction_reason' => 'Wrong amount entered',
            'recorded_by' => $user->id,
        ]);

        // Second reversal of same row rejected by uq_bp_reversed_payment
        $this->assertQueryFails(fn () => DB::table('booking_payments')->insert([
            'payment_reference' => 'PAY-0002B',
            'booking_id' => $bookingId,
            'entry_type' => 'reversal',
            'reversed_payment_id' => $rootId,
            'root_payment_id' => $rootId,
            'original_payment_reference_snapshot' => 'PAY-0001',
            'payment_date' => '2026-12-25',
            'amount' => '-1000.00',
            'payment_mode' => 'cash',
            'collection_channel' => 'office_agency',
            'correction_reason' => 'Double reversal blocked',
            'recorded_by' => $user->id,
        ]), 'Reversing same payment twice must violate uq_bp_reversed_payment');

        // Valid replacement
        $replacementId = DB::table('booking_payments')->insertGetId([
            'payment_reference' => 'PAY-0003',
            'booking_id' => $bookingId,
            'entry_type' => 'replacement',
            'replacement_for_reversal_id' => $reversalId,
            'root_payment_id' => $rootId,
            'original_payment_reference_snapshot' => 'PAY-0001',
            'payment_date' => '2026-12-25',
            'amount' => '900.00',
            'payment_mode' => 'upi',
            'upi_provider' => 'gpay',
            'collection_channel' => 'office_agency',
            'correction_reason' => 'Corrected collection',
            'recorded_by' => $user->id,
        ]);

        // Effective net total = 1000 - 1000 + 900 = 900.00
        $net = DB::table('booking_payments')->where('booking_id', $bookingId)->sum('amount');
        $this->assertSame('900.00', number_format((float) $net, 2, '.', ''));

        // Self-FK ON DELETE RESTRICT prevents deleting root before reversal/replacement
        $this->assertQueryFails(
            fn () => DB::table('booking_payments')->where('id', $rootId)->delete(),
            'Deleting root payment before chain children must fail ON DELETE RESTRICT'
        );

        // Reverse dependency delete succeeds cleanly: replacement -> reversal -> payment
        DB::table('booking_payments')->where('id', $replacementId)->delete();
        DB::table('booking_payments')->where('id', $reversalId)->delete();
        DB::table('booking_payments')->where('id', $rootId)->delete();
        $this->assertSame(0, DB::table('booking_payments')->where('booking_id', $bookingId)->count());
    }

    private function createAdminUser(): User
    {
        return User::create([
            'name' => 'Admin Test',
            'email' => 'admin.test@ldramawat.test',
            'password' => Hash::make('Secret123!'),
        ]);
    }

    private function createBaseMasters(): array
    {
        $ownerId = DB::table('bus_owners')->insertGetId([
            'name' => 'Owner One',
            'is_active' => true,
        ]);

        $busId = DB::table('buses')->insertGetId([
            'owner_id' => $ownerId,
            'bus_number' => 'RJ-19-PA-0001',
            'is_active' => true,
        ]);

        $route1Id = DB::table('routes')->insertGetId([
            'route_name' => 'Jodhpur – Jaipur',
            'origin_city' => 'Jodhpur',
            'destination_city' => 'Jaipur',
            'is_active' => true,
        ]);

        $route2Id = DB::table('routes')->insertGetId([
            'route_name' => 'Jaipur – Jodhpur',
            'origin_city' => 'Jaipur',
            'destination_city' => 'Jodhpur',
            'is_active' => true,
        ]);

        return [$ownerId, $busId, $route1Id, $route2Id];
    }

    private function insertSampleBooking(int $userId, int $busId, int $routeId, int $ownerId, string $ref): int
    {
        return DB::table('bookings')->insertGetId([
            'booking_reference' => $ref,
            'booking_type' => 'direct_office',
            'travel_date' => '2026-12-25',
            'bus_id' => $busId,
            'route_id' => $routeId,
            'owner_id' => $ownerId,
            'customer_name' => 'Ramesh',
            'customer_mobile' => '9876543210',
            'number_of_seats' => 1,
            'seat_numbers_summary' => 'S1',
            'fare_per_seat' => '1000.00',
            'total_fare' => '1000.00',
            'bus_number_snapshot' => 'RJ-19-PA-0001',
            'owner_name_snapshot' => 'Owner One',
            'route_name_snapshot' => 'Jodhpur – Jaipur',
            'ldr_commission_rate' => '10.00',
            'ldr_commission_amount' => '100.00',
            'agent_commission_rate' => '0.00',
            'agent_commission_amount' => '0.00',
            'other_office_share_rate' => '0.00',
            'other_office_share_amount' => '0.00',
            'owner_payable_before_supplies' => '900.00',
            'created_by' => $userId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function assertQueryFails(callable $fn, string $message): void
    {
        $failed = false;
        try {
            $fn();
        } catch (QueryException) {
            $failed = true;
        }
        $this->assertTrue($failed, $message);
    }
}
