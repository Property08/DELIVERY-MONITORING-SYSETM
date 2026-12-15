@extends('layouts.app')
@section('title', 'Delivery Records')
@section('content')

@php
    use Carbon\Carbon;

    $stageOptions = [
        'Awaiting delivery',
        'Delivered, for inspection',
        'Accepted (IAR issued)',
        'Recorded in stock or property',
        'For payment (DV prepared)',
        'Released for payment',
        'Rejected or deficient',
    ];

    // Quick filter chips (tugma sa dashboard cards)
    $keepSearch = array_filter(request()->only(['search', 'year']));

    $chips = [
        ['label' => 'All',                  'count' => $counts['all'],           'params' => [],                                              'active' => !request()->filled('stage') && !request()->filled('filter')],
        ['label' => 'Awaiting Delivery',    'count' => $counts['awaiting'],      'params' => ['stage' => 'Awaiting delivery'],                'active' => request('stage') === 'Awaiting delivery' && !request()->filled('filter')],
        ['label' => 'For Inspection',       'count' => $counts['inspection'],    'params' => ['stage' => 'Delivered, for inspection'],        'active' => request('stage') === 'Delivered, for inspection' && !request()->filled('filter')],
        ['label' => 'Pending',              'count' => $counts['pending'],       'params' => ['filter' => 'pending'],                         'active' => request('filter') === 'pending',        'tone' => 'warning'],
        ['label' => 'Past Deadline',        'count' => $counts['past_deadline'], 'params' => ['filter' => 'past_deadline'],                   'active' => request('filter') === 'past_deadline',  'tone' => 'warning'],
        ['label' => 'Overdue for Payment',  'count' => $counts['overdue'],       'params' => ['filter' => 'overdue'],                         'active' => request('filter') === 'overdue',        'tone' => 'danger'],
        ['label' => 'Released',             'count' => $counts['released'],      'params' => ['stage' => 'Released for payment'],             'active' => request('stage') === 'Released for payment' && !request()->filled('filter')],
    ];

    $today = Carbon::today();
@endphp

<style>
    /* ============================================================
       Delivery Records — same design language as the Dashboard
       ============================================================ */
    .dash {
        --d-ink: #0f172a;
        --d-text: #334155;
        --d-muted: #64748b;
        --d-line: #e2e8f0;
        --d-soft: #f8fafc;
        --d-navy: #0b3a63;
        --d-navy-soft: #e8f0f8;
        --d-danger: #dc2626;
        --d-warning: #d97706;
        --d-success: #059669;
        width: 100%;
    }

    /* ---------- Header ---------- */
    .dash-header {
        display: flex; justify-content: space-between; align-items: flex-end;
        gap: 16px; flex-wrap: wrap;
        padding-bottom: 18px; margin-bottom: 22px;
        border-bottom: 1px solid var(--d-line);
    }
    .dash-eyebrow {
        font-size: 11px; font-weight: 700; letter-spacing: 1.2px; text-transform: uppercase;
        color: var(--d-navy); margin-bottom: 6px;
    }
    .dash-header h1 { font-size: clamp(22px, 3vw, 28px); font-weight: 700; color: var(--d-ink); letter-spacing: -.3px; line-height: 1.15; }
    .dash-header p { color: var(--d-muted); font-size: 13.5px; margin-top: 6px; max-width: 600px; }

    /* ---------- Alerts ---------- */
    .s-alert {
        display: flex; gap: 10px; align-items: flex-start;
        padding: 12px 16px; border-radius: 10px; margin-bottom: 16px;
        font-size: 13.5px; border: 1px solid;
    }
    .s-alert i { margin-top: 2px; }
    .s-alert-success { background: #f0fdf4; color: #166534; border-color: #bbf7d0; }
    .s-alert-danger  { background: #fff1f2; color: #9f1239; border-color: #fecdd3; }
    .s-alert-danger ul { margin: 4px 0 0 16px; }

    /* ---------- Quick filter chips ---------- */
    .chips { display: flex; gap: 8px; overflow-x: auto; padding-bottom: 4px; margin-bottom: 14px; -webkit-overflow-scrolling: touch; scrollbar-width: thin; }
    .chip {
        --tone: var(--d-navy);
        display: inline-flex; align-items: center; gap: 8px; flex-shrink: 0;
        padding: 8px 14px; border-radius: 999px;
        background: #fff; border: 1px solid var(--d-line);
        font-size: 12.5px; font-weight: 600; color: var(--d-text);
        text-decoration: none; white-space: nowrap;
        transition: border-color .15s, background .15s, color .15s;
    }
    .chip:hover { border-color: #cbd5e1; background: var(--d-soft); }
    .chip-count {
        min-width: 22px; text-align: center; padding: 1px 7px; border-radius: 999px;
        font-size: 11px; font-weight: 700;
        background: #eef2f7; color: #475569;
    }
    .chip.tone-warning .chip-count { background: #fef3c7; color: #b45309; }
    .chip.tone-danger  .chip-count { background: #fee2e2; color: #b91c1c; }
    .chip.active { background: var(--d-navy); border-color: var(--d-navy); color: #fff; }
    .chip.active .chip-count { background: rgba(255, 255, 255, .2); color: #fff; }
    .chip:focus-visible { outline: 2px solid var(--d-navy); outline-offset: 2px; }

    /* ---------- Filter card ---------- */
    .filter-card {
        background: #fff; border: 1px solid var(--d-line);
        padding: 14px; border-radius: 12px; margin-bottom: 18px;
    }
    .filter-form { display: grid; grid-template-columns: minmax(220px, 1fr) 140px minmax(200px, 260px) auto auto; gap: 12px; align-items: center; }
    .search-input-wrap { position: relative; }
    .search-input-wrap i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 13px; pointer-events: none; }
    .filter-form input[type="text"], .filter-form select {
        width: 100%; height: 42px; border: 1px solid var(--d-line); border-radius: 8px;
        font-size: 13.5px; color: var(--d-ink); background: var(--d-soft); outline: none;
        transition: border-color .15s, box-shadow .15s, background .15s;
    }
    .filter-form input[type="text"] { padding: 8px 14px 8px 38px; }
    .filter-form select { padding: 8px 12px; cursor: pointer; }
    .filter-form input[type="text"]:focus, .filter-form select:focus {
        border-color: var(--d-navy); background: #fff; box-shadow: 0 0 0 3px rgba(11, 58, 99, .12);
    }
    .filter-form .btn { height: 42px; }

    /* ---------- Table card ---------- */
    .table-card { background: #fff; border: 1px solid var(--d-line); border-radius: 12px; padding: 20px 22px; transition: opacity .15s; }
    .table-card.is-loading { opacity: .55; pointer-events: none; }
    .table-heading {
        display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap;
        margin-bottom: 14px; padding-bottom: 14px; border-bottom: 1px solid var(--d-line);
    }
    .table-heading h3 { color: var(--d-ink); font-size: 15px; font-weight: 700; display: flex; align-items: center; gap: 9px; }
    .table-heading h3 i { color: var(--d-navy); font-size: 14px; }
    .record-count-pill { background: var(--d-navy-soft); color: var(--d-navy); padding: 5px 12px; border-radius: 999px; font-size: 12px; font-weight: 700; }
    .heading-right { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .btn-print {
        display: inline-flex; align-items: center; gap: 7px; padding: 6px 14px; border-radius: 999px;
        background: var(--d-navy); color: #fff; font-size: 12px; font-weight: 700; text-decoration: none;
        transition: background .15s;
    }
    .btn-print:hover { background: #082b4b; color: #fff; }

    .table-responsive { width: 100%; overflow-x: auto; border: 1px solid var(--d-line); border-radius: 10px; -webkit-overflow-scrolling: touch; }
    .delivery-table { width: 100%; min-width: 1080px; border-collapse: collapse; font-size: 13px; }
    .delivery-table th {
        background: var(--d-soft); color: #475569; padding: 12px 14px; text-align: left; white-space: nowrap;
        font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .6px;
        border-bottom: 1px solid var(--d-line);
    }
    .delivery-table td { padding: 14px; border-bottom: 1px solid #f1f5f9; color: var(--d-text); vertical-align: top; }
    .delivery-table tbody tr { transition: background .15s; }
    .delivery-table tbody tr[data-href] { cursor: pointer; }
    .delivery-table tbody tr:hover { background: var(--d-soft); }
    .delivery-table tbody tr:last-child td { border-bottom: none; }

    /* sticky action column (kapag nag-scroll sa gitna ng laki ng screen) */
    .delivery-table th:last-child, .delivery-table td:last-child {
        position: sticky; right: 0; background: #fff; box-shadow: -6px 0 10px -6px rgba(15, 23, 42, .12);
    }
    .delivery-table th:last-child { background: var(--d-soft); }
    .delivery-table tbody tr:hover td:last-child { background: var(--d-soft); }

    .cell-title { display: block; font-weight: 600; color: var(--d-ink); }
    .cell-sub   { display: block; font-size: 12px; color: var(--d-muted); margin-top: 2px; }
    .col-control .cell-title { color: var(--d-navy); white-space: nowrap; }
    .col-supplier { max-width: 300px; }
    .col-supplier .cell-sub {
        display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
    }
    .col-amount { white-space: nowrap; font-weight: 600; color: var(--d-ink); font-variant-numeric: tabular-nums; }
    .col-date   { white-space: nowrap; }

    /* ---------- Tags / badges ---------- */
    .status-badge { display: inline-flex; align-items: center; gap: 6px; padding: 5px 11px; border-radius: 999px; font-size: 11px; font-weight: 600; white-space: nowrap; }
    .status-badge::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
    .badge-released     { background: #dcfce7; color: #15803d; }
    .badge-accepted     { background: #ccfbf1; color: #0f766e; }
    .badge-pending      { background: #fef3c7; color: #b45309; }
    .badge-inspection   { background: #e0f2fe; color: #0369a1; }
    .badge-rejected     { background: #fee2e2; color: #b91c1c; }

    .tag {
        display: inline-flex; align-items: center; gap: 5px; margin-top: 6px;
        padding: 3px 9px; border-radius: 6px; font-size: 11px; font-weight: 600; white-space: nowrap;
    }
    .tag-extended { background: #dbeafe; color: #1d4ed8; }
    .tag-late     { background: #fee2e2; color: #b91c1c; }
    .tag-past     { background: #fef3c7; color: #b45309; }
    .tag-wrap { display: flex; flex-wrap: wrap; gap: 4px; }

    .doc-pill {
        display: inline-flex; align-items: center; gap: 6px; background: var(--d-soft); border: 1px solid var(--d-line);
        color: #475569; padding: 4px 10px; border-radius: 8px; font-size: 11.5px; font-weight: 600; white-space: nowrap;
    }

    /* ---------- Actions (icon only sa desktop) ---------- */
    .action-buttons { display: flex; gap: 6px; flex-wrap: nowrap; }
    .action-buttons form { display: inline-flex; }
    .btn-act {
        display: inline-flex; align-items: center; justify-content: center; gap: 6px;
        width: 32px; height: 32px; border-radius: 8px; font-size: 12px; font-weight: 600;
        text-decoration: none; border: none; cursor: pointer; transition: background .15s;
    }
    .btn-act span { display: none; }
    .btn-act-view   { background: #e0f2fe; color: #0369a1; } .btn-act-view:hover   { background: #bae6fd; }
    .btn-act-edit   { background: #fef3c7; color: #b45309; } .btn-act-edit:hover   { background: #fde68a; }
    .btn-act-delete { background: #fee2e2; color: #dc2626; } .btn-act-delete:hover { background: #fecaca; }

    .empty-state { text-align: center; padding: 48px 20px !important; color: #94a3b8 !important; }
    .empty-state i { font-size: 28px; margin-bottom: 10px; display: block; }

    .pagination-wrapper { margin-top: 18px; overflow-x: auto; }

    /* ---------- Tablet: filter wraps ---------- */
    @media (max-width: 1100px) {
        .filter-form { grid-template-columns: 1fr 1fr; }
        .search-input-wrap { grid-column: 1 / -1; }
    }

    /* ---------- Phone / small tablet: table becomes cards ---------- */
    @media (max-width: 900px) {
        .table-card { padding: 16px 14px; }
        .table-responsive { border: none; overflow: visible; border-radius: 0; }

        .delivery-table { min-width: 0; display: block; }
        .delivery-table thead { display: none; }
        .delivery-table tbody { display: block; }

        .delivery-table tbody tr {
            display: grid; grid-template-columns: 1fr 1fr; gap: 14px 16px;
            background: #fff; border: 1px solid var(--d-line); border-radius: 12px;
            padding: 16px; margin-bottom: 12px;
        }
        .delivery-table tbody tr:hover { background: #fff; }

        .delivery-table td {
            display: block; padding: 0; border: none; min-width: 0;
            position: static !important; box-shadow: none !important; background: transparent !important;
            word-break: break-word;
        }
        .delivery-table td::before {
            content: attr(data-label); display: block; margin-bottom: 4px;
            font-size: 10.5px; font-weight: 600; text-transform: uppercase; letter-spacing: .5px; color: var(--d-muted);
        }
        .delivery-table td.cell-full { grid-column: 1 / -1; }
        .delivery-table td.cell-head {
            grid-column: 1 / -1; padding-bottom: 12px; border-bottom: 1px dashed #e3e8f0;
        }
        .delivery-table td.cell-head::before { display: none; }
        .delivery-table td.cell-actions { grid-column: 1 / -1; padding-top: 12px; border-top: 1px dashed #e3e8f0; }
        .delivery-table td.cell-actions::before { display: none; }

        .col-supplier { max-width: none; }
        .col-supplier .cell-sub { display: block; -webkit-line-clamp: unset; }

        /* sa phone, may text na ulit ang action buttons */
        .action-buttons { flex-wrap: wrap; }
        .action-buttons > a, .action-buttons > form { flex: 1 1 0; }
        .btn-act { width: 100%; height: auto; padding: 10px 8px; font-size: 12px; }
        .btn-act span { display: inline; }

        .delivery-table td.empty-state { display: block; grid-column: 1 / -1; }
        .delivery-table td.empty-state::before { display: none; }
        .delivery-table tbody tr.empty-row { display: block; border: none; padding: 0; }
    }

    @media (max-width: 560px) {
        .filter-form { grid-template-columns: 1fr; }
        .filter-form .btn { width: 100%; }
        .dash-header .btn { width: 100%; }
        .delivery-table tbody tr { grid-template-columns: 1fr; }
    }

    /* ===== Shared theme: navy header, gold line ===== */
    .dash .dash-header { background: #0b2942; border: 0; border-bottom: 5px solid #c9a227; border-radius: 8px; padding: 22px 24px; margin-bottom: 18px; }
    .dash .dash-header h1, .dash .dash-header h2 { color: #fff; }
    .dash .dash-header p, .dash .dash-header .dash-eyebrow { color: #b6cde6; }
    .dash .table-card, .dash .filter-card { border-radius: 8px; border-top: 3px solid #0b2942; box-shadow: none; }
    .dash .delivery-table th, .dash .delivery-table th:last-child { background: #0b2942; color: #fff; }
    .dash .chip { border-radius: 6px; }
    @media (max-width: 560px) { .dash .dash-header { padding: 18px 16px; } }
</style>

<div class="dash">

    {{-- ===================== HEADER ===================== --}}
    <div class="dash-header">
        <div>
            <div class="dash-eyebrow">Delivery Monitoring System</div>
            <h1>Delivery Records</h1>
            <p>Manage and monitor all delivery transactions, extensions, and payment releases.</p>
        </div>

        <a href="{{ route('deliveries.create') }}" class="btn btn-primary">
            <i class="fa-solid fa-plus"></i> Add Delivery
        </a>
    </div>

    {{-- MESSAGES --}}
    @if(session('success'))
        <div class="s-alert s-alert-success">
            <i class="fa-solid fa-circle-check"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="s-alert s-alert-danger">
            <i class="fa-solid fa-circle-exclamation"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="s-alert s-alert-danger">
            <i class="fa-solid fa-circle-exclamation"></i>
            <div>
                <strong>Please check the following:</strong>
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    {{-- ===================== QUICK FILTER CHIPS ===================== --}}
    <nav class="chips" aria-label="Quick filters">
        @foreach($chips as $chip)
            <a href="{{ route('deliveries.index', array_merge($keepSearch, $chip['params'])) }}"
               class="chip {{ $chip['active'] ? 'active' : '' }} {{ isset($chip['tone']) ? 'tone-' . $chip['tone'] : '' }}"
               @if($chip['active']) aria-current="true" @endif>
                {{ $chip['label'] }}
                <span class="chip-count">{{ $chip['count'] }}</span>
            </a>
        @endforeach
    </nav>

    {{-- ===================== SEARCH AND FILTER ===================== --}}
    <div class="filter-card">
        <form action="{{ route('deliveries.index') }}" method="GET" class="filter-form">

            {{-- Laging naka-render para ma-update ng live search (walang laman = walang filter) --}}
            <input type="hidden" name="filter" value="{{ request('filter') }}">

            <div class="search-input-wrap">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" name="search"
                       placeholder="Search control no., PO no., supplier, office..."
                       value="{{ request('search') }}"
                       autocomplete="off">
            </div>

            <select name="year" aria-label="Filter by year">
                <option value="">All Years</option>
                @foreach($years as $year)
                    <option value="{{ $year }}" {{ request('year') == $year ? 'selected' : '' }}>
                        {{ $year }}
                    </option>
                @endforeach
            </select>

            <select name="stage" aria-label="Filter by stage">
                <option value="">All Stages</option>
                @foreach($stageOptions as $option)
                    <option value="{{ $option }}" {{ request('stage') == $option ? 'selected' : '' }}>
                        {{ $option }}
                    </option>
                @endforeach
            </select>

            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-filter"></i> Search
            </button>

            <a href="{{ route('deliveries.index') }}" class="btn btn-secondary">
                <i class="fa-solid fa-rotate-left"></i> Reset
            </a>

        </form>
    </div>

    {{-- ===================== DELIVERY TABLE ===================== --}}
    <div class="table-card">

        <div class="table-heading">
            <h3><i class="fa-solid fa-table-list"></i> Delivery Monitoring Records</h3>
            <div class="heading-right">
                {{-- "Print All" kapag walang search/filter, "Print Results" kapag may --}}
                @php
                    $isFiltered = request()->filled('search') || request()->filled('year') || request()->filled('stage') || request()->filled('filter');
                @endphp

                @if($deliveries->total() > 0)
                    <a href="{{ route('deliveries.print', request()->except('page')) }}" target="_blank" rel="noopener" class="btn-print">
                        <i class="fa-solid fa-print"></i> {{ $isFiltered ? 'Print Results' : 'Print All' }}
                    </a>
                @endif
                <span class="record-count-pill">Total Records: {{ $deliveries->total() }}</span>
            </div>
        </div>

        <div class="table-responsive">
            <table class="delivery-table">

                <thead>
                    <tr>
                        <th>Control No. / PO</th>
                        <th>Supplier / Item</th>
                        <th>Office / Staff</th>
                        <th>Amount</th>
                        <th>Delivery Deadline</th>
                        <th>Received by: Division</th>
                        <th>Received by: Management</th>
                        <th>Date Released</th>
                        <th>Remarks</th>
                        <th>Stage</th>
                        <th>Docs</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($deliveries as $delivery)

                        @php
                            $firstExtension = $delivery->extensions->first();
                            $originalDate   = $firstExtension ? $firstExtension->original_delivery_date : $delivery->delivery_date;
                            $extensionCount = $delivery->extensions_count ?? $delivery->extensions->count();
                            $hasExtension   = $extensionCount > 0;
                            $documentCount  = $delivery->documents_count ?? $delivery->documents()->count();

                            $currentStage = $delivery->stage ?? 'Not specified';
                            $stageLower   = strtolower($currentStage);

                            if (str_contains($stageLower, 'released')) {
                                $stageClass = 'badge-released';
                            } elseif (str_contains($stageLower, 'accepted') || str_contains($stageLower, 'stock')) {
                                $stageClass = 'badge-accepted';
                            } elseif (str_contains($stageLower, 'inspection') || str_contains($stageLower, 'dv prepared')) {
                                $stageClass = 'badge-inspection';
                            } elseif (str_contains($stageLower, 'rejected') || str_contains($stageLower, 'deficient')) {
                                $stageClass = 'badge-rejected';
                            } else {
                                $stageClass = 'badge-pending';
                            }

                            // Late indicator
                            $deadline  = $delivery->delivery_date ? Carbon::parse($delivery->delivery_date)->startOfDay() : null;
                            $delivered = $delivery->date_delivered ? Carbon::parse($delivery->date_delivered)->startOfDay() : null;
                            $lateTag   = null;

                            if ($deadline) {
                                if ($delivered && $delivered->gt($deadline)) {
                                    $lateTag = ['tag-late', 'Delivered ' . (int) $deadline->diffInDays($delivered, true) . ' day(s) late'];
                                } elseif (!$delivered && $deadline->lt($today) && str_contains($stageLower, 'awaiting')) {
                                    $lateTag = ['tag-past', 'Past deadline · ' . (int) $deadline->diffInDays($today, true) . ' day(s)'];
                                }
                            }
                        @endphp

                        <tr data-href="{{ route('deliveries.show', $delivery->id) }}">

                            <td data-label="Control No. / PO" class="col-control cell-head">
                                <span class="cell-title">{{ $delivery->control_no ?? '—' }}</span>
                                <span class="cell-sub">PO: {{ $delivery->po_number ?? '—' }}</span>
                            </td>

                            <td data-label="Supplier / Item" class="col-supplier cell-full">
                                <span class="cell-title">{{ $delivery->supplier_name ?? '—' }}</span>
                                <span class="cell-sub">{{ $delivery->item_description ?? '—' }}</span>
                            </td>

                            <td data-label="Office / Staff">
                                <span class="cell-title" style="font-weight:500;">{{ $delivery->office_division ?? '—' }}</span>
                                <span class="cell-sub">{{ $delivery->responsible_staff ?? '—' }}</span>
                            </td>

                            <td data-label="Amount" class="col-amount">₱{{ number_format((float)($delivery->contract_amount ?? 0), 2) }}</td>

                            <td data-label="Delivery Deadline" class="col-date">
                                <span class="cell-title" style="font-weight:500;">
                                    {{ $delivery->delivery_date ? Carbon::parse($delivery->delivery_date)->format('M d, Y') : '—' }}
                                </span>

                                @if($hasExtension)
                                    <span class="cell-sub">
                                        Original: {{ $originalDate ? Carbon::parse($originalDate)->format('M d, Y') : '—' }}
                                    </span>
                                @endif

                                @if($hasExtension || $lateTag)
                                    <div class="tag-wrap">
                                        @if($hasExtension)
                                            <span class="tag tag-extended"><i class="fa-solid fa-calendar-plus"></i> Extended ×{{ $extensionCount }}</span>
                                        @endif
                                        @if($lateTag)
                                            <span class="tag {{ $lateTag[0] }}"><i class="fa-solid fa-triangle-exclamation"></i> {{ $lateTag[1] }}</span>
                                        @endif
                                    </div>
                                @endif
                            </td>

                            <td data-label="Received by: Division">
                                <span class="cell-title" style="font-weight:500;">{{ data_get($delivery, 'received_by_division') ?? data_get($delivery, 'received_by_division_name') ?? '—' }}</span>
                            </td>

                            <td data-label="Received by: Management">
                                <span class="cell-title" style="font-weight:500;">{{ data_get($delivery, 'received_by_management') ?? data_get($delivery, 'received_by_management_name') ?? '—' }}</span>
                            </td>

                            @php
                                // Gamitin ang date_released mula sa migration; fallback kung may lumang value.
                                $releasedDate = $delivery->date_released ?: $delivery->date_released_for_payment;
                            @endphp
                            <td data-label="Date Released" class="col-date">
                                {{ $releasedDate ? Carbon::parse($releasedDate)->format('M d, Y') : '—' }}
                            </td>

                            <td data-label="Remarks">
                                <span class="cell-sub" style="margin-top:0;">{{ data_get($delivery, 'remarks') ?? data_get($delivery, 'delivery_remarks') ?? '—' }}</span>
                            </td>

                            <td data-label="Stage">
                                <span class="status-badge {{ $stageClass }}">{{ $currentStage }}</span>
                            </td>

                            <td data-label="Documents">
                                <span class="doc-pill"><i class="fa-regular fa-file-lines"></i> {{ $documentCount }} file(s)</span>
                            </td>

                            <td data-label="Action" class="cell-actions">
                                <div class="action-buttons">
                                    <a href="{{ route('deliveries.show', $delivery->id) }}" class="btn-act btn-act-view" title="View Details" aria-label="View Details">
                                        <i class="fa-solid fa-eye"></i> <span>View</span>
                                    </a>

                                    <a href="{{ route('deliveries.edit', $delivery->id) }}" class="btn-act btn-act-edit" title="Edit Record" aria-label="Edit Record">
                                        <i class="fa-solid fa-pen"></i> <span>Edit</span>
                                    </a>

                                    <form action="{{ route('deliveries.destroy', $delivery->id) }}" method="POST" class="delete-form">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-act btn-act-delete delete-button" title="Move to Recycle Bin" aria-label="Move to Recycle Bin">
                                            <i class="fa-solid fa-trash"></i> <span>Delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>

                    @empty
                        <tr class="empty-row">
                            <td colspan="12" class="empty-state">
                                <i class="fa-solid fa-folder-open"></i>
                                No delivery records found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>

            </table>
        </div>

        {{-- PAGINATION --}}
        <div class="pagination-wrapper">
            {{ $deliveries->links() }}
        </div>

    </div>

</div>

{{-- SWEETALERT DELETE CONFIRMATION --}}
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    var form = document.querySelector('.filter-form');
    if (!form) { return; }

    var searchInput = form.querySelector('input[name="search"]');
    var stageSelect = form.querySelector('select[name="stage"]');
    var yearSelect  = form.querySelector('select[name="year"]');
    var filterInput = form.querySelector('input[name="filter"]');
    if (!searchInput || !yearSelect || !stageSelect || !filterInput) { return; }

    var typingTimer = null;
    var controller = null;

    /* ============================================================
       LIVE SEARCH (AJAX) — table at chips lang ang nire-refresh
       ============================================================ */

    // Buuin ang URL mula sa laman ng form (walang laman = hindi isasama)
    function buildUrl() {
        var params = new URLSearchParams();
        var values = {
            search: searchInput.value.trim(),
            year:   yearSelect.value,
            stage:  stageSelect.value,
            filter: filterInput.value
        };

        Object.keys(values).forEach(function (key) {
            if (values[key]) { params.set(key, values[key]); }
        });

        var qs = params.toString();
        return form.action + (qs ? '?' + qs : '');
    }

    // Ipasok sa form ang laman ng URL (para sa chips, pagination, back button)
    function syncForm(url) {
        var params = new URL(url, window.location.origin).searchParams;

        // Huwag galawin ang search box habang nagta-type pa ang user
        if (document.activeElement !== searchInput) {
            searchInput.value = params.get('search') || '';
        }
        yearSelect.value  = params.get('year') || '';
        stageSelect.value = params.get('stage') || '';
        filterInput.value = params.get('filter') || '';
    }

    // mode: 'push' (bagong history entry), 'replace' (habang nagta-type), null (back button)
    function load(url, mode) {
        if (controller) { controller.abort(); }
        controller = new AbortController();

        var currentCard = document.querySelector('.table-card');
        if (currentCard) { currentCard.classList.add('is-loading'); }

        fetch(url, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            signal: controller.signal
        })
        .then(function (response) {
            if (!response.ok) { throw new Error('HTTP ' + response.status); }
            return response.text();
        })
        .then(function (html) {
            var doc      = new DOMParser().parseFromString(html, 'text/html');
            var newCard  = doc.querySelector('.table-card');
            var newChips = doc.querySelector('.chips');

            // Kung hindi table page ang bumalik (hal. na-logout), mag-full reload na lang
            if (!newCard || !newChips) {
                window.location.href = url;
                return;
            }

            var oldCard = document.querySelector('.table-card');
            var oldChips = document.querySelector('.chips');
            if (!oldCard || !oldChips) {
                window.location.href = url;
                return;
            }

            oldCard.replaceWith(newCard);
            oldChips.replaceWith(newChips);

            if (mode === 'push')    { history.pushState({}, '', url); }
            if (mode === 'replace') { history.replaceState({}, '', url); }

            syncForm(url);
        })
        .catch(function (error) {
            if (error.name === 'AbortError') { return; } // napalitan ng mas bagong request
            window.location.href = url;                  // fallback: normal page load
        });
    }

    // Habang nagta-type: maghintay ng 350ms bago mag-search
    searchInput.addEventListener('input', function () {
        clearTimeout(typingTimer);
        typingTimer = setTimeout(function () {
            load(buildUrl(), 'replace');
        }, 350);
    });

    // Pagpalit ng Year: agad
    yearSelect.addEventListener('change', function () {
        clearTimeout(typingTimer);
        load(buildUrl(), 'push');
    });

    // Pagpalit ng Stage: agad
    stageSelect.addEventListener('change', function () {
        clearTimeout(typingTimer);
        load(buildUrl(), 'push');
    });

    // Enter / Search button: gumagana pa rin, pero walang page reload
    form.addEventListener('submit', function (event) {
        event.preventDefault();
        clearTimeout(typingTimer);
        load(buildUrl(), 'push');
    });

    // Back / Forward button ng browser
    window.addEventListener('popstate', function () {
        load(window.location.href, null);
    });

    /* ============================================================
       EVENT DELEGATION — gumagana pa rin kahit napalitan ang table
       ============================================================ */

    document.addEventListener('click', function (event) {
        var target = event.target instanceof Element ? event.target : event.target.parentElement;
        if (!target) { return; }

        // Reset button
        var resetLink = target.closest('.filter-form a.btn-secondary');
        if (resetLink) {
            event.preventDefault();
            clearTimeout(typingTimer);
            searchInput.value = '';
            yearSelect.value = '';
            stageSelect.value = '';
            filterInput.value = '';
            load(resetLink.href, 'push');
            return;
        }

        // Chips at pagination links
        var link = target.closest('.chips a, .pagination-wrapper a');
        if (link) {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.button !== 0) { return; }
            event.preventDefault();
            clearTimeout(typingTimer);
            load(link.href, 'push');

            if (link.closest('.pagination-wrapper')) {
                var card = document.querySelector('.table-card');
                if (card) { card.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
            }
            return;
        }

        // Click kahit saan sa row para buksan ang Delivery Details
        var row = target.closest('tr[data-href]');
        if (row) {
            if (target.closest('a, button, form')) { return; }
            if (window.getSelection && window.getSelection().toString()) { return; } // may piniling text
            window.location.href = row.dataset.href;
        }
    });

    // Delete confirmation (delegated)
    document.addEventListener('submit', function (event) {
        var deleteForm = event.target.closest('.delete-form');
        if (!deleteForm) { return; }

        event.preventDefault();

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Are you sure?',
                text: 'This delivery record will be moved to the Recycle Bin.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Yes, delete it!',
                cancelButtonText: 'Cancel'
            }).then(function (result) {
                if (result.isConfirmed) { deleteForm.submit(); }
            });
        } else if (confirm('Are you sure you want to move this record to the Recycle Bin?')) {
            deleteForm.submit();
        }
    });
});
</script>

@endsection