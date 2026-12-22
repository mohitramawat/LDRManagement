<?php

namespace App\Providers;

use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Bus;
use App\Models\BusOwner;
use App\Models\City;
use App\Models\CustomerCredit;
use App\Models\DailyBusSupply;
use App\Models\NewsletterSubscriber;
use App\Models\OfficeExpense;
use App\Models\OtherOffice;
use App\Models\OtherOfficePayment;
use App\Models\OwnerPayment;
use App\Models\OwnerVoucher;
use App\Models\PublicInquiry;
use App\Models\Route;
use App\Models\TravelAgent;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Booking::class, \App\Policies\BookingPolicy::class);
        Gate::policy(BookingPayment::class, \App\Policies\BookingPaymentPolicy::class);
        Gate::policy(Bus::class, \App\Policies\BusPolicy::class);
        Gate::policy(BusOwner::class, \App\Policies\BusOwnerPolicy::class);
        Gate::policy(Route::class, \App\Policies\RoutePolicy::class);
        Gate::policy(City::class, \App\Policies\CityPolicy::class);
        Gate::policy(TravelAgent::class, \App\Policies\TravelAgentPolicy::class);
        Gate::policy(OtherOffice::class, \App\Policies\OtherOfficePolicy::class);
        Gate::policy(OwnerVoucher::class, \App\Policies\OwnerVoucherPolicy::class);
        Gate::policy(OwnerPayment::class, \App\Policies\OwnerPaymentPolicy::class);
        Gate::policy(OtherOfficePayment::class, \App\Policies\OtherOfficePaymentPolicy::class);
        Gate::policy(DailyBusSupply::class, \App\Policies\DailyBusSupplyPolicy::class);
        Gate::policy(OfficeExpense::class, \App\Policies\OfficeExpensePolicy::class);
        Gate::policy(CustomerCredit::class, \App\Policies\CustomerCreditPolicy::class);
        Gate::policy(PublicInquiry::class, \App\Policies\PublicInquiryPolicy::class);
        Gate::policy(NewsletterSubscriber::class, \App\Policies\NewsletterSubscriberPolicy::class);
    }
}
