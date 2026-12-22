<?php

use App\Http\Controllers\Admin\BookingController;
use App\Http\Controllers\Admin\BookingPaymentController;
use App\Http\Controllers\Admin\BusController;
use App\Http\Controllers\Admin\BusOwnerController;
use App\Http\Controllers\Admin\CityController;
use App\Http\Controllers\Admin\CustomerCreditController;
use App\Http\Controllers\Admin\DailyBusSupplyController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OfficeExpenseController;
use App\Http\Controllers\Admin\OtherOfficeController;
use App\Http\Controllers\Admin\OtherOfficeLedgerController;
use App\Http\Controllers\Admin\OtherOfficePaymentController;
use App\Http\Controllers\Admin\OwnerLedgerController;
use App\Http\Controllers\Admin\OwnerPaymentController;
use App\Http\Controllers\Admin\OwnerVoucherController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RouteController;
use App\Http\Controllers\Admin\TravelAgentController;
use App\Http\Controllers\Admin\WebsiteDataController;
use App\Http\Controllers\PublicWebsiteController;
use Illuminate\Support\Facades\Route;

// Public Website Routes (Preserved L.D. Ramawat Travels Website)
Route::view('/', 'public.home')->name('home');
Route::view('/about', 'public.about')->name('about');
Route::view('/contact', 'public.contact')->name('contact');
Route::post('/contact', [PublicWebsiteController::class, 'storeInquiry'])
    ->middleware('throttle:5,1')
    ->name('contact.store');
Route::post('/newsletter', [PublicWebsiteController::class, 'storeNewsletter'])
    ->middleware('throttle:5,1')
    ->name('newsletter.store');

// Private Management Portal Redirect
Route::middleware(['auth'])->group(function () {
    Route::redirect('/dashboard', '/admin/dashboard')->name('dashboard');
});

// Admin Portal Endpoints (Task 04: Single-Admin Authorization & Service Controllers)
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:Admin'])
    ->group(function () {
        Route::redirect('/', '/admin/dashboard')->name('index');
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Master Data
        Route::get('/bus-owners', [BusOwnerController::class, 'index'])->name('bus-owners.index');
        Route::post('/bus-owners', [BusOwnerController::class, 'store'])->name('bus-owners.store');
        Route::get('/bus-owners/{busOwner}', [BusOwnerController::class, 'show'])->name('bus-owners.show');
        Route::patch('/bus-owners/{busOwner}', [BusOwnerController::class, 'update'])->name('bus-owners.update');
        Route::delete('/bus-owners/{busOwner}', [BusOwnerController::class, 'destroy'])->name('bus-owners.destroy');

        Route::get('/buses', [BusController::class, 'index'])->name('buses.index');
        Route::post('/buses', [BusController::class, 'store'])->name('buses.store');
        Route::get('/buses/{bus}', [BusController::class, 'show'])->name('buses.show');
        Route::patch('/buses/{bus}', [BusController::class, 'update'])->name('buses.update');
        Route::delete('/buses/{bus}', [BusController::class, 'destroy'])->name('buses.destroy');

        Route::get('/cities', [CityController::class, 'index'])->name('cities.index');
        Route::post('/cities', [CityController::class, 'store'])->name('cities.store');
        Route::patch('/cities/{city}', [CityController::class, 'update'])->name('cities.update');

        Route::get('/routes', [RouteController::class, 'index'])->name('routes.index');
        Route::post('/routes', [RouteController::class, 'store'])->name('routes.store');
        Route::patch('/routes/{route}', [RouteController::class, 'update'])->name('routes.update');

        Route::get('/travel-agents', [TravelAgentController::class, 'index'])->name('travel-agents.index');
        Route::post('/travel-agents', [TravelAgentController::class, 'store'])->name('travel-agents.store');
        Route::patch('/travel-agents/{travelAgent}', [TravelAgentController::class, 'update'])->name('travel-agents.update');

        Route::get('/other-offices', [OtherOfficeController::class, 'index'])->name('other-offices.index');
        Route::post('/other-offices', [OtherOfficeController::class, 'store'])->name('other-offices.store');
        Route::patch('/other-offices/{otherOffice}', [OtherOfficeController::class, 'update'])->name('other-offices.update');

        // Bookings & Seats
        Route::get('/bookings/occupied-seats', [BookingController::class, 'occupiedSeats'])->name('bookings.occupied-seats');
        Route::get('/bookings/deletion-logs', [BookingController::class, 'deletionLogs'])->name('bookings.deletion-logs');
        Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
        Route::get('/bookings/create', [BookingController::class, 'create'])->name('bookings.create');
        Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');
        Route::get('/bookings/{booking}/edit', [BookingController::class, 'edit'])->name('bookings.edit');
        Route::get('/bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');
        Route::patch('/bookings/{booking}', [BookingController::class, 'update'])->name('bookings.update');
        Route::delete('/bookings/{booking}', [BookingController::class, 'destroy'])->name('bookings.destroy');

        // Booking Payments & Corrections
        Route::get('/booking-payments', [BookingPaymentController::class, 'allPayments'])->name('booking-payments.index');
        Route::get('/bookings/{booking}/payments', [BookingPaymentController::class, 'index'])->name('bookings.payments.index');
        Route::post('/bookings/{booking}/payments', [BookingPaymentController::class, 'store'])->name('bookings.payments.store');
        Route::patch('/booking-payments/{bookingPayment}', [BookingPaymentController::class, 'update'])->name('booking-payments.update');
        Route::post('/booking-payments/{bookingPayment}/reverse', [BookingPaymentController::class, 'reverse'])->name('booking-payments.reverse');

        // Customer Credits
        Route::get('/customer-credits', [CustomerCreditController::class, 'index'])->name('customer-credits.index');
        Route::post('/bookings/{booking}/customer-credits/confirm-excess', [CustomerCreditController::class, 'confirmExcess'])->name('customer-credits.confirm-excess');
        Route::patch('/customer-credits/{customerCredit}/resolve', [CustomerCreditController::class, 'resolve'])->name('customer-credits.resolve');

        // Daily Bus Supplies
        Route::get('/daily-supplies', [DailyBusSupplyController::class, 'index'])->name('daily-supplies.index');
        Route::post('/daily-supplies/kit-action', [DailyBusSupplyController::class, 'kitAction'])->name('daily-supplies.kit-action');
        Route::post('/daily-supplies', [DailyBusSupplyController::class, 'store'])->name('daily-supplies.store');
        Route::patch('/daily-supplies/{dailyBusSupply}', [DailyBusSupplyController::class, 'update'])->name('daily-supplies.update');
        Route::delete('/daily-supplies/{dailyBusSupply}', [DailyBusSupplyController::class, 'destroy'])->name('daily-supplies.destroy');

        // Owner Ledger, Vouchers & Payments
        Route::get('/owner-ledgers', [OwnerLedgerController::class, 'index'])->name('owner-ledgers.index');
        Route::get('/owner-ledgers/{busOwner}', [OwnerLedgerController::class, 'show'])->name('owner-ledgers.show');

        Route::post('/owner-vouchers/preview', [OwnerVoucherController::class, 'preview'])->name('owner-vouchers.preview');
        Route::get('/owner-vouchers', [OwnerVoucherController::class, 'index'])->name('owner-vouchers.index');
        Route::post('/owner-vouchers', [OwnerVoucherController::class, 'store'])->name('owner-vouchers.store');
        Route::get('/owner-vouchers/{ownerVoucher}', [OwnerVoucherController::class, 'show'])->name('owner-vouchers.show');
        Route::post('/owner-vouchers/{ownerVoucher}/finalize', [OwnerVoucherController::class, 'finalize'])->name('owner-vouchers.finalize');
        Route::post('/owner-vouchers/{ownerVoucher}/reopen', [OwnerVoucherController::class, 'reopen'])->name('owner-vouchers.reopen');
        Route::delete('/owner-vouchers/{ownerVoucher}', [OwnerVoucherController::class, 'destroy'])->name('owner-vouchers.destroy');
        Route::get('/owner-vouchers/{ownerVoucher}/pdf', [OwnerVoucherController::class, 'exportPdf'])->name('owner-vouchers.pdf');

        Route::get('/owner-payments', [OwnerPaymentController::class, 'index'])->name('owner-payments.index');
        Route::post('/owner-payments', [OwnerPaymentController::class, 'store'])->name('owner-payments.store');

        // Other Office Ledger & Payments
        Route::get('/other-office-ledgers', [OtherOfficeLedgerController::class, 'index'])->name('other-office-ledgers.index');
        Route::get('/other-office-ledgers/{otherOffice}', [OtherOfficeLedgerController::class, 'show'])->name('other-office-ledgers.show');
        Route::patch('/other-offices/{otherOffice}/settled', [OtherOfficeLedgerController::class, 'toggleSettled'])->name('other-offices.toggle-settled');

        Route::get('/other-office-payments', [OtherOfficePaymentController::class, 'index'])->name('other-office-payments.index');
        Route::post('/other-office-payments', [OtherOfficePaymentController::class, 'store'])->name('other-office-payments.store');

        // Office Expenses
        Route::get('/office-expenses/monthly-summary', [OfficeExpenseController::class, 'monthlySummary'])->name('office-expenses.monthly-summary');
        Route::get('/office-expenses', [OfficeExpenseController::class, 'index'])->name('office-expenses.index');
        Route::post('/office-expenses', [OfficeExpenseController::class, 'store'])->name('office-expenses.store');
        Route::patch('/office-expenses/{officeExpense}', [OfficeExpenseController::class, 'update'])->name('office-expenses.update');
        Route::delete('/office-expenses/{officeExpense}', [OfficeExpenseController::class, 'destroy'])->name('office-expenses.destroy');

        // Reports
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/monthly-office/pdf', [ReportController::class, 'exportMonthlyOfficePdf'])->name('reports.monthly-office.pdf');
        Route::get('/reports/other-office-individual/pdf', [ReportController::class, 'exportOtherOfficePdf'])->name('reports.other-office-individual.pdf');
        Route::get('/reports/bookings', [ReportController::class, 'bookings'])->name('reports.bookings');
        Route::get('/reports/collections', [ReportController::class, 'collections'])->name('reports.collections');
        Route::get('/reports/commissions', [ReportController::class, 'commissions'])->name('reports.commissions');
        Route::get('/reports/owner-settlements', [ReportController::class, 'ownerSettlements'])->name('reports.owner-settlements');
        Route::get('/reports/other-office-settlements', [ReportController::class, 'otherOfficeSettlements'])->name('reports.other-office-settlements');
        Route::get('/reports/supplies', [ReportController::class, 'supplies'])->name('reports.supplies');
        Route::get('/reports/expenses-net-income', [ReportController::class, 'expensesAndNetIncome'])->name('reports.expenses-net-income');

        // Public Website Data (Inquiries & Newsletter Subscribers)
        Route::get('/website-data', [WebsiteDataController::class, 'index'])->name('website-data.index');
        Route::patch('/website-data/inquiries/{inquiry}', [WebsiteDataController::class, 'updateInquiry'])->name('website-data.inquiries.update');
        Route::delete('/website-data/inquiries/{inquiry}', [WebsiteDataController::class, 'destroyInquiry'])->name('website-data.inquiries.destroy');
        Route::patch('/website-data/subscribers/{subscriber}/toggle', [WebsiteDataController::class, 'toggleSubscriber'])->name('website-data.subscribers.toggle');
        Route::delete('/website-data/subscribers/{subscriber}', [WebsiteDataController::class, 'destroySubscriber'])->name('website-data.subscribers.destroy');
        Route::get('/website-data/subscribers/export', [WebsiteDataController::class, 'exportSubscribersCsv'])->name('website-data.subscribers.export');
    });
