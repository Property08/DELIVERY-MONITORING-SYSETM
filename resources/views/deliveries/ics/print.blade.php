
@php
    $data = is_array($ics->form_data) ? $ics->form_data : [];

    $items = $data['items'] ?? [];

    if (!is_array($items)) {
        $items = [];
    }

    $money = function ($value) {
        return is_numeric($value)
            ? number_format((float) $value, 2)
            : '';
    };

    $totalCost = 0;

    foreach ($items as $item) {
        $quantity = (float) ($item['quantity'] ?? 0);
        $unitCost = (float) ($item['unit_cost'] ?? 0);

        $totalCost += $quantity * $unitCost;
    }

    $paperMode = strtolower((string) request('paper', 'a4'));

    if (!in_array($paperMode, ['a4', 'long'], true)) {
        $paperMode = 'a4';
    }

    $paperWidth = $paperMode === 'long' ? '215.9mm' : '210mm';
    $paperHeight = $paperMode === 'long' ? '330.2mm' : '297mm';

    $minRows = $paperMode === 'long' ? 18 : 13;
    $blankRowsCount = max(0, $minRows - count($items));

    $pagasaLogo = asset('images/' . rawurlencode('(PAGASA)_logo.png'));

    $formatDate = function ($value) {
        if (empty($value)) {
            return '';
        }

        try {
            return \Carbon\Carbon::parse($value)->format('m/d/y');
        } catch (\Exception $e) {
            return '';
        }
    };
@endphp

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Inventory Custodian Slip - {{ $data['ics_no'] ?? '' }}</title>

    <style>
        @if($paperMode === 'long')
            @page {
                size: 8.5in 13in portrait;
                margin: 10mm 11mm;
            }
        @else
            @page {
                size: A4 portrait;
                margin: 10mm 11mm;
            }
        @endif

        * {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            padding: 0;
            background: #e9edf2;
            color: #111;
            font-family: Arial, Helvetica, sans-serif;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* TOOLBAR */

        .print-toolbar {
            width: {{ $paperWidth }};
            max-width: calc(100% - 30px);
            margin: 15px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        .toolbar-group {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .paper-select-label {
            font-size: 12px;
            font-weight: 600;
            color: #334155;
        }

        .paper-select {
            padding: 8px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            background: #fff;
            color: #0f172a;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }

        .print-toolbar button,
        .print-toolbar a {
            border: 0;
            padding: 9px 15px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }

        .print-button {
            background: #0A2540;
            color: #fff;
        }

        .back-button {
            background: #e2e8f0;
            color: #334155;
        }

        /* PAPER */

        .paper {
            width: {{ $paperWidth }};
            min-height: {{ $paperHeight }};
            margin: 0 auto 20px;
            padding: 10mm 11mm;
            background: #fff;
            box-shadow: 0 3px 12px rgba(0, 0, 0, .12);
            color: #111;
            display: block;
        }

        /* HEADER */

        .top-header-bar {
            width: 100%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 12px;
        }

        .top-left-group {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }

        .top-logo-img {
            width: 70px;
            height: 70px;
            object-fit: contain;
            flex-shrink: 0;
            display: block;
        }

        .letterhead {
            text-align: left;
            line-height: 1.3;
        }

        .letterhead .republic {
            font-size: 11px;
        }

        .letterhead .department {
            font-size: 13px;
            font-weight: bold;
        }

        .letterhead .agency {
            font-size: 11px;
            font-weight: bold;
        }

        .appendix {
            font-style: italic;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
            align-self: flex-start;
        }

        /* DOCUMENT TITLE */

        .document-title {
            text-align: center;
            font-size: 16px;
            font-weight: bold;
            margin: 15px 0 16px;
            letter-spacing: .5px;
        }

        /* INFORMATION TABLE */

        .info-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-bottom: 10px;
        }

        .info-table td {
            padding: 5px 4px;
            font-size: 11px;
            vertical-align: bottom;
            overflow-wrap: break-word;
        }

        .field-label {
            font-weight: bold;
            white-space: nowrap;
        }

        .field-value {
            font-weight: 600;
        }

        .ics-no-line {
            display: inline-block;
            min-width: 115px;
            border-bottom: 1px solid #111;
            padding: 0 6px 2px;
            text-align: center;
        }

        /* ITEMS TABLE */

        .items-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .items-table th,
        .items-table td {
            border: 1px solid #111;
            padding: 5px 4px;
            font-size: 10px;
            color: #111;
        }

        .items-table th {
            text-align: center;
            font-weight: bold;
            vertical-align: middle;
            line-height: 1.2;
            white-space: normal;
        }

        .items-table tbody td {
            height: 28px;
            vertical-align: middle;
            overflow-wrap: anywhere;
        }

        .desc-cell {
            white-space: pre-line;
            line-height: 1.3;
            vertical-align: top !important;
        }

        .center {
            text-align: center;
        }

        .right {
            text-align: right;
        }

        .total-row td {
            height: 30px;
            font-weight: bold;
            vertical-align: middle;
        }

        /* SIGNATURE TABLE */

        .sign-box-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-top: 0;
        }

        .sign-box-table td {
            width: 50%;
            height: 165px;
            border: 1px solid #111;
            padding: 10px 14px;
            vertical-align: top;
        }

        .sign-heading {
            font-size: 11px;
            margin-bottom: 38px;
        }

        .signature-block {
            text-align: center;
            margin-top: 10px;
        }

        .signature-name {
            font-weight: bold;
            font-size: 11px;
            min-height: 16px;
        }

        .signature-position {
            font-size: 10px;
            color: #222;
            min-height: 14px;
            margin-top: 2px;
        }

        .signature-over-label {
            border-top: 1px solid #111;
            display: inline-block;
            min-width: 78%;
            padding-top: 4px;
            margin-top: 8px;
            font-size: 10px;
        }

        .date-row {
            margin-top: 14px;
            text-align: center;
            font-size: 10px;
        }

        .date-display {
            display: block;
            min-height: 16px;
            font-weight: 600;
            margin-bottom: 2px;
        }

        .date-label {
            display: inline-block;
            min-width: 110px;
            border-top: 1px solid #111;
            padding-top: 3px;
            font-size: 10px;
        }

        /* PRINT SETTINGS */

        @media print {
            html,
            body {
                width: 100%;
                margin: 0;
                padding: 0;
                background: #fff;
            }

            .print-toolbar {
                display: none !important;
            }

            .paper {
                width: 100%;
                min-height: 0;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }

            .top-header-bar,
            .document-title,
            .info-table,
            .items-table,
            .sign-box-table {
                page-break-inside: avoid;
            }

            .items-table thead {
                display: table-header-group;
            }

            .items-table tr {
                page-break-inside: avoid;
            }
        }
    </style>
</head>

<body>

    {{-- TOOLBAR --}}

    <div class="print-toolbar">

        <div class="toolbar-group">
            <label for="paperSizeSelect" class="paper-select-label">
                Paper Size:
            </label>

            <select
                id="paperSizeSelect"
                class="paper-select"
                onchange="changePaperSize(this.value)"
            >
                <option value="a4" {{ $paperMode === 'a4' ? 'selected' : '' }}>
                    A4 (210mm x 297mm)
                </option>

                <option value="long" {{ $paperMode === 'long' ? 'selected' : '' }}>
                    Long / Legal (8.5" x 13")
                </option>
            </select>
        </div>

        <div class="toolbar-group">

            <a href="{{ route('deliveries.show', $delivery->id) }}" class="back-button">
                Back
            </a>

            <button
                type="button"
                class="print-button"
                onclick="window.print()"
            >
                Print ICS
            </button>

        </div>

    </div>

    {{-- PRINT PAPER --}}

    <div class="paper">

        {{-- HEADER --}}

        <div class="top-header-bar">

            <div class="top-left-group">

                <img
                    src="{{ $pagasaLogo }}"
                    alt="DOST-PAGASA Logo"
                    class="top-logo-img"
                >

                <div class="letterhead">

                    <div class="republic">
                        Republic of the Philippines
                    </div>

                    <div class="department">
                        DEPARTMENT OF SCIENCE AND TECHNOLOGY
                    </div>

                    <div class="agency">
                        Philippine Atmospheric, Geophysical and Astronomical Services Administration (PAGASA)
                    </div>

                </div>

            </div>

            <div class="appendix">
                Appendix 59
            </div>

        </div>

        {{-- TITLE --}}

        <div class="document-title">
            INVENTORY CUSTODIAN SLIP
        </div>

        {{-- GENERAL INFORMATION --}}

        <table class="info-table">

            <colgroup>
                <col style="width:16%">
                <col style="width:49%">
                <col style="width:35%">
            </colgroup>

            <tbody>

                <tr>
                    <td class="field-label">
                        Entity Name:
                    </td>

                    <td class="field-value">
                        {{ $data['entity_name'] ?? 'PAGASA' }}
                    </td>

                    <td class="field-label right">
                        ICS No.:
                        <span class="ics-no-line">
                            {{ $data['ics_no'] ?? '' }}
                        </span>
                    </td>
                </tr>

                <tr>
                    <td class="field-label">
                        Fund Cluster:
                    </td>

                    <td class="field-value" colspan="2">
                        {{ $data['fund_cluster'] ?? '' }}
                    </td>
                </tr>

            </tbody>

        </table>

        {{-- ITEMS TABLE --}}

        <table class="items-table">

            <colgroup>
                <col style="width:9%">
                <col style="width:7%">
                <col style="width:11%">
                <col style="width:11%">
                <col style="width:28%">
                <col style="width:17%">
                <col style="width:17%">
            </colgroup>

            <thead>
                <tr>
                    <th rowspan="2">Quantity</th>
                    <th rowspan="2">Unit</th>
                    <th colspan="2">Amount</th>
                    <th rowspan="2">Description</th>
                    <th rowspan="2">Inventory<br>Item No.</th>
                    <th rowspan="2">Estimated<br>Useful Life</th>
                </tr>

                <tr>
                    <th>Unit Cost</th>
                    <th>Total Cost</th>
                </tr>
            </thead>

            <tbody>

                @forelse($items as $item)

                    @php
                        $quantity = (float) ($item['quantity'] ?? 0);
                        $unitCost = (float) ($item['unit_cost'] ?? 0);
                        $computedTotal = $quantity * $unitCost;
                    @endphp

                    <tr>

                        <td class="center">
                            {{ $item['quantity'] ?? '' }}
                        </td>

                        <td class="center">
                            {{ $item['unit'] ?? '' }}
                        </td>

                        <td class="right">
                            {{ $money($item['unit_cost'] ?? '') }}
                        </td>

                        <td class="right">
                            {{ number_format($computedTotal, 2) }}
                        </td>

                        <td class="desc-cell">
                            {{ $item['description'] ?? '' }}
                        </td>

                        <td class="center">
                            {{ $item['inventory_item_no'] ?? '' }}
                        </td>

                        <td class="center">
                            {{ $item['estimated_useful_life'] ?? '' }}
                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="7" class="center">
                            No items recorded.
                        </td>
                    </tr>

                @endforelse

                {{-- BLANK ROWS --}}

                @for($i = 0; $i < $blankRowsCount; $i++)

                    <tr>
                        @for($column = 0; $column < 7; $column++)
                            <td>&nbsp;</td>
                        @endfor
                    </tr>

                @endfor

                {{-- GRAND TOTAL --}}

                <tr class="total-row">

                    <td colspan="3" class="right">
                        TOTAL
                    </td>

                    <td class="right">
                        {{ number_format($totalCost, 2) }}
                    </td>

                    <td colspan="3"></td>

                </tr>

            </tbody>

        </table>

        {{-- SIGNATURES --}}

        <table class="sign-box-table">

            <tbody>
                <tr>

                    {{-- RECEIVED BY --}}

                    <td>

                        <div class="sign-heading">
                            Received by:
                        </div>

                        <div class="signature-block">

                            <div class="signature-name">
                                {{ $data['received_by_name'] ?? '' }}
                            </div>

                            <div class="signature-position">
                                {{ $data['received_by_position'] ?? '' }}
                            </div>

                            <div class="signature-over-label">
                                Signature Over Printed Name
                            </div>

                        </div>

                        <div class="date-row">

                            <div class="date-display">
                                {{ $formatDate($data['received_by_date'] ?? '') }}
                            </div>

                            <div class="date-label">
                                Date
                            </div>

                        </div>

                    </td>

                    {{-- ATTESTED BY --}}

                    <td>

                        <div class="sign-heading">
                            Attested by:
                        </div>

                        <div class="signature-block">

                            <div class="signature-name">
                                {{ $data['attested_by_name'] ?? '' }}
                            </div>

                            <div class="signature-position">
                                {{ $data['attested_by_position'] ?? '' }}
                            </div>

                            <div class="signature-over-label">
                                Signature Over Printed Name
                            </div>

                        </div>

                        <div class="date-row">

                            <div class="date-display">
                                {{ $formatDate($data['attested_by_date'] ?? '') }}
                            </div>

                            <div class="date-label">
                                Date
                            </div>

                        </div>

                    </td>

                </tr>
            </tbody>

        </table>

    </div>

    <script>
        function changePaperSize(mode) {
            const url = new URL(window.location.href);

            url.searchParams.set('paper', mode);

            window.location.href = url.toString();
        }
    </script>

</body>
</html>
