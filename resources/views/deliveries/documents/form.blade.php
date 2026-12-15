@extends('layouts.app')
@section('title', ($kind === 'R' ? 'Request for Inspection' : 'Notice of Delivery') . ' Form')
@section('content')

@php
    $isRfi = $kind === 'R';

    $pageTitle = $isRfi
        ? 'Request for inspection'
        : 'Notice of delivery';

    $formData = old('form_data', $defaults ?? []);

    if (!is_array($formData)) {
        $formData = [];
    }

    $formData = array_merge($defaults ?? [], $formData);

    $attachments = $formData['att'] ?? [];

    if (!is_array($attachments)) {
        $attachments = [];
    }

    $isUpdate = isset($isEdit) && $isEdit;

    if ($isUpdate) {
        $formAction = $isRfi
            ? route('deliveries.inspection-requests.update', [$delivery->id, $document->id])
            : route('deliveries.notices.update', [$delivery->id, $document->id]);
    } else {
        $formAction = $isRfi
            ? route('deliveries.inspection-requests.store', $delivery->id)
            : route('deliveries.notices.store', $delivery->id);
    }

    $pagasaLogo = asset('images/' . rawurlencode('(PAGASA)_logo.png'));
    $bagongPilipinasLogo = asset('images/' . rawurlencode('Bagong Pilipinas (LOGO).png'));

    $documentDateValue = isset($document) && $isUpdate && $document->document_date
        ? $document->document_date->format('Y-m-d')
        : ($formData['date'] ?? '');
@endphp

<style>
    .document-editor { width: 100%; max-width: 1500px; color: #263445; }

    /* ---------- Page header ---------- */
    .editor-header { display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 16px; margin-bottom: 20px; }
    .editor-header h1 { font-size: clamp(22px, 2.6vw, 28px); font-weight: 700; letter-spacing: -.3px; color: var(--text-strong); margin: 0 0 4px; }
    .editor-header p { color: var(--muted); font-size: 13.5px; margin: 0; }

    /* ---------- Alert ---------- */
    .alert-error { display: flex; gap: 10px; align-items: flex-start; background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 13px 16px; border-radius: 12px; font-size: 13px; margin-bottom: 18px; }
    .alert-error i { margin-top: 2px; }
    .alert-error ul { margin: 6px 0 0 18px; }

    /* ---------- Two-column layout: form (left) + live preview (right) ---------- */
    .editor-layout {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        gap: 20px;
        align-items: start;
    }

    /* ---------- Left: form card ---------- */
    .form-card { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); box-shadow: var(--shadow-sm); }
    .form-section { padding: 22px 24px 24px; }
    .form-section + .form-section { border-top: 1px solid var(--border); }
    .form-section h3 { font-size: 16px; font-weight: 700; color: var(--text-strong); margin: 0; }
    .form-section .section-desc { font-size: 12.5px; color: var(--muted); margin: 3px 0 16px; }

    .sub-title { font-size: 13px; font-weight: 700; color: var(--primary-dark); margin: 20px 0 10px; }
    .sub-title:first-of-type { margin-top: 0; }

    /* ---------- Fields ---------- */
    .editor-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px 16px; }
    .editor-field { display: flex; flex-direction: column; gap: 6px; min-width: 0; }
    .editor-field.full { grid-column: 1 / -1; }
    .editor-field label { font-size: 12.5px; font-weight: 600; color: #334155; }
    .editor-field .req { color: #ef4444; }
    .editor-field input, .editor-field textarea {
        width: 100%; min-height: 44px; border: 1px solid #d5dce8; border-radius: 8px; padding: 10px 13px;
        font-size: 14px; font-family: inherit; color: var(--text); outline: none; background: #fff;
        transition: border-color .2s, box-shadow .2s;
    }
    .editor-field input:hover, .editor-field textarea:hover { border-color: #b7c2d4; }
    .editor-field input:focus, .editor-field textarea:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(2, 132, 199, .15); }
    .editor-field textarea { min-height: 88px; resize: vertical; line-height: 1.5; }
    .editor-field input[type="file"] { padding: 9px 10px; cursor: pointer; }
    .field-note { font-size: 12px; color: var(--muted); }

    /* ---------- Buttons ---------- */
    .editor-btn {
        border: none; border-radius: 8px; padding: 11px 18px; font-size: 13px; font-weight: 600; font-family: inherit;
        cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; gap: 8px;
        transition: background .2s, box-shadow .2s;
    }
    .btn-navy  { background: var(--primary); color: #fff; box-shadow: 0 4px 10px rgba(2, 132, 199, .25); }
    .btn-navy:hover { background: var(--primary-dark); }
    .btn-light { background: #eef2f7; color: #334155; border: 1px solid var(--border); }
    .btn-light:hover { background: #e2e8f0; }
    .btn-print { background: #16a34a; color: #fff; }
    .btn-print:hover { background: #15803d; }
    .btn-red   { background: #fee2e2; color: #b91c1c; padding: 0 14px; min-height: 44px; flex-shrink: 0; }
    .btn-red:hover { background: #fecaca; }
    .editor-btn:focus-visible { outline: 3px solid rgba(2, 132, 199, .35); outline-offset: 2px; }

    /* ---------- Attachments ---------- */
    .attachment-row { display: flex; gap: 8px; margin-bottom: 10px; align-items: stretch; }
    .attachment-row input {
        flex: 1; min-width: 0; min-height: 44px; border: 1px solid #d5dce8; border-radius: 8px; padding: 10px 13px;
        font-size: 14px; font-family: inherit; outline: none;
    }
    .attachment-row input:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(2, 132, 199, .15); }
    .attachment-empty { font-size: 13px; color: var(--muted); margin: 0 0 12px; }

    /* ---------- Right: live preview panel ---------- */
    .preview-panel {
        position: sticky; top: 16px;
        max-height: calc(100vh - 120px);
        display: flex; flex-direction: column;
        background: #e2e8f0; border: 1px solid var(--border); border-radius: var(--radius);
        overflow: hidden;
    }
    .preview-head { padding: 13px 16px; font-size: 13.5px; font-weight: 700; color: #334155; background: #dbe3ee; flex-shrink: 0; }
    .preview-container { padding: 14px; overflow: auto; flex: 1; min-height: 0; }

    /* ===== Preview template (unchanged) ===== */
    .document-preview {
        background: white;
        width: 8.27in;
        max-width: 100%;
        min-height: 11.69in;
        margin: auto;
        padding: 0.7in 0.8in 0.7in 0.8in;
        box-shadow: 0 3px 12px rgba(0,0,0,.10);
        font-family: Arial, Helvetica, sans-serif;
        font-size: 12.5px;
        line-height: 1.45;
        color: #111;
    }
    .document-preview .preview-banner { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
    .document-preview .preview-logo-box { width: 84px; height: 76px; display: flex; align-items: center; justify-content: center; flex: none; }
    .document-preview .preview-logo-box img { max-width: 100%; max-height: 100%; width: auto; height: auto; object-fit: contain; display: block; }
    .document-preview .preview-letterhead { flex: 1; text-align: center; line-height: 1.32; font-size: 12px; }
    .document-preview .preview-letterhead div:nth-child(2) { font-weight: 700; }
    .document-preview .preview-unit { font-weight: 700; text-align: center; margin-top: 14px; font-size: 12.5px; text-transform: uppercase; }
    .document-preview .preview-number-block { margin-top: 14px; }
    .document-preview .preview-number { display: flex; margin-left: 65%; margin-top: 2px; }
    .document-preview .preview-number span:first-child { width: 48px; flex: none; }
    .document-preview .preview-meta { margin-top: 10px; }
    .document-preview .preview-row { display: flex; align-items: flex-start; margin-top: 6px; }
    .document-preview .preview-row .preview-label { width: 82px; flex: none; }
    .document-preview .preview-value { flex: 1; min-width: 0; }
    .document-preview .preview-subject { margin-top: 14px; font-weight: 700; }
    .document-preview .preview-text { text-indent: 42px; margin-top: 14px; text-align: justify; }
    .document-preview .preview-attachments { margin-top: 6px; padding-left: 66px; }
    .document-preview .preview-attachment { margin-top: 4px; }
    .document-preview .preview-signature { margin: 34px 0 0 62%; }
    .document-preview .preview-signature .preview-signer { margin-top: 46px; font-weight: 700; text-transform: uppercase; }
    /* ===== end preview template ===== */

    /* ---------- Sticky action bar ---------- */
    .editor-actions {
        position: sticky; bottom: 0; z-index: 50;
        display: flex; justify-content: flex-end; align-items: center; gap: 10px; flex-wrap: wrap;
        background: rgba(244, 246, 251, .94); backdrop-filter: blur(8px);
        border-top: 1px solid var(--border);
        margin: 20px -36px 0; padding: 14px 36px;
    }

    /* ---------- Responsive ---------- */
    @media (max-width: 1100px) {
        .editor-layout { grid-template-columns: minmax(0, 1fr); }
        .preview-panel { position: static; max-height: none; }
        .editor-actions { margin: 20px -22px 0; padding: 12px 22px; }
    }
    @media (max-width: 700px) {
        .form-section { padding: 18px 16px 20px; }
        .editor-grid { grid-template-columns: minmax(0, 1fr); }
        .editor-field input, .editor-field textarea, .attachment-row input { font-size: 16px; }
        .preview-container { padding: 8px; }
    }
    @media (max-width: 600px) {
        .editor-actions { margin: 20px -14px 0; padding: 12px 14px; }
        .editor-actions .editor-btn { flex: 1 1 auto; }
        .editor-header .editor-btn { width: 100%; }
    }
</style>

<div class="document-editor">

    <div class="editor-header">
        <div>
            <h1>{{ $isUpdate ? 'Edit ' . strtolower($pageTitle) : 'Create ' . strtolower($pageTitle) }}</h1>
            <p>Fill in the form on the left. The preview on the right updates as you type.</p>
        </div>

        <a href="{{ route('deliveries.show', $delivery->id) }}" class="editor-btn btn-light">
            Back to delivery
        </a>
    </div>

    @if ($errors->any())
        <div class="alert-error">
            <i class="fa-solid fa-circle-exclamation"></i>
            <div>
                <strong>Please check the following:</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <form id="documentForm" action="{{ $formAction }}" method="POST" enctype="multipart/form-data">

        @csrf

        @if ($isUpdate)
            @method('PUT')
        @endif

        <input type="hidden" name="document_number" id="document_number" value="{{ $document->document_number ?? $formData['no'] ?? '' }}">
        <input type="hidden" name="document_date" id="document_date" value="{{ $documentDateValue }}">

        <div class="editor-layout">

            {{-- ================= LEFT: FORM ================= --}}
            <div class="form-card">

                {{-- 1. DOCUMENT INFORMATION --}}
                <div class="form-section">
                    <h3>1. Document information</h3>
                    <p class="section-desc">Control number, addressing and transaction details.</p>

                    <div class="sub-title">Document</div>
                    <div class="editor-grid">
                        <div class="editor-field">
                            <label for="field_no">Control number <span class="req">*</span></label>
                            <input type="text" name="form_data[no]" id="field_no" value="{{ $formData['no'] ?? '' }}" required>
                        </div>

                        <div class="editor-field">
                            <label for="field_date">Document date <span class="req">*</span></label>
                            <input type="date" name="form_data[date]" id="field_date" value="{{ $documentDateValue }}" required>
                        </div>
                    </div>

                    <div class="sub-title">Addressing</div>
                    <div class="editor-grid">
                        <div class="editor-field full">
                            <label for="field_to">To</label>
                            <input type="text" name="form_data[to]" id="field_to" value="{{ $formData['to'] ?? '' }}">
                        </div>

                        <div class="editor-field full">
                            <label for="field_from">From</label>
                            <input type="text" name="form_data[from]" id="field_from" value="{{ $formData['from'] ?? '' }}">
                        </div>
                    </div>

                    <div class="sub-title">Transaction details</div>
                    <div class="editor-grid">
                        <div class="editor-field full">
                            <label for="field_sup">Supplier</label>
                            <input type="text" name="form_data[sup]" id="field_sup" value="{{ $formData['sup'] ?? '' }}">
                        </div>

                        <div class="editor-field">
                            <label for="field_amt">Contract amount (₱)</label>
                            <input type="number" step="0.01" name="form_data[amt]" id="field_amt" value="{{ $formData['amt'] ?? '' }}" inputmode="decimal">
                        </div>

                        @if ($isRfi)
                            <div class="editor-field">
                                <label for="field_inv">Invoice number</label>
                                <input type="text" name="form_data[inv]" id="field_inv" value="{{ $formData['inv'] ?? '' }}">
                            </div>

                            <div class="editor-field">
                                <label for="field_invd">Invoice date</label>
                                <input type="date" name="form_data[invd]" id="field_invd" value="{{ $formData['invd'] ?? '' }}">
                            </div>
                        @endif

                        <div class="editor-field">
                            <label for="field_po">Purchase order number</label>
                            <input type="text" name="form_data[po]" id="field_po" value="{{ $formData['po'] ?? '' }}">
                        </div>

                        <div class="editor-field">
                            <label for="field_pdate">Purchase order date</label>
                            <input type="date" name="form_data[pdate]" id="field_pdate" value="{{ $formData['pdate'] ?? '' }}">
                        </div>

                        <div class="editor-field">
                            <label for="field_ddate">Delivery date</label>
                            <input type="date" name="form_data[ddate]" id="field_ddate" value="{{ $formData['ddate'] ?? '' }}">
                        </div>

                        <div class="editor-field full">
                            <label for="field_place">Place of delivery</label>
                            <input type="text" name="form_data[place]" id="field_place" value="{{ $formData['place'] ?? '' }}">
                        </div>
                    </div>
                </div>

                {{-- 2. LETTERHEAD AND SIGNATORY --}}
                <div class="form-section">
                    <h3>2. Letterhead and signatory</h3>
                    <p class="section-desc">Header lines, issuing unit and who signs the document.</p>

                    <div class="editor-grid">
                        <div class="editor-field full">
                            <label for="field_hdr">Letterhead</label>
                            <textarea name="form_data[hdr]" id="field_hdr">{{ $formData['hdr'] ?? '' }}</textarea>
                            <span class="field-note">One line per row.</span>
                        </div>

                        <div class="editor-field">
                            <label for="field_unit">Office / unit</label>
                            <input type="text" name="form_data[unit]" id="field_unit" value="{{ $formData['unit'] ?? '' }}">
                        </div>

                        <div class="editor-field">
                            <label for="field_signer">Signatory name</label>
                            <input type="text" name="form_data[signer]" id="field_signer" value="{{ $formData['signer'] ?? '' }}">
                        </div>

                        <div class="editor-field full">
                            <label for="field_title">Signatory position</label>
                            <input type="text" name="form_data[title]" id="field_title" value="{{ $formData['title'] ?? '' }}">
                        </div>
                    </div>
                </div>

                {{-- 3. ATTACHED DOCUMENTS --}}
                <div class="form-section">
                    <h3>3. Attached documents</h3>
                    <p class="section-desc">Listed in the document under “Attached herein are {{ $isRfi ? 'copies' : 'xerox copies' }} of the following”.</p>

                    <div id="attachmentList">
                        @foreach ($attachments as $attachment)
                            <div class="attachment-row">
                                <input type="text" name="form_data[att][]" value="{{ $attachment }}" placeholder="Attachment name">

                                <button type="button" class="editor-btn btn-red remove-attachment" title="Remove" aria-label="Remove attachment">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </div>
                        @endforeach
                    </div>

                    <button type="button" class="editor-btn btn-light" id="addAttachment">
                        <i class="fa-solid fa-plus"></i> Add attachment
                    </button>
                </div>

                {{-- 4. REMARKS AND FILE --}}
                <div class="form-section">
                    <h3>4. Remarks and file</h3>
                    <p class="section-desc">Internal notes and an optional scanned copy.</p>

                    <div class="editor-grid">
                        <div class="editor-field full">
                            <label for="remarks">Remarks</label>
                            <textarea name="remarks" id="remarks" placeholder="Enter remarks if applicable">{{ old('remarks', $document->remarks ?? '') }}</textarea>
                        </div>

                        <div class="editor-field full">
                            <label for="document_file">Supporting file (optional)</label>
                            <input type="file" name="document" id="document_file" accept=".pdf,.jpg,.jpeg,.png">
                            <span class="field-note">PDF, JPG, JPEG or PNG.</span>

                            @if ($isUpdate && !empty($document->original_name))
                                <span class="field-note"><i class="fa-regular fa-file"></i> Existing file: {{ $document->original_name }}</span>
                            @endif
                        </div>
                    </div>
                </div>

            </div>

            {{-- ================= RIGHT: LIVE PREVIEW ================= --}}
            <aside class="preview-panel" aria-label="Live preview">
                <div class="preview-head">Live preview ({{ $pageTitle }})</div>

                <div class="preview-container" id="previewContainer">
                    <div class="document-preview" id="documentPreview">

                        <div class="preview-banner">
                            <div class="preview-logo-box">
                                <img src="{{ $pagasaLogo }}" alt="DOST-PAGASA Logo">
                            </div>

                            <div class="preview-letterhead" id="previewLetterhead"></div>

                            <div class="preview-logo-box">
                                <img src="{{ $bagongPilipinasLogo }}" alt="Bagong Pilipinas Logo">
                            </div>
                        </div>

                        <div class="preview-unit" id="previewUnit"></div>

                        <div class="preview-number-block">
                            <div class="preview-number">
                                <span>No.:</span>
                                <span id="previewNo"></span>
                            </div>

                            <div class="preview-number">
                                <span>Date:</span>
                                <span id="previewDate"></span>
                            </div>
                        </div>

                        <div class="preview-meta">
                            <div class="preview-row">
                                <span class="preview-label">To:</span>
                                <span class="preview-value" id="previewTo"></span>
                            </div>

                            <div class="preview-row">
                                <span class="preview-label">From:</span>
                                <span class="preview-value" id="previewFrom"></span>
                            </div>

                            <div class="preview-row preview-subject">
                                <span class="preview-label">SUBJECT:</span>
                                <span class="preview-value" id="previewSubject"></span>
                            </div>
                        </div>

                        <div class="preview-text">
                            Please be informed of the delivery of goods by
                            <span id="previewSupplier"></span>
                            @if ($isRfi)
                                <span id="previewInvoiceGroup">
                                    with Invoice No. <span id="previewInvoice"></span>
                                    <span id="previewInvoiceDateGroup">dated <span id="previewInvoiceDate"></span></span>
                                </span>
                            @endif
                            valued at
                            <span id="previewAmount"></span>
                            under Purchase Order No.
                            <span id="previewPO"></span>
                            dated
                            <span id="previewPODate"></span>.
                        </div>

                        <div class="preview-text">
                            The place of delivery is at
                            <span id="previewPlace"></span>
                            on
                            <span id="previewDeliveryDate"></span>.
                        </div>

                        @if ($isRfi)
                            <div class="preview-text">
                                In this connection, may we request for the inspection of above deliveries.
                            </div>
                        @endif

                        <div class="preview-text">
                            Attached herein are {{ $isRfi ? 'copies' : 'xerox copies' }} of the following:
                        </div>

                        <div class="preview-attachments" id="previewAttachments"></div>

                        <div class="preview-signature">
                            <div>Very truly yours,</div>

                            <div class="preview-signer" id="previewSigner"></div>
                            <div id="previewTitle"></div>
                        </div>

                    </div>
                </div>
            </aside>

        </div>

        {{-- FORM ACTIONS (sticky) --}}
        <div class="editor-actions">

            <a href="{{ route('deliveries.show', $delivery->id) }}" class="editor-btn btn-light">
                Cancel
            </a>

            @if ($isUpdate)
                <button type="submit" name="action" value="save" class="editor-btn btn-navy">
                    <i class="fa-solid fa-floppy-disk"></i> Update document
                </button>

                <button type="submit" name="action" value="save_and_print" class="editor-btn btn-print">
                    <i class="fa-solid fa-print"></i> Print document
                </button>
            @else
                <button type="submit" name="action" value="save" class="editor-btn btn-navy">
                    <i class="fa-solid fa-floppy-disk"></i> Save document
                </button>

                <button type="submit" name="action" value="save_and_print" class="editor-btn btn-print">
                    <i class="fa-solid fa-print"></i> Save &amp; print
                </button>
            @endif

        </div>

    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const form = document.getElementById('documentForm');
    const attachmentList = document.getElementById('attachmentList');

    function field(id) {
        return document.getElementById('field_' + id);
    }

    function value(id) {
        const element = field(id);
        return element ? element.value : '';
    }

    function safeText(id, text) {
        const el = document.getElementById(id);
        if (el) {
            el.textContent = text || '';
        }
    }

    function formatDate(dateValue) {
        if (!dateValue) return '';

        const parts = dateValue.split('-');

        if (parts.length !== 3) return dateValue;

        const year = parts[0];
        const month = parseInt(parts[1], 10);
        const day = parseInt(parts[2], 10);

        const monthNames = [
            'January', 'February', 'March', 'April',
            'May', 'June', 'July', 'August',
            'September', 'October', 'November', 'December'
        ];

        if (isNaN(month) || month < 1 || month > 12) {
            return dateValue;
        }

        return day + ' ' + monthNames[month - 1] + ' ' + year;
    }

    function formatAmount(amount) {
        if (amount === '' || amount === null || isNaN(amount)) {
            return '';
        }

        return '₱ ' + Number(amount).toLocaleString('en-PH', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function updatePreview() {

        document.getElementById('document_number').value = value('no');
        document.getElementById('document_date').value = value('date');

        const header = value('hdr').split('\n');

        const letterhead = document.getElementById('previewLetterhead');
        letterhead.replaceChildren();

        header.forEach(function (line) {
            if (line.trim() !== '') {
                const div = document.createElement('div');
                div.textContent = line.trim();
                letterhead.appendChild(div);
            }
        });

        safeText('previewUnit', value('unit'));
        safeText('previewNo', value('no'));
        safeText('previewDate', formatDate(value('date')));
        safeText('previewTo', value('to'));
        safeText('previewFrom', value('from'));

        safeText(
            'previewSubject',
            @json($isRfi ? 'REQUEST FOR INSPECTION AFTER DELIVERY' : 'NOTICE OF DELIVERY')
        );

        const invVal = value('inv').trim();
        const invdVal = value('invd').trim();

        const invoiceGroup = document.getElementById('previewInvoiceGroup');
        const invoiceDateGroup = document.getElementById('previewInvoiceDateGroup');

        if (invoiceGroup) {
            invoiceGroup.style.display = invVal !== '' ? 'inline' : 'none';
        }

        if (invoiceDateGroup) {
            invoiceDateGroup.style.display = invdVal !== '' ? 'inline' : 'none';
        }

        safeText('previewSupplier', value('sup'));
        safeText('previewInvoice', invVal);
        safeText('previewInvoiceDate', formatDate(invdVal));
        safeText('previewAmount', formatAmount(value('amt')));
        safeText('previewPO', value('po'));
        safeText('previewPODate', formatDate(value('pdate')));
        safeText('previewPlace', value('place'));
        safeText('previewDeliveryDate', formatDate(value('ddate')));
        safeText('previewSigner', value('signer'));
        safeText('previewTitle', value('title'));

        const previewAttachments = document.getElementById('previewAttachments');
        previewAttachments.replaceChildren();

        attachmentList.querySelectorAll('input').forEach(function (input) {
            if (input.value.trim() !== '') {
                const div = document.createElement('div');
                div.className = 'preview-attachment';
                div.textContent = '□ ' + input.value;
                previewAttachments.appendChild(div);
            }
        });
    }

    // Scale the paper down so the whole page width fits inside the preview panel
    function fitPreview() {
        const container = document.getElementById('previewContainer');
        const paper = document.getElementById('documentPreview');
        if (!container || !paper) return;

        paper.style.zoom = 1;

        const styles = getComputedStyle(container);
        const padding = parseFloat(styles.paddingLeft) + parseFloat(styles.paddingRight);
        const available = container.clientWidth - padding;
        const paperWidth = paper.offsetWidth;

        if (paperWidth > 0 && available > 0 && paperWidth > available) {
            paper.style.zoom = (available / paperWidth).toFixed(3);
        }
    }

    document.getElementById('addAttachment').addEventListener('click', function () {

        const row = document.createElement('div');
        row.className = 'attachment-row';

        const input = document.createElement('input');
        input.type = 'text';
        input.name = 'form_data[att][]';
        input.placeholder = 'Attachment name';

        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'editor-btn btn-red remove-attachment';
        remove.title = 'Remove';
        remove.setAttribute('aria-label', 'Remove attachment');
        remove.innerHTML = '<i class="fa-solid fa-trash"></i>';

        row.appendChild(input);
        row.appendChild(remove);

        attachmentList.appendChild(row);
        input.focus();

        updatePreview();
    });

    attachmentList.addEventListener('click', function (event) {

        const button = event.target.closest('.remove-attachment');

        if (button) {
            button.closest('.attachment-row').remove();
            updatePreview();
        }

    });

    form.addEventListener('input', updatePreview);
    form.addEventListener('change', updatePreview);

    form.addEventListener('submit', function () {
        updatePreview();
    });

    window.addEventListener('resize', fitPreview);

    // Re-fit whenever the panel itself changes width (layout switch, sidebar toggle)
    if (window.ResizeObserver) {
        new ResizeObserver(fitPreview).observe(document.getElementById('previewContainer'));
    }

    updatePreview();
    fitPreview();

});
</script>

@endsection