@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')

<style>
    /* ============================================================
       Dashboard — modern minimal, formal government look
       ============================================================ */
    .dash {
        --d-ink: #0f172a;
        --d-text: #334155;
        --d-muted: #64748b;
        --d-line: #e2e8f0;
        --d-soft: #f8fafc;
        --d-navy: #0b3a63;
        --d-danger: #dc2626;
        --d-warning: #d97706;
        --d-info: #0369a1;
        --d-success: #059669;
    }

    /* ---------- Header ---------- */
    .dash-header {
        display: flex; justify-content: space-between; align-items: flex-end;
        gap: 16px; flex-wrap: wrap;
        padding-bottom: 18px; margin-bottom: 24px;
        border-bottom: 1px solid var(--d-line);
    }
    .dash-eyebrow {
        font-size: 11px; font-weight: 700; letter-spacing: 1.2px; text-transform: uppercase;
        color: var(--d-navy); margin-bottom: 6px;
    }
    .dash-header h1 {
        font-size: clamp(22px, 3vw, 28px); font-weight: 700;
        color: var(--d-ink); letter-spacing: -.3px; line-height: 1.15;
    }
    .dash-header p { color: var(--d-muted); font-size: 13.5px; margin-top: 6px; max-width: 560px; }
    .dash-header-right { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
    .date-chip {
        display: inline-flex; align-items: center; gap: 8px;
        padding: 8px 14px; border-radius: 8px;
        border: 1px solid var(--d-line); background: #fff;
        font-size: 12.5px; font-weight: 600; color: var(--d-text);
    }
    .date-chip i { color: var(--d-navy); }

    /* ---------- KPI cards ---------- */
    .dashboard-cards {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 16px; margin-bottom: 24px;
    }
    @supports (width: min(100%, 1px)) {
        .dashboard-cards { grid-template-columns: repeat(auto-fit, minmax(min(100%, 220px), 1fr)); }
    }

    .dashboard-card {
        --accent: var(--d-navy); --accent-bg: #e8f0f8;
        position: relative; overflow: hidden;
        background: #fff; border: 1px solid var(--d-line); border-radius: 12px;
        padding: 18px 20px 16px;
        display: flex; align-items: flex-start; justify-content: space-between; gap: 12px;
        transition: transform .18s, box-shadow .18s, border-color .18s;

        text-decoration: none; color: inherit; cursor: pointer;
        -webkit-tap-highlight-color: transparent;
        -webkit-touch-callout: none;
        user-select: none; -webkit-user-select: none;
    }
    .dashboard-card::before {           /* manipis na accent sa itaas */
        content: ''; position: absolute; left: 0; right: 0; top: 0; height: 3px; background: var(--accent);
    }
    .dashboard-card:hover { transform: translateY(-2px); box-shadow: 0 8px 22px rgba(15, 23, 42, .08); border-color: #cbd5e1; }
    .dashboard-card:active { transform: scale(.98); }
    .dashboard-card:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }

    .card-primary { --accent: #0b3a63; --accent-bg: #e8f0f8; }
    .card-info    { --accent: #0369a1; --accent-bg: #e0f2fe; }
    .card-warning { --accent: #d97706; --accent-bg: #fef3c7; }
    .card-danger  { --accent: #dc2626; --accent-bg: #fee2e2; }
    .card-success { --accent: #059669; --accent-bg: #dcfce7; }
    .card-slate   { --accent: #475569; --accent-bg: #f1f5f9; }

    .card-body h3 {
        color: var(--d-muted); font-size: 11px; font-weight: 600;
        text-transform: uppercase; letter-spacing: .8px; margin-bottom: 10px;
    }
    .card-body h2 {
        color: var(--d-ink); font-size: clamp(28px, 3vw, 34px); font-weight: 700;
        line-height: 1; letter-spacing: -.8px; font-variant-numeric: tabular-nums;
    }
    .card-icon {
        width: 38px; height: 38px; border-radius: 10px; flex-shrink: 0;
        display: grid; place-items: center; font-size: 15px;
        background: var(--accent-bg); color: var(--accent);
    }

    /* ---------- Card preview (hover / long-press) ---------- */
    .card-preview {
        position: fixed; z-index: 1000;
        width: 290px; max-width: calc(100vw - 20px);
        background: #fff; border: 1px solid var(--d-line);
        border-radius: 12px; padding: 14px 16px;
        box-shadow: 0 14px 34px rgba(15, 23, 42, .16);
        opacity: 0; transform: translateY(6px) scale(.98);
        pointer-events: none;
        transition: opacity .15s ease, transform .15s ease;
    }
    .card-preview.show { opacity: 1; transform: none; }
    .pv-title {
        display: flex; justify-content: space-between; align-items: center; gap: 10px;
        font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .6px;
        color: var(--d-muted); padding-bottom: 8px; margin-bottom: 6px;
        border-bottom: 1px solid var(--d-line);
    }
    .pv-title span { color: var(--d-ink); font-size: 15px; letter-spacing: 0; }
    .pv-row { display: flex; flex-direction: column; padding: 7px 0; border-bottom: 1px dashed #eef1f6; }
    .pv-row:last-of-type { border-bottom: none; }
    .pv-row strong { font-size: 13px; color: var(--d-navy); }
    .pv-row span { font-size: 12px; color: var(--d-muted); }
    .pv-empty { font-size: 12.5px; color: #94a3b8; font-style: italic; padding: 8px 0; }
    .pv-foot { margin-top: 6px; font-size: 11px; color: #94a3b8; }

    /* ---------- Panels ---------- */
    .dash-grid {
        display: grid; grid-template-columns: minmax(0, 1.15fr) minmax(0, 1fr);
        gap: 16px; margin-bottom: 24px; align-items: start;
    }
    .panel {
        background: #fff; border: 1px solid var(--d-line); border-radius: 12px;
        padding: 20px 22px;
    }
    .panel-head {
        display: flex; justify-content: space-between; align-items: center; gap: 12px;
        margin-bottom: 14px;
    }
    .panel-head h2 { font-size: 15px; font-weight: 700; color: var(--d-ink); display: flex; align-items: center; gap: 8px; }
    .panel-count {
        font-size: 11.5px; font-weight: 700; padding: 2px 9px; border-radius: 999px;
        background: #fee2e2; color: var(--d-danger);
    }
    .panel-count.ok { background: #dcfce7; color: var(--d-success); }
    .view-all { font-size: 13px; color: var(--d-navy); text-decoration: none; font-weight: 600; white-space: nowrap; }
    .view-all:hover { text-decoration: underline; }

    /* ---------- Alerts ---------- */
    .alert-group { padding: 12px 0; border-top: 1px solid var(--d-line); }
    .alert-group:first-of-type { border-top: none; padding-top: 0; }
    .alert-group-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 8px; }
    .alert-label { display: flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 600; color: var(--d-ink); }
    .dot { width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0; background: var(--lv); }
    .lv-danger  { --lv: var(--d-danger); }
    .lv-warning { --lv: var(--d-warning); }
    .lv-info    { --lv: var(--d-info); }
    .alert-num {
        font-size: 12px; font-weight: 700; min-width: 26px; text-align: center;
        padding: 2px 8px; border-radius: 999px; color: var(--lv);
        background: color-mix(in srgb, var(--lv) 12%, #fff);
    }
    .alert-hint { font-size: 12px; color: var(--d-muted); margin: -4px 0 8px 16px; }
    .alert-item {
        display: flex; justify-content: space-between; align-items: center; gap: 12px;
        padding: 9px 12px; margin-left: 16px; border-radius: 8px;
        text-decoration: none; color: inherit; border: 1px solid transparent;
        transition: background .15s, border-color .15s;
    }
    .alert-item:hover { background: var(--d-soft); border-color: var(--d-line); }
    .alert-item .a-main { min-width: 0; }
    .alert-item strong { display: block; font-size: 13px; color: var(--d-navy); }
    .alert-item span.a-sub { display: block; font-size: 12px; color: var(--d-muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .alert-item .a-meta { font-size: 11.5px; font-weight: 600; color: var(--lv); white-space: nowrap; }
    .alert-none { margin-left: 16px; font-size: 12.5px; color: #94a3b8; font-style: italic; }

    /* ---------- Timeline ---------- */
    .timeline { list-style: none; margin: 0; padding: 0; position: relative; }
    .timeline::before {
        content: ''; position: absolute; left: 13px; top: 6px; bottom: 6px; width: 1px; background: var(--d-line);
    }
    .tl-item { position: relative; display: flex; gap: 14px; padding: 8px 0; }
    .tl-tag {
        position: relative; z-index: 1; flex-shrink: 0;
        width: 27px; height: 27px; border-radius: 50%;
        display: grid; place-items: center;
        background: #fff; border: 1px solid var(--d-line);
        font-size: 8.5px; font-weight: 800; letter-spacing: .2px; color: var(--d-navy);
    }
    .tl-item.is-new .tl-tag { background: var(--d-navy); border-color: var(--d-navy); color: #fff; }
    .tl-body { min-width: 0; flex: 1; text-decoration: none; color: inherit; }
    .tl-text { font-size: 13px; color: var(--d-ink); font-weight: 500; }
    .tl-text b { color: var(--d-navy); font-weight: 700; }
    .tl-sub { font-size: 12px; color: var(--d-muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .tl-time { font-size: 11.5px; color: #94a3b8; white-space: nowrap; padding-top: 2px; }
    .tl-empty { font-size: 12.5px; color: #94a3b8; font-style: italic; padding: 8px 0; }

    /* ---------- Recent deliveries ---------- */
    .recent-deliveries {
        background: #fff; border: 1px solid var(--d-line); border-radius: 12px; padding: 20px 22px;
    }
    .recent-deliveries .panel-head { margin-bottom: 8px; }
    .control-no { font-weight: 600; color: var(--d-navy); }
    .amount { font-weight: 600; color: var(--d-ink); white-space: nowrap; }
    .empty-state { text-align: center; color: #94a3b8; padding: 36px 12px !important; }
    .empty-state i { font-size: 26px; margin-bottom: 8px; display: block; }

    /* ---------- Breakpoints ---------- */
    @media (max-width: 980px) {
        .dash-grid { grid-template-columns: minmax(0, 1fr); }
    }

    @media (max-width: 760px) {
        .dashboard-cards { gap: 12px; grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .dashboard-card { padding: 16px 14px 14px; flex-direction: column-reverse; align-items: flex-start; gap: 12px; }
        .card-icon { width: 34px; height: 34px; font-size: 14px; border-radius: 9px; }

        .panel, .recent-deliveries { padding: 16px 14px; }

        /* table -> stacked cards */
        .responsive-table { min-width: 0; }
        .responsive-table thead { display: none; }
        .responsive-table, .responsive-table tbody, .responsive-table tr, .responsive-table td { display: block; width: 100%; }
        .responsive-table tr {
            border: 1px solid var(--d-line); border-radius: 12px;
            padding: 6px 14px; margin-bottom: 12px; background: #fff;
        }
        .responsive-table tbody tr:hover { background: #fff; }
        .responsive-table td {
            display: flex; justify-content: space-between; align-items: flex-start; gap: 16px;
            padding: 10px 0; border-bottom: 1px dashed #eef1f6; text-align: right;
        }
        .responsive-table td:last-child { border-bottom: none; }
        .responsive-table td::before {
            content: attr(data-label);
            flex-shrink: 0; text-align: left;
            font-size: 11px; font-weight: 600; text-transform: uppercase;
            letter-spacing: .5px; color: var(--d-muted); padding-top: 2px;
        }
        .responsive-table td.empty-state { display: block; text-align: center; }
        .responsive-table td.empty-state::before { display: none; }
        .responsive-table .table-empty-row { border: none; }
    }

    @media (max-width: 460px) {
        .dashboard-cards { grid-template-columns: 1fr; }
        .dashboard-card { flex-direction: row-reverse; align-items: center; justify-content: space-between; }
        .dash-header-right { width: 100%; }
        .dash-header-right .btn { flex: 1; justify-content: center; text-align: center; }
        .date-chip { display: none; }
        .alert-item { margin-left: 0; }
        .alert-hint, .alert-none { margin-left: 0; }
        .tl-time { display: none; }
    }

    /* ===== Redesign overrides ===== */
    .dash .dash-header { background: #0b2942; border-radius: 14px; padding: 22px 24px; border: 0; margin-bottom: 18px; }
    .dash .dash-header h1 { color: #fff; }
    .dash .dash-header p, .dash .dash-eyebrow { color: #b6cde6; }
    .dash .date-chip { background: transparent; color: #fff; border-color: rgba(255,255,255,.3); }
    .dash .date-chip i { color: #fff; }

    .dash .dashboard-cards { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0; background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; overflow: hidden; margin: 18px 0; }
    .dash .dashboard-card { border: 0; border-right: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0; border-radius: 0; box-shadow: none; transform: none; padding: 16px 20px; }
    .dash .dashboard-card:hover { background: #f1f6fb; box-shadow: none; transform: none; }
    .dash .dashboard-card .card-body h3 { text-transform: none; letter-spacing: 0; font-size: 13px; }
    .dash .dashboard-card .card-body h2 { font-size: 30px; font-variant-numeric: tabular-nums; }

    .dash .dash-grid { margin: 0; }
    .dash .panel, .dash .recent-deliveries { border-radius: 14px; box-shadow: none; }
    .dash .panel { max-height: 460px; overflow-y: auto; }
    .dash .alert-group { border-left: 4px solid currentColor; padding-left: 12px; }
    .dash .alert-group.lv-danger { color: #dc2626; }
    .dash .alert-group.lv-warning { color: #d97706; }
    .dash .alert-group.lv-info { color: #0369a1; }
    .dash .responsive-table th { text-transform: none; letter-spacing: 0; font-size: 12px; }

    @media (max-width: 900px) { .dash .dashboard-cards { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 480px) { .dash .dashboard-cards { grid-template-columns: 1fr; } .dash .dash-header { padding: 18px 16px; } }

    /* ===== Colorful + formal government theme ===== */
    .dash .dash-header { background: #0b2942; border-bottom: 5px solid #c9a227; border-radius: 8px; }
    .dash .dashboard-cards { background: transparent; border: 0; gap: 14px; overflow: visible; }
    .dash .dashboard-card { border: 0; border-radius: 8px; color: #fff; background: #1d4e89; }
    .dash .dashboard-card.card-info { background: #0f6e8c; }
    .dash .dashboard-card.card-warning { background: #9a5b08; }
    .dash .dashboard-card.card-danger { background: #a4262c; }
    .dash .dashboard-card.card-success { background: #1e6b45; }
    .dash .dashboard-card.card-slate { background: #475569; }
    .dash .dashboard-card:hover { filter: brightness(1.12); }
    .dash .dashboard-card .card-body h3, .dash .dashboard-card .card-body h2 { color: #fff; }
    .dash .dashboard-card .card-icon { color: #fff; background: rgba(255,255,255,.18); }
    .dash .panel, .dash .recent-deliveries { border-radius: 8px; border-top: 3px solid #0b2942; }
    .dash .responsive-table th { background: #0b2942; color: #fff; }

    .dash .chart-panel { margin-bottom: 18px; max-height: none; }
    .chart-row { display: grid; grid-template-columns: 180px 1fr 50px; gap: 12px; align-items: center; padding: 6px 0; font-size: 13px; color: #334155; text-decoration: none; }
    .chart-track { background: #eef2f7; height: 16px; border-radius: 3px; overflow: hidden; }
    .chart-track i { display: block; height: 100%; background: #1d4e89; }
    .chart-row.card-info i { background: #0f6e8c; }
    .chart-row.card-warning i { background: #d18b12; }
    .chart-row.card-danger i { background: #c0343a; }
    .chart-row.card-success i { background: #2a8a5a; }
    .chart-row.card-slate i { background: #64748b; }
    .chart-row b { text-align: right; }
    @media (max-width: 560px) { .chart-row { grid-template-columns: 110px 1fr 36px; } }
    .dash .dash-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; align-items: start; margin-bottom: 18px; }
    @media (max-width: 1000px) { .dash .dash-grid { grid-template-columns: minmax(0, 1fr); } }
    .card-preview { max-height: calc(100vh - 20px); overflow-y: auto; }
    [data-preview-card] { -webkit-touch-callout: none; -webkit-user-select: none; user-select: none; }
    .pv-docs { display: flex; flex-wrap: wrap; gap: 6px; padding: 10px 0; }
    .pv-docs span { font-size: 11.5px; font-weight: 600; padding: 3px 8px; border-radius: 6px; background: #f1f5f9; color: #64748b; }
    .pv-docs span.has { background: #dcfce7; color: #166534; }
</style>

<div class="dash">

    {{-- ===================== HEADER ===================== --}}
    <div class="dash-header">
        <div>
            <div class="dash-eyebrow">Delivery Monitoring System</div>
            <h1>Dashboard Overview</h1>
            <p>Real-time metrics, alerts, and recent activities for government delivery monitoring.</p>
        </div>
        <div class="dash-header-right">
            <div class="date-chip">
                <i class="fa-regular fa-calendar"></i> {{ now()->format('l, M d, Y') }}
            </div>
            <a href="{{ route('deliveries.index') }}" class="btn btn-secondary">
                <i class="fa-solid fa-list"></i> Delivery Records
            </a>
            <a href="{{ route('deliveries.create') }}" class="btn btn-primary">
                <i class="fa-solid fa-plus"></i> Add New Delivery
            </a>
        </div>
    </div>

    {{-- ===================== KPI CARDS ===================== --}}
    <section class="dashboard-cards" aria-label="Key metrics">
        @foreach($cards as $card)
            <a href="{{ $card['url'] }}"
               class="dashboard-card {{ $card['class'] }}"
               data-preview-card
               aria-label="{{ $card['label'] }}: {{ $card['value'] }}">

                <div class="card-body">
                    <h3>{{ $card['label'] }}</h3>
                    <h2>{{ $card['value'] }}</h2>
                </div>
                <div class="card-icon"><i class="fa-solid {{ $card['icon'] }}"></i></div>

                {{-- Laman ng preview (hover sa desktop / long-press sa mobile) --}}
                <template>
                    <div class="pv-title">{{ $card['label'] }} <span>{{ $card['value'] }}</span></div>
                    @forelse($card['preview'] as $row)
                        <div class="pv-row">
                            <strong>{{ $row['title'] }}</strong>
                            @if(!empty($row['sub']))
                                <span>{{ $row['sub'] }}</span>
                            @endif
                        </div>
                    @empty
                        <div class="pv-empty">No records.</div>
                    @endforelse
                    <div class="pv-foot">Click to open the full list</div>
                </template>
            </a>
        @endforeach
    </section>

    {{-- Iisang floating preview box na ginagamit ng lahat ng card --}}
    <div id="cardPreview" class="card-preview" role="tooltip" aria-hidden="true"></div>

    {{-- ===================== ALERTS + TIMELINE ===================== --}}
    <div class="dash-grid">

        {{-- ---------- Needs attention ---------- --}}
        <section class="panel" aria-label="Alerts">
            <div class="panel-head">
                <h2>
                    <i class="fa-solid fa-bell" style="color: var(--d-navy); font-size: 14px;"></i>
                    Needs Attention
                </h2>
                <span class="panel-count {{ $alertTotal == 0 ? 'ok' : '' }}">
                    {{ $alertTotal == 0 ? 'All clear' : $alertTotal . ' item' . ($alertTotal > 1 ? 's' : '') }}
                </span>
            </div>

            @foreach($alerts as $group)
                <div class="alert-group lv-{{ $group['level'] }}">
                    <div class="alert-group-head">
                        <div class="alert-label"><span class="dot"></span> {{ $group['label'] }}</div>
                        <span class="alert-num">{{ $group['count'] }}</span>
                    </div>
                    <div class="alert-hint">{{ $group['hint'] }}</div>

                    @forelse($group['items'] as $item)
                        <a href="{{ $item['url'] }}" class="alert-item">
                            <div class="a-main">
                                <strong>{{ $item['title'] }}</strong>
                                <span class="a-sub">{{ $item['sub'] }}</span>
                            </div>
                            <span class="a-meta">{{ $item['meta'] }}</span>
                        </a>
                    @empty
                        <div class="alert-none">No such delivery at the moment.</div>
                    @endforelse
                </div>
            @endforeach
        </section>

<section class="panel">
    <div class="panel-head">
        <h2>Recent Delivery Records</h2>
        <a href="{{ route('deliveries.index') }}" class="view-all">View All →</a>
    </div>

    @if($recentDeliveries->isEmpty())
        <div class="tl-empty">No delivery records found.</div>
    @else
        <ul class="timeline">
            @foreach($recentDeliveries as $delivery)
                @php
                    $released = $delivery->date_released ?: $delivery->date_released_for_payment;
                @endphp
                <li class="tl-item">
                    <div class="tl-tag">DR</div>
                    <a href="{{ route('deliveries.show', $delivery->id) }}" class="tl-body" data-preview-card>
                        <div class="tl-text">{{ $delivery->supplier_name ?: '—' }} · <b>{{ $delivery->control_no ?: '—' }}</b></div>
                        <div class="tl-sub">{{ $delivery->item_description ?: '—' }} · ₱{{ number_format((float) ($delivery->contract_amount ?? 0), 2) }}</div>
                        <div class="tl-sub">
                            {{ $delivery->stage ?: '—' }} ·
                            Deadline: {{ $delivery->delivery_date ? \Carbon\Carbon::parse($delivery->delivery_date)->format('M d, Y') : '—' }} ·
                            Released: {{ $released ? \Carbon\Carbon::parse($released)->format('M d, Y') : '—' }}
                        </div>
                        <template>
                            @php
                                $docs = [
                                    'Notice of Delivery' => $delivery->notices,
                                    'RFI' => $delivery->inspectionRequests,
                                    'IAR' => $delivery->iars,
                                    'RIS' => $delivery->riss,
                                    'ICS' => $delivery->ics,
                                    'PAR' => $delivery->pars,
                                    'DV'  => $delivery->dvs,
                                ];
                                $info = [
                                    'PO No.' => $delivery->po_number,
                                    'Office' => $delivery->office_division,
                                    'Staff' => $delivery->responsible_staff,
                                    'Received by: Division' => $delivery->received_by_division,
                                    'Received by: Management' => $delivery->received_by_management,
                                    'Remarks' => $delivery->remarks,
                                ];
                            @endphp
                            <div class="pv-title">{{ $delivery->control_no ?: '—' }}</div>
                            @foreach($info as $label => $value)
                                <div class="pv-row"><span>{{ $label }}</span><strong>{{ $value ?: '—' }}</strong></div>
                            @endforeach
                            <div class="pv-docs">
                                @foreach($docs as $name => $list)
                                    @php $count = $list ? $list->count() : 0; @endphp
                                    <span class="{{ $count ? 'has' : '' }}">{{ $count ? '✓' : '✕' }} {{ $name }}</span>
                                @endforeach
                            </div>
                            <div class="pv-foot">Click to open the full details</div>
                        </template>
                    </a>
                    <div class="tl-time" style="text-align:right">
                        @if($delivery->created_at)
                            @php $added = $delivery->created_at->copy()->timezone('Asia/Manila'); @endphp
                            <strong>{{ $added->format('h:i A') }}</strong><br>
                            {{ $added->format('M d, Y') }}<br>
                            {{ $delivery->created_at->diffForHumans() }}
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</section>

    </div>

    {{-- ===================== RECENT DELIVERIES ===================== --}}
    
</div>

<script>
(function () {
    const preview = document.getElementById('cardPreview');
    const cards   = document.querySelectorAll('[data-preview-card]');
    const LONG_PRESS_MS = 450;
    let pressTimer = null;
    let longPressed = false;

    function place(card) {
        const r = card.getBoundingClientRect();
        const w = preview.offsetWidth;
        const h = preview.offsetHeight;
        let top = r.bottom + 10;
        if (top + h > window.innerHeight - 10) top = r.top - h - 10;
        if (top < 10) top = 10;
        const left = Math.min(Math.max(10, r.left), window.innerWidth - w - 10);
        preview.style.top  = top + 'px';
        preview.style.left = left + 'px';
    }

    function show(card) {
        const tpl = card.querySelector('template');
        if (!tpl) return;
        preview.innerHTML = tpl.innerHTML;
        preview.setAttribute('aria-hidden', 'false');
        place(card);
        preview.classList.add('show');
    }

    function hide() {
        preview.classList.remove('show');
        preview.setAttribute('aria-hidden', 'true');
    }

    cards.forEach(card => {
        // Desktop: hover / keyboard focus
        card.addEventListener('mouseenter', () => {
            if (window.matchMedia('(hover: hover)').matches) show(card);
        });
        card.addEventListener('mouseleave', hide);
        card.addEventListener('contextmenu', e => { if (!window.matchMedia('(hover: hover)').matches) e.preventDefault(); });
        card.addEventListener('focus', () => show(card));
        card.addEventListener('blur', hide);

        // Mobile: long press (parang iPhone)
        card.addEventListener('touchstart', () => {
            longPressed = false;
            pressTimer = setTimeout(() => {
                longPressed = true;
                show(card);
                if (navigator.vibrate) navigator.vibrate(10);
            }, LONG_PRESS_MS);
        }, { passive: true });

        card.addEventListener('touchmove', () => clearTimeout(pressTimer), { passive: true });

        ['touchend', 'touchcancel'].forEach(evt =>
            card.addEventListener(evt, () => { clearTimeout(pressTimer); hide(); })
        );

        // Iwas magbukas ng link kapag long press ang ginawa
        card.addEventListener('click', e => {
            if (longPressed) { e.preventDefault(); longPressed = false; }
        });

        card.addEventListener('contextmenu', e => {
            if (longPressed || 'ontouchstart' in window) e.preventDefault();
        });
    });

    document.addEventListener('keydown', e => { if (e.key === 'Escape') hide(); });
    window.addEventListener('scroll', hide, { passive: true });
})();
</script>

@endsection