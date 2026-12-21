@extends('layouts.app')
@section('title', 'Add Delivery')
@section('content')

@php
    $categories = [
        '1-06-01-010' => 'Land',
        '1-06-02-990' => 'Other Land Improvements',
        '1-06-04-010' => 'Buildings',
        '1-06-04-020' => 'School Buildings',
        '1-06-04-030' => 'Hospitals and Health Centers',
        '1-06-04-040' => 'Markets',
        '1-06-04-050' => 'Slaughterhouses',
        '1-06-04-060' => 'Hostels and Dormitories',
        '1-06-04-990' => 'Other Structures',
        '1-06-05-010' => 'Machinery',
        '1-06-05-020' => 'Office Equipment',
        '1-06-05-030' => 'Information and Communication Technology',
        '1-06-05-040' => 'Agricultural and Forestry Equipment',
        '1-06-05-050' => 'Marine and Fishery Equipment',
        '1-06-05-060' => 'Airport Equipment',
        '1-06-05-070' => 'Communication Equipment',
        '1-06-05-080' => 'Construction and Heavy Equipment',
        '1-06-05-090' => 'Disaster Response and Rescue Equipment',
        '1-06-05-100' => 'Military, Police and Security Equipment',
        '1-06-05-110' => 'Medical Equipment',
        '1-06-05-120' => 'Printing Equipment',
        '1-06-05-130' => 'Sports Equipment',
        '1-06-05-140' => 'Technical and Scientific Equipment',
        '1-06-05-990' => 'Other Equipment',
        '1-06-06-010' => 'Motor Vehicles',
        '1-06-06-020' => 'Trains',
        '1-06-06-030' => 'Aircraft and Aircraft Ground Equipment',
        '1-06-06-040' => 'Watercrafts',
        '1-06-06-990' => 'Other Transportation Equipment',
        '1-06-07-010' => 'Furniture and Fixtures',
        '1-06-07-020' => 'Books',
        '1-06-99-990' => 'Other Property, Plant and Equipment',
    ];

    $units = [
        'PC/s', 'Set/s', 'Ream', 'Unit/s',
        'Bag', 'Book', 'Bottle', 'Box', 'Bundle', 'Can', 'Canister', 'Cart', 'Case', 'Dozen', 'Drum', 'Gallon', 'Jar', 'Kit', 'Lot',
        'Pack', 'Pad', 'Pail', 'Pair', 'Pouch', 'Roll', 'Sack', 'Sheet', 'Spool', 'Tank', 'Tin', 'Tube',
        'Gram', 'Kilogram', 'Liter', 'Milliliter', 'Meter', 'Foot', 'Square Meter', 'Cubic Meter',
        'License', 'Subscription', 'Job', 'Month', 'Year',
    ];

    $classifications = [
        'Supplies and Materials (RIS)',
        'Semi-expendable (ICS)',
        'Property, Plant and Equipment (PPE)',
    ];

    $stages = [
        'Awaiting delivery',
        'Delivered, for inspection',
        'Accepted (IAR issued)',
        'Recorded in stock or property',
        'For payment (DV prepared)',
        'Rejected or deficient',
        'Released for payment',
    ];
@endphp

<style>
    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 22px;
    }

    .page-header h1 {
        color: var(--text-strong);
        font-size: clamp(22px, 3vw, 28px);
        font-weight: 700;
        letter-spacing: -.3px;
        margin-bottom: 5px;
    }

    .page-header p {
        color: var(--muted);
        font-size: 13.5px;
    }

    .form-page {
        max-width: 1100px;
    }

    .alert {
        display: flex;
        gap: 10px;
        align-items: flex-start;
        padding: 13px 16px;
        border-radius: 12px;
        font-size: 13px;
        margin-bottom: 18px;
    }

    .alert-danger {
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #991b1b;
    }

    .alert-danger i {
        margin-top: 2px;
    }

    .alert-danger ul {
        margin: 6px 0 0 18px;
    }

    .form-section {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: var(--radius);
        box-shadow: var(--shadow-sm);
        padding: 22px 24px 24px;
        margin-bottom: 18px;
    }

    .section-head {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 20px;
        padding-bottom: 14px;
        border-bottom: 1px solid #f1f5f9;
    }

    .section-num {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        flex-shrink: 0;
        background: #e0f2fe;
        color: var(--primary);
        display: grid;
        place-items: center;
        font-weight: 700;
        font-size: 14px;
    }

    .section-head h3 {
        font-size: 15.5px;
        font-weight: 700;
        color: var(--text-strong);
    }

    .section-head p {
        font-size: 12px;
        color: var(--muted);
        margin-top: 2px;
    }

    .form-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 18px 20px;
    }

    .span-2 {
        grid-column: span 2;
    }

    .span-all {
        grid-column: 1 / -1;
    }

    .field {
        display: flex;
        flex-direction: column;
        gap: 7px;
        font-size: 12.5px;
        font-weight: 600;
        color: #334155;
        min-width: 0;
    }

    .field .req {
        color: #ef4444;
        margin-left: 2px;
    }

    .field input,
    .field select,
    .field textarea {
        width: 100%;
        min-height: 44px;
        padding: 10px 13px;
        border: 1px solid #d5dce8;
        border-radius: 10px;
        background: #fff;
        font-size: 14px;
        font-weight: 400;
        color: var(--text);
        outline: none;
        font-family: inherit;
        transition: border-color .2s, box-shadow .2s, background .2s;
    }

    .field textarea {
        resize: vertical;
        min-height: 110px;
        line-height: 1.5;
    }

    .field select {
        cursor: pointer;
    }

    .field input::placeholder,
    .field textarea::placeholder {
        color: #a3aec0;
    }

    .field input:hover,
    .field select:hover,
    .field textarea:hover {
        border-color: #b7c2d4;
    }

    .field input:focus,
    .field select:focus,
    .field textarea:focus {
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(2, 132, 199, .15);
    }

    .field input[readonly] {
        background: #f8fafc;
        color: #475569;
        cursor: default;
    }

    .field .is-invalid {
        border-color: #ef4444;
        background: #fffafa;
    }

    .field .is-invalid:focus {
        box-shadow: 0 0 0 3px rgba(239, 68, 68, .15);
    }

    .error {
        color: #dc2626;
        font-size: 12px;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .error[hidden] {
        display: none;
    }

    .error::before {
        content: '\f06a';
        font-family: 'Font Awesome 6 Free';
        font-weight: 900;
        font-size: 11px;
    }

    .hint {
        font-size: 12px;
        font-weight: 400;
        color: var(--muted);
        line-height: 1.45;
    }

    .supplier-link {
        color: var(--primary);
        font-weight: 600;
        text-decoration: none;
        background: none;
        border: 0;
        padding: 0;
        font-size: inherit;
        font-family: inherit;
        cursor: pointer;
    }

    .supplier-link:hover {
        text-decoration: underline;
    }

    .calc-note {
        display: flex;
        gap: 10px;
        align-items: flex-start;
        background: #f0f9ff;
        border: 1px solid #bae6fd;
        color: #0c4a6e;
        padding: 12px 14px;
        border-radius: 10px;
        font-size: 12.5px;
        line-height: 1.5;
        margin-bottom: 18px;
    }

    .calc-note i {
        margin-top: 2px;
        color: var(--primary);
    }

    .form-actions {
        position: sticky;
        bottom: 0;
        z-index: 50;
        display: flex;
        justify-content: flex-end;
        gap: 12px;
        background: rgba(244, 246, 251, .92);
        backdrop-filter: blur(8px);
        border-top: 1px solid var(--border);
        margin: 0 -36px -48px;
        padding: 14px 36px;
    }

    /* ==========================================
       FLOATING ADD SUPPLIER MODAL
       ========================================== */
    .modal-overlay {
        position: fixed;
        inset: 0;
        z-index: 1000;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 20px;
        background: rgba(15, 23, 42, .55);
        backdrop-filter: blur(3px);
    }

    .modal-overlay.open {
        display: flex;
    }

    .modal-box {
        width: 100%;
        max-width: 640px;
        max-height: calc(100vh - 40px);
        display: flex;
        flex-direction: column;
        background: #fff;
        border-radius: 16px;
        box-shadow: 0 25px 60px rgba(15, 23, 42, .35);
        overflow: hidden;
        animation: modalIn .18s ease-out;
    }

    @keyframes modalIn {
        from { opacity: 0; transform: translateY(10px) scale(.98); }
        to   { opacity: 1; transform: none; }
    }

    .modal-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 16px 22px;
        border-bottom: 1px solid var(--border);
    }

    .modal-head h3 {
        font-size: 16px;
        font-weight: 700;
        color: var(--text-strong);
    }

    .modal-head p {
        font-size: 12px;
        color: var(--muted);
        margin-top: 2px;
    }

    .modal-close {
        width: 34px;
        height: 34px;
        border: 0;
        border-radius: 8px;
        background: transparent;
        color: #64748b;
        font-size: 16px;
        cursor: pointer;
    }

    .modal-close:hover {
        background: #f1f5f9;
        color: #0f172a;
    }

    .modal-body {
        padding: 20px 22px;
        overflow-y: auto;
    }

    .modal-foot {
        display: flex;
        justify-content: flex-end;
        gap: 12px;
        padding: 14px 22px;
        border-top: 1px solid var(--border);
        background: #fff;
    }

    .modal-alert {
        display: none;
        margin-bottom: 16px;
        padding: 11px 14px;
        border-radius: 10px;
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #991b1b;
        font-size: 12.5px;
    }

    .modal-alert.show {
        display: block;
    }

    @media (max-width: 1024px) {
        .form-actions {
            margin: 0 -22px -40px;
            padding: 12px 22px;
        }
    }

    @media (max-width: 700px) {
        .form-section {
            padding: 18px 16px 20px;
        }

        .span-2 {
            grid-column: 1 / -1;
        }

        .form-grid {
            gap: 16px;
        }

        .field input,
        .field select,
        .field textarea {
            font-size: 16px;
        }
    }

    @media (max-width: 600px) {
        .form-actions {
            margin: 0 -14px -32px;
            padding: 12px 14px;
        }

        .form-actions .btn {
            flex: 1;
        }

        .page-header .btn {
            width: 100%;
        }

        .modal-overlay {
            padding: 10px;
        }

        .modal-foot .btn {
            flex: 1;
        }
    }

    /* ===== Theme: navy header, gold line ===== */
    .page-header { background: #0b2942; border-bottom: 5px solid #c9a227; border-radius: 8px; padding: 22px 24px; margin-bottom: 18px; }
    .page-header h1 { color: #fff; }
    .page-header p { color: #b6cde6; }
    .form-section { padding: 0 22px 22px; border-radius: 8px; box-shadow: none; overflow: hidden; }
    .form-section .section-head { background: #0b2942; margin: 0 -22px 20px; padding: 13px 22px; border: 0; }
    .form-section .section-head h3 { color: #fff; }
    .form-section .section-head p { color: #b6cde6; }
    .form-section .section-num { background: #c9a227; color: #0b2942; }
    .form-actions { position: sticky; bottom: 0; z-index: 20; background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 16px; box-shadow: 0 -6px 18px rgba(15,23,42,.08); }
</style>

<div class="page-header">
    <div>
        <h1>Add Delivery</h1>
        <p>Enter the complete delivery transaction information.</p>
    </div>

    <a href="{{ route('deliveries.index') }}" class="btn btn-secondary">
        <i class="fa-solid fa-arrow-left"></i> Back to Records
    </a>
</div>

<div class="form-page">

    @if($errors->any())
        <div class="alert alert-danger">
            <i class="fa-solid fa-circle-exclamation"></i>
            <div>
                <strong>Please check the required fields and correct the errors.</strong>
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <form action="{{ route('deliveries.store') }}" method="POST">
        @csrf

        {{-- A. BASIC INFORMATION --}}
        <section class="form-section">
            <div class="section-head">
                <div class="section-num">A</div>
                <div>
                    <h3>Basic Information</h3>
                    <p>Transaction, supplier, office, contract amount and delivery schedule.</p>
                </div>
            </div>

            <div class="form-grid">

                <div class="field">
                    <span>Control No.</span>
                    <label style="display:flex;align-items:center;gap:10px;min-height:44px;font-weight:400;font-size:14px;cursor:pointer;">
                        <input type="checkbox" name="assign_control_no" value="1"
                               style="width:18px;height:18px;min-height:0;"
                               @checked(old('assign_control_no'))>
                        Assign Control No. (also serves as IAR No.)
                    </label>
                </div>

                <label class="field">
                    <span>PO or Contract No. <span class="req">*</span></span>
                    <input type="text" name="po_number"
                           value="{{ old('po_number') }}"
                           class="@error('po_number') is-invalid @enderror"
                           required>
                    @error('po_number')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </label>

                <label class="field">
                    <span>PO Date</span>
                    <input type="date" name="po_date"
                           value="{{ old('po_date') }}">
                </label>

                {{-- SUPPLIER DROPDOWN --}}
                <div class="field span-2">
                    <span>Supplier <span class="req">*</span></span>

                    <select name="supplier_id" id="supplier_id"
                            class="@error('supplier_id') is-invalid @enderror"
                            required>
                        <option value="">Select Registered Supplier</option>

                        @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->id }}"
                                data-name="{{ $supplier->supplier_name }}"
                                data-tin="{{ $supplier->tin }}"
                                data-address="{{ $supplier->address }}"
                                data-contact="{{ $supplier->contact_number }}"
                                @selected(old('supplier_id') == $supplier->id)>
                                {{ $supplier->supplier_name }} — TIN: {{ $supplier->tin }}
                            </option>
                        @endforeach
                    </select>

                    @error('supplier_id')
                        <div class="error">{{ $message }}</div>
                    @enderror

                    <span class="hint">
                        Select a registered supplier or
                        <button type="button"
                                id="openSupplierModal"
                                class="supplier-link">
                            add a new supplier here
                        </button>.
                    </span>
                </div>

                {{-- AUTO-FILLED SUPPLIER DETAILS --}}
                <label class="field">
                    <span>Supplier Name</span>
                    <input type="text"
                           name="supplier_name"
                           id="supplier_name"
                           value="{{ old('supplier_name') }}"
                           readonly>
                    @error('supplier_name')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </label>

                <label class="field">
                    <span>TIN</span>
                    <input type="text"
                           name="supplier_tin"
                           id="supplier_tin"
                           value="{{ old('supplier_tin') }}"
                           readonly>
                </label>

                <label class="field">
                    <span>Contact Number</span>
                    <input type="text"
                           name="supplier_contact_number"
                           id="supplier_contact_number"
                           value="{{ old('supplier_contact_number') }}"
                           readonly>
                </label>

                <label class="field span-2">
                    <span>Supplier Address</span>
                    <input type="text"
                           name="supplier_address"
                           id="supplier_address"
                           value="{{ old('supplier_address') }}"
                           readonly>
                </label>

                <label class="field">
                    <span>Office or Division</span>
                    <input type="text" name="office_division"
                           value="{{ old('office_division') }}">
                </label>

                <label class="field">
                    <span>Responsible Staff</span>
                    <input type="text" name="responsible_staff"
                           value="{{ old('responsible_staff') }}">
                </label>

                <div class="span-all calc-note">
                    <i class="fa-solid fa-calculator"></i>
                    <span>
                        Enter the conforme date and number of days to calculate
                        the delivery date automatically, or type the delivery
                        date manually.
                    </span>
                </div>

                <label class="field">
                    <span>Contract Amount (₱)</span>
                    <input type="number" name="contract_amount"
                           min="0" step="0.01"
                           value="{{ old('contract_amount') }}"
                           placeholder="0.00" inputmode="decimal"
                           class="@error('contract_amount') is-invalid @enderror">
                    @error('contract_amount')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </label>

                <label class="field">
                    <span>Conforme Date</span>
                    <input type="date" id="conforme_date"
                           name="conforme_date"
                           value="{{ old('conforme_date') }}">
                </label>

                <label class="field">
                    <span>Number of Days</span>
                    <input type="number" id="number_of_days"
                           name="number_of_days" min="0"
                           value="{{ old('number_of_days') }}"
                           inputmode="numeric">
                </label>

                <label class="field">
                    <span>Count As</span>
                    <select id="count_as" name="count_as">
                        <option value="Calendar Days"
                            @selected(old('count_as') == 'Calendar Days')>
                            Calendar Days
                        </option>
                        <option value="Working Days"
                            @selected(old('count_as') == 'Working Days')>
                            Working Days
                        </option>
                    </select>
                </label>

                <label class="field">
                    <span>Delivery Date <span class="req">*</span></span>
                    <input type="date" id="delivery_date"
                           name="delivery_date"
                           value="{{ old('delivery_date') }}"
                           class="@error('delivery_date') is-invalid @enderror"
                           required>
                    @error('delivery_date')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </label>

            </div>
        </section>

        {{-- B. ITEM CLASSIFICATION --}}
        <section class="form-section">
            <div class="section-head">
                <div class="section-num">B</div>
                <div>
                    <h3>Item Classification</h3>
                    <p>Quantity, unit and accounting classification of the item.</p>
                </div>
            </div>

            <div class="form-grid">

                <label class="field span-all">
                    <span>Item or Description <span class="req">*</span></span>
                    <input type="text"
                           name="item_description"
                           value="{{ old('item_description') }}"
                           class="@error('item_description') is-invalid @enderror"
                           required>
                    @error('item_description')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </label>

                <label class="field">
                    <span>Quantity <span class="req">*</span></span>
                    <input type="number" name="quantity"
                           min="0" step="0.01"
                           value="{{ old('quantity', 1) }}"
                           class="@error('quantity') is-invalid @enderror"
                           required>
                    @error('quantity')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </label>

                <label class="field">
                    <span>Unit <span class="req">*</span></span>
                    <select name="unit"
                            class="@error('unit') is-invalid @enderror"
                            required>
                        <option value="">Select Unit</option>
                        @foreach($units as $unit)
                            <option value="{{ $unit }}"
                                @selected(old('unit') == $unit)>
                                {{ $unit }}
                            </option>
                        @endforeach
                    </select>
                    @error('unit')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </label>

                <label class="field span-2">
                    <span>Classification <span class="req">*</span></span>
                    <select name="classification"
                            class="@error('classification') is-invalid @enderror"
                            required>
                        <option value="">Select Classification</option>
                        @foreach($classifications as $classification)
                            <option value="{{ $classification }}"
                                @selected(old('classification') == $classification)>
                                {{ $classification }}
                            </option>
                        @endforeach
                    </select>
                    @error('classification')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </label>

                <label class="field span-all">
                    <span>Category (UACS Account)</span>
                    <select name="uacs_category"
                            class="@error('uacs_category') is-invalid @enderror">
                        <option value="">Select UACS Category</option>
                        @foreach($categories as $code => $description)
                            <option value="{{ $code }} - {{ $description }}"
                                @selected(old('uacs_category') == "$code - $description")>
                                {{ $code }} - {{ $description }}
                            </option>
                        @endforeach
                    </select>
                    @error('uacs_category')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </label>

            </div>
        </section>

        {{-- C. DELIVERY STATUS --}}
        <section class="form-section">
            <div class="section-head">
                <div class="section-num">C</div>
                <div>
                    <h3>Delivery Status</h3>
                    <p>Current stage of this delivery in the workflow.</p>
                </div>
            </div>

            <div class="form-grid">
                <label class="field span-2">
                    <span>Stage <span class="req">*</span></span>
                    <select name="stage"
                            class="@error('stage') is-invalid @enderror"
                            required>
                        @foreach($stages as $stage)
                            <option value="{{ $stage }}"
                                @selected(old('stage', 'Awaiting delivery') == $stage)>
                                {{ $stage }}
                            </option>
                        @endforeach
                    </select>
                    @error('stage')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </label>
            </div>
        </section>

        {{-- D. SUPPORTING DOCUMENTS AND PAYMENT --}}
        <section class="form-section">
            <div class="section-head">
                <div class="section-num">D</div>
                <div>
                    <h3>Supporting Documents and Payment</h3>
                    <p>Receipts, inspection, property and disbursement references.</p>
                </div>
            </div>

            <div class="form-grid">

                <label class="field">
                    <span>ORS or BURS No.</span>
                    <input type="text" name="ors_burs_no"
                           value="{{ old('ors_burs_no') }}">
                </label>

                <label class="field">
                    <span>Invoice No.</span>
                    <input type="text" name="invoice_no"
                           value="{{ old('invoice_no') }}">
                </label>

                <label class="field">
                    <span>Invoice Date</span>
                    <input type="date" name="invoice_date"
                           value="{{ old('invoice_date') }}">
                </label>

                <label class="field">
                    <span>Delivery Receipt No.</span>
                    <input type="text" name="delivery_receipt_no"
                           value="{{ old('delivery_receipt_no') }}">
                </label>

                <label class="field">
                    <span>Date Delivered</span>
                    <input type="date" name="date_delivered"
                           value="{{ old('date_delivered') }}">
                </label>

                <label class="field">
                    <span>Received By</span>
                    <input type="text" name="received_by"
                           value="{{ old('received_by') }}">
                </label>

                <label class="field">
                    <span>IAR No.</span>
                    <input type="text" value="" placeholder="Automatically generated once a Control No. is assigned" readonly>
                </label>

                <label class="field">
                    <span>IAR Date</span>
                    <input type="text" value="" placeholder="Automatically generated once a Control No. is assigned" readonly>
                </label>

                <label class="field">
                    <span>RIS No.</span>
                    <input type="text" name="ris_no"
                           value="{{ old('ris_no') }}">
                </label>

                <label class="field">
                    <span>RIS Date</span>
                    <input type="date" name="ris_date"
                           value="{{ old('ris_date') }}">
                </label>

                <label class="field">
                    <span>ICS No.</span>
                    <input type="text" name="ics_no"
                           value="{{ old('ics_no') }}">
                </label>

                <label class="field">
                    <span>PAR No.</span>
                    <input type="text" name="par_no"
                           value="{{ old('par_no') }}">
                </label>

                <label class="field">
                    <span>DV No.</span>
                    <input type="text" name="dv_no"
                           value="{{ old('dv_no') }}">
                </label>

                <label class="field">
                    <span>Date Released for Payment</span>
                    <input type="date"
                           name="date_released_for_payment"
                           value="{{ old('date_released_for_payment') }}">
                </label>

                <label class="field">
                    <span>Date Released</span>
                    <input type="date"
                           name="date_released"
                           value="{{ old('date_released') }}"
                           class="@error('date_released') is-invalid @enderror">
                    @error('date_released')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </label>

                <label class="field">
                    <span>Received By (Division)</span>
                    <input type="text"
                           name="received_by_division"
                           value="{{ old('received_by_division') }}"
                           class="@error('received_by_division') is-invalid @enderror">
                    @error('received_by_division')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </label>

                <label class="field">
                    <span>Received By (Management)</span>
                    <input type="text"
                           name="received_by_management"
                           value="{{ old('received_by_management') }}"
                           class="@error('received_by_management') is-invalid @enderror">
                    @error('received_by_management')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </label>

                <label class="field span-all">
                    <span>Remarks</span>
                    <textarea name="remarks" rows="4"
                              placeholder="Optional notes about this delivery...">{{ old('remarks') }}</textarea>
                </label>

            </div>
        </section>

        <div class="form-actions">
            <a href="{{ route('deliveries.index') }}"
               class="btn btn-secondary">
                Cancel
            </a>

            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-floppy-disk"></i> Save Delivery
            </button>
        </div>

    </form>
</div>

{{-- ==========================================
     ADD SUPPLIER FLOATING MODAL
     (nasa labas ng delivery <form> para walang nested form)
     ========================================== --}}
<div class="modal-overlay" id="supplierModal" aria-hidden="true">
    <div class="modal-box" role="dialog" aria-modal="true"
         aria-labelledby="supplierModalTitle">

        <div class="modal-head">
            <div>
                <h3 id="supplierModalTitle">Add New Supplier</h3>
                <p>The supplier will be saved and automatically selected in the delivery form.</p>
            </div>
            <button type="button" class="modal-close"
                    id="closeSupplierModal" aria-label="Close">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="modal-body">
            <div class="modal-alert" id="supplierModalAlert"></div>

            <div class="form-grid" id="supplierModalForm">

                <label class="field span-all">
                    <span>Supplier Name <span class="req">*</span></span>
                    <input type="text" id="new_supplier_name"
                           name="supplier_name" autocomplete="off">
                    <div class="error" data-error-for="supplier_name" hidden></div>
                </label>

                <label class="field">
                    <span>TIN <span class="req">*</span></span>
                    <input type="text" id="new_supplier_tin"
                           name="tin" autocomplete="off">
                    <div class="error" data-error-for="tin" hidden></div>
                </label>

                <label class="field">
                    <span>Contact Number</span>
                    <input type="text" id="new_supplier_contact"
                           name="contact_number" autocomplete="off">
                    <div class="error" data-error-for="contact_number" hidden></div>
                </label>

                <label class="field span-all">
                    <span>Address</span>
                    <input type="text" id="new_supplier_address"
                           name="address" autocomplete="off">
                    <div class="error" data-error-for="address" hidden></div>
                </label>

            </div>
        </div>

        <div class="modal-foot">
            <button type="button" class="btn btn-secondary"
                    id="cancelSupplierModal">
                Cancel
            </button>
            <button type="button" class="btn btn-primary"
                    id="saveSupplierBtn">
                <i class="fa-solid fa-floppy-disk"></i> Save Supplier
            </button>
        </div>
    </div>
</div>

<script>
    // ==========================================
    // SUPPLIER AUTO-FILL
    // ==========================================

    const supplierSelect = document.getElementById('supplier_id');

    function fillSupplierDetails() {
        const selectedOption =
            supplierSelect.options[supplierSelect.selectedIndex];

        if (!selectedOption || !selectedOption.value) {
            document.getElementById('supplier_name').value = '';
            document.getElementById('supplier_tin').value = '';
            document.getElementById('supplier_address').value = '';
            document.getElementById('supplier_contact_number').value = '';
            return;
        }

        document.getElementById('supplier_name').value =
            selectedOption.dataset.name || '';

        document.getElementById('supplier_tin').value =
            selectedOption.dataset.tin || '';

        document.getElementById('supplier_address').value =
            selectedOption.dataset.address || '';

        document.getElementById('supplier_contact_number').value =
            selectedOption.dataset.contact || '';
    }

    supplierSelect.addEventListener('change', fillSupplierDetails);

    // Restore supplier details after validation errors
    fillSupplierDetails();


    // ==========================================
    // ADD SUPPLIER MODAL
    // ==========================================

    const supplierModal = document.getElementById('supplierModal');
    const supplierAlert = document.getElementById('supplierModalAlert');
    const saveSupplierBtn = document.getElementById('saveSupplierBtn');

    const supplierFields = {
        supplier_name: document.getElementById('new_supplier_name'),
        tin: document.getElementById('new_supplier_tin'),
        contact_number: document.getElementById('new_supplier_contact'),
        address: document.getElementById('new_supplier_address'),
    };

    function clearSupplierErrors() {
        supplierAlert.classList.remove('show');
        supplierAlert.textContent = '';

        Object.values(supplierFields).forEach(function (input) {
            input.classList.remove('is-invalid');
        });

        supplierModal.querySelectorAll('[data-error-for]').forEach(function (el) {
            el.hidden = true;
            el.textContent = '';
        });
    }

    function openSupplierModal() {
        clearSupplierErrors();

        Object.values(supplierFields).forEach(function (input) {
            input.value = '';
        });

        supplierModal.classList.add('open');
        supplierModal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';

        setTimeout(function () {
            supplierFields.supplier_name.focus();
        }, 50);
    }

    function closeSupplierModal() {
        supplierModal.classList.remove('open');
        supplierModal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    }

    document.getElementById('openSupplierModal')
        .addEventListener('click', openSupplierModal);

    document.getElementById('closeSupplierModal')
        .addEventListener('click', closeSupplierModal);

    document.getElementById('cancelSupplierModal')
        .addEventListener('click', closeSupplierModal);

    // Click sa labas ng modal box = close
    supplierModal.addEventListener('click', function (e) {
        if (e.target === supplierModal) {
            closeSupplierModal();
        }
    });

    // ESC key = close
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && supplierModal.classList.contains('open')) {
            closeSupplierModal();
        }
    });

    // Enter sa loob ng input = save (hindi mag-su-submit ng delivery form)
    Object.values(supplierFields).forEach(function (input) {
        input.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                saveSupplierBtn.click();
            }
        });
    });

    function showSupplierErrors(errors) {
        Object.keys(errors).forEach(function (field) {
            const input = supplierFields[field];
            const box = supplierModal.querySelector(
                '[data-error-for="' + field + '"]'
            );

            if (input) input.classList.add('is-invalid');

            if (box) {
                box.textContent = errors[field][0];
                box.hidden = false;
            }
        });
    }

    saveSupplierBtn.addEventListener('click', async function () {
        clearSupplierErrors();

        saveSupplierBtn.disabled = true;
        const originalHtml = saveSupplierBtn.innerHTML;
        saveSupplierBtn.innerHTML =
            '<i class="fa-solid fa-spinner fa-spin"></i> Saving...';

        const payload = {
            supplier_name: supplierFields.supplier_name.value.trim(),
            tin: supplierFields.tin.value.trim(),
            contact_number: supplierFields.contact_number.value.trim(),
            address: supplierFields.address.value.trim(),
        };

        try {
            const response = await fetch("{{ route('suppliers.store') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document
                        .querySelector('input[name="_token"]').value,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify(payload),
            });

            const data = await response.json().catch(function () {
                return {};
            });

            if (response.status === 422) {
                showSupplierErrors(data.errors || {});
                return;
            }

            if (!response.ok || !data.supplier) {
                supplierAlert.textContent =
                    data.message || 'Connection error. Please try again.';
                supplierAlert.classList.add('show');
                return;
            }

            const s = data.supplier;

            // Idagdag sa dropdown at piliin agad
            const option = document.createElement('option');
            option.value = s.id;
            option.dataset.name = s.supplier_name || '';
            option.dataset.tin = s.tin || '';
            option.dataset.address = s.address || '';
            option.dataset.contact = s.contact_number || '';
            option.textContent =
                (s.supplier_name || '') + ' — TIN: ' + (s.tin || '');

            supplierSelect.appendChild(option);
            supplierSelect.value = s.id;
            supplierSelect.classList.remove('is-invalid');

            fillSupplierDetails();
            closeSupplierModal();

        } catch (err) {
            supplierAlert.textContent =
                'Connection error. Please try again.';
            supplierAlert.classList.add('show');
        } finally {
            saveSupplierBtn.disabled = false;
            saveSupplierBtn.innerHTML = originalHtml;
        }
    });


    // ==========================================
    // DELIVERY DATE CALCULATOR
    // ==========================================

    const conformeInput = document.getElementById('conforme_date');
    const daysInput = document.getElementById('number_of_days');
    const countAsInput = document.getElementById('count_as');
    const deliveryInput = document.getElementById('delivery_date');

    let manuallyChanged = false;

    deliveryInput.addEventListener('input', function () {
        manuallyChanged = true;
    });

    function calculateDeliveryDate() {
        const conforme = conformeInput.value;
        const days = parseInt(daysInput.value);
        const countAs = countAsInput.value;

        if (!conforme || isNaN(days) || days < 0) {
            return;
        }

        const date = new Date(conforme + 'T12:00:00');

        if (countAs === 'Calendar Days') {
            date.setDate(date.getDate() + days);
        } else {
            let added = 0;

            while (added < days) {
                date.setDate(date.getDate() + 1);

                if (date.getDay() !== 0 && date.getDay() !== 6) {
                    added++;
                }
            }
        }

        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');

        deliveryInput.value = `${year}-${month}-${day}`;
        manuallyChanged = false;
    }

    conformeInput.addEventListener('change', calculateDeliveryDate);
    daysInput.addEventListener('input', calculateDeliveryDate);
    countAsInput.addEventListener('change', calculateDeliveryDate);
</script>

@endsection