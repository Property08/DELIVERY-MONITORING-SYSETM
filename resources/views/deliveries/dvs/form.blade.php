@extends('layouts.app')
@section('title', $dv->exists ? 'Edit Disbursement Voucher' : 'Create Disbursement Voucher')
@section('content')

@php
    $data = old('form_data', $formData ?? []);

    if (!is_array($data)) {
        $data = [];
    }

    /*
    |--------------------------------------------------------------------------
    | SUPPLIER AUTO-FILL
    |--------------------------------------------------------------------------
    */

    $supplier = $delivery->supplier;

    if (blank($data['payee'] ?? null)) {
        $data['payee'] = $supplier?->supplier_name
            ?? $delivery->supplier_name
            ?? '';
    }

    if (blank($data['tin_employee_no'] ?? null)) {
        $data['tin_employee_no'] = $supplier?->tin
            ?? $delivery->supplier_tin
            ?? '';
    }

    if (blank($data['address'] ?? null)) {
        $data['address'] = $supplier?->address
            ?? $delivery->supplier_address
            ?? '';
    }

    /*
    |--------------------------------------------------------------------------
    | GROSS AMOUNT AND PENALTY
    |--------------------------------------------------------------------------
    */

    $grossAmount = (float) ($data['gross_amount'] ?? $delivery->contract_amount ?? 0);

    $penaltyRate = (float) ($data['penalty_rate'] ?? 0.001);

    $penaltyDays = (int) ($data['penalty_days'] ?? 0);

    $penaltyAmount = (float) ($data['penalty_amount'] ?? 0);

    $amountDue = (float) ($data['amount_due'] ?? max(0, $grossAmount - $penaltyAmount));

    $penaltyStartDate = $data['penalty_start_date']
        ?? $data['delivery_deadline']
        ?? ($delivery->delivery_date
            ? \Illuminate\Support\Carbon::parse($delivery->delivery_date)->format('Y-m-d')
            : '');

    $penaltyEndDate = $data['penalty_end_date']
        ?? $data['actual_delivery_date']
        ?? ($delivery->date_delivered
            ? \Illuminate\Support\Carbon::parse($delivery->date_delivered)->format('Y-m-d')
            : '');

    /*
    |--------------------------------------------------------------------------
    | PENALTY NOTE (para makita kung bakit walang penalty)
    |--------------------------------------------------------------------------
    */

    $penaltyNote = null;

    if (!$delivery->delivery_date) {
        $penaltyNote = 'No Delivery Deadline (delivery_date) set in the Delivery Record..';
    } elseif (!$delivery->date_delivered) {
        $penaltyNote = 'No Date Delivered recorded in the Delivery Record yet.';
    } elseif (!is_numeric($delivery->contract_amount) || (float) $delivery->contract_amount <= 0) {
        $penaltyNote = 'No valid Contract Amount in the Delivery Record.';
    }

    /*
    |--------------------------------------------------------------------------
    | PARTICULARS AND ACCOUNTING ENTRIES
    |--------------------------------------------------------------------------
    */

    $particulars = $data['particulars'] ?? [];

    $accountingEntries = $data['accounting_entries'] ?? [];

    if (!is_array($particulars) || empty($particulars)) {
        $particulars = [[
            'particulars' => $data['dv_auto_particulars'] ?? ($delivery->item_description ?? ''),
            'responsibility_center' => '',
            'mfo_pap' => '',
            'amount' => $grossAmount > 0 ? number_format($grossAmount, 2, '.', '') : '',
        ]];
    }

    if (!is_array($accountingEntries) || empty($accountingEntries)) {
        $accountingEntries = [[
            'account_title' => '',
            'uacs_code' => '',
            'debit' => '',
            'credit' => '',
        ]];
    }

    $field = fn($key, $default = '') => $data[$key] ?? $default;

    $pagasaLogo = asset('images/' . rawurlencode('(PAGASA)_logo.png'));

    /*
    |--------------------------------------------------------------------------
    | FORM FIELD HELPERS
    |--------------------------------------------------------------------------
    */

    $fld = function (
        string $label,
        string $id,
        string $key,
        string $type = 'text',
        array $o = []
    ) use ($field) {
        $cls = 'fg' . (!empty($o['full']) ? ' full' : '');

        $val = e($field($key, $o['default'] ?? ''));

        $ph = isset($o['ph'])
            ? ' placeholder="' . e($o['ph']) . '"'
            : '';

        $control = $type === 'textarea'
            ? '<textarea id="' . $id . '" name="form_data[' . $key . ']" rows="2">' . $val . '</textarea>'
            : '<input type="' . $type . '" id="' . $id . '" name="form_data[' . $key . ']" value="' . $val . '"' . $ph . '>';

        $note = isset($o['note'])
            ? '<small>' . e($o['note']) . '</small>'
            : '';

        return new \Illuminate\Support\HtmlString(
            '<div class="' . $cls . '"><label for="' . $id . '">' . e($label) . '</label>' . $control . $note . '</div>'
        );
    };

    $chk = function (
        string $label,
        string $id,
        string $key
    ) use ($field) {
        $checked = $field($key) ? ' checked' : '';

        return new \Illuminate\Support\HtmlString(
            '<label class="choice"><input type="checkbox" id="' . $id . '" name="form_data[' . $key . ']" value="1"' . $checked . '><span>' . e($label) . '</span></label>'
        );
    };
@endphp


<div class="dv-page">

    <div class="dv-head">
        <div>
            <h1>{{ $dv->exists ? 'Edit disbursement voucher' : 'New disbursement voucher' }}</h1>
            <p>Fill in the form on the left. The voucher on the right updates as you type.</p>
        </div>

        <a href="{{ route('deliveries.show', $delivery) }}" class="btn btn-ghost">
            Back to delivery
        </a>
    </div>

    @if ($errors->any())
        <div class="dv-alert" role="alert">
            <strong>Please fix the following:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form id="dvForm" method="POST"
          action="{{ $dv->exists
              ? route('deliveries.dvs.update', [$delivery, $dv])
              : route('deliveries.dvs.store', $delivery) }}">

        @csrf

        @if($dv->exists)
            @method('PUT')
        @endif

        <div class="dv-layout">

            {{-- FORM --}}

            <div class="dv-panel dv-main">

                {{-- VOUCHER DETAILS --}}

                <section class="dv-sec">
                    <div class="dv-sec-head">
                        <div>
                            <h2>Voucher details</h2>
                        </div>
                    </div>

                    <div class="g2">
                        {{ $fld('Entity name', 'dv_entity_name', 'entity_name', 'text', ['default' => 'PAGASA', 'full' => true]) }}

                        {{ $fld('Fund cluster', 'dv_fund_cluster', 'fund_cluster') }}

                        {{ $fld('Form reference', 'dv_form_reference', 'form_reference') }}

                        {{ $fld('DV No.', 'dv_no', 'dv_no', 'text', [
                            'ph' => '0000-00-0000',
                            'note' => 'Format 0000-00-0000. The next number is suggested for you.'
                        ]) }}

                        {{ $fld('DV date', 'dv_date', 'dv_date', 'date') }}
                    </div>

                    <fieldset class="fg mode">
                        <legend>Mode of payment</legend>

                        <div class="seg">
                            @foreach([
                                'MDS check' => 'MDS check',
                                'Commercial check' => 'Commercial check',
                                'ADA' => 'ADA',
                                'Others' => 'Others'
                            ] as $value => $label)
                                <label>
                                    <input type="radio"
                                           class="dv-mode-radio"
                                           name="form_data[mode]"
                                           value="{{ $value }}"
                                           {{ $field('mode') === $value ? 'checked' : '' }}>
                                    <span>{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    <div class="g2" id="modeOthersWrap" hidden>
                        {{ $fld('Please specify', 'dv_mode_others', 'mode_others') }}
                    </div>
                </section>


                {{-- PAYEE --}}

                <section class="dv-sec">
                    <div class="dv-sec-head">
                        <div>
                            <h2>Payee</h2>
                        </div>
                    </div>

                    <div class="g2">
                        {{ $fld('Payee', 'dv_payee', 'payee') }}

                        {{ $fld('TIN or employee no.', 'dv_tin', 'tin_employee_no') }}

                        {{ $fld('Address', 'dv_address', 'address') }}

                        {{ $fld('ORS or BURS no.', 'dv_ors', 'ors_burs_no') }}
                    </div>
                </section>


                {{-- PARTICULARS --}}

                <section class="dv-sec">
                    <div class="dv-sec-head">
                        <div>
                            <h2>Particulars</h2>
                            <p>One line per item being paid.</p>
                        </div>

                        <button type="button" class="btn btn-soft" id="addParticular">
                            Add line
                        </button>
                    </div>

                    <div class="lines" id="particularList"
                         style="--cols: minmax(0,2.4fr) minmax(0,1fr) minmax(0,.9fr) minmax(0,1fr) 34px">

                        <div class="line-head" aria-hidden="true">
                            <span>Description</span>
                            <span>Resp. center</span>
                            <span>MFO/PAP</span>
                            <span class="r">Amount</span>
                            <span></span>
                        </div>

                        @foreach($particulars as $index => $item)
                            <div class="line dv-part-row">

                                <textarea class="dv-part-desc"
                                          rows="2"
                                          placeholder="Description"
                                          aria-label="Description"
                                          name="form_data[particulars][{{ $index }}][particulars]">{{ $item['particulars'] ?? '' }}</textarea>

                                <input type="text"
                                       class="dv-part-rc"
                                       placeholder="Resp. center"
                                       aria-label="Responsibility center"
                                       name="form_data[particulars][{{ $index }}][responsibility_center]"
                                       value="{{ $item['responsibility_center'] ?? '' }}">

                                <input type="text"
                                       class="dv-part-mfo"
                                       placeholder="MFO/PAP"
                                       aria-label="MFO/PAP"
                                       name="form_data[particulars][{{ $index }}][mfo_pap]"
                                       value="{{ $item['mfo_pap'] ?? '' }}">

                                <input type="number"
                                       step="0.01"
                                       min="0"
                                       class="dv-part-amt num"
                                       placeholder="0.00"
                                       aria-label="Amount"
                                       name="form_data[particulars][{{ $index }}][amount]"
                                       value="{{ $item['amount'] ?? '' }}">

                                <button type="button"
                                        class="btn-x remove-row"
                                        aria-label="Remove line"
                                        title="Remove line">&times;</button>
                            </div>
                        @endforeach
                    </div>

                    <p class="field-note">
                        The total of the particulars is treated as the gross amount before penalty.
                    </p>

                    {{-- PENALTY NOTE AND RECOMPUTE --}}
                    <div class="field-note">
                        @if($penaltyDays > 0 && $penaltyAmount > 0)
                            Penalty in DV: {{ $penaltyDays }} araw, PHP {{ number_format($penaltyAmount, 2) }}.
                        @else
                            No penalty on this DV.
                            @if($penaltyNote)
                                {{ $penaltyNote }}
                            @endif
                        @endif

                        @if($dv->exists)
                            <br>
                            <label class="choice">
                                <input type="checkbox" name="refresh_penalty" value="1">
                                <span>Recompute penalty from the current Delivery Record</span>
                            </label>
                        @endif
                    </div>
                </section>


                {{-- ACCOUNTING ENTRIES --}}

                <section class="dv-sec">
                    <div class="dv-sec-head">
                        <div>
                            <h2>Accounting entries (Box B)</h2>
                            <p>Total debit and credit should match.</p>
                        </div>

                        <button type="button" class="btn btn-soft" id="addAccounting">
                            Add line
                        </button>
                    </div>

                    <div class="lines" id="accountingList"
                         style="--cols: minmax(0,2.2fr) minmax(0,1fr) minmax(0,1fr) minmax(0,1fr) 34px">

                        <div class="line-head" aria-hidden="true">
                            <span>Account title</span>
                            <span>UACS code</span>
                            <span class="r">Debit</span>
                            <span class="r">Credit</span>
                            <span></span>
                        </div>

                        @foreach($accountingEntries as $index => $item)
                            <div class="line dv-acct-row">

                                <input type="text"
                                       class="dv-acct-title"
                                       placeholder="Account title"
                                       aria-label="Account title"
                                       name="form_data[accounting_entries][{{ $index }}][account_title]"
                                       value="{{ $item['account_title'] ?? '' }}">

                                <input type="text"
                                       class="dv-acct-uacs"
                                       placeholder="UACS code"
                                       aria-label="UACS code"
                                       name="form_data[accounting_entries][{{ $index }}][uacs_code]"
                                       value="{{ $item['uacs_code'] ?? '' }}">

                                <input type="number"
                                       step="0.01"
                                       min="0"
                                       class="dv-acct-debit num"
                                       placeholder="0.00"
                                       aria-label="Debit"
                                       name="form_data[accounting_entries][{{ $index }}][debit]"
                                       value="{{ $item['debit'] ?? '' }}">

                                <input type="number"
                                       step="0.01"
                                       min="0"
                                       class="dv-acct-credit num"
                                       placeholder="0.00"
                                       aria-label="Credit"
                                       name="form_data[accounting_entries][{{ $index }}][credit]"
                                       value="{{ $item['credit'] ?? '' }}">

                                <button type="button"
                                        class="btn-x remove-row"
                                        aria-label="Remove line"
                                        title="Remove line">&times;</button>
                            </div>
                        @endforeach
                    </div>

                    <div class="totals">
                        <span>Debit <b id="totDebit">0.00</b></span>
                        <span>Credit <b id="totCredit">0.00</b></span>
                        <span class="chip" id="balanceChip" data-state="idle">No entries yet</span>
                    </div>
                </section>


                {{-- CERTIFICATION AND APPROVAL --}}

                <section class="dv-sec">
                    <div class="dv-sec-head">
                        <div>
                            <h2>Certification and approval</h2>
                            <p>Signatories for Boxes A, C and D.</p>
                        </div>
                    </div>

                    <div class="sign">
                        <h3>Box A: Supervisor certification</h3>

                        <div class="g3">
                            {{ $fld('Printed name', 'dv_box_a_name', 'box_a_printed_name') }}

                            {{ $fld('Position', 'dv_box_a_pos', 'box_a_position') }}

                            {{ $fld('Date', 'dv_box_a_date', 'box_a_date', 'date') }}
                        </div>
                    </div>

                    <div class="sign">
                        <h3>Box C: Accounting</h3>

                        <div class="checks">
                            {{ $chk('Cash available', 'dv_box_c_cash', 'box_c_cash_available') }}

                            {{ $chk('Subject to authority to debit account', 'dv_box_c_ada', 'box_c_authority_to_debit') }}

                            {{ $chk('Supporting documents complete', 'dv_box_c_docs', 'box_c_supporting_complete') }}

                            {{ $chk('Amount claimed proper', 'dv_box_c_proper', 'box_c_supporting_proper') }}
                        </div>

                        <div class="g3">
                            {{ $fld('Printed name', 'dv_box_c_name', 'box_c_printed_name') }}

                            {{ $fld('Position', 'dv_box_c_pos', 'box_c_position') }}

                            {{ $fld('Date', 'dv_box_c_date', 'box_c_date', 'date') }}
                        </div>
                    </div>

                    <div class="sign">
                        <h3>Box D: Approved for payment</h3>

                        <div class="g3">
                            {{ $fld('Printed name', 'dv_box_d_name', 'box_d_printed_name') }}

                            {{ $fld('Position', 'dv_box_d_pos', 'box_d_position') }}

                            {{ $fld('Date', 'dv_box_d_date', 'box_d_date', 'date') }}
                        </div>

                        <div class="g3" style="margin-top:14px">
                            {{ $fld('Additional printed name', 'dv_box_d_second_name', 'box_d_second_printed_name') }}
                        </div>
                    </div>
                </section>


                {{-- PAYMENT AND JEV --}}

                <section class="dv-sec">
                    <div class="dv-sec-head">
                        <div>
                            <h2>Payment and journal entry</h2>
                            <p>Box E and the JEV.</p>
                        </div>
                    </div>

                    <div class="g2">
                        {{ $fld('Check or ADA no.', 'dv_box_e_check', 'box_e_check_ada_no') }}

                        {{ $fld('Payment date', 'dv_box_e_date', 'box_e_date', 'date') }}

                        {{ $fld('Bank name and account no.', 'dv_box_e_bank', 'box_e_bank_account') }}

                        {{ $fld('Payee printed name', 'dv_box_e_payee', 'box_e_payee_printed_name') }}

                        {{ $fld('Date received', 'dv_box_e_date_rec', 'box_e_date_received', 'date') }}

                        <div></div>

                        {{ $fld('Official receipt no. and date / other documents', 'dv_box_e_receipt', 'box_e_receipt_details', 'textarea', ['full' => true]) }}

                        {{ $fld('JEV no.', 'dv_jev_no', 'jev_no') }}

                        {{ $fld('JEV date', 'dv_jev_date', 'jev_date', 'date') }}
                    </div>
                </section>

            </div>


            {{-- LIVE PREVIEW --}}

            <aside class="dv-aside" aria-label="Live preview">
                <div class="dv-panel dv-preview-panel">

                    <div class="dv-preview-title">Live preview</div>

                    <div class="dv-stage" id="dvStage">
                        <div class="dv-scaler" id="dvScaler">

                            <div class="dv-sheet" id="dvPreviewSheet">

                                {{-- HEADER --}}

                                <table class="t first">
                                    <colgroup>
                                        <col style="width:14%">
                                        <col style="width:56%">
                                        <col style="width:30%">
                                    </colgroup>

                                    <tr>
                                        <td rowspan="2" class="hd-logo center mid nb-r" style="height:24mm">
                                            <img src="{{ $pagasaLogo }}" alt="DOST-PAGASA Logo">
                                        </td>

                                        <td class="hd-text nb-l nb-b" style="height:17mm">
                                            <div>Republic of the Philippines</div>
                                            <div class="dept">DEPARTMENT OF SCIENCE AND TECHNOLOGY</div>
                                            <div class="agency">Philippine Atmospheric, Geophysical and Astronomical Services Administration (PAGASA)</div>
                                        </td>

                                        <td>
                                            <span class="b">Fund Cluster:</span>
                                            <span id="prevFundCluster"></span>
                                        </td>
                                    </tr>

                                    <tr>
                                        <td class="hd-title nb-l" style="height:8mm">
                                            DISBURSEMENT VOUCHER
                                        </td>

                                        <td style="height:8mm">
                                            <div class="hd-meta-line">
                                                <span class="b">Date:</span>
                                                <span id="prevDvDate"></span>
                                            </div>

                                            <div class="hd-meta-line">
                                                <span class="b">DV No.:</span>
                                                <span id="prevDvNo"></span>
                                            </div>
                                        </td>
                                    </tr>
                                </table>


                                {{-- PAYMENT MODE AND PAYEE --}}

                                <table class="t">
                                    <colgroup>
                                        <col style="width:14%">
                                        <col style="width:56%">
                                        <col style="width:15%">
                                        <col style="width:15%">
                                    </colgroup>

                                    <tr>
                                        <td class="b mid" style="height:9mm">Mode of<br>Payment</td>

                                        <td colspan="3" class="mid">
                                            <span class="mode-opt" id="prevModeMds">☐ MDS Check</span>
                                            <span class="mode-opt" id="prevModeComm">☐ Commercial Check</span>
                                            <span class="mode-opt" id="prevModeAda">☐ ADA</span>
                                            <span class="mode-opt" id="prevModeOthers">☐ Others (Please specify): <span id="prevModeOthersVal"></span></span>
                                        </td>
                                    </tr>

                                    <tr>
                                        <td class="b mid" style="height:8mm">Payee</td>
                                        <td class="mid" id="prevPayee"></td>
                                        <td colspan="2" class="mid">
                                            <span class="small">TIN/Employee No.:</span><br>
                                            <span id="prevTin"></span>
                                        </td>
                                    </tr>

                                    <tr>
                                        <td class="b mid" style="height:8mm">Address</td>
                                        <td class="mid" id="prevAddress"></td>
                                        <td colspan="2" class="mid">
                                            <span class="small">ORS/BURS No.:</span><br>
                                            <span id="prevOrs"></span>
                                        </td>
                                    </tr>
                                </table>


                                {{-- PARTICULARS AND PENALTY --}}

                                <table class="t">
                                    <colgroup>
                                        <col style="width:52%">
                                        <col style="width:17%">
                                        <col style="width:13%">
                                        <col style="width:18%">
                                    </colgroup>

                                    <tr>
                                        <th style="height:7mm;border-top-width:1px">Particulars</th>
                                        <th style="border-top-width:1px">Responsibility Center</th>
                                        <th style="border-top-width:1px">MFO/PAP</th>
                                        <th style="border-top-width:1px">Amount</th>
                                    </tr>

                                    <tbody id="prevParticularsBody"></tbody>

                                    {{-- Lalabas lang ang tatlong row na ito kung may penalty (kinokontrol ng JS) --}}
                                    <tr class="dv-penalty-row">
                                        <td colspan="3" class="right b mid" style="height:7mm">
                                            Gross Amount:
                                        </td>
                                        <td class="right b mid" id="prevGrossAmount">
                                            PHP 0.00
                                        </td>
                                    </tr>

                                    <tr class="dv-penalty-row">
                                        <td colspan="3" class="right mid">
                                            <strong>Less Penalty:</strong>
                                            <div id="prevPenaltyFormula" style="font-size:8px;text-align:right;">
                                                No late-delivery penalty
                                            </div>
                                        </td>

                                        <td class="right mid" id="prevPenaltyAmount">
                                            PHP 0.00
                                        </td>
                                    </tr>

                                    <tr class="dv-penalty-row">
                                        <td colspan="3" class="right b mid" style="height:7mm">
                                            Amount Due:
                                        </td>

                                        <td class="right b mid" id="prevAmountDue">
                                            PHP 0.00
                                        </td>
                                    </tr>
                                </table>


                                {{-- BOX A --}}

                                <table class="t">
                                    <colgroup>
                                        <col style="width:5%">
                                        <col style="width:95%">
                                    </colgroup>

                                    <tr>
                                        <td class="b">A.</td>

                                        <td style="height:27mm">
                                            <div>
                                                Certified: Expenses / Cash Advance necessary, lawful and incurred under my direct supervision.
                                            </div>

                                            <div class="a-sig">
                                                <div class="a-name" id="prevBoxAName"></div>
                                                <div class="a-pos" id="prevBoxAPos"></div>

                                                <div class="a-label">
                                                    Printed Name, Designation and Signature of Supervisor
                                                </div>

                                                <div class="a-date">
                                                    Date: <span id="prevBoxADate"></span>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                </table>


                                {{-- BOX B --}}

                                <table class="t">
                                    <colgroup>
                                        <col style="width:5%">
                                        <col style="width:47%">
                                        <col style="width:17%">
                                        <col style="width:13%">
                                        <col style="width:18%">
                                    </colgroup>

                                    <tr>
                                        <td class="b" style="height:6mm">B.</td>
                                        <th style="height:6mm">Account Title</th>
                                        <th>UACS Code</th>
                                        <th>Debit</th>
                                        <th>Credit</th>
                                    </tr>

                                    <tbody id="prevAccountingBody"></tbody>
                                </table>


                                {{-- BOX C AND D --}}

                                <table class="t">
                                    <colgroup>
                                        <col style="width:5%">
                                        <col style="width:45%">
                                        <col style="width:5%">
                                        <col style="width:45%">
                                    </colgroup>

                                    <tr>
                                        <td colspan="2" style="height:22mm">
                                            <div>
                                                <span class="b">C.</span>
                                                &nbsp;<span class="b">Certified:</span>
                                            </div>

                                            <div class="chk">
                                                <span id="prevChkCash">☐</span> Cash Available
                                            </div>

                                            <div class="chk">
                                                <span id="prevChkAda">☐</span> Subject to Authority to Debit Account (when applicable)
                                            </div>

                                            <div class="chk">
                                                <span id="prevChkDocs">☐</span> Supporting documents complete and amount claimed proper
                                            </div>
                                        </td>

                                        <td colspan="2">
                                            <span class="b">D.</span>
                                            &nbsp;<span class="b">Approved for Payment</span>
                                        </td>
                                    </tr>

                                    <tr>
                                        <td class="lab">Signature</td>
                                        <td style="height:11mm"></td>
                                        <td class="lab">Signature</td>
                                        <td></td>
                                    </tr>

                                    <tr>
                                        <td class="lab">Printed Name</td>
                                        <td class="center b mid" style="height:7mm" id="prevBoxCName"></td>
                                        <td class="lab">Printed Name</td>
                                        <td class="center b mid" id="prevBoxDName"></td>
                                    </tr>

                                    <tr>
                                        <td class="lab">Position</td>

                                        <td class="center mid" style="height:9mm">
                                            <span id="prevBoxCPos"></span>
                                            <div class="cap">Head, Accounting Unit / Authorized Representative</div>
                                        </td>

                                        <td class="lab">Position</td>

                                        <td class="center mid">
                                            <span id="prevBoxDPos"></span>
                                            <div class="cap">Agency Head / Authorized Representative</div>
                                        </td>
                                    </tr>

                                    <tr>
                                        <td class="lab center">Date</td>
                                        <td class="center mid" style="height:7mm" id="prevBoxCDate"></td>
                                        <td class="lab center">Date</td>
                                        <td class="center mid" id="prevBoxDDate"></td>
                                    </tr>
                                </table>


                                {{-- BOX E AND JEV --}}

                                <table class="t">
                                    <colgroup>
                                        <col style="width:44%">
                                        <col style="width:14%">
                                        <col style="width:31%">
                                        <col style="width:11%">
                                    </colgroup>

                                    <tr>
                                        <td colspan="3" style="height:6mm">
                                            <span class="b">E.</span>
                                            &nbsp;<span class="b">Receipt of Payment</span>
                                        </td>

                                        <td rowspan="2">
                                            <span class="small">JEV No.</span>
                                            <div class="center b" id="prevJevNo"></div>
                                        </td>
                                    </tr>

                                    <tr>
                                        <td style="height:9mm">
                                            <span class="small">Check/ADA No.:</span><br>
                                            <span id="prevBoxECheck"></span>
                                        </td>

                                        <td>
                                            <span class="small">Date:</span><br>
                                            <span id="prevBoxEDate"></span>
                                        </td>

                                        <td>
                                            <span class="small">Bank Name & Account No.:</span><br>
                                            <span id="prevBoxEBank"></span>
                                        </td>
                                    </tr>

                                    <tr>
                                        <td style="height:9mm">
                                            <span class="small">Signature:</span>
                                        </td>

                                        <td>
                                            <span class="small">Date:</span><br>
                                            <span id="prevBoxEDateRec"></span>
                                        </td>

                                        <td>
                                            <span class="small">Printed Name:</span><br>
                                            <span id="prevBoxEPayee"></span>
                                        </td>

                                        <td rowspan="2">
                                            <span class="small">Date:</span>
                                            <div class="center" id="prevJevDate"></div>
                                        </td>
                                    </tr>

                                    <tr>
                                        <td colspan="3" style="height:9mm">
                                            <span class="small">Official Receipt No. & Date / Other Documents:</span><br>
                                            <span id="prevBoxEReceipt"></span>
                                        </td>
                                    </tr>
                                </table>

                            </div>
                        </div>
                    </div>
                </div>
            </aside>

        </div>


        {{-- STICKY ACTION BAR --}}

        <div class="dv-actions">
            <div class="sum">
                <span>
                    Amount due
                    <b>₱ <span id="barAmount">0.00</span></b>
                </span>
            </div>

            <a href="{{ route('deliveries.show', $delivery) }}" class="btn btn-ghost">
                Cancel
            </a>

            <button type="submit" class="btn btn-primary">
                {{ $dv->exists ? 'Save changes' : 'Save voucher' }}
            </button>
        </div>

    </form>
</div>


<style>
.dv-page {
    --ink: #16233a;
    --muted: #5f6f86;
    --rule: #d9e0ea;
    --soft: #f1f4f8;
    --brand: #0a2540;
    --accent: #1f6fb5;
    --ok: #15803d;
    --warn: #b45309;
    --danger: #b42318;
    --sticky-top: 12px;

    max-width: 1480px;
    margin: 0 auto;
    padding: 20px 16px 0;
    color: var(--ink);
}

.dv-page *,
.dv-page *::before,
.dv-page *::after {
    box-sizing: border-box;
}

.dv-page [hidden] {
    display: none !important;
}

/* HEADER */

.dv-head {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    gap: 16px;
    margin-bottom: 16px;
}

.dv-head h1 {
    margin: 0;
    font-size: 22px;
    font-weight: 700;
    color: var(--brand);
}

.dv-head p {
    margin: 4px 0 0;
    font-size: 13px;
    color: var(--muted);
}

.dv-alert {
    padding: 12px 16px;
    margin-bottom: 16px;
    border: 1px solid #fecaca;
    background: #fff1f2;
    color: #991b1b;
    border-radius: 8px;
    font-size: 13px;
}

.dv-alert ul {
    margin: 6px 0 0;
    padding-left: 20px;
}

/* LAYOUT */

.dv-layout {
    display: grid;
    grid-template-columns: minmax(0, 1.05fr) minmax(0, 1fr);
    gap: 20px;
    align-items: start;
}

.dv-panel {
    background: #fff;
    border: 1px solid var(--rule);
    border-radius: 8px;
}

.dv-aside {
    position: sticky;
    top: var(--sticky-top);
}

.dv-sec {
    padding: 22px 24px;
    border-bottom: 1px solid var(--rule);
}

.dv-sec:last-child {
    border-bottom: 0;
}

.dv-sec-head {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 12px;
    margin-bottom: 14px;
}

.dv-sec h2 {
    margin: 0;
    font-size: 16px;
    font-weight: 700;
    color: var(--brand);
}

.dv-sec-head p {
    margin: 3px 0 0;
    font-size: 12.5px;
    color: var(--muted);
}

/* FIELDS */

.g2 {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
}

.g3 {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;
}

.fg {
    display: flex;
    flex-direction: column;
    gap: 5px;
    min-width: 0;
    border: 0;
    padding: 0;
    margin: 0;
}

.fg.full {
    grid-column: 1 / -1;
}

.fg label,
.fg legend {
    font-size: 12.5px;
    font-weight: 600;
    color: #3b4a60;
    padding: 0;
}

.fg small {
    font-size: 11.5px;
    color: var(--muted);
}

.fg.mode {
    margin-top: 18px;
}

.fg.mode legend {
    margin-bottom: 8px;
}

#modeOthersWrap {
    margin-top: 12px;
    max-width: 420px;
    grid-template-columns: 1fr;
}

.dv-page input:not([type=radio]):not([type=checkbox]),
.dv-page textarea {
    width: 100%;
    min-height: 38px;
    padding: 8px 10px;
    font: inherit;
    font-size: 13.5px;
    color: var(--ink);
    background: #fff;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    outline: none;
}

.dv-page textarea {
    resize: vertical;
}

.dv-page input:focus,
.dv-page textarea:focus {
    border-color: var(--accent);
    box-shadow: 0 0 0 3px rgba(31, 111, 181, .16);
}

.num {
    text-align: right;
    font-variant-numeric: tabular-nums;
}

.field-note {
    margin: 10px 0 0;
    color: var(--muted);
    font-size: 11.5px;
}

/* MODE OF PAYMENT */

.seg {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.seg label {
    position: relative;
}

.seg input {
    position: absolute;
    inset: 0;
    opacity: 0;
    margin: 0;
    cursor: pointer;
}

.seg span {
    display: inline-block;
    padding: 8px 14px;
    font-size: 13px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    background: #fff;
}

.seg input:checked + span {
    background: var(--brand);
    border-color: var(--brand);
    color: #fff;
}

.seg input:focus-visible + span {
    outline: 2px solid var(--accent);
    outline-offset: 2px;
}

/* SIGNATORIES */

.sign {
    padding: 16px 0 0;
    margin-top: 16px;
    border-top: 1px dashed var(--rule);
}

.sign:first-of-type {
    border-top: 0;
    margin-top: 0;
    padding-top: 0;
}

.sign h3 {
    margin: 0 0 12px;
    font-size: 13.5px;
    font-weight: 700;
}

.checks {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 8px 16px;
    margin-bottom: 14px;
}

.choice {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 13px;
    cursor: pointer;
}

.choice input {
    accent-color: var(--brand);
    width: 16px;
    height: 16px;
}

/* LINE ITEMS */

.lines {
    display: grid;
    gap: 8px;
}

.line-head,
.line {
    display: grid;
    grid-template-columns: var(--cols);
    gap: 8px;
    align-items: start;
}

.line-head {
    font-size: 12px;
    font-weight: 600;
    color: var(--muted);
    padding: 0 2px;
}

.line-head .r {
    text-align: right;
}

.line {
    padding: 8px;
    background: var(--soft);
    border-radius: 6px;
}

.btn-x {
    width: 34px;
    height: 38px;
    border: 0;
    border-radius: 6px;
    background: transparent;
    color: var(--muted);
    font-size: 20px;
    line-height: 1;
    cursor: pointer;
}

.btn-x:hover {
    background: #fee2e2;
    color: var(--danger);
}

.btn-x:focus-visible {
    outline: 2px solid var(--accent);
}

/* ACCOUNTING TOTALS */

.totals {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px 20px;
    margin-top: 14px;
    font-size: 13px;
    color: var(--muted);
}

.totals b {
    color: var(--ink);
    font-variant-numeric: tabular-nums;
    margin-left: 4px;
}

.chip {
    padding: 3px 10px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 600;
    background: var(--soft);
    color: var(--muted);
}

.chip[data-state=ok] {
    background: #dcfce7;
    color: var(--ok);
}

.chip[data-state=warn] {
    background: #fef3c7;
    color: var(--warn);
}

/* BUTTONS */

.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 9px 16px;
    font-size: 13px;
    font-weight: 600;
    border: 0;
    border-radius: 6px;
    cursor: pointer;
    text-decoration: none;
}

.btn:focus-visible {
    outline: 2px solid var(--accent);
    outline-offset: 2px;
}

.btn-primary {
    background: var(--brand);
    color: #fff;
    min-width: 130px;
}

.btn-primary:hover {
    background: #0d3157;
}

.btn-soft {
    background: #e6eef8;
    color: var(--brand);
}

.btn-soft:hover {
    background: #d5e3f4;
}

.btn-ghost {
    background: #e8edf3;
    color: #334155;
}

.btn-ghost:hover {
    background: #dce3ec;
}

/* STICKY ACTION BAR */

.dv-actions {
    position: sticky;
    bottom: 0;
    z-index: 10;
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 20px -16px 0;
    padding: 12px 16px;
    background: rgba(255, 255, 255, .97);
    border-top: 1px solid var(--rule);
}

.dv-actions .sum {
    margin-right: auto;
    font-size: 13px;
    color: var(--muted);
}

.dv-actions .sum b {
    margin-left: 6px;
    font-size: 15px;
    color: var(--brand);
    font-variant-numeric: tabular-nums;
}

/* PREVIEW */

.dv-preview-panel {
    padding: 12px;
    background: #dfe5ee;
    border-color: #cfd8e4;
}

.dv-preview-title {
    margin: 0 2px 10px;
    font-size: 13px;
    font-weight: 700;
    color: #3b4a60;
}

.dv-stage {
    width: 100%;
    position: relative;
    overflow: hidden;
}

.dv-scaler {
    width: 210mm;
    transform-origin: top left;
}

/* VOUCHER SHEET */

.dv-sheet {
    width: 210mm;
    min-height: 297mm;
    padding: 9mm 10mm;
    background: #fff;
    color: #000;
    font: 9px/1.25 Arial, Helvetica, sans-serif;
    box-shadow: 0 3px 12px rgba(0, 0, 0, .15);
}

.dv-sheet *,
.dv-sheet *::before,
.dv-sheet *::after {
    font-family: Arial, Helvetica, sans-serif;
    letter-spacing: normal;
    text-transform: none;
}

.dv-sheet table.t {
    width: 100%;
    table-layout: fixed;
    border-collapse: collapse;
    margin: 0;
    min-width: 0;
    background: #fff;
    font-size: 9px;
    line-height: 1.25;
}

.dv-sheet table.t.first {
    border-top: 1px solid #000;
}

.dv-sheet table.t td,
.dv-sheet table.t th {
    font-weight: 400;
    color: #000;
    background: none;
    text-align: left;
    border-style: solid;
    border-color: #000;
    border-width: 0 1px 1px 1px;
    padding: 2px 4px;
    vertical-align: top;
    word-break: break-word;
}

.dv-sheet table.t th {
    text-align: center;
    vertical-align: middle;
}

.dv-sheet table.t .b {
    font-weight: 700;
}

.dv-sheet table.t .center {
    text-align: center;
}

.dv-sheet table.t .right {
    text-align: right;
}

.dv-sheet table.t .mid {
    vertical-align: middle;
}

.dv-sheet table.t .nb-r {
    border-right-width: 0;
}

.dv-sheet table.t .nb-l {
    border-left-width: 0;
}

.dv-sheet table.t .nb-b {
    border-bottom-width: 0;
}

.dv-sheet table.t .small {
    font-size: 8px;
}

.dv-sheet .hd-logo img {
    width: 16mm;
    height: auto;
}

.dv-sheet .hd-text {
    line-height: 1.3;
}

.dv-sheet .hd-text .dept {
    font-size: 10px;
    font-weight: 700;
}

.dv-sheet .hd-text .agency {
    font-size: 9.5px;
    font-weight: 700;
}

.dv-sheet table.t .hd-title {
    text-align: center;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: .3px;
    vertical-align: middle;
}

.dv-sheet .hd-meta-line {
    min-height: 11px;
}

.dv-sheet .mode-opt {
    display: inline-block;
    margin-right: 22px;
}

.dv-sheet .a-sig {
    text-align: center;
    margin-top: 8mm;
}

.dv-sheet .a-name {
    font-weight: 700;
    text-transform: uppercase !important;
    width: 62%;
    margin: 0 auto;
    min-height: 12px;
    border-bottom: 1px solid #000;
}

.dv-sheet .a-pos {
    font-weight: 700;
    min-height: 11px;
}

.dv-sheet .a-label {
    font-size: 8.5px;
    margin-top: 1px;
}

.dv-sheet .a-date {
    font-size: 8.5px;
    margin-top: 3px;
}

.dv-sheet #prevParticularsBody td {
    height: 8mm;
}

.dv-sheet #prevAccountingBody td {
    height: 5.5mm;
}

.dv-sheet #prevPenaltyFormula {
    overflow-wrap: anywhere;
}

.dv-sheet .chk {
    margin-top: 2px;
    font-size: 8.5px;
}

.dv-sheet table.t .lab {
    font-size: 8.5px;
    vertical-align: middle;
}

.dv-sheet .cap {
    font-size: 7.5px;
}

/* RESPONSIVE */

@media (max-width: 1100px) {
    .dv-layout {
        grid-template-columns: 1fr;
    }

    .dv-aside {
        position: static;
    }
}

@media (max-width: 720px) {
    .dv-head {
        flex-direction: column;
        align-items: flex-start;
    }

    .dv-sec {
        padding: 18px 16px;
    }

    .g2,
    .g3,
    .checks {
        grid-template-columns: 1fr;
    }

    .fg.full {
        grid-column: auto;
    }

    .line-head {
        display: none;
    }

    .line {
        grid-template-columns: 1fr 1fr !important;
    }

    .line > :first-child {
        grid-column: 1 / -1;
    }

    .btn-x {
        justify-self: end;
    }
}

@media (prefers-reduced-motion: no-preference) {
    .dv-page input,
    .dv-page textarea,
    .btn,
    .seg span {
        transition: border-color .12s, box-shadow .12s, background-color .12s;
    }
}
</style>


<script>
document.addEventListener('DOMContentLoaded', function () {

    const form = document.getElementById('dvForm');
    const partList = document.getElementById('particularList');
    const acctList = document.getElementById('accountingList');

    const prevPartBody = document.getElementById('prevParticularsBody');
    const prevAcctBody = document.getElementById('prevAccountingBody');

    if (!form || !partList || !acctList || !prevPartBody || !prevAcctBody) {
        console.error('DV form preview elements are missing.');
        return;
    }

    const elVal = id => {
        const el = document.getElementById(id);
        return el ? el.value || '' : '';
    };

    const setTxt = (id, txt) => {
        const el = document.getElementById(id);

        if (el) {
            el.textContent = txt ?? '';
        }
    };

    const fmtNum = num => {
        if (num === '' || num === null || num === undefined || !Number.isFinite(Number(num))) {
            return '';
        }

        return Number(num).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    };

    const q = (row, selector) => {
        const el = row.querySelector(selector);
        return el ? el.value || '' : '';
    };

    function blankRows(body, count, cols) {
        for (let i = 0; i < count; i++) {
            const tr = document.createElement('tr');

            for (let c = 0; c < cols; c++) {
                const td = document.createElement('td');
                td.innerHTML = '&nbsp;';
                tr.appendChild(td);
            }

            body.appendChild(tr);
        }
    }

    function cell(text, cls) {
        const td = document.createElement('td');

        if (cls) {
            td.className = cls;
        }

        td.textContent = text ?? '';

        return td;
    }

    function fmtDate(value) {
        if (!value) {
            return '';
        }

        const parts = value.split('-');

        return parts.length === 3
            ? parts[1] + '/' + parts[2] + '/' + parts[0]
            : value;
    }

    function shortPenaltyDate(value) {
        if (!value) {
            return '';
        }

        const parts = value.split('-');

        if (parts.length !== 3) {
            return value;
        }

        return parts[1] + '-' + parts[2] + '-' + parts[0].slice(-2);
    }

    function money(value) {
        return 'PHP ' + (fmtNum(value) || '0.00');
    }

    // Default Box C signatory
    const DEFAULT_C_NAME = 'BERNARD LOUISE C. DATUIN';
    const DEFAULT_C_POS = 'Chief, Accounting Section';

    /*
    |--------------------------------------------------------------------------
    | PENALTY VALUES FROM CONTROLLER
    |--------------------------------------------------------------------------
    | Gross amount is taken from the saved DV/Delivery snapshot.
    | Particulars amounts must NOT change the gross amount.
    */

    const grossAmount = Number(@json($grossAmount));
    const penaltyRate = Number(@json($penaltyRate));
    const penaltyDays = Number(@json($penaltyDays));

    const penaltyStartDate = @json($penaltyStartDate);
    const penaltyEndDate = @json($penaltyEndDate);

    function updateDvPreview() {

        // HEADER

        setTxt('prevFundCluster', elVal('dv_fund_cluster'));
        setTxt('prevDvDate', fmtDate(elVal('dv_date')));
        setTxt('prevDvNo', elVal('dv_no'));


        // MODE OF PAYMENT

        const checked = document.querySelector('.dv-mode-radio:checked');
        const mode = checked ? checked.value : '';

        const othersWrap = document.getElementById('modeOthersWrap');

        if (othersWrap) {
            othersWrap.hidden = mode !== 'Others';
        }

        const box = value => mode === value ? '☑' : '☐';

        setTxt('prevModeMds', box('MDS check') + ' MDS Check');
        setTxt('prevModeComm', box('Commercial check') + ' Commercial Check');
        setTxt('prevModeAda', box('ADA') + ' ADA');

        const othersPreview = document.getElementById('prevModeOthers');

        if (othersPreview) {
            othersPreview.textContent =
                box('Others') + ' Others (Please specify): ' + elVal('dv_mode_others');
        }


        // PAYEE

        setTxt('prevPayee', elVal('dv_payee'));
        setTxt('prevTin', elVal('dv_tin'));
        setTxt('prevAddress', elVal('dv_address'));
        setTxt('prevOrs', elVal('dv_ors'));


        // PARTICULARS

        prevPartBody.replaceChildren();

        partList.querySelectorAll('.dv-part-row').forEach(row => {

            const desc = q(row, '.dv-part-desc');
            const rc = q(row, '.dv-part-rc');
            const mfo = q(row, '.dv-part-mfo');
            const amt = q(row, '.dv-part-amt');

            if (desc.trim() || rc.trim() || mfo.trim() || amt !== '') {

                const tr = document.createElement('tr');

                const tdDesc = cell(desc, 'nb-b');
                tdDesc.style.whiteSpace = 'pre-line';

                tr.append(
                    tdDesc,
                    cell(rc, 'center nb-b'),
                    cell(mfo, 'center nb-b'),
                    cell(amt !== '' ? fmtNum(amt) : '', 'right nb-b')
                );

                prevPartBody.appendChild(tr);
            }
        });

        const partCount = prevPartBody.querySelectorAll('tr').length;

        blankRows(
            prevPartBody,
            Math.max(0, 5 - partCount),
            4
        );


        // PENALTY COMPUTATION
        // Gross Amount x 0.001 x late days (galing sa saved snapshot)

        const penalty = Math.round(
            grossAmount * penaltyRate * penaltyDays * 100
        ) / 100;

        const netAmount = Math.max(0, grossAmount - penalty);

        setTxt('prevGrossAmount', money(grossAmount));
        setTxt('prevPenaltyAmount', money(penalty));
        setTxt('prevAmountDue', money(netAmount));
        setTxt('barAmount', fmtNum(netAmount) || '0.00');

        // Itago ang Gross / Less Penalty / Amount Due kung walang penalty
        const showPenaltyRows = penaltyDays > 0 && penalty > 0;

        document.querySelectorAll('.dv-penalty-row').forEach(row => {
            row.hidden = !showPenaltyRows;
        });

        if (showPenaltyRows) {

            const formula =
                money(grossAmount) +
                ' × ' + penaltyRate +
                ' × ' + penaltyDays +
                ' calendar days (' +
                shortPenaltyDate(penaltyStartDate) +
                ' to ' +
                shortPenaltyDate(penaltyEndDate) +
                ')';

            setTxt('prevPenaltyFormula', formula);

        } else {

            setTxt('prevPenaltyFormula', 'No late-delivery penalty');

        }


        // BOX A

        setTxt('prevBoxAName', elVal('dv_box_a_name'));
        setTxt('prevBoxAPos', elVal('dv_box_a_pos'));
        setTxt('prevBoxADate', fmtDate(elVal('dv_box_a_date')));


        // ACCOUNTING ENTRIES - BOX B

        prevAcctBody.replaceChildren();

        let acctCount = 0;
        let debitTotal = 0;
        let creditTotal = 0;

        acctList.querySelectorAll('.dv-acct-row').forEach(row => {

            const title = q(row, '.dv-acct-title');
            const uacs = q(row, '.dv-acct-uacs');
            const debit = q(row, '.dv-acct-debit');
            const credit = q(row, '.dv-acct-credit');

            const debitValue = parseFloat(debit);
            const creditValue = parseFloat(credit);

            if (debit !== '' && Number.isFinite(debitValue)) {
                debitTotal += debitValue;
            }

            if (credit !== '' && Number.isFinite(creditValue)) {
                creditTotal += creditValue;
            }

            if (title.trim() || uacs.trim() || debit !== '' || credit !== '') {

                const tr = document.createElement('tr');

                tr.append(
                    cell(''),
                    cell(title),
                    cell(uacs, 'center'),
                    cell(debit !== '' ? fmtNum(debit) : '', 'right'),
                    cell(credit !== '' ? fmtNum(credit) : '', 'right')
                );

                prevAcctBody.appendChild(tr);

                acctCount++;
            }
        });

        blankRows(
            prevAcctBody,
            Math.max(0, 5 - acctCount),
            5
        );

        setTxt('totDebit', fmtNum(debitTotal) || '0.00');
        setTxt('totCredit', fmtNum(creditTotal) || '0.00');

        const chip = document.getElementById('balanceChip');

        const diff = Math.round((debitTotal - creditTotal) * 100) / 100;

        if (chip) {

            if (debitTotal === 0 && creditTotal === 0) {

                chip.dataset.state = 'idle';
                chip.textContent = 'No entries yet';

            } else if (diff === 0) {

                chip.dataset.state = 'ok';
                chip.textContent = 'Debit and credit match';

            } else {

                chip.dataset.state = 'warn';
                chip.textContent = 'Off by ' + fmtNum(Math.abs(diff));

            }
        }


        // BOX C / D / E / JEV

        const isOn = id => {
            const el = document.getElementById(id);
            return !!(el && el.checked);
        };

        const mark = on => on ? '☑' : '☐';

        setTxt('prevChkCash', mark(isOn('dv_box_c_cash')));
        setTxt('prevChkAda', mark(isOn('dv_box_c_ada')));

        setTxt(
            'prevChkDocs',
            mark(isOn('dv_box_c_docs') || isOn('dv_box_c_proper'))
        );

        setTxt(
            'prevBoxCName',
            elVal('dv_box_c_name') || DEFAULT_C_NAME
        );

        setTxt(
            'prevBoxCPos',
            elVal('dv_box_c_pos') || DEFAULT_C_POS
        );

        setTxt('prevBoxCDate', fmtDate(elVal('dv_box_c_date')));


        // BOX D

        const dName = elVal('dv_box_d_name');
        const dName2 = elVal('dv_box_d_second_name');

        setTxt(
            'prevBoxDName',
            dName2 ? dName + ' / ' + dName2 : dName
        );

        setTxt('prevBoxDPos', elVal('dv_box_d_pos'));
        setTxt('prevBoxDDate', fmtDate(elVal('dv_box_d_date')));


        // BOX E / JEV

        [
            ['prevBoxECheck', 'dv_box_e_check'],
            ['prevBoxEBank', 'dv_box_e_bank'],
            ['prevBoxEPayee', 'dv_box_e_payee'],
            ['prevBoxEReceipt', 'dv_box_e_receipt'],
            ['prevJevNo', 'dv_jev_no']
        ].forEach(([prev, src]) => {
            setTxt(prev, elVal(src));
        });

        setTxt('prevBoxEDate', fmtDate(elVal('dv_box_e_date')));
        setTxt('prevBoxEDateRec', fmtDate(elVal('dv_box_e_date_rec')));
        setTxt('prevJevDate', fmtDate(elVal('dv_jev_date')));

        fitPreview();
    }


    // SCALE THE PREVIEW

    const stage = document.getElementById('dvStage');
    const scaler = document.getElementById('dvScaler');
    const sheet = document.getElementById('dvPreviewSheet');

    function fitPreview() {

        if (!stage || !scaler || !sheet) {
            return;
        }

        if (sheet.offsetWidth <= 0) {
            return;
        }

        const scale = Math.min(
            1,
            stage.clientWidth / sheet.offsetWidth
        );

        scaler.style.transform = 'scale(' + scale + ')';

        stage.style.height =
            Math.ceil(sheet.offsetHeight * scale) + 'px';
    }

    if (window.ResizeObserver && stage && sheet) {

        new ResizeObserver(fitPreview).observe(stage);
        new ResizeObserver(fitPreview).observe(sheet);

    }

    window.addEventListener('resize', fitPreview);


    // ADD / REMOVE LINES

    const newIndex = () => Date.now() + Math.floor(Math.random() * 1000);

    const lineHtml = {

        particular: i => `
            <div class="line dv-part-row">

                <textarea
                    class="dv-part-desc"
                    rows="2"
                    placeholder="Description"
                    aria-label="Description"
                    name="form_data[particulars][${i}][particulars]"
                ></textarea>

                <input
                    type="text"
                    class="dv-part-rc"
                    placeholder="Resp. center"
                    aria-label="Responsibility center"
                    name="form_data[particulars][${i}][responsibility_center]"
                >

                <input
                    type="text"
                    class="dv-part-mfo"
                    placeholder="MFO/PAP"
                    aria-label="MFO/PAP"
                    name="form_data[particulars][${i}][mfo_pap]"
                >

                <input
                    type="number"
                    step="0.01"
                    min="0"
                    class="dv-part-amt num"
                    placeholder="0.00"
                    aria-label="Amount"
                    name="form_data[particulars][${i}][amount]"
                >

                <button
                    type="button"
                    class="btn-x remove-row"
                    aria-label="Remove line"
                    title="Remove line"
                >&times;</button>

            </div>
        `,

        accounting: i => `
            <div class="line dv-acct-row">

                <input
                    type="text"
                    class="dv-acct-title"
                    placeholder="Account title"
                    aria-label="Account title"
                    name="form_data[accounting_entries][${i}][account_title]"
                >

                <input
                    type="text"
                    class="dv-acct-uacs"
                    placeholder="UACS code"
                    aria-label="UACS code"
                    name="form_data[accounting_entries][${i}][uacs_code]"
                >

                <input
                    type="number"
                    step="0.01"
                    min="0"
                    class="dv-acct-debit num"
                    placeholder="0.00"
                    aria-label="Debit"
                    name="form_data[accounting_entries][${i}][debit]"
                >

                <input
                    type="number"
                    step="0.01"
                    min="0"
                    class="dv-acct-credit num"
                    placeholder="0.00"
                    aria-label="Credit"
                    name="form_data[accounting_entries][${i}][credit]"
                >

                <button
                    type="button"
                    class="btn-x remove-row"
                    aria-label="Remove line"
                    title="Remove line"
                >&times;</button>

            </div>
        `
    };


    function addLine(list, kind) {

        list.insertAdjacentHTML(
            'beforeend',
            lineHtml[kind](newIndex())
        );

        const newRow = list.lastElementChild;
        const firstInput = newRow
            ? newRow.querySelector('input, textarea')
            : null;

        if (firstInput) {
            firstInput.focus();
        }

        updateDvPreview();
    }


    // ADD PARTICULAR

    const addParticularBtn = document.getElementById('addParticular');

    if (addParticularBtn) {
        addParticularBtn.addEventListener('click', function () {
            addLine(partList, 'particular');
        });
    }


    // ADD ACCOUNTING ENTRY

    const addAccountingBtn = document.getElementById('addAccounting');

    if (addAccountingBtn) {
        addAccountingBtn.addEventListener('click', function () {
            addLine(acctList, 'accounting');
        });
    }


    // REMOVE ROW

    document.addEventListener('click', function (event) {

        const btn = event.target.closest('.remove-row');

        if (!btn) {
            return;
        }

        const row = btn.closest('.line');

        if (!row) {
            return;
        }

        const list = row.parentElement;

        if (list.querySelectorAll('.line').length > 1) {

            row.remove();

        } else {

            row.querySelectorAll('input, textarea').forEach(el => {
                el.value = '';
            });

        }

        updateDvPreview();
    });

    // LIVE UPDATE
    form.addEventListener('input', updateDvPreview);
    form.addEventListener('change', updateDvPreview);

    updateDvPreview();
});
</script>

@endsection