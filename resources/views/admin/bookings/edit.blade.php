@extends('layouts.admin')

@section('title', 'Edit Booking - ' . $booking->booking_reference)

@section('breadcrumbs')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-ldr-navy">Dashboard</a>
    <span>/</span>
    <a href="{{ route('admin.bookings.index') }}" class="hover:text-ldr-navy">Bookings</a>
    <span>/</span>
    <a href="{{ route('admin.bookings.show', $booking) }}" class="hover:text-ldr-navy">{{ $booking->booking_reference }}</a>
    <span>/</span>
    <span class="font-semibold text-ldr-navy">Edit</span>
@endsection

@section('content')
    @php
        $isSittingInit = preg_match('/^(\d+)\s+Sitting\s+\((\d+)\s+Pax/i', (string) $booking->seat_numbers_summary, $sittingMatch) === 1;
        $initSeatType = old('seat_type', $isSittingInit ? 'sitting' : 'sleeper');
        $initPaxCount = (int) old('passenger_count', $isSittingInit ? (int) $sittingMatch[2] : max(1, (int) $booking->number_of_seats));
    @endphp
    <div x-data="{
        bookingType: @js(old('booking_type', $booking->booking_type->value)),
        onlinePlatformName: @js((string) old('online_platform_name', $booking->online_platform_name ?? 'RedBus')),
        busId: @js((string) old('bus_id', $booking->bus_id ?? '')),
        fromCityId: @js((string) old('from_city_id', $selectedFromCityId ?? '')),
        toCityId: @js((string) old('to_city_id', $selectedToCityId ?? '')),
        originCity: @js((string) old('origin_city', $booking->route?->origin_city ?? '')),
        destinationCity: @js((string) old('destination_city', $booking->route?->destination_city ?? '')),
        travelDate: @js(old('travel_date', $booking->travel_date->format('Y-m-d'))),
        seatType: @js($initSeatType),
        seatCount: @js((int) old('number_of_seats', $booking->number_of_seats)),
        passengerCount: @js($initPaxCount),
        farePerSeat: @js(old('fare_per_seat', $booking->fare_per_seat)),
        get isOtherOffice() {
            return this.bookingType === 'other_office';
        },
        get isOnline() {
            return this.bookingType === 'online_platform';
        },
        get billableQty() {
            return this.seatType === 'sitting'
                ? (parseInt(this.passengerCount, 10) || 0)
                : (parseInt(this.seatCount, 10) || 0);
        },
        get estimatedGrossFare() {
            const qty = this.billableQty;
            const fare = parseFloat(this.farePerSeat);
            if (qty < 1 || isNaN(fare) || fare <= 0) return '0.00';
            return (qty * fare).toFixed(2);
        }
    }" class="max-w-4xl mx-auto">

        <form method="POST" action="{{ route('admin.bookings.update', $booking) }}"
              class="rounded-3xl bg-white/95 border border-sky-100 shadow-sm overflow-hidden">
            @csrf
            @method('PATCH')

            <div class="px-6 py-5 bg-gradient-to-r from-ldr-navy to-[#183C6E] text-white flex items-center justify-between">
                <div>
                    <h1 class="text-lg font-extrabold">Edit Booking {{ $booking->booking_reference }}</h1>
                    <p class="text-xs text-slate-200 mt-0.5">Updates recalculate backend commission snapshots &amp; seat rows atomically.</p>
                </div>
                <a href="{{ route('admin.bookings.show', $booking) }}" class="text-xs font-semibold text-ldr-gold hover:underline">Back</a>
            </div>

            <div class="p-6 space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Booking Type</label>
                        <select name="booking_type" x-model="bookingType" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm font-semibold">
                            @foreach($bookingTypes as $type)
                                <option value="{{ $type->value }}">{{ $type->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div x-show="!isOtherOffice" x-cloak>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Bus</label>
                        <select name="bus_id" x-model="busId" :required="!isOtherOffice" :disabled="isOtherOffice"
                                class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm font-semibold">
                            <option value="">Select Bus</option>
                            @foreach($buses as $bus)
                                <option value="{{ $bus->id }}">{{ $bus->bus_number }} ({{ $bus->owner?->name ?? 'Owner' }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div x-show="bookingType === 'agent'" x-cloak>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Travel Agent</label>
                    <select name="travel_agent_id" :required="bookingType === 'agent'" :disabled="bookingType !== 'agent'"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm">
                        <option value="">Select Travel Agent</option>
                        @foreach($travelAgents as $agent)
                            <option value="{{ $agent->id }}" @selected((string)old('travel_agent_id', $booking->travel_agent_id) === (string)$agent->id)>{{ $agent->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div x-show="isOnline" x-cloak class="rounded-2xl bg-indigo-50/70 border border-indigo-200 p-4">
                    <label class="block text-xs font-bold text-indigo-900 mb-1">Online Platform <span class="text-rose-500">*</span></label>
                    <select name="online_platform_name" x-model="onlinePlatformName" :required="isOnline" :disabled="!isOnline"
                            class="w-full rounded-xl border border-indigo-200 bg-white px-3.5 py-2.5 text-sm font-semibold text-ldr-navy">
                        @foreach($onlinePlatforms as $platform)
                            <option value="{{ $platform }}">{{ $platform }}</option>
                        @endforeach
                    </select>
                    <p class="text-[11px] text-indigo-700 mt-1">Platform commission stays 15% and Office commission uses this Bus Number's configured Online Office %.</p>
                </div>

                <div x-show="!isOtherOffice" x-cloak class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">From City (City Master)</label>
                        <select name="from_city_id" x-model="fromCityId" :required="!isOtherOffice" :disabled="isOtherOffice" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm">
                            <option value="">Select Origin City</option>
                            @foreach($cities as $city)
                                <option value="{{ $city->id }}">{{ $city->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">To City (City Master)</label>
                        <select name="to_city_id" x-model="toCityId" :required="!isOtherOffice" :disabled="isOtherOffice" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm">
                            <option value="">Select Destination City</option>
                            @foreach($cities as $city)
                                <option value="{{ $city->id }}">{{ $city->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Travel Date</label>
                        <input type="date" name="travel_date" x-model="travelDate" :disabled="isOtherOffice" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm">
                    </div>
                </div>

                <div x-show="isOtherOffice" x-cloak class="space-y-4 rounded-2xl bg-amber-50/70 border border-amber-200 p-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Other Office</label>
                        <select name="other_office_id" :required="isOtherOffice" :disabled="!isOtherOffice"
                                class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm">
                            <option value="">Select Partner Office</option>
                            @foreach($otherOffices as $office)
                                <option value="{{ $office->id }}" @selected((string)old('other_office_id', $booking->other_office_id) === (string)$office->id)>{{ $office->office_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Origin City (Manual)</label>
                            <input type="text" name="origin_city" x-model="originCity" :required="isOtherOffice" :disabled="!isOtherOffice" maxlength="80" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Destination City (Manual)</label>
                            <input type="text" name="destination_city" x-model="destinationCity" :required="isOtherOffice" :disabled="!isOtherOffice" maxlength="80" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Travel Date</label>
                            <input type="date" name="travel_date" x-model="travelDate" :disabled="!isOtherOffice" required class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm">
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Customer Name</label>
                        <input type="text" name="customer_name" value="{{ old('customer_name', $booking->customer_name) }}" required maxlength="120" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Customer Mobile</label>
                        <input type="text" name="customer_mobile" value="{{ old('customer_mobile', $booking->customer_mobile) }}" required maxlength="20" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm">
                    </div>
                </div>

                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-bold text-ldr-navy">Seat &amp; Pricing Type</span>
                        <div class="inline-flex rounded-xl bg-white p-1 border border-slate-200">
                            <label :class="seatType === 'sleeper' ? 'bg-ldr-navy text-white' : 'text-slate-600'" class="cursor-pointer px-3 py-1 rounded-lg text-xs font-bold">
                                <input type="radio" name="seat_type" value="sleeper" x-model="seatType" class="sr-only"> Sleeper
                            </label>
                            <label :class="seatType === 'sitting' ? 'bg-ldr-navy text-white' : 'text-slate-600'" class="cursor-pointer px-3 py-1 rounded-lg text-xs font-bold">
                                <input type="radio" name="seat_type" value="sitting" x-model="seatType" class="sr-only"> Sitting (Per Customer)
                            </label>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1" x-text="seatType === 'sitting' ? 'Seats Allocated' : 'Number of Tickets / Seats'"></label>
                            <input type="number" name="number_of_seats" x-model.number="seatCount" min="1" max="500" step="1" required
                                   class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-bold text-ldr-navy">
                        </div>
                        <div x-show="seatType === 'sitting'" x-cloak>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Total Customers / Persons</label>
                            <input type="number" name="passenger_count" x-model.number="passengerCount" :required="seatType === 'sitting'" :disabled="seatType !== 'sitting'"
                                   min="1" max="500" step="1" class="w-full rounded-xl border border-sky-300 bg-white px-3.5 py-2.5 text-sm font-bold text-ldr-navy">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1" x-text="seatType === 'sitting' ? 'Fare Per Customer (₹)' : 'Fare Per Seat (₹)'"></label>
                            <input type="number" step="0.01" min="0.01" name="fare_per_seat" x-model="farePerSeat" required class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-semibold">
                        </div>
                        <div :class="seatType === 'sitting' ? '' : 'lg:col-span-2'" class="rounded-2xl bg-sky-50 border border-sky-100 px-4 py-2.5 flex items-center justify-between">
                            <span class="text-xs font-semibold text-slate-600">Gross Fare (<span x-text="billableQty"></span> &times; Rate)</span>
                            <span class="text-lg font-extrabold text-ldr-navy">₹<span x-text="estimatedGrossFare"></span></span>
                        </div>
                    </div>
                </div>

                <div x-show="bookingType === 'agent'" x-cloak class="rounded-2xl bg-blue-50/70 border border-blue-200 p-4">
                    <label class="block text-xs font-bold text-ldr-navy mb-1">Agent Kept / Deducted Amount (₹ Optional — Default 10%)</label>
                    <input type="number" step="0.01" min="0" name="agent_commission_amount"
                           value="{{ old('agent_commission_amount', $booking->booking_type->value === 'agent' ? $booking->agent_commission_amount : '') }}"
                           :disabled="bookingType !== 'agent'"
                           class="w-full rounded-xl border border-blue-200 bg-white px-3.5 py-2 text-sm font-bold text-ldr-navy">
                    <p class="text-[11px] text-slate-500 mt-1">Leave blank to revert to 10%. Any extra deduction cuts from Owner Share while SLDR keeps 5%.</p>
                </div>
            </div>

            <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-3">
                <a href="{{ route('admin.bookings.show', $booking) }}" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Cancel</a>
                <button type="submit" :disabled="!seatCount || seatCount < 1"
                        class="px-5 py-2.5 rounded-xl bg-ldr-navy hover:bg-ldr-navy-dark text-white text-xs font-bold disabled:opacity-50">
                    Update Booking
                </button>
            </div>
        </form>
    </div>
@endsection
