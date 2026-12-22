<?php

namespace Tests\Feature;

use App\Enums\BookingType;
use App\Enums\OwnerVoucherPeriod;
use App\Models\Bus;
use App\Models\BusOwner;
use App\Models\City;
use App\Models\OtherOffice;
use App\Models\Route as TravelRoute;
use App\Models\TravelAgent;
use App\Models\User;
use App\Services\BookingService;
use App\Services\OwnerVoucherService;
use Database\Seeders\CitySeeder;
use Database\Seeders\OfficeExpenseCategorySeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SupplyItemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Task05AdminPanelUiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleSeeder::class,
            SupplyItemSeeder::class,
            OfficeExpenseCategorySeeder::class,
            CitySeeder::class,
        ]);

        $this->admin = User::factory()->create(['name' => 'Mohit Ramawat']);
        $this->admin->assignRole('Admin');
    }

    public function test_public_website_remains_unchanged_and_unauthorized_admin_ui_is_blocked(): void
    {
        $this->get('/')->assertOk();
        $this->get('/about')->assertOk();
        $this->get('/contact')->assertOk();

        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->get('/admin/bookings/create')->assertRedirect('/login');

        $staff = User::factory()->create();
        $staff->assignRole('Booking Staff');
        $this->actingAs($staff)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($staff)->get('/admin/cities')->assertForbidden();
        $this->actingAs($staff)->get('/admin/bookings')->assertForbidden();
    }

    public function test_all_admin_panel_blade_screens_render_cleanly_with_real_database_data(): void
    {
        $owner = BusOwner::create(['name' => 'Ramawat Owner', 'phone' => '9829000011', 'is_active' => true]);
        $bus = Bus::create(['owner_id' => $owner->id, 'bus_number' => 'RJ-19-PA-8801', 'is_active' => true]);
        $agent = TravelAgent::create(['name' => 'Jodhpur Agent', 'is_active' => true]);
        $office = OtherOffice::create(['office_name' => 'Jaipur Counter', 'is_active' => true, 'is_settled' => false]);

        $jodhpur = City::where('name', 'JODHPUR')->firstOrFail();
        $jaipur = City::where('name', 'JAIPUR')->firstOrFail();

        TravelRoute::create([
            'route_name' => 'JODHPUR - JAIPUR',
            'origin_city' => 'JODHPUR',
            'destination_city' => 'JAIPUR',
            'is_active' => true,
        ]);

        $booking = app(BookingService::class)->create([
            'booking_type' => BookingType::DirectOffice->value,
            'bus_id' => $bus->id,
            'from_city_id' => $jodhpur->id,
            'to_city_id' => $jaipur->id,
            'travel_date' => date('Y-m-d'),
            'customer_name' => 'Riya Sharma',
            'customer_mobile' => '9829011122',
            'number_of_seats' => 2,
            'seat_numbers' => ['L1', 'L2'],
            'fare_per_seat' => '1000.00',
        ], $this->admin);

        $voucher = app(OwnerVoucherService::class)->createDraft([
            'bus_id' => $bus->id,
            'period_type' => OwnerVoucherPeriod::Last7Days->value,
        ], $this->admin);

        $this->actingAs($this->admin);

        // Overview & Master Management
        $this->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Welcome Back, Mohit Ramawat!')
            ->assertSee('Booking Analytics')
            ->assertSee('Riya Sharma');

        $this->get('/admin/cities')->assertOk()->assertSee('City Master List')->assertSee('AHMEDABAD');
        $this->get('/admin/buses')->assertOk()->assertSee('RJ-19-PA-8801');
        $this->get("/admin/buses/{$bus->id}")->assertOk()->assertSee('RJ-19-PA-8801');
        $this->get('/admin/bus-owners')->assertOk()->assertSee('Ramawat Owner');
        $this->get("/admin/bus-owners/{$owner->id}")->assertOk()->assertSee('Ramawat Owner');
        $this->get('/admin/routes')->assertOk()->assertSee('JODHPUR - JAIPUR');
        $this->get('/admin/travel-agents')->assertOk()->assertSee('Jodhpur Agent');
        $this->get('/admin/other-offices')->assertOk()->assertSee('Jaipur Counter');

        // Bookings & Operations
        $this->get('/admin/bookings')->assertOk()->assertSee($booking->booking_reference);
        $this->get('/admin/bookings/create')
            ->assertOk()
            ->assertSee('Create Manual Booking')
            ->assertSee('PHALODI')
            ->assertSee('DEHRADUN')
            ->assertDontSee('passenger_notes');
        $this->get("/admin/bookings/{$booking->id}")->assertOk()->assertSee($booking->booking_reference);
        $this->get("/admin/bookings/{$booking->id}/edit")->assertOk()->assertSee($booking->customer_name);
        $this->get('/admin/bookings/deletion-logs')->assertOk();
        $this->get('/admin/daily-supplies')->assertOk();

        // Finance & Reports
        $this->get('/admin/booking-payments')->assertOk();
        $this->get('/admin/owner-ledgers')->assertOk()->assertSee('Ramawat Owner');
        $this->get("/admin/owner-ledgers/{$owner->id}")->assertOk()->assertSee('Ramawat Owner');
        $this->get('/admin/owner-vouchers')->assertOk()->assertSee($voucher->voucher_number);
        $this->get("/admin/owner-vouchers/{$voucher->id}")->assertOk()->assertSee('Owner-Facing Voucher View');
        $this->get('/admin/owner-payments')->assertOk();
        $this->get('/admin/other-office-ledgers')->assertOk()->assertSee('Jaipur Counter');
        $this->get("/admin/other-office-ledgers/{$office->id}")->assertOk()->assertSee('Jaipur Counter');
        $this->get('/admin/other-office-payments')->assertOk();
        $this->get('/admin/customer-credits')->assertOk();
        $this->get('/admin/office-expenses')->assertOk();
        $this->get('/admin/reports')->assertOk()->assertSee('Reports')->assertSee('Monthly PDF');
    }

    public function test_html_form_crud_and_multi_seat_booking_via_city_master_work_end_to_end(): void
    {
        $this->actingAs($this->admin);

        // City Master HTML form Add & Edit
        $this->from('/admin/cities')
            ->post('/admin/cities', ['name' => 'BIKANER', 'is_active' => '1'])
            ->assertRedirect('/admin/cities')
            ->assertSessionHas('status');

        $bikaner = City::where('name', 'BIKANER')->firstOrFail();
        $this->from('/admin/cities')
            ->patch("/admin/cities/{$bikaner->id}", ['is_active' => '0'])
            ->assertRedirect('/admin/cities');
        $this->assertFalse($bikaner->fresh()->is_active);

        // Owner & Bus HTML forms
        $this->from('/admin/bus-owners')
            ->post('/admin/bus-owners', ['name' => 'Shree Owner', 'is_active' => '1'])
            ->assertRedirect('/admin/bus-owners');
        $owner = BusOwner::where('name', 'Shree Owner')->firstOrFail();

        $this->from('/admin/buses')
            ->post('/admin/buses', ['owner_id' => $owner->id, 'bus_number' => 'RJ-14-UI-4040', 'is_active' => '1'])
            ->assertRedirect('/admin/buses');
        $bus = Bus::where('bus_number', 'RJ-14-UI-4040')->firstOrFail();

        // Validation error test on Booking form (passenger_notes forbidden & missing bus_id)
        $jodhpur = City::where('name', 'JODHPUR')->firstOrFail();
        $jaipur = City::where('name', 'JAIPUR')->firstOrFail();

        $this->from('/admin/bookings/create')
            ->post('/admin/bookings', [
                'booking_type' => 'direct_office',
                'from_city_id' => $jodhpur->id,
                'to_city_id' => $jodhpur->id,
                'travel_date' => '2026-12-25',
                'customer_name' => 'Validation Test',
                'customer_mobile' => '9829098290',
                'passenger_notes' => 'disallowed',
                'number_of_seats' => 1,
                'seat_numbers' => ['L1'],
                'fare_per_seat' => 500,
            ])
            ->assertRedirect('/admin/bookings/create')
            ->assertSessionHasErrors(['bus_id', 'to_city_id', 'passenger_notes']);

        // Valid multi-seat Booking HTML form submission
        $bookingResponse = $this->from('/admin/bookings/create')
            ->post('/admin/bookings', [
                'booking_type' => 'direct_office',
                'bus_id' => $bus->id,
                'from_city_id' => $jodhpur->id,
                'to_city_id' => $jaipur->id,
                'travel_date' => '2026-12-25',
                'customer_name' => 'Aman Singh',
                'customer_mobile' => '9829055566',
                'number_of_seats' => 3,
                'seat_numbers' => ['L1', 'L2', 'U1'],
                'fare_per_seat' => '900.00',
            ]);

        $created = \App\Models\Booking::where('customer_name', 'Aman Singh')->firstOrFail();
        $bookingResponse->assertRedirect(route('admin.bookings.show', $created));
        $this->assertSame('2700.00', $created->total_fare);
        $this->assertCount(3, $created->seats);

        // Validation rejects 'none' (no Due option) and mismatched Partial split
        $this->from('/admin/bookings/create')
            ->post('/admin/bookings', [
                'booking_type' => 'direct_office',
                'bus_id' => $bus->id,
                'from_city_id' => $jodhpur->id,
                'to_city_id' => $jaipur->id,
                'travel_date' => '2026-12-26',
                'customer_name' => 'No Due Allowed',
                'customer_mobile' => '9829077788',
                'number_of_seats' => 2,
                'seat_numbers' => ['1', '2'],
                'fare_per_seat' => '1000.00',
                'payment_option' => 'none',
            ])
            ->assertSessionHasErrors('payment_option');

        // Inline Partial Payment Option B (₹2,000 Direct Office: ₹1,000 Office + ₹1,000 Bus -> Commission ₹200, Office ₹1,000, Voucher Remaining ₹800)
        $this->from('/admin/bookings/create')
            ->post('/admin/bookings', [
                'booking_type' => 'direct_office',
                'bus_id' => $bus->id,
                'from_city_id' => $jodhpur->id,
                'to_city_id' => $jaipur->id,
                'travel_date' => '2026-12-26',
                'customer_name' => 'Partial Split Pax',
                'customer_mobile' => '9829077788',
                'number_of_seats' => 2,
                'seat_numbers' => ['1', '2'],
                'fare_per_seat' => '1000.00',
                'payment_option' => 'partial',
                'office_paid_amount' => '1000.00',
                'office_payment_mode' => 'cash',
                'bus_paid_amount' => '1000.00',
                'bus_payment_mode' => 'cash',
            ])
            ->assertRedirect();

        $partialBooking = \App\Models\Booking::where('customer_name', 'Partial Split Pax')->firstOrFail();
        $this->assertSame('200.00', $partialBooking->ldr_commission_amount);
        $this->assertSame('1800.00', $partialBooking->owner_payable_before_supplies);
        $paySummary = app(\App\Services\BookingPaymentService::class)->getBookingPaymentSummary($partialBooking->id);
        $this->assertSame('1000.00', $paySummary['office_collection']);
        $this->assertSame('1000.00', $paySummary['direct_owner_receipts']);
        $this->assertSame('0.00', $paySummary['remaining_outstanding']);

        // Other Office HTML submission without Bus Number & with Manual Route outside City Master
        $office = OtherOffice::create(['office_name' => 'Marwar Counter', 'is_active' => true]);
        $this->from('/admin/bookings/create')
            ->post('/admin/bookings', [
                'booking_type' => 'other_office',
                'other_office_id' => $office->id,
                'origin_city' => 'Phalodi Depot',
                'destination_city' => 'Delhi ISBT',
                'travel_date' => '2026-12-27',
                'customer_name' => 'Other Counter Pax',
                'customer_mobile' => '9829066655',
                'number_of_seats' => 1,
                'seat_numbers' => ['1'],
                'fare_per_seat' => '1500.00',
                'payment_option' => 'cash',
            ])
            ->assertRedirect();

        $otherCreated = \App\Models\Booking::where('customer_name', 'Other Counter Pax')->firstOrFail();
        $this->assertNull($otherCreated->bus_id);
        $this->assertNull($otherCreated->owner_id);
        $this->assertSame('Phalodi Depot – Delhi ISBT', $otherCreated->route_name_snapshot);
        $this->assertSame('150.00', $otherCreated->ldr_commission_amount);
        $this->assertSame('1350.00', $otherCreated->other_office_share_amount);
        $this->get('/admin/bookings')->assertOk()->assertSee('Marwar Counter');

        // Bus Supplements UI & toggle / both / all_given / reset_day actions
        $this->get('/admin/daily-supplies?issue_date=2026-12-26')
            ->assertOk()
            ->assertSee('Bus Supplements')
            ->assertDontSee('Bus Kit Entry')
            ->assertSee('RJ-14-UI-4040')
            ->assertSee('Both given together');

        $this->postJson('/admin/daily-supplies/kit-action', [
            'issue_date' => '2026-12-26',
            'action' => 'toggle_item',
            'bus_id' => $bus->id,
            'supply_item_code' => 'bedsheet_set',
        ])->assertOk()->assertJsonPath('kit_state.bed', 1)->assertJsonPath('kit_state.full', 0);

        $this->postJson('/admin/daily-supplies/kit-action', [
            'issue_date' => '2026-12-26',
            'action' => 'toggle_both',
            'bus_id' => $bus->id,
        ])->assertOk()->assertJsonPath('kit_state.full', 1)->assertJsonPath('kit_state.pct', 100);

        $this->postJson('/admin/daily-supplies/kit-action', [
            'issue_date' => '2026-12-26',
            'action' => 'reset_day',
        ])->assertOk()->assertJsonPath('kit_state.full', 0)->assertJsonPath('kit_state.pct', 0);

        $this->postJson('/admin/daily-supplies/kit-action', [
            'issue_date' => '2026-12-26',
            'action' => 'all_given',
        ])->assertOk()->assertJsonPath('kit_state.full', 1)->assertJsonPath('kit_state.pct', 100);

        // Linked bus & owner cannot be deleted; unused bus & owner delete cleanly
        $this->deleteJson(route('admin.buses.destroy', $bus))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['domain']);
        $this->deleteJson(route('admin.bus-owners.destroy', $owner))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['domain']);

        $tempOwner = \App\Models\BusOwner::create(['name' => 'Temp Owner', 'is_active' => true]);
        $tempBus = \App\Models\Bus::create(['owner_id' => $tempOwner->id, 'bus_number' => 'RJ-19-TMP-0001', 'is_active' => true]);

        $this->get('/admin/buses')->assertOk()->assertSee('Delete');
        $this->get('/admin/bus-owners')->assertOk()->assertSee('Delete');

        $this->delete(route('admin.buses.destroy', $tempBus))
            ->assertRedirect(route('admin.buses.index'));
        $this->assertDatabaseMissing('buses', ['id' => $tempBus->id]);

        $this->delete(route('admin.bus-owners.destroy', $tempOwner))
            ->assertRedirect(route('admin.bus-owners.index'));
        $this->assertDatabaseMissing('bus_owners', ['id' => $tempOwner->id]);
    }
}
