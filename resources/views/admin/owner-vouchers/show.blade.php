@extends('layouts.admin')

@section('title', 'Voucher ' . $voucher->voucher_number)

@section('breadcrumbs')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-ldr-navy">Dashboard</a>
    <span>/</span>
    <a href="{{ route('admin.owner-vouchers.index') }}" class="hover:text-ldr-navy">Owner Vouchers</a>
    <span>/</span>
    <span class="font-semibold text-ldr-navy">{{ $voucher->voucher_number }}</span>
@endsection

@section('content')
    <div x-data="{ reopenModalOpen: false, payModalOpen: false, deleteModalOpen: @js($errors->has('password')), payMode: 'bank_transfer' }" class="space-y-4">
        <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm p-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="text-xl font-extrabold text-ldr-navy">{{ $voucher->voucher_number }}</h1>
                    <x-admin.status-badge :variant="$voucher->workflow_status->value">{{ ucfirst($voucher->workflow_status->value) }}</x-admin.status-badge>
                    <x-admin.status-badge :variant="$voucher->settlement_status->value">{{ ucwords(str_replace('_', ' ', $voucher->settlement_status->value)) }}</x-admin.status-badge>
                </div>
                <p class="text-xs text-slate-500 mt-1">
                    Bus: <strong class="text-ldr-navy">{{ $voucher->bus_number_snapshot }}</strong>
                    &bull; Owner: <strong class="text-ldr-navy">{{ $voucher->owner_name_snapshot }}</strong>
                    &bull; Period: <strong class="text-ldr-navy">{{ $voucher->period_start_date->format('d M Y') }} – {{ $voucher->period_end_date->format('d M Y') }}</strong>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('admin.owner-vouchers.pdf', $voucher) }}"
                   class="px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-ldr-navy text-xs font-semibold">
                    Download Owner PDF
                </a>
                <button type="button" @click="payModalOpen = true"
                        class="px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-semibold">
                    + Record Payout
                </button>
                @if($voucher->workflow_status->value !== 'finalized')
                    <x-admin.confirm-dialog
                        :action="route('admin.owner-vouchers.finalize', $voucher)"
                        method="POST"
                        title="Finalize Owner Voucher?"
                        message="Finalizing locks supply deductions and links eligible pre-voucher payouts without duplication."
                        buttonText="Finalize Snapshot"
                        buttonClass="bg-emerald-600 hover:bg-emerald-700 text-white"
                        triggerText="Finalize Voucher"
                        triggerClass="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold" />
                @else
                    <button type="button" @click="reopenModalOpen = true"
                            class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold">
                        Reopen Voucher
                    </button>
                    <button type="button" @click="deleteModalOpen = true"
                            class="px-4 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 border border-rose-200 text-rose-700 text-xs font-semibold">
                        Delete Voucher
                    </button>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            @php
                $totalSuppliesAdmin = (float) $voucher->bedsheet_deduction_total + (float) $voucher->water_bottle_deduction_total;
                $totalSuppliesDto = (float) $pdfPreviewDto->bedsheetDeductionTotal + (float) $pdfPreviewDto->waterBottleDeductionTotal;
                $totalPriorDto = (float) $pdfPreviewDto->directOwnerReceiptsTotal + (float) $pdfPreviewDto->earlierOwnerPaymentsTotal;
            @endphp
            <!-- Admin Full Breakdown -->
            <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm p-5 space-y-2.5">
                <h2 class="text-sm font-bold text-ldr-navy">Internal Admin Snapshot</h2>
                <div class="text-xs space-y-1.5">
                    <div class="flex justify-between"><span class="text-slate-500">Gross Fare Total</span><span class="font-bold">₹{{ number_format((float)$voucher->gross_fare_total, 2) }}</span></div>
                    @if((float)$voucher->ldr_commission_total > 0)
                        <div class="flex justify-between"><span class="text-slate-500">SLDR Commission Total</span><span class="font-bold text-emerald-700">₹{{ number_format((float)$voucher->ldr_commission_total, 2) }}</span></div>
                    @endif
                    @if((float)$voucher->agent_commission_total > 0)
                        <div class="flex justify-between"><span class="text-slate-500">Agent Commission Total</span><span class="font-bold text-blue-700">₹{{ number_format((float)$voucher->agent_commission_total, 2) }}</span></div>
                    @endif
                    @if((float)$voucher->platform_commission_total > 0)
                        <div class="flex justify-between"><span class="text-slate-500">Platform Commission Total</span><span class="font-bold text-indigo-700">₹{{ number_format((float)$voucher->platform_commission_total, 2) }}</span></div>
                    @endif
                    @if((float)$voucher->offline_owner_payable_total > 0 || (int)$voucher->offline_seats_count > 0)
                        <div class="flex justify-between border-t border-slate-100 pt-1.5"><span class="text-slate-500">Offline Bookings Payable ({{ $pdfPreviewDto->offlineSeatSummaryLabel() }})</span><span class="font-semibold text-ldr-navy">₹{{ number_format((float)$voucher->offline_owner_payable_total, 2) }}</span></div>
                    @endif
                    @if((float)$voucher->online_owner_payable_total > 0 || (int)$voucher->online_seats_count > 0)
                        <div class="flex justify-between {{ (float)$voucher->offline_owner_payable_total <= 0 && (int)$voucher->offline_seats_count <= 0 ? 'border-t border-slate-100 pt-1.5' : '' }}"><span class="text-slate-500">Online Platform Payable ({{ $pdfPreviewDto->onlineSeatSummaryLabel() }})</span><span class="font-semibold text-indigo-700">₹{{ number_format((float)$voucher->online_owner_payable_total, 2) }}</span></div>
                    @endif
                    <div class="flex justify-between border-t border-slate-100 pt-1.5"><span class="text-slate-600 font-semibold">Total Net Owner Payable</span><span class="font-bold text-ldr-navy">₹{{ number_format((float)$voucher->net_owner_payable, 2) }}</span></div>
                    @if((int)$voucher->bedsheet_qty > 0 || (float)$voucher->bedsheet_deduction_total > 0)
                        <div class="flex justify-between"><span class="text-slate-500">Bedsheet ({{ $voucher->bedsheet_qty }})</span><span class="text-rose-700">−₹{{ number_format((float)$voucher->bedsheet_deduction_total, 2) }}</span></div>
                    @endif
                    @if((int)$voucher->water_bottle_qty > 0 || (float)$voucher->water_bottle_deduction_total > 0)
                        <div class="flex justify-between"><span class="text-slate-500">Water Bottle ({{ $voucher->water_bottle_qty }})</span><span class="text-rose-700">−₹{{ number_format((float)$voucher->water_bottle_deduction_total, 2) }}</span></div>
                    @endif
                    @if($totalSuppliesAdmin > 0)
                        <div class="flex justify-between"><span class="text-slate-600 font-semibold">Final Owner Payable</span><span class="font-bold">₹{{ number_format((float)$voucher->final_owner_payable, 2) }}</span></div>
                    @endif
                    @if((float)$voucher->direct_owner_receipts_total > 0)
                        <div class="flex justify-between"><span class="text-slate-500">Direct Owner Receipts</span><span>−₹{{ number_format((float)$voucher->direct_owner_receipts_total, 2) }}</span></div>
                    @endif
                    @if((float)$voucher->earlier_owner_payments_total > 0)
                        <div class="flex justify-between"><span class="text-slate-500">Earlier Owner Payments</span><span>−₹{{ number_format((float)$voucher->earlier_owner_payments_total, 2) }}</span></div>
                    @endif
                    <div class="flex justify-between border-t border-slate-100 pt-1.5 text-sm"><span class="font-bold text-ldr-navy">Remaining Payable</span><span class="font-extrabold text-ldr-navy">₹{{ number_format((float)$voucher->remaining_payable, 2) }}</span></div>
                </div>
            </div>

            <!-- Owner-Facing DTO View (Confidential Commission Fields Strictly Omitted) -->
            <div class="rounded-2xl bg-sky-50/70 border border-sky-200 shadow-sm p-5 space-y-2.5">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold text-ldr-navy">Owner-Facing Voucher View</h2>
                    <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full bg-white border border-sky-200 text-sky-800">Internal Commissions Hidden</span>
                </div>
                <div class="text-xs space-y-1.5">
                    <div class="flex justify-between items-center">
                        <span class="text-slate-600">Bus Number</span>
                        <span class="px-2.5 py-0.5 rounded-md bg-[#fde047] border border-slate-900 font-extrabold text-slate-900 tracking-wide">{{ $pdfPreviewDto->busNumber }}</span>
                    </div>
                    @if($pdfPreviewDto->assignedRoute)
                        <div class="flex justify-between"><span class="text-slate-600">Assigned Route</span><span class="font-semibold text-ldr-navy">{{ $pdfPreviewDto->assignedRoute }}</span></div>
                    @endif
                    <div class="flex justify-between"><span class="text-slate-600">Sleeper / Sitting</span><span class="font-semibold text-ldr-navy">{{ $pdfPreviewDto->seatSummaryLabel() }}</span></div>
                    @if((float)$pdfPreviewDto->offlineOwnerPayableTotal > 0 || $pdfPreviewDto->offlineSeatsCount > 0)
                        <div class="flex justify-between"><span class="text-slate-600">Offline Bookings Payable ({{ $pdfPreviewDto->offlineSeatSummaryLabel() }})</span><span class="font-semibold text-ldr-navy">₹{{ number_format((float)$pdfPreviewDto->offlineOwnerPayableTotal, 2) }}</span></div>
                    @endif
                    @if((float)$pdfPreviewDto->onlineOwnerPayableTotal > 0 || $pdfPreviewDto->onlineSeatsCount > 0)
                        <div class="flex justify-between"><span class="text-slate-600">Online Platform Payable ({{ $pdfPreviewDto->onlineSeatSummaryLabel() }})</span><span class="font-semibold text-indigo-800">₹{{ number_format((float)$pdfPreviewDto->onlineOwnerPayableTotal, 2) }}</span></div>
                    @endif
                    <div class="flex justify-between border-t border-sky-200 pt-1"><span class="text-slate-700 font-semibold">Total Net Owner Payable</span><span class="font-bold text-ldr-navy">₹{{ number_format((float)$pdfPreviewDto->netOwnerPayable, 2) }}</span></div>
                    @if($totalSuppliesDto > 0)
                        <div class="flex justify-between"><span class="text-slate-600">Supplies Deducted</span><span class="text-rose-700">−₹{{ number_format($totalSuppliesDto, 2) }}</span></div>
                    @endif
                    @if($totalPriorDto > 0)
                        <div class="flex justify-between"><span class="text-slate-600">Direct Receipts + Earlier Payments</span><span>−₹{{ number_format($totalPriorDto, 2) }}</span></div>
                    @endif
                    <div class="flex justify-between border-t border-sky-200 pt-1.5 text-sm"><span class="font-bold text-ldr-navy">Owner Remaining Balance</span><span class="font-extrabold text-ldr-navy">₹{{ number_format((float)$pdfPreviewDto->remainingPayable, 2) }}</span></div>
                </div>
            </div>
        </div>

        <!-- Route-Wise Summary (Matches PDF Page 2+) -->
        @if(!empty($pdfPreviewDto->dailyRouteEntries))
            <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-ldr-navy">Route-Wise Summary (PDF Page 2+)</h2>
                    <span class="text-xs text-slate-500">Grouped by Date &bull; Route &bull; Channel (Offline/Online) &bull; Type (Sleeper/Sitting)</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-xs sm:text-sm">
                        <thead class="bg-slate-50 text-slate-500 uppercase text-[11px]">
                            <tr>
                                <th class="px-4 py-2.5 text-left font-semibold">Date</th>
                                <th class="px-4 py-2.5 text-left font-semibold">Route</th>
                                <th class="px-4 py-2.5 text-center font-semibold">Channel</th>
                                <th class="px-4 py-2.5 text-center font-semibold">Type</th>
                                <th class="px-4 py-2.5 text-center font-semibold">Tickets</th>
                                <th class="px-4 py-2.5 text-center font-semibold">Seats</th>
                                <th class="px-4 py-2.5 text-right font-semibold">Owner Payable</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($pdfPreviewDto->dailyRouteEntries as $row)
                                @php
                                    $isOnlineRow = $row['channel'] === 'online';
                                    $isSittingRow = $row['seat_type'] === 'sitting';
                                @endphp
                                <tr class="hover:bg-[#FDF6EE]/70">
                                    <td class="px-4 py-2.5 whitespace-nowrap font-medium text-slate-700">{{ \Carbon\Carbon::parse($row['travel_date'])->format('d M Y') }}</td>
                                    <td class="px-4 py-2.5 font-bold text-ldr-navy">{{ $row['route_name'] }}</td>
                                    <td class="px-4 py-2.5 text-center">
                                        <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $isOnlineRow ? 'bg-indigo-100 text-indigo-800 border border-indigo-200' : 'bg-slate-100 text-[#0F2744] border border-slate-300' }}">
                                            {{ $isOnlineRow ? 'Online' : 'Offline' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-2.5 text-center">
                                        <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $isSittingRow ? 'bg-teal-50 text-teal-800 border border-teal-200' : 'bg-[#FDF6EE] text-[#442E3A] border border-[#D4A574]/70' }}">
                                            {{ $isSittingRow ? 'Sitting' : 'Sleeper' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-2.5 text-center font-semibold text-slate-700">{{ $row['bookings_count'] }}</td>
                                    <td class="px-4 py-2.5 text-center font-bold text-ldr-navy">{{ $row['seats_count'] }}</td>
                                    <td class="px-4 py-2.5 text-right font-bold {{ $isOnlineRow ? 'text-indigo-700' : 'text-ldr-navy' }}">₹{{ number_format((float)$row['payable_total'], 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <!-- Included Voucher Bookings -->
        <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-sm font-bold text-ldr-navy">Included Voucher Bookings ({{ $voucher->voucherBookings->count() }})</h2>
                <span class="text-xs text-slate-500">Other Office bookings are never included</span>
            </div>
            @if($voucher->voucherBookings->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="min-w-full text-xs sm:text-sm">
                        <thead class="bg-slate-50 text-slate-500 uppercase text-[11px]">
                            <tr>
                                <th class="px-4 py-2.5 text-left font-semibold">Booking Ref</th>
                                <th class="px-4 py-2.5 text-left font-semibold">Travel Date</th>
                                <th class="px-4 py-2.5 text-left font-semibold">Route / Customer</th>
                                <th class="px-4 py-2.5 text-center font-semibold">Sleeper / Sitting</th>
                                <th class="px-4 py-2.5 text-right font-semibold">Gross</th>
                                <th class="px-4 py-2.5 text-right font-semibold">SLDR / Agent / Platform</th>
                                <th class="px-4 py-2.5 text-right font-semibold">Owner Share</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($voucher->voucherBookings as $vb)
                                @php
                                    $vbSummary = (string) ($vb->booking?->seat_numbers_summary ?? '');
                                    $vbCount = (int) $vb->number_of_seats_snapshot;
                                    $vbVoucherType = \App\DTOs\OwnerVoucherPdfDto::classifyVoucherSeatType($vbCount, $vbSummary);
                                    $vbSeatLabel = $vbVoucherType === 'sitting'
                                        ? ($vbCount . ' sitting')
                                        : ($vbCount . ' ' . ($vbCount === 1 ? 'sleeper' : 'sleepers'));
                                @endphp
                                <tr class="hover:bg-sky-50/40">
                                    <td class="px-4 py-3 font-bold text-sky-700">
                                        @if($vb->booking)
                                            <a href="{{ route('admin.bookings.show', $vb->booking) }}" class="hover:underline">{{ $vb->booking_reference_snapshot }}</a>
                                        @else
                                            {{ $vb->booking_reference_snapshot }}
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-slate-600">{{ $vb->travel_date_snapshot->format('d M Y') }}</td>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-ldr-navy">{{ $vb->booking?->route?->route_name ?? 'Route #'.$vb->route_id_snapshot }}</div>
                                        @if($vb->booking)
                                            <div class="text-[11px] text-slate-500">{{ $vb->booking->customer_name }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-center font-bold text-ldr-navy whitespace-nowrap">{{ $vbSeatLabel }}</td>
                                    <td class="px-4 py-3 text-right">₹{{ number_format((float)$vb->gross_fare_snapshot, 2) }}</td>
                                    <td class="px-4 py-3 text-right text-slate-600 whitespace-nowrap">
                                        ₹{{ number_format((float)$vb->ldr_commission_snapshot, 2) }}
                                        @if((float)$vb->agent_commission_snapshot > 0)
                                            <span class="text-[11px] text-blue-600">+ ₹{{ number_format((float)$vb->agent_commission_snapshot, 2) }} Agent</span>
                                        @endif
                                        @if((float)$vb->platform_commission_snapshot > 0)
                                            <span class="text-[11px] text-indigo-700">+ ₹{{ number_format((float)$vb->platform_commission_snapshot, 2) }} Platform</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right font-bold text-ldr-navy">₹{{ number_format((float)$vb->net_owner_payable_snapshot, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <x-admin.empty-state title="No bookings inside this voucher period" description="Direct Office and Agent bookings for this Bus inside the period will appear here." />
            @endif
        </div>

        <!-- Advances & Linked Owner Payments -->
        <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-sm font-bold text-ldr-navy">Linked Owner Payments &amp; Advances ({{ $applicablePayments->count() }})</h2>
                <button type="button" @click="payModalOpen = true" class="text-xs font-semibold text-sky-600">+ Record Payout</button>
            </div>
            @if($applicablePayments->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="min-w-full text-xs sm:text-sm">
                        <thead class="bg-slate-50 text-slate-500 uppercase text-[11px]">
                            <tr>
                                <th class="px-4 py-2.5 text-left font-semibold">Payment Ref</th>
                                <th class="px-4 py-2.5 text-left font-semibold">Date</th>
                                <th class="px-4 py-2.5 text-left font-semibold">Collected By</th>
                                <th class="px-4 py-2.5 text-left font-semibold">Mode / Reference</th>
                                <th class="px-4 py-2.5 text-left font-semibold">Status</th>
                                <th class="px-4 py-2.5 text-right font-semibold">Amount</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($applicablePayments as $op)
                                <tr>
                                    <td class="px-4 py-3 font-bold text-ldr-navy">{{ $op->payment_reference }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $op->payment_date->format('d M Y') }}</td>
                                    <td class="px-4 py-3 font-medium text-slate-700">{{ $op->collected_by_name ?: '—' }}</td>
                                    <td class="px-4 py-3 text-slate-600">
                                        {{ $op->payment_mode->label() }}
                                        @if($op->transaction_reference)
                                            <span class="text-[11px] text-slate-400">&bull; {{ $op->transaction_reference }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        @if($op->owner_voucher_id)
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Linked</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">Advance (Auto-Deducted)</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right font-bold text-emerald-700">₹{{ number_format((float)$op->amount, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <x-admin.empty-state title="No owner payouts or advances yet" description="Pre-voucher advances link automatically on finalization, or record a payout here." />
            @endif
        </div>

        <!-- Record Payout Modal -->
        <x-admin.modal name="payModalOpen" title="Record Owner Payout for {{ $voucher->voucher_number }}">
            <form method="POST" action="{{ route('admin.owner-payments.store') }}" class="space-y-3">
                @csrf
                <input type="hidden" name="bus_id" value="{{ $voucher->bus_id }}">
                <input type="hidden" name="owner_id" value="{{ $voucher->owner_id }}">
                <input type="hidden" name="owner_voucher_id" value="{{ $voucher->id }}">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Amount (₹) <span class="text-rose-500">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="amount" value="{{ $voucher->remaining_payable }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm font-semibold">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Payment Date <span class="text-rose-500">*</span></label>
                        <input type="date" name="payment_date" value="{{ date('Y-m-d') }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Mode</label>
                    <select name="payment_mode" x-model="payMode" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                        @foreach($paymentModes as $mode)
                            <option value="{{ $mode->value }}">{{ $mode->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div x-show="payMode === 'upi'" x-cloak>
                    <label class="block text-xs font-bold text-slate-700 mb-1">UPI Provider</label>
                    <select name="upi_provider" :disabled="payMode !== 'upi'" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                        <option value="">Select Provider</option>
                        @foreach($upiProviders as $upi)
                            <option value="{{ $upi->value }}">{{ $upi->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Collected By / Person Name</label>
                    <input type="text" name="collected_by_name" maxlength="120" placeholder="Person who collected money" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Transaction Reference</label>
                    <input type="text" name="transaction_reference" maxlength="100" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="payModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-ldr-navy text-white text-xs font-semibold">Record Payout</button>
                </div>
            </form>
        </x-admin.modal>

        <!-- Reopen Modal -->
        <x-admin.modal name="reopenModalOpen" title="Reopen Finalized Voucher">
            <form method="POST" action="{{ route('admin.owner-vouchers.reopen', $voucher) }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Reopen Reason</label>
                    <input type="text" name="reopen_reason" maxlength="255" placeholder="Reason for reopening finalized voucher..." class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="reopenModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold">Reopen Voucher</button>
                </div>
            </form>
        </x-admin.modal>

        @if($voucher->workflow_status->value === 'finalized')
            <!-- Password-Verified Finalized Voucher Delete Modal -->
            <x-admin.modal name="deleteModalOpen" title="Delete Finalized Voucher (Password Required)">
                <form method="POST" action="{{ route('admin.owner-vouchers.destroy', $voucher) }}" class="space-y-4">
                    @csrf
                    @method('DELETE')
                    <div class="rounded-xl bg-rose-50 border border-rose-200 p-3.5 text-xs text-rose-900 space-y-1.5">
                        <div class="font-bold">You are deleting voucher {{ $voucher->voucher_number }} ({{ $voucher->period_start_date->format('d M') }} – {{ $voucher->period_end_date->format('d M Y') }}).</div>
                        <ul class="list-disc pl-4 space-y-1 text-rose-800">
                            <li><strong>Underlying data stays safe:</strong> Bookings, seats, customer payments, supplies, and owner payments are <strong>NOT</strong> deleted.</li>
                            <li><strong>Recreate anytime:</strong> You can generate a new voucher for this exact same bus and period afterwards.</li>
                            <li><strong>Important (Advances/Payouts):</strong> Linked owner payments will be unlinked. If you already gave this voucher to the owner, recreate it before making next week's voucher so those unlinked payments don't auto-deduct in the next week.</li>
                        </ul>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Confirm Admin Password <span class="text-rose-500">*</span></label>
                        <input type="password" name="password" required autocomplete="current-password"
                               placeholder="Enter your Admin login password"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-rose-500/30">
                        @error('password')
                            <p class="text-xs font-semibold text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex justify-end gap-2 pt-1">
                        <button type="button" @click="deleteModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Cancel</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold">
                            Verify &amp; Delete Voucher
                        </button>
                    </div>
                </form>
            </x-admin.modal>
        @endif
    </div>
@endsection
