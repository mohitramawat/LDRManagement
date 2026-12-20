<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Other Office Report - {{ $office->office_name }}</title>
    <style>
        @page { margin: 22px 24px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #1e293b; line-height: 1.4; }
        .header { border-bottom: 2px solid #0f2c59; padding-bottom: 10px; margin-bottom: 14px; }
        .header-table { width: 100%; border-collapse: collapse; }
        .brand { font-size: 17px; font-weight: 700; color: #0f2c59; }
        .tagline { font-size: 9.5px; color: #64748b; }
        .doc-title { font-size: 13px; font-weight: 700; color: #0f2c59; text-align: right; }
        .doc-meta { font-size: 9.5px; color: #475569; text-align: right; }
        .box { border: 1px solid #cbd5e1; border-radius: 5px; padding: 10px 12px; margin-bottom: 12px; background: #f8fafc; }
        .summary-grid { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .summary-grid td { border: 1px solid #cbd5e1; padding: 7px 9px; width: 25%; background: #ffffff; }
        .s-label { font-size: 9px; color: #64748b; text-transform: uppercase; }
        .s-val { font-size: 12px; font-weight: 700; color: #0f2c59; margin-top: 2px; }
        h2 { font-size: 11.5px; font-weight: 700; color: #0f2c59; margin: 12px 0 6px; border-left: 3px solid #d4af37; padding-left: 8px; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        table.data th, table.data td { border: 1px solid #e2e8f0; padding: 5px 7px; font-size: 9.5px; }
        table.data th { background: #0f2c59; color: #ffffff; text-align: left; }
        table.data td.num, table.data th.num { text-align: right; }
        table.data tr.total td { background: #e0f2fe; font-weight: 700; color: #0f2c59; }
        .badge { display: inline-block; padding: 2px 7px; border-radius: 4px; font-size: 9px; font-weight: 700; background: #e0f2fe; color: #0369a1; }
        .footer { margin-top: 18px; border-top: 1px solid #e2e8f0; padding-top: 8px; font-size: 9px; color: #64748b; text-align: center; }
    </style>
</head>
<body>
    @php
        $sldrLogoPath = public_path('apple-touch-icon.png');
        $sldrLogoUri = file_exists($sldrLogoPath)
            ? 'data:image/png;base64,' . base64_encode((string) file_get_contents($sldrLogoPath))
            : null;
    @endphp
    <div class="header">
        <table class="header-table">
            <tr>
                <td>
                    <table style="border-collapse: collapse;">
                        <tr>
                            @if($sldrLogoUri)
                                <td style="padding-right: 10px; vertical-align: middle;">
                                    <img src="{{ $sldrLogoUri }}" width="40" height="40" alt="SLDR">
                                </td>
                            @endif
                            <td style="vertical-align: middle;">
                                <div class="brand">Shri L.D. Ramawat Travels</div>
                                <div class="tagline">Other Office Partner Commission &amp; Settlement Report</div>
                            </td>
                        </tr>
                    </table>
                </td>
                <td>
                    <div class="doc-title">{{ $office->office_name }}</div>
                    <div class="doc-meta">
                        Period: {{ $periodLabel }}<br>
                        Generated: {{ now()->format('d M Y, h:i A') }}
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <table class="summary-grid">
        <tr>
            <td>
                <div class="s-label">Total Tickets</div>
                <div class="s-val">{{ $report['total_tickets'] }}</div>
            </td>
            <td>
                <div class="s-label">Total Ticket Fare</div>
                <div class="s-val">₹{{ number_format((float) $report['total_fare'], 2) }}</div>
            </td>
            <td>
                <div class="s-label">Other Office Share (90%)</div>
                <div class="s-val">₹{{ number_format((float) $report['ledger']['payable'], 2) }}</div>
            </td>
            <td>
                <div class="s-label">SLDR Commission (10%)</div>
                <div class="s-val">₹{{ number_format((float) $report['ldr_commission_total'], 2) }}</div>
            </td>
        </tr>
        <tr>
            <td>
                <div class="s-label">Total Paid</div>
                <div class="s-val">₹{{ number_format((float) $report['ledger']['paid'], 2) }}</div>
            </td>
            <td>
                <div class="s-label">Remaining Payable</div>
                <div class="s-val">₹{{ number_format((float) $report['ledger']['remaining'], 2) }}</div>
            </td>
            <td>
                <div class="s-label">Excess Credit</div>
                <div class="s-val">₹{{ number_format((float) $report['ledger']['credit'], 2) }}</div>
            </td>
            <td>
                <div class="s-label">Manual Status</div>
                <div class="s-val"><span class="badge">{{ $report['ledger']['is_settled'] ? 'Manually Settled' : 'Open' }}</span></div>
            </td>
        </tr>
    </table>

    <h2>Booking Details ({{ $report['bookings']->count() }})</h2>
    @if($report['bookings']->isNotEmpty())
        <table class="data">
            <thead>
                <tr>
                    <th>Booking Ref</th>
                    <th>Travel Date</th>
                    <th>Passenger</th>
                    <th>From City</th>
                    <th>To City</th>
                    <th class="num">Seats</th>
                    <th class="num">Ticket Fare</th>
                    <th class="num">Office Share (90%)</th>
                    <th class="num">SLDR Comm. (10%)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($report['bookings'] as $b)
                    @php
                        $parts = explode(' - ', (string) $b->route_name_snapshot, 2);
                        $fromCity = $b->route?->origin_city ?? ($parts[0] ?? '—');
                        $toCity = $b->route?->destination_city ?? ($parts[1] ?? '—');
                    @endphp
                    <tr>
                        <td>{{ $b->booking_reference }}</td>
                        <td>{{ $b->travel_date->format('d M Y') }}</td>
                        <td>{{ $b->customer_name }}</td>
                        <td>{{ $fromCity }}</td>
                        <td>{{ $toCity }}</td>
                        <td class="num">{{ $b->number_of_seats }}</td>
                        <td class="num">₹{{ number_format((float) $b->total_fare, 2) }}</td>
                        <td class="num">₹{{ number_format((float) $b->other_office_share_amount, 2) }}</td>
                        <td class="num">₹{{ number_format((float) $b->ldr_commission_amount, 2) }}</td>
                    </tr>
                @endforeach
                <tr class="total">
                    <td colspan="6">Totals</td>
                    <td class="num">₹{{ number_format((float) $report['total_fare'], 2) }}</td>
                    <td class="num">₹{{ number_format((float) $report['ledger']['payable'], 2) }}</td>
                    <td class="num">₹{{ number_format((float) $report['ldr_commission_total'], 2) }}</td>
                </tr>
            </tbody>
        </table>
    @else
        <div class="box">No Other Office bookings recorded in the selected period.</div>
    @endif

    <h2>Payment History ({{ $report['payments']->count() }})</h2>
    @if($report['payments']->isNotEmpty())
        <table class="data">
            <thead>
                <tr>
                    <th>Payment Ref</th>
                    <th>Payment Date</th>
                    <th>Mode</th>
                    <th>Reference</th>
                    <th>Notes</th>
                    <th class="num">Amount (INR)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($report['payments'] as $p)
                    <tr>
                        <td>{{ $p->payment_reference }}</td>
                        <td>{{ $p->payment_date->format('d M Y') }}</td>
                        <td>{{ $p->payment_mode->label() }}</td>
                        <td>{{ $p->transaction_reference ?: '—' }}</td>
                        <td>{{ $p->notes ?: '—' }}</td>
                        <td class="num">₹{{ number_format((float) $p->amount, 2) }}</td>
                    </tr>
                @endforeach
                <tr class="total">
                    <td colspan="5">Total Paid in Period</td>
                    <td class="num">₹{{ number_format((float) $report['ledger']['paid'], 2) }}</td>
                </tr>
            </tbody>
        </table>
    @else
        <div class="box">No Other Office settlement payments recorded in the selected period.</div>
    @endif

    <div class="footer">
        Generated on {{ now()->format('d M Y') }} &bull; Shri L.D. Ramawat Travels Management System &bull; Strictly Other Office Ledger (Isolated from Owner Ledger)
    </div>
</body>
</html>
