
@php
    $data = is_array($par->form_data) ? $par->form_data : [];

    $items = $data['items'] ?? [];

    if (!is_array($items)) {
        $items = [];
    }

    // Remove empty rows and invalid item values
    $items = array_values(array_filter($items, function ($item) {
        if (!is_array($item)) {
            return false;
        }

        foreach ([
            'quantity',
            'unit',
            'description',
            'property_number',
            'date_acquired',
            'amount'
        ] as $field) {
            if (trim((string) ($item[$field] ?? '')) !== '') {
                return true;
            }
        }

        return false;
    }));

    $formatDate = function ($date) {
        if (empty($date)) {
            return '';
        }

        try {
            return \Carbon\Carbon::parse($date)->format('d-M-y');
        } catch (\Exception $e) {
            return $date;
        }
    };

    $formatAmount = function ($amount) {
        if ($amount === null || $amount === '') {
            return '';
        }

        return number_format((float) $amount, 2);
    };

    // Paper mode: A4 or Long / Legal
    $paperMode = strtolower((string) request('paper', 'a4'));

    if (!in_array($paperMode, ['a4', 'long'], true)) {
        $paperMode = 'a4';
    }

    $paperWidth = $paperMode === 'long' ? '215.9mm' : '210mm';
    $paperMinHeight = $paperMode === 'long' ? '330.2mm' : '297mm';

    // Same minimum rows as live preview
    $minRows = $paperMode === 'long' ? 20 : 15;
    $blankRowsCount = max(0, $minRows - count($items));

    $pagasaLogo = asset('images/' . rawurlencode('(PAGASA)_logo.png'));
    $bagongPilipinasLogo = asset('images/' . rawurlencode('Bagong Pilipinas (LOGO).png'));
@endphp

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Print Property Acknowledgment Receipt - {{ $data['par_no'] ?? '' }}</title>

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

        *,
        *::before,
        *::after {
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
        .par-toolbar {
            width: {{ $paperWidth }};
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
            border-radius: 5px;
            background: #fff;
            color: #0f172a;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }

        .toolbar-btn {
            border: none;
            padding: 9px 16px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }

        .back-btn {
            color: #334155;
            background: #e2e8f0;
        }

        .print-btn {
            color: white;
            background: #0A2540;
        }

        /* PAPER */
        .par-paper {
            width: {{ $paperWidth }};
            min-height: {{ $paperMinHeight }};
            margin: 0 auto 20px;
            padding: 11mm 11mm 10mm;
            background: white;
            color: #111;
            font-family: Arial, Helvetica, sans-serif;
            box-shadow: 0 2px 12px rgba(0, 0, 0, .12);
            box-sizing: border-box;
        }

        /* HEADER */
        .par-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 10px;
            min-height: 27mm;
        }

        .par-header-left {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .pagasa-logo-img {
            width: 23mm;
            height: 23mm;
            object-fit: contain;
            flex-shrink: 0;
            display: block;
        }

        .agency-heading {
            display: flex;
            flex-direction: column;
            font-size: 10px;
            line-height: 1.35;
        }

        .agency-heading strong {
            font-size: 10px;
        }

        .agency-heading strong:first-of-type {
            font-size: 12px;
        }

        .par-right-meta {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 3px;
            flex-shrink: 0;
        }

        .appendix-label {
            font-size: 11px;
            font-weight: 600;
            padding-top: 2px;
        }

        .bp-logo-img {
            width: 18mm;
            height: 18mm;
            object-fit: contain;
            display: block;
        }

        /* TITLE */
        .par-title {
            text-align: center;
            font-family: "Times New Roman", serif;
            font-size: 17px;
            font-weight: bold;
            margin: 10mm 0 7mm;
        }

        /* GENERAL INFORMATION */
        .par-info {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            font-size: 11px;
            line-height: 1.8;
            margin-bottom: 5px;
        }

        .fund-line {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .fund-line span {
            display: inline-block;
            border-bottom: 1px solid #222;
            min-width: 65mm;
            min-height: 15px;
            padding: 0 4px;
        }

        .par-number {
            min-width: 43mm;
            text-align: right;
        }

        .par-number span {
            display: inline-block;
            border-bottom: 1px solid #222;
            min-width: 25mm;
            padding: 0 4px;
            text-align: center;
        }

        /* ITEMS TABLE */
        .par-items-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            font-size: 10px;
        }

        .par-items-table th,
        .par-items-table td {
            border: 1px solid #222;
            padding: 4px 5px;
            word-break: break-word;
            overflow-wrap: break-word;
        }

        .par-items-table th {
            text-align: center;
            vertical-align: middle;
            font-size: 9px;
            font-weight: bold;
            height: 11mm;
        }

        .par-items-table td {
            height: 6.5mm;
            vertical-align: middle;
        }

        .description-cell {
            text-align: left;
            white-space: normal;
        }

        .amount-cell {
            text-align: right;
        }

        /* ADDITIONAL INFORMATION */
        .par-additional {
            width: 100%;
            border: 1px solid #222;
            border-top: none;
            min-height: 18mm;
            padding: 6px 7px;
            font-size: 10px;
            line-height: 1.45;
            white-space: pre-line;
            overflow-wrap: break-word;
        }

        /* SIGNATORIES */
        .par-signatories {
            width: 100%;
            display: grid;
            grid-template-columns: 1fr 1fr;
            border: 1px solid #222;
            border-top: none;
            min-height: 52mm;
        }

        .signature-box {
            padding: 9px 8px;
            font-size: 11px;
        }

        .signature-box + .signature-box {
            border-left: 1px solid #222;
        }

        .signature-content {
            text-align: center;
            width: 80%;
            margin: 8px auto 0;
            font-size: 10px;
        }

        .signature-name,
        .signature-position,
        .signature-date {
            min-height: 7.5mm;
            display: flex;
            justify-content: center;
            align-items: flex-end;
            border-bottom: 1px solid #222;
            padding: 2px 4px;
            overflow-wrap: anywhere;
        }

        .signature-label {
            font-size: 9px;
            margin: 2px 0 5px;
        }

        /* PRINT */
        @media print {
            html,
            body {
                width: 100%;
                background: white !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            .par-toolbar,
            header,
            nav,
            aside,
            .sidebar,
            .app-sidebar,
            .topbar {
                display: none !important;
            }

            .par-paper {
                width: 100%;
                min-height: auto;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }

            .par-items-table {
                width: 100%;
                table-layout: fixed;
                border-collapse: collapse;
            }

            .par-items-table tr {
                page-break-inside: avoid;
                break-inside: avoid;
            }

            .par-signatories {
                page-break-inside: avoid;
                break-inside: avoid;
            }
        }
    </style>
</head>

<body>

    {{-- TOOLBAR --}}
    <div class="par-toolbar">

        <div class="toolbar-group">
            <label for="paperSizeSelect" class="paper-select-label">
                Paper Size:
            </label>

            <select id="paperSizeSelect"
                    class="paper-select"
                    onchange="changePaperSize(this.value)">

                <option value="a4" {{ $paperMode === 'a4' ? 'selected' : '' }}>
                    A4 (210mm x 297mm)
                </option>

                <option value="long" {{ $paperMode === 'long' ? 'selected' : '' }}>
                    Long / Legal (8.5" x 13")
                </option>
            </select>
        </div>

        <div class="toolbar-group">
            <a href="{{ route('deliveries.show', $delivery->id) }}"
               class="toolbar-btn back-btn">
                Back to Delivery
            </a>

            <button type="button"
                    onclick="window.print()"
                    class="toolbar-btn print-btn">
                Print PAR
            </button>
        </div>

    </div>

    {{-- PAR PAPER --}}
    <div class="par-paper">

        {{-- HEADER --}}
        <div class="par-header">

            <div class="par-header-left">

                <img src="{{ $pagasaLogo }}"
                     alt="DOST-PAGASA Logo"
                     class="pagasa-logo-img">

                <div class="agency-heading">
                    <div>Republic of the Philippines</div>
                    <strong>DEPARTMENT OF SCIENCE AND TECHNOLOGY</strong>
                    <strong>Philippine Atmospheric, Geophysical and Astronomical Services</strong>
                    <strong>Administration (PAGASA)</strong>
                </div>

            </div>

            <div class="par-right-meta">
                <div class="appendix-label">Appendix 71</div>

                <img src="{{ $bagongPilipinasLogo }}"
                     alt="Bagong Pilipinas Logo"
                     class="bp-logo-img">
            </div>

        </div>

        {{-- TITLE --}}
        <h2 class="par-title">
            PROPERTY ACKNOWLEDGMENT RECEIPT
        </h2>

        {{-- GENERAL INFORMATION --}}
        <div class="par-info">

            <div class="info-left">

                <div>
                    <strong>Entity Name:</strong>
                    {{ $data['entity_name'] ?? 'PAGASA' }}
                </div>

                <div class="fund-line">
                    <strong>Fund Cluster:</strong>
                    <span>{{ $data['fund_cluster'] ?? '' }}</span>
                </div>

            </div>

            <div class="par-number">
                <strong>PAR No.:</strong>
                <span>{{ $data['par_no'] ?? '' }}</span>
            </div>

        </div>

        {{-- ITEMS TABLE --}}
        <table class="par-items-table">

            <colgroup>
                <col style="width: 9%;">
                <col style="width: 7%;">
                <col style="width: 42%;">
                <col style="width: 12%;">
                <col style="width: 13%;">
                <col style="width: 17%;">
            </colgroup>

            <thead>
                <tr>
                    <th>QUANTITY</th>
                    <th>UNIT</th>
                    <th>DESCRIPTION</th>
                    <th>PROPERTY<br>NUMBER</th>
                    <th>DATE<br>ACQUIRED</th>
                    <th>AMOUNT</th>
                </tr>
            </thead>

            <tbody>

                @foreach($items as $item)

                    <tr>
                        <td style="text-align: center;">
                            {{ $item['quantity'] ?? '' }}
                        </td>

                        <td style="text-align: center;">
                            {{ $item['unit'] ?? '' }}
                        </td>

                        <td class="description-cell">
                            {!! nl2br(e($item['description'] ?? '')) !!}
                        </td>

                        <td style="text-align: center;">
                            {{ $item['property_number'] ?? '' }}
                        </td>

                        <td style="text-align: center;">
                            {{ $formatDate($item['date_acquired'] ?? '') }}
                        </td>

                        <td class="amount-cell">
                            {{ $formatAmount($item['amount'] ?? '') }}
                        </td>
                    </tr>

                @endforeach

                {{-- EXTRA BLANK ROWS --}}
                @for($i = 0; $i < $blankRowsCount; $i++)

                    <tr class="blank-row">
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                    </tr>

                @endfor

            </tbody>

        </table>

        {{-- ADDITIONAL INFORMATION --}}
        <div class="par-additional">{{ $data['additional_information'] ?? '' }}</div>

        {{-- SIGNATORIES --}}
        <div class="par-signatories">

            {{-- RECEIVED BY --}}
            <div class="signature-box">

                <strong>Received by:</strong>

                <div class="signature-content">

                    <div class="signature-name">
                        {{ $data['received_by_name'] ?? '' }}
                    </div>

                    <div class="signature-label">
                        Signature Over Printed Name
                    </div>

                    <div class="signature-position">
                        {{ $data['received_by_position'] ?? '' }}
                    </div>

                    <div class="signature-label">
                        Position/Office
                    </div>

                    <div class="signature-date">
                        {{ $formatDate($data['received_by_date'] ?? '') }}
                    </div>

                    <div class="signature-label">
                        Date
                    </div>

                </div>

            </div>

            {{-- ISSUED BY --}}
            <div class="signature-box">

                <strong>Issued by:</strong>

                <div class="signature-content">

                    <div class="signature-name">
                        {{ $data['issued_by_name'] ?? '' }}
                    </div>

                    <div class="signature-label">
                        Signature Over Printed Name
                    </div>

                    <div class="signature-position">
                        {{ $data['issued_by_position'] ?? '' }}
                    </div>

                    <div class="signature-label">
                        Position/Office
                    </div>

                    <div class="signature-date">
                        {{ $formatDate($data['issued_by_date'] ?? '') }}
                    </div>

                    <div class="signature-label">
                        Date
                    </div>

                </div>

            </div>

        </div>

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
