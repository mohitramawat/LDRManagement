@extends('layouts.admin')

@section('title', 'Bus Supplements - Shri L.D. Ramawat Travels')

@section('breadcrumbs')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-[#442E3A]">Dashboard</a>
    <span>/</span>
    <span class="font-semibold text-[#442E3A]">Bus Supplements</span>
@endsection

@section('content')
    @php
        $bedRate = number_format((float)($supplyItems->firstWhere('code.value', 'bedsheet_set')?->default_rate ?? 400), 0);
        $watRate = number_format((float)($supplyItems->firstWhere('code.value', 'water_bottle_kit')?->default_rate ?? 150), 0);
        $todayIso = now()->format('Y-m-d');
        $masterBusList = ($masterBuses ?? $buses)->map(fn ($b) => [
            'id' => $b->id,
            'bus_number' => $b->bus_number,
            'owner_name' => $b->owner?->name ?? 'N/A',
            'route_name' => $b->bookings->first()?->route?->route_name,
            'is_active' => (bool) $b->is_active,
            'show_url' => route('admin.buses.show', $b),
            'update_url' => route('admin.buses.update', $b),
        ])->values();
    @endphp

    <div x-data="{
        kit: @js($kitState),
        pastEntries: @js($pastEntries),
        masterBuses: @js($masterBusList),
        selectedDate: @js($selectedDate),
        todayIso: @js($todayIso),
        manageOpen: false,
        selectedManageBusId: '',
        filterBusId: '',
        manualBusId: '',
        showLedgerTable: false,
        manualModalOpen: false,
        editModalOpen: false,
        editSupply: { id: null, applied_rate: '', notes: '' },
        busy: false,
        errorMsg: '',
        affectedVouchers: [],
        get selectedManageBus() {
            return this.masterBuses.find(b => String(b.id) === String(this.selectedManageBusId)) || null;
        },
        get selectedManualBus() {
            return this.masterBuses.find(b => String(b.id) === String(this.manualBusId)) || null;
        },
        get visibleCards() {
            if (!this.filterBusId) return this.kit.cards;
            return this.kit.cards.filter(c => String(c.bus_id) === String(this.filterBusId));
        },
        changeDate(newDate) {
            if (!newDate) return;
            window.location.href = '{{ route('admin.daily-supplies.index') }}?issue_date=' + encodeURIComponent(newDate);
        },
        async runKitAction(payload) {
            if (this.busy) return;
            this.busy = true;
            this.errorMsg = '';
            try {
                const res = await fetch('{{ route('admin.daily-supplies.kit-action') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                    },
                    body: JSON.stringify({ issue_date: this.selectedDate, ...payload })
                });
                const json = await res.json();
                if (!res.ok) {
                    this.errorMsg = json.message || 'Unable to update supplement entry.';
                } else {
                    if (json.kit_state) this.kit = json.kit_state;
                    if (json.past_entries) this.pastEntries = json.past_entries;
                    this.affectedVouchers = json.affected_finalized_vouchers || [];
                }
            } catch (_) {
                this.errorMsg = 'Network error while saving supply entry.';
            } finally {
                this.busy = false;
            }
        },
        openEdit(s) {
            this.editSupply = { id: s.id, applied_rate: s.applied_rate, notes: s.notes ?? '' };
            this.editModalOpen = true;
        }
    }" class="max-w-xl md:max-w-5xl mx-auto space-y-4">

        <!-- Hero Card (SLDR Travels Plum & Gold Theme) -->
        <section class="relative overflow-hidden rounded-[24px] p-4 sm:p-5 text-white border border-[#D4A574]/45 shadow-[0_14px_32px_-12px_rgba(68,46,58,0.45)]"
                 style="background: linear-gradient(135deg, #442E3A 0%, #5E4050 60%, #734A59 100%);">
            <div class="pointer-events-none absolute -top-16 -right-12 w-56 h-56 rounded-full bg-[#D4A574]/18 blur-3xl"></div>

            <div class="relative z-10 flex items-center justify-between gap-3">
                <p class="inline-flex items-center gap-2 text-sm sm:text-base font-bold tracking-tight text-[#FDF6EE]">
                    <span class="w-2 h-2 rounded-full bg-[#D4A574] shrink-0"></span>
                    <span>Bedsheet (₹{{ $bedRate }}) &amp; water bottle (₹{{ $watRate }})</span>
                </p>
                <div class="text-xs font-medium text-[#F3DFC7] text-right shrink-0" x-text="kit.last_stamp ? ('Last entry ' + kit.last_stamp) : 'Ready'"></div>
            </div>

            <div class="relative z-10 flex gap-2 mt-3.5 flex-wrap items-center">
                <input type="date"
                       x-model="selectedDate"
                       @change="changeDate($event.target.value)"
                       class="flex-1 min-w-[145px] max-w-[200px] rounded-xl px-3 py-2 text-sm font-semibold text-[#FDF6EE] border border-[#D4A574]/45 bg-white/12 focus:outline-none focus:border-[#D4A574] [color-scheme:dark]">

                <button type="button" @click="changeDate(todayIso)"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold text-[#FDF6EE] border border-[#D4A574]/40 bg-white/12 hover:bg-[#D4A574] hover:text-[#442E3A] hover:border-[#B6844E] transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/><path d="m9 16 2 2 4-4"/>
                    </svg>
                    Today
                </button>

                <button type="button" @click="runKitAction({ action: 'all_given' })" :disabled="busy || kit.total_buses === 0"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold text-[#FDF6EE] border border-[#D4A574]/40 bg-white/12 hover:bg-[#D4A574] hover:text-[#442E3A] hover:border-[#B6844E] transition disabled:opacity-50">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M18 6 7 17l-5-5"/><path d="m22 10-7.5 7.5L13 16"/>
                    </svg>
                    All given
                </button>

                <button type="button" @click="runKitAction({ action: 'reset_day' })" :disabled="busy || kit.total_buses === 0"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold text-[#FDF6EE] border border-[#D4A574]/40 bg-white/12 hover:bg-[#D4A574] hover:text-[#442E3A] hover:border-[#B6844E] transition disabled:opacity-50">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/>
                    </svg>
                    Reset
                </button>
            </div>

            <!-- 3 Glass Stat Counters -->
            <div class="relative z-10 grid grid-cols-3 gap-2.5 mt-3.5 text-center">
                <div class="rounded-[14px] py-2 border border-[#D4A574]/35 bg-white/10">
                    <div class="text-xl sm:text-2xl font-extrabold text-[#D4A574]" x-text="kit.full + '/' + kit.total_buses"></div>
                    <div class="text-[11px] text-[#F3DFC7]">Both given</div>
                </div>
                <div class="rounded-[14px] py-2 border border-[#D4A574]/30 bg-white/10">
                    <div class="text-xl sm:text-2xl font-extrabold text-[#FDF6EE]" x-text="kit.bed + '/' + kit.total_buses"></div>
                    <div class="text-[11px] text-white/85">Bedsheets</div>
                </div>
                <div class="rounded-[14px] py-2 border border-[#D4A574]/30 bg-white/10">
                    <div class="text-xl sm:text-2xl font-extrabold text-[#FDF6EE]" x-text="kit.wat + '/' + kit.total_buses"></div>
                    <div class="text-[11px] text-white/85">Bottles</div>
                </div>
            </div>

            <!-- Progress Bar -->
            <div class="relative z-10 flex items-center gap-2.5 mt-3">
                <div class="flex-1 h-1.5 rounded-full bg-white/20 overflow-hidden">
                    <div class="h-full bg-gradient-to-r from-[#D4A574] to-[#F3C88B] transition-all duration-300" :style="'width:' + kit.pct + '%'"></div>
                </div>
                <span class="text-xs font-bold text-[#F3DFC7]" x-text="kit.pct + '%'"></span>
            </div>
        </section>

        <!-- Error / Finalized Voucher Advisory -->
        <div x-show="errorMsg" x-cloak class="rounded-2xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs font-semibold text-rose-700 flex justify-between">
            <span x-text="errorMsg"></span>
            <button type="button" @click="errorMsg = ''" class="underline">Dismiss</button>
        </div>

        <div x-show="affectedVouchers.length > 0" x-cloak class="rounded-2xl bg-amber-50 border border-amber-200 px-4 py-3 text-xs text-amber-900">
            <strong>Notice:</strong> Finalized Owner Voucher(s) [<span x-text="affectedVouchers.join(', ')"></span>] cover this date and preserve their frozen snapshot until reopened by Admin.
        </div>

        <!-- Bus Cards Grid (1 col mobile, 2 cols desktop) -->
        <div x-show="filterBusId" x-cloak class="flex items-center justify-between rounded-2xl bg-[#FDF6EE] border border-[#D4A574]/50 px-4 py-2 text-xs">
            <span class="font-semibold text-[#442E3A]">
                Filtered to Bus:
                <strong x-text="masterBuses.find(b => String(b.id) === String(filterBusId))?.bus_number || ''"></strong>
            </span>
            <button type="button" @click="filterBusId = ''" class="font-bold text-[#B6844E] hover:text-[#442E3A] hover:underline">Show All Buses</button>
        </div>

        <div x-show="visibleCards.length > 0" class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
            <template x-for="card in visibleCards" :key="card.bus_id">
                <div class="rounded-[20px] border-2 p-3.5 sm:p-4 transition-all shadow-xs"
                     :class="(card.b && card.w)
                        ? 'border-emerald-300 bg-gradient-to-b from-emerald-50 to-white'
                        : ((card.b || card.w)
                            ? 'border-[#D4A574] bg-gradient-to-b from-[#FDF6EE] to-white'
                            : 'border-slate-200 bg-white')">
                    <div class="flex items-center gap-3">
                        <!-- Bus Icon Box -->
                        <div class="w-12 h-12 rounded-[14px] flex items-center justify-center shrink-0 transition"
                             :class="(card.b && card.w) ? 'bg-emerald-600 text-white' : ((card.b || card.w) ? 'bg-[#B6844E] text-white' : 'bg-[#F5F0EB] text-[#8B6F7E]')">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path d="M8 6v6"/><path d="M15 6v6"/><path d="M2 12h19.6"/><path d="M18 18h3s.5-1.7.8-2.8c.1-.4.2-.8.2-1.2 0-.4-.1-.8-.2-1.2l-1.4-5C20.1 6.8 19.1 6 18 6H4a2 2 0 0 0-2 2v10h3"/><circle cx="7" cy="18" r="2"/><path d="M9 18h5"/><circle cx="16" cy="18" r="2"/>
                            </svg>
                        </div>

                        <div class="flex-1 min-w-0">
                            <div class="font-bold text-[16px] leading-tight text-[#442E3A] truncate" x-text="card.title"></div>
                            <span class="inline-flex items-center gap-1 text-[11px] font-extrabold tracking-wider px-2 py-0.5 rounded-[7px] bg-[#fde047] text-[#0F2744] border-[1.5px] border-[#0F2744] mt-1">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <line x1="4" x2="20" y1="9" y2="9"/><line x1="4" x2="20" y1="15" y2="15"/><line x1="10" x2="8" y1="3" y2="21"/><line x1="16" x2="14" y1="3" y2="21"/>
                                </svg>
                                <span x-text="card.bus_number"></span>
                            </span>
                            <div class="text-xs text-slate-500 mt-1"
                                 x-text="(card.b && card.w) ? 'Bedsheet + bottle both given' : (card.b ? 'Water bottle still pending' : (card.w ? 'Bedsheet still pending' : 'Nothing given yet'))"></div>
                        </div>

                        <span class="text-[11px] font-bold px-2.5 py-1 rounded-full shrink-0"
                              :class="(card.b && card.w) ? 'bg-emerald-600 text-white' : ((card.b || card.w) ? 'bg-[#B6844E] text-white' : 'bg-[#F5F0EB] text-[#8B6F7E]')"
                              x-text="(card.b && card.w) ? 'Complete' : ((card.b || card.w) ? 'Partial' : 'Pending')"></span>
                    </div>

                    <!-- Bedsheet & Water Bottle Toggle Buttons -->
                    <div class="flex gap-2 mt-3">
                        <button type="button"
                                @click="runKitAction({ action: 'toggle_item', bus_id: card.bus_id, supply_item_code: 'bedsheet_set' })"
                                :disabled="busy"
                                :class="card.b ? 'border-[#442E3A] bg-[#F5EDF1]' : 'border-slate-200 bg-white hover:border-[#442E3A]/50'"
                                class="flex-1 flex items-center gap-2 px-3 py-2.5 rounded-[14px] border-2 font-semibold text-xs sm:text-sm text-left transition active:scale-[0.98] min-w-0">
                            <span class="w-[22px] h-[22px] rounded-[8px] border-2 shrink-0 flex items-center justify-center text-white"
                                  :class="card.b ? 'bg-[#442E3A] border-[#442E3A]' : 'border-[#8B6F7E]'">
                                <svg x-show="card.b" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="3.5" viewBox="0 0 24 24">
                                    <polyline points="20 6 9 17 4 12"/>
                                </svg>
                            </span>
                            <span class="flex items-center gap-1.5 text-[#442E3A] min-w-0">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path d="M2 20v-8a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v8"/><path d="M4 10V6a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v4"/><path d="M12 4v6"/><path d="M2 18h20"/>
                                </svg>
                                <span class="text-[#442E3A] truncate">Bedsheet</span>
                            </span>
                        </button>

                        <button type="button"
                                @click="runKitAction({ action: 'toggle_item', bus_id: card.bus_id, supply_item_code: 'water_bottle_kit' })"
                                :disabled="busy"
                                :class="card.w ? 'border-[#0F766E] bg-teal-50' : 'border-slate-200 bg-white hover:border-[#0F766E]/50'"
                                class="flex-1 flex items-center gap-2 px-3 py-2.5 rounded-[14px] border-2 font-semibold text-xs sm:text-sm text-left transition active:scale-[0.98] min-w-0">
                            <span class="w-[22px] h-[22px] rounded-[8px] border-2 shrink-0 flex items-center justify-center text-white"
                                  :class="card.w ? 'bg-[#0F766E] border-[#0F766E]' : 'border-[#8B6F7E]'">
                                <svg x-show="card.w" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="3.5" viewBox="0 0 24 24">
                                    <polyline points="20 6 9 17 4 12"/>
                                </svg>
                            </span>
                            <span class="flex items-center gap-1.5 text-[#0F766E] min-w-0">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path d="M15.2 22H8.8a2 2 0 0 1-2-1.79L5 3h14l-1.81 17.21A2 2 0 0 1 15.2 22Z"/><path d="M6 12a5 5 0 0 1 6 0 5 5 0 0 0 6 0"/>
                                </svg>
                                <span class="text-[#442E3A] truncate">Water bottle</span>
                            </span>
                        </button>
                    </div>

                    <!-- Full-Width Both Given Together -->
                    <button type="button"
                            @click="runKitAction({ action: 'toggle_both', bus_id: card.bus_id })"
                            :disabled="busy"
                            :class="(card.b && card.w) ? 'border-solid border-emerald-600 bg-emerald-600 text-white' : 'border-dashed border-[#D4A574]/70 text-[#8B6F7E] hover:border-[#442E3A] hover:text-[#442E3A] hover:bg-[#FDF6EE]'"
                            class="w-full mt-2.5 py-2.5 px-3 rounded-[14px] border-2 font-bold text-xs sm:text-sm flex items-center justify-center gap-2 transition active:scale-[0.99]">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path d="M18 6 7 17l-5-5"/><path d="m22 10-7.5 7.5L13 16"/>
                        </svg>
                        <span>Both given together</span>
                    </button>
                </div>
            </template>
        </div>

        <div x-show="kit.cards.length === 0" x-cloak class="rounded-[20px] bg-white border border-slate-200 p-6">
            <x-admin.empty-state title="No active buses yet" description="Add a Bus in Manage Buses below (or Bus Master) to record daily kit supplies." />
        </div>

        <!-- Bottom Cards Grid: Manage Buses + Past Entries -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <!-- Manage Buses -->
            <section class="rounded-[20px] bg-white border border-[#D4A574]/35 shadow-xs p-4 space-y-3">
                <div class="flex justify-between items-center">
                    <h2 class="font-bold text-sm sm:text-base text-[#442E3A] flex items-center gap-2">
                        <svg class="w-4 h-4 text-[#8B6F7E]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path d="M20 7h-9"/><path d="M14 17H5"/><circle cx="17" cy="17" r="3"/><circle cx="7" cy="7" r="3"/>
                        </svg>
                        Manage buses
                    </h2>
                    <button type="button" @click="manageOpen = !manageOpen"
                            class="px-3.5 py-1.5 rounded-xl border border-[#D4A574]/50 bg-[#FDF6EE] hover:border-[#442E3A] text-xs sm:text-sm font-semibold text-[#442E3A] transition"
                            x-text="manageOpen ? 'Close' : 'Edit'"></button>
                </div>

                <div x-show="manageOpen" x-cloak class="space-y-3 pt-1">
                    <div class="flex flex-wrap gap-2 items-center">
                        <select x-model="selectedManageBusId"
                                aria-label="Select Bus Number from Master Data"
                                class="flex-1 min-w-[200px] rounded-xl border border-slate-200 px-3 py-2 text-xs sm:text-sm bg-white font-semibold text-[#442E3A] focus:outline-none focus:border-[#D4A574]">
                            <option value="">Select Bus Number (Master Data)</option>
                            <template x-for="b in masterBuses" :key="b.id">
                                <option :value="String(b.id)" x-text="b.bus_number"></option>
                            </template>
                        </select>

                        <template x-if="selectedManageBus && !selectedManageBus.is_active">
                            <form method="POST" :action="selectedManageBus.update_url">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="is_active" value="1">
                                <button type="submit" class="px-3.5 py-2 rounded-xl bg-[#442E3A] hover:bg-[#D4A574] text-white hover:text-[#442E3A] border border-[#442E3A] hover:border-[#B6844E] text-xs sm:text-sm font-semibold inline-flex items-center gap-1 transition">
                                    + Add to Supplements
                                </button>
                            </form>
                        </template>

                        <template x-if="selectedManageBus && selectedManageBus.is_active">
                            <button type="button"
                                    @click="filterBusId = (String(filterBusId) === String(selectedManageBus.id) ? '' : String(selectedManageBus.id))"
                                    class="px-3.5 py-2 rounded-xl bg-[#442E3A] hover:bg-[#D4A574] text-white hover:text-[#442E3A] border border-[#442E3A] hover:border-[#B6844E] text-xs sm:text-sm font-semibold inline-flex items-center gap-1 transition"
                                    x-text="String(filterBusId) === String(selectedManageBus.id) ? 'Show All' : 'Show Card'"></button>
                        </template>
                    </div>

                    <template x-if="selectedManageBus">
                        <div class="rounded-xl bg-[#FDF6EE] border border-[#D4A574]/50 px-3.5 py-2.5 text-xs flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2 text-slate-700">
                                <span class="font-bold text-[#442E3A]">
                                    Owner: <span x-text="selectedManageBus.owner_name"></span>
                                </span>
                                <template x-if="selectedManageBus.route_name">
                                    <span class="text-slate-500">&bull; Route: <strong class="text-[#442E3A]" x-text="selectedManageBus.route_name"></strong></span>
                                </template>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                      :class="selectedManageBus.is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'"
                                      x-text="selectedManageBus.is_active ? 'Active' : 'Inactive in Master'"></span>
                            </div>
                            <a :href="selectedManageBus.show_url" class="text-[11px] font-semibold text-[#B6844E] hover:text-[#442E3A] hover:underline">
                                View Bus &rarr;
                            </a>
                        </div>
                    </template>

                    <div class="flex flex-wrap gap-2">
                        @foreach($buses as $bus)
                            <button type="button"
                                    @click="selectedManageBusId = '{{ $bus->id }}'; filterBusId = (String(filterBusId) === '{{ $bus->id }}' ? '' : '{{ $bus->id }}')"
                                    :class="String(filterBusId) === '{{ $bus->id }}' ? 'border-[#442E3A] bg-[#F5EDF1] text-[#442E3A]' : 'border-slate-200 bg-[#FBF8F5] hover:bg-[#FDF6EE] hover:border-[#D4A574] text-[#442E3A]'"
                                    class="px-3 py-1.5 rounded-xl border text-xs font-semibold transition">
                                {{ $bus->bus_number }}
                            </button>
                        @endforeach
                    </div>

                    <div class="flex items-center justify-between text-[11px] text-[#8B6F7E] pt-1 border-t border-slate-100">
                        <span>Master flow: 1. Bus Owners &rarr; 2. Buses &rarr; 3. Routes</span>
                        <a href="{{ route('admin.buses.index') }}" class="font-semibold text-[#B6844E] hover:text-[#442E3A] hover:underline">Open Bus Master &rarr;</a>
                    </div>
                </div>
            </section>

            <!-- Past Entries -->
            <section class="rounded-[20px] bg-white border border-[#D4A574]/35 shadow-xs p-4 space-y-3">
                <h2 class="font-bold text-sm sm:text-base text-[#442E3A] flex items-center gap-2">
                    <svg class="w-4 h-4 text-[#8B6F7E]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l4 2"/>
                    </svg>
                    Past entries
                </h2>

                <div class="space-y-2 text-xs sm:text-sm">
                    <template x-for="entry in pastEntries" :key="entry.date">
                        <div class="p-3 rounded-2xl bg-[#FBF8F5] border border-slate-100 cursor-pointer hover:bg-[#FDF6EE] hover:border-[#D4A574]/45 transition"
                             @click="changeDate(entry.date)">
                            <div class="flex justify-between items-center">
                                <strong class="text-[#442E3A]" x-text="entry.formatted_date"></strong>
                                <span class="text-xs font-semibold flex items-center gap-3">
                                    <span class="flex items-center gap-1 text-[#442E3A]" x-text="'Bedsheet ' + entry.b + '/' + entry.total"></span>
                                    <span class="flex items-center gap-1 text-[#0F766E]" x-text="'Bottle ' + entry.w + '/' + entry.total"></span>
                                </span>
                            </div>
                            <template x-if="entry.missing.length > 0">
                                <div class="mt-2 text-xs rounded-xl px-2.5 py-1.5 bg-[#FDF6EE] border border-[#D4A574]/40 text-[#9A682E] space-y-0.5">
                                    <template x-for="m in entry.missing" :key="m">
                                        <div x-text="m"></div>
                                    </template>
                                </div>
                            </template>
                            <template x-if="entry.missing.length === 0">
                                <div class="mt-1 text-xs font-semibold text-emerald-700">Both given on every bus</div>
                            </template>
                        </div>
                    </template>

                    <div x-show="pastEntries.length === 0" class="text-xs text-slate-500">
                        No supply entries recorded yet.
                    </div>
                </div>
            </section>
        </div>

        <!-- Collapsible Historical Rate & Audit Table -->
        <section class="rounded-[20px] bg-white border border-[#D4A574]/35 shadow-xs overflow-hidden">
            <div class="px-5 py-3.5 flex flex-wrap items-center justify-between gap-2 border-b border-slate-100">
                <button type="button" @click="showLedgerTable = !showLedgerTable"
                        class="text-xs sm:text-sm font-bold text-[#442E3A] hover:text-[#B6844E] flex items-center gap-2 transition">
                    <span x-text="showLedgerTable ? 'Hide Detailed Supply Rate & History Table' : 'Show Detailed Supply Rate & History Table ({{ $dailySupplies->total() }})'"></span>
                </button>
                <button type="button" @click="manualModalOpen = true"
                        class="px-3 py-1.5 rounded-xl bg-[#442E3A] hover:bg-[#D4A574] text-white hover:text-[#442E3A] border border-[#442E3A] hover:border-[#B6844E] text-xs font-semibold transition">
                    + Custom Rate Entry
                </button>
            </div>

            <div x-show="showLedgerTable" x-cloak>
                @if($dailySupplies->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-xs sm:text-sm">
                            <thead class="bg-[#FBF8F5] text-[#8B6F7E] uppercase text-[11px]">
                                <tr>
                                    <th class="px-4 py-3 text-left font-semibold">Issue Date</th>
                                    <th class="px-4 py-3 text-left font-semibold">Bus / Owner</th>
                                    <th class="px-4 py-3 text-left font-semibold">Supply Item</th>
                                    <th class="px-4 py-3 text-right font-semibold">Applied Rate</th>
                                    <th class="px-4 py-3 text-right font-semibold">Total</th>
                                    <th class="px-4 py-3 text-right font-semibold">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($dailySupplies as $supply)
                                    <tr class="hover:bg-[#FDF6EE]/70 transition">
                                        <td class="px-4 py-3 text-slate-600 whitespace-nowrap">{{ $supply->issue_date->format('d M Y') }}</td>
                                        <td class="px-4 py-3">
                                            <div class="font-bold text-[#442E3A]">{{ $supply->bus_number_snapshot }}</div>
                                            <div class="text-[11px] text-slate-500">{{ $supply->owner_name_snapshot }}</div>
                                        </td>
                                        <td class="px-4 py-3 font-semibold text-slate-700">{{ $supply->supply_item_name_snapshot }}</td>
                                        <td class="px-4 py-3 text-right text-slate-600">₹{{ number_format((float)$supply->applied_rate, 2) }}</td>
                                        <td class="px-4 py-3 text-right font-bold text-[#442E3A]">₹{{ number_format((float)$supply->total_amount, 2) }}</td>
                                        <td class="px-4 py-3 text-right whitespace-nowrap space-x-3">
                                            <button type="button" data-item="{{ json_encode($supply->only(['id','applied_rate','notes'])) }}" @click="openEdit(JSON.parse($el.dataset.item))" class="text-xs font-semibold text-[#B6844E] hover:text-[#442E3A]">Edit Rate</button>
                                            <x-admin.confirm-dialog
                                                :action="route('admin.daily-supplies.destroy', $supply)"
                                                title="Delete Supply Entry?"
                                                message="Editing or deleting supplies affects the current ledger only and does not automatically recalculate finalized Owner Vouchers." />
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if($dailySupplies->hasPages())
                        <div class="px-5 py-3 border-t border-slate-100">{{ $dailySupplies->links() }}</div>
                    @endif
                @else
                    <x-admin.empty-state title="No detailed supply rows yet" description="Tap Bedsheet / Water bottle on any bus card above to record entries." />
                @endif
            </div>
        </section>

        <!-- Custom Rate Supply Modal -->
        <x-admin.modal name="manualModalOpen" title="Record Supply With Custom Rate">
            <form method="POST" action="{{ route('admin.daily-supplies.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Issue Date <span class="text-rose-500">*</span></label>
                    <input type="date" name="issue_date" value="{{ $selectedDate }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Bus <span class="text-rose-500">*</span></label>
                    <select name="bus_id" x-model="manualBusId" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                        <option value="">Select Bus Number</option>
                        @foreach($buses as $bus)
                            <option value="{{ $bus->id }}">{{ $bus->bus_number }}</option>
                        @endforeach
                    </select>
                    <div x-show="selectedManualBus" x-cloak class="mt-1.5 text-[11px] font-semibold text-[#8B6F7E] bg-[#FDF6EE] border border-[#D4A574]/50 rounded-lg px-2.5 py-1.5">
                        Suggested Owner: <span class="text-[#442E3A]" x-text="selectedManualBus?.owner_name"></span>
                        <template x-if="selectedManualBus?.route_name">
                            <span class="text-slate-500">&bull; Route: <span x-text="selectedManualBus.route_name"></span></span>
                        </template>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Supply Item <span class="text-rose-500">*</span></label>
                    <select name="supply_item_id" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                        @foreach($supplyItems as $item)
                            <option value="{{ $item->id }}">{{ $item->name }} (Default ₹{{ number_format((float)$item->default_rate, 2) }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Override Rate (₹ Optional)</label>
                    <input type="number" step="0.01" min="0" name="applied_rate" placeholder="Leave blank for item default" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Notes</label>
                    <textarea name="notes" rows="2" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="manualModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-[#442E3A] hover:bg-[#D4A574] text-white hover:text-[#442E3A] border border-[#442E3A] hover:border-[#B6844E] text-xs font-semibold transition">Record Supply</button>
                </div>
            </form>
        </x-admin.modal>

        <!-- Edit Historical Rate Modal -->
        <x-admin.modal name="editModalOpen" title="Edit Daily Supply Rate">
            <form method="POST" :action="'{{ url('/admin/daily-supplies') }}/' + editSupply.id" class="space-y-3">
                @csrf
                @method('PATCH')
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Applied Rate (₹)</label>
                    <input type="number" step="0.01" min="0" name="applied_rate" x-model="editSupply.applied_rate" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm font-semibold">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Notes</label>
                    <textarea name="notes" x-model="editSupply.notes" rows="2" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-[#442E3A] hover:bg-[#D4A574] text-white hover:text-[#442E3A] border border-[#442E3A] hover:border-[#B6844E] text-xs font-semibold transition">Update Supply</button>
                </div>
            </form>
        </x-admin.modal>
    </div>
@endsection
