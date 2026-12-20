<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Monthly Office Report - {{ $monthLabel }}</title>
    <style>
        @page { margin: 0 0 28px 0; }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9.2px;
            color: #1e293b;
            line-height: 1.42;
            background: #ffffff;
            margin: 0;
            padding: 0;
        }
        .top-banner {
            width: 100%;
            display: block;
        }
        .page-body {
            padding: 0 26px 10px 26px;
        }
        .page-break {
            page-break-before: always;
            padding: 22px 26px 10px 26px;
        }

        /* Fixed Running Footer */
        .running-footer {
            position: fixed;
            bottom: -22px;
            left: 26px;
            right: 26px;
            border-top: 1px solid #cbd5e1;
            padding-top: 5px;
            font-size: 7.7px;
            color: #64748b;
        }
        .running-footer table {
            width: 100%;
            border-collapse: collapse;
        }
        .pg-counter:after {
            content: "Page " counter(page);
            font-weight: 700;
            color: #0F766E;
        }

        /* Executive Title Strip (Distinct Modern Digest Look — NOT Owner Voucher Ribbon) */
        .exec-header {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin-top: -10px;
            margin-bottom: 13px;
            border-top: 3px solid #0F766E;
            border-bottom: 1px solid #cbd5e1;
            background: #F8FAFC;
        }
        .exec-header td {
            padding: 11px 14px;
            vertical-align: middle;
        }
        .exec-kicker {
            font-size: 7.4px;
            font-weight: 700;
            letter-spacing: 1.2px;
            text-transform: uppercase;
            color: #0F766E;
        }
        .exec-title {
            font-family: DejaVu Serif, Georgia, serif;
            font-size: 19px;
            font-weight: 700;
            color: #0F2744;
            line-height: 1.15;
            margin-top: 2px;
        }
        .exec-sub {
            font-size: 8.2px;
            color: #64748b;
            margin-top: 2px;
        }
        .exec-badge {
            display: inline-block;
            background: #0F766E;
            color: #ffffff;
            border-radius: 12px;
            padding: 3px 10px;
            font-size: 7.6px;
            font-weight: 700;
            letter-spacing: 0.4px;
            text-transform: uppercase;
        }
        .exec-period {
            font-size: 9.8px;
            font-weight: 700;
            color: #0F2744;
            margin-top: 5px;
        }
        .exec-gen {
            font-size: 7.5px;
            color: #64748b;
            margin-top: 1px;
        }

        /* 4 Hero KPI Cards (Top Colored Accent Bar Style) */
        .kpi-row {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin-bottom: 13px;
        }
        .kpi-box {
            width: 23.5%;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 8px 10px 9px 10px;
            vertical-align: top;
        }
        .kpi-blue { border-top: 3px solid #2563EB; }
        .kpi-teal { border-top: 3px solid #0F766E; }
        .kpi-rose { border-top: 3px solid #E11D48; }
        .kpi-net-pos {
            background: #F0FDFA;
            border: 1px solid #99F6E4;
            border-top: 3px solid #0F766E;
        }
        .kpi-net-neg {
            background: #FFF1F2;
            border: 1px solid #FECDD3;
            border-top: 3px solid #E11D48;
        }
        .kpi-sp { width: 2%; }
        .kpi-lbl {
            font-size: 7px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.45px;
            color: #64748b;
        }
        .kpi-num {
            font-size: 13.5px;
            font-weight: 700;
            color: #0F2744;
            margin-top: 3px;
            white-space: nowrap;
        }
        .kpi-num-teal { color: #0F766E; }
        .kpi-num-rose { color: #BE123C; }
        .kpi-hint {
            font-size: 7.2px;
            color: #64748b;
            margin-top: 2px;
        }

        /* Section Headers */
        .sec-head {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0 5px 0;
            border-bottom: 1.5px solid #e2e8f0;
            padding-bottom: 3px;
        }
        .sec-title {
            font-family: DejaVu Serif, Georgia, serif;
            font-size: 11.4px;
            font-weight: 700;
            color: #0F2744;
            padding-bottom: 4px;
        }
        .sec-tag {
            font-size: 7.2px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #0F766E;
            text-align: right;
            padding-bottom: 4px;
        }

        /* Clean Horizontal-Rule Report Tables (Magazine Style) */
        table.clean {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        table.clean thead { display: table-header-group; }
        table.clean tr { page-break-inside: avoid; }
        table.clean th {
            font-size: 7.6px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #475569;
            background: #F1F5F9;
            padding: 6px 8px;
            text-align: left;
            border-top: 1px solid #cbd5e1;
            border-bottom: 1.5px solid #0F766E;
        }
        table.clean td {
            padding: 5.5px 8px;
            font-size: 8.8px;
            color: #334155;
            border-bottom: 1px solid #e2e8f0;
        }
        table.clean tr.alt td { background: #F8FAFC; }
        table.clean tr.sum-row td {
            background: #F0FDFA;
            font-weight: 700;
            color: #0F2744;
            border-top: 1.5px solid #0F766E;
            border-bottom: 1.5px solid #0F766E;
        }
        .num { text-align: right; white-space: nowrap; }
        .ctr { text-align: center; white-space: nowrap; }

        /* 2-Column Side-by-Side Executive Cards */
        .two-col {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin: 6px 0 10px 0;
        }
        .panel-td {
            width: 48.5%;
            background: #F8FAFC;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 10px 12px;
            vertical-align: top;
        }
        .panel-gap { width: 3%; }
        .panel-h {
            font-size: 9px;
            font-weight: 700;
            color: #0F2744;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            border-bottom: 1px solid #cbd5e1;
            padding-bottom: 5px;
            margin-bottom: 7px;
        }
        .mini-row {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 4px;
        }
        .mini-row td {
            font-size: 8.6px;
            padding: 2px 0;
            color: #334155;
        }
        .bar-track {
            width: 100%;
            height: 5px;
            background: #e2e8f0;
            border-radius: 3px;
            margin-bottom: 6px;
        }
        .bar-fill {
            height: 5px;
            border-radius: 3px;
        }
        .pnl-total-row {
            border-top: 1.5px solid #0F766E;
            padding-top: 6px;
            margin-top: 5px;
        }

        /* Outflow 4-Chip Strip */
        .flow-strip {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin-top: 5px;
            margin-bottom: 8px;
        }
        .flow-chip {
            width: 23.5%;
            background: #F8FAFC;
            border: 1px solid #e2e8f0;
            border-left: 3px solid #D4A574;
            border-radius: 6px;
            padding: 6px 9px;
            vertical-align: top;
        }
        .flow-lbl {
            font-size: 7px;
            font-weight: 700;
            text-transform: uppercase;
            color: #64748b;
        }
        .flow-val {
            font-size: 11px;
            font-weight: 700;
            color: #0F2744;
            margin-top: 2px;
            white-space: nowrap;
        }
        .empty-note {
            background: #F8FAFC;
            border: 1px dashed #cbd5e1;
            border-radius: 6px;
            padding: 8px 11px;
            font-size: 8.4px;
            color: #64748b;
            text-align: center;
            margin-bottom: 10px;
        }

        .tag-other-office {
            display: inline-block;
            background: #FEF3C7;
            color: #92400E;
            border: 1px solid #FCD34D;
            border-radius: 7px;
            padding: 1px 6px;
            font-size: 6.6px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            margin-left: 5px;
            vertical-align: middle;
        }
        .route-sub {
            display: inline-block;
            background: #EEF5FF;
            color: #1E3A5F;
            border: 1px solid #C7DAF3;
            border-radius: 7px;
            padding: 1px 6px;
            font-size: 6.8px;
            font-weight: 700;
            margin-left: 5px;
            vertical-align: middle;
        }
        /* Page 2 Top Strip */
        .p2-head {
            width: 100%;
            border-collapse: collapse;
            border-top: 3px solid #0F766E;
            border-bottom: 1px solid #cbd5e1;
            background: #F8FAFC;
            margin-bottom: 12px;
        }
        .p2-head td {
            padding: 9px 12px;
            vertical-align: middle;
        }
    </style>
</head>
<body>
    @php
        $jpgBannerPath = public_path('assets/images/VoucherPgTopBar-pdf.jpg');
        $pngBannerPath = public_path('assets/images/VoucherPgTopBar.png');
        $bannerDataUri = file_exists($jpgBannerPath)
            ? 'data:image/jpeg;base64,' . base64_encode((string) file_get_contents($jpgBannerPath))
            : (file_exists($pngBannerPath)
                ? 'data:image/png;base64,' . base64_encode((string) file_get_contents($pngBannerPath))
                : null);

        $sldrLogoPath = public_path('apple-touch-icon.png');
        $sldrLogoUri = file_exists($sldrLogoPath)
            ? 'data:image/png;base64,' . base64_encode((string) file_get_contents($sldrLogoPath))
            : null;

        $netIncome = (float) $summary['net_office_income'];
        $totalIncome = (float) $summary['ldr_commission_income'];
        $totalExpenses = (float) $summary['office_expenses'];
        $officeCollection = max(0.0, (float) $summary['office_collection']);
        $marginPct = $totalIncome > 0 ? round(($netIncome / $totalIncome) * 100, 1) : 0.0;

        $totalChBookings = 0;
        $totalChSeats = 0;
        $totalChGross = 0.0;
        $totalChLdr = 0.0;
        $totalChCut = 0.0;
        $totalChOwner = 0.0;
        foreach ($metrics['channels'] as $ch) {
            $totalChBookings += (int) $ch['bookings'];
            $totalChSeats += (int) $ch['seats'];
            $totalChGross += (float) $ch['gross_fare'];
            $totalChLdr += (float) $ch['ldr_commission'];
            $totalChCut += (float) $ch['third_party_cut'];
            $totalChOwner += (float) $ch['owner_share'];
        }

        $barColors = ['#0F766E', '#2563EB', '#4F46E5', '#D97706', '#64748B'];
        $hasPage2 = count($busBreakdown) > 0 || $expenseRows->count() > 0 || $ownerPayoutRows->count() > 0 || $otherOfficePayoutRows->count() > 0;
    @endphp

    <!-- Fixed Running Footer -->
    <div class="running-footer">
        <table>
            <tr>
                <td width="80%">
                    <strong style="color: #0F2744;">Shri L.D. Ramawat Travels</strong> &bull;
                    Monthly Office Report ({{ $monthLabel }}) &bull;
                    Internal Management Copy
                </td>
                <td width="20%" style="text-align: right;">
                    <span class="pg-counter"></span>
                </td>
            </tr>
        </table>
    </div>

    <!-- ==================== PAGE 1: EXECUTIVE MONTHLY DIGEST ==================== -->
    @if($bannerDataUri)
        <img src="{{ $bannerDataUri }}" alt="Shri L.D. Ramawat Travels" class="top-banner">
    @endif

    <div class="page-body">
        <!-- Executive Header -->
        <table class="exec-header">
            <tr>
                <td width="64%">
                    <table style="border-collapse: collapse;">
                        <tr>
                            @if($sldrLogoUri)
                                <td width="48" style="padding: 0 11px 0 0; vertical-align: middle;">
                                    <img src="{{ $sldrLogoUri }}" width="44" height="44" alt="SLDR">
                                </td>
                            @endif
                            <td style="padding: 0; vertical-align: middle;">
                                <div class="exec-kicker">Monthly Office Financial Report</div>
                                <div class="exec-title">{{ $monthLabel }}</div>
                                <div class="exec-sub">Shri L.D. Ramawat Travels &bull; Complete Income, Collection &amp; Expense Summary</div>
                            </td>
                        </tr>
                    </table>
                </td>
                <td width="36%" style="text-align: right;">
                    <span class="exec-badge">Internal Copy</span>
                    <div class="exec-period">{{ $periodLabel }}</div>
                    <div class="exec-gen">Generated {{ now()->format('d M Y, h:i A') }}</div>
                </td>
            </tr>
        </table>

        <!-- 4 Hero KPI Cards -->
        <table class="kpi-row">
            <tr>
                <td class="kpi-box kpi-blue">
                    <div class="kpi-lbl">Gross Ticket Sales</div>
                    <div class="kpi-num">&#8377;{{ number_format((float) $summary['gross_ticket_sales'], 2) }}</div>
                    <div class="kpi-hint">{{ $summary['total_bookings'] }} bookings &bull; {{ $summary['total_seats_sold'] }} seats</div>
                </td>
                <td class="kpi-sp"></td>
                <td class="kpi-box kpi-teal">
                    <div class="kpi-lbl">SLDR Income Earned</div>
                    <div class="kpi-num kpi-num-teal">&#8377;{{ number_format($totalIncome, 2) }}</div>
                    <div class="kpi-hint">Off &#8377;{{ number_format((float) $summary['offline_ldr_commission'], 0) }} &bull; Onl &#8377;{{ number_format((float) $summary['online_ldr_commission'], 0) }}</div>
                </td>
                <td class="kpi-sp"></td>
                <td class="kpi-box kpi-rose">
                    <div class="kpi-lbl">Office Expenses</div>
                    <div class="kpi-num kpi-num-rose">&#8377;{{ number_format($totalExpenses, 2) }}</div>
                    <div class="kpi-hint">{{ $expenseRows->count() }} expense {{ $expenseRows->count() === 1 ? 'entry' : 'entries' }}</div>
                </td>
                <td class="kpi-sp"></td>
                <td class="kpi-box {{ $netIncome >= 0 ? 'kpi-net-pos' : 'kpi-net-neg' }}">
                    <div class="kpi-lbl">Net Office Income</div>
                    <div class="kpi-num {{ $netIncome >= 0 ? 'kpi-num-teal' : 'kpi-num-rose' }}">
                        {{ $netIncome < 0 ? '&#8722;' : '' }}&#8377;{{ number_format(abs($netIncome), 2) }}
                    </div>
                    <div class="kpi-hint">Margin: {{ $marginPct }}% of SLDR income</div>
                </td>
            </tr>
        </table>

        <!-- Section 1: Earnings by Channel -->
        <table class="sec-head">
            <tr>
                <td class="sec-title">1. Earnings by Booking Channel</td>
                <td class="sec-tag">Revenue &amp; Earnings</td>
            </tr>
        </table>
        <table class="clean">
            <thead>
                <tr>
                    <th width="22%">Booking Channel</th>
                    <th class="ctr" width="9%">Tickets</th>
                    <th class="ctr" width="8%">Seats</th>
                    <th class="num" width="15%">Gross Fare</th>
                    <th class="num" width="15%">SLDR Comm.</th>
                    <th class="num" width="16%">Agent / Plat. / Partner</th>
                    <th class="num" width="15%">Owner Share</th>
                </tr>
            </thead>
            <tbody>
                @foreach($metrics['channels'] as $idx => $ch)
                    <tr class="{{ $idx % 2 === 1 ? 'alt' : '' }}">
                        <td style="font-weight: 700; color: #0F2744;">{{ $ch['label'] }}</td>
                        <td class="ctr">{{ $ch['bookings'] }}</td>
                        <td class="ctr">{{ $ch['seats'] }}</td>
                        <td class="num">&#8377;{{ number_format((float) $ch['gross_fare'], 2) }}</td>
                        <td class="num" style="font-weight: 700; color: #0F766E;">&#8377;{{ number_format((float) $ch['ldr_commission'], 2) }}</td>
                        <td class="num">&#8377;{{ number_format((float) $ch['third_party_cut'], 2) }}</td>
                        <td class="num">&#8377;{{ number_format((float) $ch['owner_share'], 2) }}</td>
                    </tr>
                @endforeach
                <tr class="sum-row">
                    <td>Total All Channels</td>
                    <td class="ctr">{{ $totalChBookings }}</td>
                    <td class="ctr">{{ $totalChSeats }}</td>
                    <td class="num">&#8377;{{ number_format($totalChGross, 2) }}</td>
                    <td class="num" style="color: #0F766E;">&#8377;{{ number_format($totalChLdr, 2) }}</td>
                    <td class="num">&#8377;{{ number_format($totalChCut, 2) }}</td>
                    <td class="num">&#8377;{{ number_format($totalChOwner, 2) }}</td>
                </tr>
            </tbody>
        </table>

        <!-- Section 2: Money Flow & Profit/Loss -->
        <table class="two-col">
            <tr>
                <td class="panel-td">
                    <div class="panel-h">2. Money Received &bull; Collection Modes</div>
                    @foreach($metrics['modes'] as $idx => $mode)
                        @php
                            $mAmt = (float) $mode['amount'];
                            $pct = $officeCollection > 0 ? min(100, max(0, round(($mAmt / $officeCollection) * 100, 1))) : 0;
                        @endphp
                        @if($mAmt > 0 || $idx < 3)
                            <table class="mini-row">
                                <tr>
                                    <td style="font-weight: 700; color: #0F2744;">{{ $mode['label'] }}</td>
                                    <td class="num" style="font-weight: 700;">&#8377;{{ number_format($mAmt, 2) }} <span style="font-size: 7.4px; color: #64748b;">({{ $pct }}%)</span></td>
                                </tr>
                            </table>
                            <div class="bar-track">
                                <div class="bar-fill" style="width: {{ $pct }}%; background: {{ $barColors[$idx] ?? '#64748B' }};"></div>
                            </div>
                        @endif
                    @endforeach
                    <table class="mini-row pnl-total-row">
                        <tr>
                            <td style="font-weight: 700; color: #0F2744;">Total Office Collection</td>
                            <td class="num" style="font-weight: 700; color: #0F766E; font-size: 9.8px;">&#8377;{{ number_format($officeCollection, 2) }}</td>
                        </tr>
                        <tr>
                            <td style="font-size: 7.7px; color: #64748b;">Direct Owner / Driver (Outside Office)</td>
                            <td class="num" style="font-size: 7.7px; color: #64748b;">&#8377;{{ number_format((float) $metrics['direct_owner_receipts'], 2) }}</td>
                        </tr>
                    </table>
                </td>
                <td class="panel-gap"></td>
                <td class="panel-td">
                    <div class="panel-h">3. Profit &amp; Loss Summary</div>
                    <table class="mini-row">
                        <tr>
                            <td>Offline SLDR Commission</td>
                            <td class="num" style="font-weight: 700; color: #0F2744;">&#8377;{{ number_format((float) $summary['offline_ldr_commission'], 2) }}</td>
                        </tr>
                        <tr>
                            <td>Online Platform SLDR Commission</td>
                            <td class="num" style="font-weight: 700; color: #3730A3;">&#8377;{{ number_format((float) $summary['online_ldr_commission'], 2) }}</td>
                        </tr>
                        <tr style="border-top: 1px solid #cbd5e1;">
                            <td style="font-weight: 700; color: #0F2744; padding-top: 5px;">Total SLDR Income</td>
                            <td class="num" style="font-weight: 700; color: #0F766E; padding-top: 5px;">&#8377;{{ number_format($totalIncome, 2) }}</td>
                        </tr>
                        <tr>
                            <td>Less: Monthly Office Expenses</td>
                            <td class="num" style="font-weight: 700; color: #BE123C;">&#8722;&#8377;{{ number_format($totalExpenses, 2) }}</td>
                        </tr>
                    </table>
                    <table class="mini-row pnl-total-row">
                        <tr>
                            <td style="font-weight: 700; font-size: 9.8px; color: #0F2744;">Net Office Income</td>
                            <td class="num" style="font-weight: 700; font-size: 11px; color: {{ $netIncome >= 0 ? '#0F766E' : '#BE123C' }};">
                                {{ $netIncome < 0 ? '&#8722;' : '' }}&#8377;{{ number_format(abs($netIncome), 2) }}
                            </td>
                        </tr>
                        <tr>
                            <td style="font-size: 7.7px; color: #64748b;">Excluded: Platform Fee (RedBus / AbhiBus)</td>
                            <td class="num" style="font-size: 7.7px; color: #64748b;">&#8377;{{ number_format((float) $summary['online_platform_commission_total'], 2) }}</td>
                        </tr>
                        <tr>
                            <td style="font-size: 7.7px; color: #64748b;">Excluded: Agent Commission Total</td>
                            <td class="num" style="font-size: 7.7px; color: #64748b;">&#8377;{{ number_format((float) $summary['agent_commission_total'], 2) }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        <!-- Section 4: Outflows & Expense Summary -->
        <table class="sec-head">
            <tr>
                <td class="sec-title">4. Outflows, Expenses &amp; Pending Balances</td>
                <td class="sec-tag">Outflows &amp; Expenses</td>
            </tr>
        </table>
        <table class="flow-strip">
            <tr>
                <td class="flow-chip">
                    <div class="flow-lbl">Owner Payouts Paid</div>
                    <div class="flow-val">&#8377;{{ number_format((float) $metrics['owner_paid_total'], 2) }}</div>
                </td>
                <td class="kpi-sp"></td>
                <td class="flow-chip">
                    <div class="flow-lbl">Other Office Paid</div>
                    <div class="flow-val">&#8377;{{ number_format((float) $metrics['other_office_paid_total'], 2) }}</div>
                </td>
                <td class="kpi-sp"></td>
                <td class="flow-chip">
                    <div class="flow-lbl">Daily Supplies Issued</div>
                    <div class="flow-val">&#8377;{{ number_format((float) $metrics['supplies_total'], 2) }}</div>
                </td>
                <td class="kpi-sp"></td>
                <td class="flow-chip" style="border-left-color: #E11D48;">
                    <div class="flow-lbl">Open Owner + Partner Due</div>
                    <div class="flow-val" style="color: #BE123C;">&#8377;{{ number_format((float) $summary['pending_owner_payable'] + (float) $summary['pending_other_office_payable'], 2) }}</div>
                </td>
            </tr>
        </table>

        @if(count($expenseByCategory) > 0)
            <table class="clean">
                <thead>
                    <tr>
                        <th width="50%">Expense Category</th>
                        <th class="ctr" width="15%">Entries</th>
                        <th class="num" width="17%">Share %</th>
                        <th class="num" width="18%">Amount (INR)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($expenseByCategory as $idx => $cat)
                        @php $cPct = $totalExpenses > 0 ? round(((float) $cat['amount'] / $totalExpenses) * 100, 1) : 0; @endphp
                        <tr class="{{ $idx % 2 === 1 ? 'alt' : '' }}">
                            <td style="font-weight: 700; color: #0F2744;">{{ $cat['name'] }}</td>
                            <td class="ctr">{{ $cat['count'] }}</td>
                            <td class="num">{{ $cPct }}%</td>
                            <td class="num" style="font-weight: 700; color: #BE123C;">&#8377;{{ number_format((float) $cat['amount'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <div class="empty-note">No office expenses recorded for {{ $monthLabel }}.</div>
        @endif
    </div>

    <!-- ==================== PAGE 2+: DETAILED PERFORMANCE & LEDGER ==================== -->
    @if($hasPage2)
        <div class="page-break">
            <table class="p2-head">
                <tr>
                    <td width="65%">
                        <div class="exec-kicker">Detailed Monthly Breakdown</div>
                        <div style="font-family: DejaVu Serif, Georgia, serif; font-size: 14.5px; font-weight: 700; color: #0F2744;">
                            Bus &amp; Transaction Summary &bull; {{ $monthLabel }}
                        </div>
                    </td>
                    <td width="35%" style="text-align: right; font-size: 8.5px; color: #475569; font-weight: 700;">
                        Shri L.D. Ramawat Travels<br>
                        <span style="color: #0F766E;">{{ $periodLabel }}</span>
                    </td>
                </tr>
            </table>

            @if(count($busBreakdown) > 0)
                <table class="sec-head">
                    <tr>
                        <td class="sec-title">5. Bus-Wise Earnings Breakdown</td>
                        <td class="sec-tag">{{ count($busBreakdown) }} {{ count($busBreakdown) === 1 ? 'Entry' : 'Entries' }}</td>
                    </tr>
                </table>
                <table class="clean">
                    <thead>
                        <tr>
                            <th width="36%">Bus Number / Office</th>
                            <th class="ctr" width="9%">Tickets</th>
                            <th class="ctr" width="8%">Seats</th>
                            <th class="num" width="15%">Gross Fare</th>
                            <th class="num" width="15%">SLDR Comm.</th>
                            <th class="num" width="17%">Agent / Plat. / Partner</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($busBreakdown as $idx => $row)
                            <tr class="{{ $idx % 2 === 1 ? 'alt' : '' }}">
                                <td style="font-weight: 700; color: #0F2744; vertical-align: middle;">
                                    <span style="vertical-align: middle;">{{ $row['label'] }}</span>
                                    @if(!empty($row['is_other_office']))
                                        <span class="tag-other-office">Other Booking Office</span>
                                    @elseif(!empty($row['assigned_route']))
                                        <span class="route-sub">{{ $row['assigned_route'] }}</span>
                                    @endif
                                </td>
                                <td class="ctr">{{ $row['count'] }}</td>
                                <td class="ctr">{{ $row['seats'] }}</td>
                                <td class="num">&#8377;{{ number_format((float) $row['gross_fare'], 2) }}</td>
                                <td class="num" style="font-weight: 700; color: #0F766E;">&#8377;{{ number_format((float) $row['ldr_commission'], 2) }}</td>
                                <td class="num">&#8377;{{ number_format((float) $row['agent_commission'] + (float) ($row['platform_commission'] ?? 0) + (float) $row['other_office_share'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            @if($expenseRows->count() > 0)
                <table class="sec-head">
                    <tr>
                        <td class="sec-title">6. Itemized Office Expenses</td>
                        <td class="sec-tag">{{ $expenseRows->count() }} {{ $expenseRows->count() === 1 ? 'Entry' : 'Entries' }}</td>
                    </tr>
                </table>
                <table class="clean">
                    <thead>
                        <tr>
                            <th width="14%">Date</th>
                            <th width="22%">Category</th>
                            <th width="32%">Title / Notes</th>
                            <th width="14%">Mode</th>
                            <th class="num" width="18%">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($expenseRows as $idx => $exp)
                            <tr class="{{ $idx % 2 === 1 ? 'alt' : '' }}">
                                <td>{{ $exp->expense_date->format('d M Y') }}</td>
                                <td style="font-weight: 700; color: #0F2744;">{{ $exp->category?->name ?? '—' }}</td>
                                <td>{{ $exp->title ?: ($exp->notes ?: '—') }}</td>
                                <td>{{ $exp->payment_mode?->label() ?? '—' }}</td>
                                <td class="num" style="font-weight: 700; color: #BE123C;">&#8377;{{ number_format((float) $exp->amount, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            @if($ownerPayoutRows->count() > 0 || $otherOfficePayoutRows->count() > 0)
                <table class="sec-head">
                    <tr>
                        <td class="sec-title">7. Monthly Owner &amp; Partner Payouts</td>
                        @php $totalPayoutEntries = $ownerPayoutRows->count() + $otherOfficePayoutRows->count(); @endphp
                        <td class="sec-tag">{{ $totalPayoutEntries }} {{ $totalPayoutEntries === 1 ? 'Payout' : 'Payouts' }}</td>
                    </tr>
                </table>
                <table class="clean">
                    <thead>
                        <tr>
                            <th width="14%">Date</th>
                            <th width="16%">Type</th>
                            <th width="30%">Recipient / Bus</th>
                            <th width="18%">Mode / Collector</th>
                            <th class="num" width="22%">Amount Paid</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $pIdx = 0; @endphp
                        @foreach($ownerPayoutRows as $op)
                            <tr class="{{ $pIdx++ % 2 === 1 ? 'alt' : '' }}">
                                <td>{{ $op->payment_date->format('d M Y') }}</td>
                                <td style="font-weight: 700; color: #0F2744;">Bus Owner</td>
                                <td>{{ $op->owner_name_snapshot }} ({{ $op->bus_number_snapshot }})</td>
                                <td>{{ $op->payment_mode->label() }}{{ $op->collected_by_name ? ' • ' . $op->collected_by_name : '' }}</td>
                                <td class="num" style="font-weight: 700; color: #0F766E;">&#8377;{{ number_format((float) $op->amount, 2) }}</td>
                            </tr>
                        @endforeach
                        @foreach($otherOfficePayoutRows as $oop)
                            <tr class="{{ $pIdx++ % 2 === 1 ? 'alt' : '' }}">
                                <td>{{ $oop->payment_date->format('d M Y') }}</td>
                                <td style="font-weight: 700; color: #B45309;">Other Office</td>
                                <td>{{ $oop->otherOffice?->office_name ?? 'Partner Office' }}</td>
                                <td>{{ $oop->payment_mode->label() }}</td>
                                <td class="num" style="font-weight: 700; color: #0F766E;">&#8377;{{ number_format((float) $oop->amount, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    @endif
</body>
</html>
