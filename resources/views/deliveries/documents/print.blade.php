@php
    $data = $document->form_data ?? [];

    if (!is_array($data)) {
        $data = [];
    }

    $formatDate = function ($value) {
        if (empty($value)) {
            return '';
        }

        try {
            return \Carbon\Carbon::parse($value)->format('j F Y');
        } catch (\Exception $e) {
            return $value;
        }
    };

    $amount = $data['amt'] ?? '';

    if ($amount !== '' && is_numeric(str_replace(',', '', $amount))) {
        $amount = '₱ ' . number_format((float) str_replace(',', '', $amount), 2);
    }

    $letterhead = array_filter(
        explode("\n", $data['hdr'] ?? ''),
        function ($line) {
            return trim($line) !== '';
        }
    );

    $attachments = $data['att'] ?? [];

    if (!is_array($attachments)) {
        $attachments = [];
    }

    $pagasaLogo = asset('images/' . rawurlencode('(PAGASA)_logo.png'));
    $bagongPilipinasLogo = asset('images/' . rawurlencode('Bagong Pilipinas (LOGO).png'));

    // Paper mode: 'a4' (default) or 'long' (8.5" x 13")
    $paperMode = strtolower((string) request('paper', 'a4'));
    if (!in_array($paperMode, ['a4', 'long'], true)) {
        $paperMode = 'a4';
    }

    $paperWidth = $paperMode === 'long' ? '8.5in' : '8.27in';
    $paperMinHeight = $paperMode === 'long' ? '13in' : '11.69in';

    $docLabel = $kind === 'R' ? 'Request for Inspection' : 'Notice of Delivery';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        {{ $docLabel }} - {{ $data['no'] ?? $document->document_number }}
    </title>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>@php
    $data = $document->form_data ?? [];

    if (!is_array($data)) {
        $data = [];
    }

    $formatDate = function ($value) {
        if (empty($value)) {
            return '';
        }

        try {
            return \Carbon\Carbon::parse($value)->format('j F Y');
        } catch (\Exception $e) {
            return $value;
        }
    };

    $amount = $data['amt'] ?? '';

    if ($amount !== '' && is_numeric(str_replace(',', '', $amount))) {
        $amount = '₱ ' . number_format((float) str_replace(',', '', $amount), 2);
    }

    $letterhead = array_filter(
        explode("\n", $data['hdr'] ?? ''),
        function ($line) {
            return trim($line) !== '';
        }
    );

    $attachments = $data['att'] ?? [];

    if (!is_array($attachments)) {
        $attachments = [];
    }

    $pagasaLogo = asset('images/' . rawurlencode('(PAGASA)_logo.png'));
    $bagongPilipinasLogo = asset('images/' . rawurlencode('Bagong Pilipinas (LOGO).png'));

    // Paper mode: 'a4' (default) or 'long' (8.5" x 13")
    $paperMode = strtolower((string) request('paper', 'a4'));
    if (!in_array($paperMode, ['a4', 'long'], true)) {
        $paperMode = 'a4';
    }

    $paperWidth = $paperMode === 'long' ? '8.5in' : '8.27in';
    $paperMinHeight = $paperMode === 'long' ? '13in' : '11.69in';

    $docLabel = $kind === 'R' ? 'Request for Inspection' : 'Notice of Delivery';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        {{ $docLabel }} - {{ $data['no'] ?? $document->document_number }}
    </title>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        @if($paperMode === 'long')
        @page {
            size: 8.5in 13in portrait;
            margin: 0.7in 0.8in 0.7in 0.8in;
        }
        @else
        @page {
            size: A4 portrait;
            margin: 0.7in 0.8in 0.7in 0.8in;
        }
        @endif

        *,
        *::before,
        *::after {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0 0 40px;
            background: #e2e8f0;
            font-family: Arial, Helvetica, sans-serif;
            color: #111;
        }

        /* ================= SCREEN-ONLY TOOLBAR ================= */

        .print-toolbar {
            position: sticky;
            top: 0;
            z-index: 50;
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(8px);
            border-bottom: 1px solid #e5e9f2;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.05);
            margin-bottom: 26px;
        }

        .toolbar-inner {
            max-width: 1100px;
            margin: 0 auto;
            padding: 12px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
            font-family: 'Inter', Arial, sans-serif;
        }

        .toolbar-title {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }

        .toolbar-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: #e0f2fe;
            color: #0284c7;
            display: grid;
            place-items: center;
            font-size: 15px;
            flex-shrink: 0;
        }

        .toolbar-title strong {
            display: block;
            font-size: 14px;
            font-weight: 700;
            color: #0f172a;
        }

        .toolbar-title small {
            display: block;
            font-size: 12px;
            color: #64748b;
            margin-top: 1px;
            overflow-wrap: anywhere;
        }

        .toolbar-group {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .paper-select-label {
            font-size: 12px;
            font-weight: 600;
            color: #475569;
        }

        .paper-select {
            height: 40px;
            padding: 0 12px;
            border: 1px solid #d5dce8;
            border-radius: 10px;
            background: #fff;
            color: #0f172a;
            font-family: 'Inter', Arial, sans-serif;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            outline: none;
        }

        .paper-select:focus {
            border-color: #0284c7;
            box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.15);
        }

        .print-button,
        .back-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            height: 40px;
            padding: 0 18px;
            border: 1px solid transparent;
            border-radius: 10px;
            text-decoration: none;
            font-family: 'Inter', Arial, sans-serif;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .print-button {
            background: #0284c7;
            color: #fff;
            box-shadow: 0 4px 10px rgba(2, 132, 199, 0.25);
        }

        .print-button:hover {
            background: #0369a1;
            transform: translateY(-1px);
        }

        .back-button {
            background: #fff;
            color: #334155;
            border-color: #d5dce8;
        }

        .back-button:hover {
            background: #f1f5f9;
        }

        /* ================= DOCUMENT PAPER (unchanged) ================= */

        .paper {
            width: {{ $paperWidth }};
            min-height: {{ $paperMinHeight }};
            margin: 0 auto;
            padding: 0.7in 0.8in;
            background: #fff;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
        }

        .document {
            font-size: 12.5px;
            line-height: 1.45;
            color: #111;
        }

        /* HEADER */

        .header-banner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .logo-box {
            width: 84px;
            height: 76px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex: none;
        }

        .logo-box img {
            max-width: 100%;
            max-height: 100%;
            width: auto;
            height: auto;
            object-fit: contain;
            display: block;
        }

        .letterhead {
            flex: 1;
            text-align: center;
            line-height: 1.32;
            font-size: 12px;
        }

        .letterhead .bold {
            font-weight: 700;
        }

        .property-unit {
            font-weight: 700;
            text-align: center;
            margin-top: 14px;
            font-size: 12.5px;
            text-transform: uppercase;
        }

        /* DOCUMENT NUMBER AND DATE */

        .number-block {
            margin-top: 14px;
        }

        .number-row {
            display: flex;
            margin-left: 65%;
            margin-top: 2px;
        }

        .number-label {
            width: 48px;
            flex: none;
        }

        /* DOCUMENT DETAILS */

        .meta-section {
            margin-top: 10px;
        }

        .meta-row {
            display: flex;
            align-items: flex-start;
            margin-top: 6px;
        }

        .meta-label {
            width: 82px;
            flex: none;
        }

        .meta-value {
            flex: 1;
            min-width: 0;
        }

        .subject-row {
            margin-top: 14px;
            font-weight: 700;
        }

        /* PARAGRAPHS */

        .paragraph {
            text-indent: 42px;
            margin-top: 14px;
            text-align: justify;
        }

        /* ATTACHMENTS */

        .attachments-list {
            margin-top: 6px;
            padding-left: 66px;
        }

        .attachment {
            margin-top: 4px;
        }

        /* SIGNATORY */

        .signature {
            margin: 34px 0 0 62%;
        }

        .signatory-name {
            margin-top: 46px;
            font-weight: 700;
            text-transform: uppercase;
        }

        /* ================= PRINT SETTINGS (unchanged) ================= */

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
                zoom: 1 !important;
            }
        }

        /* ================= MOBILE VIEW ================= */

        @media screen and (max-width: 700px) {
            body {
                padding-bottom: 24px;
            }

            .print-toolbar {
                margin-bottom: 14px;
            }

            .toolbar-inner {
                padding: 12px 14px;
            }

            .toolbar-group {
                width: 100%;
            }

            .toolbar-group .paper-select-wrap {
                flex: 1 1 100%;
                display: flex;
                align-items: center;
                gap: 8px;
            }

            .paper-select {
                flex: 1;
            }

            .back-button,
            .print-button {
                flex: 1;
            }

            /* paper keeps its real size; JS scales it to fit the screen */
            .paper {
                max-width: none;
            }
        }
    </style>
</head>

<body>

    {{-- ================= TOOLBAR (screen only) ================= --}}

    <div class="print-toolbar">
        <div class="toolbar-inner">

            <div class="toolbar-title">
                <div class="toolbar-icon"><i class="fa-solid fa-print"></i></div>
                <div>
                    <strong>{{ $docLabel }}</strong>
                    <small>{{ $data['no'] ?? $document->document_number }}</small>
                </div>
            </div>

            <div class="toolbar-group">

                <div class="paper-select-wrap" style="display:flex;align-items:center;gap:8px;">
                    <label for="paperSizeSelect" class="paper-select-label">Paper Size:</label>
                    <select id="paperSizeSelect" class="paper-select" onchange="changePaperSize(this.value)">
                        <option value="a4" {{ $paperMode === 'a4' ? 'selected' : '' }}>A4 (8.27" x 11.69")</option>
                        <option value="long" {{ $paperMode === 'long' ? 'selected' : '' }}>Long / Legal (8.5" x 13")</option>
                    </select>
                </div>

                <a href="{{ route('deliveries.show', $delivery) }}" class="back-button">
                    <i class="fa-solid fa-arrow-left"></i> Back
                </a>

                <button type="button" class="print-button" onclick="window.print()">
                    <i class="fa-solid fa-print"></i> Print Document
                </button>

            </div>

        </div>
    </div>

    <main class="paper" id="paper">

        <div class="document">

            {{-- HEADER WITH LOGOS --}}

            <div class="header-banner">

                <div class="logo-box">
                    <img src="{{ $pagasaLogo }}" alt="DOST-PAGASA Logo">
                </div>

                <div class="letterhead">

                    @foreach ($letterhead as $index => $line)
                        <div class="{{ $index === 1 ? 'bold' : '' }}">
                            {{ trim($line) }}
                        </div>
                    @endforeach

                </div>

                <div class="logo-box">
                    <img src="{{ $bagongPilipinasLogo }}" alt="Bagong Pilipinas Logo">
                </div>

            </div>

            {{-- PROPERTY UNIT --}}

            <div class="property-unit">
                {{ $data['unit'] ?? '' }}
            </div>

            {{-- DOCUMENT NUMBER AND DATE --}}

            <div class="number-block">

                <div class="number-row">
                    <span class="number-label">No.:</span>
                    <span>
                        {{ $data['no'] ?? $document->document_number }}
                    </span>
                </div>

                <div class="number-row">
                    <span class="number-label">Date:</span>
                    <span>
                        {{ $formatDate($data['date'] ?? $document->document_date) }}
                    </span>
                </div>

            </div>

            {{-- DOCUMENT DETAILS --}}

            <div class="meta-section">

                <div class="meta-row">
                    <span class="meta-label">To:</span>
                    <span class="meta-value">
                        {{ $data['to'] ?? '' }}
                    </span>
                </div>

                <div class="meta-row">
                    <span class="meta-label">From:</span>
                    <span class="meta-value">
                        {{ $data['from'] ?? '' }}
                    </span>
                </div>

                <div class="meta-row subject-row">

                    <span class="meta-label">SUBJECT:</span>

                    <span class="meta-value">
                        {{ $kind === 'R'
                            ? 'REQUEST FOR INSPECTION AFTER DELIVERY'
                            : 'NOTICE OF DELIVERY' }}
                    </span>

                </div>

            </div>

            {{-- DELIVERY INFORMATION --}}

            <div class="paragraph">

                Please be informed of the delivery of goods by
                {{ $data['sup'] ?? '' }}

                {{-- Invoice: RFI only --}}
                @if ($kind === 'R' && !empty($data['inv']))
                    with Invoice No. {{ $data['inv'] }}

                    @if (!empty($data['invd']))
                        dated {{ $formatDate($data['invd']) }}
                    @endif
                @endif

                valued at {{ $amount }}

                under Purchase Order No. {{ $data['po'] ?? '' }}

                dated {{ $formatDate($data['pdate'] ?? '') }}.

            </div>

            <div class="paragraph">

                The place of delivery is at
                {{ $data['place'] ?? '' }}
                on {{ $formatDate($data['ddate'] ?? '') }}.

            </div>

            {{-- ADDITIONAL RFI PARAGRAPH --}}

            @if ($kind === 'R')

                <div class="paragraph">

                    In this connection, may we request for the inspection
                    of above deliveries.

                </div>

            @endif

            {{-- ATTACHMENTS --}}

            <div class="paragraph">
                Attached herein are {{ $kind === 'R' ? 'copies' : 'xerox copies' }} of the following:
            </div>

            <div class="attachments-list">

                @foreach ($attachments as $attachment)

                    @if (is_string($attachment) && trim($attachment) !== '')

                        <div class="attachment">
                            □ {{ $attachment }}
                        </div>

                    @endif

                @endforeach

            </div>

            {{-- SIGNATORY --}}

            <div class="signature">

                <div>
                    Very truly yours,
                </div>

                <div class="signatory-name">
                    {{ $data['signer'] ?? '' }}
                </div>

                <div>
                    {{ $data['title'] ?? '' }}
                </div>

            </div>

        </div>

    </main>

    <script>
        function changePaperSize(mode) {
            const url = new URL(window.location.href);
            url.searchParams.set('paper', mode);
            window.location.href = url.toString();
        }

        // Screen only: shrink the paper to fit small screens.
        // The zoom is always removed while printing, so printed output is never affected.
        (function () {
            const paper = document.getElementById('paper');

            function fitPaper() {
                paper.style.zoom = 1;

                const available = document.documentElement.clientWidth - 20;
                const paperWidth = paper.offsetWidth;

                if (paperWidth > available && available > 0) {
                    paper.style.zoom = (available / paperWidth).toFixed(3);
                }
            }

            window.addEventListener('resize', fitPaper);
            window.addEventListener('beforeprint', function () { paper.style.zoom = 1; });
            window.addEventListener('afterprint', fitPaper);

            fitPaper();
        })();
    </script>
</body>
</html>
        @if($paperMode === 'long')
        @page {
            size: 8.5in 13in portrait;
            margin: 0.7in 0.8in 0.7in 0.8in;
        }
        @else
        @page {
            size: A4 portrait;
            margin: 0.7in 0.8in 0.7in 0.8in;
        }
        @endif

        *,
        *::before,
        *::after {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0 0 40px;
            background: #e2e8f0;
            font-family: Arial, Helvetica, sans-serif;
            color: #111;
        }

        /* ================= SCREEN-ONLY TOOLBAR ================= */

        .print-toolbar {
            position: sticky;
            top: 0;
            z-index: 50;
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(8px);
            border-bottom: 1px solid #e5e9f2;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.05);
            margin-bottom: 26px;
        }

        .toolbar-inner {
            max-width: 1100px;
            margin: 0 auto;
            padding: 12px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
            font-family: 'Inter', Arial, sans-serif;
        }

        .toolbar-title {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }

        .toolbar-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: #e0f2fe;
            color: #0284c7;
            display: grid;
            place-items: center;
            font-size: 15px;
            flex-shrink: 0;
        }

        .toolbar-title strong {
            display: block;
            font-size: 14px;
            font-weight: 700;
            color: #0f172a;
        }

        .toolbar-title small {
            display: block;
            font-size: 12px;
            color: #64748b;
            margin-top: 1px;
            overflow-wrap: anywhere;
        }

        .toolbar-group {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .paper-select-label {
            font-size: 12px;
            font-weight: 600;
            color: #475569;
        }

        .paper-select {
            height: 40px;
            padding: 0 12px;
            border: 1px solid #d5dce8;
            border-radius: 10px;
            background: #fff;
            color: #0f172a;
            font-family: 'Inter', Arial, sans-serif;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            outline: none;
        }

        .paper-select:focus {
            border-color: #0284c7;
            box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.15);
        }

        .print-button,
        .back-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            height: 40px;
            padding: 0 18px;
            border: 1px solid transparent;
            border-radius: 10px;
            text-decoration: none;
            font-family: 'Inter', Arial, sans-serif;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .print-button {
            background: #0284c7;
            color: #fff;
            box-shadow: 0 4px 10px rgba(2, 132, 199, 0.25);
        }

        .print-button:hover {
            background: #0369a1;
            transform: translateY(-1px);
        }

        .back-button {
            background: #fff;
            color: #334155;
            border-color: #d5dce8;
        }

        .back-button:hover {
            background: #f1f5f9;
        }

        /* ================= DOCUMENT PAPER (unchanged) ================= */

        .paper {
            width: {{ $paperWidth }};
            min-height: {{ $paperMinHeight }};
            margin: 0 auto;
            padding: 0.7in 0.8in;
            background: #fff;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
        }

        .document {
            font-size: 12.5px;
            line-height: 1.45;
            color: #111;
        }

        /* HEADER */

        .header-banner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .logo-box {
            width: 84px;
            height: 76px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex: none;
        }

        .logo-box img {
            max-width: 100%;
            max-height: 100%;
            width: auto;
            height: auto;
            object-fit: contain;
            display: block;
        }

        .letterhead {
            flex: 1;
            text-align: center;
            line-height: 1.32;
            font-size: 12px;
        }

        .letterhead .bold {
            font-weight: 700;
        }

        .property-unit {
            font-weight: 700;
            text-align: center;
            margin-top: 14px;
            font-size: 12.5px;
            text-transform: uppercase;
        }

        /* DOCUMENT NUMBER AND DATE */

        .number-block {
            margin-top: 14px;
        }

        .number-row {
            display: flex;
            margin-left: 65%;
            margin-top: 2px;
        }

        .number-label {
            width: 48px;
            flex: none;
        }

        /* DOCUMENT DETAILS */

        .meta-section {
            margin-top: 10px;
        }

        .meta-row {
            display: flex;
            align-items: flex-start;
            margin-top: 6px;
        }

        .meta-label {
            width: 82px;
            flex: none;
        }

        .meta-value {
            flex: 1;
            min-width: 0;
        }

        .subject-row {
            margin-top: 14px;
            font-weight: 700;
        }

        /* PARAGRAPHS */

        .paragraph {
            text-indent: 42px;
            margin-top: 14px;
            text-align: justify;
        }

        /* ATTACHMENTS */

        .attachments-list {
            margin-top: 6px;
            padding-left: 66px;
        }

        .attachment {
            margin-top: 4px;
        }

        /* SIGNATORY */

        .signature {
            margin: 34px 0 0 62%;
        }

        .signatory-name {
            margin-top: 46px;
            font-weight: 700;
            text-transform: uppercase;
        }

        /* ================= PRINT SETTINGS (unchanged) ================= */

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
                zoom: 1 !important;
            }
        }

        /* ================= MOBILE VIEW ================= */

        @media screen and (max-width: 700px) {
            body {
                padding-bottom: 24px;
            }

            .print-toolbar {
                margin-bottom: 14px;
            }

            .toolbar-inner {
                padding: 12px 14px;
            }

            .toolbar-group {
                width: 100%;
            }

            .toolbar-group .paper-select-wrap {
                flex: 1 1 100%;
                display: flex;
                align-items: center;
                gap: 8px;
            }

            .paper-select {
                flex: 1;
            }

            .back-button,
            .print-button {
                flex: 1;
            }

            /* paper keeps its real size; JS scales it to fit the screen */
            .paper {
                max-width: none;
            }
        }
    </style>
</head>

<body>

    {{-- ================= TOOLBAR (screen only) ================= --}}

    <div class="print-toolbar">
        <div class="toolbar-inner">

            <div class="toolbar-title">
                <div class="toolbar-icon"><i class="fa-solid fa-print"></i></div>
                <div>
                    <strong>{{ $docLabel }}</strong>
                    <small>{{ $data['no'] ?? $document->document_number }}</small>
                </div>
            </div>

            <div class="toolbar-group">

                <div class="paper-select-wrap" style="display:flex;align-items:center;gap:8px;">
                    <label for="paperSizeSelect" class="paper-select-label">Paper Size:</label>
                    <select id="paperSizeSelect" class="paper-select" onchange="changePaperSize(this.value)">
                        <option value="a4" {{ $paperMode === 'a4' ? 'selected' : '' }}>A4 (8.27" x 11.69")</option>
                        <option value="long" {{ $paperMode === 'long' ? 'selected' : '' }}>Long / Legal (8.5" x 13")</option>
                    </select>
                </div>

                <a href="{{ route('deliveries.show', $delivery) }}" class="back-button">
                    <i class="fa-solid fa-arrow-left"></i> Back
                </a>

                <button type="button" class="print-button" onclick="window.print()">
                    <i class="fa-solid fa-print"></i> Print Document
                </button>

            </div>

        </div>
    </div>

    <main class="paper" id="paper">

        <div class="document">

            {{-- HEADER WITH LOGOS --}}

            <div class="header-banner">

                <div class="logo-box">
                    <img src="{{ $pagasaLogo }}" alt="DOST-PAGASA Logo">
                </div>

                <div class="letterhead">

                    @foreach ($letterhead as $index => $line)
                        <div class="{{ $index === 1 ? 'bold' : '' }}">
                            {{ trim($line) }}
                        </div>
                    @endforeach

                </div>

                <div class="logo-box">
                    <img src="{{ $bagongPilipinasLogo }}" alt="Bagong Pilipinas Logo">
                </div>

            </div>

            {{-- PROPERTY UNIT --}}

            <div class="property-unit">
                {{ $data['unit'] ?? '' }}
            </div>

            {{-- DOCUMENT NUMBER AND DATE --}}

            <div class="number-block">

                <div class="number-row">
                    <span class="number-label">No.:</span>
                    <span>
                        {{ $data['no'] ?? $document->document_number }}
                    </span>
                </div>

                <div class="number-row">
                    <span class="number-label">Date:</span>
                    <span>
                        {{ $formatDate($data['date'] ?? $document->document_date) }}
                    </span>
                </div>

            </div>

            {{-- DOCUMENT DETAILS --}}

            <div class="meta-section">

                <div class="meta-row">
                    <span class="meta-label">To:</span>
                    <span class="meta-value">
                        {{ $data['to'] ?? '' }}
                    </span>
                </div>

                <div class="meta-row">
                    <span class="meta-label">From:</span>
                    <span class="meta-value">
                        {{ $data['from'] ?? '' }}
                    </span>
                </div>

                <div class="meta-row subject-row">

                    <span class="meta-label">SUBJECT:</span>

                    <span class="meta-value">
                        {{ $kind === 'R'
                            ? 'REQUEST FOR INSPECTION AFTER DELIVERY'
                            : 'NOTICE OF DELIVERY' }}
                    </span>

                </div>

            </div>

            {{-- DELIVERY INFORMATION --}}

            <div class="paragraph">

                Please be informed of the delivery of goods by
                {{ $data['sup'] ?? '' }}

                @if (!empty($data['inv']))
                    with Invoice No. {{ $data['inv'] }}

                    @if (!empty($data['invd']))
                        dated {{ $formatDate($data['invd']) }}
                    @endif
                @endif

                valued at {{ $amount }}

                under Purchase Order No. {{ $data['po'] ?? '' }}

                dated {{ $formatDate($data['pdate'] ?? '') }}.

            </div>

            <div class="paragraph">

                The place of delivery is at
                {{ $data['place'] ?? '' }}
                on {{ $formatDate($data['ddate'] ?? '') }}.

            </div>

            {{-- ADDITIONAL RFI PARAGRAPH --}}

            @if ($kind === 'R')

                <div class="paragraph">

                    In this connection, may we request for the inspection
                    of above deliveries.

                </div>

            @endif

            {{-- ATTACHMENTS --}}

            <div class="paragraph">
                Attached herein are copies of the following:
            </div>

            <div class="attachments-list">

                @foreach ($attachments as $attachment)

                    @if (is_string($attachment) && trim($attachment) !== '')

                        <div class="attachment">
                            □ {{ $attachment }}
                        </div>

                    @endif

                @endforeach

            </div>

            {{-- SIGNATORY --}}

            <div class="signature">

                <div>
                    Very truly yours,
                </div>

                <div class="signatory-name">
                    {{ $data['signer'] ?? '' }}
                </div>

                <div>
                    {{ $data['title'] ?? '' }}
                </div>

            </div>

        </div>

    </main>

    <script>
        function changePaperSize(mode) {
            const url = new URL(window.location.href);
            url.searchParams.set('paper', mode);
            window.location.href = url.toString();
        }

        // Screen only: shrink the paper to fit small screens.
        // The zoom is always removed while printing, so printed output is never affected.
        (function () {
            const paper = document.getElementById('paper');

            function fitPaper() {
                paper.style.zoom = 1;

                const available = document.documentElement.clientWidth - 20;
                const paperWidth = paper.offsetWidth;

                if (paperWidth > available && available > 0) {
                    paper.style.zoom = (available / paperWidth).toFixed(3);
                }
            }

            window.addEventListener('resize', fitPaper);
            window.addEventListener('beforeprint', function () { paper.style.zoom = 1; });
            window.addEventListener('afterprint', fitPaper);

            fitPaper();
        })();
    </script>
</body>
</html>