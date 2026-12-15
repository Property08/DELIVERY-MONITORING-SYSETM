@extends('layouts.app')
@section('title', 'Edit Delivery')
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

    // Panatilihin ang lumang unit ng record kahit wala sa listahan
    if (filled($delivery->unit) && !in_array($delivery->unit, $units, true)) {
        $units[] = $delivery->unit;
    }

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

    $d = fn ($value) => $value
        ? \Carbon\Carbon::parse($value)->format('Y-m-d')
        : '';

    $selectedSupplierId = old('supplier_id', $delivery->supplier_id);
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
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .page-header p {
        color: var(--muted);
        font-size: 13.5px;
    }

    .ctrl-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #e0f2fe;
        color: var(--primary-dark);
        padding: 5px 12px;
        border-radius: 999px;
        font-size: 12.5px;
        font-weight: 600;
        letter-spacing: 0;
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
        transition: border-color .2s, box-shadow .2s;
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

    .field .is-invalid {
        border-color: #ef4444;
        background: #fffafa;
    }

    .field .is-invalid:focus {
        box-shadow: 0 0 0 3px rgba(239, 68, 68, .15);
    }

    .field input[readonly] {
        background: #f8fafc;
        color: #475569;
        cursor: default;
    }

    .field-hint {
        color: #64748b;
        font-size: 11.5px;
        font-weight: 400;
        line-height: 1.5;
    }

    .supplier-link {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: var(--primary);
        text-decoration: none;
        font-size: 12px;
        font-weight: 600;
        margin-top: 2px;
    }

    .supplier-link:hover {
        text-decoration: underline;
    }

    .error {
        color: #dc2626;
        font-size: 12px;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .error::before {
        content: '\f06a';
        font-family: 'Font Awesome 6 Free';
        font-weight: 900;
        font-size: 11px;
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
    .field .is-empty { background: #fffbeb; border-color: #f59e0b; border-left-width: 4px; }
</style>

<div class="page-header">
    <div>
        <h1>
            Edit Delivery

            @if($delivery->control_no)
                <span class="ctrl-chip">
                    <i class="fa-solid fa-hashtag"></i>
                    {{ $delivery->control_no }}
                </span>
            @endif
        </h1>

        <p>Update the delivery transaction information.</p>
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
                <strong>Please check the form. Some information needs correction.</strong>

                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <form action="{{ route('deliveries.update', $delivery) }}" method="POST">
        @csrf
        @method('PUT')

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
                    @if($delivery->control_no)
                        <input type="text" value="{{ $delivery->control_no }}" readonly>
                    @else
                        <label style="display:flex;align-items:center;gap:10px;min-height:44px;font-weight:400;font-size:14px;cursor:pointer;">
                        <input type="checkbox" name="assign_control_no" value="1"
                               style="width:18px;height:18px;min-height:0;"
                               @checked(old('assign_control_no'))>
                        Assign Control No. (also serves as IAR No.)
                    </label>
                    @endif
                </div>

                <label class="field">
                    <span>PO or Contract No. <span class="req">*</span></span>
                    <input type="text" name="po_number"
                           value="{{ old('po_number', $delivery->po_number) }}"
                           class="@error('po_number') is-invalid @enderror"
                           required>
                    @error('po_number')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </label>

                <label class="field">
                    <span>PO Date</span>

                    <input
                        type="date"
                        name="po_date"
                        value="{{ old('po_date', $d($delivery->po_date)) }}"
                    >
                </label>

                {{-- SUPPLIER DROPDOWN --}}
                <label class="field span-2">
                    <span>Registered Supplier</span>

                    <select
                        name="supplier_id"
                        id="supplier_id"
                        class="@error('supplier_id') is-invalid @enderror"
                    >
                        <option value="">Select Registered Supplier</option>

                        @foreach($suppliers as $supplier)
                            <option
                                value="{{ $supplier->id }}"
                                data-name="{{ $supplier->supplier_name }}"
                                data-tin="{{ $supplier->tin }}"
                                data-address="{{ $supplier->address }}"
                                data-contact="{{ $supplier->contact_number }}"
                                @selected((string) $selectedSupplierId === (string) $supplier->id)
                            >
                                {{ $supplier->supplier_name }} — TIN: {{ $supplier->tin }}
                            </option>
                        @endforeach
                    </select>

                    @error('supplier_id')
                        <div class="error">{{ $message }}</div>
                    @enderror

                    <span class="field-hint">
                        Select a supplier to automatically fill in the supplier information below.
                    </span>

                    <a href="{{ route('suppliers.create') }}" target="_blank" class="supplier-link">
                        <i class="fa-solid fa-plus-circle"></i>
                        Add New Supplier
                    </a>
                </label>

                <label class="field">
                    <span>Supplier Name <span class="req">*</span></span>

                    <input
                        type="text"
                        name="supplier_name"
                        id="supplier_name"
                        value="{{ old('supplier_name', $delivery->supplier_name) }}"
                        class="@error('supplier_name') is-invalid @enderror"
                        placeholder="Supplier name"
                        required
                    >

                    @error('supplier_name')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </label>

                <label class="field">
                    <span>Supplier TIN</span>

                    <input
                        type="text"
                        name="supplier_tin"
                        id="supplier_tin"
                        list="supplier_tin_list"
                        value="{{ old('supplier_tin', $delivery->supplier_tin) }}"
                        class="@error('supplier_tin') is-invalid @enderror"
                        placeholder="Enter or select TIN"
                    >

                    <datalist id="supplier_tin_list">
                        @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->tin }}">
                                {{ $supplier->supplier_name }}
                            </option>
                        @endforeach
                    </datalist>

                    @error('supplier_tin')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </label>

                <label class="field span-2">
                    <span>Supplier Address</span>

                    <input
                        type="text"
                        name="supplier_address"
                        id="supplier_address"
                        value="{{ old('supplier_address', $delivery->supplier_address) }}"
                        class="@error('supplier_address') is-invalid @enderror"
                        placeholder="Supplier complete address"
                    >

                    @error('supplier_address')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </label>

                <label class="field span-2">
                    <span>Supplier Contact Number</span>

                    <input
                        type="text"
                        name="supplier_contact_number"
                        id="supplier_contact_number"
                        value="{{ old('supplier_contact_number', $delivery->supplier_contact_number) }}"
                        class="@error('supplier_contact_number') is-invalid @enderror"
                        placeholder="Supplier contact number"
                    >

                    @error('supplier_contact_number')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </label>

                <label class="field">
                    <span>Office / Division</span>

                    <input
                        type="text"
                        name="office_division"
                        value="{{ old('office_division', $delivery->office_division) }}"
                    >
                </label>

                <label class="field">
                    <span>Responsible Staff</span>

                    <input
                        type="text"
                        name="responsible_staff"
                        value="{{ old('responsible_staff', $delivery->responsible_staff) }}"
                    >
                </label>

                <label class="field">
                    <span>Contract Amount (₱)</span>

                    <input
                        type="number"
                        step="0.01"
                        min="0"
                        name="contract_amount"
                        value="{{ old('contract_amount', $delivery->contract_amount) }}"
                        inputmode="decimal"
                        placeholder="0.00"
                        class="@error('contract_amount') is-invalid @enderror"
                    >

                    @error('contract_amount')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </label>

                <label class="field">
                    <span>Conforme Date</span>

                    <input
                        type="date"
                        name="conforme_date"
                        value="{{ old('conforme_date', $d($delivery->conforme_date)) }}"
                    >
                </label>

                <label class="field">
                    <span>Number of Days</span>

                    <input
                        type="number"
                        min="0"
                        name="number_of_days"
                        value="{{ old('number_of_days', $delivery->number_of_days) }}"
                        inputmode="numeric"
                    >
                </label>

                <label class="field">
                    <span>Count As</span>

                    <select name="count_as">
                        <option value="">Select</option>

                        <option
                            value="Calendar Days"
                            @selected(old('count_as', $delivery->count_as) == 'Calendar Days')
                        >
                            Calendar Days
                        </option>

                        <option
                            value="Working Days"
                            @selected(old('count_as', $delivery->count_as) == 'Working Days')
                        >
                            Working Days
                        </option>
                    </select>
                </label>

                <label class="field">
                    <span>Delivery Date <span class="req">*</span></span>

                    <input
                        type="date"
                        name="delivery_date"
                        value="{{ old('delivery_date', $d($delivery->delivery_date)) }}"
                        class="@error('delivery_date') is-invalid @enderror"
                        required
                    >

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
                    <span>Item / Description <span class="req">*</span></span>

                    <input
                        type="text"
                        name="item_description"
                        value="{{ old('item_description', $delivery->item_description) }}"
                        class="@error('item_description') is-invalid @enderror"
                        required
                    >

                    @error('item_description')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </label>

                <label class="field">
                    <span>Quantity <span class="req">*</span></span>

                    <input
                        type="number"
                        step="any"
                        min="0"
                        name="quantity"
                        value="{{ old('quantity', $delivery->quantity) }}"
                        class="@error('quantity') is-invalid @enderror"
                        required
                    >

                    @error('quantity')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </label>

                <label class="field">
                    <span>Unit <span class="req">*</span></span>

                    <select
                        name="unit"
                        class="@error('unit') is-invalid @enderror"
                        required
                    >
                        <option value="">Select Unit</option>

                        @foreach($units as $unit)
                            <option
                                value="{{ $unit }}"
                                @selected(old('unit', $delivery->unit) == $unit)
                            >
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

                    <select
                        name="classification"
                        class="@error('classification') is-invalid @enderror"
                        required
                    >
                        @foreach($classifications as $classification)
                            <option
                                value="{{ $classification }}"
                                @selected(strcasecmp((string) old('classification', $delivery->classification), $classification) === 0)
                            >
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

                    <select
                        name="uacs_category"
                        class="@error('uacs_category') is-invalid @enderror"
                    >
                        <option value="">Select UACS Category</option>

                        @foreach($categories as $code => $description)
                            <option
                                value="{{ $code }} - {{ $description }}"
                                @selected(old('uacs_category', $delivery->uacs_category) == "$code - $description")
                            >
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

                    <select
                        name="stage"
                        class="@error('stage') is-invalid @enderror"
                        required
                    >
                        @foreach($stages as $stage)
                            <option
                                value="{{ $stage }}"
                                @selected(old('stage', $delivery->stage) == $stage)
                            >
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
                    <span>ORS / BURS No.</span>

                    <input
                        type="text"
                        name="ors_burs_no"
                        value="{{ old('ors_burs_no', $delivery->ors_burs_no) }}"
                    >
                </label>

                <label class="field">
                    <span>Invoice No.</span>

                    <input
                        type="text"
                        name="invoice_no"
                        value="{{ old('invoice_no', $delivery->invoice_no) }}"
                    >
                </label>

                <label class="field">
                    <span>Invoice Date</span>

                    <input
                        type="date"
                        name="invoice_date"
                        value="{{ old('invoice_date', $d($delivery->invoice_date)) }}"
                    >
                </label>

                <label class="field">
                    <span>Delivery Receipt No.</span>

                    <input
                        type="text"
                        name="delivery_receipt_no"
                        value="{{ old('delivery_receipt_no', $delivery->delivery_receipt_no) }}"
                    >
                </label>

                <label class="field">
                    <span>Date Delivered</span>

                    <input
                        type="date"
                        name="date_delivered"
                        value="{{ old('date_delivered', $d($delivery->date_delivered)) }}"
                    >
                </label>

                <label class="field">
                    <span>Received By</span>

                    <input
                        type="text"
                        name="received_by"
                        value="{{ old('received_by', $delivery->received_by) }}"
                    >
                </label>

                <label class="field">
                    <span>IAR No.</span>
                    <input type="text" value="{{ $delivery->iar_no }}" placeholder="Automatically generated once a Control No. is assigned" readonly>
                </label>

                <label class="field">
                    <span>IAR Date</span>
                    <input type="text" value="{{ $delivery->iar_date?->format('M d, Y') }}" placeholder="Automatically generated once a Control No. is assigned" readonly>
                </label>

                <label class="field">
                    <span>RIS No.</span>

                    <input
                        type="text"
                        name="ris_no"
                        value="{{ old('ris_no', $delivery->ris_no) }}"
                    >
                </label>

                <label class="field">
                    <span>RIS Date</span>

                    <input
                        type="date"
                        name="ris_date"
                        value="{{ old('ris_date', $d($delivery->ris_date)) }}"
                    >
                </label>

                <label class="field">
                    <span>ICS No.</span>

                    <input
                        type="text"
                        name="ics_no"
                        value="{{ old('ics_no', $delivery->ics_no) }}"
                    >
                </label>

                <label class="field">
                    <span>PAR No.</span>

                    <input
                        type="text"
                        name="par_no"
                        value="{{ old('par_no', $delivery->par_no) }}"
                    >
                </label>

                <label class="field">
                    <span>DV No.</span>

                    <input
                        type="text"
                        name="dv_no"
                        value="{{ old('dv_no', $delivery->dv_no) }}"
                    >
                </label>

                <label class="field">
                    <span>Date Released for Payment</span>

                    <input
                        type="date"
                        name="date_released_for_payment"
                        value="{{ old('date_released_for_payment', $d($delivery->date_released_for_payment)) }}"
                    >
                </label>

                <label class="field">
                    <span>Date Released</span>

                    <input
                        type="date"
                        name="date_released"
                        value="{{ old('date_released', $d($delivery->date_released)) }}"
                        class="@error('date_released') is-invalid @enderror"
                    >

                    @error('date_released')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </label>

                <label class="field">
                    <span>Received By (Division)</span>

                    <input
                        type="text"
                        name="received_by_division"
                        value="{{ old('received_by_division', $delivery->received_by_division) }}"
                        class="@error('received_by_division') is-invalid @enderror"
                    >

                    @error('received_by_division')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </label>

                <label class="field">
                    <span>Received By (Management)</span>

                    <input
                        type="text"
                        name="received_by_management"
                        value="{{ old('received_by_management', $delivery->received_by_management) }}"
                        class="@error('received_by_management') is-invalid @enderror"
                    >

                    @error('received_by_management')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </label>

                <label class="field span-all">
                    <span>Remarks</span>

                    <textarea
                        name="remarks"
                        rows="4"
                        placeholder="Optional notes about this delivery..."
                    >{{ old('remarks', $delivery->remarks) }}</textarea>
                </label>

            </div>
        </section>

        <div class="form-actions">
            <a href="{{ route('deliveries.index') }}" class="btn btn-secondary">
                Cancel
            </a>

            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-floppy-disk"></i>
                Update Delivery
            </button>
        </div>

    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const supplierSelect = document.getElementById('supplier_id');
    const supplierName = document.getElementById('supplier_name');
    const supplierTin = document.getElementById('supplier_tin');
    const supplierAddress = document.getElementById('supplier_address');
    const supplierContact = document.getElementById('supplier_contact_number');

    if (!supplierSelect) {
        return;
    }

    // Fill supplier details from the selected registered supplier.
    function fillSupplierDetails() {

        const selectedOption = supplierSelect.options[supplierSelect.selectedIndex];

        if (!supplierSelect.value) {
            return;
        }

        supplierName.value = selectedOption.dataset.name || '';
        supplierTin.value = selectedOption.dataset.tin || '';
        supplierAddress.value = selectedOption.dataset.address || '';
        supplierContact.value = selectedOption.dataset.contact || '';
    }

    // When a supplier is selected from the dropdown.
    supplierSelect.addEventListener('change', function () {
        fillSupplierDetails();
    });

    // Search the registered supplier using the entered TIN.
    supplierTin.addEventListener('change', function () {

        const enteredTin = this.value.trim().replace(/\s/g, '');

        if (!enteredTin) {
            return;
        }

        let supplierFound = false;

        Array.from(supplierSelect.options).forEach(function (option) {

            const registeredTin = (option.dataset.tin || '')
                .trim()
                .replace(/\s/g, '');

            if (registeredTin && registeredTin === enteredTin) {

                supplierSelect.value = option.value;

                fillSupplierDetails();

                supplierFound = true;
            }
        });

        // If the TIN is not registered, allow the user to keep
        // the manually entered supplier information.
        if (!supplierFound) {
            supplierSelect.value = '';
        }
    });

    // Fill details on initial page load only when a supplier is selected.
    // This keeps existing supplier snapshots for older records.
    if (supplierSelect.value) {
        fillSupplierDetails();
    }

});
</script>

<script>
// Amber ang field na wala pang laman (hindi kasama ang Remarks at read-only)
document.querySelectorAll('.form-section .field input, .form-section .field select, .form-section .field textarea').forEach(function (el) {
    if (el.type === 'hidden' || el.readOnly || el.name === 'remarks') return;
    var mark = function () { el.classList.toggle('is-empty', !el.value.trim()); };
    el.addEventListener('input', mark);
    el.addEventListener('change', mark);
    mark();
});
</script>
@endsection