@extends('layouts.app')
@section('title', 'Inspection and Acceptance Report')
@section('content')

@php
    $isUpdate = isset($iar) && $iar !== null;

    $formData = old('form_data', $formData ?? []);

    if (!is_array($formData)) {
        $formData = [];
    }

    $formData = array_merge([
        'entity_name' => 'PAGASA',
        'letterhead' => "Republic of the Philippines\nDEPARTMENT OF SCIENCE AND TECHNOLOGY\nPhilippine Atmospheric, Geophysical and Astronomical Services Administration (PAGASA)",
        'appendix_label' => 'Appendix 62',
        'fund_cluster' => '',
        'form_reference' => '2026-310',
        'iar_no' => '',
        'iar_date' => now()->format('Y-m-d'),
        'supplier' => '',
        'po_no' => '',
        'po_date' => '',
        'requisitioning_office' => '',
        'responsibility_center_code' => '',
        'invoice_no' => '',
        'invoice_date' => '',
        'items' => [],
        'date_inspected' => '',
        'inspection_result' => false,
        'inspection_officers' => [''],
        'inspection_title' => 'Chairperson, Inspection Committee',
        'date_received' => '',
        'delivery_status' => 'Complete',
        'quantity_received' => '',
        'supply_property_custodian' => 'RONLAD REY MORAÑO',
        'custodian_title' => 'Chief, Property Unit',
    ], $formData);

    // IAR No.: puwedeng i-type/i-edit. Auto-fill lang kapag wala pa.
    $usedIar = \App\Support\IarNumber::used($delivery->id);
    $nextIar = \App\Support\IarNumber::next($delivery->id);
    $currentIar = \App\Support\IarNumber::normalize($iar?->document_number);

    $formData['iar_no'] = old('form_data.iar_no', $currentIar ?: $nextIar);
    $formData['iar_date'] = old('form_data.iar_date',
        $iar?->document_date?->format('Y-m-d')
            ?? $delivery->iar_date?->format('Y-m-d')
            ?? now()->format('Y-m-d'));

    if (!is_array($formData['items'])) {
        $formData['items'] = [];
    }

    if (!is_array($formData['inspection_officers'])) {
        $formData['inspection_officers'] = [];
    }

    if (empty($formData['items'])) {
        $formData['items'] = [[
            'stock_property_no' => '',
            'description' => '',
            'unit' => '',
            'quantity' => '',
        ]];
    }

    if (empty($formData['inspection_officers'])) {
        $formData['inspection_officers'] = [''];
    }

    // Display formatting only. Does not modify the saved database values.
    $formatQuantity = function ($value) {
        if ($value === null || trim((string) $value) === '') {
            return '';
        }

        $value = trim((string) $value);

        if (!is_numeric($value)) {
            return $value;
        }

        $formatted = number_format((float) $value, 10, '.', '');

        return rtrim(rtrim($formatted, '0'), '.');
    };

    $formAction = $isUpdate
        ? route('deliveries.iars.update', [$delivery->id, $iar->id])
        : route('deliveries.iars.store', $delivery->id);

    $pagasaLogo = asset('images/' . rawurlencode('(PAGASA)_logo.png'));
    $bagongPilipinasLogo = asset('images/' . rawurlencode('Bagong Pilipinas (LOGO).png'));
@endphp

<div class="iar-page">

    <div class="iar-head">
        <div>
            <h1>{{ $isUpdate ? 'Edit inspection and acceptance report' : 'New inspection and acceptance report' }}</h1>
            <p>Fill in the form on the left. The IAR preview on the right updates as you type.</p>
        </div>

        <a href="{{ route('deliveries.show', $delivery->id) }}" class="btn btn-ghost">
            Back to delivery
        </a>
    </div>

    @if ($errors->any())
        <div class="iar-alert" role="alert">
            <strong>Please fix the following:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form id="iarForm" action="{{ $formAction }}" method="POST">
        @csrf

        @if ($isUpdate)
            @method('PUT')
        @endif

        <div class="iar-layout">

            {{-- ============ FORM ============ --}}
            <div class="iar-panel iar-main">

                {{-- 1. GENERAL INFORMATION --}}
                <section class="iar-sec">
                    <div class="iar-sec-head">
                        <div>
                            <h2>1. General information</h2>
                            <p>Header details, fund cluster, appendix, and IAR reference.</p>
                        </div>
                    </div>

                    <div class="g2">
                        <div class="fg">
                            <label for="entity_name">Entity name</label>
                            <input type="text"
                                   name="form_data[entity_name]"
                                   id="entity_name"
                                   value="{{ $formData['entity_name'] }}">
                        </div>

                        <div class="fg">
                            <label for="fund_cluster">Fund cluster</label>
                            <input type="text"
                                   name="form_data[fund_cluster]"
                                   id="fund_cluster"
                                   value="{{ $formData['fund_cluster'] }}">
                        </div>

                        <div class="fg">
                            <label for="appendix_label">Appendix label</label>
                            <input type="text"
                                   name="form_data[appendix_label]"
                                   id="appendix_label"
                                   value="{{ $formData['appendix_label'] }}">
                        </div>

                        <div class="fg">
                            <label for="form_reference">Bottom reference code</label>
                            <input type="text"
                                   name="form_data[form_reference]"
                                   id="form_reference"
                                   value="{{ $formData['form_reference'] }}">
                        </div>

                        <div class="fg full">
                            <label for="letterhead">Letterhead</label>
                            <textarea name="form_data[letterhead]"
                                      id="letterhead"
                                      rows="3">{{ $formData['letterhead'] }}</textarea>
                            <small>One line per row.</small>
                        </div>

                        <div class="fg">
                            <label for="iar_no">IAR number *</label>
                            <input type="text"
                                   name="form_data[iar_no]"
                                   id="iar_no"
                                   value="{{ $formData['iar_no'] }}"
                                   placeholder="{{ $nextIar }}"
                                   maxlength="20"
                                   autocomplete="off"
                                   required>
                            <input type="hidden" name="iar_no_suggested" value="{{ $nextIar }}">
                            <small id="iar_no_msg" style="display:none;color:#b42318"></small>
                            <small>Next available: <b>{{ $nextIar }}</b></small>

                            <details style="font-size:12.5px;border:1px solid #e2e8f0;border-radius:10px;padding:8px 12px">
                                <summary style="cursor:pointer;font-weight:600">Already registered ({{ $usedIar->count() }})</summary>
                                <div style="max-height:150px;overflow-y:auto;margin-top:6px">
                                    @forelse($usedIar as $number => $info)
                                        <div style="padding:4px 0;border-bottom:1px dashed #eef2f7">
                                            <b>{{ $number }}</b> · {{ $info }}
                                        </div>
                                    @empty
                                        <div>None yet.</div>
                                    @endforelse
                                </div>
                            </details>
                        </div>

                        <div class="fg">
                            <label for="iar_date">IAR date *</label>
                            <input type="date"
                                   name="form_data[iar_date]"
                                   id="iar_date"
                                   value="{{ $formData['iar_date'] }}"
                                   required>
                        </div>
                    </div>
                </section>

                {{-- 2. PROCUREMENT INFORMATION --}}
                <section class="iar-sec">
                    <div class="iar-sec-head">
                        <div>
                            <h2>2. Procurement information</h2>
                            <p>Supplier, purchase order, invoice, and office details.</p>
                        </div>
                    </div>

                    <div class="g2">
                        <div class="fg">
                            <label for="supplier">Supplier</label>
                            <input type="text"
                                   name="form_data[supplier]"
                                   id="supplier"
                                   value="{{ $formData['supplier'] }}">
                        </div>

                        <div class="fg">
                            <label for="invoice_no">Invoice number</label>
                            <input type="text"
                                   name="form_data[invoice_no]"
                                   id="invoice_no"
                                   value="{{ $formData['invoice_no'] }}">
                        </div>

                        <div class="fg">
                            <label for="po_no">Purchase order number</label>
                            <input type="text"
                                   name="form_data[po_no]"
                                   id="po_no"
                                   value="{{ $formData['po_no'] }}">
                        </div>

                        <div class="fg">
                            <label for="po_date">Purchase order date</label>
                            <input type="date"
                                   name="form_data[po_date]"
                                   id="po_date"
                                   value="{{ $formData['po_date'] }}">
                        </div>

                        <div class="fg">
                            <label for="requisitioning_office">Requisition office / dept</label>
                            <input type="text"
                                   name="form_data[requisitioning_office]"
                                   id="requisitioning_office"
                                   value="{{ $formData['requisitioning_office'] }}">
                        </div>

                        <div class="fg">
                            <label for="invoice_date">Invoice date</label>
                            <input type="date"
                                   name="form_data[invoice_date]"
                                   id="invoice_date"
                                   value="{{ $formData['invoice_date'] }}">
                        </div>

                        <div class="fg full">
                            <label for="responsibility_center_code">Responsibility center code</label>
                            <input type="text"
                                   name="form_data[responsibility_center_code]"
                                   id="responsibility_center_code"
                                   value="{{ $formData['responsibility_center_code'] }}">
                        </div>
                    </div>
                </section>

                {{-- 3. ITEMS DELIVERED --}}
                <section class="iar-sec">
                    <div class="iar-sec-head">
                        <div>
                            <h2>3. Items delivered</h2>
                            <p>One line per delivered item. Use Enter in description for new lines.</p>
                        </div>

                        <button type="button" class="btn btn-soft" id="addItem">
                            Add line
                        </button>
                    </div>

                    <div class="items-wrap">
                        <div class="item-head" aria-hidden="true">
                            <span>Stock/Property no.</span>
                            <span>Description</span>
                            <span>Unit</span>
                            <span class="r">Quantity</span>
                            <span></span>
                        </div>

                        <div class="items-list" id="iarItems">
                            @foreach ($formData['items'] as $index => $item)
                                <div class="item-row">
                                    <input type="text"
                                           class="iar-stock"
                                           placeholder="Stock/Property no."
                                           aria-label="Stock or property number"
                                           name="form_data[items][{{ $index }}][stock_property_no]"
                                           value="{{ $item['stock_property_no'] ?? '' }}">

                                    <textarea class="iar-desc"
                                              rows="2"
                                              placeholder="Description (first line bolded)"
                                              aria-label="Description"
                                              name="form_data[items][{{ $index }}][description]">{{ $item['description'] ?? '' }}</textarea>

                                    <input type="text"
                                           class="iar-unit"
                                           placeholder="Unit"
                                           aria-label="Unit"
                                           name="form_data[items][{{ $index }}][unit]"
                                           value="{{ $item['unit'] ?? '' }}">

                                    <input type="text"
                                           class="iar-qty num"
                                           placeholder="0"
                                           aria-label="Quantity"
                                           name="form_data[items][{{ $index }}][quantity]"
                                           value="{{ $formatQuantity($item['quantity'] ?? '') }}">

                                    <button type="button"
                                            class="btn-x remove-item"
                                            aria-label="Remove line"
                                            title="Remove line">&times;</button>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="totals">
                        <span>Items <b id="totIarItems">1</b></span>
                        <span>Total qty <b id="totIarQty">0</b></span>
                    </div>
                </section>

                {{-- 4. INSPECTION & 5. ACCEPTANCE --}}
                <section class="iar-sec">
                    <div class="iar-sec-head">
                        <div>
                            <h2>4 &amp; 5. Inspection and acceptance</h2>
                            <p>Inspection details, delivery status, and signatories.</p>
                        </div>
                    </div>

                    <div class="sign">
                        <h3>Inspection</h3>
                        <div class="g2">
                            <div class="fg">
                                <label for="date_inspected">Date inspected</label>
                                <input type="date"
                                       name="form_data[date_inspected]"
                                       id="date_inspected"
                                       value="{{ $formData['date_inspected'] }}">
                            </div>

                            <div class="fg">
                                <label for="inspection_officer">Inspection officer name</label>
                                <input type="text"
                                       name="form_data[inspection_officers][0]"
                                       id="inspection_officer"
                                       value="{{ $formData['inspection_officers'][0] ?? '' }}">
                            </div>

                            <div class="fg full">
                                <label for="inspection_title">Inspection officer designation</label>
                                <input type="text"
                                       name="form_data[inspection_title]"
                                       id="inspection_title"
                                       value="{{ $formData['inspection_title'] }}">
                            </div>

                            <div class="fg full">
                                <label class="choice">
                                    <input type="hidden" name="form_data[inspection_result]" value="0">
                                    <input type="checkbox"
                                           name="form_data[inspection_result]"
                                           id="inspection_result"
                                           value="1"
                                           {{ filter_var($formData['inspection_result'], FILTER_VALIDATE_BOOLEAN) ? 'checked' : '' }}>
                                    <span>Inspected, verified and found in order as to quantity and specification</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="sign">
                        <h3>Acceptance</h3>
                        <div class="g2">
                            <div class="fg">
                                <label for="date_received">Date received</label>
                                <input type="date"
                                       name="form_data[date_received]"
                                       id="date_received"
                                       value="{{ $formData['date_received'] }}">
                            </div>

                            <div class="fg">
                                <label for="delivery_status">Delivery status</label>
                                <select name="form_data[delivery_status]" id="delivery_status">
                                    <option value="Complete" {{ $formData['delivery_status'] === 'Complete' ? 'selected' : '' }}>Complete</option>
                                    <option value="Partial" {{ $formData['delivery_status'] === 'Partial' ? 'selected' : '' }}>Partial</option>
                                </select>
                            </div>

                            <div class="fg full"
                                 id="quantityReceivedWrapper"
                                 @if($formData['delivery_status'] !== 'Partial') hidden @endif>
                                <label for="quantity_received">Quantity received (if partial)</label>
                                <input type="text"
                                       name="form_data[quantity_received]"
                                       id="quantity_received"
                                       value="{{ $formatQuantity($formData['quantity_received']) }}">
                            </div>

                            <div class="fg">
                                <label for="supply_property_custodian">Supply and/or property custodian name</label>
                                <input type="text"
                                       name="form_data[supply_property_custodian]"
                                       id="supply_property_custodian"
                                       value="{{ $formData['supply_property_custodian'] }}">
                            </div>

                            <div class="fg">
                                <label for="custodian_title">Custodian designation</label>
                                <input type="text"
                                       name="form_data[custodian_title]"
                                       id="custodian_title"
                                       value="{{ $formData['custodian_title'] }}">
                            </div>
                        </div>
                    </div>
                </section>

            </div>

            {{-- ============ LIVE PREVIEW ============ --}}
            <aside class="iar-aside" aria-label="Live preview">
                <div class="iar-panel iar-preview-panel">
                    <div class="iar-preview-title">Live preview (Appendix 62)</div>

                    <div class="iar-stage" id="iarStage">
                        <div class="iar-scaler" id="iarScaler">
                            <div class="iar-preview" id="iarPreview">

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

                                <div class="preview-title">INSPECTION AND ACCEPTANCE REPORT</div>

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

                                <div class="preview-info-grid">
                                    <div class="preview-info-col">
                                        <div class="preview-info-line">
                                            <span class="lbl">Supplier:</span>
                                            <span class="val" id="previewSupplier"></span>
                                        </div>
                                        <div class="preview-info-line">
                                            <span class="lbl">PO No./Date:</span>
                                            <span class="val" id="previewPoCombined"></span>
                                        </div>
                                        <div class="preview-info-line">
                                            <span class="lbl">Requisition Office/Dept:</span>
                                            <span class="val" id="previewOffice"></span>
                                        </div>
                                        <div class="preview-info-line">
                                            <span class="lbl">Responsibility Center Code:</span>
                                            <span class="val" id="previewResponsibility"></span>
                                        </div>
                                    </div>

                                    <div class="preview-info-col">
                                        <div class="preview-info-line">
                                            <span class="lbl">IAR No.:</span>
                                            <span class="val" id="previewIarNo"></span>
                                        </div>
                                        <div class="preview-info-line">
                                            <span class="lbl">Date:</span>
                                            <span class="val" id="previewIarDate"></span>
                                        </div>
                                        <div class="preview-info-line">
                                            <span class="lbl">Invoice No.:</span>
                                            <span class="val" id="previewInvoice"></span>
                                        </div>
                                        <div class="preview-info-line">
                                            <span class="lbl">Date:</span>
                                            <span class="val" id="previewInvoiceDate"></span>
                                        </div>
                                    </div>
                                </div>

                                <table class="preview-items-table">
                                    <thead>
                                        <tr>
                                            <th>Stock/Property<br>No.</th>
                                            <th>Description</th>
                                            <th>Unit</th>
                                            <th>Quantity</th>
                                        </tr>
                                    </thead>
                                    <tbody id="previewItems"></tbody>
                                </table>

                                <div class="preview-ia-header">
                                    <div>INSPECTION</div>
                                    <div>ACCEPTANCE</div>
                                </div>

                                <div class="preview-ia-body">
                                    <div class="preview-ia-col">
                                        <div>
                                            <div class="preview-date-line">
                                                <strong>Date Inspected:</strong>
                                                <span class="fill-line" id="previewDateInspected"></span>
                                            </div>

                                            <div class="preview-check-item">
                                                <span id="previewInspectionBox">☐</span>
                                                <span>Inspected, verified and found in order as to quantity and specification</span>
                                            </div>
                                        </div>

                                        <div class="preview-signatory-box">
                                            <div class="preview-sig-line"></div>
                                            <div class="preview-sig-name" id="previewOfficerName"></div>
                                            <div class="preview-sig-title" id="previewOfficerTitle"></div>
                                        </div>
                                    </div>

                                    <div class="preview-ia-col">
                                        <div>
                                            <div class="preview-date-line">
                                                <strong>Date Received:</strong>
                                                <span class="fill-line" id="previewDateReceived"></span>
                                            </div>

                                            <div class="preview-check-item">
                                                <span id="previewCompleteBox">☐</span>
                                                <span>Complete</span>
                                            </div>

                                            <div class="preview-check-item">
                                                <span id="previewPartialBox">☐</span>
                                                <span>
                                                    Partial (Pls. Specify Quantity)
                                                    <span id="previewPartialQtyText"></span>
                                                </span>
                                            </div>
                                        </div>

                                        <div class="preview-signatory-box">
                                            <div class="preview-sig-line"></div>
                                            <div class="preview-sig-name" id="previewCustodianName"></div>
                                            <div class="preview-sig-title" id="previewCustodianTitle"></div>
                                        </div>
                                    </div>
                                </div>

                                <div class="preview-ref-code" id="previewReference"></div>

                            </div>
                        </div>
                    </div>
                </div>
            </aside>

        </div>

        {{-- ============ STICKY ACTION BAR ============ --}}
        <div class="iar-actions">
            <div class="sum">
                <span>Items <b id="barIarItems">1</b></span>
                <span class="sep">&bull;</span>
                <span>Total qty <b id="barIarQty">0</b></span>
            </div>

            <a href="{{ route('deliveries.show', $delivery->id) }}" class="btn btn-ghost">
                Cancel
            </a>

            <button type="submit" name="action" value="save" class="btn btn-primary">
                {{ $isUpdate ? 'Update IAR' : 'Save IAR' }}
            </button>

            <button type="submit" name="action" value="save_and_print" class="btn btn-print">
                {{ $isUpdate ? 'Print IAR' : 'Save & Print' }}
            </button>
        </div>

    </form>
</div>

<style>
.iar-page {
    --ink: #16233a; --muted: #5f6f86; --rule: #d9e0ea; --soft: #f1f4f8;
    --brand: #0a2540; --accent: #1f6fb5; --ok: #15803d; --danger: #b42318;
    --sticky-top: 12px;
    max-width: 1480px; margin: 0 auto; padding: 20px 16px 0; color: var(--ink);
}
.iar-page *, .iar-page *::before, .iar-page *::after { box-sizing: border-box; }
.iar-page [hidden] { display: none !important; }

/* header */
.iar-head { display: flex; justify-content: space-between; align-items: flex-end; gap: 16px; margin-bottom: 16px; }
.iar-head h1 { margin: 0; font-size: 22px; font-weight: 700; color: var(--brand); }
.iar-head p { margin: 4px 0 0; font-size: 13px; color: var(--muted); }
.iar-alert { padding: 12px 16px; margin-bottom: 16px; border: 1px solid #fecaca; background: #fff1f2; color: #991b1b; border-radius: 8px; font-size: 13px; }
.iar-alert ul { margin: 6px 0 0; padding-left: 20px; }

/* split layout */
.iar-layout { display: grid; grid-template-columns: minmax(0, 1.05fr) minmax(0, 1fr); gap: 20px; align-items: start; }
.iar-panel { background: #fff; border: 1px solid var(--rule); border-radius: 8px; }
.iar-aside { position: sticky; top: var(--sticky-top); }

.iar-sec { padding: 22px 24px; border-bottom: 1px solid var(--rule); }
.iar-sec:last-child { border-bottom: 0; }
.iar-sec-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; margin-bottom: 14px; }
.iar-sec h2 { margin: 0; font-size: 16px; font-weight: 700; color: var(--brand); }
.iar-sec-head p { margin: 3px 0 0; font-size: 12.5px; color: var(--muted); }

/* fields */
.g2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
.fg { display: flex; flex-direction: column; gap: 5px; min-width: 0; }
.fg.full { grid-column: 1 / -1; }
.fg label { font-size: 12.5px; font-weight: 600; color: #3b4a60; }
.fg small { font-size: 11.5px; color: var(--muted); }

.iar-page input:not([type=radio]):not([type=checkbox]),
.iar-page textarea,
.iar-page select {
    width: 100%; min-height: 38px; padding: 8px 10px; font: inherit; font-size: 13px; color: var(--ink);
    background: #fff; border: 1px solid #cbd5e1; border-radius: 6px; outline: none;
}
.iar-page textarea { resize: vertical; }
.iar-page input:focus, .iar-page textarea:focus, .iar-page select:focus {
    border-color: var(--accent); box-shadow: 0 0 0 3px rgba(31, 111, 181, .16);
}
.num { text-align: right; font-variant-numeric: tabular-nums; }

/* read-only (auto-generated) fields */
.iar-page input[readonly] { background: #eef2f7; color: #475569; cursor: not-allowed; }

.choice { display: inline-flex; align-items: flex-start; gap: 8px; font-size: 13px; color: #3b4a60; cursor: pointer; line-height: 1.45; }
.choice input { accent-color: var(--brand); width: 16px; height: 16px; margin-top: 2px; flex-shrink: 0; }

/* signatories / subsections */
.sign { padding: 16px 0 0; margin-top: 16px; border-top: 1px dashed var(--rule); }
.sign:first-of-type { border-top: 0; margin-top: 0; padding-top: 0; }
.sign h3 { margin: 0 0 12px; font-size: 13.5px; font-weight: 700; color: var(--brand); }

/* line items */
.items-wrap { display: grid; gap: 8px; }
.items-list { display: grid; gap: 8px; }
.item-head, .item-row {
    display: grid;
    grid-template-columns: minmax(0, 1.15fr) minmax(0, 2.3fr) minmax(0, .8fr) minmax(0, .85fr) 34px;
    gap: 8px;
    align-items: start;
}
.item-head { font-size: 11.5px; font-weight: 600; color: var(--muted); padding: 0 2px; }
.item-head .r { text-align: right; }
.item-row { padding: 8px; background: var(--soft); border-radius: 6px; }
.item-row input, .item-row textarea { font-size: 12px; padding: 7px 8px; }
.item-row textarea { min-height: 42px; }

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
.iar-actions {
    position: sticky; bottom: 0; z-index: 10; display: flex; align-items: center; flex-wrap: wrap; gap: 10px;
    margin: 20px -16px 0; padding: 12px 16px; background: rgba(255, 255, 255, .97); border-top: 1px solid var(--rule);
}
.iar-actions .sum { margin-right: auto; display: flex; align-items: center; gap: 10px; font-size: 13px; color: var(--muted); }
.iar-actions .sum b { margin-left: 4px; font-size: 14px; color: var(--brand); font-variant-numeric: tabular-nums; }
.iar-actions .sep { color: #cbd5e1; }

/* preview frame + auto-scaler */
.iar-preview-panel { padding: 12px; background: #dfe5ee; border-color: #cfd8e4; }
.iar-preview-title { margin: 0 2px 10px; font-size: 13px; font-weight: 700; color: #3b4a60; }
.iar-stage { width: 100%; position: relative; overflow: hidden; }
.iar-scaler { transform-origin: top left; }

/* ---------- APPENDIX 62 LIVE PREVIEW ---------- */
.iar-preview {
    background: #fff;
    width: 8.27in;
    min-height: 11.69in;
    padding: 0.45in 0.5in 0.4in;
    box-shadow: 0 3px 12px rgba(0, 0, 0, .15);
    font-family: Arial, Helvetica, sans-serif;
    color: #111;
    font-size: 10.5px;
    line-height: 1.3;
    box-sizing: border-box;
    overflow: hidden;
}
.iar-preview * { box-sizing: border-box; font-family: Arial, Helvetica, sans-serif; letter-spacing: normal; text-transform: none; }

.iar-preview .preview-header-top { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; }
.iar-preview .preview-left-logo { width: 74px; height: 66px; display: flex; align-items: center; justify-content: center; flex: none; }
.iar-preview .preview-left-logo img { max-width: 100%; max-height: 100%; object-fit: contain; display: block; }
.iar-preview .preview-letterhead { flex: 1; text-align: center; font-size: 10.5px; line-height: 1.28; padding-top: 2px; }
.iar-preview .preview-letterhead .bold { font-weight: 700; }
.iar-preview .preview-right-block { width: 96px; display: flex; flex-direction: column; align-items: center; flex: none; }
.iar-preview .preview-appendix { font-size: 10px; font-weight: 700; font-style: italic; margin-bottom: 2px; align-self: flex-end; }
.iar-preview .preview-right-logo { width: 74px; height: 54px; display: flex; align-items: center; justify-content: center; }
.iar-preview .preview-right-logo img { max-width: 100%; max-height: 100%; object-fit: contain; display: block; }

.iar-preview .preview-title { text-align: center; font-size: 13.5px; font-weight: 700; margin: 8px 0 10px; letter-spacing: 0.4px; }

.iar-preview .preview-entity-row { display: flex; justify-content: space-between; gap: 20px; font-size: 10.5px; margin-bottom: 6px; }
.iar-preview .preview-entity-left { flex: 1.2; display: flex; align-items: baseline; gap: 4px; }
.iar-preview .preview-entity-right { flex: 0.8; display: flex; align-items: baseline; gap: 4px; }
.iar-preview .preview-underline { border-bottom: 1px solid #111; min-height: 14px; padding: 0 4px; display: inline-block; flex: 1; }

.iar-preview .preview-info-grid { display: grid; grid-template-columns: 1.15fr 0.85fr; border: 1.2px solid #111; border-bottom: none; }
.iar-preview .preview-info-col { padding: 4px 6px; }
.iar-preview .preview-info-col:first-child { border-right: 1.2px solid #111; }
.iar-preview .preview-info-line { display: flex; align-items: baseline; gap: 4px; min-height: 17px; margin-bottom: 2px; }
.iar-preview .preview-info-line:last-child { margin-bottom: 0; }
.iar-preview .preview-info-line .lbl { font-weight: 700; white-space: nowrap; }
.iar-preview .preview-info-line .val { border-bottom: 1px solid #111; flex: 1; min-height: 14px; padding: 0 4px; }

.iar-preview .preview-items-table {
    width: 100% !important; max-width: 100% !important; min-width: 0 !important;
    table-layout: fixed !important; border-collapse: collapse; border: 1.2px solid #111;
}
.iar-preview .preview-items-table th,
.iar-preview .preview-items-table td {
    border: 1px solid #111; padding: 3px 6px; height: 19px; vertical-align: top;
    overflow-wrap: break-word; word-wrap: break-word;
}
.iar-preview .preview-items-table th { text-align: center; font-weight: 700; font-size: 10.5px; }
.iar-preview .preview-items-table th:nth-child(1),
.iar-preview .preview-items-table td:nth-child(1) { width: 17%; }
.iar-preview .preview-items-table th:nth-child(2),
.iar-preview .preview-items-table td:nth-child(2) { width: 55%; }
.iar-preview .preview-items-table th:nth-child(3),
.iar-preview .preview-items-table td:nth-child(3) { width: 13%; }
.iar-preview .preview-items-table th:nth-child(4),
.iar-preview .preview-items-table td:nth-child(4) { width: 15%; }
.iar-preview .preview-items-table td:nth-child(1),
.iar-preview .preview-items-table td:nth-child(3) { text-align: center; }
.iar-preview .preview-items-table td:nth-child(4) { text-align: right; }

.iar-preview .preview-ia-header {
    display: grid; grid-template-columns: 1fr 1fr;
    border-left: 1.2px solid #111; border-right: 1.2px solid #111; border-bottom: 1.2px solid #111;
    font-weight: 700; text-align: center;
}
.iar-preview .preview-ia-header > div { padding: 4px 6px; }
.iar-preview .preview-ia-header > div:first-child { border-right: 1.2px solid #111; }

.iar-preview .preview-ia-body {
    display: grid; grid-template-columns: 1fr 1fr;
    border-left: 1.2px solid #111; border-right: 1.2px solid #111; border-bottom: 1.2px solid #111;
}
.iar-preview .preview-ia-col { padding: 8px 10px 10px; display: flex; flex-direction: column; justify-content: space-between; min-height: 175px; }
.iar-preview .preview-ia-col:first-child { border-right: 1.2px solid #111; }

.iar-preview .preview-date-line { display: flex; align-items: baseline; gap: 6px; margin-bottom: 8px; }
.iar-preview .preview-date-line .fill-line { border-bottom: 1px solid #111; min-width: 110px; padding: 0 4px; min-height: 14px; }

.iar-preview .preview-check-item { display: flex; align-items: flex-start; gap: 5px; margin-bottom: 5px; }

.iar-preview .preview-signatory-box { margin-top: 28px; text-align: center; }
.iar-preview .preview-sig-line { border-bottom: 1px solid #111; width: 78%; margin: 0 auto 3px; height: 16px; }
.iar-preview .preview-sig-name { font-weight: 700; text-transform: uppercase !important; }
.iar-preview .preview-sig-title { font-size: 10px; }

.iar-preview .preview-ref-code { text-align: right; font-size: 9.5px; margin-top: 4px; color: #111; }

/* responsive */
@media (max-width: 1180px) {
    .iar-layout { grid-template-columns: 1fr; }
    .iar-aside { position: static; }
}
@media (max-width: 920px) {
    .item-head { display: none; }
    .item-row { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .item-row .iar-desc { grid-column: 1 / -1; }
    .btn-x { justify-self: end; }
}
@media (max-width: 720px) {
    .iar-head { flex-direction: column; align-items: flex-start; }
    .iar-sec { padding: 18px 16px; }
    .g2 { grid-template-columns: 1fr; }
    .fg.full { grid-column: auto; }
    .iar-actions { justify-content: stretch; }
    .iar-actions .sum { width: 100%; margin-right: 0; }
    .iar-actions .btn { flex: 1; }
}
@media (prefers-reduced-motion: no-preference) {
    .iar-page input, .iar-page textarea, .iar-page select, .btn { transition: border-color .12s, box-shadow .12s, background-color .12s; }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const form = document.getElementById('iarForm');
    const itemsContainer = document.getElementById('iarItems');
    const stage = document.getElementById('iarStage');
    const scaler = document.getElementById('iarScaler');
    const sheet = document.getElementById('iarPreview');

    if (!form || !itemsContainer) return;

    function getValue(id) {
        const element = document.getElementById(id);
        return element ? element.value : '';
    }

    function setText(id, text) {
        const element = document.getElementById(id);
        if (element) {
            element.textContent = text || '';
        }
    }

    // Remove unnecessary trailing zeros without changing meaningful decimals.
    function formatQuantity(value) {
        const raw = String(value ?? '').trim();

        if (raw === '') return '';

        const number = Number(raw.replace(/,/g, ''));

        if (!Number.isFinite(number)) {
            return raw;
        }

        return String(Number(number.toFixed(10)));
    }

    function formatLongDate(value) {
        if (!value) return '';
        const parts = value.split('-');
        if (parts.length !== 3) return value;

        const months = [
            'January', 'February', 'March', 'April',
            'May', 'June', 'July', 'August',
            'September', 'October', 'November', 'December'
        ];

        const month = Number(parts[1]);
        if (month < 1 || month > 12) return value;

        return String(Number(parts[2])).padStart(2, '0') + ' ' + months[month - 1] + ' ' + parts[0];
    }

    function formatSlashDate(value) {
        if (!value) return '';
        const parts = value.split('-');
        if (parts.length !== 3) return value;
        return parts[1] + '/' + parts[2] + '/' + parts[0];
    }

    function updateItemNames() {
        itemsContainer.querySelectorAll('.item-row').forEach(function (row, index) {
            const stockInput = row.querySelector('.iar-stock');
            const descTextarea = row.querySelector('.iar-desc');
            const unitInput = row.querySelector('.iar-unit');
            const qtyInput = row.querySelector('.iar-qty');

            if (stockInput) stockInput.name = `form_data[items][${index}][stock_property_no]`;
            if (descTextarea) descTextarea.name = `form_data[items][${index}][description]`;
            if (unitInput) unitInput.name = `form_data[items][${index}][unit]`;
            if (qtyInput) qtyInput.name = `form_data[items][${index}][quantity]`;
        });
    }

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

        const headerLines = getValue('letterhead').split('\n');
        const letterheadEl = document.getElementById('previewLetterhead');
        if (letterheadEl) {
            letterheadEl.replaceChildren();
            headerLines.forEach(function (line, idx) {
                if (line.trim() !== '') {
                    const div = document.createElement('div');
                    if (idx === 1) div.className = 'bold';
                    div.textContent = line.trim();
                    letterheadEl.appendChild(div);
                }
            });
        }

        setText('previewAppendix', getValue('appendix_label'));
        setText('previewEntity', getValue('entity_name'));
        setText('previewFund', getValue('fund_cluster'));
        setText('previewReference', getValue('form_reference'));

        setText('previewSupplier', getValue('supplier'));
        const poNo = getValue('po_no').trim();
        const poDate = getValue('po_date').trim();
        let poCombined = poNo;
        if (poNo && poDate) {
            poCombined = poNo + ' / ' + poDate;
        } else if (poDate) {
            poCombined = poDate;
        }
        setText('previewPoCombined', poCombined);

        setText('previewOffice', getValue('requisitioning_office'));
        setText('previewResponsibility', getValue('responsibility_center_code'));

        setText('previewIarNo', getValue('iar_no'));
        setText('previewIarDate', formatSlashDate(getValue('iar_date')));
        setText('previewInvoice', getValue('invoice_no'));
        setText('previewInvoiceDate', formatLongDate(getValue('invoice_date')));

        setText('previewDateInspected', formatLongDate(getValue('date_inspected')));
        setText('previewDateReceived', formatSlashDate(getValue('date_received')));

        const resultChecked = !!document.getElementById('inspection_result')?.checked;
        setText('previewInspectionBox', resultChecked ? '☑' : '☐');

        const status = getValue('delivery_status');
        const partial = status === 'Partial';
        const qtyReceived = formatQuantity(getValue('quantity_received'));

        setText('previewCompleteBox', !partial ? '☑' : '☐');
        setText('previewPartialBox', partial ? '☑' : '☐');
        setText('previewPartialQtyText', partial && qtyReceived ? ' — ' + qtyReceived : '');

        const qtyReceivedWrap = document.getElementById('quantityReceivedWrapper');
        if (qtyReceivedWrap) {
            qtyReceivedWrap.hidden = !partial;
        }

        setText('previewOfficerName', getValue('inspection_officer'));
        setText('previewOfficerTitle', getValue('inspection_title'));
        setText('previewCustodianName', getValue('supply_property_custodian'));
        setText('previewCustodianTitle', getValue('custodian_title'));

        const previewItems = document.getElementById('previewItems');
        if (!previewItems) return;
        previewItems.replaceChildren();

        const rows = itemsContainer.querySelectorAll('.item-row');
        let renderedRowCount = 0;
        let qtyTotal = 0;

        rows.forEach(function (row) {
            const stockVal = (row.querySelector('.iar-stock')?.value || '').trim();
            const descRaw = row.querySelector('.iar-desc')?.value || '';
            const unitVal = (row.querySelector('.iar-unit')?.value || '').trim();
            const rawQtyVal = (row.querySelector('.iar-qty')?.value || '').trim();
            const qtyVal = formatQuantity(rawQtyVal);

            const qNum = Number(rawQtyVal.replace(/,/g, ''));
            if (rawQtyVal !== '' && Number.isFinite(qNum)) {
                qtyTotal += qNum;
            }

            const descLines = descRaw.split('\n');
            const firstLine = (descLines[0] || '').trim();
            const extraLines = descLines.slice(1).filter(l => l.trim() !== '');

            if (stockVal || firstLine || unitVal || rawQtyVal || extraLines.length > 0) {
                const tr = document.createElement('tr');

                const td1 = document.createElement('td');
                td1.textContent = stockVal;

                const td2 = document.createElement('td');
                const firstDiv = document.createElement('div');
                firstDiv.style.fontWeight = '700';
                firstDiv.textContent = firstLine;
                td2.appendChild(firstDiv);

                extraLines.forEach(function (line) {
                    const lineDiv = document.createElement('div');
                    lineDiv.textContent = line.trim();
                    td2.appendChild(lineDiv);
                });

                const td3 = document.createElement('td');
                td3.textContent = unitVal;

                const td4 = document.createElement('td');
                td4.textContent = qtyVal;

                tr.append(td1, td2, td3, td4);
                previewItems.appendChild(tr);
                renderedRowCount++;
            }
        });

        const minTotalRows = 16;
        const blankRowsNeeded = Math.max(2, minTotalRows - renderedRowCount);

        for (let i = 0; i < blankRowsNeeded; i++) {
            const emptyTr = document.createElement('tr');
            for (let c = 0; c < 4; c++) {
                const emptyTd = document.createElement('td');
                emptyTd.innerHTML = '&nbsp;';
                emptyTr.appendChild(emptyTd);
            }
            previewItems.appendChild(emptyTr);
        }

        const fmtQty = n => {
            if (!Number.isFinite(n)) return '0';
            return formatQuantity(n);
        };

        setText('totIarItems', String(rows.length));
        setText('totIarQty', fmtQty(qtyTotal));
        setText('barIarItems', String(rows.length));
        setText('barIarQty', fmtQty(qtyTotal));

        fitPreview();
    }

    document.getElementById('addItem').addEventListener('click', function () {
        const row = document.createElement('div');
        row.className = 'item-row';

        row.innerHTML = `
            <input type="text" class="iar-stock" placeholder="Stock/Property no." aria-label="Stock or property number">
            <textarea class="iar-desc" rows="2" placeholder="Description (first line bolded)" aria-label="Description"></textarea>
            <input type="text" class="iar-unit" placeholder="Unit" aria-label="Unit">
            <input type="text" class="iar-qty num" placeholder="0" aria-label="Quantity">
            <button type="button" class="btn-x remove-item" aria-label="Remove line" title="Remove line">&times;</button>
        `;

        itemsContainer.appendChild(row);
        updateItemNames();
        row.querySelector('input')?.focus();
        updatePreview();
    });

    itemsContainer.addEventListener('click', function (event) {
        const btn = event.target.closest('.remove-item');
        if (!btn) return;
        const row = btn.closest('.item-row');
        if (!row) return;

        if (itemsContainer.querySelectorAll('.item-row').length > 1) {
            row.remove();
        } else {
            row.querySelectorAll('input, textarea').forEach(el => { el.value = ''; });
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

    const iarInput = document.getElementById('iar_no');
    const iarMsg = document.getElementById('iar_no_msg');
    const usedIar = @json($usedIar);

    function checkIar() {
        const v = iarInput.value.trim();
        const m = v.match(/^(\d{2})-(\d{1,6})$/);
        let error = '';

        if (v && !m) {
            error = 'Ang format ay YY-NUMBER, hal. 26-001.';
        } else if (m) {
            const key = m[1] + '-' + String(Number(m[2])).padStart(3, '0');
            if (usedIar[key] !== undefined) {
                error = 'Naka-register na ang ' + key + ' (' + usedIar[key] + ').';
            }
        }

        iarInput.setCustomValidity(error); // haharangin ang pag-save
        iarMsg.textContent = error;
        iarMsg.style.display = error ? 'block' : 'none';
    }

    iarInput.addEventListener('input', checkIar);
    checkIar();

    updateItemNames();
    updatePreview();
});
</script>

@endsection