<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Delivery Monitoring Records</title>

    {{-- Laki ng papel (binabago ng toolbar sa baba) --}}
    <style id="page-style">
        @page { size: 210mm 297mm landscape; margin: 10mm; }
    </style>

    <style>
        * { box-sizing: border-box; }

        :root {
            --navy: #123b5d;
            --navy-dark: #0b2942;
            --blue-soft: #eaf2f8;
            --ink: #1e293b;
            --muted: #64748b;
            --line: #d5dee8;
            --paper: #ffffff;
            --canvas: #edf2f7;
        }

        body {
            margin: 0;
            padding: 28px;
            color: var(--ink);
            background: var(--canvas);
            font-family: "Segoe UI", Arial, Helvetica, sans-serif;
            font-size: 11px;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* Toolbar */
        .toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
            max-width: 1500px;
            margin: 0 auto 18px;
            padding: 14px 18px;
            background: var(--paper);
            border: 1px solid var(--line);
            border-radius: 12px;
            box-shadow: 0 4px 14px rgba(15, 23, 42, .06);
            font-size: 13px;
        }

        .toolbar label {
            display: flex;
            align-items: center;
            gap: 9px;
            color: #334155;
            font-weight: 650;
        }

        .toolbar select {
            height: 36px;
            padding: 0 32px 0 11px;
            color: var(--ink);
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            font: inherit;
            cursor: pointer;
        }

        .toolbar .spacer { flex: 1; }

        .toolbar button {
            min-height: 36px;
            padding: 0 19px;
            color: #fff;
            background: var(--navy);
            border: 0;
            border-radius: 7px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: background .15s ease, transform .15s ease;
        }

        .toolbar button:hover {
            background: var(--navy-dark);
            transform: translateY(-1px);
        }

        .toolbar button.secondary { background: #64748b; }
        .toolbar button.secondary:hover { background: #475569; }

        /* Report sheet */
        .sheet {
            width: 100%;
            max-width: 1600px;
            margin: 0 auto;
            padding: 28px 30px;
            overflow-x: auto;
            background: var(--paper);
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            box-shadow: 0 8px 28px rgba(15, 23, 42, .08);
        }

        /* Letterhead */
        .letterhead {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 72px;
            margin-bottom: 18px;
            padding: 0 80px 15px;
            text-align: center;
            border-bottom: 3px double var(--navy);
        }

        .letterhead img {
            position: absolute;
            top: 2px;
            left: 4px;
            width: 62px;
            height: 62px;
            object-fit: contain;
        }

        .letterhead .republic {
            color: var(--muted);
            font-size: 10px;
            letter-spacing: .7px;
            text-transform: uppercase;
        }

        .letterhead .department {
            margin-top: 4px;
            color: #334155;
            font-size: 12px;
            font-weight: 750;
            letter-spacing: .7px;
        }

        .letterhead .agency {
            margin-top: 4px;
            color: var(--navy);
            font-size: 13px;
            font-weight: 800;
        }

        /* Title and record summary */
        .report-title {
            margin: 0 0 12px;
            color: var(--navy);
            text-align: center;
            font-size: 17px;
            font-weight: 800;
            letter-spacing: 1.1px;
            text-transform: uppercase;
        }

        .filters {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 7px 24px;
            margin-bottom: 18px;
            padding: 9px 14px;
            color: #475569;
            background: #f3f7fb;
            border: 1px solid #dce6ef;
            border-radius: 7px;
            font-size: 10px;
        }

        .filters strong { color: var(--navy-dark); }

        /* Records table */
        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            font-size: 9px;
        }

        th, td {
            padding: 7px 7px;
            text-align: left;
            vertical-align: middle;
            overflow-wrap: anywhere;
            border-right: 1px solid var(--line);
            border-bottom: 1px solid var(--line);
        }

        th {
            color: #fff;
            background: var(--navy);
            border-color: #315675;
            font-size: 8px;
            font-weight: 750;
            letter-spacing: .35px;
            line-height: 1.35;
            text-align: center;
            text-transform: uppercase;
        }

        thead th:first-child { border-top-left-radius: 5px; }
        thead th:last-child { border-top-right-radius: 5px; }
        th:first-child, td:first-child { border-left: 1px solid var(--line); }
        thead th { border-top: 1px solid var(--navy); }

        tbody tr:nth-child(even) td { background: #f5f8fb; }
        tbody tr:hover td { background: #eaf2f8; }

        tr { page-break-inside: avoid; }
        thead { display: table-header-group; }
        tfoot { display: table-row-group; }

        td.num, th.num { text-align: right; white-space: nowrap; }
        td.center, th.center { text-align: center; }
        td.nowrap { white-space: nowrap; }
        td.strong { color: var(--navy); font-weight: 750; }

        tfoot td {
            color: var(--navy-dark);
            background: var(--blue-soft) !important;
            border-top: 2px solid var(--navy);
            font-weight: 800;
        }

        @media (max-width: 900px) {
            body { padding: 12px; }
            .sheet { padding: 18px; }
            .letterhead { padding-right: 10px; padding-left: 10px; }
            .letterhead img {
                position: static;
                width: 48px;
                height: 48px;
                margin-bottom: 6px;
            }
            .toolbar { padding: 12px; }
            .toolbar .spacer { display: none; }
        }

        @media print {
            @page { margin: 8mm; }
            body {
                padding: 0;
                color: #111827;
                background: #fff;
                font-size: 8px;
            }
            .toolbar { display: none !important; }
            .sheet {
                width: 100%;
                max-width: none;
                margin: 0;
                padding: 0;
                overflow: visible;
                border: 0;
                border-radius: 0;
                box-shadow: none;
            }
            .letterhead { margin-bottom: 10px; }
            .report-title { font-size: 13px; }
            .filters { margin-bottom: 9px; padding: 5px 8px; }
            table { font-size: 7px; }
            th, td { padding: 4px 4px; }
            th { font-size: 6.5px; }
            tbody tr:hover td { background: inherit; }
        }
    </style>
</head>
<body>

    {{-- ===================== TOOLBAR ===================== --}}
    <div class="toolbar">
        <label>
            Paper size
            <select id="paperSize">
                <option value="a4">A4 (210 × 297 mm)</option>
                <option value="legal">Legal (8.5 × 13 in)</option>
            </select>
        </label>

        <label>
            Orientation
            <select id="orientation">
                <option value="landscape">Landscape</option>
                <option value="portrait">Portrait</option>
            </select>
        </label>

        <span class="spacer"></span>

        <button type="button" onclick="window.print()">Print</button>
        <button type="button" class="secondary" onclick="window.close()">Close</button>
    </div>

    <div class="sheet">

        {{-- ===================== LETTERHEAD ===================== --}}
        @php
            // Logo: public/images/(PAGASA)_logo.png
            $pagasaLogo = asset('images/' . rawurlencode('(PAGASA)_logo.png'));
        @endphp

        <div class="letterhead">

            <img src="{{ $pagasaLogo }}" alt="PAGASA Logo" onerror="this.style.display='none'">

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

        <h1 class="report-title">Delivery Monitoring Records</h1>

        <div class="filters">
            @if(request()->filled('stage'))
                <span>Stage: <strong>{{ request('stage') }}</strong></span>
            @endif
            @if(request()->filled('filter'))
                <span>Filter: <strong>{{ ucwords(str_replace('_', ' ', request('filter'))) }}</strong></span>
            @endif
            <span>Total Records: <strong>{{ $deliveries->count() }}</strong></span>
        </div>

        {{-- ===================== TABLE ===================== --}}
        <table>
            <thead>
                <tr>
                    <th class="center" style="width:2.5%;">#</th>
                    <th>Control No.</th>
                    <th>P.O. No.</th>
                    <th>Supplier</th>
                    <th>Office</th>
                    <th>Staff</th>
                    <th class="num">Amount</th>
                    <th>Delivery Deadline</th>
                    <th>Received by: Division</th>
                    <th>Received by: Management</th>
                    <th>Date Released</th>
                    <th>Stage</th>
                    <th>RIS No.</th>
                    <th>ICS No.</th>
                    <th>PAR No.</th>
                    <th>IAR No.</th>
                    <th>NOD</th>
                    <th>RFI No.</th>
                </tr>
            </thead>

            <tbody>
                @forelse($deliveries as $delivery)
                    @php
                        // NOD at RFI galing sa related tables.
                        $nod = $delivery->notices->pluck('document_number')->filter()->implode(', ');
                        $rfi = $delivery->inspectionRequests->pluck('document_number')->filter()->implode(', ');
                    @endphp
                    <tr>
                        <td class="center">{{ $loop->iteration }}</td>
                        <td class="strong">{{ $delivery->control_no ?: '—' }}</td>
                        <td>{{ $delivery->po_number ?: '—' }}</td>
                        <td>{{ $delivery->supplier_name ?: '—' }}</td>
                        <td>{{ $delivery->office_division ?: '—' }}</td>
                        <td>{{ $delivery->responsible_staff ?: '—' }}</td>
                        <td class="num">₱{{ number_format((float) ($delivery->contract_amount ?? 0), 2) }}</td>
                        <td class="nowrap">{{ $delivery->delivery_date ? \Carbon\Carbon::parse($delivery->delivery_date)->format('M d, Y') : '—' }}</td>
                        <td>{{ $delivery->received_by_division ?: '—' }}</td>
                        <td>{{ $delivery->received_by_management ?: '—' }}</td>
                        @php $released = $delivery->date_released ?: $delivery->date_released_for_payment; @endphp
                        <td class="nowrap">{{ $released ? \Carbon\Carbon::parse($released)->format('M d, Y') : '—' }}</td>
                        <td>{{ $delivery->stage ?: '—' }}</td>
                        <td>{{ $delivery->ris_no ?: '—' }}</td>
                        <td>{{ $delivery->ics_no ?: '—' }}</td>
                        <td>{{ $delivery->par_no ?: '—' }}</td>
                        <td>{{ $delivery->iar_no ?: '—' }}</td>
                        <td>{{ $nod ?: '—' }}</td>
                        <td>{{ $rfi ?: '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="18" class="center">No records found.</td>
                    </tr>
                @endforelse
            </tbody>

            @if($deliveries->count())
                <tfoot>
                    <tr>
                        <td colspan="6" class="num">Total Amount</td>
                        <td class="num">₱{{ number_format((float) $deliveries->sum('contract_amount'), 2) }}</td>
                        <td colspan="11"></td>
                    </tr>
                </tfoot>
            @endif
        </table>

    </div>

    <script>
        (function () {
            var paper       = document.getElementById('paperSize');
            var orientation = document.getElementById('orientation');
            var pageStyle   = document.getElementById('page-style');

            var sizes = {
                a4:    { w: '210mm', h: '297mm' },
                legal: { w: '8.5in', h: '13in' }
            };

            // Ibalik ang huling pinili (kung meron)
            try {
                var savedPaper  = localStorage.getItem('printPaperSize');
                var savedOrient = localStorage.getItem('printOrientation');
                if (savedPaper && sizes[savedPaper]) { paper.value = savedPaper; }
                if (savedOrient === 'portrait' || savedOrient === 'landscape') { orientation.value = savedOrient; }
            } catch (e) {}

            function applyPage() {
                var s = sizes[paper.value];
                var w = orientation.value === 'landscape' ? s.h : s.w;
                var h = orientation.value === 'landscape' ? s.w : s.h;

                pageStyle.textContent = '@page { size: ' + w + ' ' + h + '; margin: 10mm; }';

                try {
                    localStorage.setItem('printPaperSize', paper.value);
                    localStorage.setItem('printOrientation', orientation.value);
                } catch (e) {}
            }

            paper.addEventListener('change', applyPage);
            orientation.addEventListener('change', applyPage);
            applyPage();
        })();
    </script>
</body>
</html>