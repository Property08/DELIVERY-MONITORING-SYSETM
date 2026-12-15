@php
    $data = $ris->form_data ?? [];

    if (!is_array($data)) {
        $data = [];
    }

    $items = $data['items'] ?? [];

    if (!is_array($items)) {
        $items = [];
    }

    $formatDate = function ($value) {
        if (empty($value)) {
            return '';
        }

        try {
            return \Carbon\Carbon::parse($value)->format('d M Y');
        } catch (\Exception $e) {
            return (string) $value;
        }
    };

    $entityName = $data['entity_name'] ?? 'PAGASA';
    $fundCluster = $data['fund_cluster'] ?? '';
    $appendixLabel = $data['appendix_label'] ?? 'Appendix 63';
    $formReference = $data['form_reference'] ?? '';

    $letterheadLines = array_values(array_filter(
        explode("\n", $data['letterhead'] ?? "Republic of the Philippines\nDEPARTMENT OF SCIENCE AND TECHNOLOGY\nPhilippine Atmospheric, Geophysical and Astronomical Services Administration (PAGASA)"),
        fn ($line) => trim($line) !== ''
    ));

    $filteredItems = [];
    foreach ($items as $item) {
        $stockNo = trim((string) ($item['stock_no'] ?? ''));
        $unit = trim((string) ($item['unit'] ?? ''));
        $descRaw = (string) ($item['description'] ?? '');
        $qtyStock = trim((string) ($item['quantity_stock'] ?? ''));
        $avail = strtolower(trim((string) ($item['stock_available'] ?? 'yes')));
        $qtyIssued = trim((string) ($item['issued_quantity'] ?? ''));
        $remarks = trim((string) ($item['remarks'] ?? ''));

        $descLines = array_values(array_filter(
            array_map('trim', explode("\n", $descRaw)),
            fn ($line) => $line !== ''
        ));

        if ($stockNo !== '' || $unit !== '' || !empty($descLines) || $qtyStock !== '' || $qtyIssued !== '' || $remarks !== '') {
            $filteredItems[] = [
                'stock_no' => $stockNo,
                'unit' => $unit,
                'first_line' => $descLines[0] ?? '',
                'extra_lines' => array_slice($descLines, 1),
                'quantity_stock' => $qtyStock,
                'is_yes' => $avail === 'yes',
                'is_no' => $avail === 'no',
                'issued_quantity' => $qtyIssued,
                'remarks' => $remarks,
            ];
        }
    }

    // Paper mode: 'a4' (default) or 'long' (8.5" x 13")
    $paperMode = strtolower((string) request('paper', 'a4'));
    if (!in_array($paperMode, ['a4', 'long'], true)) {
        $paperMode = 'a4';
    }

    $paperWidth = $paperMode === 'long' ? '8.5in' : '8.27in';
    $paperMinHeight = $paperMode === 'long' ? '13in' : '11.69in';

    $minRows = $paperMode === 'long' ? 21 : 16;
    $blankRowsNeeded = max(2, $minRows - count($filteredItems));

    $pagasaLogo = asset('images/' . rawurlencode('(PAGASA)_logo.png'));
    $bagongPilipinasLogo = asset('images/' . rawurlencode('Bagong Pilipinas (LOGO).png'));
@endphp

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Requisition and Issue Slip</title>

    <style>
        @if($paperMode === 'long')
        @page {
            size: 8.5in 13in portrait;
            margin: 0.42in 0.48in 0.38in 0.48in;
        }
        @else
        @page {
            size: A4 portrait;
            margin: 0.42in 0.48in 0.38in 0.48in;
        }
        @endif

        *, *::before, *::after {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            color: #111;
            margin: 0;
            padding: 25px;
            background: #e9edf2;
            font-size: 10px;
            line-height: 1.28;
        }

        .toolbar {
            max-width: {{ $paperWidth }};
            margin: 0 auto 15px;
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

        .toolbar a,
        .toolbar button {
            padding: 9px 16px;
            border: none;
            border-radius: 5px;
            background: #0A2540;
            color: #fff;
            text-decoration: none;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
        }

        .paper {
            width: {{ $paperWidth }};
            min-height: {{ $paperMinHeight }};
            margin: 0 auto;
            padding: 0.42in 0.48in 0.38in;
            background: #fff;
            box-shadow: 0 4px 16px rgba(0, 0, 0, .08);
        }

        .header-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 10px;
        }

        .left-logo {
            width: 72px;
            height: 64px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex: none;
        }

        .left-logo img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            display: block;
        }

        .letterhead {
            flex: 1;
            min-width: 0;
            text-align: center;
            font-size: 10px;
            line-height: 1.26;
            padding-top: 2px;
        }

        .letterhead .bold {
            font-weight: 700;
        }

        .right-block {
            width: 96px;
            display: flex;
            flex-direction: column;
            align-items: center;
            flex: none;
        }

        .appendix-label {
            font-size: 9.5px;
            font-weight: 700;
            font-style: italic;
            margin-bottom: 2px;
            align-self: flex-end;
        }

        .right-logo {
            width: 72px;
            height: 52px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .right-logo img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            display: block;
        }

        .title {
            text-align: center;
            font-size: 13px;
            font-weight: 700;
            margin: 6px 0 8px;
            letter-spacing: 0.4px;
        }

        .entity-row {
            display: flex;
            justify-content: space-between;
            gap: 24px;
            font-size: 10px;
            margin-bottom: 5px;
        }

        .entity-left {
            flex: 1.2;
            min-width: 0;
            display: flex;
            align-items: baseline;
            gap: 4px;
        }

        .entity-right {
            flex: 0.8;
            min-width: 0;
            display: flex;
            align-items: baseline;
            gap: 4px;
        }

        .underline {
            border-bottom: 1px solid #111;
            min-height: 13px;
            padding: 0 4px;
            display: inline-block;
            flex: 1;
            min-width: 0;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            border: 1.2px solid #111;
            border-bottom: none;
            width: 100%;
        }

        .info-col {
            padding: 4px 6px;
            min-width: 0;
        }

        .info-col:first-child {
            border-right: 1.2px solid #111;
        }

        .info-line {
            display: flex;
            align-items: baseline;
            gap: 4px;
            min-height: 16px;
            margin-bottom: 2px;
            min-width: 0;
        }

        .info-line:last-child {
            margin-bottom: 0;
        }

        .info-line .lbl {
            font-weight: 700;
            white-space: nowrap;
        }

        .info-line .val {
            border-bottom: 1px solid #111;
            flex: 1;
            min-width: 0;
            min-height: 13px;
            padding: 0 4px;
            overflow-wrap: break-word;
        }

        table.ris-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            border: 1.2px solid #111;
        }

        table.ris-table th,
        table.ris-table td {
            border: 1px solid #111;
            padding: 3px 4px;
            height: 18px;
            vertical-align: top;
            overflow-wrap: break-word;
            word-break: break-word;
        }

        table.ris-table th {
            text-align: center;
            font-weight: 700;
            font-size: 8.8px;
            line-height: 1.2;
        }

        table.ris-table td:nth-child(1),
        table.ris-table td:nth-child(2),
        table.ris-table td:nth-child(5),
        table.ris-table td:nth-child(6) {
            text-align: center;
        }

        table.ris-table td:nth-child(3),
        table.ris-table td:nth-child(8) {
            text-align: left;
        }

        table.ris-table td:nth-child(4),
        table.ris-table td:nth-child(7) {
            text-align: right;
        }

        .item-first-line {
            font-weight: 700;
        }

        .purpose-box {
            width: 100%;
            border-left: 1.2px solid #111;
            border-right: 1.2px solid #111;
            border-bottom: 1.2px solid #111;
            padding: 5px 6px;
            min-height: 24px;
            font-size: 9.5px;
            overflow-wrap: break-word;
            word-break: break-word;
        }

        table.sig-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            border-left: 1.2px solid #111;
            border-right: 1.2px solid #111;
            border-bottom: 1.2px solid #111;
            font-size: 9.5px;
        }

        table.sig-table th,
        table.sig-table td {
            border: 1px solid #111;
            padding: 4px 5px;
            vertical-align: middle;
            overflow-wrap: break-word;
            word-break: break-word;
        }

        table.sig-table th.col-label,
        table.sig-table td.col-label {
            font-weight: 700;
            text-align: left;
        }

        table.sig-table td.sig-center {
            text-align: center;
        }

        .ref-code {
            text-align: left;
            font-size: 9px;
            margin-top: 4px;
            color: #111;
            white-space: pre-line;
        }

        @media print {
            .toolbar {
                display: none !important;
            }

            body {
                padding: 0;
                margin: 0;
                background: #fff;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .paper {
                width: 100%;
                min-height: auto;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }
        }
    </style>
</head>

<body>

<div class="toolbar">
    <div class="toolbar-group">
        <label for="paperSizeSelect" class="paper-select-label">Paper Size:</label>
        <select id="paperSizeSelect" class="paper-select" onchange="changePaperSize(this.value)">
            <option value="a4" {{ $paperMode === 'a4' ? 'selected' : '' }}>A4 (8.27" x 11.69")</option>
            <option value="long" {{ $paperMode === 'long' ? 'selected' : '' }}>Long / Legal (8.5" x 13")</option>
        </select>
    </div>

    <div class="toolbar-group">
        <a href="{{ route('deliveries.show', $ris->delivery_id) }}">
            Back to Delivery
        </a>

        <button type="button" onclick="window.print()">
            Print RIS
        </button>
    </div>
</div>

<main class="paper">
    <div class="header-top">
        <div class="left-logo">
            <img src="{{ $pagasaLogo }}" alt="DOST-PAGASA Logo">
        </div>

        <div class="letterhead">
            @foreach($letterheadLines as $idx => $line)
                <div class="{{ $idx === 1 ? 'bold' : '' }}">
                    {{ $line }}
                </div>
            @endforeach
        </div>

        <div class="right-block">
            <div class="appendix-label">{{ $appendixLabel }}</div>
            <div class="right-logo">
                <img src="{{ $bagongPilipinasLogo }}" alt="Bagong Pilipinas Logo">
            </div>
        </div>
    </div>

    <div class="title">REQUISITION AND ISSUE SLIP</div>

    <div class="entity-row">
        <div class="entity-left">
            <strong>Entity Name:</strong>
            <span class="underline">{{ $entityName }}</span>
        </div>

        <div class="entity-right">
            <strong>Fund Cluster:</strong>
            <span class="underline">{{ $fundCluster }}</span>
        </div>
    </div>

    <div class="info-grid">
        <div class="info-col">
            <div class="info-line">
                <span class="lbl">Division:</span>
                <span class="val">{{ $data['division'] ?? '' }}</span>
            </div>
            <div class="info-line">
                <span class="lbl">Office:</span>
                <span class="val">{{ $data['office'] ?? '' }}</span>
            </div>
        </div>

        <div class="info-col">
            <div class="info-line">
                <span class="lbl">Responsibility Center Code:</span>
                <span class="val">{{ $data['responsibility_center_code'] ?? '' }}</span>
            </div>
            <div class="info-line">
                <span class="lbl">RIS No.:</span>
                <span class="val">{{ $data['ris_no'] ?? '' }}</span>
            </div>
        </div>
    </div>

    <table class="ris-table">
        <colgroup>
            <col style="width: 8%;">
            <col style="width: 7%;">
            <col style="width: 41%;">
            <col style="width: 8%;">
            <col style="width: 5.5%;">
            <col style="width: 5.5%;">
            <col style="width: 8%;">
            <col style="width: 17%;">
        </colgroup>
        <thead>
            <tr>
                <th colspan="4">Requisition</th>
                <th colspan="2">Stock Available?</th>
                <th colspan="2">Issue</th>
            </tr>
            <tr>
                <th>Stock No.</th>
                <th>Unit</th>
                <th>Description</th>
                <th>Quantity</th>
                <th>Yes</th>
                <th>No</th>
                <th>Quantity</th>
                <th>Remarks</th>
            </tr>
        </thead>

        <tbody>
            @foreach($filteredItems as $item)
                <tr>
                    <td>{{ $item['stock_no'] }}</td>
                    <td>{{ $item['unit'] }}</td>
                    <td>
                        @if($item['first_line'] !== '')
                            <div class="item-first-line">{{ $item['first_line'] }}</div>
                        @endif
                        @foreach($item['extra_lines'] as $extraLine)
                            <div>{{ $extraLine }}</div>
                        @endforeach
                    </td>
                    <td>{{ $item['quantity_stock'] }}</td>
                    <td>{{ $item['is_yes'] ? '/' : '' }}</td>
                    <td>{{ $item['is_no'] ? '/' : '' }}</td>
                    <td>{{ $item['issued_quantity'] }}</td>
                    <td>{{ $item['remarks'] }}</td>
                </tr>
            @endforeach

            @for($i = 0; $i < $blankRowsNeeded; $i++)
                <tr>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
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

    <div class="purpose-box">
        <strong>Purpose:</strong>
        <span>{{ $data['purpose'] ?? '' }}</span>
    </div>

    <table class="sig-table">
        <colgroup>
            <col style="width: 14%;">
            <col style="width: 21.5%;">
            <col style="width: 21.5%;">
            <col style="width: 21.5%;">
            <col style="width: 21.5%;">
        </colgroup>
        <thead>
            <tr>
                <th class="col-label"></th>
                <th>Requested by:</th>
                <th>Approved by:</th>
                <th>Issued by:</th>
                <th>Received by:</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="col-label">Signature :</td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
            </tr>
            <tr>
                <td class="col-label">Printed Name :</td>
                <td class="sig-center"><strong>{{ $data['requested_by_name'] ?? '' }}</strong></td>
                <td class="sig-center"><strong>{{ $data['approved_by_name'] ?? '' }}</strong></td>
                <td class="sig-center"><strong>{{ $data['issued_by_name'] ?? '' }}</strong></td>
                <td class="sig-center"><strong>{{ $data['received_by_name'] ?? '' }}</strong></td>
            </tr>
            <tr>
                <td class="col-label">Designation :</td>
                <td class="sig-center">{{ $data['requested_by_designation'] ?? '' }}</td>
                <td class="sig-center">{{ $data['approved_by_designation'] ?? '' }}</td>
                <td class="sig-center">{{ $data['issued_by_designation'] ?? '' }}</td>
                <td class="sig-center">{{ $data['received_by_designation'] ?? '' }}</td>
            </tr>
            <tr>
                <td class="col-label">Date :</td>
                <td class="sig-center">{{ $formatDate($data['requested_by_date'] ?? '') }}</td>
                <td class="sig-center">{{ $formatDate($data['approved_by_date'] ?? '') }}</td>
                <td class="sig-center">{{ $formatDate($data['issued_by_date'] ?? '') }}</td>
                <td class="sig-center">{{ $formatDate($data['received_by_date'] ?? '') }}</td>
            </tr>
        </tbody>
    </table>

    <div class="ref-code">{{ $formReference }}</div>
</main>

<script>
function changePaperSize(mode) {
    const url = new URL(window.location.href);
    url.searchParams.set('paper', mode);
    window.location.href = url.toString();
}
</script>

</body>
</html>