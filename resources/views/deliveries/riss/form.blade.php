@extends('layouts.app')
@section('title', isset($ris) ? 'Edit Requisition and Issue Slip' : 'Create Requisition and Issue Slip')
@section('content')

@php
    $isUpdate = isset($ris);

    $data = array_merge([
        'entity_name' => 'PAGASA',
        'letterhead' => "Republic of the Philippines\nDEPARTMENT OF SCIENCE AND TECHNOLOGY\nPhilippine Atmospheric, Geophysical and Astronomical Services Administration (PAGASA)",
        'appendix_label' => 'Appendix 63',
        'fund_cluster' => '',
        'form_reference' => '',
        'ris_no' => '',
        'division' => $delivery->office_division ?? '',
        'office' => '',
        'responsibility_center_code' => '',
        'purpose' => '',
        'requested_by_name' => '',
        'requested_by_designation' => '',
        'requested_by_date' => '',
        'approved_by_name' => '',
        'approved_by_designation' => '',
        'approved_by_date' => '',
        'issued_by_name' => '',
        'issued_by_designation' => '',
        'issued_by_date' => '',
        'received_by_name' => '',
        'received_by_designation' => '',
        'received_by_date' => '',
        'items' => [],
    ], old('form_data', $formData ?? []));

    if (!is_array($data['items'])) {
        $data['items'] = [];
    }

    if (count($data['items']) === 0) {
        $data['items'] = [[
            'stock_no' => '',
            'unit' => $delivery->unit ?? '',
            'description' => $delivery->item_description ?? '',
            'quantity_stock' => $delivery->quantity ?? '',
            'stock_available' => 'yes',
            'issued_quantity' => $delivery->quantity ?? '',
            'remarks' => '',
        ]];
    }

    $formAction = $isUpdate
        ? route('deliveries.riss.update', [$delivery->id, $ris->id])
        : route('deliveries.riss.store', $delivery->id);

    $backUrl = $isUpdate
        ? route('deliveries.show', $ris->delivery_id ?? $delivery->id)
        : route('deliveries.show', $delivery->id);

    $pagasaLogo = asset('images/' . rawurlencode('(PAGASA)_logo.png'));
    $bagongPilipinasLogo = asset('images/' . rawurlencode('Bagong Pilipinas (LOGO).png'));
@endphp

<div class="ris-page">

    <div class="ris-head">
        <div>
            <h1>{{ $isUpdate ? 'Edit requisition and issue slip' : 'New requisition and issue slip' }}</h1>
            <p>Fill in the form on the left. The RIS preview on the right updates as you type.</p>
        </div>
        <a href="{{ $backUrl }}" class="btn btn-ghost">Back to delivery</a>
    </div>

    @if($errors->any())
        <div class="ris-alert" role="alert">
            <strong>Please fix the following:</strong>
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ $formAction }}" method="POST" id="risForm">
        @csrf
        @if($isUpdate)
            @method('PUT')
        @endif

        <div class="ris-layout">

            {{-- ============ FORM ============ --}}
            <div class="ris-panel ris-main">

                <section class="ris-sec">
                    <div class="ris-sec-head">
                        <div>
                            <h2>General information</h2>
                            <p>Header details, office/division, and purpose of requisition.</p>
                        </div>
                    </div>

                    <div class="g2">
                        <div class="fg">
                            <label for="ris_entity_name">Entity name</label>
                            <input type="text" id="ris_entity_name" name="form_data[entity_name]" value="{{ $data['entity_name'] }}">
                        </div>

                        <div class="fg">
                            <label for="ris_fund_cluster">Fund cluster</label>
                            <input type="text" id="ris_fund_cluster" name="form_data[fund_cluster]" value="{{ $data['fund_cluster'] }}">
                        </div>

                        <div class="fg">
                            <label for="ris_appendix_label">Appendix label</label>
                            <input type="text" id="ris_appendix_label" name="form_data[appendix_label]" value="{{ $data['appendix_label'] }}">
                        </div>

                        <div class="fg">
                            <label for="ris_form_reference">Form reference / bottom note</label>
                            <input type="text" id="ris_form_reference" name="form_data[form_reference]" value="{{ $data['form_reference'] }}">
                        </div>

                        <div class="fg full">
                            <label for="ris_letterhead">Letterhead</label>
                            <textarea id="ris_letterhead" name="form_data[letterhead]" rows="3">{{ $data['letterhead'] }}</textarea>
                            <small>One line per row.</small>
                        </div>

                        <div class="fg">
                            <label for="ris_division">Division</label>
                            <input type="text" id="ris_division" name="form_data[division]" value="{{ $data['division'] }}">
                        </div>

                        <div class="fg">
                            <label for="ris_responsibility_center_code">Responsibility center code</label>
                            <input type="text" id="ris_responsibility_center_code" name="form_data[responsibility_center_code]" value="{{ $data['responsibility_center_code'] }}">
                        </div>

                        <div class="fg">
                            <label for="ris_office">Office</label>
                            <input type="text" id="ris_office" name="form_data[office]" value="{{ $data['office'] }}">
                        </div>

                        <div class="fg">
                            <label for="ris_no">RIS no.</label>
                            <input type="text" id="ris_no" name="form_data[ris_no]" value="{{ $data['ris_no'] }}">
                        </div>

                        <div class="fg full">
                            <label for="ris_purpose">Purpose</label>
                            <textarea id="ris_purpose" name="form_data[purpose]" rows="2">{{ $data['purpose'] }}</textarea>
                        </div>
                    </div>
                </section>

                <section class="ris-sec">
                    <div class="ris-sec-head">
                        <div>
                            <h2>Items</h2>
                            <p>Add the requested and issued items.</p>
                        </div>
                        <button type="button" id="addItemBtn" class="btn btn-soft">Add line</button>
                    </div>

                    <div class="items-wrap">
                        <div class="item-head" aria-hidden="true">
                            <span>Stock no.</span>
                            <span>Unit</span>
                            <span>Description</span>
                            <span class="r">Req. qty</span>
                            <span>Avail.</span>
                            <span class="r">Issued qty</span>
                            <span>Remarks</span>
                            <span></span>
                        </div>

                        <div class="items-list" id="itemsBody">
                            @foreach($data['items'] as $index => $item)
                                @php
                                    $avail = strtolower((string) ($item['stock_available'] ?? 'yes'));
                                @endphp
                                <div class="item-row">
                                    <input type="text" class="item-stock" placeholder="Stock no." aria-label="Stock no."
                                        name="form_data[items][{{ $index }}][stock_no]" value="{{ $item['stock_no'] ?? '' }}">

                                    <input type="text" class="item-unit" placeholder="Unit" aria-label="Unit"
                                        name="form_data[items][{{ $index }}][unit]" value="{{ $item['unit'] ?? '' }}">

                                    <textarea class="item-desc" rows="2" placeholder="Description (first line bolded)" aria-label="Description"
                                        name="form_data[items][{{ $index }}][description]">{{ $item['description'] ?? '' }}</textarea>

                                    <input type="text" class="item-qty-stock num" placeholder="0" aria-label="Requested quantity"
                                        name="form_data[items][{{ $index }}][quantity_stock]" value="{{ $item['quantity_stock'] ?? '' }}">

                                    <select class="item-avail" aria-label="Stock available"
                                        name="form_data[items][{{ $index }}][stock_available]">
                                        <option value="yes" {{ $avail === 'yes' ? 'selected' : '' }}>Yes</option>
                                        <option value="no" {{ $avail === 'no' ? 'selected' : '' }}>No</option>
                                    </select>

                                    <input type="text" class="item-qty-issued num" placeholder="0" aria-label="Issued quantity"
                                        name="form_data[items][{{ $index }}][issued_quantity]" value="{{ $item['issued_quantity'] ?? '' }}">

                                    <textarea class="item-remarks" rows="2" placeholder="Remarks" aria-label="Remarks"
                                        name="form_data[items][{{ $index }}][remarks]">{{ $item['remarks'] ?? '' }}</textarea>

                                    <button type="button" class="btn-x remove-item" aria-label="Remove line" title="Remove line">&times;</button>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="totals">
                        <span>Line items <b id="itemCountBadge">1</b></span>
                        <span>Req. qty total <b id="totReqQty">0</b></span>
                        <span>Issued qty total <b id="totIssQty">0</b></span>
                    </div>
                </section>

                <section class="ris-sec">
                    <div class="ris-sec-head">
                        <div>
                            <h2>Signatories</h2>
                            <p>Requested by, Approved by, Issued by, and Received by.</p>
                        </div>
                    </div>

                    <div class="sign">
                        <h3>Requested by</h3>
                        <div class="g3">
                            <div class="fg">
                                <label for="requested_by_name">Printed name</label>
                                <input type="text" id="requested_by_name" name="form_data[requested_by_name]" value="{{ $data['requested_by_name'] }}">
                            </div>
                            <div class="fg">
                                <label for="requested_by_designation">Designation</label>
                                <input type="text" id="requested_by_designation" name="form_data[requested_by_designation]" value="{{ $data['requested_by_designation'] }}">
                            </div>
                            <div class="fg">
                                <label for="requested_by_date">Date</label>
                                <input type="date" id="requested_by_date" name="form_data[requested_by_date]" value="{{ $data['requested_by_date'] }}">
                            </div>
                        </div>
                    </div>

                    <div class="sign">
                        <h3>Approved by</h3>
                        <div class="g3">
                            <div class="fg">
                                <label for="approved_by_name">Printed name</label>
                                <input type="text" id="approved_by_name" name="form_data[approved_by_name]" value="{{ $data['approved_by_name'] }}">
                            </div>
                            <div class="fg">
                                <label for="approved_by_designation">Designation</label>
                                <input type="text" id="approved_by_designation" name="form_data[approved_by_designation]" value="{{ $data['approved_by_designation'] }}">
                            </div>
                            <div class="fg">
                                <label for="approved_by_date">Date</label>
                                <input type="date" id="approved_by_date" name="form_data[approved_by_date]" value="{{ $data['approved_by_date'] }}">
                            </div>
                        </div>
                    </div>

                    <div class="sign">
                        <h3>Issued by</h3>
                        <div class="g3">
                            <div class="fg">
                                <label for="issued_by_name">Printed name</label>
                                <input type="text" id="issued_by_name" name="form_data[issued_by_name]" value="{{ $data['issued_by_name'] }}">
                            </div>
                            <div class="fg">
                                <label for="issued_by_designation">Designation</label>
                                <input type="text" id="issued_by_designation" name="form_data[issued_by_designation]" value="{{ $data['issued_by_designation'] }}">
                            </div>
                            <div class="fg">
                                <label for="issued_by_date">Date</label>
                                <input type="date" id="issued_by_date" name="form_data[issued_by_date]" value="{{ $data['issued_by_date'] }}">
                            </div>
                        </div>
                    </div>

                    <div class="sign">
                        <h3>Received by</h3>
                        <div class="g3">
                            <div class="fg">
                                <label for="received_by_name">Printed name</label>
                                <input type="text" id="received_by_name" name="form_data[received_by_name]" value="{{ $data['received_by_name'] }}">
                            </div>
                            <div class="fg">
                                <label for="received_by_designation">Designation</label>
                                <input type="text" id="received_by_designation" name="form_data[received_by_designation]" value="{{ $data['received_by_designation'] }}">
                            </div>
                            <div class="fg">
                                <label for="received_by_date">Date</label>
                                <input type="date" id="received_by_date" name="form_data[received_by_date]" value="{{ $data['received_by_date'] }}">
                            </div>
                        </div>
                    </div>
                </section>

            </div>

            {{-- ============ LIVE PREVIEW ============ --}}
            <aside class="ris-aside" aria-label="Live preview">
                <div class="ris-panel ris-preview-panel">
                    <div class="ris-preview-topbar">
                        <div class="ris-preview-title">Live preview (Appendix 63)</div>
                        <div class="ris-paper-switch">
                            <label for="previewPaperMode">Paper:</label>
                            <select id="previewPaperMode" aria-label="Preview paper size">
                                <option value="a4" selected>A4</option>
                                <option value="long">Long (8.5&quot; x 13&quot;)</option>
                            </select>
                        </div>
                    </div>

                    <div class="ris-stage" id="risStage">
                        <div class="ris-scaler" id="risScaler">
                            <div class="ris-preview" id="risPreview">

                                <div class="preview-header-top">
                                    <div class="preview-left-logo">
                                        <img src="{{ $pagasaLogo }}" alt="DOST-PAGASA Logo">
                                    </div>

                                    <div class="preview-letterhead" id="previewLetterhead"></div>

                                    <div class="preview-right-block">
                                        <div class="preview-appendix" id="previewAppendix"></div>
                                        <div class="preview-right-logo">
                                            <img src="{{ $bagongPilipinasLogo }}" alt="Bagong Pilipinas Logo">
                                        </div>
                                    </div>
                                </div>

                                <div class="preview-title">REQUISITION AND ISSUE SLIP</div>

                                <div class="preview-entity-row">
                                    <div class="preview-entity-left">
                                        <strong>Entity Name:</strong>
                                        <span class="preview-underline" id="previewEntity"></span>
                                    </div>

                                    <div class="preview-entity-right">
                                        <strong>Fund Cluster:</strong>
                                        <span class="preview-underline" id="previewFund"></span>
                                    </div>
                                </div>

                                <div class="preview-form-frame">
                                    <div class="preview-info-grid">
                                        <div class="preview-info-col">
                                            <div class="preview-info-line">
                                                <span class="lbl">Division:</span>
                                                <span class="val" id="previewDivision"></span>
                                            </div>
                                            <div class="preview-info-line">
                                                <span class="lbl">Office:</span>
                                                <span class="val" id="previewOffice"></span>
                                            </div>
                                        </div>

                                        <div class="preview-info-col">
                                            <div class="preview-info-line">
                                                <span class="lbl">Responsibility Center Code:</span>
                                                <span class="val" id="previewResponsibility"></span>
                                            </div>
                                            <div class="preview-info-line">
                                                <span class="lbl">RIS No.:</span>
                                                <span class="val" id="previewRisNo"></span>
                                            </div>
                                        </div>
                                    </div>

                                    <table class="preview-ris-table">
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
                                            <tr class="group-row">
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
                                        <tbody id="previewRisItems"></tbody>
                                    </table>

                                    <div class="preview-purpose-box">
                                        <strong>Purpose:</strong>
                                        <span id="previewPurpose"></span>
                                    </div>

                                    <table class="preview-sig-table">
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
                                                <td class="sig-center"><strong id="previewReqName"></strong></td>
                                                <td class="sig-center"><strong id="previewAppName"></strong></td>
                                                <td class="sig-center"><strong id="previewIssName"></strong></td>
                                                <td class="sig-center"><strong id="previewRecName"></strong></td>
                                            </tr>
                                            <tr>
                                                <td class="col-label">Designation :</td>
                                                <td class="sig-center" id="previewReqDesig"></td>
                                                <td class="sig-center" id="previewAppDesig"></td>
                                                <td class="sig-center" id="previewIssDesig"></td>
                                                <td class="sig-center" id="previewRecDesig"></td>
                                            </tr>
                                            <tr>
                                                <td class="col-label">Date :</td>
                                                <td class="sig-center" id="previewReqDate"></td>
                                                <td class="sig-center" id="previewAppDate"></td>
                                                <td class="sig-center" id="previewIssDate"></td>
                                                <td class="sig-center" id="previewRecDate"></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>

                                <div class="preview-ref-code" id="previewReference"></div>

                            </div>
                        </div>
                    </div>
                </div>
            </aside>

        </div>

        {{-- ============ STICKY ACTION BAR ============ --}}
        <div class="ris-actions">
            <div class="sum">
                <span>Items <b id="barItemCount">1</b></span>
                <span class="sep">&bull;</span>
                <span>Issued qty <b id="barIssuedQty">0</b></span>
            </div>

            <a href="{{ $backUrl }}" class="btn btn-ghost">Cancel</a>

            <button type="submit" name="action" value="save" class="btn btn-primary">
                {{ $isUpdate ? 'Update RIS' : 'Save RIS' }}
            </button>

            <button type="submit" name="action" value="save_and_print" class="btn btn-print">
                {{ $isUpdate ? 'Update & Print' : 'Save & Print' }}
            </button>
        </div>
    </form>
</div>

<style>
.ris-page {
    --ink: #16233a; --muted: #5f6f86; --rule: #d9e0ea; --soft: #f1f4f8;
    --brand: #0a2540; --accent: #1f6fb5; --ok: #15803d; --danger: #b42318;
    --sticky-top: 12px;
    max-width: 1480px; margin: 0 auto; padding: 20px 16px 0; color: var(--ink);
}
.ris-page *, .ris-page *::before, .ris-page *::after { box-sizing: border-box; }
.ris-page [hidden] { display: none !important; }

/* header */
.ris-head { display: flex; justify-content: space-between; align-items: flex-end; gap: 16px; margin-bottom: 16px; }
.ris-head h1 { margin: 0; font-size: 22px; font-weight: 700; color: var(--brand); }
.ris-head p { margin: 4px 0 0; font-size: 13px; color: var(--muted); }
.ris-alert { padding: 12px 16px; margin-bottom: 16px; border: 1px solid #fecaca; background: #fff1f2; color: #991b1b; border-radius: 8px; font-size: 13px; }
.ris-alert ul { margin: 6px 0 0; padding-left: 20px; }

/* split layout */
.ris-layout { display: grid; grid-template-columns: minmax(0, 1.05fr) minmax(0, 1fr); gap: 20px; align-items: start; }
.ris-panel { background: #fff; border: 1px solid var(--rule); border-radius: 8px; }
.ris-aside { position: sticky; top: var(--sticky-top); }

.ris-sec { padding: 22px 24px; border-bottom: 1px solid var(--rule); }
.ris-sec:last-child { border-bottom: 0; }
.ris-sec-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; margin-bottom: 14px; }
.ris-sec h2 { margin: 0; font-size: 16px; font-weight: 700; color: var(--brand); }
.ris-sec-head p { margin: 3px 0 0; font-size: 12.5px; color: var(--muted); }

/* fields */
.g2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
.g3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }
.fg { display: flex; flex-direction: column; gap: 5px; min-width: 0; }
.fg.full { grid-column: 1 / -1; }
.fg label { font-size: 12.5px; font-weight: 600; color: #3b4a60; }
.fg small { font-size: 11.5px; color: var(--muted); }

.ris-page input:not([type=radio]):not([type=checkbox]),
.ris-page textarea,
.ris-page select {
    width: 100%; min-height: 38px; padding: 8px 10px; font: inherit; font-size: 13px; color: var(--ink);
    background: #fff; border: 1px solid #cbd5e1; border-radius: 6px; outline: none;
}
.ris-page textarea { resize: vertical; }
.ris-page input:focus, .ris-page textarea:focus, .ris-page select:focus {
    border-color: var(--accent); box-shadow: 0 0 0 3px rgba(31, 111, 181, .16);
}
.num { text-align: right; font-variant-numeric: tabular-nums; }

/* signatories */
.sign { padding: 16px 0 0; margin-top: 16px; border-top: 1px dashed var(--rule); }
.sign:first-of-type { border-top: 0; margin-top: 0; padding-top: 0; }
.sign h3 { margin: 0 0 12px; font-size: 13.5px; font-weight: 700; color: var(--brand); }

/* item rows */
.items-wrap { display: grid; gap: 8px; }
.items-list { display: grid; gap: 8px; }
.item-head, .item-row {
    display: grid;
    grid-template-columns: minmax(0, .85fr) minmax(0, .7fr) minmax(0, 2fr) minmax(0, .75fr) minmax(0, .85fr) minmax(0, .75fr) minmax(0, 1.3fr) 34px;
    gap: 8px;
    align-items: start;
}
.item-head { font-size: 11.5px; font-weight: 600; color: var(--muted); padding: 0 2px; }
.item-head .r { text-align: right; }
.item-row { padding: 8px; background: var(--soft); border-radius: 6px; }
.item-row input, .item-row select, .item-row textarea { font-size: 12px; padding: 7px 8px; }
.item-row textarea { min-height: 50px; }

.btn-x {
    width: 34px; height: 38px; border: 0; border-radius: 6px; background: transparent;
    color: var(--muted); font-size: 20px; line-height: 1; cursor: pointer;
}
.btn-x:hover { background: #fee2e2; color: var(--danger); }
.btn-x:focus-visible { outline: 2px solid var(--accent); }

.totals { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 20px; margin-top: 14px; font-size: 13px; color: var(--muted); }
.totals b { color: var(--ink); font-variant-numeric: tabular-nums; margin-left: 4px; }

/* buttons */
.btn {
    display: inline-flex; align-items: center; justify-content: center; padding: 9px 16px;
    font-size: 13px; font-weight: 600; border: 0; border-radius: 6px; cursor: pointer; text-decoration: none;
}
.btn:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }
.btn-primary { background: var(--brand); color: #fff; min-width: 120px; }
.btn-primary:hover { background: #0d3157; }
.btn-print { background: var(--ok); color: #fff; }
.btn-print:hover { background: #166534; }
.btn-soft { background: #e6eef8; color: var(--brand); }
.btn-soft:hover { background: #d5e3f4; }
.btn-ghost { background: #e8edf3; color: #334155; }
.btn-ghost:hover { background: #dce3ec; }

/* sticky action bar */
.ris-actions {
    position: sticky; bottom: 0; z-index: 10; display: flex; align-items: center; flex-wrap: wrap; gap: 10px;
    margin: 20px -16px 0; padding: 12px 16px; background: rgba(255, 255, 255, .97); border-top: 1px solid var(--rule);
}
.ris-actions .sum { margin-right: auto; display: flex; align-items: center; gap: 10px; font-size: 13px; color: var(--muted); }
.ris-actions .sum b { margin-left: 4px; font-size: 14px; color: var(--brand); font-variant-numeric: tabular-nums; }
.ris-actions .sep { color: #cbd5e1; }

/* preview frame + auto-scaler */
.ris-preview-panel { padding: 12px; background: #dfe5ee; border-color: #cfd8e4; }
.ris-preview-topbar { display: flex; justify-content: space-between; align-items: center; gap: 10px; margin: 0 2px 10px; flex-wrap: wrap; }
.ris-preview-title { font-size: 13px; font-weight: 700; color: #3b4a60; }
.ris-paper-switch { display: inline-flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 600; color: #3b4a60; }
.ris-paper-switch select { width: auto; min-height: 30px; padding: 4px 8px; font-size: 12px; }
.ris-stage { width: 100%; position: relative; overflow: hidden; }
.ris-scaler { transform-origin: top left; }

/* ---------- APPENDIX 63 LIVE PREVIEW (aligned with RIS.PRINT.BLADE) ---------- */
.ris-preview {
    box-sizing: border-box;
    background: #fff;
    width: 8.27in;
    min-height: 11.69in;
    padding: 0.42in 0.48in 0.38in;
    box-shadow: 0 3px 12px rgba(0, 0, 0, .15);
    font-family: Arial, Helvetica, sans-serif;
    color: #111;
    font-size: 10px;
    line-height: 1.28;
}
.ris-preview.is-long {
    width: 8.5in;
    min-height: 13in;
}
.ris-preview * { font-family: Arial, Helvetica, sans-serif; letter-spacing: normal; text-transform: none; }

.ris-preview .preview-header-top { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; width: 100%; }
.ris-preview .preview-left-logo { width: 72px; height: 64px; display: flex; align-items: center; justify-content: center; flex: none; }
.ris-preview .preview-left-logo img { max-width: 100%; max-height: 100%; object-fit: contain; display: block; }
.ris-preview .preview-letterhead { flex: 1; min-width: 0; text-align: center; font-size: 10px; line-height: 1.26; padding-top: 2px; }
.ris-preview .preview-letterhead .bold { font-weight: 700; }
.ris-preview .preview-right-block { width: 96px; display: flex; flex-direction: column; align-items: center; flex: none; }
.ris-preview .preview-appendix { font-size: 9.5px; font-weight: 700; font-style: italic; margin-bottom: 2px; align-self: flex-end; }
.ris-preview .preview-right-logo { width: 72px; height: 52px; display: flex; align-items: center; justify-content: center; }
.ris-preview .preview-right-logo img { max-width: 100%; max-height: 100%; object-fit: contain; display: block; }

.ris-preview .preview-title { text-align: center; font-size: 13px; font-weight: 700; margin: 6px 0 8px; letter-spacing: 0.4px; }

.ris-preview .preview-entity-row { display: flex; justify-content: space-between; gap: 24px; font-size: 10px; margin-bottom: 5px; width: 100%; }
.ris-preview .preview-entity-left { flex: 1.2; min-width: 0; display: flex; align-items: baseline; gap: 4px; }
.ris-preview .preview-entity-right { flex: 0.8; min-width: 0; display: flex; align-items: baseline; gap: 4px; }
.ris-preview .preview-underline { border-bottom: 1px solid #111; min-height: 13px; padding: 0 4px; display: inline-block; flex: 1; min-width: 0; }

.ris-preview .preview-form-frame { width: 100%; border: 0; background: #fff; }
.ris-preview .preview-info-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); border: 1.2px solid #111; border-bottom: none; width: 100%; }
.ris-preview .preview-info-col { padding: 4px 6px; min-width: 0; }
.ris-preview .preview-info-col:first-child { border-right: 1.2px solid #111; }
.ris-preview .preview-info-line { display: flex; align-items: baseline; gap: 4px; min-height: 16px; margin-bottom: 2px; min-width: 0; }
.ris-preview .preview-info-line:last-child { margin-bottom: 0; }
.ris-preview .preview-info-line .lbl { font-weight: 700; white-space: nowrap; }
.ris-preview .preview-info-line .val { border-bottom: 1px solid #111; flex: 1; min-width: 0; min-height: 13px; padding: 0 4px; overflow-wrap: break-word; }

.ris-preview .preview-ris-table {
    width: 100% !important; min-width: 0 !important; max-width: 100%;
    table-layout: fixed; border-collapse: collapse; margin: 0; border: 1.2px solid #111;
}
.ris-preview .preview-ris-table th,
.ris-preview .preview-ris-table td {
    border: 1px solid #111; padding: 3px 4px; height: 18px; vertical-align: top;
    overflow-wrap: break-word; word-break: break-word; background: #fff !important;
}
.ris-preview .preview-ris-table th { text-align: center; font-weight: 700; font-size: 8.8px; line-height: 1.2; }
.ris-preview .preview-ris-table td:nth-child(1),
.ris-preview .preview-ris-table td:nth-child(2),
.ris-preview .preview-ris-table td:nth-child(5),
.ris-preview .preview-ris-table td:nth-child(6) { text-align: center; }
.ris-preview .preview-ris-table td:nth-child(3),
.ris-preview .preview-ris-table td:nth-child(8) { text-align: left; }
.ris-preview .preview-ris-table td:nth-child(4),
.ris-preview .preview-ris-table td:nth-child(7) { text-align: right; }

.ris-preview .preview-purpose-box {
    display: block; width: 100%; border-left: 1.2px solid #111; border-right: 1.2px solid #111; border-bottom: 1.2px solid #111;
    padding: 5px 6px; min-height: 24px; font-size: 9.5px; overflow-wrap: break-word; word-break: break-word; background: #fff;
}

.ris-preview .preview-sig-table {
    width: 100% !important; min-width: 0 !important; max-width: 100%;
    table-layout: fixed; border-collapse: collapse; border-left: 1.2px solid #111; border-right: 1.2px solid #111; border-bottom: 1.2px solid #111;
    font-size: 9.5px; margin: 0; background: #fff;
}
.ris-preview .preview-sig-table th,
.ris-preview .preview-sig-table td {
    border: 1px solid #111; padding: 4px 5px; vertical-align: middle;
    overflow-wrap: break-word; word-break: break-word; background: #fff !important;
}
.ris-preview .preview-sig-table tbody tr:last-child td { border-bottom: none; }
.ris-preview .preview-sig-table th.col-label,
.ris-preview .preview-sig-table td.col-label { font-weight: 700; text-align: left; }
.ris-preview .preview-sig-table td.sig-center { text-align: center; }

.ris-preview .preview-ref-code { text-align: left; font-size: 9px; margin-top: 4px; color: #111; white-space: pre-line; }

/* responsive */
@media (max-width: 1180px) {
    .ris-layout { grid-template-columns: 1fr; }
    .ris-aside { position: static; }
}
@media (max-width: 920px) {
    .item-head { display: none; }
    .item-row { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .item-row .item-desc,
    .item-row .item-remarks { grid-column: 1 / -1; }
    .btn-x { justify-self: end; }
}
@media (max-width: 720px) {
    .ris-head { flex-direction: column; align-items: flex-start; }
    .ris-sec { padding: 18px 16px; }
    .g2, .g3 { grid-template-columns: 1fr; }
    .fg.full { grid-column: auto; }
    .ris-actions { justify-content: stretch; }
    .ris-actions .sum { width: 100%; margin-right: 0; }
    .ris-actions .btn { flex: 1; }
}
@media (prefers-reduced-motion: no-preference) {
    .ris-page input, .ris-page textarea, .ris-page select, .btn { transition: border-color .12s, box-shadow .12s, background-color .12s; }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('risForm');
    const itemsBody = document.getElementById('itemsBody');
    const addItemBtn = document.getElementById('addItemBtn');
    const paperSelect = document.getElementById('previewPaperMode');

    if (!form || !itemsBody || !addItemBtn) return;

    const getVal = id => (document.getElementById(id) || {}).value || '';
    const setText = (id, text) => { const el = document.getElementById(id); if (el) el.textContent = text || ''; };

    function formatDate(value) {
        if (!value) return '';
        const parts = value.split('-');
        if (parts.length !== 3) return value;
        const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        const month = Number(parts[1]);
        if (month < 1 || month > 12) return value;
        return String(Number(parts[2])).padStart(2, '0') + ' ' + months[month - 1] + ' ' + parts[0];
    }

    function updateItemNames() {
        itemsBody.querySelectorAll('.item-row').forEach(function (row, idx) {
            const fields = [
                ['.item-stock', 'stock_no'],
                ['.item-unit', 'unit'],
                ['.item-desc', 'description'],
                ['.item-qty-stock', 'quantity_stock'],
                ['.item-avail', 'stock_available'],
                ['.item-qty-issued', 'issued_quantity'],
                ['.item-remarks', 'remarks']
            ];
            fields.forEach(function (field) {
                const element = row.querySelector(field[0]);
                if (element) element.name = `form_data[items][${idx}][${field[1]}]`;
            });
        });
    }

    const stage = document.getElementById('risStage');
    const scaler = document.getElementById('risScaler');
    const sheet = document.getElementById('risPreview');

    function fitPreview() {
        if (!stage || !scaler || !sheet) return;
        const sheetWidth = sheet.offsetWidth;
        const sheetHeight = sheet.offsetHeight;
        if (!sheetWidth || !sheetHeight) return;
        const scale = Math.min(1, stage.clientWidth / sheetWidth);
        scaler.style.width = sheetWidth + 'px';
        scaler.style.transform = 'scale(' + scale + ')';
        stage.style.height = Math.ceil(sheetHeight * scale) + 'px';
    }

    function updatePreview() {
        const isLong = (paperSelect?.value || 'a4') === 'long';
        if (sheet) sheet.classList.toggle('is-long', isLong);

        const headerLines = getVal('ris_letterhead').split('\n');
        const headerEl = document.getElementById('previewLetterhead');
        if (headerEl) {
            headerEl.replaceChildren();
            headerLines.forEach(function (line, idx) {
                if (line.trim() !== '') {
                    const div = document.createElement('div');
                    if (idx === 1) div.className = 'bold';
                    div.textContent = line.trim();
                    headerEl.appendChild(div);
                }
            });
        }

        setText('previewAppendix', getVal('ris_appendix_label'));
        setText('previewEntity', getVal('ris_entity_name'));
        setText('previewFund', getVal('ris_fund_cluster'));
        setText('previewDivision', getVal('ris_division'));
        setText('previewOffice', getVal('ris_office'));
        setText('previewResponsibility', getVal('ris_responsibility_center_code'));
        setText('previewRisNo', getVal('ris_no'));
        setText('previewPurpose', getVal('ris_purpose'));
        setText('previewReference', getVal('ris_form_reference'));

        setText('previewReqName', getVal('requested_by_name'));
        setText('previewReqDesig', getVal('requested_by_designation'));
        setText('previewReqDate', formatDate(getVal('requested_by_date')));

        setText('previewAppName', getVal('approved_by_name'));
        setText('previewAppDesig', getVal('approved_by_designation'));
        setText('previewAppDate', formatDate(getVal('approved_by_date')));

        setText('previewIssName', getVal('issued_by_name'));
        setText('previewIssDesig', getVal('issued_by_designation'));
        setText('previewIssDate', formatDate(getVal('issued_by_date')));

        setText('previewRecName', getVal('received_by_name'));
        setText('previewRecDesig', getVal('received_by_designation'));
        setText('previewRecDate', formatDate(getVal('received_by_date')));

        const previewItems = document.getElementById('previewRisItems');
        if (!previewItems) return;

        previewItems.replaceChildren();

        let renderedCount = 0;
        let reqTotal = 0;
        let issTotal = 0;
        const rows = itemsBody.querySelectorAll('.item-row');

        rows.forEach(function (row) {
            const stockVal = (row.querySelector('.item-stock')?.value || '').trim();
            const unitVal = (row.querySelector('.item-unit')?.value || '').trim();
            const descRaw = row.querySelector('.item-desc')?.value || '';
            const qtyStockVal = (row.querySelector('.item-qty-stock')?.value || '').trim();
            const availVal = (row.querySelector('.item-avail')?.value || 'yes').toLowerCase();
            const qtyIssuedVal = (row.querySelector('.item-qty-issued')?.value || '').trim();
            const remarksVal = (row.querySelector('.item-remarks')?.value || '').trim();

            const reqNum = parseFloat(qtyStockVal.replace(/,/g, ''));
            const issNum = parseFloat(qtyIssuedVal.replace(/,/g, ''));
            if (!isNaN(reqNum)) reqTotal += reqNum;
            if (!isNaN(issNum)) issTotal += issNum;

            const descLines = descRaw.split('\n').map(line => line.trim()).filter(line => line !== '');

            if (stockVal || unitVal || descLines.length > 0 || qtyStockVal || qtyIssuedVal || remarksVal) {
                const tr = document.createElement('tr');
                const values = [
                    stockVal,
                    unitVal,
                    null,
                    qtyStockVal,
                    availVal === 'yes' ? '/' : '',
                    availVal === 'no' ? '/' : '',
                    qtyIssuedVal,
                    remarksVal
                ];

                values.forEach(function (value, index) {
                    const td = document.createElement('td');
                    if (index === 2) {
                        descLines.forEach(function (line, lineIndex) {
                            const div = document.createElement('div');
                            if (lineIndex === 0) div.style.fontWeight = '700';
                            div.textContent = line;
                            td.appendChild(div);
                        });
                    } else {
                        td.textContent = value || '';
                    }
                    tr.appendChild(td);
                });

                previewItems.appendChild(tr);
                renderedCount++;
            }
        });

        const minRows = isLong ? 21 : 16;
        const blanks = Math.max(2, minRows - renderedCount);
        for (let i = 0; i < blanks; i++) {
            const tr = document.createElement('tr');
            for (let c = 0; c < 8; c++) {
                const td = document.createElement('td');
                td.innerHTML = '&nbsp;';
                tr.appendChild(td);
            }
            previewItems.appendChild(tr);
        }

        const fmtQty = n => Number.isInteger(n) ? String(n) : n.toLocaleString('en-US', { maximumFractionDigits: 2 });
        setText('itemCountBadge', String(rows.length));
        setText('totReqQty', fmtQty(reqTotal));
        setText('totIssQty', fmtQty(issTotal));
        setText('barItemCount', String(rows.length));
        setText('barIssuedQty', fmtQty(issTotal));

        fitPreview();
    }

    function addItem() {
        const row = document.createElement('div');
        row.className = 'item-row';
        row.innerHTML = `
            <input type="text" class="item-stock" placeholder="Stock no." aria-label="Stock no.">
            <input type="text" class="item-unit" placeholder="Unit" aria-label="Unit">
            <textarea class="item-desc" rows="2" placeholder="Description (first line bolded)" aria-label="Description"></textarea>
            <input type="text" class="item-qty-stock num" placeholder="0" aria-label="Requested quantity">
            <select class="item-avail" aria-label="Stock available">
                <option value="yes" selected>Yes</option>
                <option value="no">No</option>
            </select>
            <input type="text" class="item-qty-issued num" placeholder="0" aria-label="Issued quantity">
            <textarea class="item-remarks" rows="2" placeholder="Remarks" aria-label="Remarks"></textarea>
            <button type="button" class="btn-x remove-item" aria-label="Remove line" title="Remove line">&times;</button>
        `;
        itemsBody.appendChild(row);
        updateItemNames();
        row.querySelector('input')?.focus();
        updatePreview();
    }

    addItemBtn.addEventListener('click', addItem);

    itemsBody.addEventListener('click', function (event) {
        const btn = event.target.closest('.remove-item');
        if (!btn) return;
        const row = btn.closest('.item-row');
        if (!row) return;

        if (itemsBody.querySelectorAll('.item-row').length > 1) {
            row.remove();
        } else {
            row.querySelectorAll('input, textarea').forEach(el => { el.value = ''; });
            const availSel = row.querySelector('.item-avail');
            if (availSel) availSel.value = 'yes';
        }
        updateItemNames();
        updatePreview();
    });

    if (window.ResizeObserver) {
        if (stage) new ResizeObserver(fitPreview).observe(stage);
        if (sheet) new ResizeObserver(fitPreview).observe(sheet);
    }
    window.addEventListener('resize', fitPreview);

    form.addEventListener('input', updatePreview);
    form.addEventListener('change', updatePreview);
    form.addEventListener('submit', function () {
        updateItemNames();
        updatePreview();
    });

    updateItemNames();
    updatePreview();
});
</script>

@endsection