
@extends('layouts.app')
@section('title', isset($par) ? 'Edit PAR' : 'Create PAR')
@section('content')

@php
    $formData = is_array(old('form_data', $formData ?? []))
        ? old('form_data', $formData ?? [])
        : [];

    $items = $formData['items'] ?? [];

    if (!is_array($items) || empty($items)) {
        $items = [[
            'quantity' => '',
            'unit' => '',
            'description' => '',
            'property_number' => '',
            'date_acquired' => '',
            'amount' => '',
        ]];
    }

    $isEdit = isset($par);

    $pagasaLogo = asset('images/' . rawurlencode('(PAGASA)_logo.png'));
    $bagongPilipinasLogo = asset('images/' . rawurlencode('Bagong Pilipinas (LOGO).png'));
@endphp

<div class="par-page">

    <div class="par-head">
        <div>
            <h1>{{ $isEdit ? 'Edit property acknowledgment receipt' : 'New property acknowledgment receipt' }}</h1>
            <p>Fill in the form on the left. The PAR preview on the right updates as you type.</p>
        </div>

        <a href="{{ route('deliveries.show', $delivery->id) }}" class="btn btn-ghost">
            Back to delivery
        </a>
    </div>

    @if ($errors->any())
        <div class="par-alert" role="alert">
            <strong>Please fix the following:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form id="parForm"
          method="POST"
          action="{{ $isEdit
              ? route('deliveries.pars.update', [$delivery->id, $par->id])
              : route('deliveries.pars.store', $delivery->id) }}">

        @csrf

        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="par-layout">

            <div class="par-panel par-main">

                <section class="par-sec">
                    <div class="par-sec-head">
                        <div>
                            <h2>General information</h2>
                            <p>Entity, fund cluster, and PAR reference number.</p>
                        </div>
                    </div>

                    <div class="g2">
                        <div class="fg full">
                            <label for="par_entity_name">Entity name</label>
                            <input type="text"
                                   id="par_entity_name"
                                   name="form_data[entity_name]"
                                   value="{{ $formData['entity_name'] ?? 'PAGASA' }}">
                        </div>

                        <div class="fg">
                            <label for="par_fund_cluster">Fund cluster</label>
                            <input type="text"
                                   id="par_fund_cluster"
                                   name="form_data[fund_cluster]"
                                   value="{{ $formData['fund_cluster'] ?? '' }}"
                                   placeholder="Enter fund cluster">
                        </div>

                        <div class="fg">
                            <label for="par_no">PAR no.</label>
                            <input type="text"
                                   id="par_no"
                                   name="form_data[par_no]"
                                   value="{{ $formData['par_no'] ?? '' }}"
                                   placeholder="Enter PAR number">
                        </div>
                    </div>
                </section>

                <section class="par-sec">
                    <div class="par-sec-head">
                        <div>
                            <h2>Property items</h2>
                            <p>One line per property item. Use Add Copy to duplicate an item in this same list.</p>
                        </div>

                        <button type="button" id="addParItem" class="btn btn-soft">
                            Add line
                        </button>
                    </div>

                    <div class="items-wrap">
                        <div class="item-head" aria-hidden="true">
                            <span class="r">Qty</span>
                            <span>Unit</span>
                            <span>Description</span>
                            <span>Property no.</span>
                            <span>Date acquired</span>
                            <span class="r">Amount</span>
                            <span></span>
                        </div>

                        <div class="items-list" id="parItems">
                            @foreach ($items as $index => $item)
                                @php
                                    $item = is_array($item) ? $item : [];
                                @endphp

                                <div class="item-row par-item-row">
                                    <input type="number"
                                           step="any"
                                           min="0"
                                           class="par-qty num"
                                           placeholder="0"
                                           aria-label="Quantity"
                                           name="form_data[items][{{ $index }}][quantity]"
                                           value="{{ $item['quantity'] ?? '' }}">

                                    <input type="text"
                                           class="par-unit"
                                           placeholder="Unit"
                                           aria-label="Unit"
                                           name="form_data[items][{{ $index }}][unit]"
                                           value="{{ $item['unit'] ?? '' }}">

                                    <textarea class="par-desc"
                                              rows="2"
                                              placeholder="Description"
                                              aria-label="Description"
                                              name="form_data[items][{{ $index }}][description]">{{ $item['description'] ?? '' }}</textarea>

                                    <input type="text"
                                           class="par-prop"
                                           placeholder="Property no."
                                           aria-label="Property number"
                                           name="form_data[items][{{ $index }}][property_number]"
                                           value="{{ $item['property_number'] ?? '' }}">

                                    <input type="date"
                                           class="par-date"
                                           aria-label="Date acquired"
                                           name="form_data[items][{{ $index }}][date_acquired]"
                                           value="{{ $item['date_acquired'] ?? '' }}">

                                    <input type="number"
                                           step="0.01"
                                           min="0"
                                           class="par-amount num"
                                           placeholder="0.00"
                                           aria-label="Amount"
                                           name="form_data[items][{{ $index }}][amount]"
                                           value="{{ $item['amount'] ?? '' }}">

                                    <div class="par-row-actions">
                                        <button type="button" class="btn-copy copy-par-row">
                                            Add Copy
                                        </button>

                                        <button type="button"
                                                class="btn-x remove-row"
                                                aria-label="Remove line"
                                                title="Remove line">
                                            &times;
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="totals">
                        <span>Items <b id="totParItems">1</b></span>
                        <span>Total qty <b id="totParQty">0</b></span>
                        <span>Total amount <b id="totParAmount">0.00</b></span>
                    </div>
                </section>

                <section class="par-sec">
                    <div class="par-sec-head">
                        <div>
                            <h2>Additional information</h2>
                            <p>Supplier, company, invoice, and other reference details.</p>
                        </div>
                    </div>

                    <div class="fg">
                        <label for="par_additional_info">Additional information / remarks</label>
                        <textarea id="par_additional_info"
                                  name="form_data[additional_information]"
                                  rows="4"
                                  placeholder="Supplier: ______________________
CI No.: __________________________
Sales Invoice Date: ______________
Other remarks: ___________________">{{ $formData['additional_information'] ?? '' }}</textarea>
                    </div>
                </section>

                <section class="par-sec">
                    <div class="par-sec-head">
                        <div>
                            <h2>Signatories</h2>
                            <p>Received by and Issued by details.</p>
                        </div>
                    </div>

                    <div class="sign">
                        <h3>Received by</h3>
                        <div class="g3">
                            <div class="fg">
                                <label for="par_rec_name">Signature over printed name</label>
                                <input type="text"
                                       id="par_rec_name"
                                       name="form_data[received_by_name]"
                                       value="{{ $formData['received_by_name'] ?? '' }}">
                            </div>

                            <div class="fg">
                                <label for="par_rec_pos">Position / office</label>
                                <input type="text"
                                       id="par_rec_pos"
                                       name="form_data[received_by_position]"
                                       value="{{ $formData['received_by_position'] ?? '' }}">
                            </div>

                            <div class="fg">
                                <label for="par_rec_date">Date</label>
                                <input type="date"
                                       id="par_rec_date"
                                       name="form_data[received_by_date]"
                                       value="{{ $formData['received_by_date'] ?? '' }}">
                            </div>
                        </div>
                    </div>

                    <div class="sign">
                        <h3>Issued by</h3>
                        <div class="g3">
                            <div class="fg">
                                <label for="par_iss_name">Signature over printed name</label>
                                <input type="text"
                                       id="par_iss_name"
                                       name="form_data[issued_by_name]"
                                       value="{{ $formData['issued_by_name'] ?? '' }}">
                            </div>

                            <div class="fg">
                                <label for="par_iss_pos">Position / office</label>
                                <input type="text"
                                       id="par_iss_pos"
                                       name="form_data[issued_by_position]"
                                       value="{{ $formData['issued_by_position'] ?? '' }}">
                            </div>

                            <div class="fg">
                                <label for="par_iss_date">Date</label>
                                <input type="date"
                                       id="par_iss_date"
                                       name="form_data[issued_by_date]"
                                       value="{{ $formData['issued_by_date'] ?? '' }}">
                            </div>
                        </div>
                    </div>
                </section>

            </div>

            <aside class="par-aside" aria-label="Live preview">
                <div class="par-panel par-preview-panel">
                    <div class="par-preview-topbar">
                        <div class="par-preview-title">Live preview (Appendix 71)</div>
                        <div class="par-paper-control">
                            <label for="parPaperSize">Paper:</label>
                            <select id="parPaperSize" aria-label="Preview paper size">
                                <option value="a4" selected>A4</option>
                                <option value="long">Long (8.5&quot; x 13&quot;)</option>
                            </select>
                        </div>
                    </div>

                    <div class="par-stage" id="parStage">
                        <div class="par-scaler" id="parScaler">
                            <div class="par-preview" id="parPreview">

                                <div class="preview-header">
                                    <div class="preview-header-left">
                                        <img src="{{ $pagasaLogo }}"
                                             alt="DOST-PAGASA Logo"
                                             class="preview-pagasa-logo">

                                        <div class="preview-agency-heading">
                                            <div>Republic of the Philippines</div>
                                            <strong>DEPARTMENT OF SCIENCE AND TECHNOLOGY</strong>
                                            <strong>Philippine Atmospheric, Geophysical and Astronomical Services</strong>
                                            <strong>Administration (PAGASA)</strong>
                                        </div>
                                    </div>

                                    <div class="preview-right-meta">
                                        <div class="preview-appendix">Appendix 71</div>
                                        <img src="{{ $bagongPilipinasLogo }}"
                                             alt="Bagong Pilipinas Logo"
                                             class="preview-bp-logo">
                                    </div>
                                </div>

                                <h2 class="preview-title">PROPERTY ACKNOWLEDGMENT RECEIPT</h2>

                                <div class="preview-info">
                                    <div class="preview-info-left">
                                        <div>
                                            <strong>Entity Name:</strong>
                                            <span id="previewEntityName"></span>
                                        </div>

                                        <div class="preview-fund-line">
                                            <strong>Fund Cluster:</strong>
                                            <span id="previewFundCluster"></span>
                                        </div>
                                    </div>

                                    <div class="preview-par-number">
                                        <strong>PAR No.:</strong>
                                        <span id="previewParNo"></span>
                                    </div>
                                </div>

                                <table class="preview-items-table">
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

                                    <tbody id="previewParItems"></tbody>
                                </table>

                                <div class="preview-additional" id="previewAdditionalInfo"></div>

                                <div class="preview-signatories">
                                    <div class="preview-sig-box">
                                        <strong>Received by:</strong>

                                        <div class="preview-sig-content">
                                            <div class="preview-sig-line" id="previewRecName"></div>
                                            <div class="preview-sig-label">Signature Over Printed Name</div>

                                            <div class="preview-sig-line" id="previewRecPos"></div>
                                            <div class="preview-sig-label">Position/Office</div>

                                            <div class="preview-sig-line" id="previewRecDate"></div>
                                            <div class="preview-sig-label">Date</div>
                                        </div>
                                    </div>

                                    <div class="preview-sig-box">
                                        <strong>Issued by:</strong>

                                        <div class="preview-sig-content">
                                            <div class="preview-sig-line" id="previewIssName"></div>
                                            <div class="preview-sig-label">Signature Over Printed Name</div>

                                            <div class="preview-sig-line" id="previewIssPos"></div>
                                            <div class="preview-sig-label">Position/Office</div>

                                            <div class="preview-sig-line" id="previewIssDate"></div>
                                            <div class="preview-sig-label">Date</div>
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>
            </aside>

        </div>

        <div class="par-actions">
            <div class="sum">
                <span>Total amount <b>₱ <span id="barAmount">0.00</span></b></span>
            </div>

            <a href="{{ route('deliveries.show', $delivery->id) }}"
               class="btn btn-ghost">
                Cancel
            </a>

            <button type="submit" name="action" value="save" class="btn btn-primary">
                {{ $isEdit ? 'Update PAR' : 'Save PAR' }}
            </button>

            <button type="submit" name="action" value="save_and_print" class="btn btn-print">
                {{ $isEdit ? 'Update & Print' : 'Save & Print' }}
            </button>
        </div>

    </form>
</div>

<style>
.par-page {
    --ink: #16233a; --muted: #5f6f86; --rule: #d9e0ea; --soft: #f1f4f8;
    --brand: #0a2540; --accent: #1f6fb5; --ok: #15803d; --danger: #b42318;
    --sticky-top: 12px;
    max-width: 1480px; margin: 0 auto; padding: 20px 16px 0; color: var(--ink);
}
.par-page *, .par-page *::before, .par-page *::after { box-sizing: border-box; }
.par-page [hidden] { display: none !important; }

.par-head { display: flex; justify-content: space-between; align-items: flex-end; gap: 16px; margin-bottom: 16px; }
.par-head h1 { margin: 0; font-size: 22px; font-weight: 700; color: var(--brand); }
.par-head p { margin: 4px 0 0; font-size: 13px; color: var(--muted); }
.par-alert { padding: 12px 16px; margin-bottom: 16px; border: 1px solid #fecaca; background: #fff1f2; color: #991b1b; border-radius: 8px; font-size: 13px; }
.par-alert ul { margin: 6px 0 0; padding-left: 20px; }

.par-layout { display: grid; grid-template-columns: minmax(0, 1.05fr) minmax(0, 1fr); gap: 20px; align-items: start; }
.par-panel { background: #fff; border: 1px solid var(--rule); border-radius: 8px; }
.par-aside { position: sticky; top: var(--sticky-top); }

.par-sec { padding: 22px 24px; border-bottom: 1px solid var(--rule); }
.par-sec:last-child { border-bottom: 0; }
.par-sec-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; margin-bottom: 14px; }
.par-sec h2 { margin: 0; font-size: 16px; font-weight: 700; color: var(--brand); }
.par-sec-head p { margin: 3px 0 0; font-size: 12.5px; color: var(--muted); }

.g2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
.g3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }
.fg { display: flex; flex-direction: column; gap: 5px; min-width: 0; }
.fg.full { grid-column: 1 / -1; }
.fg label { font-size: 12.5px; font-weight: 600; color: #3b4a60; }

.par-page input:not([type=radio]):not([type=checkbox]),
.par-page textarea,
.par-page select {
    width: 100%; min-height: 38px; padding: 8px 10px; font: inherit; font-size: 13px; color: var(--ink);
    background: #fff; border: 1px solid #cbd5e1; border-radius: 6px; outline: none;
}
.par-page textarea { resize: vertical; }
.par-page input:focus, .par-page textarea:focus, .par-page select:focus {
    border-color: var(--accent); box-shadow: 0 0 0 3px rgba(31, 111, 181, .16);
}
.num { text-align: right; font-variant-numeric: tabular-nums; }

.sign { padding: 16px 0 0; margin-top: 16px; border-top: 1px dashed var(--rule); }
.sign:first-of-type { border-top: 0; margin-top: 0; padding-top: 0; }
.sign h3 { margin: 0 0 12px; font-size: 13.5px; font-weight: 700; color: var(--brand); }

.items-wrap { display: grid; gap: 8px; }
.items-list { display: grid; gap: 8px; }

.item-head, .item-row {
    display: grid;
    grid-template-columns:
        minmax(0, .75fr)
        minmax(0, .7fr)
        minmax(0, 2.2fr)
        minmax(0, 1.05fr)
        minmax(0, 1.1fr)
        minmax(0, 1fr)
        112px;
    gap: 8px;
    align-items: start;
}
.item-head { font-size: 11.5px; font-weight: 600; color: var(--muted); padding: 0 2px; }
.item-head .r { text-align: right; }
.item-row { padding: 8px; background: var(--soft); border-radius: 6px; }
.item-row input, .item-row textarea { font-size: 12px; padding: 7px 8px; }
.item-row textarea { min-height: 42px; }

.par-row-actions {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 4px;
}

.btn-copy {
    padding: 6px 7px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    background: #fff;
    color: var(--brand);
    font-size: 10px;
    font-weight: 600;
    cursor: pointer;
    white-space: nowrap;
}
.btn-copy:hover { background: #e6eef8; border-color: var(--accent); }
.btn-copy:focus-visible { outline: 2px solid var(--accent); }

.btn-x {
    width: 34px; height: 38px; border: 0; border-radius: 6px; background: transparent;
    color: var(--muted); font-size: 20px; line-height: 1; cursor: pointer;
}
.btn-x:hover { background: #fee2e2; color: var(--danger); }
.btn-x:focus-visible { outline: 2px solid var(--accent); }

.totals { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 20px; margin-top: 14px; font-size: 13px; color: var(--muted); }
.totals b { color: var(--ink); font-variant-numeric: tabular-nums; margin-left: 4px; }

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

.par-actions {
    position: sticky; bottom: 0; z-index: 10; display: flex; align-items: center; flex-wrap: wrap; gap: 10px;
    margin: 20px -16px 0; padding: 12px 16px; background: rgba(255, 255, 255, .97); border-top: 1px solid var(--rule);
}
.par-actions .sum { margin-right: auto; font-size: 13px; color: var(--muted); }
.par-actions .sum b { margin-left: 6px; font-size: 15px; color: var(--brand); font-variant-numeric: tabular-nums; }

.par-preview-panel { padding: 12px; background: #dfe5ee; border-color: #cfd8e4; }
.par-preview-topbar { display: flex; justify-content: space-between; align-items: center; gap: 10px; margin: 0 2px 10px; flex-wrap: wrap; }
.par-preview-title { font-size: 13px; font-weight: 700; color: #3b4a60; }
.par-paper-control { display: inline-flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 600; color: #3b4a60; }
.par-paper-control select { width: auto; min-height: 30px; padding: 4px 8px; font-size: 12px; }
.par-stage { width: 100%; position: relative; overflow: hidden; }
.par-scaler { transform-origin: top left; }

.par-preview {
    width: 210mm;
    min-height: 297mm;
    padding: 11mm 11mm 10mm;
    background: #fff;
    color: #111;
    font-family: Arial, Helvetica, sans-serif;
    box-shadow: 0 3px 12px rgba(0, 0, 0, .15);
    box-sizing: border-box;
}
.par-preview.par-long { width: 215.9mm; min-height: 330.2mm; }
.par-preview * { font-family: Arial, Helvetica, sans-serif; letter-spacing: normal; text-transform: none; }

.preview-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; min-height: 27mm; }
.preview-header-left { display: flex; align-items: center; gap: 10px; }
.preview-pagasa-logo { width: 23mm; height: 23mm; object-fit: contain; flex-shrink: 0; display: block; }
.preview-agency-heading { display: flex; flex-direction: column; font-size: 10px; line-height: 1.35; }
.preview-agency-heading strong { font-size: 10px; }
.preview-agency-heading strong:first-of-type { font-size: 12px; }
.preview-right-meta { display: flex; flex-direction: column; align-items: flex-end; gap: 3px; flex-shrink: 0; }
.preview-appendix { font-size: 11px; font-weight: 600; }
.preview-bp-logo { width: 18mm; height: 18mm; object-fit: contain; display: block; }

.preview-title { text-align: center; font-family: "Times New Roman", serif !important; font-size: 17px; font-weight: bold; margin: 10mm 0 7mm; }

.preview-info { display: flex; justify-content: space-between; align-items: flex-end; font-size: 11px; line-height: 1.8; margin-bottom: 5px; }
.preview-fund-line { display: flex; align-items: center; gap: 5px; }
.preview-fund-line span { display: inline-block; border-bottom: 1px solid #222; min-width: 65mm; min-height: 15px; padding: 0 4px; }
.preview-par-number { min-width: 43mm; text-align: right; }
.preview-par-number span { display: inline-block; border-bottom: 1px solid #222; min-width: 25mm; padding: 0 4px; text-align: center; }

.preview-items-table { width: 100%; border-collapse: collapse; table-layout: fixed; font-size: 10px; }
.preview-items-table th, .preview-items-table td { border: 1px solid #222; padding: 4px 5px; word-break: break-word; overflow-wrap: break-word; }
.preview-items-table th { text-align: center; vertical-align: middle; font-size: 9px; font-weight: bold; height: 11mm; }
.preview-items-table td { height: 6.5mm; vertical-align: middle; text-align: center; }
.preview-items-table td:nth-child(3) { text-align: left; white-space: pre-line; }
.preview-items-table td:nth-child(6) { text-align: right; }

.preview-additional { width: 100%; border: 1px solid #222; border-top: none; min-height: 18mm; padding: 6px 7px; font-size: 10px; line-height: 1.45; white-space: pre-line; }

.preview-signatories { width: 100%; display: grid; grid-template-columns: 1fr 1fr; border: 1px solid #222; border-top: none; min-height: 52mm; }
.preview-sig-box { padding: 9px 8px; font-size: 11px; }
.preview-sig-box + .preview-sig-box { border-left: 1px solid #222; }
.preview-sig-content { text-align: center; width: 80%; margin: 8px auto 0; font-size: 10px; }
.preview-sig-line { min-height: 7.5mm; display: flex; justify-content: center; align-items: flex-end; border-bottom: 1px solid #222; padding: 2px 4px; }
.preview-sig-label { font-size: 9px; margin: 2px 0 5px; }

@media (max-width: 1180px) {
    .par-layout { grid-template-columns: 1fr; }
    .par-aside { position: static; }
}
@media (max-width: 920px) {
    .item-head { display: none; }
    .item-row { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .item-row .par-desc { grid-column: 1 / -1; }
    .par-row-actions { grid-column: 1 / -1; justify-content: flex-end; }
    .btn-x { justify-self: end; }
}
@media (max-width: 720px) {
    .par-head { flex-direction: column; align-items: flex-start; }
    .par-sec { padding: 18px 16px; }
    .g2, .g3 { grid-template-columns: 1fr; }
    .fg.full { grid-column: auto; }
    .par-actions { justify-content: stretch; }
    .par-actions .sum { width: 100%; margin-right: 0; }
    .par-actions .btn { flex: 1; }
}
@media (prefers-reduced-motion: no-preference) {
    .par-page input, .par-page textarea, .par-page select, .btn {
        transition: border-color .12s, box-shadow .12s, background-color .12s;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const form = document.getElementById('parForm');
    const tbody = document.getElementById('parItems');
    const addButton = document.getElementById('addParItem');
    const previewTbody = document.getElementById('previewParItems');
    const paperSelector = document.getElementById('parPaperSize');
    const previewPaper = document.getElementById('parPreview');
    const stage = document.getElementById('parStage');
    const scaler = document.getElementById('parScaler');

    if (!form || !tbody || !previewTbody || !addButton) {
        return;
    }

    function val(id) {
        const el = document.getElementById(id);
        return el ? el.value : '';
    }

    function setText(id, text) {
        const el = document.getElementById(id);
        if (el) {
            el.textContent = text || '';
        }
    }

    function formatDateShort(dateStr) {
        if (!dateStr) return '';

        const parts = dateStr.split('-');
        if (parts.length !== 3) return dateStr;

        const months = [
            'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun',
            'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'
        ];

        const month = parseInt(parts[1], 10);
        if (isNaN(month) || month < 1 || month > 12) {
            return dateStr;
        }

        const day = String(parseInt(parts[2], 10)).padStart(2, '0');
        const yearShort = parts[0].slice(-2);

        return `${day}-${months[month - 1]}-${yearShort}`;
    }

    function formatAmount(amountStr) {
        if (amountStr === '' || amountStr === null || isNaN(amountStr)) {
            return '';
        }

        return Number(amountStr).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function updateIndexes() {
        tbody.querySelectorAll('.par-item-row').forEach((row, index) => {
            row.querySelectorAll('input, textarea').forEach(input => {
                input.name = input.name.replace(
                    /form_data\[items\]\[\d+\]/,
                    `form_data[items][${index}]`
                );
            });
        });
    }

    function createCell(text, className = '') {
        const td = document.createElement('td');
        td.textContent = text || '';

        if (className) {
            td.className = className;
        }

        return td;
    }

    function fitPreview() {
        if (!stage || !scaler || !previewPaper) return;

        const sheetWidth = previewPaper.offsetWidth;
        const sheetHeight = previewPaper.offsetHeight;

        if (!sheetWidth || !sheetHeight) return;

        const scale = Math.min(1, stage.clientWidth / sheetWidth);

        scaler.style.width = sheetWidth + 'px';
        scaler.style.transform = 'scale(' + scale + ')';
        stage.style.height = Math.ceil(sheetHeight * scale) + 'px';
    }

    function updatePreview() {
        const paperSize = paperSelector ? paperSelector.value : 'a4';

        if (previewPaper) {
            previewPaper.classList.toggle('par-long', paperSize === 'long');
        }

        setText('previewEntityName', val('par_entity_name'));
        setText('previewFundCluster', val('par_fund_cluster'));
        setText('previewParNo', val('par_no'));
        setText('previewAdditionalInfo', val('par_additional_info'));

        setText('previewRecName', val('par_rec_name'));
        setText('previewRecPos', val('par_rec_pos'));
        setText('previewRecDate', formatDateShort(val('par_rec_date')));

        setText('previewIssName', val('par_iss_name'));
        setText('previewIssPos', val('par_iss_pos'));
        setText('previewIssDate', formatDateShort(val('par_iss_date')));

        previewTbody.replaceChildren();

        let filledCount = 0;
        let qtyTotal = 0;
        let amountTotal = 0;

        const rows = tbody.querySelectorAll('.par-item-row');

        rows.forEach(row => {
            const qty = (row.querySelector('.par-qty')?.value || '').trim();
            const unit = (row.querySelector('.par-unit')?.value || '').trim();
            const desc = row.querySelector('.par-desc')?.value || '';
            const prop = (row.querySelector('.par-prop')?.value || '').trim();
            const dateValue = row.querySelector('.par-date')?.value || '';
            const dt = formatDateShort(dateValue);
            const amountValue = row.querySelector('.par-amount')?.value || '';
            const amt = formatAmount(amountValue);

            const qNum = parseFloat(qty);
            const aNum = parseFloat(amountValue);

            if (!isNaN(qNum)) qtyTotal += qNum;
            if (!isNaN(aNum)) amountTotal += aNum;

            const hasData = qty || unit || desc.trim() || prop || dateValue || amountValue;

            if (hasData) {
                const tr = document.createElement('tr');

                tr.appendChild(createCell(qty));
                tr.appendChild(createCell(unit));
                tr.appendChild(createCell(desc));
                tr.appendChild(createCell(prop));
                tr.appendChild(createCell(dt));
                tr.appendChild(createCell(amt));

                previewTbody.appendChild(tr);
                filledCount++;
            }
        });

        const minRows = paperSize === 'long' ? 20 : 15;
        const blanks = Math.max(0, minRows - filledCount);

        for (let i = 0; i < blanks; i++) {
            const tr = document.createElement('tr');

            for (let c = 0; c < 6; c++) {
                const td = document.createElement('td');
                td.innerHTML = '&nbsp;';
                tr.appendChild(td);
            }

            previewTbody.appendChild(tr);
        }

        const fmtQty = n => Number.isInteger(n)
            ? String(n)
            : n.toLocaleString('en-US', { maximumFractionDigits: 2 });

        const fmtTotalAmt = amountTotal.toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });

        setText('totParItems', String(rows.length));
        setText('totParQty', fmtQty(qtyTotal));
        setText('totParAmount', fmtTotalAmt);
        setText('barAmount', fmtTotalAmt);

        fitPreview();
    }

    function addItemRow(values = {}) {
        const index = tbody.querySelectorAll('.par-item-row').length;

        const row = document.createElement('div');
        row.className = 'item-row par-item-row';

        row.innerHTML = `
            <input type="number"
                   step="any"
                   min="0"
                   class="par-qty num"
                   placeholder="0"
                   aria-label="Quantity"
                   name="form_data[items][${index}][quantity]">

            <input type="text"
                   class="par-unit"
                   placeholder="Unit"
                   aria-label="Unit"
                   name="form_data[items][${index}][unit]">

            <textarea rows="2"
                      class="par-desc"
                      placeholder="Description"
                      aria-label="Description"
                      name="form_data[items][${index}][description]"></textarea>

            <input type="text"
                   class="par-prop"
                   placeholder="Property no."
                   aria-label="Property number"
                   name="form_data[items][${index}][property_number]">

            <input type="date"
                   class="par-date"
                   aria-label="Date acquired"
                   name="form_data[items][${index}][date_acquired]">

            <input type="number"
                   step="0.01"
                   min="0"
                   class="par-amount num"
                   placeholder="0.00"
                   aria-label="Amount"
                   name="form_data[items][${index}][amount]">

            <div class="par-row-actions">
                <button type="button" class="btn-copy copy-par-row">
                    Add Copy
                </button>

                <button type="button"
                        class="btn-x remove-row"
                        aria-label="Remove line"
                        title="Remove line">
                    &times;
                </button>
            </div>
        `;

        row.querySelector('.par-qty').value = values.quantity ?? '';
        row.querySelector('.par-unit').value = values.unit ?? '';
        row.querySelector('.par-desc').value = values.description ?? '';
        row.querySelector('.par-prop').value = values.property_number ?? '';
        row.querySelector('.par-date').value = values.date_acquired ?? '';
        row.querySelector('.par-amount').value = values.amount ?? '';

        tbody.appendChild(row);

        updateIndexes();
        updatePreview();

        return row;
    }

    addButton.addEventListener('click', function () {
        const row = addItemRow();
        row.querySelector('.par-qty')?.focus();
    });

    tbody.addEventListener('click', function (event) {

        const copyBtn = event.target.closest('.copy-par-row');

        if (copyBtn) {
            const originalRow = copyBtn.closest('.par-item-row');
            if (!originalRow) return;

            const copiedValues = {
                quantity: '1',
                unit: originalRow.querySelector('.par-unit').value,
                description: originalRow.querySelector('.par-desc').value,
                property_number: '',
                date_acquired: originalRow.querySelector('.par-date').value,
                amount: originalRow.querySelector('.par-amount').value
            };

            const newRow = addItemRow(copiedValues);
            newRow.querySelector('.par-prop')?.focus();

            return;
        }

        const btn = event.target.closest('.remove-row');
        if (!btn) return;

        const row = btn.closest('.par-item-row');
        if (!row) return;

        if (tbody.querySelectorAll('.par-item-row').length > 1) {
            row.remove();
        } else {
            row.querySelectorAll('input, textarea').forEach(el => {
                el.value = '';
            });
        }

        updateIndexes();
        updatePreview();
    });

    if (window.ResizeObserver) {
        if (stage) new ResizeObserver(fitPreview).observe(stage);
        if (previewPaper) new ResizeObserver(fitPreview).observe(previewPaper);
    }

    window.addEventListener('resize', fitPreview);

    form.addEventListener('input', updatePreview);
    form.addEventListener('change', updatePreview);

    form.addEventListener('submit', function () {
        updateIndexes();
        updatePreview();
    });

    updateIndexes();
    updatePreview();
});
</script>

@endsection
