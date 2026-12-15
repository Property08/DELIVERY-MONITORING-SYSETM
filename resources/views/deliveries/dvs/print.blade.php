@extends('layouts.app')
@section('title', 'Print Disbursement Voucher')
@section('content')

@php
    $data = $dv->form_data ?? [];

    if (!is_array($data)) {
        $data = [];
    }

    /*
    |--------------------------------------------------------------------------
    | Supplier Snapshot
    |--------------------------------------------------------------------------
    | Priority:
    | 1. Saved DV snapshot
    | 2. Delivery snapshot
    | 3. Supplier master record
    */

    $supplier = $delivery->supplier ?? null;

    if (blank($data['payee'] ?? null)) {
        $data['payee'] = $delivery->supplier_name
            ?: ($supplier?->supplier_name ?? '');
    }

    if (blank($data['tin_employee_no'] ?? null)) {
        $data['tin_employee_no'] = $delivery->supplier_tin
            ?: ($supplier?->tin ?? '');
    }

    if (blank($data['address'] ?? null)) {
        $data['address'] = $delivery->supplier_address
            ?: ($supplier?->address ?? '');
    }

    if (blank($data['ors_burs_no'] ?? null)) {
        $data['ors_burs_no'] = $delivery->ors_burs_no ?? '';
    }

    $value = fn($key) => $data[$key] ?? '';

    /*
    |--------------------------------------------------------------------------
    | Format Helpers
    |--------------------------------------------------------------------------
    */

    $formatDate = function ($date) {
        if (empty($date)) {
            return '';
        }

        try {
            return \Carbon\Carbon::parse($date)->format('m/d/Y');
        } catch (\Throwable $e) {
            return '';
        }
    };

    $formatAmount = function ($amount) {
        return $amount !== '' && $amount !== null && is_numeric($amount)
            ? number_format((float) $amount, 2)
            : '';
    };

    /*
    |--------------------------------------------------------------------------
    | Particulars
    |--------------------------------------------------------------------------
    */

    $rawParticulars = is_array($data['particulars'] ?? null)
        ? $data['particulars']
        : [];

    $particulars = array_values(array_filter($rawParticulars, function ($item) {
        if (!is_array($item)) {
            return false;
        }

        foreach (['particulars', 'responsibility_center', 'mfo_pap', 'amount'] as $key) {
            if (trim((string) ($item[$key] ?? '')) !== '') {
                return true;
            }
        }

        return false;
    }));

    /*
    |--------------------------------------------------------------------------
    | Accounting Entries
    |--------------------------------------------------------------------------
    */

    $rawEntries = is_array($data['accounting_entries'] ?? null)
        ? $data['accounting_entries']
        : [];

    $entries = array_values(array_filter($rawEntries, function ($item) {
        if (!is_array($item)) {
            return false;
        }

        foreach (['account_title', 'uacs_code', 'debit', 'credit'] as $key) {
            if (trim((string) ($item[$key] ?? '')) !== '') {
                return true;
            }
        }

        return false;
    }));

    /*
    |--------------------------------------------------------------------------
    | Gross Amount - Preserve DV Snapshot
    |--------------------------------------------------------------------------
    | Saved DV amount has priority.
    | Delivery amount is fallback for older records only.
    */

    $grossAmount = is_numeric($data['gross_amount'] ?? null)
        ? (float) $data['gross_amount']
        : (is_numeric($delivery->contract_amount ?? null)
            ? (float) $delivery->contract_amount
            : 0);

    /*
    |--------------------------------------------------------------------------
    | Penalty Computation - Preserve DV Snapshot
    |--------------------------------------------------------------------------
    */

    $penaltyRate = is_numeric($data['penalty_rate'] ?? null)
        ? (float) $data['penalty_rate']
        : 0.001;

    $penaltyDays = max(0, (int) ($data['penalty_days'] ?? 0));

    $deadline = $data['delivery_deadline']
        ?? $delivery->delivery_date
        ?? null;

    $actualDelivery = $data['actual_delivery_date']
        ?? $delivery->date_delivered
        ?? null;

    $penaltyStart = '';
    $penaltyEnd = '';

    try {
        if (!empty($deadline)) {
            $penaltyStart = \Carbon\Carbon::parse($deadline)->format('m-d-y');
        }
    } catch (\Throwable $e) {
        $penaltyStart = '';
    }

    try {
        if (!empty($actualDelivery)) {
            $penaltyEnd = \Carbon\Carbon::parse($actualDelivery)->format('m-d-y');
        }
    } catch (\Throwable $e) {
        $penaltyEnd = '';
    }

    $penaltyAmount = is_numeric($data['penalty_amount'] ?? null)
        ? (float) $data['penalty_amount']
        : round($grossAmount * $penaltyRate * $penaltyDays, 2);

    $amountDue = is_numeric($data['amount_due'] ?? null)
        ? (float) $data['amount_due']
        : max(0, round($grossAmount - $penaltyAmount, 2));

    $hasPenalty = $penaltyDays > 0 && $penaltyAmount > 0;

    /*
    |--------------------------------------------------------------------------
    | Paper Size
    |--------------------------------------------------------------------------
    */

    $paperMode = strtolower((string) request('paper', 'a4'));

    if (!in_array($paperMode, ['a4', 'long'], true)) {
        $paperMode = 'a4';
    }

    $paperWidth = $paperMode === 'long' ? '215.9mm' : '210mm';
    $paperMinHeight = $paperMode === 'long' ? '330.2mm' : '297mm';

    $minAcctRows = $paperMode === 'long' ? 8 : 5;
    $blankAcctRows = max(0, $minAcctRows - count($entries));

    /*
    |--------------------------------------------------------------------------
    | Certification Defaults
    |--------------------------------------------------------------------------
    */

    $boxCName = $value('box_c_printed_name')
        ?: 'BERNARD LOUISE C. DATUIN';

    $boxCPosition = $value('box_c_position')
        ?: 'OIC, Accounting Section';

    $mode = $value('mode');

    $box = fn($on) => $on ? '☑' : '☐';

    $pagasaLogo = asset('images/' . rawurlencode('(PAGASA)_logo.png'));
@endphp

<style>
@page {
    @if($paperMode === 'long')
        size: 8.5in 13in portrait;
    @else
        size: A4 portrait;
    @endif
    margin: 9mm 10mm;
}

.dv-print-wrapper {
    font-family: Arial, Helvetica, sans-serif;
    color: #000;
    font-size: 9px;
}

.dv-toolbar {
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
}

.toolbar-btn {
    border: none;
    padding: 9px 15px;
    border-radius: 5px;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
}

.back-btn {
    background: #e2e8f0;
    color: #334155;
}

.print-button {
    background: #0A2540;
    color: #fff;
}

.paper {
    display: block;
    width: {{ $paperWidth }};
    min-height: {{ $paperMinHeight }};
    margin: 0 auto 20px;
    padding: 9mm 10mm;
    background: #fff;
    box-shadow: 0 3px 12px rgba(0, 0, 0, .12);
}

table.t {
    width: 100%;
    table-layout: fixed;
    border-collapse: collapse;
    margin: 0;
    font-size: 9px;
    line-height: 1.25;
}

table.t.first {
    border-top: 1px solid #000;
}

table.t td,
table.t th {
    border-style: solid;
    border-color: #000;
    border-width: 0 1px 1px 1px;
    padding: 2px 4px;
    vertical-align: top;
    word-wrap: break-word;
    overflow-wrap: break-word;
}

table.t th {
    text-align: center;
    font-weight: normal;
    vertical-align: middle;
}

.b { font-weight: bold; }
.center { text-align: center; }
.right { text-align: right; }
.mid { vertical-align: middle !important; }
.nb-r { border-right-width: 0 !important; }
.nb-l { border-left-width: 0 !important; }
.nb-b { border-bottom-width: 0 !important; }
.small { font-size: 8px; }

.hd-logo img {
    width: 17mm;
    height: auto;
}

.hd-text {
    line-height: 1.3;
}

.hd-text .dept {
    font-size: 10px;
    font-weight: bold;
}

.hd-text .agency {
    font-size: 9.5px;
    font-weight: bold;
}

.hd-title {
    text-align: center;
    font-size: 12px;
    font-weight: bold;
    letter-spacing: .3px;
    vertical-align: middle !important;
}

.hd-meta-line {
    min-height: 11px;
}

.mode-opt {
    display: inline-block;
    margin-right: 15px;
}

.part-desc {
    text-align: left;
}

.penalty-row td {
    padding-top: 4px !important;
    padding-bottom: 4px !important;
}

.penalty-description {
    font-size: 8px;
    line-height: 1.4;
}

.amount-summary td {
    height: 7mm;
    vertical-align: middle !important;
}

.summary-label {
    text-align: right;
    font-weight: bold;
}

.summary-value {
    text-align: right;
    font-weight: bold;
}

.net-amount td {
    border-top: 1px solid #000;
    font-size: 10px;
    font-weight: bold;
}

.a-sig {
    text-align: center;
    margin-top: 8mm;
}

.a-name {
    font-weight: bold;
    text-transform: uppercase;
    width: 62%;
    margin: 0 auto;
    min-height: 12px;
    border-bottom: 1px solid #000;
}

.a-pos {
    font-weight: bold;
    min-height: 11px;
}

.a-label {
    font-size: 8.5px;
    margin-top: 1px;
}

.a-date {
    font-size: 8.5px;
    margin-top: 3px;
}

.chk {
    margin-top: 2px;
    font-size: 8.5px;
}

.lab {
    font-size: 8.5px;
    vertical-align: middle !important;
}

.cap {
    font-size: 7.5px;
}

@media print {
    html,
    body {
        width: 100%;
        background: #fff !important;
        margin: 0 !important;
        padding: 0 !important;
    }

    .dv-toolbar,
    header,
    nav,
    aside,
    .sidebar,
    .app-sidebar,
    .topbar {
        display: none !important;
    }

    .dv-print-wrapper {
        margin: 0;
        padding: 0;
    }

    .paper {
        width: 100%;
        min-height: auto;
        margin: 0;
        padding: 0;
        box-shadow: none;
    }

    table.t tr {
        page-break-inside: avoid;
    }
}
</style>

<div class="dv-print-wrapper">

    {{-- TOOLBAR --}}
    <div class="dv-toolbar">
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
            <a
                href="{{ route('deliveries.show', $delivery) }}"
                class="toolbar-btn back-btn"
            >
                Back to Delivery
            </a>

            <button
                type="button"
                class="toolbar-btn print-button"
                onclick="window.print()"
            >
                Print DV
            </button>
        </div>
    </div>

    <main class="paper">

        {{-- HEADER --}}
        <table class="t first">
            <colgroup>
                <col style="width: 14%;">
                <col style="width: 56%;">
                <col style="width: 30%;">
            </colgroup>

            <tr>
                <td rowspan="2" class="hd-logo center mid nb-r" style="height: 24mm;">
                    <img src="{{ $pagasaLogo }}" alt="DOST-PAGASA Logo">
                </td>

                <td class="hd-text nb-l nb-b" style="height: 17mm;">
                    <div>Republic of the Philippines</div>
                    <div class="dept">DEPARTMENT OF SCIENCE AND TECHNOLOGY</div>
                    <div class="agency">
                        Philippine Atmospheric, Geophysical and Astronomical Services Administration (PAGASA)
                    </div>
                </td>

                <td>
                    <span class="b">Fund Cluster:</span>
                    {{ $value('fund_cluster') }}
                </td>
            </tr>

            <tr>
                <td class="hd-title nb-l" style="height: 8mm;">
                    DISBURSEMENT VOUCHER
                </td>

                <td style="height: 8mm;">
                    <div class="hd-meta-line">
                        <span class="b">Date:</span>
                        {{ $formatDate($value('dv_date')) }}
                    </div>

                    <div class="hd-meta-line">
                        <span class="b">DV No.:</span>
                        {{ $value('dv_no') }}
                    </div>
                </td>
            </tr>
        </table>

        {{-- MODE OF PAYMENT / PAYEE / ADDRESS --}}
        <table class="t">
            <colgroup>
                <col style="width: 14%;">
                <col style="width: 56%;">
                <col style="width: 15%;">
                <col style="width: 15%;">
            </colgroup>

            <tr>
                <td class="b mid" style="height: 9mm;">
                    Mode of<br>Payment
                </td>

                <td colspan="3" class="mid">
                    <span class="mode-opt">
                        {{ $box($mode === 'MDS check') }} MDS Check
                    </span>

                    <span class="mode-opt">
                        {{ $box($mode === 'Commercial check') }} Commercial Check
                    </span>

                    <span class="mode-opt">
                        {{ $box($mode === 'ADA') }} ADA
                    </span>

                    <span class="mode-opt">
                        {{ $box($mode === 'Others') }}
                        Others (Please specify): {{ $value('mode_others') }}
                    </span>
                </td>
            </tr>

            <tr>
                <td class="b mid" style="height: 8mm;">Payee</td>

                <td class="mid">
                    {{ $value('payee') }}
                </td>

                <td colspan="2" class="mid">
                    <span class="small">TIN/Employee No.:</span><br>
                    {{ $value('tin_employee_no') }}
                </td>
            </tr>

            <tr>
                <td class="b mid" style="height: 8mm;">Address</td>

                <td class="mid">
                    {{ $value('address') }}
                </td>

                <td colspan="2" class="mid">
                    <span class="small">ORS/BURS No.:</span><br>
                    {{ $value('ors_burs_no') }}
                </td>
            </tr>
        </table>

        {{-- PARTICULARS AND PENALTY SUMMARY --}}
        <table class="t">
            <colgroup>
                <col style="width: 52%;">
                <col style="width: 17%;">
                <col style="width: 13%;">
                <col style="width: 18%;">
            </colgroup>

            <tr>
                <th style="height: 7mm; border-top-width: 1px;">
                    Particulars
                </th>

                <th style="border-top-width: 1px;">
                    Responsibility Center
                </th>

                <th style="border-top-width: 1px;">
                    MFO/PAP
                </th>

                <th style="border-top-width: 1px;">
                    Amount
                </th>
            </tr>

            @foreach($particulars as $item)
                <tr>
                    <td class="part-desc nb-b" style="height: 8mm;">
                        {!! nl2br(e($item['particulars'] ?? '')) !!}
                    </td>

                    <td class="center nb-b">
                        {{ $item['responsibility_center'] ?? '' }}
                    </td>

                    <td class="center nb-b">
                        {{ $item['mfo_pap'] ?? '' }}
                    </td>

                    <td class="right nb-b">
                        {{ $formatAmount($item['amount'] ?? '') }}
                    </td>
                </tr>
            @endforeach

            @for($i = 0; $i < max(0, 3 - count($particulars)); $i++)
                <tr>
                    <td style="height: 8mm;">&nbsp;</td>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                </tr>
            @endfor

            {{-- GROSS / LESS PENALTY / AMOUNT DUE: lalabas lang kung may penalty --}}
            @if($hasPenalty)

                {{-- GROSS AMOUNT --}}
                <tr class="amount-summary">
                    <td colspan="3" class="summary-label">
                        Gross Amount:
                    </td>

                    <td class="summary-value">
                        PHP {{ number_format($grossAmount, 2) }}
                    </td>
                </tr>

                {{-- LESS PENALTY --}}
                <tr class="penalty-row">
                    <td colspan="3">
                        <div class="b">Less Penalty:</div>

                        <div class="penalty-description">
                            PHP {{ number_format($grossAmount, 2) }}
                            x {{ rtrim(rtrim(number_format($penaltyRate, 3, '.', ''), '0'), '.') }}
                            x {{ $penaltyDays }} calendar days

                            @if($penaltyStart && $penaltyEnd)
                                ({{ $penaltyStart }} to {{ $penaltyEnd }})
                            @endif
                        </div>
                    </td>

                    <td class="right b mid">
                        ({{ number_format($penaltyAmount, 2) }})
                    </td>
                </tr>

                {{-- AMOUNT DUE --}}
                <tr class="amount-summary net-amount">
                    <td colspan="3" class="summary-label">
                        AMOUNT DUE:
                    </td>

                    <td class="summary-value">
                        PHP {{ number_format($amountDue, 2) }}
                    </td>
                </tr>

            @endif
        </table>

        {{-- BOX A --}}
        <table class="t">
            <colgroup>
                <col style="width: 5%;">
                <col style="width: 95%;">
            </colgroup>

            <tr>
                <td class="b">A.</td>

                <td style="height: 27mm;">
                    <div>
                        Certified: Expenses / Cash Advance necessary, lawful and incurred under my direct supervision.
                    </div>

                    <div class="a-sig">
                        <div class="a-name">
                            {{ $value('box_a_printed_name') }}
                        </div>

                        <div class="a-pos">
                            {{ $value('box_a_position') }}
                        </div>

                        <div class="a-label">
                            Printed Name, Designation and Signature of Supervisor
                        </div>

                        <div class="a-date">
                            Date: {{ $formatDate($value('box_a_date')) }}
                        </div>
                    </div>
                </td>
            </tr>
        </table>

        {{-- BOX B --}}
        <table class="t">
            <colgroup>
                <col style="width: 5%;">
                <col style="width: 47%;">
                <col style="width: 17%;">
                <col style="width: 13%;">
                <col style="width: 18%;">
            </colgroup>

            <tr>
                <td class="b" style="height: 6mm;">B.</td>
                <th style="height: 6mm;">Account Title</th>
                <th>UACS Code</th>
                <th>Debit</th>
                <th>Credit</th>
            </tr>

            @foreach($entries as $entry)
                <tr>
                    <td></td>

                    <td style="height: 5.5mm;">
                        {{ $entry['account_title'] ?? '' }}
                    </td>

                    <td class="center">
                        {{ $entry['uacs_code'] ?? '' }}
                    </td>

                    <td class="right">
                        {{ $formatAmount($entry['debit'] ?? '') }}
                    </td>

                    <td class="right">
                        {{ $formatAmount($entry['credit'] ?? '') }}
                    </td>
                </tr>
            @endforeach

            @for($i = 0; $i < $blankAcctRows; $i++)
                <tr>
                    <td></td>
                    <td style="height: 5.5mm;">&nbsp;</td>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                </tr>
            @endfor
        </table>

        {{-- BOX C AND BOX D --}}
        <table class="t">
            <colgroup>
                <col style="width: 5%;">
                <col style="width: 45%;">
                <col style="width: 5%;">
                <col style="width: 45%;">
            </colgroup>

            <tr>
                <td colspan="2" style="height: 22mm;">
                    <div>
                        <span class="b">C.</span>
                        &nbsp;
                        <span class="b">Certified:</span>
                    </div>

                    <div class="chk">
                        {{ $box(!empty($data['box_c_cash_available'])) }}
                        Cash Available
                    </div>

                    <div class="chk">
                        {{ $box(!empty($data['box_c_authority_to_debit'])) }}
                        Subject to Authority to Debit Account (when applicable)
                    </div>

                    <div class="chk">
                        {{ $box(!empty($data['box_c_supporting_complete']) || !empty($data['box_c_supporting_proper'])) }}
                        Supporting documents complete and amount claimed proper
                    </div>
                </td>

                <td colspan="2">
                    <span class="b">D.</span>
                    &nbsp;
                    <span class="b">Approved for Payment</span>
                </td>
            </tr>

            <tr>
                <td class="lab">Signature</td>
                <td style="height: 11mm;"></td>
                <td class="lab">Signature</td>
                <td></td>
            </tr>

            <tr>
                <td class="lab">Printed Name</td>

                <td class="center b mid" style="height: 7mm;">
                    {{ $boxCName }}
                </td>

                <td class="lab">Printed Name</td>

                <td class="center b mid">
                    {{ $value('box_d_printed_name') }}

                    @if($value('box_d_second_printed_name'))
                        <br>
                        {{ $value('box_d_second_printed_name') }}
                    @endif
                </td>
            </tr>

            <tr>
                <td class="lab">Position</td>

                <td class="center mid" style="height: 9mm;">
                    {{ $boxCPosition }}

                    <div class="cap">
                        Head, Accounting Unit / Authorized Representative
                    </div>
                </td>

                <td class="lab">Position</td>

                <td class="center mid">
                    {{ $value('box_d_position') }}

                    <div class="cap">
                        Agency Head / Authorized Representative
                    </div>
                </td>
            </tr>

            <tr>
                <td class="lab center">Date</td>

                <td class="center mid" style="height: 7mm;">
                    {{ $formatDate($value('box_c_date')) }}
                </td>

                <td class="lab center">Date</td>

                <td class="center mid">
                    {{ $formatDate($value('box_d_date')) }}
                </td>
            </tr>
        </table>

        {{-- BOX E --}}
        <table class="t">
            <colgroup>
                <col style="width: 44%;">
                <col style="width: 14%;">
                <col style="width: 31%;">
                <col style="width: 11%;">
            </colgroup>

            <tr>
                <td colspan="3" style="height: 6mm;">
                    <span class="b">E.</span>
                    &nbsp;
                    <span class="b">Receipt of Payment</span>
                </td>

                <td rowspan="2">
                    <span class="small">JEV No.</span>
                    <div class="center b">
                        {{ $value('jev_no') }}
                    </div>
                </td>
            </tr>

            <tr>
                <td style="height: 9mm;">
                    <span class="small">Check/ADA No.:</span><br>
                    {{ $value('box_e_check_ada_no') }}
                </td>

                <td>
                    <span class="small">Date:</span><br>
                    {{ $formatDate($value('box_e_date')) }}
                </td>

                <td>
                    <span class="small">Bank Name &amp; Account No.:</span><br>
                    {{ $value('box_e_bank_account') }}
                </td>
            </tr>

            <tr>
                <td style="height: 9mm;">
                    <span class="small">Signature:</span>
                </td>

                <td>
                    <span class="small">Date:</span><br>
                    {{ $formatDate($value('box_e_date_received')) }}
                </td>

                <td>
                    <span class="small">Printed Name:</span><br>
                    {{ $value('box_e_payee_printed_name') }}
                </td>

                <td rowspan="2">
                    <span class="small">Date:</span>
                    <div class="center">
                        {{ $formatDate($value('jev_date')) }}
                    </div>
                </td>
            </tr>

            <tr>
                <td colspan="3" style="height: 9mm;">
                    <span class="small">
                        Official Receipt No. &amp; Date / Other Documents:
                    </span>
                    <br>
                    {{ $value('box_e_receipt_details') }}
                </td>
            </tr>
        </table>

    </main>
</div>

<script>
function changePaperSize(mode) {
    const url = new URL(window.location.href);
    url.searchParams.set('paper', mode);
    window.location.href = url.toString();
}
</script>
@endsection