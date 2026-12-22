<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Owner Voucher {{ $dto->voucherNumber }}</title>
    <style>
        @page { margin: 0 0 28px 0; }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9.5px;
            color: #1e293b;
            line-height: 1.4;
            background: #ffffff;
            margin: 0;
            padding: 0;
        }
        .top-banner {
            width: 100%;
            display: block;
        }
        .wrap {
            padding: 0 26px 64px 26px;
        }
        .page-break {
            page-break-before: always;
            padding: 22px 26px 10px 26px;
        }

        /* Fixed Running Footer on Every Page */
        .running-footer {
            position: fixed;
            bottom: -22px;
            left: 26px;
            right: 26px;
            border-top: 1.5px solid #D4A574;
            padding-top: 5px;
            font-size: 7.9px;
            color: #64748b;
        }
        .running-footer-tbl {
            width: 100%;
            border-collapse: collapse;
        }
        .pg-counter:after {
            content: "Page " counter(page);
            font-weight: 700;
            color: #0F2744;
        }

        /* Branded Ribbon Header (border-collapse: separate for razor-sharp DomPDF corners) */
        .ribbon {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin-top: -8px;
            margin-bottom: 11px;
        }
        .ribbon-left {
            width: 42%;
            background: #0F2744;
            color: #ffffff;
            padding: 11px 15px;
            vertical-align: middle;
            border-top: 1.5px solid #D4A574;
            border-left: 1.5px solid #D4A574;
            border-bottom: 1.5px solid #D4A574;
            border-right: 2.5px solid #D4A574;
            border-top-left-radius: 11px;
            border-bottom-left-radius: 11px;
        }
        .ribbon-left-tbl {
            width: 100%;
            border-collapse: collapse;
        }
        .ribbon-title {
            font-family: DejaVu Serif, Georgia, serif;
            font-size: 17px;
            font-weight: 700;
            color: #ffffff;
            letter-spacing: 0.2px;
            line-height: 1.12;
        }
        .ribbon-sub {
            font-family: DejaVu Serif, Georgia, serif;
            font-style: italic;
            font-size: 8.6px;
            color: #D4A574;
            margin-top: 2px;
        }
        .ribbon-right {
            width: 58%;
            background: #F2F6FC;
            padding: 8px 13px;
            vertical-align: middle;
            border-top: 1.5px solid #D4A574;
            border-right: 1.5px solid #D4A574;
            border-bottom: 1.5px solid #D4A574;
            border-left: 0;
            border-top-right-radius: 11px;
            border-bottom-right-radius: 11px;
        }
        .meta-inner {
            width: 100%;
            border-collapse: collapse;
        }
        .voucher-pill {
            background: #ffffff;
            border: 1px solid #D4A574;
            border-radius: 9px;
            padding: 5px 9px;
            text-align: center;
        }
        .meta-label {
            font-size: 7.2px;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            font-weight: 700;
        }
        .meta-val-voucher {
            font-size: 9.6px;
            font-weight: 700;
            color: #0F2744;
            white-space: nowrap;
            letter-spacing: 0.2px;
            margin-top: 2px;
        }
        .meta-val-period {
            font-size: 9.5px;
            font-weight: 700;
            color: #0F2744;
            white-space: nowrap;
            margin-top: 2px;
        }

        /* Compact Page 2+ Header Ribbon */
        .p2-ribbon {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin-bottom: 12px;
        }
        .p2-left {
            width: 56%;
            background: #0F2744;
            color: #ffffff;
            padding: 10px 15px;
            vertical-align: middle;
            border-top: 1.5px solid #D4A574;
            border-left: 1.5px solid #D4A574;
            border-bottom: 1.5px solid #D4A574;
            border-right: 2.5px solid #D4A574;
            border-top-left-radius: 10px;
            border-bottom-left-radius: 10px;
        }
        .p2-right {
            width: 44%;
            background: #F2F6FC;
            padding: 9px 14px;
            vertical-align: middle;
            border-top: 1.5px solid #D4A574;
            border-right: 1.5px solid #D4A574;
            border-bottom: 1.5px solid #D4A574;
            border-left: 0;
            border-top-right-radius: 10px;
            border-bottom-right-radius: 10px;
            text-align: right;
        }
        .p2-title {
            font-family: DejaVu Serif, Georgia, serif;
            font-size: 14.5px;
            font-weight: 700;
            color: #ffffff;
            line-height: 1.15;
        }
        .p2-sub {
            font-size: 8.2px;
            color: #D4A574;
            margin-top: 2px;
        }

        /* 3-Column Info Card */
        .info-card {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin-bottom: 11px;
        }
        .info-col {
            background: #FAFBFD;
            padding: 10px 12px;
            vertical-align: top;
            border-top: 1.5px solid #d5dfec;
            border-bottom: 1.5px solid #d5dfec;
        }
        .info-col-1 {
            width: 34%;
            border-left: 1.5px solid #d5dfec;
            border-right: 1px solid #e2e8f0;
            border-top-left-radius: 10px;
            border-bottom-left-radius: 10px;
        }
        .info-col-2 {
            width: 38%;
            border-right: 1px solid #e2e8f0;
        }
        .info-col-3 {
            width: 28%;
            border-right: 1.5px solid #d5dfec;
            border-top-right-radius: 10px;
            border-bottom-right-radius: 10px;
        }
        .info-row {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 7px;
        }
        .info-row-last {
            margin-bottom: 0;
        }
        .ico-wrap {
            width: 24px;
            padding-right: 8px;
            vertical-align: middle;
        }
        .ico-wrap-top {
            width: 24px;
            padding-right: 8px;
            padding-top: 2px;
            vertical-align: top;
        }
        .ico-svg {
            display: block;
        }
        .info-body {
            vertical-align: middle;
        }
        .info-body-top {
            vertical-align: top;
        }
        .info-k {
            font-size: 7.2px;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.55px;
            font-weight: 700;
            line-height: 1.2;
        }
        .info-v {
            font-size: 10.3px;
            font-weight: 700;
            color: #0F2744;
            margin-top: 1px;
            line-height: 1.22;
        }

        /* Authentic Indian Commercial Bus Number Plate (IND strip + #FDE047 yellow) */
        .plate-tbl {
            border-collapse: separate;
            border-spacing: 0;
            margin-top: 2px;
        }
        .plate-tbl-inline {
            display: inline-table;
            vertical-align: middle;
        }
        .plate-ind {
            background: #0F2744;
            color: #FDE047;
            font-size: 5.8px;
            font-weight: 700;
            letter-spacing: 0.3px;
            padding: 3px 4.5px;
            text-align: center;
            vertical-align: middle;
            border-top: 1.5px solid #0F2744;
            border-left: 1.5px solid #0F2744;
            border-bottom: 1.5px solid #0F2744;
            border-right: 1px solid #0F2744;
            border-top-left-radius: 5px;
            border-bottom-left-radius: 5px;
        }
        .plate-num {
            background: #FDE047;
            color: #0F2744;
            font-size: 10.6px;
            font-weight: 700;
            letter-spacing: 0.9px;
            padding: 3px 9px;
            white-space: nowrap;
            vertical-align: middle;
            border-top: 1.5px solid #0F2744;
            border-right: 1.5px solid #0F2744;
            border-bottom: 1.5px solid #0F2744;
            border-left: 0;
            border-top-right-radius: 5px;
            border-bottom-right-radius: 5px;
        }
        .plate-num-sm {
            font-size: 9px;
            padding: 2px 7px;
        }

        /* Status Pills */
        .status-tbl {
            border-collapse: separate;
            border-spacing: 0;
            margin-top: 4px;
        }
        .status-pill {
            display: inline-block;
            padding: 2.5px 9px;
            border-radius: 12px;
            font-size: 8px;
            font-weight: 700;
            white-space: nowrap;
        }
        .ch-pill {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 10px;
            font-size: 7px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        .ch-offline { background: #F1F5F9; color: #0F2744; border: 1px solid #CBD5E1; }
        .ch-online { background: #EEF2FF; color: #3730A3; border: 1px solid #C7D2FE; }
        .st-sleeper { background: #FDF6EE; color: #442E3A; border: 1px solid #D4A574; }
        .st-sitting { background: #F0FDFA; color: #0F766E; border: 1px solid #99F6E4; }
        .status-finalized {
            background: #ecfdf5;
            color: #047857;
            border: 1px solid #6ee7b7;
        }
        .status-draft {
            background: #fffbeb;
            color: #b45309;
            border: 1px solid #fcd34d;
        }
        .status-settled {
            background: #EEF5FF;
            color: #0F2744;
            border: 1px solid #93c5fd;
        }

        /* 3 KPI Highlight Cards */
        .kpi-grid {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin-bottom: 11px;
        }
        .kpi-card-light {
            width: 31%;
            background: #EEF5FF;
            border: 1px solid #c7daf3;
            border-radius: 9px;
            padding: 7px 11px;
            vertical-align: middle;
        }
        .kpi-card-mid {
            width: 31%;
            background: #F4F6F9;
            border: 1px solid #d5dfec;
            border-radius: 9px;
            padding: 7px 11px;
            vertical-align: middle;
        }
        .kpi-card-hero {
            width: 34%;
            background: #0F2744;
            border: 1.5px solid #D4A574;
            border-radius: 9px;
            padding: 7px 12px;
            vertical-align: middle;
        }
        .kpi-gap {
            width: 2%;
        }
        .kpi-label {
            font-size: 7.2px;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 700;
        }
        .kpi-val {
            font-size: 11.8px;
            font-weight: 700;
            color: #0F2744;
            margin-top: 2px;
        }
        .kpi-sub {
            font-size: 7.5px;
            color: #64748b;
            margin-top: 1px;
        }
        .kpi-hero-label {
            font-size: 7.2px;
            color: #cbd5e1;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 700;
        }
        .kpi-hero-val {
            font-size: 13.5px;
            font-weight: 700;
            color: #D4A574;
            margin-top: 2px;
        }

        /* Section Titles */
        .sec-title-tbl {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0 5px 0;
        }
        .sec-bar {
            width: 4px;
            background: #D4A574;
            border-radius: 2px;
        }
        .sec-text {
            font-family: DejaVu Serif, Georgia, serif;
            font-size: 11.2px;
            font-weight: 700;
            color: #0F2744;
            padding-left: 8px;
            letter-spacing: 0.15px;
        }
        .sec-hint {
            font-size: 7.8px;
            color: #64748b;
            text-align: right;
            font-weight: 700;
        }

        /* Ledger Tables (separate borders for clean rounded corners) */
        table.ledger {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin-bottom: 10px;
        }
        table.ledger thead {
            display: table-header-group;
        }
        table.ledger tr {
            page-break-inside: avoid;
        }
        table.ledger th {
            background: #0F2744;
            color: #ffffff;
            font-size: 8.1px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.45px;
            text-align: left;
            padding: 7px 9px;
            border-right: 1px solid #0F2744;
            border-bottom: 2px solid #D4A574;
        }
        table.ledger th.th-first {
            border-left: 1px solid #0F2744;
            border-top-left-radius: 8px;
        }
        table.ledger th.th-last {
            border-right: 1px solid #0F2744;
            border-top-right-radius: 8px;
        }
        table.ledger td {
            background: #ffffff;
            border-bottom: 1px solid #e6ebf2;
            padding: 5.5px 9px;
            font-size: 9.2px;
            color: #334155;
        }
        table.ledger td.td-l {
            border-left: 1px solid #d5dfec;
        }
        table.ledger td.td-r {
            border-right: 1px solid #d5dfec;
        }
        table.ledger tr.alt td {
            background: #FAFBFD;
        }
        table.ledger tr.subtotal td {
            background: #EEF5FF;
            font-weight: 700;
            color: #0F2744;
            border-top: 1px solid #c7daf3;
            border-bottom: 1px solid #c7daf3;
        }
        table.ledger tr.subtotal td.td-l {
            border-right: 1px solid #EEF5FF;
        }
        table.ledger tr.total td {
            background: #0F2744;
            color: #ffffff;
            font-weight: 700;
            font-size: 10.5px;
            padding: 8px 9px;
            border-top: 2px solid #D4A574;
            border-bottom: 1.5px solid #0F2744;
            border-right: 1px solid #0F2744;
        }
        table.ledger tr.total td.td-first-b {
            border-left: 1.5px solid #0F2744;
            border-bottom-left-radius: 8px;
        }
        table.ledger tr.total td.td-last-b {
            border-right: 1.5px solid #0F2744;
            border-bottom-right-radius: 8px;
            color: #D4A574;
            font-size: 11.4px;
        }
        table.ledger tr.last-row td {
            border-bottom: 1px solid #d5dfec;
        }
        table.ledger-compact td {
            padding: 4px 7px;
            font-size: 8.6px;
        }
        table.ledger-compact th {
            padding: 6px 7px;
        }
        table.ledger-compact tr.total td {
            padding: 6.5px 7px;
            font-size: 9.8px;
        }
        table.ledger tr.last-row td.td-l {
            border-bottom-left-radius: 8px;
        }
        table.ledger tr.last-row td.td-r {
            border-bottom-right-radius: 8px;
        }
        .num {
            text-align: right;
            white-space: nowrap;
        }
        .ctr {
            text-align: center;
            white-space: nowrap;
        }
        table.ledger td.deduct,
        .deduct {
            color: #be123c;
            font-weight: 700;
        }
        .mode-badge {
            display: inline-block;
            background: #EEF5FF;
            color: #0F2744;
            border: 1px solid #c7daf3;
            border-radius: 10px;
            padding: 1.5px 7px;
            font-size: 7.9px;
            font-weight: 700;
        }
        .tag-offline {
            display: inline-block;
            background: #ecfdf5;
            color: #047857;
            border: 1px solid #a7f3d0;
            border-radius: 8px;
            padding: 1px 6px;
            font-size: 7px;
            font-weight: 700;
            margin-right: 5px;
            vertical-align: middle;
        }
        .tag-online {
            display: inline-block;
            background: #eef2ff;
            color: #3730a3;
            border: 1px solid #c7d2fe;
            border-radius: 8px;
            padding: 1px 6px;
            font-size: 7px;
            font-weight: 700;
            margin-right: 5px;
            vertical-align: middle;
        }
        .note-strip {
            background: #EEF5FF;
            border: 1px solid #c7daf3;
            border-radius: 8px;
            padding: 7px 11px;
            font-size: 8.5px;
            color: #1e3a5f;
            margin-bottom: 11px;
        }
        .reconcile-strip {
            background: #ecfdf5;
            border: 1px solid #6ee7b7;
            border-radius: 8px;
            padding: 7px 12px;
            font-size: 8.5px;
            color: #065f46;
            margin-top: 8px;
            text-align: center;
            font-weight: 700;
        }
        .warn {
            border: 1px solid #f59e0b;
            background: #fffbeb;
            color: #92400e;
            padding: 6px 11px;
            border-radius: 8px;
            font-size: 8.8px;
            margin-bottom: 9px;
        }
        .empty-box {
            background: #FAFBFD;
            border: 1px dashed #cbd5e1;
            border-radius: 8px;
            padding: 9px 14px;
            color: #64748b;
            font-size: 8.9px;
            text-align: center;
            margin-bottom: 10px;
        }

        /* Signature Row — pinned cleanly to bottom of Page 1 ONLY */
        .sig-wrap-p1 {
            position: absolute;
            left: 26px;
            right: 26px;
            bottom: 16px;
        }
        .sig-tbl {
            width: 100%;
            border-collapse: collapse;
        }
        .sig-cell {
            width: 44%;
            text-align: center;
            vertical-align: bottom;
            padding-top: 26px;
        }
        .sig-line {
            border-top: 1px solid #94a3b8;
            padding-top: 4px;
            font-size: 8.2px;
            font-weight: 700;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        .sig-sub {
            font-size: 7.5px;
            color: #94a3b8;
            margin-top: 1px;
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

        $svgUri = fn (string $svg): string => 'data:image/svg+xml;base64,' . base64_encode($svg);

        // Rounded icon chip backgrounds baked into each SVG for pixel-perfect DomPDF centering
        $chipSvg = fn (string $inner, string $bg = '#EEF5FF', string $border = '#c7daf3', string $stroke = '#0F2744', int $size = 24): string =>
            $svgUri(
                '<svg xmlns="http://www.w3.org/2000/svg" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24">'
                . '<rect x="0.75" y="0.75" width="22.5" height="22.5" rx="6" fill="' . $bg . '" stroke="' . $border . '" stroke-width="1.2"/>'
                . '<g transform="translate(5.5 5.5) scale(0.5417)" fill="none" stroke="' . $stroke . '" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">'
                . $inner
                . '</g></svg>'
            );

        $icoDoc = $svgUri(
            '<svg xmlns="http://www.w3.org/2000/svg" width="34" height="34" viewBox="0 0 34 34">'
            . '<rect x="0.75" y="0.75" width="32.5" height="32.5" rx="8" fill="#1B3A63" stroke="#D4A574" stroke-width="1.3"/>'
            . '<g transform="translate(7.5 7.5) scale(0.7917)" fill="none" stroke="#D4A574" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">'
            . '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="m9 15 2 2 4-4"/>'
            . '</g></svg>'
        );
        $icoCalRibbon = $chipSvg('<rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>', '#FFFFFF', '#D4A574', '#0F2744', 24);
        $icoCal = $chipSvg('<rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>');
        $icoUser = $chipSvg('<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>');
        $icoPhone = $chipSvg('<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/>');
        $icoBus = $chipSvg('<path d="M8 6v6"/><path d="M15 6v6"/><path d="M2 12h19.6"/><path d="M18 18h3s.5-1.7.8-2.8c.1-.4.2-.8.2-1.2 0-.4-.1-.8-.2-1.2l-1.4-5C20.1 6.8 19.1 6 18 6H4a2 2 0 0 0-2 2v10h3"/><circle cx="7" cy="18" r="2"/><path d="M9 18h5"/><circle cx="16" cy="18" r="2"/>');
        $icoPin = $chipSvg('<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>');

        $totalSupplies = (float) $dto->bedsheetDeductionTotal + (float) $dto->waterBottleDeductionTotal;
        $isFinalized = $dto->workflowStatus->value === 'finalized';
        $paymentCount = count($dto->previousPayments);
        $routeCount = count($dto->routeBreakdown);
        $dailyEntryCount = count($dto->dailyRouteEntries);
        $dailyTicketsSum = 0;
        $dailySeatsSum = 0;
        $dailyOfflineSeatsSum = 0;
        $dailyOnlineSeatsSum = 0;
        $dailyOfflinePaySum = 0.0;
        $dailyOnlinePaySum = 0.0;
        $dailyTotalPaySum = 0.0;
        foreach ($dto->dailyRouteEntries as $de) {
            $dailyTicketsSum += (int) $de['bookings_count'];
            $dailySeatsSum += (int) $de['seats_count'];
            if ($de['channel'] === 'online') {
                $dailyOnlineSeatsSum += (int) $de['seats_count'];
                $dailyOnlinePaySum += (float) $de['payable_total'];
            } else {
                $dailyOfflineSeatsSum += (int) $de['seats_count'];
                $dailyOfflinePaySum += (float) $de['payable_total'];
            }
            $dailyTotalPaySum += (float) $de['payable_total'];
        }
    @endphp

    <!-- Fixed Running Footer on Every Page -->
    <div class="running-footer">
        <table class="running-footer-tbl">
            <tr>
                <td width="78%">
                    <strong style="color: #0F2744;">Shri L.D. Ramawat Travels</strong> &bull;
                    Owner-Facing Settlement Statement &bull; {{ $dto->voucherNumber }} &bull;
                    Generated {{ now()->format('d M Y, h:i A') }}
                </td>
                <td width="22%" style="text-align: right;">
                    <span class="pg-counter"></span>
                </td>
            </tr>
        </table>
    </div>

    <!-- ==================== PAGE 1: SETTLEMENT SUMMARY ==================== -->
    @if($bannerDataUri)
        <img src="{{ $bannerDataUri }}" alt="Shri L.D. Ramawat Travels" class="top-banner">
    @endif

    <div class="wrap">
        <!-- Branded Ribbon Header -->
        <table class="ribbon">
            <tr>
                <td class="ribbon-left">
                    <table class="ribbon-left-tbl">
                        <tr>
                            <td width="44" style="vertical-align: middle;">
                                <img src="{{ $icoDoc }}" width="34" height="34" class="ico-svg" alt="">
                            </td>
                            <td style="vertical-align: middle;">
                                <div class="ribbon-title">Owner Voucher</div>
                                <div class="ribbon-sub">Financial Settlement Voucher</div>
                            </td>
                        </tr>
                    </table>
                </td>
                <td class="ribbon-right">
                    <table class="meta-inner">
                        <tr>
                            <td width="55%" style="padding-right: 10px; vertical-align: middle;">
                                <div class="voucher-pill">
                                    <div class="meta-label">Voucher No.</div>
                                    <div class="meta-val-voucher">{{ $dto->voucherNumber }}</div>
                                </div>
                            </td>
                            <td width="45%" style="border-left: 1px solid #cbd5e1; padding-left: 11px; vertical-align: middle;">
                                <table style="border-collapse: collapse; width: 100%;">
                                    <tr>
                                        <td width="30" style="vertical-align: middle; padding-right: 2px;">
                                            <img src="{{ $icoCalRibbon }}" width="24" height="24" class="ico-svg" alt="">
                                        </td>
                                        <td style="vertical-align: middle;">
                                            <div class="meta-label">Voucher Period</div>
                                            <div class="meta-val-period">
                                                {{ date('d M', strtotime($dto->periodStartDate)) }} &ndash; {{ date('d M Y', strtotime($dto->periodEndDate)) }}
                                            </div>
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        <!-- 3-Column Owner & Bus Info Card -->
        <table class="info-card">
            <tr>
                <td class="info-col info-col-1">
                    <table class="info-row">
                        <tr>
                            <td class="ico-wrap">
                                <img src="{{ $icoUser }}" width="24" height="24" class="ico-svg" alt="">
                            </td>
                            <td class="info-body">
                                <div class="info-k">Owner Name</div>
                                <div class="info-v">{{ $dto->ownerName }}</div>
                            </td>
                        </tr>
                    </table>
                    <table class="info-row info-row-last">
                        <tr>
                            <td class="ico-wrap">
                                <img src="{{ $icoPhone }}" width="24" height="24" class="ico-svg" alt="">
                            </td>
                            <td class="info-body">
                                <div class="info-k">Mobile No.</div>
                                <div class="info-v">{{ $dto->ownerPhone ?: '—' }}</div>
                            </td>
                        </tr>
                    </table>
                </td>

                <td class="info-col info-col-2">
                    <table class="info-row">
                        <tr>
                            <td class="ico-wrap-top">
                                <img src="{{ $icoBus }}" width="24" height="24" class="ico-svg" alt="">
                            </td>
                            <td class="info-body-top">
                                <div class="info-k">Bus Number</div>
                                <table class="plate-tbl">
                                    <tr>
                                        <td class="plate-ind">IND</td>
                                        <td class="plate-num">{{ $dto->busNumber }}</td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    </table>
                    @if($dto->assignedRoute)
                        <table class="info-row info-row-last">
                            <tr>
                                <td class="ico-wrap">
                                    <img src="{{ $icoPin }}" width="24" height="24" class="ico-svg" alt="">
                                </td>
                                <td class="info-body">
                                    <div class="info-k">Route</div>
                                    <div class="info-v">{{ $dto->assignedRoute }}</div>
                                </td>
                            </tr>
                        </table>
                    @endif
                </td>

                <td class="info-col info-col-3">
                    <table class="info-row">
                        <tr>
                            <td class="ico-wrap">
                                <img src="{{ $icoCal }}" width="24" height="24" class="ico-svg" alt="">
                            </td>
                            <td class="info-body">
                                <div class="info-k">Created On</div>
                                <div class="info-v">{{ date('d M Y', strtotime($dto->issueDate)) }}</div>
                            </td>
                        </tr>
                    </table>
                    <table class="status-tbl">
                        <tr>
                            <td>
                                <span class="status-pill {{ $isFinalized ? 'status-finalized' : 'status-draft' }}">
                                    @if($isFinalized)&#10003; @endif{{ ucfirst($dto->workflowStatus->value) }}
                                </span>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        <!-- 3 KPI Highlight Cards -->
        <table class="kpi-grid">
            <tr>
                <td class="kpi-card-light">
                    <div class="kpi-label">Sleeper / Sitting Summary</div>
                    <div class="kpi-val">{{ $dto->seatSummaryLabel() }}</div>
                    <div class="kpi-sub">Offline: {{ $dto->offlineSeatSummaryLabel() }} &bull; Online: {{ $dto->onlineSeatSummaryLabel() }}</div>
                </td>
                <td class="kpi-gap"></td>
                <td class="kpi-card-mid">
                    <div class="kpi-label">Supplies Deducted</div>
                    <div class="kpi-val" style="color: #be123c;">&#8722;&#8377;{{ number_format($totalSupplies, 2) }}</div>
                    <div class="kpi-sub">Bedsheet {{ $dto->bedsheetQty }} &bull; Water {{ $dto->waterBottleQty }}</div>
                </td>
                <td class="kpi-gap"></td>
                <td class="kpi-card-hero">
                    <div class="kpi-hero-label">Remaining Balance Payable</div>
                    <div class="kpi-hero-val">&#8377;{{ number_format((float) $dto->remainingPayable, 2) }}</div>
                </td>
            </tr>
        </table>

        @if($dto->isNegativePayableFlagged)
            <div class="warn">
                <strong>Notice:</strong> Supply deductions or prior receipts exceed payable fare for this period.
            </div>
        @endif

        <!-- Payable & Deduction Summary Table (Offline & Online Lines Separated) -->
        <table class="sec-title-tbl">
            <tr>
                <td class="sec-bar"></td>
                <td class="sec-text">Payable &amp; Deduction Summary</td>
                <td class="sec-hint">Route-wise breakdown on Page 2 &rarr;</td>
            </tr>
        </table>
        <table class="ledger">
            <thead>
                <tr>
                    <th class="th-first" width="72%">Particulars</th>
                    <th class="th-last num" width="28%">Amount (INR)</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $showOffline = (float) $dto->offlineOwnerPayableTotal > 0 || $dto->offlineSeatsCount > 0;
                    $showOnline = (float) $dto->onlineOwnerPayableTotal > 0 || $dto->onlineSeatsCount > 0;
                    $showBedsheet = $dto->bedsheetQty > 0 || (float) $dto->bedsheetDeductionTotal > 0;
                    $showWater = $dto->waterBottleQty > 0 || (float) $dto->waterBottleDeductionTotal > 0;
                    $showDirect = (float) $dto->directOwnerReceiptsTotal > 0;
                    $showEarlier = (float) $dto->earlierOwnerPaymentsTotal > 0;
                @endphp
                @if($showOffline)
                    <tr>
                        <td class="td-l" style="vertical-align: middle;">
                            <span class="tag-offline">OFFLINE</span><span style="vertical-align: middle;">Offline Bookings Payable ({{ $dto->offlineSeatSummaryLabel() }})</span>
                        </td>
                        <td class="td-r num" style="font-weight: 700; color: #0F2744; vertical-align: middle;">&#8377;{{ number_format((float) $dto->offlineOwnerPayableTotal, 2) }}</td>
                    </tr>
                @endif
                @if($showOnline)
                    <tr class="{{ $showOffline ? 'alt' : '' }}">
                        <td class="td-l" style="vertical-align: middle;">
                            <span class="tag-online">ONLINE</span><span style="vertical-align: middle;">Online Platform Bookings Payable ({{ $dto->onlineSeatSummaryLabel() }})</span>
                        </td>
                        <td class="td-r num" style="font-weight: 700; color: #3730a3; vertical-align: middle;">&#8377;{{ number_format((float) $dto->onlineOwnerPayableTotal, 2) }}</td>
                    </tr>
                @endif
                <tr class="subtotal">
                    <td class="td-l">Total Net Owner Payable ({{ $dto->seatSummaryLabel() }})</td>
                    <td class="td-r num">&#8377;{{ number_format((float) $dto->netOwnerPayable, 2) }}</td>
                </tr>
                @if($showBedsheet)
                    <tr>
                        <td class="td-l">Less: Bedsheet Set Supply ({{ $dto->bedsheetQty }} pcs)</td>
                        <td class="td-r num deduct">&#8722;&#8377;{{ number_format((float) $dto->bedsheetDeductionTotal, 2) }}</td>
                    </tr>
                @endif
                @if($showWater)
                    <tr class="{{ $showBedsheet ? 'alt' : '' }}">
                        <td class="td-l">Less: Water Bottle Kit Supply ({{ $dto->waterBottleQty }} pcs)</td>
                        <td class="td-r num deduct">&#8722;&#8377;{{ number_format((float) $dto->waterBottleDeductionTotal, 2) }}</td>
                    </tr>
                @endif
                @if($totalSupplies > 0)
                    <tr class="subtotal">
                        <td class="td-l">Final Owner Payable After Supplies</td>
                        <td class="td-r num">&#8377;{{ number_format((float) $dto->finalOwnerPayable, 2) }}</td>
                    </tr>
                @endif
                @if($showDirect)
                    <tr>
                        <td class="td-l">Less: Direct Owner / Driver Collections</td>
                        <td class="td-r num deduct">&#8722;&#8377;{{ number_format((float) $dto->directOwnerReceiptsTotal, 2) }}</td>
                    </tr>
                @endif
                @if($showEarlier)
                    <tr class="{{ $showDirect ? 'alt' : '' }}">
                        <td class="td-l">Less: Earlier Owner Payments / Advances</td>
                        <td class="td-r num deduct">&#8722;&#8377;{{ number_format((float) $dto->earlierOwnerPaymentsTotal, 2) }}</td>
                    </tr>
                @endif
                <tr class="total">
                    <td class="td-first-b">Remaining Balance Payable</td>
                    <td class="td-last-b num">&#8377;{{ number_format((float) $dto->remainingPayable, 2) }}</td>
                </tr>
            </tbody>
        </table>

        <!-- Owner Payout & Advance History -->
        <table class="sec-title-tbl">
            <tr>
                <td class="sec-bar"></td>
                <td class="sec-text">Owner Payout &amp; Advance History</td>
            </tr>
        </table>
        @if($paymentCount > 0)
            <table class="ledger">
                <thead>
                    <tr>
                        <th class="th-first" width="24%">Payment Ref</th>
                        <th width="16%">Date</th>
                        <th width="24%">Collected By</th>
                        <th width="16%">Mode</th>
                        <th class="th-last num" width="20%">Amount (INR)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($dto->previousPayments as $idx => $p)
                        @php
                            $rowCls = [];
                            if ($idx % 2 === 1) { $rowCls[] = 'alt'; }
                            if ($idx === $paymentCount - 1) { $rowCls[] = 'last-row'; }
                        @endphp
                        <tr class="{{ implode(' ', $rowCls) }}">
                            <td class="td-l" style="font-weight: 700; color: #0F2744;">{{ $p['payment_reference'] }}</td>
                            <td>{{ date('d M Y', strtotime($p['payment_date'])) }}</td>
                            <td>{{ !empty($p['collected_by_name']) ? $p['collected_by_name'] : '—' }}</td>
                            <td><span class="mode-badge">{{ $p['payment_mode'] }}</span></td>
                            <td class="td-r num" style="font-weight: 700; color: #047857;">&#8377;{{ number_format((float) $p['amount'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <div class="empty-box">No owner payout transactions or advances linked to this voucher yet.</div>
        @endif
    </div>

    <!-- Signature & Acknowledgement Block (Page 1 Bottom ONLY — space above reserved for future sections) -->
    <div class="sig-wrap-p1">
        <table class="sig-tbl">
            <tr>
                <td class="sig-cell">
                    <div class="sig-line">Authorized Signatory</div>
                    <div class="sig-sub">Shri L.D. Ramawat Travels</div>
                </td>
                <td width="12%"></td>
                <td class="sig-cell">
                    <div class="sig-line">Owner / Receiver Signature</div>
                    <div class="sig-sub">{{ $dto->ownerName }}</div>
                </td>
            </tr>
        </table>
    </div>

    <!-- ==================== PAGE 2+: ROUTE-WISE SUMMARY ==================== -->
    <div class="page-break">
        <table class="p2-ribbon">
            <tr>
                <td class="p2-left">
                    <div class="p2-title">Route-Wise Booking &amp; Payable Summary</div>
                    <div class="p2-sub">Shri L.D. Ramawat Travels &bull; {{ $dto->voucherNumber }} &bull; {{ $dto->ownerName }}</div>
                </td>
                <td class="p2-right">
                    <table class="plate-tbl plate-tbl-inline">
                        <tr>
                            <td class="plate-ind">IND</td>
                            <td class="plate-num plate-num-sm">{{ $dto->busNumber }}</td>
                        </tr>
                    </table>
                    <div class="meta-label" style="margin-top: 4px;">
                        {{ date('d M Y', strtotime($dto->periodStartDate)) }} &ndash; {{ date('d M Y', strtotime($dto->periodEndDate)) }}
                    </div>
                </td>
            </tr>
        </table>

        <div class="note-strip">
            Date-wise &amp; route-wise entries for Bus <strong>{{ $dto->busNumber }}</strong>.
            Multiple bookings on the <strong>same date, route, channel (Offline / Online) and type (Sleeper / Sitting)</strong> are combined into one batch row.
        </div>

        <table class="kpi-grid">
            <tr>
                <td class="kpi-card-light">
                    <div class="kpi-label">Grouped Batches</div>
                    <div class="kpi-val">{{ $dailyEntryCount }} {{ $dailyEntryCount === 1 ? 'Batch' : 'Batches' }}</div>
                    <div class="kpi-sub">{{ $routeCount }} {{ $routeCount === 1 ? 'Route' : 'Routes' }} &bull; {{ $dailyTicketsSum }} {{ $dailyTicketsSum === 1 ? 'Ticket' : 'Tickets' }}</div>
                </td>
                <td class="kpi-gap"></td>
                <td class="kpi-card-mid">
                    <div class="kpi-label">Sleeper / Sitting Breakdown</div>
                    <div class="kpi-val">{{ $dto->seatSummaryLabel() }}</div>
                    <div class="kpi-sub">Offline {{ $dailyOfflineSeatsSum }} &bull; Online {{ $dailyOnlineSeatsSum }}</div>
                </td>
                <td class="kpi-gap"></td>
                <td class="kpi-card-hero">
                    <div class="kpi-hero-label">Total Net Owner Payable</div>
                    <div class="kpi-hero-val">&#8377;{{ number_format($dailyTotalPaySum, 2) }}</div>
                </td>
            </tr>
        </table>

        <table class="sec-title-tbl">
            <tr>
                <td class="sec-bar"></td>
                <td class="sec-text">Date &amp; Route-Wise Entries (Offline / Online &bull; Sleeper / Sitting)</td>
            </tr>
        </table>

        @if($dailyEntryCount > 0)
            <table class="ledger ledger-compact">
                <thead>
                    <tr>
                        <th class="th-first ctr" width="5%">#</th>
                        <th width="13%">Date</th>
                        <th width="25%">Route</th>
                        <th class="ctr" width="16%">Channel</th>
                        <th class="ctr" width="11%">Type</th>
                        <th class="ctr" width="8%">Tickets</th>
                        <th class="ctr" width="8%">Seats</th>
                        <th class="th-last num" width="14%">Owner Pay.</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($dto->dailyRouteEntries as $idx => $row)
                        @php
                            $isOnlineRow = $row['channel'] === 'online';
                            $isAgentRow = ! empty($row['is_agent']);
                            $isSittingRow = $row['seat_type'] === 'sitting';
                        @endphp
                        <tr class="{{ $idx % 2 === 1 ? 'alt' : '' }}">
                            <td class="td-l ctr" style="color: #64748b; font-weight: 700;">{{ $idx + 1 }}</td>
                            <td style="font-weight: 700; color: #334155;">{{ date('d M Y', strtotime($row['travel_date'])) }}</td>
                            <td style="font-weight: 700; color: #0F2744;">{{ $row['route_name'] }}</td>
                            <td class="ctr">
                                <span class="ch-pill {{ $isOnlineRow ? 'ch-online' : 'ch-offline' }}" style="white-space: nowrap;">
                                    {{ $isOnlineRow ? 'Online' : ($isAgentRow ? 'Offline (Agent)' : 'Offline') }}
                                </span>
                            </td>
                            <td class="ctr">
                                <span class="ch-pill {{ $isSittingRow ? 'st-sitting' : 'st-sleeper' }}">
                                    {{ $isSittingRow ? 'Sitting' : 'Sleeper' }}
                                </span>
                            </td>
                            <td class="ctr" style="font-weight: 700; color: #334155;">{{ $row['bookings_count'] }}</td>
                            <td class="ctr" style="font-weight: 700; color: #0F2744;">{{ $row['seats_count'] }}</td>
                            <td class="td-r num" style="font-weight: 700; color: {{ $isOnlineRow ? '#3730a3' : '#0F2744' }};">&#8377;{{ number_format((float) $row['payable_total'], 2) }}</td>
                        </tr>
                    @endforeach
                    <tr class="total">
                        <td class="td-first-b" colspan="5">Grand Total ({{ $dailyEntryCount }} {{ $dailyEntryCount === 1 ? 'Batch' : 'Batches' }})</td>
                        <td class="ctr">{{ $dailyTicketsSum }}</td>
                        <td class="ctr">{{ $dailySeatsSum }}</td>
                        <td class="td-last-b num">&#8377;{{ number_format($dailyTotalPaySum, 2) }}</td>
                    </tr>
                </tbody>
            </table>

            <div class="reconcile-strip">
                &#10003; Reconciled with Page 1 Summary: Offline &#8377;{{ number_format($dailyOfflinePaySum, 2) }}
                + Online &#8377;{{ number_format($dailyOnlinePaySum, 2) }}
                = Total Net Owner Payable &#8377;{{ number_format($dailyTotalPaySum, 2) }}
            </div>
        @else
            <div class="empty-box">No bookings recorded for this bus during the selected voucher period.</div>
        @endif
    </div>
</body>
</html>
