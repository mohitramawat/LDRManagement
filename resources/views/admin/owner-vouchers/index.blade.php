@extends('layouts.admin')

@section('title', 'Owner Vouchers - Shri L.D. Ramawat Travels')

@section('breadcrumbs')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-ldr-navy">Dashboard</a>
    <span>/</span>
    <span class="font-semibold text-ldr-navy">Owner Vouchers</span>
@endsection

@section('content')
    <div x-data="{
        createModalOpen: false,
        periodType: 'last_7_days',
        busId: '',
        startDate: '',
        endDate: '',
        previewData: null,
        previewError: '',
        loadingPreview: false,
        async fetchPreview() {
            if (!this.busId) return;
            this.loadingPreview = true;
            this.previewError = '';
            try {
                const res = await fetch('{{ route('admin.owner-vouchers.preview') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                    },
                    body: JSON.stringify({
                        bus_id: this.busId,
                        period_type: this.periodType,
                        period_start_date: this.startDate || null,
                        period_end_date: this.endDate || null
                    })
                });
                const json = await res.json();
                if (res.ok) {
                    this.previewData = json.preview;
                } else {
                    this.previewData = null;
                    this.previewError = json.message || 'Unable to preview voucher.';
                }
            } catch (_) {
                this.previewError = 'Failed to fetch voucher preview.';
            } finally {
                this.loadingPreview = false;
            }
        }
    }" class="space-y-4">

        <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm p-5 space-y-4">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <h1 class="text-lg font-extrabold text-ldr-navy">Owner Vouchers (Per Bus)</h1>
                    <p class="text-xs text-slate-500 mt-0.5">Finalized vouchers preserve frozen supply rates. Cancelled bookings automatically update affected vouchers.</p>
                </div>
                <button type="button" @click="createModalOpen = true"
                        class="px-4 py-2 rounded-xl bg-ldr-navy hover:bg-ldr-navy-dark text-white text-xs font-semibold shrink-0">
                    + Generate Voucher Draft
                </button>
            </div>

            <form method="GET" action="{{ route('admin.owner-vouchers.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5 pt-3 border-t border-slate-100">
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Voucher #, bus, owner..."
                       class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium">
                <select name="bus_id" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium">
                    <option value="">All Buses</option>
                    @foreach($buses as $b)
                        <option value="{{ $b->id }}" @selected((string)request('bus_id') === (string)$b->id)>{{ $b->bus_number }}</option>
                    @endforeach
                </select>
                <select name="workflow_status" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium">
                    <option value="">All Workflow Status</option>
                    @foreach($statuses as $st)
                        <option value="{{ $st->value }}" @selected(request('workflow_status') === $st->value)>{{ ucfirst($st->value) }}</option>
                    @endforeach
                </select>
                <select name="settlement_status" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium">
                    <option value="">All Settlement Status</option>
                    @foreach($settlementStatuses as $ss)
                        <option value="{{ $ss->value }}" @selected(request('settlement_status') === $ss->value)>{{ ucwords(str_replace('_', ' ', $ss->value)) }}</option>
                    @endforeach
                </select>
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-sky-600 text-white text-xs font-semibold">Filter Vouchers</button>
            </form>
        </div>

        <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm overflow-hidden">
            @if($ownerVouchers->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="min-w-full text-xs sm:text-sm">
                        <thead class="bg-slate-50 text-slate-500 uppercase text-[11px]">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold">Voucher #</th>
                                <th class="px-4 py-3 text-left font-semibold">Bus / Owner</th>
                                <th class="px-4 py-3 text-left font-semibold">Period</th>
                                <th class="px-4 py-3 text-right font-semibold">Gross Fare</th>
                                <th class="px-4 py-3 text-right font-semibold">Final Payable</th>
                                <th class="px-4 py-3 text-right font-semibold">Paid + Direct</th>
                                <th class="px-4 py-3 text-right font-semibold">Remaining</th>
                                <th class="px-4 py-3 text-left font-semibold">Status</th>
                                <th class="px-4 py-3 text-right font-semibold">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($ownerVouchers as $v)
                                <tr class="hover:bg-sky-50/40">
                                    <td class="px-4 py-3 font-bold text-sky-700 whitespace-nowrap">
                                        <a href="{{ route('admin.owner-vouchers.show', $v) }}" class="hover:underline">{{ $v->voucher_number }}</a>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-bold text-ldr-navy">{{ $v->bus_number_snapshot }}</div>
                                        <div class="text-[11px] text-slate-500">{{ $v->owner_name_snapshot }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-slate-600 whitespace-nowrap">{{ $v->period_start_date->format('d M') }} – {{ $v->period_end_date->format('d M Y') }}</td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">₹{{ number_format((float)$v->gross_fare_total, 2) }}</td>
                                    <td class="px-4 py-3 text-right font-semibold text-ldr-navy whitespace-nowrap">₹{{ number_format((float)$v->final_owner_payable, 2) }}</td>
                                    <td class="px-4 py-3 text-right text-emerald-700 whitespace-nowrap">
                                        ₹{{ number_format((float)$v->earlier_owner_payments_total + (float)$v->direct_owner_receipts_total, 2) }}
                                    </td>
                                    <td class="px-4 py-3 text-right font-extrabold text-ldr-navy whitespace-nowrap">₹{{ number_format((float)$v->remaining_payable, 2) }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap space-y-1">
                                        <div><x-admin.status-badge :variant="$v->workflow_status->value">{{ ucfirst($v->workflow_status->value) }}</x-admin.status-badge></div>
                                        <div><x-admin.status-badge :variant="$v->settlement_status->value">{{ ucwords(str_replace('_', ' ', $v->settlement_status->value)) }}</x-admin.status-badge></div>
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                        <a href="{{ route('admin.owner-vouchers.pdf', $v) }}" class="text-xs font-semibold text-emerald-700 hover:underline">PDF</a>
                                        <a href="{{ route('admin.owner-vouchers.show', $v) }}" class="text-xs font-semibold text-sky-600 hover:text-ldr-navy">Manage &rarr;</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($ownerVouchers->hasPages())
                    <div class="px-5 py-3 border-t border-slate-100">{{ $ownerVouchers->links() }}</div>
                @endif
            @else
                <x-admin.empty-state title="No owner vouchers yet" description="Preview and generate a per-bus Owner Voucher draft." />
            @endif
        </div>

        <x-admin.modal name="createModalOpen" title="Preview & Create Owner Voucher Draft" maxWidth="max-w-xl">
            <form method="POST" action="{{ route('admin.owner-vouchers.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Bus <span class="text-rose-500">*</span></label>
                    <select name="bus_id" x-model="busId" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                        <option value="">Select Bus</option>
                        @foreach($buses as $b)
                            <option value="{{ $b->id }}">{{ $b->bus_number }} ({{ $b->owner?->name }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Period Type <span class="text-rose-500">*</span></label>
                    <select name="period_type" x-model="periodType" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                        @foreach($periods as $p)
                            <option value="{{ $p->value }}">{{ $p->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div x-show="periodType === 'custom'" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Start Date</label>
                        <input type="date" name="period_start_date" x-model="startDate" :required="periodType === 'custom'" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">End Date</label>
                        <input type="date" name="period_end_date" x-model="endDate" :required="periodType === 'custom'" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                    </div>
                </div>

                <div>
                    <button type="button" @click="fetchPreview()" :disabled="loadingPreview || !busId"
                            class="px-3.5 py-2 rounded-xl bg-sky-50 border border-sky-200 text-sky-800 text-xs font-bold hover:bg-sky-100 disabled:opacity-50">
                        <span x-show="!loadingPreview">Run Backend Preview</span>
                        <span x-show="loadingPreview">Previewing...</span>
                    </button>
                </div>

                <div x-show="previewError" x-cloak class="rounded-xl bg-rose-50 border border-rose-200 p-3 text-xs text-rose-700" x-text="previewError"></div>

                <div x-show="previewData" x-cloak class="rounded-2xl bg-sky-50/70 border border-sky-200 p-4 text-xs space-y-1.5">
                    <template x-if="previewData?.overlap_advisory">
                        <div class="p-2 rounded-lg bg-amber-100 text-amber-900 font-semibold mb-2" x-text="previewData.overlap_advisory"></div>
                    </template>
                    <div class="flex justify-between"><span>Sleeper / Sitting:</span><strong x-text="(() => { const sl = Number(previewData?.sleeper_seats_count ?? 0); const si = previewData?.sitting_seats_count !== undefined ? Number(previewData.sitting_seats_count) : Math.max(0, Number(previewData?.total_seats_count ?? 0) - sl); const parts = []; if (sl > 0) parts.push(sl + (sl === 1 ? ' sleeper' : ' sleepers')); if (si > 0) parts.push(si + ' sitting'); return parts.length ? parts.join(', ') : '0'; })()"></strong></div>
                    <div class="flex justify-between"><span>Gross Fare:</span><strong x-text="'₹' + (previewData?.gross_fare_total ?? '0.00')"></strong></div>
                    <div class="flex justify-between" x-show="Number(previewData?.ldr_commission_total || 0) > 0"><span>SLDR Commission:</span><strong class="text-emerald-700" x-text="'₹' + (previewData?.ldr_commission_total ?? '0.00')"></strong></div>
                    <div class="flex justify-between" x-show="Number(previewData?.agent_commission_total || 0) > 0"><span>Agent Commission:</span><strong class="text-blue-700" x-text="'₹' + (previewData?.agent_commission_total ?? '0.00')"></strong></div>
                    <div class="flex justify-between" x-show="Number(previewData?.platform_commission_total || 0) > 0"><span>Platform Commission:</span><strong class="text-indigo-700" x-text="'₹' + (previewData?.platform_commission_total ?? '0.00')"></strong></div>
                    <div class="flex justify-between border-t border-sky-200 pt-1"><span>Net Owner Payable:</span><strong x-text="'₹' + previewData?.net_owner_payable"></strong></div>
                    <div class="flex justify-between" x-show="(Number(previewData?.bedsheet_deduction_total||0) + Number(previewData?.water_bottle_deduction_total||0)) > 0"><span>Supplies Deduction (Bedsheet + Water):</span><strong class="text-rose-700" x-text="'−₹' + ((Number(previewData?.bedsheet_deduction_total||0) + Number(previewData?.water_bottle_deduction_total||0)).toFixed(2))"></strong></div>
                    <div class="flex justify-between" x-show="(Number(previewData?.bedsheet_deduction_total||0) + Number(previewData?.water_bottle_deduction_total||0)) > 0"><span>Final Owner Payable:</span><strong x-text="'₹' + previewData?.final_owner_payable"></strong></div>
                    <div class="flex justify-between" x-show="Number(previewData?.direct_owner_receipts_total || 0) > 0"><span>Direct Driver Receipts:</span><strong x-text="'−₹' + (previewData?.direct_owner_receipts_total ?? '0.00')"></strong></div>
                    <div class="flex justify-between" x-show="Number(previewData?.earlier_owner_payments_total || 0) > 0"><span>Earlier Owner Payments:</span><strong x-text="'−₹' + (previewData?.earlier_owner_payments_total ?? '0.00')"></strong></div>
                    <template x-if="(previewData?.earlier_payment_items || []).length > 0">
                        <div class="rounded-xl bg-white/90 border border-sky-100 p-2.5 space-y-1 text-[11px]">
                            <div class="font-bold text-ldr-navy">Included Advances / Payouts:</div>
                            <template x-for="item in previewData.earlier_payment_items" :key="item.id">
                                <div class="flex justify-between gap-2 text-slate-600">
                                    <span>
                                        <span class="font-semibold text-slate-800" x-text="item.payment_date"></span>
                                        &bull; <span x-text="item.collected_by_name ? ('By: ' + item.collected_by_name) : item.payment_mode"></span>
                                        <span x-show="item.is_advance" class="text-amber-700 font-semibold">(Advance)</span>
                                    </span>
                                    <strong class="text-emerald-700" x-text="'₹' + item.amount"></strong>
                                </div>
                            </template>
                        </div>
                    </template>
                    <div class="flex justify-between border-t border-sky-200 pt-1.5 text-sm"><span>Remaining Payable:</span><strong class="text-ldr-navy" x-text="'₹' + previewData?.remaining_payable"></strong></div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="createModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-ldr-navy text-white text-xs font-semibold">Create Draft</button>
                </div>
            </form>
        </x-admin.modal>
    </div>
@endsection
