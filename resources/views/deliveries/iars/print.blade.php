@php
    $data = is_array($formData ?? null)
        ? $formData
        : (is_array($iar->form_data ?? null) ? $iar->form_data : []);

    $formatLongDate = function ($value) {
        if (empty($value)) {
            return '';
        }

        try {
            return \Carbon\Carbon::parse($value)->format('d F Y');
        } catch (\Exception $e) {
            return (string) $value;
        }
    };

    $formatSlashDate = function ($value) {
        if (empty($value)) {
            return '';
        }

        try {
            return \Carbon\Carbon::parse($value)->format('m/d/Y');
        } catch (\Exception $e) {
            return (string) $value;
        }
    };

    $entityName = $data['entity_name'] ?? 'PAGASA';
    $fundCluster = $data['fund_cluster'] ?? '';
    $appendixLabel = $data['appendix_label'] ?? 'Appendix 62';
    $formReference = $data['form_reference'] ?? '2026-310';

    $letterheadLines = array_values(array_filter(
        explode("\n", $data['letterhead'] ?? "Republic of the Philippines\nDEPARTMENT OF SCIENCE AND TECHNOLOGY\nPhilippine Atmospheric, Geophysical and Astronomical Services Administration (PAGASA)"),
        fn ($line) => trim($line) !== ''
    ));

    // Blangko ang IAR No. at Date kapag walang Control No.
    $iarDelivery = $delivery ?? $iar->delivery ?? null;
    $iarNo = $iarDelivery?->control_no ?? '';
    $iarDate = $iarNo !== '' ? $formatSlashDate($iarDelivery->iar_date) : '';

    $supplier = $data['supplier'] ?? '';
    $poNo = trim((string) ($data['po_no'] ?? ''));
    $poDate = trim((string) ($data['po_date'] ?? ''));
    $poCombined = ($poNo !== '' && $poDate !== '')
        ? ($poNo . ' / ' . $poDate)
        : ($poNo !== '' ? $poNo : $poDate);

    $requisitionOffice = $data['requisitioning_office'] ?? '';
    $responsibilityCode = $data['responsibility_center_code'] ?? '';

    $invoiceNo = $data['invoice_no'] ?? '';
    $invoiceDate = $formatLongDate($data['invoice_date'] ?? '');

    $items = is_array($data['items'] ?? null) ? $data['items'] : [];
    $filteredItems = [];

    foreach ($items as $item) {
        $stockNo = trim((string) ($item['stock_property_no'] ?? ''));
        $descRaw = (string) ($item['description'] ?? '');
        $unit = trim((string) ($item['unit'] ?? ''));
        $qty = trim((string) ($item['quantity'] ?? ''));

        $descLines = array_values(array_filter(
            array_map('trim', explode("\n", $descRaw)),
            fn ($line) => $line !== ''
        ));

        if ($stockNo !== '' || !empty($descLines) || $unit !== '' || $qty !== '') {
            $filteredItems[] = [
                'stock_property_no' => $stockNo,
                'first_line' => $descLines[0] ?? '',
                'extra_lines' => array_slice($descLines, 1),
                'unit' => $unit,
                'quantity' => $qty,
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

    $minTotalRows = $paperMode === 'long' ? 21 : 16;
    $blankRowsNeeded = max(2, $minTotalRows - count($filteredItems));

    $dateInspected = $formatLongDate($data['date_inspected'] ?? '');
    $inspectionChecked = filter_var($data['inspection_result'] ?? false, FILTER_VALIDATE_BOOLEAN);

    $officers = is_array($data['inspection_officers'] ?? null) ? $data['inspection_officers'] : [];
    $officerName = trim((string) ($officers[0] ?? 'REYNALDO D. GALVEZ'));
    $officerTitle = trim((string) ($data['inspection_title'] ?? 'Chairperson, Inspection Committee'));

    $dateReceived = $formatSlashDate($data['date_received'] ?? '');
    $deliveryStatus = (string) ($data['delivery_status'] ?? 'Complete');
    $isPartial = $deliveryStatus === 'Partial';
    $quantityReceived = trim((string) ($data['quantity_received'] ?? ''));

    $custodianName = trim((string) ($data['supply_property_custodian'] ?? 'RONALD REY R. MORAÑO'));
    $custodianTitle = trim((string) ($data['custodian_title'] ?? 'Chief, Property Unit'));

    $pagasaLogo = asset('images/' . rawurlencode('(PAGASA)_logo.png'));
    $bagongPilipinasLogo = asset('images/' . rawurlencode('Bagong Pilipinas (LOGO).png'));
@endphp

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Inspection and Acceptance Report - {{ $iarNo }}</title>

    <style>
        @if($paperMode === 'long')
        @page {
            size: 8.5in 13in portrait;
            margin: 0.45in 0.5in 0.4in 0.5in;
        }
        @else
        @page {
            size: A4 portrait;
            margin: 0.45in 0.5in 0.4in 0.5in;
        }
        @endif

        *, *::before, *::after {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 25px;
            background: #e9edf2;
            font-family: Arial, Helvetica, sans-serif;
            color: #111;
        }

        .print-toolbar {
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
            font-size: 13px;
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
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }

        .print-button,
        .back-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px 18px;
            border: none;
            border-radius: 5px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
        }

        .print-button {
            background: #0A2540;
            color: #fff;
        }

        .back-button {
            background: #6c757d;
            color: #fff;
        }

        .paper {
            width: {{ $paperWidth }};
            min-height: {{ $paperMinHeight }};
            margin: 0 auto;
            padding: 0.45in 0.5in 0.4in 0.5in;
            background: #fff;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
        }

        .iar-doc {
            font-size: 10.5px;
            line-height: 1.3;
            color: #111;
        }

        .header-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 10px;
        }

        .left-logo {
            width: 74px;
            height: 66px;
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
            text-align: center;
            font-size: 10.5px;
            line-height: 1.28;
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
            font-size: 10px;
            font-weight: 700;
            font-style: italic;
            margin-bottom: 2px;
            align-self: flex-end;
        }

        .right-logo {
            width: 74px;
            height: 54px;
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

        .doc-title {
            text-align: center;
            font-size: 13.5px;
            font-weight: 700;
            margin: 8px 0 10px;
            letter-spacing: 0.4px;
        }

        .entity-row {
            display: flex;
            justify-content: space-between;
            gap: 20px;
            font-size: 10.5px;
            margin-bottom: 6px;
        }

        .entity-left {
            flex: 1.2;
            display: flex;
            align-items: baseline;
            gap: 4px;
        }

        .entity-right {
            flex: 0.8;
            display: flex;
            align-items: baseline;
            gap: 4px;
        }

        .underline {
            border-bottom: 1px solid #111;
            min-height: 14px;
            padding: 0 4px;
            display: inline-block;
            flex: 1;
        }

        .info-grid {
            display: grid;
            grid-template-columns: 1.15fr 0.85fr;
            border: 1.2px solid #111;
            border-bottom: none;
        }

        .info-col {
            padding: 4px 6px;
        }

        .info-col:first-child {
            border-right: 1.2px solid #111;
        }

        .info-line {
            display: flex;
            align-items: baseline;
            gap: 4px;
            min-height: 17px;
            margin-bottom: 2px;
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
            min-height: 14px;
            padding: 0 4px;
        }

        .items-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            border: 1.2px solid #111;
        }

        .items-table th,
        .items-table td {
            border: 1px solid #111;
            padding: 3px 6px;
            height: 19px;
            vertical-align: top;
            word-wrap: break-word;
        }

        .items-table th {
            text-align: center;
            font-weight: 700;
            font-size: 10.5px;
        }

        .items-table th:nth-child(1) { width: 17%; }
        .items-table th:nth-child(2) { width: 55%; }
        .items-table th:nth-child(3) { width: 13%; }
        .items-table th:nth-child(4) { width: 15%; }

        .items-table td:nth-child(1),
        .items-table td:nth-child(3) {
            text-align: center;
        }

        .items-table td:nth-child(4) {
            text-align: right;
        }

        .item-first-line {
            font-weight: 700;
        }

        .ia-header {
            display: grid;
            grid-template-columns: 1fr 1fr;
            border-left: 1.2px solid #111;
            border-right: 1.2px solid #111;
            border-bottom: 1.2px solid #111;
            font-weight: 700;
            text-align: center;
        }

        .ia-header > div {
            padding: 4px 6px;
        }

        .ia-header > div:first-child {
            border-right: 1.2px solid #111;
        }

        .ia-body {
            display: grid;
            grid-template-columns: 1fr 1fr;
            border-left: 1.2px solid #111;
            border-right: 1.2px solid #111;
            border-bottom: 1.2px solid #111;
        }

        .ia-col {
            padding: 8px 10px 10px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 175px;
        }

        .ia-col:first-child {
            border-right: 1.2px solid #111;
        }

        .date-line {
            display: flex;
            align-items: baseline;
            gap: 6px;
            margin-bottom: 8px;
        }

        .date-line .fill-line {
            border-bottom: 1px solid #111;
            min-width: 110px;
            padding: 0 4px;
            min-height: 14px;
        }

        .check-item {
            display: flex;
            align-items: flex-start;
            gap: 5px;
            margin-bottom: 5px;
        }

        .signatory-box {
            margin-top: 28px;
            text-align: center;
        }

        .sig-line {
            border-bottom: 1px solid #111;
            width: 78%;
            margin: 0 auto 3px;
            height: 16px;
        }

        .sig-name {
            font-weight: 700;
            text-transform: uppercase;
        }

        .sig-title {
            font-size: 10px;
        }

        .ref-code {
            text-align: right;
            font-size: 9.5px;
            margin-top: 4px;
            color: #111;
        }

        @media print {
            body {
                padding: 0;
                margin: 0;
                background: #fff;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .print-toolbar {
                display: none !important;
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

    <div class="print-toolbar">
        <div class="toolbar-group">
            <label for="paperSizeSelect" class="paper-select-label">Paper Size:</label>
            <select id="paperSizeSelect" class="paper-select" onchange="changePaperSize(this.value)">
                <option value="a4" {{ $paperMode === 'a4' ? 'selected' : '' }}>A4 (8.27" x 11.69")</option>
                <option value="long" {{ $paperMode === 'long' ? 'selected' : '' }}>Long / Legal (8.5" x 13")</option>
            </select>
        </div>

        <div class="toolbar-group">
            <a href="javascript:history.back()" class="back-button">
                Back
            </a>

            @if($iarNo !== '')
            <button type="button" class="print-button" onclick="window.print()">
                Print Document
            </button>
            @endif
        </div>
    </div>

    <main class="paper">
        <div class="iar-doc">

            <div class="header-top">
                <div class="left-logo">
                    <img src="{{ $pagasaLogo }}" alt="DOST-PAGASA Logo">
                </div>

                <div class="letterhead">
                    @foreach ($letterheadLines as $idx => $line)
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

            <div class="doc-title">INSPECTION AND ACCEPTANCE REPORT</div>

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
                        <span class="lbl">Supplier:</span>
                        <span class="val">{{ $supplier }}</span>
                    </div>
                    <div class="info-line">
                        <span class="lbl">PO No./Date:</span>
                        <span class="val">{{ $poCombined }}</span>
                    </div>
                    <div class="info-line">
                        <span class="lbl">Requisition Office/Dept:</span>
                        <span class="val">{{ $requisitionOffice }}</span>
                    </div>
                    <div class="info-line">
                        <span class="lbl">Responsibility Center Code:</span>
                        <span class="val">{{ $responsibilityCode }}</span>
                    </div>
                </div>

                <div class="info-col">
                    <div class="info-line">
                        <span class="lbl">IAR No.:</span>
                        <span class="val">{{ $iarNo }}</span>
                    </div>
                    <div class="info-line">
                        <span class="lbl">Date:</span>
                        <span class="val">{{ $iarDate }}</span>
                    </div>
                    <div class="info-line">
                        <span class="lbl">Invoice No.:</span>
                        <span class="val">{{ $invoiceNo }}</span>
                    </div>
                    <div class="info-line">
                        <span class="lbl">Date:</span>
                        <span class="val">{{ $invoiceDate }}</span>
                    </div>
                </div>
            </div>

            <table class="items-table">
                <thead>
                    <tr>
                        <th>Stock/Property<br>No.</th>
                        <th>Description</th>
                        <th>Unit</th>
                        <th>Quantity</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($filteredItems as $item)
                        <tr>
                            <td>{{ $item['stock_property_no'] }}</td>
                            <td>
                                @if ($item['first_line'] !== '')
                                    <div class="item-first-line">{{ $item['first_line'] }}</div>
                                @endif
                                @foreach ($item['extra_lines'] as $extraLine)
                                    <div>{{ $extraLine }}</div>
                                @endforeach
                            </td>
                            <td>{{ $item['unit'] }}</td>
                            <td>{{ $item['quantity'] }}</td>
                        </tr>
                    @endforeach

                    @for ($i = 0; $i < $blankRowsNeeded; $i++)
                        <tr>
                            <td>&nbsp;</td>
                            <td>&nbsp;</td>
                            <td>&nbsp;</td>
                            <td>&nbsp;</td>
                        </tr>
                    @endfor
                </tbody>
            </table>

            <div class="ia-header">
                <div>INSPECTION</div>
                <div>ACCEPTANCE</div>
            </div>

            <div class="ia-body">
                <div class="ia-col">
                    <div>
                        <div class="date-line">
                            <strong>Date Inspected:</strong>
                            <span class="fill-line">{{ $dateInspected }}</span>
                        </div>

                        <div class="check-item">
                            <span>{{ $inspectionChecked ? '☑' : '☐' }}</span>
                            <span>Inspected, verified and found in order as to quantity and specification</span>
                        </div>
                    </div>

                    <div class="signatory-box">
                        <div class="sig-line"></div>
                        <div class="sig-name">{{ $officerName }}</div>
                        <div class="sig-title">{{ $officerTitle }}</div>
                    </div>
                </div>

                <div class="ia-col">
                    <div>
                        <div class="date-line">
                            <strong>Date Received:</strong>
                            <span class="fill-line">{{ $dateReceived }}</span>
                        </div>

                        <div class="check-item">
                            <span>{{ !$isPartial ? '☑' : '☐' }}</span>
                            <span>Complete</span>
                        </div>

                        <div class="check-item">
                            <span>{{ $isPartial ? '☑' : '☐' }}</span>
                            <span>
                                Partial (Pls. Specify Quantity)
                                @if ($isPartial && $quantityReceived !== '')
                                    — {{ $quantityReceived }}
                                @endif
                            </span>
                        </div>
                    </div>

                    <div class="signatory-box">
                        <div class="sig-line"></div>
                        <div class="sig-name">{{ $custodianName }}</div>
                        <div class="sig-title">{{ $custodianTitle }}</div>
                    </div>
                </div>
            </div>

            <div class="ref-code">{{ $formReference }}</div>

        </div>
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