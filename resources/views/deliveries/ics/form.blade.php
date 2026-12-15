
@extends('layouts.app')
@section('title', isset($ics) ? 'Edit Inventory Custodian Slip' : 'Create Inventory Custodian Slip')
@section('content')

@php
    $data = old('form_data', $formData ?? []);
    $items = $data['items'] ?? [];

    if (!is_array($items) || count($items) === 0) {
        $items = [[
            'quantity' => '', 'unit' => '', 'unit_cost' => '', 'total_cost' => '',
            'description' => '', 'inventory_item_no' => '', 'estimated_useful_life' => '',
        ]];
    }

    $pagasaLogo = asset('images/' . rawurlencode('(PAGASA)_logo.png'));
    $field = fn($key, $default = '') => $data[$key] ?? $default;

    $fld = function (string $label, string $id, string $key, string $type = 'text', array $o = []) use ($field) {
        $cls = 'fg' . (!empty($o['full']) ? ' full' : '');
        $val = e($field($key, $o['default'] ?? ''));
        $ph  = isset($o['ph']) ? ' placeholder="' . e($o['ph']) . '"' : '';
        $control = '<input type="' . $type . '" id="' . $id . '" name="form_data[' . $key . ']" value="' . $val . '"' . $ph . '>';

        return new \Illuminate\Support\HtmlString(
            '<div class="' . $cls . '"><label for="' . $id . '">' . e($label) . '</label>' . $control . '</div>'
        );
    };
@endphp

<div class="ics-page">

    <div class="ics-head">
        <div>
            <h1>{{ isset($ics) ? 'Edit inventory custodian slip' : 'New inventory custodian slip' }}</h1>
            <p>Appendix 59. Fill in the form on the left. The slip on the right updates as you type.</p>
        </div>
        <a href="{{ route('deliveries.show', $delivery->id) }}" class="btn btn-ghost">Back to delivery</a>
    </div>

    @if($errors->any())
        <div class="ics-alert" role="alert">
            <strong>Please fix the following:</strong>
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ isset($ics)
            ? route('deliveries.ics.update', [$delivery->id, $ics->id])
            : route('deliveries.ics.store', $delivery->id) }}"
          method="POST" id="icsForm">
        @csrf
        @if(isset($ics))
            @method('PUT')
        @endif

        <div class="ics-layout">

            <div class="ics-panel ics-main">

                <section class="ics-sec">
                    <div class="ics-sec-head">
                        <div><h2>Slip details</h2></div>
                    </div>
                    <div class="g2">
                        {{ $fld('Entity name', 'ics_entity_name', 'entity_name', 'text', ['default' => 'PAGASA']) }}
                        {{ $fld('ICS no.', 'ics_no', 'ics_no') }}
                        {{ $fld('Fund cluster', 'ics_fund_cluster', 'fund_cluster', 'text', ['full' => true]) }}
                    </div>
                </section>

                <section class="ics-sec">
                    <div class="ics-sec-head">
                        <div>
                            <h2>Items</h2>
                            <p>Total cost is quantity times unit cost, computed for you.</p>
                        </div>
                        <button type="button" class="btn btn-soft" id="addItem">Add item</button>
                    </div>

                    <div class="items" id="icsItems"></div>
                </section>

                <section class="ics-sec">
                    <div class="ics-sec-head">
                        <div>
                            <h2>Signatories</h2>
                            <p>Signature over printed name and date.</p>
                        </div>
                    </div>

                    <div class="sign">
                        <h3>Received by</h3>
                        <div class="g3">
                            {{ $fld('Printed name', 'received_by_name', 'received_by_name') }}
                            {{ $fld('Position / office (optional)', 'received_by_position', 'received_by_position') }}
                            {{ $fld('Date', 'received_by_date', 'received_by_date', 'date') }}
                        </div>
                    </div>

                    <div class="sign">
                        <h3>Attested by</h3>
                        <div class="g3">
                            {{ $fld('Printed name', 'attested_by_name', 'attested_by_name') }}
                            {{ $fld('Position / office (optional)', 'attested_by_position', 'attested_by_position') }}
                            {{ $fld('Date', 'attested_by_date', 'attested_by_date', 'date') }}
                        </div>
                    </div>
                </section>
            </div>

            <aside class="ics-aside" aria-label="Live preview">
                <div class="ics-panel ics-preview-panel">
                    <div class="ics-preview-bar">
                        <span class="ics-preview-title">Live preview</span>
                        <label class="ics-paper">
                            <span>Paper</span>
                            <select id="previewPaperMode">
                                <option value="a4">A4 (210 x 297 mm)</option>
                                <option value="long">Long (8.5 x 13 in)</option>
                            </select>
                        </label>
                    </div>

                    <div class="ics-stage" id="icsStage">
                        <div class="ics-scaler" id="icsScaler">
                            <div class="ics-sheet mode-a4" id="icsPreview">

                                <div class="preview-header-bar">
                                    <div class="preview-left-group">
                                        <img src="{{ $pagasaLogo }}" alt="DOST-PAGASA Logo" class="preview-logo-img">
                                        <div class="preview-letterhead">
                                            <div class="republic">Republic of the Philippines</div>
                                            <div class="department">DEPARTMENT OF SCIENCE AND TECHNOLOGY</div>
                                            <div class="agency">Philippine Atmospheric, Geophysical and Astronomical Services Administration (PAGASA)</div>
                                        </div>
                                    </div>
                                    <div class="preview-appendix">Appendix 59</div>
                                </div>

                                <div class="preview-doc-title">INVENTORY CUSTODIAN SLIP</div>

                                <table class="preview-info-table">
                                    <tr>
                                        <td style="width:16%;" class="field-label">Entity Name:</td>
                                        <td style="width:49%;" id="previewEntityName"></td>
                                        <td style="width:35%;" class="field-label right">ICS No.: <span class="ics-no-line" id="previewIcsNo"></span></td>
                                    </tr>
                                    <tr>
                                        <td class="field-label">Fund Cluster:</td>
                                        <td colspan="2" id="previewFundCluster"></td>
                                    </tr>
                                </table>

                                <table class="preview-items-table">
                                    <thead>
                                        <tr>
                                            <th rowspan="2" style="width:9%;">Quantity</th>
                                            <th rowspan="2" style="width:7%;">Unit</th>
                                            <th colspan="2" style="width:22%;">Amount</th>
                                            <th rowspan="2" style="width:28%;">Description</th>
                                            <th rowspan="2" style="width:17%;">Inventory<br>Item No.</th>
                                            <th rowspan="2" style="width:17%;">Estimated<br>Useful Life</th>
                                        </tr>
                                        <tr>
                                            <th style="width:11%;">Unit Cost</th>
                                            <th style="width:11%;">Total Cost</th>
                                        </tr>
                                    </thead>
                                    <tbody id="previewIcsItems"></tbody>
                                    <tbody>
                                        <tr class="preview-total-row">
                                            <td colspan="3" class="right">TOTAL</td>
                                            <td class="right" id="previewGrandTotal">0.00</td>
                                            <td colspan="3"></td>
                                        </tr>
                                    </tbody>
                                </table>

                                <table class="preview-sign-table">
                                    <tbody>
                                        <tr>
                                            <td>
                                                <div class="sign-heading">Received by:</div>
                                                <div class="signature-block">
                                                    <div class="signature-name" id="previewRecName"></div>
                                                    <div class="signature-position" id="previewRecPos"></div>
                                                    <div class="signature-over-label">Signature Over Printed Name</div>
                                                </div>
                                                <div class="date-row">
                                                    <div class="date-display" id="previewRecDate"></div>
                                                    <div class="date-label">Date</div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="sign-heading">Attested by:</div>
                                                <div class="signature-block">
                                                    <div class="signature-name" id="previewAttName"></div>
                                                    <div class="signature-position" id="previewAttPos"></div>
                                                    <div class="signature-over-label">Signature Over Printed Name</div>
                                                </div>
                                                <div class="date-row">
                                                    <div class="date-display" id="previewAttDate"></div>
                                                    <div class="date-label">Date</div>
                                                </div>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>

                            </div>
                        </div>
                    </div>
                </div>
            </aside>
        </div>

        <div class="ics-actions">
            <div class="sum">Grand total <b>₱ <span id="barTotal">0.00</span></b></div>
            <a href="{{ route('deliveries.show', $delivery->id) }}" class="btn btn-ghost">Cancel</a>
            <button type="submit" name="action" value="save_and_print" class="btn btn-outline">Save and print</button>
            <button type="submit" name="action" value="save" class="btn btn-primary">Save ICS</button>
        </div>
    </form>
</div>

<template id="itemTpl">
    <div class="item ics-item-row">
        <div class="item-head">
            <span class="item-no"></span>
            <div class="item-actions">
                <button type="button" class="btn-copy copy-item">Add Copy</button>
                <button type="button" class="btn-x remove-item" aria-label="Remove item" title="Remove item">&times;</button>
            </div>
        </div>

        <div class="item-grid">
            <label class="fg s3"><span class="l">Quantity</span>
                <input type="number" min="0" step="any" class="quantity num" name="form_data[items][__I__][quantity]" placeholder="0"></label>
            <label class="fg s3"><span class="l">Unit</span>
                <input type="text" class="unit-input" name="form_data[items][__I__][unit]" placeholder="pc/s"></label>
            <label class="fg s3"><span class="l">Unit cost</span>
                <input type="number" min="0" step="0.01" class="unit-cost num" name="form_data[items][__I__][unit_cost]" placeholder="0.00"></label>
            <label class="fg s3"><span class="l">Total cost</span>
                <input type="number" min="0" step="0.01" class="total-cost num" name="form_data[items][__I__][total_cost]" placeholder="0.00" readonly></label>
            <label class="fg s12"><span class="l">Description</span>
                <textarea class="desc-input" rows="2" name="form_data[items][__I__][description]" placeholder="Item description, location, remarks"></textarea></label>
            <label class="fg s6"><span class="l">Inventory item no.</span>
                <input type="text" class="inv-no-input" name="form_data[items][__I__][inventory_item_no]"></label>
            <label class="fg s6"><span class="l">Estimated useful life</span>
                <input type="text" class="useful-life-input" name="form_data[items][__I__][estimated_useful_life]" placeholder="e.g. 5 years"></label>
        </div>
    </div>
</template>

<style>
.ics-page {
    --ink: #16233a; --muted: #5f6f86; --rule: #d9e0ea; --soft: #f1f4f8;
    --brand: #0a2540; --accent: #1f6fb5; --danger: #b42318;
    --sticky-top: 12px;
    max-width: 1480px; margin: 0 auto; padding: 20px 16px 0; color: var(--ink);
}
.ics-page *, .ics-page *::before, .ics-page *::after { box-sizing: border-box; }
.ics-page [hidden] { display: none !important; }

.ics-head { display: flex; justify-content: space-between; align-items: flex-end; gap: 16px; margin-bottom: 16px; }
.ics-head h1 { margin: 0; font-size: 22px; font-weight: 700; color: var(--brand); }
.ics-head p { margin: 4px 0 0; font-size: 13px; color: var(--muted); }
.ics-alert { padding: 12px 16px; margin-bottom: 16px; border: 1px solid #fecaca; background: #fff1f2; color: #991b1b; border-radius: 8px; font-size: 13px; }
.ics-alert ul { margin: 6px 0 0; padding-left: 20px; }

.ics-layout { display: grid; grid-template-columns: minmax(0, 1.05fr) minmax(0, 1fr); gap: 20px; align-items: start; }
.ics-panel { background: #fff; border: 1px solid var(--rule); border-radius: 8px; }
.ics-aside { position: sticky; top: var(--sticky-top); }

.ics-sec { padding: 22px 24px; border-bottom: 1px solid var(--rule); }
.ics-sec:last-child { border-bottom: 0; }
.ics-sec-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; margin-bottom: 14px; }
.ics-sec h2 { margin: 0; font-size: 16px; font-weight: 700; color: var(--brand); }
.ics-sec-head p { margin: 3px 0 0; font-size: 12.5px; color: var(--muted); }

.g2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
.g3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }
.fg { display: flex; flex-direction: column; gap: 5px; min-width: 0; }
.fg.full { grid-column: 1 / -1; }
.fg label, .fg .l { font-size: 12.5px; font-weight: 600; color: #3b4a60; }

.ics-page input:not([type=radio]):not([type=checkbox]),
.ics-page textarea,
.ics-page select {
    width: 100%; min-height: 38px; padding: 8px 10px; font: inherit; font-size: 13.5px; color: var(--ink);
    background: #fff; border: 1px solid #cbd5e1; border-radius: 6px; outline: none;
}
.ics-page textarea { resize: vertical; }
.ics-page input:focus, .ics-page textarea:focus, .ics-page select:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(31, 111, 181, .16); }
.ics-page input[readonly] { background: var(--soft); color: #475569; }
.num { text-align: right; font-variant-numeric: tabular-nums; }

.items { display: grid; gap: 12px; counter-reset: item; }
.item { counter-increment: item; padding: 12px 14px 14px; background: var(--soft); border-radius: 8px; }
.item-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; }
.item-no { font-size: 13px; font-weight: 700; color: var(--brand); }
.item-no::before { content: "Item " counter(item); }
.item-actions { display: flex; align-items: center; gap: 6px; }
.item-grid { display: grid; grid-template-columns: repeat(12, minmax(0, 1fr)); gap: 10px; }
.s3 { grid-column: span 3; } .s6 { grid-column: span 6; } .s12 { grid-column: span 12; }

.btn-copy {
    padding: 6px 10px; border: 1px solid #cbd5e1; border-radius: 6px;
    background: #fff; color: var(--brand); font-size: 11px; font-weight: 600; cursor: pointer;
}
.btn-copy:hover { background: #e6eef8; border-color: var(--accent); }
.btn-copy:focus-visible { outline: 2px solid var(--accent); }

.btn-x { width: 32px; height: 32px; border: 0; border-radius: 6px; background: transparent; color: var(--muted); font-size: 20px; line-height: 1; cursor: pointer; }
.btn-x:hover { background: #fee2e2; color: var(--danger); }
.btn-x:focus-visible { outline: 2px solid var(--accent); }

.sign { margin-top: 16px; padding-top: 16px; border-top: 1px dashed var(--rule); }
.sign:first-of-type { margin-top: 0; padding-top: 0; border-top: 0; }
.sign h3 { margin: 0 0 12px; font-size: 13.5px; font-weight: 700; }

.btn { display: inline-flex; align-items: center; justify-content: center; padding: 9px 16px; font-size: 13px; font-weight: 600; border: 0; border-radius: 6px; cursor: pointer; text-decoration: none; }
.btn:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }
.btn-primary { background: var(--brand); color: #fff; min-width: 120px; }
.btn-primary:hover { background: #0d3157; }
.btn-outline { background: #fff; color: var(--brand); box-shadow: inset 0 0 0 1.5px var(--brand); }
.btn-outline:hover { background: #eef3f9; }
.btn-soft { background: #e6eef8; color: var(--brand); }
.btn-soft:hover { background: #d5e3f4; }
.btn-ghost { background: #e8edf3; color: #334155; }
.btn-ghost:hover { background: #dce3ec; }

.ics-actions {
    position: sticky; bottom: 0; z-index: 10; display: flex; align-items: center; flex-wrap: wrap; gap: 10px;
    margin: 20px -16px 0; padding: 12px 16px; background: rgba(255, 255, 255, .97); border-top: 1px solid var(--rule);
}
.ics-actions .sum { margin-right: auto; font-size: 13px; color: var(--muted); }
.ics-actions .sum b { margin-left: 6px; font-size: 15px; color: var(--brand); font-variant-numeric: tabular-nums; }

.ics-preview-panel { padding: 12px; background: #dfe5ee; border-color: #cfd8e4; }
.ics-preview-bar { display: flex; justify-content: space-between; align-items: center; gap: 10px; margin: 0 2px 10px; }
.ics-preview-title { font-size: 13px; font-weight: 700; color: #3b4a60; }
.ics-paper { display: flex; align-items: center; gap: 8px; font-size: 12.5px; font-weight: 600; color: #3b4a60; }
.ics-paper select { width: auto; min-height: 32px; padding: 4px 8px; font-size: 12.5px; }
.ics-stage { width: 100%; position: relative; overflow: hidden; }
.ics-scaler { width: max-content; transform-origin: top left; }

.ics-sheet { width: 210mm; min-height: 297mm; padding: 10mm; background: #fff; color: #111; font-family: Arial, Helvetica, sans-serif; box-shadow: 0 3px 12px rgba(0, 0, 0, .15); }
.ics-sheet.mode-long { width: 215.9mm; min-height: 330.2mm; }
.ics-sheet * { font-family: Arial, Helvetica, sans-serif; letter-spacing: normal; text-transform: none; }
.ics-sheet table { width: 100%; max-width: 100%; border-collapse: collapse; table-layout: fixed; margin: 0; background: #fff; }
.ics-sheet td, .ics-sheet th { font-size: 10px; font-weight: 400; color: #111; background: none; text-align: left; border: 0; padding: 0; vertical-align: top; }

.ics-sheet .preview-header-bar { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 12px; width: 100%; }
.ics-sheet .preview-left-group { display: flex; align-items: center; gap: 12px; min-width: 0; }
.ics-sheet .preview-logo-img { width: 70px; height: 70px; object-fit: contain; flex-shrink: 0; }
.ics-sheet .preview-letterhead { line-height: 1.3; }
.ics-sheet .republic { font-size: 11px; }
.ics-sheet .department { font-size: 13px; font-weight: 700; }
.ics-sheet .agency { font-size: 11px; font-weight: 700; }
.ics-sheet .preview-appendix { font-style: italic; font-size: 12px; font-weight: 600; white-space: nowrap; }
.ics-sheet .preview-doc-title { text-align: center; font-size: 16px; font-weight: 700; margin: 15px 0 16px; }

.ics-sheet .preview-info-table { margin-bottom: 10px; }
.ics-sheet .preview-info-table td { padding: 5px 4px; font-size: 11px; vertical-align: bottom; }
.ics-sheet .field-label { font-weight: 700; white-space: nowrap; }
.ics-sheet .ics-no-line { display: inline-block; min-width: 115px; border-bottom: 1px solid #111; padding: 0 6px 2px; text-align: center; }

.ics-sheet .preview-items-table th, .ics-sheet .preview-items-table td { border: 1px solid #111; padding: 5px 4px; font-size: 10px; vertical-align: top; overflow-wrap: anywhere; }
.ics-sheet .preview-items-table th { text-align: center; font-weight: 700; vertical-align: middle; line-height: 1.2; }
.ics-sheet .preview-items-table tbody td { height: 28px; vertical-align: middle; }
.ics-sheet .preview-items-table td.desc-cell { white-space: pre-line; line-height: 1.35; vertical-align: top; }
.ics-sheet .center { text-align: center; }
.ics-sheet .right { text-align: right; }
.ics-sheet .preview-total-row td { font-weight: 700; height: 30px; vertical-align: middle; }

.ics-sheet .preview-sign-table td { width: 50%; border: 1px solid #111; padding: 10px 14px; vertical-align: top; height: 165px; }
.ics-sheet .sign-heading { font-size: 11px; margin-bottom: 38px; }
.ics-sheet .signature-block { text-align: center; margin-top: 10px; }
.ics-sheet .signature-name { font-weight: 700; font-size: 11px; min-height: 16px; }
.ics-sheet .signature-position { font-size: 10px; min-height: 14px; margin-top: 2px; }
.ics-sheet .signature-over-label { border-top: 1px solid #111; display: inline-block; min-width: 78%; padding-top: 4px; margin-top: 8px; font-size: 10px; }
.ics-sheet .date-row { margin-top: 14px; text-align: center; font-size: 10px; }
.ics-sheet .date-display { display: block; min-height: 16px; font-weight: 600; margin-bottom: 2px; }
.ics-sheet .date-label { display: inline-block; min-width: 110px; border-top: 1px solid #111; padding-top: 3px; font-size: 10px; }

@media (max-width: 1100px) {
    .ics-layout { grid-template-columns: 1fr; }
    .ics-aside { position: static; }
}
@media (max-width: 720px) {
    .ics-head { flex-direction: column; align-items: flex-start; }
    .ics-sec { padding: 18px 16px; }
    .g2, .g3 { grid-template-columns: 1fr; }
    .fg.full { grid-column: auto; }
    .s3 { grid-column: span 6; }
    .s6 { grid-column: span 12; }
    .ics-actions .sum { flex-basis: 100%; }
}
@media (prefers-reduced-motion: no-preference) {
    .ics-page input, .ics-page textarea, .ics-page select, .btn {
        transition: border-color .12s, box-shadow .12s, background-color .12s;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('icsForm');
    const list = document.getElementById('icsItems');
    const tpl = document.getElementById('itemTpl');
    const paperSelect = document.getElementById('previewPaperMode');
    const sheet = document.getElementById('icsPreview');
    const stage = document.getElementById('icsStage');
    const scaler = document.getElementById('icsScaler');

    const initialItems = @json($items);

    if (!form || !list || !tpl || !paperSelect || !sheet || !stage || !scaler) {
        return;
    }

    const num = v => {
        const n = parseFloat(v);
        return Number.isFinite(n) ? n : 0;
    };

    const money = v => new Intl.NumberFormat('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    }).format(v);

    const getVal = id => (document.getElementById(id) || {}).value || '';

    const setText = (id, v) => {
        const el = document.getElementById(id);
        if (el) el.textContent = v || '';
    };

    const rows = () => list.querySelectorAll('.ics-item-row');
    const field = (row, sel) => row.querySelector(sel);

    function formatQuantity(value) {
        const raw = String(value ?? '').trim();
        if (!raw) return '';

        const cleaned = raw.replace(/,/g, '');
        if (!/^-?\d+(?:\.\d+)?$/.test(cleaned)) return raw;

        const parts = cleaned.split('.');
        const whole = parts[0].replace(/^(-?)0+(?=\d)/, '$1');
        const fraction = (parts[1] || '').replace(/0+$/, '');

        return fraction ? whole + '.' + fraction : whole;
    }

    function shortDate(value) {
        if (!value) return '';
        const p = value.split('-');
        return p.length === 3 ? p[1] + '/' + p[2] + '/' + p[0].slice(-2) : value;
    }

    function cell(text, cls) {
        const td = document.createElement('td');
        td.textContent = text || '';
        if (cls) td.className = cls;
        return td;
    }

    function addItem(values = {}) {
        const fragment = tpl.content.cloneNode(true);
        const row = fragment.querySelector('.ics-item-row');
        const index = rows().length;

        row.querySelectorAll('[name]').forEach(el => {
            el.name = el.name.replace('__I__', index);
        });

        Object.keys(values).forEach(key => {
            const el = row.querySelector('[name$="[' + key + ']"]');
            if (el && values[key] !== null && values[key] !== undefined) {
                el.value = values[key];
            }
        });

        list.appendChild(row);
        computeRow(row);

        return row;
    }

    function computeRow(row) {
        const quantity = num(field(row, '.quantity').value);
        const unitCost = num(field(row, '.unit-cost').value);
        field(row, '.total-cost').value = (quantity * unitCost).toFixed(2);
    }

    function reindex() {
        rows().forEach((row, i) => {
            row.querySelectorAll('[name]').forEach(el => {
                el.name = el.name.replace(
                    /form_data\[items\]\[\d+\]/,
                    'form_data[items][' + i + ']'
                );
            });
        });
    }

    function fitPreview() {
        if (!stage.clientWidth || !sheet.offsetWidth || !sheet.offsetHeight) return;

        const scale = Math.min(1, stage.clientWidth / sheet.offsetWidth);
        scaler.style.transform = 'scale(' + scale + ')';
        stage.style.height = Math.ceil(sheet.offsetHeight * scale) + 'px';
    }

    function updatePreview() {
        setText('previewEntityName', getVal('ics_entity_name'));
        setText('previewIcsNo', getVal('ics_no'));
        setText('previewFundCluster', getVal('ics_fund_cluster'));
        setText('previewRecName', getVal('received_by_name'));
        setText('previewRecPos', getVal('received_by_position'));
        setText('previewRecDate', shortDate(getVal('received_by_date')));
        setText('previewAttName', getVal('attested_by_name'));
        setText('previewAttPos', getVal('attested_by_position'));
        setText('previewAttDate', shortDate(getVal('attested_by_date')));

        const body = document.getElementById('previewIcsItems');
        body.replaceChildren();

        let recorded = 0;
        let grand = 0;

        rows().forEach(row => {
            const qty = field(row, '.quantity').value.trim();
            const unit = field(row, '.unit-input').value.trim();
            const cost = field(row, '.unit-cost').value.trim();
            const desc = field(row, '.desc-input').value.trim();
            const invNo = field(row, '.inv-no-input').value.trim();
            const life = field(row, '.useful-life-input').value.trim();
            const total = num(qty) * num(cost);

            if (qty || unit || cost || desc || invNo || life) {
                recorded++;
                grand += total;

                const tr = document.createElement('tr');
                tr.append(
                    cell(formatQuantity(qty), 'center'),
                    cell(unit, 'center'),
                    cell(cost !== '' ? money(num(cost)) : '', 'right'),
                    cell(qty !== '' || cost !== '' ? money(total) : '', 'right'),
                    cell(desc, 'desc-cell'),
                    cell(invNo, 'center'),
                    cell(life, 'center')
                );

                body.appendChild(tr);
            }
        });

        const minRows = paperSelect.value === 'long' ? 18 : 13;

        for (let i = recorded; i < minRows; i++) {
            const tr = document.createElement('tr');
            for (let c = 0; c < 7; c++) {
                tr.appendChild(cell('\u00a0'));
            }
            body.appendChild(tr);
        }

        setText('previewGrandTotal', money(grand));
        setText('barTotal', money(grand));

        fitPreview();
    }

    function updatePaperMode() {
        const isLong = paperSelect.value === 'long';
        sheet.classList.toggle('mode-long', isLong);
        sheet.classList.toggle('mode-a4', !isLong);
        updatePreview();
    }

    if (window.ResizeObserver) {
        new ResizeObserver(fitPreview).observe(stage);
        new ResizeObserver(fitPreview).observe(sheet);
    }

    window.addEventListener('resize', fitPreview);

    document.getElementById('addItem').addEventListener('click', function () {
        const row = addItem();
        field(row, '.quantity').focus();
        updatePreview();
    });

    list.addEventListener('click', function (event) {
        const copyBtn = event.target.closest('.copy-item');

        if (copyBtn) {
            const originalRow = copyBtn.closest('.ics-item-row');
            if (!originalRow) return;

            const copiedValues = {
                quantity: '1',
                unit: field(originalRow, '.unit-input').value,
                unit_cost: field(originalRow, '.unit-cost').value,
                description: field(originalRow, '.desc-input').value,
                inventory_item_no: '',
                estimated_useful_life: field(originalRow, '.useful-life-input').value
            };

            const newRow = addItem(copiedValues);
            reindex();
            updatePreview();
            field(newRow, '.inv-no-input').focus();

            return;
        }

        const btn = event.target.closest('.remove-item');
        if (!btn) return;

        const row = btn.closest('.ics-item-row');
        if (!row) return;

        if (rows().length > 1) {
            row.remove();
            reindex();
        } else {
            row.querySelectorAll('input, textarea').forEach(el => {
                el.value = '';
            });
            computeRow(row);
        }

        updatePreview();
    });

    form.addEventListener('input', function (event) {
        const row = event.target.closest('.ics-item-row');

        if (row && (
            event.target.classList.contains('quantity') ||
            event.target.classList.contains('unit-cost')
        )) {
            computeRow(row);
        }

        updatePreview();
    });

    form.addEventListener('change', updatePreview);
    paperSelect.addEventListener('change', updatePaperMode);

    initialItems.forEach(item => addItem(item));
    updatePaperMode();
});
</script>

@endsection
