@extends('layouts.admin')

@section('title', 'New Booking - Shri L.D. Ramawat Travels')

@section('breadcrumbs')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-ldr-navy">Dashboard</a>
    <span>/</span>
    <a href="{{ route('admin.bookings.index') }}" class="hover:text-ldr-navy">Bookings</a>
    <span>/</span>
    <span class="font-semibold text-ldr-navy">New Booking</span>
@endsection

@section('content')
    @php
        $cityByName = $cities->mapWithKeys(fn ($c) => [mb_strtolower(trim($c->name)) => (string) $c->id])->all();
        $busMeta = $buses->mapWithKeys(function ($b) use ($cityByName): array {
            $assignedRoute = $b->currentRoute;
            $recentRoute = $assignedRoute?->route_name ?: ($b->bookings->first()?->route?->route_name ?? 'No route assigned yet');
            $fromId = $assignedRoute ? ($cityByName[mb_strtolower(trim($assignedRoute->origin_city))] ?? '') : '';
            $toId = $assignedRoute ? ($cityByName[mb_strtolower(trim($assignedRoute->destination_city))] ?? '') : '';

            return [
                (string) $b->id => [
                    'bus_number' => $b->bus_number,
                    'owner_name' => $b->owner?->name ?? 'N/A',
                    'bus_online_rate' => (float) $b->effectiveOnlineOfficeCommissionRate(),
                    'bus_online_is_custom' => $b->online_office_commission_rate !== null,
                    'recent_route' => $recentRoute,
                    'from_city_id' => $fromId,
                    'to_city_id' => $toId,
                ],
            ];
        })->all();
    @endphp

    <div x-data="{
        bookingType: @js(old('booking_type', 'direct_office')),
        bookingMode: @js(old('booking_type', 'direct_office') === 'online_platform' ? 'online' : 'offline'),
        onlinePlatformName: @js((string) old('online_platform_name', 'RedBus')),
        onlineBookingReference: @js((string) old('online_booking_reference', '')),
        busId: @js((string) old('bus_id', request('bus_id', ''))),
        otherOfficeId: @js((string) old('other_office_id', '')),
        fromCityId: @js((string) old('from_city_id', '')),
        toCityId: @js((string) old('to_city_id', '')),
        originCity: @js((string) old('origin_city', '')),
        destinationCity: @js((string) old('destination_city', '')),
        travelDate: @js(old('travel_date', date('Y-m-d'))),
        seatType: @js(old('seat_type', 'sleeper')),
        seatCount: @js((int) old('number_of_seats', 1)),
        passengerCount: @js((int) old('passenger_count', 2)),
        farePerSeat: @js(old('fare_per_seat', '')),
        agentCommissionOverride: @js((string) old('agent_commission_amount', '')),
        occupiedSeats: [],
        busMeta: @js($busMeta),
        paymentOption: @js(old('payment_option', 'cash')),
        onlinePaymentMode: @js(old('online_payment_mode', 'upi')),
        officePaymentMode: @js(old('office_payment_mode', 'cash')),
        officePaidAmount: @js((string) old('office_paid_amount', '')),
        busPaidAmount: @js((string) old('bus_paid_amount', '')),
        submitting: false,
        get isOnline() {
            return this.bookingType === 'online_platform';
        },
        get isOtherOffice() {
            return this.bookingType === 'other_office';
        },
        get selectedBusInfo() {
            if (this.isOtherOffice) return null;
            return this.busMeta[String(this.busId)] ?? null;
        },
        get onlinePlatformRate() {
            return 15.0;
        },
        get onlineOfficeRate() {
            return this.selectedBusInfo ? Number(this.selectedBusInfo.bus_online_rate) : 10.0;
        },
        get onlinePlatformCutNum() {
            return +(this.estimatedGrossFareNum * (this.onlinePlatformRate / 100)).toFixed(2);
        },
        get onlineOfficeCutNum() {
            return +(this.estimatedGrossFareNum * (this.onlineOfficeRate / 100)).toFixed(2);
        },
        get onlineOwnerShareNum() {
            return Math.max(0, +(this.estimatedGrossFareNum - this.onlinePlatformCutNum - this.onlineOfficeCutNum).toFixed(2));
        },
        setBookingMode(mode) {
            this.bookingMode = mode;
            if (mode === 'online') {
                this.bookingType = 'online_platform';
            } else if (this.bookingType === 'online_platform') {
                this.bookingType = 'direct_office';
            }
            this.refreshOccupiedSeats();
        },
        get billableQty() {
            return this.seatType === 'sitting'
                ? (parseInt(this.passengerCount, 10) || 0)
                : (parseInt(this.seatCount, 10) || 0);
        },
        get estimatedGrossFareNum() {
            const qty = this.billableQty;
            const fare = parseFloat(this.farePerSeat);
            if (qty < 1 || isNaN(fare) || fare <= 0) return 0;
            return qty * fare;
        },
        get estimatedGrossFare() {
            return this.estimatedGrossFareNum.toFixed(2);
        },
        get defaultAgentCutNum() {
            return +(this.estimatedGrossFareNum * 0.10).toFixed(2);
        },
        get ldrAgentCommNum() {
            return +(this.estimatedGrossFareNum * 0.05).toFixed(2);
        },
        get effectiveAgentCutNum() {
            if (this.bookingType !== 'agent') return 0;
            if (this.agentCommissionOverride === '' || this.agentCommissionOverride === null) {
                return this.defaultAgentCutNum;
            }
            const val = parseFloat(this.agentCommissionOverride);
            return isNaN(val) || val < 0 ? 0 : val;
        },
        get agentOfficeNetCash() {
            return Math.max(0, this.estimatedGrossFareNum - this.effectiveAgentCutNum).toFixed(2);
        },
        get agentOwnerShare() {
            return Math.max(0, this.estimatedGrossFareNum - this.ldrAgentCommNum - this.effectiveAgentCutNum).toFixed(2);
        },
        get partialEnteredTotal() {
            const o = parseFloat(this.officePaidAmount) || 0;
            const b = parseFloat(this.busPaidAmount) || 0;
            return (o + b).toFixed(2);
        },
        onBusChanged() {
            const info = this.selectedBusInfo;
            if (info && info.from_city_id && info.to_city_id) {
                this.fromCityId = info.from_city_id;
                this.toCityId = info.to_city_id;
            }
            this.refreshOccupiedSeats();
        },
        syncBusFromOffice() {
            if (this.paymentOption !== 'partial') return;
            const gross = this.estimatedGrossFareNum;
            const off = Math.min(Math.max(0, parseFloat(this.officePaidAmount) || 0), gross);
            if (gross > 0) {
                this.busPaidAmount = Math.max(0, gross - off).toFixed(2);
            }
        },
        async refreshOccupiedSeats() {
            if (!this.travelDate) {
                this.occupiedSeats = [];
                return;
            }
            const params = new URLSearchParams({ travel_date: this.travelDate });
            if (this.isOtherOffice) {
                if (!this.otherOfficeId || !this.originCity.trim() || !this.destinationCity.trim()) {
                    this.occupiedSeats = [];
                    return;
                }
                params.set('other_office_id', this.otherOfficeId);
                params.set('origin_city', this.originCity.trim());
                params.set('destination_city', this.destinationCity.trim());
            } else {
                if (!this.busId || !this.fromCityId || !this.toCityId || this.fromCityId === this.toCityId) {
                    this.occupiedSeats = [];
                    return;
                }
                params.set('bus_id', this.busId);
                params.set('from_city_id', this.fromCityId);
                params.set('to_city_id', this.toCityId);
            }
            try {
                const res = await fetch(`{{ route('admin.bookings.occupied-seats') }}?${params.toString()}`, {
                    headers: { 'Accept': 'application/json' }
                });
                if (res.ok) {
                    const data = await res.json();
                    this.occupiedSeats = data.occupied_seats ?? [];
                }
            } catch (_) {}
        }
    }"
    x-init="refreshOccupiedSeats()"
    class="max-w-4xl mx-auto">

        <form method="POST" action="{{ route('admin.bookings.store') }}" @submit="submitting = true"
              class="rounded-3xl bg-white/95 border border-sky-100 shadow-sm overflow-hidden">
            @csrf

            <div class="px-6 py-5 bg-gradient-to-r from-ldr-navy to-[#183C6E] text-white flex items-center justify-between">
                <div>
                    <h1 class="text-lg font-extrabold">Create Manual Booking</h1>
                    <p class="text-xs text-slate-200 mt-0.5">Select Booking Channel first. Commissions, Owner/Other Office splits, and payments are saved atomically.</p>
                </div>
                <a href="{{ route('admin.bookings.index') }}" class="text-xs font-semibold text-ldr-gold hover:underline">Back to List</a>
            </div>

            <div class="p-6 space-y-6">
                <input type="hidden" name="booking_type" :value="bookingType">

                <!-- 1. Offline vs Online Mode Toggle -->
                <div class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <label class="block text-xs font-bold text-slate-700">1. Booking Mode &amp; Channel <span class="text-rose-500">*</span></label>
                        <div class="inline-flex rounded-2xl bg-slate-100 p-1 border border-slate-200">
                            <button type="button" @click="setBookingMode('offline')"
                                    :class="bookingMode === 'offline' ? 'bg-ldr-navy text-white shadow-sm' : 'text-slate-600 hover:text-ldr-navy'"
                                    class="px-4 py-2 rounded-xl text-xs font-bold transition">
                                Offline Booking
                            </button>
                            <button type="button" @click="setBookingMode('online')"
                                    :class="bookingMode === 'online' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:text-indigo-700'"
                                    class="px-4 py-2 rounded-xl text-xs font-bold transition">
                                Online Booking (RedBus / AbhiBus)
                            </button>
                        </div>
                    </div>

                    <!-- Offline Sub-Channels -->
                    <div x-show="bookingMode === 'offline'" x-cloak class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        @foreach($bookingTypes as $type)
                            @continue($type->value === 'online_platform')
                            @php
                                $hint = match ($type->value) {
                                    'direct_office' => 'SLDR 10% • Owner 90% • Bus Required',
                                    'agent' => 'SLDR 5% • Agent 10% • Owner 85%',
                                    'other_office' => 'SLDR 10% • Partner 90% • Manual Route',
                                };
                            @endphp
                            <label :class="bookingType === '{{ $type->value }}' ? 'border-ldr-navy bg-sky-50/90 ring-2 ring-ldr-navy/15' : 'border-slate-200 bg-white hover:border-sky-300'"
                                   class="cursor-pointer rounded-2xl border p-3.5 transition flex items-start gap-2.5">
                                <input type="radio" value="{{ $type->value }}"
                                       x-model="bookingType" @change="refreshOccupiedSeats()"
                                       class="mt-0.5 text-ldr-navy focus:ring-ldr-navy">
                                <div>
                                    <div class="text-sm font-bold text-ldr-navy">{{ $type->label() }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $hint }}</div>
                                </div>
                            </label>
                        @endforeach
                    </div>

                    <!-- Online Platform Selector Panel -->
                    <div x-show="isOnline" x-cloak class="rounded-2xl bg-indigo-50/80 border border-indigo-200 p-4 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="text-xs font-bold text-indigo-950">Online Platform Booking — SLDR Owner Buses Only</div>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-white border border-indigo-200 text-indigo-700">
                                Platform 15% + Bus Master Office %
                            </span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Online Platform <span class="text-rose-500">*</span></label>
                                <select name="online_platform_name" x-model="onlinePlatformName"
                                        :required="isOnline" :disabled="!isOnline"
                                        class="w-full rounded-xl border border-indigo-200 bg-white px-3.5 py-2.5 text-sm font-semibold text-ldr-navy">
                                    @foreach($onlinePlatforms as $platform)
                                        <option value="{{ $platform }}">{{ $platform }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Platform Booking ID / PNR (Optional)</label>
                                <input type="text" name="online_booking_reference" x-model="onlineBookingReference"
                                       :disabled="!isOnline" maxlength="100" placeholder="e.g. RB123456789"
                                       class="w-full rounded-xl border border-indigo-200 bg-white px-3.5 py-2.5 text-sm">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2A. Direct Office & Agent Bus + Partner Selectors -->
                <div x-show="!isOtherOffice" x-cloak class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Bus Number <span class="text-rose-500">*</span></label>
                            <select name="bus_id" x-model="busId" @change="onBusChanged()"
                                    :required="!isOtherOffice" :disabled="isOtherOffice"
                                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm font-semibold text-ldr-navy">
                                <option value="">Select Bus from Bus Master</option>
                                @foreach($buses as $bus)
                                    <option value="{{ $bus->id }}">{{ $bus->bus_number }} ({{ $bus->owner?->name ?? 'Owner' }} — Online {{ $bus->effectiveOnlineOfficeCommissionRate() }}%)</option>
                                @endforeach
                            </select>
                        </div>

                        <div x-show="bookingType === 'agent'" x-cloak>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Travel Agent <span class="text-rose-500">*</span></label>
                            <select name="travel_agent_id" :required="bookingType === 'agent'" :disabled="bookingType !== 'agent'"
                                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm">
                                <option value="">Select Active Travel Agent</option>
                                @foreach($travelAgents as $agent)
                                    <option value="{{ $agent->id }}" @selected((string)old('travel_agent_id') === (string)$agent->id)>{{ $agent->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div x-show="selectedBusInfo" x-cloak class="rounded-2xl bg-sky-50/90 border border-sky-200 px-4 py-3 text-xs text-ldr-navy flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="font-bold">Selected Bus:</span> <span x-text="selectedBusInfo?.bus_number"></span>
                            <span class="mx-2 text-sky-300">|</span>
                            <span class="font-bold">Owner:</span> <span x-text="selectedBusInfo?.owner_name"></span>
                            <span class="mx-2 text-sky-300">|</span>
                            <span class="font-bold">Current/Recent Route (Info Only):</span> <span x-text="selectedBusInfo?.recent_route"></span>
                        </div>
                        <span class="text-[11px] font-semibold text-sky-700">From &amp; To cities below remain independent.</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">From City (City Master) <span class="text-rose-500">*</span></label>
                            <select name="from_city_id" x-model="fromCityId" @change="refreshOccupiedSeats()"
                                    :required="!isOtherOffice" :disabled="isOtherOffice"
                                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm">
                                <option value="">Select Origin City</option>
                                @foreach($cities as $city)
                                    <option value="{{ $city->id }}">{{ $city->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">To City (City Master) <span class="text-rose-500">*</span></label>
                            <select name="to_city_id" x-model="toCityId" @change="refreshOccupiedSeats()"
                                    :required="!isOtherOffice" :disabled="isOtherOffice"
                                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm">
                                <option value="">Select Destination City</option>
                                @foreach($cities as $city)
                                    <option value="{{ $city->id }}">{{ $city->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Travel Date <span class="text-rose-500">*</span></label>
                            <input type="date" name="travel_date" x-model="travelDate" @change="refreshOccupiedSeats()"
                                   :disabled="isOtherOffice" required
                                   class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm">
                        </div>
                    </div>
                </div>

                <!-- 2B. Other Office Mode: NO Bus Selection + Manual Route Entry -->
                <div x-show="isOtherOffice" x-cloak class="space-y-4 rounded-2xl bg-amber-50/70 border border-amber-200 p-4">
                    <div class="text-xs font-bold text-amber-900">
                        Other Office Bus Booking — No SLDR Bus Number required (keeps Owner Ledger 100% isolated).
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Other Office Partner <span class="text-rose-500">*</span></label>
                        <select name="other_office_id" x-model="otherOfficeId" @change="refreshOccupiedSeats()"
                                :required="isOtherOffice" :disabled="!isOtherOffice"
                                class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm">
                            <option value="">Select Active Partner Office</option>
                            @foreach($otherOffices as $office)
                                <option value="{{ $office->id }}" @selected((string)old('other_office_id') === (string)$office->id)>{{ $office->office_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">From City (Manual Route) <span class="text-rose-500">*</span></label>
                            <input type="text" name="origin_city" x-model="originCity" @input.debounce.350ms="refreshOccupiedSeats()"
                                   :required="isOtherOffice" :disabled="!isOtherOffice" maxlength="80" placeholder="Enter origin city e.g. Phalodi"
                                   class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">To City (Manual Route) <span class="text-rose-500">*</span></label>
                            <input type="text" name="destination_city" x-model="destinationCity" @input.debounce.350ms="refreshOccupiedSeats()"
                                   :required="isOtherOffice" :disabled="!isOtherOffice" maxlength="80" placeholder="Enter destination e.g. Jaipur"
                                   class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Travel Date <span class="text-rose-500">*</span></label>
                            <input type="date" name="travel_date" x-model="travelDate" @change="refreshOccupiedSeats()"
                                   :disabled="!isOtherOffice" required
                                   class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm">
                        </div>
                    </div>
                </div>

                <!-- 3. Customer Details -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Customer Name <span class="text-rose-500">*</span></label>
                        <input type="text" name="customer_name" value="{{ old('customer_name') }}" required maxlength="120" placeholder="Passenger full name"
                               class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Customer Mobile <span class="text-rose-500">*</span></label>
                        <input type="text" name="customer_mobile" value="{{ old('customer_mobile') }}" required maxlength="20" placeholder="10-digit mobile number"
                               class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm">
                    </div>
                </div>

                <!-- 4. Seat Type (Sleeper vs Sitting), Count & Fare Calculation -->
                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <div class="text-xs font-bold text-ldr-navy">Seat &amp; Pricing Type <span class="text-rose-500">*</span></div>
                            <div class="text-[11px] text-slate-500">Choose <strong>Sleeper</strong> for normal seat/berth pricing, or <strong>Sitting</strong> to charge per customer on allocated seats.</div>
                        </div>
                        <div class="inline-flex rounded-xl bg-white p-1 border border-slate-200">
                            <label :class="seatType === 'sleeper' ? 'bg-ldr-navy text-white shadow-xs' : 'text-slate-600 hover:text-ldr-navy'"
                                   class="cursor-pointer px-3.5 py-1.5 rounded-lg text-xs font-bold transition">
                                <input type="radio" name="seat_type" value="sleeper" x-model="seatType" @change="syncBusFromOffice()" class="sr-only">
                                Sleeper
                            </label>
                            <label :class="seatType === 'sitting' ? 'bg-ldr-navy text-white shadow-xs' : 'text-slate-600 hover:text-ldr-navy'"
                                   class="cursor-pointer px-3.5 py-1.5 rounded-lg text-xs font-bold transition">
                                <input type="radio" name="seat_type" value="sitting" x-model="seatType" @change="syncBusFromOffice()" class="sr-only">
                                Sitting (Per Customer)
                            </label>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">
                                <span x-text="seatType === 'sitting' ? 'Seats / Sleepers Allocated' : 'Number of Sleepers / Seats'"></span> <span class="text-rose-500">*</span>
                            </label>
                            <input type="number" name="number_of_seats" x-model.number="seatCount" @input="syncBusFromOffice()"
                                   min="1" max="500" step="1" required placeholder="e.g. 2"
                                   class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-bold text-ldr-navy">
                        </div>

                        <div x-show="seatType === 'sitting'" x-cloak>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Total Customers / Persons <span class="text-rose-500">*</span></label>
                            <input type="number" name="passenger_count" x-model.number="passengerCount" @input="syncBusFromOffice()"
                                   :required="seatType === 'sitting'" :disabled="seatType !== 'sitting'"
                                   min="1" max="500" step="1" placeholder="e.g. 3"
                                   class="w-full rounded-xl border border-sky-300 bg-white px-3.5 py-2.5 text-sm font-bold text-ldr-navy">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">
                                <span x-text="seatType === 'sitting' ? 'Fare Per Customer (₹)' : 'Fare Per Seat (₹)'"></span> <span class="text-rose-500">*</span>
                            </label>
                            <input type="number" step="0.01" min="0.01" name="fare_per_seat" x-model="farePerSeat" @input="syncBusFromOffice()" required placeholder="0.00"
                                   class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-semibold">
                        </div>

                        <div :class="seatType === 'sitting' ? '' : 'lg:col-span-2'"
                             class="rounded-2xl bg-sky-50 border border-sky-200 px-4 py-2.5 flex items-center justify-between">
                            <span class="text-xs font-semibold text-slate-600">
                                Total (<span x-text="billableQty"></span> <span x-text="seatType === 'sitting' ? 'Pax' : 'Seats'"></span> &times; Rate)
                            </span>
                            <span class="text-lg font-extrabold text-ldr-navy">₹<span x-text="estimatedGrossFare"></span></span>
                        </div>
                    </div>
                </div>

                <!-- 4B. Agent Retained / Extra Deduction Helper (Idea 3) -->
                <div x-show="bookingType === 'agent'" x-cloak class="rounded-2xl bg-blue-50/70 border border-blue-200 p-4 space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
                        <div>
                            <label class="block text-xs font-bold text-ldr-navy mb-1">
                                Agent Kept / Deducted Amount (₹ Optional — Default 10%)
                            </label>
                            <input type="number" step="0.01" min="0" name="agent_commission_amount"
                                   x-model="agentCommissionOverride" :disabled="bookingType !== 'agent'"
                                   :placeholder="'Auto 10% (₹' + defaultAgentCutNum.toFixed(2) + ')'"
                                   class="w-full rounded-xl border border-blue-200 bg-white px-3.5 py-2 text-sm font-bold text-ldr-navy">
                            <p class="text-[11px] text-slate-500 mt-1">Leave blank for normal 10%. If Agent kept extra (e.g. ₹100 on ₹700), extra cuts from Owner Share while SLDR keeps full 5%.</p>
                        </div>
                        <div class="rounded-xl bg-white border border-blue-100 p-3 text-xs space-y-1">
                            <div class="flex justify-between"><span class="text-slate-600">Office Net Cash (Fare &minus; Agent Cut):</span><strong class="text-ldr-navy">₹<span x-text="agentOfficeNetCash"></span></strong></div>
                            <div class="flex justify-between"><span class="text-slate-600">SLDR Commission (5% Fixed):</span><strong class="text-emerald-700">₹<span x-text="ldrAgentCommNum.toFixed(2)"></span></strong></div>
                            <div class="flex justify-between"><span class="text-slate-600">Agent Kept:</span><strong class="text-blue-700">₹<span x-text="effectiveAgentCutNum.toFixed(2)"></span></strong></div>
                            <div class="flex justify-between border-t border-slate-100 pt-1"><span class="font-bold text-ldr-navy">Owner Share:</span><strong class="text-ldr-navy">₹<span x-text="agentOwnerShare"></span></strong></div>
                        </div>
                    </div>
                </div>

                <!-- 4C. Online Platform Live Commission Split -->
                <div x-show="isOnline" x-cloak class="rounded-2xl bg-indigo-50/70 border border-indigo-200 p-4 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="text-xs font-bold text-indigo-950">Online Commission Split (Auto-Calculated from Bus Master)</div>
                        <span class="text-[11px] font-semibold text-indigo-700" x-show="selectedBusInfo">
                            Bus: <strong x-text="selectedBusInfo?.bus_number"></strong> • Office Rate: <strong x-text="onlineOfficeRate.toFixed(2) + '%'"></strong>
                        </span>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-xs">
                        <div class="rounded-xl bg-white border border-indigo-100 p-3">
                            <div class="text-[10px] font-bold uppercase text-slate-500">Platform (<span x-text="onlinePlatformRate.toFixed(0)"></span>%)</div>
                            <div class="text-sm font-extrabold text-indigo-700 mt-0.5">₹<span x-text="onlinePlatformCutNum.toFixed(2)"></span></div>
                        </div>
                        <div class="rounded-xl bg-white border border-indigo-100 p-3">
                            <div class="text-[10px] font-bold uppercase text-slate-500">Office (<span x-text="onlineOfficeRate.toFixed(2)"></span>%)</div>
                            <div class="text-sm font-extrabold text-emerald-700 mt-0.5">₹<span x-text="onlineOfficeCutNum.toFixed(2)"></span></div>
                        </div>
                        <div class="rounded-xl bg-white border border-indigo-100 p-3">
                            <div class="text-[10px] font-bold uppercase text-slate-500">Total Cut (<span x-text="(onlinePlatformRate + onlineOfficeRate).toFixed(2)"></span>%)</div>
                            <div class="text-sm font-extrabold text-rose-700 mt-0.5">₹<span x-text="(onlinePlatformCutNum + onlineOfficeCutNum).toFixed(2)"></span></div>
                        </div>
                        <div class="rounded-xl bg-ldr-navy border border-ldr-navy p-3 text-white">
                            <div class="text-[10px] font-bold uppercase text-slate-300">Owner Share (<span x-text="(100 - onlinePlatformRate - onlineOfficeRate).toFixed(2)"></span>%)</div>
                            <div class="text-sm font-extrabold text-ldr-gold mt-0.5">₹<span x-text="onlineOwnerShareNum.toFixed(2)"></span></div>
                        </div>
                    </div>
                </div>

                <!-- 6A. Online Prepaid Auto-Collection Notice -->
                <div x-show="isOnline" x-cloak class="rounded-2xl border border-emerald-200 bg-emerald-50/70 p-4 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <div class="text-xs font-bold text-emerald-900">Prepaid Online — Auto-Recorded in Office Bank Collection</div>
                        <div class="text-[11px] text-emerald-800 mt-0.5">Full ticket fare is automatically recorded as a confirmed Bank Transfer into Office Bank Collection (₹0 customer due).</div>
                    </div>
                    <input type="date" name="payment_date" value="{{ old('payment_date', date('Y-m-d')) }}" :disabled="!isOnline"
                           class="rounded-xl border border-emerald-200 bg-white px-3 py-1.5 text-xs font-medium">
                </div>

                <!-- 6. Inline Payment Method (Offline: Full Cash / Online / Partial Office + Bus) -->
                <div x-show="!isOnline" x-cloak class="rounded-2xl border border-sky-200 bg-sky-50/40 p-4 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <div class="text-xs font-bold text-ldr-navy">Payment Method</div>
                            <div class="text-[11px] text-slate-500">Commission is always computed on Total Ticket Fare; only Office amounts count in Office Collection.</div>
                        </div>
                        <input type="date" name="payment_date" value="{{ old('payment_date', date('Y-m-d')) }}" :disabled="isOnline"
                               class="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        @foreach([
                            'cash' => 'Full Cash (Office)',
                            'online' => 'Full Online (Office)',
                            'partial' => 'Partial (Office + Bus / Driver)',
                        ] as $optVal => $optLabel)
                            <label :class="paymentOption === '{{ $optVal }}' ? 'border-ldr-navy bg-white ring-2 ring-ldr-navy/15 font-bold text-ldr-navy' : 'border-slate-200 bg-white/70 text-slate-600'"
                                   class="cursor-pointer rounded-xl border px-3 py-2.5 text-xs flex items-center gap-2 transition">
                                <input type="radio" name="payment_option" value="{{ $optVal }}" x-model="paymentOption" @change="syncBusFromOffice()" class="text-ldr-navy">
                                <span>{{ $optLabel }}</span>
                            </label>
                        @endforeach
                    </div>

                    <!-- Full Online Details -->
                    <div x-show="paymentOption === 'online'" x-cloak class="grid grid-cols-1 sm:grid-cols-3 gap-3 bg-white p-3.5 rounded-xl border border-slate-200">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Online Mode</label>
                            <select name="online_payment_mode" x-model="onlinePaymentMode" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                                <option value="upi">UPI</option>
                                <option value="bank_transfer">Bank Transfer</option>
                                <option value="card">Card</option>
                            </select>
                        </div>
                        <div x-show="onlinePaymentMode === 'upi'">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">UPI App</label>
                            <select name="upi_provider" :disabled="onlinePaymentMode !== 'upi'" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                                <option value="">Optional</option>
                                @foreach($upiProviders as $upi)
                                    <option value="{{ $upi->value }}">{{ $upi->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Transaction Ref / UTR</label>
                            <input type="text" name="transaction_reference" maxlength="100" placeholder="UTR / Ref No." class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                        </div>
                    </div>

                    <!-- Partial Payment: Office + Bus Split (Option B) -->
                    <div x-show="paymentOption === 'partial'" x-cloak class="space-y-3 bg-white p-4 rounded-xl border border-sky-200">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="space-y-2 p-3 rounded-xl bg-emerald-50/50 border border-emerald-200">
                                <label class="block text-xs font-bold text-emerald-900">Paid at Office (₹)</label>
                                <input type="number" step="0.01" min="0" name="office_paid_amount" x-model="officePaidAmount" @input="syncBusFromOffice()"
                                       :disabled="paymentOption !== 'partial'" placeholder="0.00"
                                       class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm font-bold text-ldr-navy">
                                <div class="grid grid-cols-2 gap-2">
                                    <select name="office_payment_mode" x-model="officePaymentMode" :disabled="paymentOption !== 'partial'"
                                            class="rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-xs">
                                        @foreach($paymentModes as $mode)
                                            <option value="{{ $mode->value }}">{{ $mode->label() }}</option>
                                        @endforeach
                                    </select>
                                    <input type="text" name="transaction_reference" :disabled="paymentOption !== 'partial'" placeholder="Ref (if online)"
                                           class="rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-xs">
                                </div>
                            </div>

                            <div class="space-y-2 p-3 rounded-xl bg-amber-50/60 border border-amber-200">
                                <label class="block text-xs font-bold text-amber-900">Driver / Bus Responsibility (₹)</label>
                                <input type="number" step="0.01" min="0" name="bus_paid_amount" x-model="busPaidAmount"
                                       :disabled="paymentOption !== 'partial'" placeholder="0.00"
                                       class="w-full rounded-xl border border-amber-200 bg-white px-3 py-2 text-sm font-bold text-ldr-navy">
                                <select name="bus_payment_mode" :disabled="paymentOption !== 'partial'"
                                        class="w-full rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-xs">
                                    <option value="cash">Cash (On Bus / Driver)</option>
                                    <option value="upi">UPI (On Bus / Driver)</option>
                                </select>
                                <div class="text-[11px] text-amber-800">Driver responsibility (not Office Collection; deducted on Owner Voucher while Commission stays on Full Fare).</div>
                            </div>
                        </div>

                        <div class="flex flex-wrap justify-between items-center text-xs pt-1 border-t border-slate-100">
                            <span class="text-slate-600">Confirmed Split (Office + Driver): <strong class="text-ldr-navy">₹<span x-text="partialEnteredTotal"></span></strong></span>
                            <span class="text-slate-600">Ticket Total: <strong class="text-emerald-700">₹<span x-text="estimatedGrossFare"></span></strong></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-3">
                <a href="{{ route('admin.bookings.index') }}" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-white">Cancel</a>
                <button type="submit" :disabled="submitting || !seatCount || seatCount < 1"
                        class="px-5 py-2.5 rounded-xl bg-ldr-navy hover:bg-ldr-navy-dark text-white text-xs font-bold transition disabled:opacity-50">
                    <span x-show="!submitting">Save Booking &amp; Payment</span>
                    <span x-show="submitting">Saving Booking...</span>
                </button>
            </div>
        </form>
    </div>
@endsection
