@extends('layouts.app')
@section('title', 'Delivery Details')
@section('content')

@php
    // ---------- helpers ----------
    $val = fn ($v) => filled($v) ? $v : '—';

    $fd = fn ($v, $fmt = 'M d, Y') =>
        filled($v) ? \Carbon\Carbon::parse($v)->format($fmt) : '—';

    $ymd = fn ($v) =>
        filled($v) ? \Carbon\Carbon::parse($v)->format('Y-m-d') : '';

    $qty = function ($v) {
        if (!is_numeric($v)) {
            return filled($v) ? $v : '—';
        }

        return rtrim(rtrim(number_format((float) $v, 10, '.', ''), '0'), '.');
    };

    $titleRef = filled($delivery->po_number)
        ? $delivery->po_number
        : (filled($delivery->control_no) ? $delivery->control_no : '#' . $delivery->id);

    // stage badge colour
    $stageText  = $delivery->stage ?? 'Not specified';
    $stageLower = strtolower($stageText);
    if (str_contains($stageLower, 'released') || str_contains($stageLower, 'stock') || str_contains($stageLower, 'accepted')) {
        $stageClass = 'badge-released';
    } elseif (str_contains($stageLower, 'inspection') || str_contains($stageLower, 'dv prepared')) {
        $stageClass = 'badge-inspection';
    } elseif (str_contains($stageLower, 'rejected') || str_contains($stageLower, 'deficient')) {
        $stageClass = 'badge-rejected';
    } else {
        $stageClass = 'badge-pending';
    }

    // general information, grouped  [label, value, span]  (span: 1 | 2 | 'all')
    $infoGroups = [
        ['title' => 'Basic Information', 'icon' => 'fa-file-signature', 'fields' => [
            ['Control No.', $val($delivery->control_no), 1],
            ['PO or Contract No.', $val($delivery->po_number), 1],
            ['PO Date', $fd($delivery->po_date), 1],
            ['Supplier', $val($delivery->supplier_name), 2],
            ['Office or Division', $val($delivery->office_division), 1],
            ['Responsible Staff', $val($delivery->responsible_staff), 1],
            ['Contract Amount', $delivery->contract_amount !== null ? '₱' . number_format((float) $delivery->contract_amount, 2) : '—', 1],
            ['Conforme Date', $fd($delivery->conforme_date), 1],
            ['Number of Days', $val($delivery->number_of_days), 1],
            ['Count As', $val($delivery->count_as), 1],
            ['Delivery Date', $fd($delivery->delivery_date), 1],
        ]],
        ['title' => 'Item Classification', 'icon' => 'fa-tags', 'fields' => [
            ['Item or Description', $val($delivery->item_description), 'all'],
            ['Quantity', $qty($delivery->quantity), 1],
            ['Unit', $val($delivery->unit), 1],
            ['Classification', $val($delivery->classification), 1],
            ['Category (UACS Account)', $val($delivery->uacs_category), 'all'],
        ]],
        ['title' => 'Supporting Documents and Payment', 'icon' => 'fa-receipt', 'fields' => [
            ['ORS or BURS No.', $val($delivery->ors_burs_no), 1],
            ['Invoice No.', $val($delivery->invoice_no), 1],
            ['Invoice Date', $fd($delivery->invoice_date), 1],
            ['Delivery Receipt No.', $val($delivery->delivery_receipt_no), 1],
            ['Date Delivered', $fd($delivery->date_delivered), 1],
            ['Received By', $val($delivery->received_by), 1],
            ['IAR No.', $val($delivery->iars->isNotEmpty() ? $delivery->control_no : null), 1],
            ['IAR Date', $fd($delivery->iar_date), 1],
            ['RIS No.', $val($delivery->ris_no), 1],
            ['RIS Date', $fd($delivery->ris_date), 1],
            ['ICS No.', $val($delivery->ics_no), 1],
            ['PAR No.', $val($delivery->par_no), 1],
            ['DV No.', $val($delivery->dv_no), 1],
            ['Date Released for Payment', $fd($delivery->date_released_for_payment), 2],
            ['Date Released', $fd($delivery->date_released), 1],
            ['Received By (Division)', $val($delivery->received_by_division), 1],
            ['Received By (Management)', $val($delivery->received_by_management), 1],
            ['Remarks', $val($delivery->remarks), 'all'],
        ]],
    ];

    // ---------- completeness check ----------
    // Mga field na puwedeng walang laman (hindi bibilangin). Dagdagan mo kung may iba pa.
    $optionalLabels = ['Remarks'];

    $infoTotal   = 0;
    $infoFilled  = 0;
    $missingList = [];

    foreach ($infoGroups as $gi => $group) {
        $gTotal  = 0;
        $gFilled = 0;
        $fields  = [];

        foreach ($group['fields'] as [$label, $value, $span]) {
            $empty    = $value === '—';
            $optional = in_array($label, $optionalLabels, true);

            if (!$optional) {
                $gTotal++;
                if ($empty) {
                    $missingList[] = $label;
                } else {
                    $gFilled++;
                }
            }

            $fields[] = compact('label', 'value', 'span', 'empty', 'optional');
        }

        $infoGroups[$gi]['fields'] = $fields;
        $infoGroups[$gi]['total']  = $gTotal;
        $infoGroups[$gi]['filled'] = $gFilled;

        $infoTotal  += $gTotal;
        $infoFilled += $gFilled;
    }

    $infoPercent = $infoTotal > 0 ? (int) round(($infoFilled / $infoTotal) * 100) : 100;

    // extensions
    $extensionsSorted = $delivery->extensions->sortBy('id');
    $firstExtension   = $extensionsSorted->first();
    $originalDeadline = $firstExtension ? $firstExtension->original_delivery_date : $delivery->delivery_date;

    // transaction document tabs
    $docTabs = [
        'notice' => ['label' => 'Notice of Delivery', 'icon' => 'fa-bell',                'count' => $delivery->notices->count()],
        'rfi'    => ['label' => 'RFI',                'icon' => 'fa-magnifying-glass',    'count' => $delivery->inspectionRequests->count()],
        'iar'    => ['label' => 'IAR',                'icon' => 'fa-clipboard-check',     'count' => $delivery->iars->count()],
        'ris'    => ['label' => 'RIS',                'icon' => 'fa-dolly',               'count' => $delivery->riss->count()],
        'ics'    => ['label' => 'ICS',                'icon' => 'fa-box-archive',         'count' => $delivery->ics->count()],
        'par'    => ['label' => 'PAR',                'icon' => 'fa-building-columns',    'count' => $delivery->pars->count()],
        'dv'     => ['label' => 'DV',                 'icon' => 'fa-money-check-dollar',  'count' => $delivery->dvs->count()],
    ];

@endphp

<style>
    /* ---------- Header ---------- */
    .page-header { display: flex; justify-content: space-between; align-items: flex-end; gap: 16px; flex-wrap: wrap; margin-bottom: 22px; }
    .page-header h1 { color: var(--text-strong); font-size: clamp(22px, 3vw, 28px); font-weight: 700; letter-spacing: -.3px; margin-bottom: 5px; }
    .page-header p { color: var(--muted); font-size: 13.5px; }
    .header-actions { display: flex; gap: 10px; flex-wrap: wrap; }

    /* ---------- Alerts ---------- */
    .alert { display: flex; gap: 10px; align-items: flex-start; padding: 13px 16px; border-radius: 12px; font-size: 13px; margin-bottom: 16px; }
    .alert i { margin-top: 2px; }
    .alert-success { background: #ecfdf5; border: 1px solid #a7f3d0; color: #166534; font-weight: 500; }
    .alert-error   { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
    .alert-error ul { margin: 6px 0 0 18px; }

    /* ---------- Hero ---------- */
    .hero {
        background: linear-gradient(135deg, #0a192f 0%, #0f2d54 60%, #0b4a7a 100%);
        color: #fff; border-radius: var(--radius); padding: 24px 26px; margin-bottom: 18px;
        box-shadow: var(--shadow-md); position: relative; overflow: hidden;
    }
    .hero::after {
        content: ''; position: absolute; right: -60px; top: -60px; width: 220px; height: 220px;
        border-radius: 50%; background: rgba(56, 189, 248, .12);
    }
    .hero-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 14px; flex-wrap: wrap; position: relative; z-index: 1; }
    .hero-eyebrow { font-size: 11px; letter-spacing: 1px; text-transform: uppercase; color: #8fb4d9; font-weight: 600; }
    .hero h2 { font-size: clamp(20px, 2.6vw, 26px); font-weight: 700; margin-top: 4px; overflow-wrap: anywhere; }
    .hero-sub { font-size: 13px; color: #b6cde6; margin-top: 4px; overflow-wrap: anywhere; }

    .hero-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 12px; margin-top: 22px; position: relative; z-index: 1; }
    .hero-stat { background: rgba(255, 255, 255, .08); border: 1px solid rgba(255, 255, 255, .12); border-radius: 12px; padding: 12px 14px; }
    .hero-stat small { display: block; font-size: 11px; color: #9fbddb; text-transform: uppercase; letter-spacing: .5px; margin-bottom: 5px; }
    .hero-stat strong { font-size: 16px; font-weight: 700; overflow-wrap: anywhere; }

    /* ---------- Badges ---------- */
    .status-badge { display: inline-flex; align-items: center; gap: 6px; padding: 5px 12px; border-radius: 999px; font-size: 11.5px; font-weight: 600; white-space: nowrap; }
    .status-badge::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
    .badge-released   { background: #dcfce7; color: #15803d; }
    .badge-pending    { background: #fef3c7; color: #b45309; }
    .badge-inspection { background: #e0f2fe; color: #0369a1; }
    .badge-rejected   { background: #fee2e2; color: #b91c1c; }

    /* ---------- Cards ---------- */
    .card { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); box-shadow: var(--shadow-sm); padding: 22px 24px; margin-bottom: 18px; }
    .card-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 18px; padding-bottom: 14px; border-bottom: 1px solid #f1f5f9; }
    .card-head h3 { font-size: 16px; font-weight: 700; color: var(--text-strong); display: flex; align-items: center; gap: 10px; }
    .card-head h3 .ico { width: 32px; height: 32px; border-radius: 9px; background: #e0f2fe; color: var(--primary); display: grid; place-items: center; font-size: 14px; }
    .card-desc { color: var(--muted); font-size: 13px; margin: -8px 0 18px; }

    /* ---------- Info groups ---------- */
    .info-group + .info-group { margin-top: 24px; padding-top: 20px; border-top: 1px dashed #e3e8f0; }
    .info-group-title { font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .7px; color: var(--primary-dark); display: flex; align-items: center; gap: 8px; margin-bottom: 14px; }
    .info-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px 22px; }
    .info-item { min-width: 0; }
    .info-item.span-2 { grid-column: span 2; }
    .info-item.span-all { grid-column: 1 / -1; }
    .info-item dt { font-size: 11.5px; font-weight: 600; color: var(--muted); margin-bottom: 4px; text-transform: uppercase; letter-spacing: .4px; }
    .info-item dd { font-size: 14px; font-weight: 500; color: var(--text-strong); overflow-wrap: anywhere; white-space: pre-line; line-height: 1.5; }

    /* ---------- Completeness (berde = may laman, amber = wala pa, abo = optional) ---------- */
    .completeness { border: 1px solid #fde68a; background: #fffbeb; border-radius: 14px; padding: 16px 18px; margin-bottom: 22px; }
    .completeness.complete { border-color: #a7f3d0; background: #f0fdf4; }
    .completeness-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 10px; }
    .completeness-head strong { font-size: 14px; color: #92400e; }
    .completeness.complete .completeness-head strong { color: #166534; }
    .completeness-count { font-size: 13px; font-weight: 700; color: #92400e; }
    .completeness.complete .completeness-count { color: #166534; }
    .completeness-bar { height: 6px; border-radius: 999px; background: rgba(0, 0, 0, .08); overflow: hidden; margin-bottom: 12px; }
    .completeness-bar > i { display: block; height: 100%; border-radius: 999px; background: #f59e0b; }
    .completeness.complete .completeness-bar > i { background: #22c55e; }

    .missing-chips { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 12px; }
    .missing-chip {
        background: #fff; border: 1px solid #fcd34d; color: #b45309; border-radius: 999px;
        padding: 3px 10px; font-size: 11.5px; font-weight: 600; text-decoration: none;
    }
    .missing-chip:hover { background: #fef3c7; }

    .legend { display: flex; flex-wrap: wrap; gap: 14px; font-size: 11.5px; color: #64748b; }
    .legend span { display: inline-flex; align-items: center; gap: 6px; }
    .legend i { width: 12px; height: 12px; border-radius: 3px; display: inline-block; }
    .lg-filled { background: #22c55e; } .lg-empty { background: #f59e0b; } .lg-optional { background: #cbd5e1; }

    .group-progress {
        margin-left: auto; font-size: 11px; font-weight: 700; padding: 3px 10px; border-radius: 999px;
        background: #fef3c7; color: #b45309; text-transform: none; letter-spacing: 0;
    }
    .group-progress.done { background: #dcfce7; color: #15803d; }

    .info-item.field-box { background: #fff; border: 1px solid var(--border); border-left: 4px solid #22c55e; border-radius: 10px; padding: 10px 12px; }
    .info-item.field-box.is-empty {
        background: #fffbeb; border-color: #fcd34d; border-left-color: #f59e0b;
        border-style: dashed; border-left-style: solid;
    }
    .info-item.field-box.is-optional { background: #f8fafc; border-color: #e2e8f0; border-left-color: #cbd5e1; }
    .not-filled { display: inline-flex; align-items: center; gap: 6px; color: #b45309; font-weight: 600; font-size: 13px; }
    .not-filled.optional { color: #94a3b8; font-weight: 500; }

    /* ---------- Deadlines ---------- */
    .deadline-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; margin-bottom: 20px; }
    .deadline-card { padding: 16px 18px; border: 1px solid var(--border); background: #f8fafc; border-radius: 12px; display: flex; gap: 14px; align-items: center; }
    .deadline-card .ico { width: 42px; height: 42px; border-radius: 12px; background: #e2e8f0; color: #475569; display: grid; place-items: center; flex-shrink: 0; }
    .deadline-card small { display: block; color: var(--muted); font-size: 12px; margin-bottom: 3px; }
    .deadline-card strong { color: var(--text-strong); font-size: 16px; }
    .deadline-card.current { background: #eff8ff; border-color: #b9dcf5; }
    .deadline-card.current .ico { background: #bae6fd; color: var(--primary-dark); }

    /* ---------- Form blocks ---------- */
    .form-card { background: #f8fafc; border: 1px solid var(--border); padding: 20px; border-radius: 12px; margin-bottom: 22px; }
    .form-card h4 { color: var(--text-strong); font-size: 15px; margin-bottom: 4px; }
    .form-description { color: var(--muted); font-size: 13px; margin-bottom: 16px; }
    .form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; margin-bottom: 18px; }
    .full-width { grid-column: 1 / -1; }
    .form-group label { display: block; font-weight: 600; color: #334155; font-size: 12.5px; margin-bottom: 7px; }
    .form-group input, .form-group select, .form-group textarea {
        width: 100%; min-height: 44px; padding: 10px 13px; border: 1px solid #d5dce8; border-radius: 10px;
        background: #fff; font-family: inherit; font-size: 14px; color: var(--text); outline: none;
        transition: border-color .2s, box-shadow .2s;
    }
    .form-group textarea { resize: vertical; min-height: 90px; }
    .form-group input:focus, .form-group select:focus, .form-group textarea:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(2, 132, 199, .15); }
    .form-group input[type="file"] { padding: 9px 10px; background: #fff; cursor: pointer; }
    .file-note { display: block; color: var(--muted); font-size: 11.5px; margin-top: 6px; }

    .subsection-title { color: var(--text-strong); margin: 22px 0 10px; font-size: 14px; font-weight: 700; display: flex; align-items: center; gap: 8px; }

    /* ---------- Data tables ---------- */
    .table-wrap { overflow-x: auto; margin-top: 0; border: 1px solid var(--border); border-radius: 12px; -webkit-overflow-scrolling: touch; }
    .data-table { width: 100%; min-width: 0; border-collapse: collapse; }
    .data-table th, .data-table td { padding: 13px 14px; border-bottom: 1px solid #f1f5f9; text-align: left; font-size: 13px; vertical-align: middle; }
    .data-table th { background: #f8fafc; color: #475569; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .5px; white-space: nowrap; }
    .data-table tbody tr:last-child td { border-bottom: none; }
    .data-table tbody tr:hover { background: #fafbfd; }
    .new-deadline { color: #15803d; }
    .empty-row { text-align: center !important; color: #94a3b8; padding: 30px !important; }
    .empty-row i { display: block; font-size: 22px; margin-bottom: 8px; }

    /* ---------- Action buttons ---------- */
    .actions-cell { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
    .delete-form { display: inline-flex; margin: 0; }
    .btn-action {
        display: inline-flex; align-items: center; justify-content: center; gap: 6px;
        min-height: 32px; padding: 6px 11px; border: 1px solid transparent; border-radius: 8px;
        font-size: 12px; font-weight: 600; line-height: 1.2; text-decoration: none; cursor: pointer; white-space: nowrap;
        font-family: inherit; transition: all .15s;
    }
    .btn-action:hover { transform: translateY(-1px); box-shadow: 0 3px 8px rgba(15, 23, 42, .1); }
    .btn-edit     { background: #fef3c7; color: #b45309; border-color: #fde68a; }
    .btn-print    { background: #e6f4ec; color: #176b3a; border-color: #b8dfc7; }
    .btn-view     { background: #e0f2fe; color: #0369a1; border-color: #bae6fd; }
    .btn-copy     { background: #ede9fe; color: #6d28d9; border-color: #c4b5fd; }
    .btn-download { background: #e9efff; color: #344fa3; border-color: #cbd5ff; }
    .btn-delete   { background: #fee2e2; color: #b91c1c; border-color: #fecaca; }

    /* ---------- Tabs ---------- */
    .doc-tabs { display: flex; gap: 8px; margin-bottom: 16px; overflow-x: auto; padding-bottom: 4px; scrollbar-width: thin; -webkit-overflow-scrolling: touch; }
    .doc-tab-btn {
        display: inline-flex; align-items: center; gap: 8px; flex-shrink: 0;
        padding: 10px 15px; border: 1px solid var(--border); background: var(--surface); color: #334155;
        border-radius: 10px; font-size: 13px; font-weight: 600; cursor: pointer; font-family: inherit;
        transition: all .15s;
    }
    .doc-tab-btn:hover { background: #f0f7ff; border-color: #bcd9f3; }
    .doc-tab-btn.active { background: var(--primary); border-color: var(--primary); color: #fff; box-shadow: 0 4px 12px rgba(2, 132, 199, .3); }
    .tab-count { display: inline-flex; align-items: center; justify-content: center; min-width: 20px; height: 20px; padding: 0 6px; border-radius: 999px; font-size: 11px; font-weight: 700; background: #e2e8f0; color: #334155; }
    .doc-tab-btn.active .tab-count { background: rgba(255, 255, 255, .25); color: #fff; }

    .tab-panel-card { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 20px; box-shadow: var(--shadow-sm); }
    .doc-tab-panel { display: none; }
    .doc-tab-panel.active { display: block; }
    .panel-top-row { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; flex-wrap: wrap; margin-bottom: 18px; }
    .panel-top-row h4 { color: var(--text-strong); margin-bottom: 4px; font-size: 16px; }
    .panel-top-row .form-description { margin-bottom: 0; }

    /* ---------- Document Modal (View / Print) ---------- */
    .doc-modal { position: fixed; inset: 0; z-index: 2000; display: none; align-items: center; justify-content: center; padding: 20px; background: rgba(15, 23, 42, .6); }
    .doc-modal.open { display: flex; }
    .doc-modal-box { background: #fff; border-radius: 14px; width: min(1000px, 100%); height: min(92vh, 1100px); display: flex; flex-direction: column; box-shadow: 0 20px 50px rgba(15, 23, 42, .35); overflow: hidden; }
    .doc-modal-head { display: flex; justify-content: space-between; align-items: center; padding: 14px 20px; border-bottom: 1px solid var(--border); }
    .doc-modal-head h3 { font-size: 16px; font-weight: 700; color: var(--text-strong); }
    .doc-modal-x { border: none; background: transparent; font-size: 18px; cursor: pointer; color: var(--muted); }
    .doc-modal-body { position: relative; flex: 1; background: #e5e9f0; }
    .doc-modal-body iframe { width: 100%; height: 100%; border: 0; background: #e5e9f0; }
    .doc-modal-loading { position: absolute; inset: 0; display: grid; place-items: center; color: var(--muted); font-size: 14px; background: #f1f5f9; }
    .doc-modal-foot { display: flex; justify-content: flex-end; gap: 10px; padding: 12px 20px; border-top: 1px solid var(--border); }
    body.modal-open { overflow: hidden; }

    /* ---------- IAR requirements ---------- */
    .iar-req { border: 1px solid #fde68a; background: #fffbeb; border-radius: 14px; padding: 18px 20px; margin-bottom: 20px; }
    .iar-req.ready { border-color: #a7f3d0; background: #f0fdf4; }

    .iar-req-head { display: flex; align-items: center; gap: 14px; margin-bottom: 14px; }
    .iar-req-badge { width: 40px; height: 40px; border-radius: 12px; display: grid; place-items: center; font-size: 18px; background: #fef3c7; color: #b45309; flex-shrink: 0; }
    .iar-req.ready .iar-req-badge { background: #dcfce7; color: #15803d; }
    .iar-req-heading { flex: 1; min-width: 0; }
    .iar-req-heading strong { display: block; font-size: 14px; color: #92400e; }
    .iar-req.ready .iar-req-heading strong { color: #166534; }
    .iar-req-heading span { font-size: 12.5px; color: #78716c; }
    .iar-req-count { font-size: 13px; font-weight: 700; color: #92400e; white-space: nowrap; }
    .iar-req.ready .iar-req-count { color: #166534; }

    .iar-req-bar { height: 6px; border-radius: 999px; background: rgba(0, 0, 0, .08); overflow: hidden; margin-bottom: 16px; }
    .iar-req-bar > i { display: block; height: 100%; border-radius: 999px; background: #f59e0b; transition: width .3s; }
    .iar-req.ready .iar-req-bar > i { background: #22c55e; }

    .iar-req-grid { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 10px; }
    .iar-req-item { background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 12px; display: flex; flex-direction: column; gap: 6px; min-width: 0; }
    .iar-req-item.done { border-color: #bbf7d0; }
    .iar-req-item.missing { border-color: #fecaca; }
    .iar-req-item .code { display: flex; align-items: center; justify-content: space-between; font-size: 13px; font-weight: 800; color: #0f172a; }
    .iar-req-item .code i { font-size: 15px; }
    .iar-req-item.done .code i { color: #16a34a; }
    .iar-req-item.missing .code i { color: #dc2626; }
    .iar-req-item .name { font-size: 11px; color: #64748b; line-height: 1.3; }
    .iar-req-item .num { font-size: 12.5px; font-weight: 700; overflow-wrap: anywhere; }
    .iar-req-item.done .num { color: #15803d; }
    .iar-req-item.missing .num { color: #b91c1c; }
    .iar-req-go {
        margin-top: 2px; align-self: flex-start; border: 1px solid #fecaca; background: #fef2f2; color: #b91c1c;
        border-radius: 8px; padding: 4px 9px; font-size: 11.5px; font-weight: 600; cursor: pointer; font-family: inherit;
    }
    .iar-req-go:hover { background: #fee2e2; }

    .btn[disabled] { opacity: .5; cursor: not-allowed; transform: none; box-shadow: none; }

    @media (max-width: 1000px) { .iar-req-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 520px)  { .iar-req-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } .iar-req-head { align-items: flex-start; } }

    /* ---------- Responsive ---------- */
    @media (max-width: 1000px) {
        .info-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .info-item.span-2 { grid-column: 1 / -1; }
    }

    @media (max-width: 760px) {
        .card { padding: 18px 16px; }
        .hero { padding: 20px 16px; }
        .hero-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .deadline-grid, .form-grid { grid-template-columns: 1fr; }
        .tab-panel-card { padding: 16px 14px; }
        .doc-modal { padding: 8px; }
        .doc-modal-box { height: 96vh; }

        /* tables -> cards */
        .table-wrap { border: none; overflow: visible; border-radius: 0; }
        .data-table, .data-table tbody, .data-table tr, .data-table td { display: block; width: 100%; }
        .data-table thead { display: none; }
        .data-table tr { border: 1px solid var(--border); border-radius: 12px; padding: 4px 14px; margin-bottom: 12px; background: #fff; }
        .data-table tbody tr:hover { background: #fff; }
        .data-table td {
            display: flex; justify-content: space-between; align-items: flex-start; gap: 16px;
            padding: 10px 0; border-bottom: 1px dashed #eef1f6; text-align: right; overflow-wrap: anywhere;
        }
        .data-table td:last-child { border-bottom: none; }
        .data-table td::before {
            content: attr(data-label); flex-shrink: 0; text-align: left; padding-top: 1px;
            font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .5px; color: var(--muted);
        }
        .data-table td.actions-cell { display: flex; justify-content: flex-start; padding-top: 12px; }
        .data-table td.actions-cell::before { display: none; }
        .data-table td.empty-row { display: block; text-align: center; }
        .data-table td.empty-row::before { display: none; }
        .data-table tr.empty-tr { border: none; padding: 0; }
        .actions-cell .btn-action { flex: 1 1 auto; }
    }

    .custom-swal-popup {
        border-radius: 16px !important;
        font-family: Arial, sans-serif !important;
    }

    .custom-swal-confirm,
    .custom-swal-cancel {
        border-radius: 8px !important;
        padding: 10px 22px !important;
        font-weight: 600 !important;
    }

    @media (max-width: 520px) {
        .info-grid { grid-template-columns: 1fr; }
        .header-actions { width: 100%; }
        .header-actions .btn { flex: 1; }
        .panel-top-row .btn { width: 100%; }
        .doc-tab-btn { padding: 9px 12px; }
    }
</style>

{{-- ================= PAGE HEADER ================= --}}
<div class="page-header">
    <div>
        <h1>Delivery Details</h1>
        <p>Complete information about this delivery transaction.</p>
    </div>

    <div class="header-actions">
        <a href="{{ route('deliveries.edit', $delivery) }}" class="btn btn-primary">
            <i class="fa-solid fa-pen"></i> Edit
        </a>
        <a href="{{ route('deliveries.index') }}" class="btn btn-secondary">
            <i class="fa-solid fa-arrow-left"></i> Back
        </a>
    </div>
</div>

{{-- ================= MESSAGES ================= --}}
@if(session('success'))
    <div class="alert alert-success">
        <i class="fa-solid fa-circle-check"></i>
        <span>{{ session('success') }}</span>
    </div>
@endif

@if($errors->any())
    <div class="alert alert-error">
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

{{-- ================= HERO SUMMARY ================= --}}
<section class="hero">
    <div class="hero-top">
        <div>
            <div class="hero-eyebrow">Delivery</div>
            <h2>{{ $titleRef }}</h2>
            <div class="hero-sub">{{ $val($delivery->supplier_name) }}</div>
        </div>
        <span class="status-badge {{ $stageClass }}">{{ $stageText }}</span>
    </div>

    <div class="hero-stats">
        <div class="hero-stat">
            <small>Contract Amount</small>
            <strong>{{ $delivery->contract_amount !== null ? '₱' . number_format((float) $delivery->contract_amount, 2) : '—' }}</strong>
        </div>
        <div class="hero-stat">
            <small>Delivery Deadline</small>
            <strong>{{ $fd($delivery->delivery_date) }}</strong>
        </div>
        <div class="hero-stat">
            <small>Extensions</small>
            <strong>{{ $extensionsSorted->count() }}</strong>
        </div>
        <div class="hero-stat">
            <small>Uploaded Files</small>
            <strong>{{ $delivery->documents->count() }}</strong>
        </div>
    </div>
</section>

{{-- ================= GENERAL INFORMATION ================= --}}
@php
    // ICS item: hindi kailangan ang PAR. PAR item: hindi kailangan ang ICS.
    $class = strtoupper((string) $delivery->classification);
    $na = str_contains($class, '(ICS)') ? ['PAR No.']
        : (str_contains($class, '(PAR)') ? ['ICS No.'] : []);

    $giGroups = [];
    foreach ($infoGroups as $g) {
        $g['missing'] = [];
        $g['total'] = 0;
        foreach ($g['fields'] as $i => $f) {
            $f['na'] = $f['empty'] && in_array($f['label'], $na, true);
            $f['need'] = $f['empty'] && !$f['optional'] && !$f['na'];
            $f['id'] = 'gi-' . \Illuminate\Support\Str::slug($f['label']);
            if (!$f['optional'] && !$f['na']) $g['total']++;
            if ($f['need']) $g['missing'][] = $f;
            $g['fields'][$i] = $f;
        }
        $giGroups[] = $g;
    }

    $total   = collect($giGroups)->sum('total');
    $missing = collect($giGroups)->sum(fn ($g) => count($g['missing']));
    $percent = $total ? (int) floor(($total - $missing) / $total * 100) : 100;
@endphp

<style>
    .gi-summary { border: 1px solid #fcd34d; background: #fffbeb; border-radius: 12px; padding: 16px 18px; }
    .gi-summary.done { border-color: #a7f3d0; background: #f0fdf4; }
    .gi-row { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
    .gi-bar { height: 8px; background: #e5e7eb; border-radius: 99px; overflow: hidden; margin: 10px 0; }
    .gi-bar i { display: block; height: 100%; background: #16a34a; }
    .gi-todo { display: flex; gap: 8px; flex-wrap: wrap; align-items: baseline; margin-top: 6px; font-size: 12.5px; }
    .gi-todo b { min-width: 210px; color: #334155; }
    .gi-todo a { color: #92400e; background: #fff; border: 1px solid #fcd34d; border-radius: 6px; padding: 2px 9px; text-decoration: none; }
    .gi-filter { font-size: 13px; cursor: pointer; display: inline-flex; gap: 7px; align-items: center; }

    .gi-group { margin-top: 24px; }
    .gi-title { display: flex; justify-content: space-between; align-items: center; gap: 10px; padding-bottom: 8px; border-bottom: 2px solid #0f2d54; font-size: 14px; font-weight: 700; color: #0f2d54; }
    .gi-pill { font-size: 11.5px; padding: 3px 10px; border-radius: 99px; background: #fef3c7; color: #92400e; }
    .gi-pill.done { background: #dcfce7; color: #166534; }

    .gi-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 28px; margin: 0; }
    .gi-field { display: grid; grid-template-columns: 170px minmax(0, 1fr); gap: 12px; align-items: center; min-height: 44px; padding: 8px 10px; border-bottom: 1px solid #eef2f7; scroll-margin-top: 90px; }
    .gi-field.wide { grid-column: 1 / -1; }
    .gi-field dt { font-size: 12.5px; color: #64748b; }
    .gi-field dd { margin: 0; font-size: 14px; font-weight: 600; color: var(--text-strong); overflow-wrap: anywhere; }
    .gi-field.need { background: #fffbeb; box-shadow: inset 4px 0 0 #f59e0b; }
    .gi-field.need dt { color: #92400e; font-weight: 700; }
    .gi-field:target { outline: 2px solid #0284c7; }
    .gi-add { color: #b45309; text-decoration: none; display: inline-flex; gap: 6px; align-items: center; }
    .gi-muted { color: #94a3b8; font-weight: 400; }

    .gi-only .gi-field:not(.need), .gi-only .gi-group.complete { display: none; }

    /* ---------- Card D ---------- */
    .sd-card { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); box-shadow: var(--shadow-sm); overflow: hidden; margin-bottom: 18px; }
    .sd-head { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; background: #0b2942; padding: 16px 22px; }
    .sd-letter { width: 34px; height: 34px; border-radius: 9px; background: #c9a227; color: #0b2942; display: grid; place-items: center; font-weight: 800; flex-shrink: 0; }
    .sd-heading { flex: 1; min-width: 200px; }
    .sd-heading h3 { margin: 0; color: #fff; font-size: 16px; font-weight: 700; }
    .sd-heading p { margin: 2px 0 0; color: #b6cde6; font-size: 12.5px; }
    .sd-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px 20px; margin: 0; padding: 22px; }
    .gi-field.sd-field { display: flex; flex-direction: column; align-items: stretch; gap: 6px; padding: 0; min-height: 0; border: 0; background: none; box-shadow: none; }
    .sd-field.wide { grid-column: 1 / -1; }
    .sd-field dt { font-weight: 600; color: #334155; }
    .sd-field dd { min-height: 44px; padding: 11px 13px; border: 1px solid #d5dce8; border-radius: 10px; background: #fff; }
    .sd-field.wide dd { min-height: 80px; white-space: pre-line; }
    .sd-field.need dd { background: #fffbeb; border: 1px dashed #f59e0b; }
    .gi-only .gi-field.sd-field:not(.need) { display: none; }

    @media (max-width: 1000px) { .sd-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 520px)  { .sd-grid { grid-template-columns: 1fr; padding: 16px; } }

    @media (max-width: 900px) { .gi-grid { grid-template-columns: 1fr; } }
    @media (max-width: 520px) { .gi-field { grid-template-columns: 1fr; gap: 2px; } .gi-todo b { min-width: 100%; } }
</style>

<section class="card" id="giCard">
    <div class="card-head">
        <h3><span class="ico"><i class="fa-solid fa-circle-info"></i></span> General Information</h3>
        <a href="{{ route('deliveries.edit', $delivery) }}" class="btn btn-secondary">
            <i class="fa-solid fa-pen"></i> Edit Delivery Information
        </a>
    </div>

    <div class="gi-summary {{ $missing ? '' : 'done' }}">
        <div class="gi-row">
            <strong>{{ $missing ? $missing . ($missing === 1 ? ' field' : ' fields') . ' Still empty' : 'All information is complete' }}</strong>
            <span>{{ $total - $missing }} / {{ $total }} ({{ $percent }}%)</span>
        </div>
        <div class="gi-bar"><i style="width: {{ $percent }}%"></i></div>

        @foreach($giGroups as $g)
            @if($g['missing'])
                <div class="gi-todo">
                    <b>{{ $g['title'] }}</b>
                    @foreach($g['missing'] as $f)
                        <a href="#{{ $f['id'] }}">{{ $f['label'] }}</a>
                    @endforeach
                </div>
            @endif
        @endforeach
    </div>

    @if($missing)
        <div style="margin-top:14px">
            <label class="gi-filter">
                <input type="checkbox" onchange="['giCard', 'sdCard'].forEach(id => document.getElementById(id).classList.toggle('gi-only', this.checked))">
                Show only missing fields
            </label>
        </div>
    @endif

    @foreach($giGroups as $g)
        {{-- Nasa hiwalay na card (D) ang grupong ito --}}
        @continue($g['title'] === 'Supporting Documents and Payment')

        <div class="gi-group {{ $g['missing'] ? '' : 'complete' }}">
            <div class="gi-title">
                <span><i class="fa-solid {{ $g['icon'] }}"></i> {{ $g['title'] }}</span>
                <span class="gi-pill {{ $g['missing'] ? '' : 'done' }}">
                    {{ $g['missing'] ? count($g['missing']) . ' missing' : 'Complete' }}
                </span>
            </div>

            <dl class="gi-grid">
                @foreach($g['fields'] as $f)
                    <div id="{{ $f['id'] }}" class="gi-field {{ $f['span'] === 'all' ? 'wide' : '' }} {{ $f['need'] ? 'need' : '' }}">
                        <dt>{{ $f['label'] }}</dt>
                        <dd>
                            @if($f['need'])
                                <a class="gi-add" href="{{ route('deliveries.edit', $delivery) }}">
                                    <i class="fa-solid fa-circle-exclamation"></i> No data yet
                                </a>
                            @elseif($f['na'])
                                <span class="gi-muted">Not required</span>
                            @elseif($f['empty'])
                                <span class="gi-muted">Optional</span>
                            @else
                                {{ $f['value'] }}
                            @endif
                        </dd>
                    </div>
                @endforeach
            </dl>
        </div>
    @endforeach
</section>

{{-- ================= D. SUPPORTING DOCUMENTS AND PAYMENT ================= --}}
@php
    $sd = collect($giGroups)->firstWhere('title', 'Supporting Documents and Payment');
@endphp

<section class="sd-card" id="sdCard">
    <div class="sd-head">
        <span class="sd-letter">D</span>
        <div class="sd-heading">
            <h3>Supporting Documents and Payment</h3>
            <p>Receipts, inspection, property and disbursement references.</p>
        </div>
        <span class="gi-pill {{ $sd['missing'] ? '' : 'done' }}">
            {{ $sd['missing'] ? count($sd['missing']) . ' missing' : 'Complete' }}
        </span>
    </div>

    <dl class="sd-grid">
        @foreach($sd['fields'] as $f)
            <div id="{{ $f['id'] }}" class="gi-field sd-field {{ $f['span'] === 'all' ? 'wide' : '' }} {{ $f['need'] ? 'need' : '' }}">
                <dt>{{ $f['label'] }}</dt>
                <dd>
                    @if($f['need'])
                        <a class="gi-add" href="{{ route('deliveries.edit', $delivery) }}">
                            <i class="fa-solid fa-circle-exclamation"></i> No data yet
                        </a>
                    @elseif($f['na'])
                        <span class="gi-muted">Not required</span>
                    @elseif($f['empty'])
                        <span class="gi-muted">Optional</span>
                    @else
                        {{ $f['value'] }}
                    @endif
                </dd>
            </div>
        @endforeach
    </dl>
</section>

{{-- ================= DELIVERY EXTENSION ================= --}}
<section class="card">
    <div class="card-head">
        <h3><span class="ico"><i class="fa-solid fa-calendar-plus"></i></span> Delivery Extension</h3>
    </div>
    <p class="card-desc">Record an officially approved extension of the delivery deadline.</p>

    <div class="deadline-grid">
        <div class="deadline-card">
            <div class="ico"><i class="fa-regular fa-calendar"></i></div>
            <div>
                <small>Original Delivery Deadline</small>
                <strong>{{ $originalDeadline ? \Carbon\Carbon::parse($originalDeadline)->format('F d, Y') : '-' }}</strong>
            </div>
        </div>

        <div class="deadline-card current">
            <div class="ico"><i class="fa-solid fa-calendar-check"></i></div>
            <div>
                <small>Current Delivery Deadline</small>
                <strong>{{ $delivery->delivery_date ? \Carbon\Carbon::parse($delivery->delivery_date)->format('F d, Y') : '-' }}</strong>
            </div>
        </div>
    </div>

    <div class="form-card">
        <h4>Record Approved Extension</h4>
        <p class="form-description">Only record an extension after it has been officially approved.</p>

        <form action="{{ route('deliveries.extensions.store', $delivery->id) }}" method="POST" id="extensionForm">
            @csrf

            <div class="form-grid">
                <div class="form-group">
                    <label for="new_delivery_date">New Delivery Deadline *</label>
                    <input type="date" name="new_delivery_date" id="new_delivery_date"
                           value="{{ old('new_delivery_date') }}" min="{{ $ymd($delivery->delivery_date) }}" required>
                </div>

                <div class="form-group">
                    <label for="approval_date">Approval Date *</label>
                    <input type="date" name="approval_date" id="approval_date" value="{{ old('approval_date') }}" required>
                </div>

                <div class="form-group full-width">
                    <label for="extension_reason">Reason for Extension *</label>
                    <textarea name="extension_reason" id="extension_reason" rows="3" maxlength="2000" required
                              placeholder="Enter the reason for the approved extension...">{{ old('extension_reason') }}</textarea>
                </div>

                <div class="form-group full-width">
                    <label for="approved_by">Approved By *</label>
                    <input type="text" name="approved_by" id="approved_by" value="{{ old('approved_by') }}"
                           maxlength="255" required placeholder="Name of approving authority">
                </div>
            </div>

            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-floppy-disk"></i> Save Approved Extension
            </button>
        </form>
    </div>

    <h4 class="subsection-title"><i class="fa-solid fa-clock-rotate-left"></i> Extension History</h4>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Original Deadline</th>
                    <th>Previous Deadline</th>
                    <th>New Deadline</th>
                    <th>Reason</th>
                    <th>Approved By</th>
                    <th>Approval Date</th>
                    <th>Date Recorded</th>
                </tr>
            </thead>
            <tbody>
                @forelse($extensionsSorted as $extension)
                    <tr>
                        <td data-label="Original">{{ $extension->original_delivery_date ? \Carbon\Carbon::parse($extension->original_delivery_date)->format('M d, Y') : '-' }}</td>
                        <td data-label="Previous">{{ $extension->previous_delivery_date ? \Carbon\Carbon::parse($extension->previous_delivery_date)->format('M d, Y') : '-' }}</td>
                        <td data-label="New Deadline">
                            <strong class="new-deadline">{{ $extension->new_delivery_date ? \Carbon\Carbon::parse($extension->new_delivery_date)->format('M d, Y') : '-' }}</strong>
                        </td>
                        <td data-label="Reason">{{ $extension->extension_reason }}</td>
                        <td data-label="Approved By">{{ $extension->approved_by ?? '-' }}</td>
                        <td data-label="Approval Date">{{ $extension->approval_date ? \Carbon\Carbon::parse($extension->approval_date)->format('M d, Y') : '-' }}</td>
                        <td data-label="Recorded">{{ $extension->created_at ? $extension->created_at->format('M d, Y h:i A') : '-' }}</td>
                    </tr>
                @empty
                    <tr class="empty-tr">
                        <td colspan="7" class="empty-row"><i class="fa-regular fa-calendar-xmark"></i> No approved extensions recorded yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

{{-- ================= DELIVERY DOCUMENTS ================= --}}
<section class="card">
    <div class="card-head">
        <h3><span class="ico"><i class="fa-solid fa-paperclip"></i></span> Delivery Documents</h3>
    </div>
    <p class="card-desc">Upload and manage supporting documents for this delivery transaction.</p>

    <form action="{{ route('deliveries.documents.upload', $delivery->id) }}" method="POST" enctype="multipart/form-data" class="form-card">
        @csrf

        <div class="form-grid">
            <div class="form-group full-width">
                <label for="documents">Select Document File(s) *</label>
                <input type="file" name="documents[]" id="documents" accept=".pdf,.jpg,.jpeg,.png" multiple required>
                <small class="file-note">PDF, JPG, JPEG, PNG. Maximum 10 MB per file. You can select multiple files.</small>
            </div>
        </div>

        <button type="submit" class="btn btn-primary">
            <i class="fa-solid fa-upload"></i> Upload Documents
        </button>
    </form>

    <h4 class="subsection-title"><i class="fa-solid fa-folder-open"></i> Uploaded Documents</h4>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>File Name</th>
                    <th>Date Uploaded</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($delivery->documents->sortByDesc('id') as $document)
                    <tr>
                        <td data-label="File Name">{{ $document->original_name }}</td>
                        <td data-label="Uploaded">{{ $document->created_at ? $document->created_at->format('M d, Y h:i A') : '-' }}</td>
                        <td class="actions-cell">
                            <a href="{{ route('deliveries.documents.view', [$delivery->id, $document->id]) }}" target="_blank" class="btn-action btn-view"><i class="fa-solid fa-eye"></i> View</a>
                            <a href="{{ route('deliveries.documents.download', [$delivery->id, $document->id]) }}" class="btn-action btn-download"><i class="fa-solid fa-download"></i> Download</a>
                            <form action="{{ route('deliveries.documents.delete', [$delivery->id, $document->id]) }}" method="POST" class="delete-form">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-action btn-delete"><i class="fa-solid fa-trash"></i> Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr class="empty-tr">
                        <td colspan="3" class="empty-row"><i class="fa-regular fa-folder-open"></i> No delivery documents uploaded yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

{{-- ================= TRANSACTION DOCUMENTS (TABBED) ================= --}}
<section id="transactionDocumentsSection">
    <div class="card-head" style="border:none;margin-bottom:6px;padding-bottom:0;">
        <h3 style="font-size:16px;font-weight:700;color:var(--text-strong);display:flex;align-items:center;gap:10px;">
            <span class="ico" style="width:32px;height:32px;border-radius:9px;background:#e0f2fe;color:var(--primary);display:grid;place-items:center;font-size:14px;"><i class="fa-solid fa-folder-tree"></i></span>
            Transaction Documents
        </h3>
    </div>
    <p class="card-desc" style="margin-top:0;">Switch between document types to create, edit, view, print, and manage records for this delivery.</p>

    <div class="doc-tabs" role="tablist" aria-label="Transaction Documents">
        @foreach($docTabs as $key => $tab)
            <button type="button"
                    class="doc-tab-btn {{ $loop->first ? 'active' : '' }}"
                    data-tab="{{ $key }}" role="tab"
                    aria-selected="{{ $loop->first ? 'true' : 'false' }}">
                <i class="fa-solid {{ $tab['icon'] }}"></i>
                <span>{{ $tab['label'] }}</span>
                <span class="tab-count">{{ $tab['count'] }}</span>
            </button>
        @endforeach
    </div>

    <div class="tab-panel-card">

        {{-- TAB 1: NOTICE OF DELIVERY --}}
        <div class="doc-tab-panel active" data-panel="notice">
            <div class="panel-top-row">
                <div>
                    <h4>Notice of Delivery</h4>
                    <p class="form-description">Create, edit, print, and manage all Notices of Delivery for this transaction.</p>
                </div>
                <a href="{{ route('deliveries.notices.create', $delivery->id) }}" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Create Notice of Delivery</a>
            </div>

            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>Notice Number</th><th>Notice Date</th><th>File Name</th><th>Remarks</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse($delivery->notices->sortByDesc('id') as $notice)
                            <tr>
                                <td data-label="Notice No."><strong>{{ $notice->document_number }}</strong></td>
                                <td data-label="Date">{{ $notice->document_date ? $notice->document_date->format('M d, Y') : '-' }}</td>
                                <td data-label="File">{{ $notice->original_name ?? 'No file uploaded' }}</td>
                                <td data-label="Remarks">{{ $notice->remarks ?? '-' }}</td>
                                <td class="actions-cell">
                                    <a href="{{ route('deliveries.notices.edit', [$delivery->id, $notice->id]) }}" class="btn-action btn-edit"><i class="fa-solid fa-pen"></i> Edit</a>
                                    <a href="{{ route('deliveries.notices.print', [$delivery->id, $notice->id]) }}"
                                       data-url="{{ route('deliveries.notices.print', [$delivery->id, $notice->id]) }}"
                                       data-mode="print" data-title="Print Notice of Delivery"
                                       class="btn-action btn-print js-doc-modal"><i class="fa-solid fa-print"></i> Print</a>
                                    @if($notice->file_path)
                                        <a href="{{ route('deliveries.notices.view', [$delivery->id, $notice->id]) }}" target="_blank" class="btn-action btn-view"><i class="fa-solid fa-eye"></i> View File</a>
                                        <a href="{{ route('deliveries.notices.download', [$delivery->id, $notice->id]) }}" class="btn-action btn-download"><i class="fa-solid fa-download"></i> Download</a>
                                    @endif
                                    <form action="{{ route('deliveries.notices.delete', [$delivery->id, $notice->id]) }}" method="POST" class="delete-form">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-action btn-delete"><i class="fa-solid fa-trash"></i> Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr class="empty-tr"><td colspan="5" class="empty-row"><i class="fa-regular fa-folder-open"></i> No Notices of Delivery recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- TAB 2: REQUEST FOR INSPECTION (RFI) --}}
        <div class="doc-tab-panel" data-panel="rfi">
            <div class="panel-top-row">
                <div>
                    <h4>Request for Inspection (RFI)</h4>
                    <p class="form-description">Create, edit, print, and manage all Requests for Inspection for this transaction.</p>
                </div>
                <a href="{{ route('deliveries.inspection-requests.create', $delivery->id) }}" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Create Request for Inspection</a>
            </div>

            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>RFI Number</th><th>Request Date</th><th>File Name</th><th>Remarks</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse($delivery->inspectionRequests->sortByDesc('id') as $inspectionRequest)
                            <tr>
                                <td data-label="RFI No."><strong>{{ $inspectionRequest->document_number }}</strong></td>
                                <td data-label="Date">{{ $inspectionRequest->document_date ? $inspectionRequest->document_date->format('M d, Y') : '-' }}</td>
                                <td data-label="File">{{ $inspectionRequest->original_name ?? 'No file uploaded' }}</td>
                                <td data-label="Remarks">{{ $inspectionRequest->remarks ?? '-' }}</td>
                                <td class="actions-cell">
                                    <a href="{{ route('deliveries.inspection-requests.edit', [$delivery->id, $inspectionRequest->id]) }}" class="btn-action btn-edit"><i class="fa-solid fa-pen"></i> Edit</a>
                                    <a href="{{ route('deliveries.inspection-requests.print', [$delivery->id, $inspectionRequest->id]) }}"
                                       data-url="{{ route('deliveries.inspection-requests.print', [$delivery->id, $inspectionRequest->id]) }}"
                                       data-mode="print" data-title="Print Request for Inspection"
                                       class="btn-action btn-print js-doc-modal"><i class="fa-solid fa-print"></i> Print</a>
                                    @if($inspectionRequest->file_path)
                                        <a href="{{ route('deliveries.inspection-requests.view', [$delivery->id, $inspectionRequest->id]) }}" target="_blank" class="btn-action btn-view"><i class="fa-solid fa-eye"></i> View File</a>
                                        <a href="{{ route('deliveries.inspection-requests.download', [$delivery->id, $inspectionRequest->id]) }}" class="btn-action btn-download"><i class="fa-solid fa-download"></i> Download</a>
                                    @endif
                                    <form action="{{ route('deliveries.inspection-requests.delete', [$delivery->id, $inspectionRequest->id]) }}" method="POST" class="delete-form">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-action btn-delete"><i class="fa-solid fa-trash"></i> Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr class="empty-tr"><td colspan="5" class="empty-row"><i class="fa-regular fa-folder-open"></i> No Requests for Inspection recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- TAB 3: IAR --}}
        <div class="doc-tab-panel" data-panel="iar">
            <div class="panel-top-row">
                <div>
                    <h4>Inspection and Acceptance Report (IAR)</h4>
                    <p class="form-description">Create, edit, view, print, and manage all Inspection and Acceptance Reports for this transaction.</p>
                </div>

                @if(!$delivery->hasControlNo())
                    <button type="button" class="btn btn-primary" disabled title="Wala pang Control No."><i class="fa-solid fa-lock"></i> Create IAR</button>
                @elseif($delivery->iars->isNotEmpty())
                    {{-- Isang IAR lang bawat Control No. --}}
                @else
                    <a href="{{ route('deliveries.iars.create', $delivery->id) }}" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Create IAR</a>
                @endif

                @if($delivery->iars->isEmpty())
                    <a href="{{ route('deliveries.iars.preview', $delivery->id) }}"
                       data-url="{{ route('deliveries.iars.preview', $delivery->id) }}"
                       data-mode="view" data-title="View IAR"
                       class="btn-action btn-view js-doc-modal"><i class="fa-solid fa-eye"></i> View IAR</a>
                @endif
            </div>

            {{-- Paalala kung bakit naka-lock ang Create IAR --}}
            @if(!$delivery->hasControlNo())
                <div role="note" style="display:flex;gap:12px;align-items:flex-start;background:#fffbeb;border:1px solid #fcd34d;color:#92400e;border-radius:12px;padding:14px 16px;margin-bottom:16px;font-size:13px;line-height:1.5;">
                    <i class="fa-solid fa-lock" style="margin-top:3px;"></i>
                    <div>
                        <strong>Create IAR is locked because there is no Control No. yet.</strong><br>
                        To unlock it, open the Edit page, select the option to assign a Control No., then save.
                        <div style="margin-top:8px;">
                            <a href="{{ route('deliveries.edit', $delivery) }}" class="btn-action btn-edit">
                                <i class="fa-solid fa-pen"></i> Assign Control No.
                            </a>
                        </div>
                    </div>
                </div>
            @endif

            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>IAR Number</th><th>IAR Date</th><th>Supplier</th><th>PO Number</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse($delivery->iars->sortByDesc('id') as $iar)
                            @php $iarData = is_array($iar->form_data) ? $iar->form_data : []; @endphp
                            <tr>
                                <td data-label="IAR No."><strong>{{ $delivery->control_no ?: '-' }}</strong></td>
                                <td data-label="Date">
                                    {{ $delivery->hasControlNo() && $delivery->iar_date ? $delivery->iar_date->format('M d, Y') : '-' }}
                                </td>
                                <td data-label="Supplier">{{ $iarData['supplier'] ?? '-' }}</td>
                                <td data-label="PO No.">{{ $iarData['po_no'] ?? '-' }}</td>
                                <td class="actions-cell">
                                    <a href="{{ route('deliveries.iars.view', [$delivery->id, $iar->id]) }}"
                                       data-url="{{ route('deliveries.iars.view', [$delivery->id, $iar->id]) }}"
                                       data-mode="view" data-title="View IAR"
                                       class="btn-action btn-view js-doc-modal"><i class="fa-solid fa-eye"></i> View</a>
                                    @if($delivery->hasControlNo())
                                    <a href="{{ route('deliveries.iars.edit', [$delivery->id, $iar->id]) }}" class="btn-action btn-edit"><i class="fa-solid fa-pen"></i> Edit</a>
                                    <a href="{{ route('deliveries.iars.print', [$delivery->id, $iar->id]) }}"
                                       data-url="{{ route('deliveries.iars.print', [$delivery->id, $iar->id]) }}"
                                       data-mode="print" data-title="Print IAR"
                                       class="btn-action btn-print js-doc-modal"><i class="fa-solid fa-print"></i> Print</a>
                                    @endif
                                    <form action="{{ route('deliveries.iars.delete', [$delivery->id, $iar->id]) }}" method="POST" class="delete-form">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-action btn-delete"><i class="fa-solid fa-trash"></i> Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr class="empty-tr"><td colspan="5" class="empty-row"><i class="fa-regular fa-folder-open"></i> No Inspection and Acceptance Reports recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- TAB 4: RIS --}}
        <div class="doc-tab-panel" data-panel="ris">
            <div class="panel-top-row">
                <div>
                    <h4>Requisition and Issue Slip (RIS)</h4>
                    <p class="form-description">Create, edit, view, print, and manage all Requisition and Issue Slips for this transaction.</p>
                </div>
                <a href="{{ route('deliveries.riss.create', $delivery->id) }}" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Create RIS</a>
            </div>

            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>RIS Number</th><th>Requested Date</th><th>Division</th><th>Office</th><th>Purpose</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse($delivery->riss->sortByDesc('id') as $ris)
                            @php $risData = is_array($ris->form_data) ? $ris->form_data : []; @endphp
                            <tr>
                                <td data-label="RIS No."><strong>{{ $risData['ris_no'] ?? $ris->document_number ?? '-' }}</strong></td>
                                <td data-label="Requested">
                                    {{ !empty($risData['requested_by_date'])
                                        ? \Carbon\Carbon::parse($risData['requested_by_date'])->format('M d, Y')
                                        : ($ris->document_date ? $ris->document_date->format('M d, Y') : '-') }}
                                </td>
                                <td data-label="Division">{{ $risData['division'] ?? '-' }}</td>
                                <td data-label="Office">{{ $risData['office'] ?? '-' }}</td>
                                <td data-label="Purpose">{{ $risData['purpose'] ?? '-' }}</td>
                                <td class="actions-cell">
                                    <a href="{{ route('deliveries.riss.view', [$delivery->id, $ris->id]) }}"
                                       data-url="{{ route('deliveries.riss.view', [$delivery->id, $ris->id]) }}"
                                       data-mode="view" data-title="View RIS"
                                       class="btn-action btn-view js-doc-modal"><i class="fa-solid fa-eye"></i> View</a>
                                    <a href="{{ route('deliveries.riss.edit', [$delivery->id, $ris->id]) }}" class="btn-action btn-edit"><i class="fa-solid fa-pen"></i> Edit</a>
                                    <a href="{{ route('deliveries.riss.print', [$delivery->id, $ris->id]) }}"
                                       data-url="{{ route('deliveries.riss.print', [$delivery->id, $ris->id]) }}"
                                       data-mode="print" data-title="Print RIS"
                                       class="btn-action btn-print js-doc-modal"><i class="fa-solid fa-print"></i> Print</a>
                                    <form action="{{ route('deliveries.riss.delete', [$delivery->id, $ris->id]) }}" method="POST" class="delete-form">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-action btn-delete"><i class="fa-solid fa-trash"></i> Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr class="empty-tr"><td colspan="6" class="empty-row"><i class="fa-regular fa-folder-open"></i> No Requisition and Issue Slips recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- TAB 5: ICS --}}
        <div class="doc-tab-panel" data-panel="ics">
            <div class="panel-top-row">
                <div>
                    <h4>Inventory Custodian Slip (ICS)</h4>
                    <p class="form-description">Create, edit, view, print, and manage Inventory Custodian Slips for this transaction.</p>
                </div>
                <a href="{{ route('deliveries.ics.create', $delivery->id) }}" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Create ICS</a>
            </div>

            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>ICS Number</th><th>Received By</th><th>Attested By</th><th>Items</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse($delivery->ics->sortByDesc('id') as $ics)
                            @php
                                $icsData  = is_array($ics->form_data) ? $ics->form_data : [];
                                $icsItems = $icsData['items'] ?? [];
                            @endphp
                            <tr>
                                <td data-label="ICS No."><strong>{{ $icsData['ics_no'] ?? $ics->document_number ?? '-' }}</strong></td>
                                <td data-label="Received By">{{ $icsData['received_by_name'] ?? '-' }}</td>
                                <td data-label="Attested By">{{ $icsData['attested_by_name'] ?? '-' }}</td>
                                <td data-label="Items">{{ is_array($icsItems) ? count($icsItems) : 0 }} item(s)</td>
                                <td class="actions-cell">
                                    <a href="{{ route('deliveries.ics.view', [$delivery->id, $ics->id]) }}"
                                    data-url="{{ route('deliveries.ics.view', [$delivery->id, $ics->id]) }}"
                                    data-mode="view" data-title="View ICS"
                                    class="btn-action btn-view js-doc-modal">
                                        <i class="fa-solid fa-eye"></i> View
                                    </a>

                                    <a href="{{ route('deliveries.ics.edit', [$delivery->id, $ics->id]) }}"
                                    class="btn-action btn-edit">
                                        <i class="fa-solid fa-pen"></i> Edit
                                    </a>

                                    <form action="{{ route('deliveries.ics.copy', [$delivery->id, $ics->id]) }}"
                                        method="POST" style="display:inline-flex; margin:0;">
                                        @csrf
                                        <button type="submit" class="btn-action btn-copy">
                                            <i class="fa-solid fa-copy"></i> Copy
                                        </button>
                                    </form>

                                    <a href="{{ route('deliveries.ics.print', [$delivery->id, $ics->id]) }}"
                                    data-url="{{ route('deliveries.ics.print', [$delivery->id, $ics->id]) }}"
                                    data-mode="print" data-title="Print ICS"
                                    class="btn-action btn-print js-doc-modal">
                                        <i class="fa-solid fa-print"></i> Print
                                    </a>

                                    <form action="{{ route('deliveries.ics.delete', [$delivery->id, $ics->id]) }}"
                                        method="POST" class="delete-form">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-action btn-delete">
                                            <i class="fa-solid fa-trash"></i> Delete
                                        </button>
                                    </form>
                                </td>

                            </tr>
                        @empty
                            <tr class="empty-tr"><td colspan="5" class="empty-row"><i class="fa-regular fa-folder-open"></i> No Inventory Custodian Slips recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- TAB 6: PAR --}}
        <div class="doc-tab-panel" data-panel="par">
            <div class="panel-top-row">
                <div>
                    <h4>Property Acknowledgment Receipt (PAR)</h4>
                    <p class="form-description">Create, edit, view, print, and manage Property Acknowledgment Receipts for this transaction.</p>
                </div>
                <a href="{{ route('deliveries.pars.create', $delivery->id) }}" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Create PAR</a>
            </div>

            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>PAR Number</th><th>Received By</th><th>Issued By</th><th>Items</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse($delivery->pars->sortByDesc('id') as $par)
                            @php
                                $parData  = is_array($par->form_data) ? $par->form_data : [];
                                $parItems = $parData['items'] ?? [];
                            @endphp
                            <tr>
                                <td data-label="PAR No."><strong>{{ $parData['par_no'] ?? $par->document_number ?? '-' }}</strong></td>
                                <td data-label="Received By">{{ $parData['received_by_name'] ?? '-' }}</td>
                                <td data-label="Issued By">{{ $parData['issued_by_name'] ?? '-' }}</td>
                                <td data-label="Items">{{ is_array($parItems) ? count($parItems) : 0 }} item(s)</td>

                                <td class="actions-cell">
                                    <a href="{{ route('deliveries.pars.view', [$delivery->id, $par->id]) }}"
                                    data-url="{{ route('deliveries.pars.view', [$delivery->id, $par->id]) }}"
                                    data-mode="view" data-title="View PAR"
                                    class="btn-action btn-view js-doc-modal">
                                        <i class="fa-solid fa-eye"></i> View
                                    </a>

                                    <a href="{{ route('deliveries.pars.edit', [$delivery->id, $par->id]) }}"
                                    class="btn-action btn-edit">
                                        <i class="fa-solid fa-pen"></i> Edit
                                    </a>

                                    <form action="{{ route('deliveries.pars.copy', [$delivery->id, $par->id]) }}"
                                        method="POST" style="display:inline-flex; margin:0;">
                                        @csrf
                                        <button type="submit" class="btn-action btn-copy">
                                            <i class="fa-solid fa-copy"></i> Copy
                                        </button>
                                    </form>

                                    <a href="{{ route('deliveries.pars.print', [$delivery->id, $par->id]) }}"
                                    data-url="{{ route('deliveries.pars.print', [$delivery->id, $par->id]) }}"
                                    data-mode="print" data-title="Print PAR"
                                    class="btn-action btn-print js-doc-modal">
                                        <i class="fa-solid fa-print"></i> Print
                                    </a>

                                    <form action="{{ route('deliveries.pars.delete', [$delivery->id, $par->id]) }}"
                                        method="POST" class="delete-form">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-action btn-delete">
                                            <i class="fa-solid fa-trash"></i> Delete
                                        </button>
                                    </form>
                                </td>

                            </tr>
                        @empty
                            <tr class="empty-tr"><td colspan="5" class="empty-row"><i class="fa-regular fa-folder-open"></i> No PAR records found for this delivery.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- TAB 7: DV --}}
        <div class="doc-tab-panel" data-panel="dv">
            <div class="panel-top-row">
                <div>
                    <h4>Disbursement Voucher (DV)</h4>
                    <p class="form-description">Manage disbursement vouchers for this delivery.</p>
                </div>
                <a href="{{ route('deliveries.dvs.create', $delivery) }}" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Create DV</a>
            </div>

            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>DV No.</th><th>DV Date</th><th>Payee</th><th>Amount</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse($delivery->dvs->sortByDesc('id') as $dv)
                            @php
                                $dvData = is_array($dv->form_data) ? $dv->form_data : [];
                                $totalAmount = collect($dvData['particulars'] ?? [])
                                    ->sum(fn ($item) => (float) ($item['amount'] ?? 0));
                            @endphp
                            <tr>
                                <td data-label="DV No."><strong>{{ $dv->document_number ?? '-' }}</strong></td>
                                <td data-label="Date">{{ $dv->document_date ? $dv->document_date->format('M d, Y') : '-' }}</td>
                                <td data-label="Payee">{{ $dvData['payee'] ?? '-' }}</td>
                                <td data-label="Amount"><strong>₱{{ number_format($totalAmount, 2) }}</strong></td>
                                <td class="actions-cell">
                                    <a href="{{ route('deliveries.dvs.view', [$delivery, $dv]) }}"
                                       data-url="{{ route('deliveries.dvs.view', [$delivery, $dv]) }}"
                                       data-mode="view" data-title="View DV"
                                       class="btn-action btn-view js-doc-modal"><i class="fa-solid fa-eye"></i> View</a>
                                    <a href="{{ route('deliveries.dvs.edit', [$delivery, $dv]) }}" class="btn-action btn-edit"><i class="fa-solid fa-pen"></i> Edit</a>
                                    <a href="{{ route('deliveries.dvs.print', [$delivery, $dv]) }}"
                                       data-url="{{ route('deliveries.dvs.print', [$delivery, $dv]) }}"
                                       data-mode="print" data-title="Print DV"
                                       class="btn-action btn-print js-doc-modal"><i class="fa-solid fa-print"></i> Print</a>
                                    <form action="{{ route('deliveries.dvs.delete', [$delivery, $dv]) }}" method="POST" class="delete-form">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-action btn-delete"><i class="fa-solid fa-trash"></i> Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr class="empty-tr"><td colspan="5" class="empty-row"><i class="fa-regular fa-folder-open"></i> No Disbursement Voucher has been created for this delivery yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</section>

{{-- ================= DOCUMENT MODAL (View / Print) ================= --}}
<div class="doc-modal" id="docModal" aria-hidden="true">
    <div class="doc-modal-box" role="dialog" aria-modal="true" aria-labelledby="docModalTitle">
        <div class="doc-modal-head">
            <h3 id="docModalTitle">Document</h3>
            <button type="button" class="doc-modal-x" data-modal-close aria-label="Close"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="doc-modal-body">
            <div class="doc-modal-loading" id="docModalLoading"><span><i class="fa-solid fa-spinner fa-spin"></i> Loading document...</span></div>
            <iframe id="docModalFrame" title="Document preview"></iframe>
        </div>
        <div class="doc-modal-foot">
            <button type="button" class="btn btn-primary" id="docModalPrint" style="display:none;"><i class="fa-solid fa-print"></i> Print</button>
            <button type="button" class="btn btn-secondary" id="docModalClose" data-modal-close>Close</button>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {

    // ==========================================
    // TABS
    // ==========================================
    const tabButtons = document.querySelectorAll('.doc-tab-btn');
    const tabPanels  = document.querySelectorAll('.doc-tab-panel');

    function activateTab(tabKey) {
        tabButtons.forEach(function (btn) {
            const isMatch = btn.getAttribute('data-tab') === tabKey;

            btn.classList.toggle('active', isMatch);
            btn.setAttribute('aria-selected', isMatch ? 'true' : 'false');

            if (isMatch && btn.scrollIntoView) {
                btn.scrollIntoView({
                    block: 'nearest',
                    inline: 'center'
                });
            }
        });

        tabPanels.forEach(function (panel) {
            panel.classList.toggle(
                'active',
                panel.getAttribute('data-panel') === tabKey
            );
        });
    }

    tabButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const key = this.getAttribute('data-tab');

            activateTab(key);

            if (history.replaceState) {
                history.replaceState(null, '', '#tab-' + key);
            }
        });
    });

    if (location.hash.indexOf('#tab-') === 0) {
        const key = location.hash.replace('#tab-', '');

        if (document.querySelector(
            '.doc-tab-btn[data-tab="' + key + '"]'
        )) {
            activateTab(key);
        }
    }


    // ==========================================
    // IAR CHECKLIST: jump to the missing document's tab
    // ==========================================
    document.querySelectorAll('[data-tab-jump]').forEach(function (el) {
        el.addEventListener('click', function () {
            const key = this.getAttribute('data-tab-jump');
            const btn = document.querySelector('.doc-tab-btn[data-tab="' + key + '"]');

            if (btn) {
                btn.click();
            }

            const section = document.getElementById('transactionDocumentsSection');
            if (section) {
                section.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });


    // ==========================================
    // DOCUMENT MODAL (VIEW / PRINT)
    // ==========================================
    const docModal   = document.getElementById('docModal');
    const docFrame   = document.getElementById('docModalFrame');
    const docLoading = document.getElementById('docModalLoading');
    const docTitle   = document.getElementById('docModalTitle');
    const docPrint   = document.getElementById('docModalPrint');
    const docClose   = document.getElementById('docModalClose');

    function openDocModal(url, title, mode) {
        docTitle.textContent = title;
        docLoading.style.display = 'grid';

        docPrint.style.display =
            (mode === 'print') ? 'inline-flex' : 'none';

        docClose.textContent =
            (mode === 'print') ? 'Cancel' : 'Close';

        docFrame.src = url +
            (url.indexOf('?') > -1 ? '&' : '?') + 'embed=1';

        docModal.classList.add('open');
        docModal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('modal-open');
    }

    function closeDocModal() {
        docModal.classList.remove('open');
        docModal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('modal-open');

        docFrame.src = 'about:blank';
    }

    docFrame.addEventListener('load', function () {
        if (docFrame.src && docFrame.src !== 'about:blank') {
            docLoading.style.display = 'none';
        }
    });

    document.querySelectorAll('.js-doc-modal').forEach(function (link) {
        link.addEventListener('click', function (e) {

            if (
                e.ctrlKey ||
                e.metaKey ||
                e.shiftKey ||
                e.button === 1
            ) {
                return;
            }

            e.preventDefault();

            openDocModal(
                this.dataset.url,
                this.dataset.title,
                this.dataset.mode
            );
        });
    });

    docPrint.addEventListener('click', function () {
        docFrame.contentWindow.focus();
        docFrame.contentWindow.print();
    });

    docModal.querySelectorAll('[data-modal-close]').forEach(function (btn) {
        btn.addEventListener('click', closeDocModal);
    });

    docModal.addEventListener('click', function (e) {
        if (e.target === docModal) {
            closeDocModal();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (
            e.key === 'Escape' &&
            docModal.classList.contains('open')
        ) {
            closeDocModal();
        }
    });


    // ==========================================
    // SWEETALERT2 DELETE CONFIRMATION
    // ==========================================
    document.querySelectorAll('.delete-form').forEach(function (form) {

        form.addEventListener('submit', function (event) {

            // Prevent immediate deletion
            event.preventDefault();

            if (typeof Swal === 'undefined') {
                alert('SweetAlert2 is not loaded. Please check your internet connection and reload the page.');
                return;
            }

            Swal.fire({
                title: 'Are you sure?',
                text: 'This record will be deleted. This action cannot be undone.',
                icon: 'warning',

                showCancelButton: true,

                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#64748b',

                confirmButtonText: 'Yes, Delete',
                cancelButtonText: 'Cancel',

                reverseButtons: true,
                focusCancel: true,

                customClass: {
                    popup: 'custom-swal-popup',
                    confirmButton: 'custom-swal-confirm',
                    cancelButton: 'custom-swal-cancel'
                }

            }).then(function (result) {

                if (result.isConfirmed) {

                    // Submit the original Laravel DELETE form
                    HTMLFormElement.prototype.submit.call(form);
                }

            });

        });

    });


    // ==========================================
    // SWEETALERT2 EXTENSION CONFIRMATION
    // ==========================================
    const extensionForm = document.getElementById('extensionForm');

    if (extensionForm) {

        extensionForm.addEventListener('submit', function (event) {

            event.preventDefault();

            if (typeof Swal === 'undefined') {
                alert('SweetAlert2 is not loaded. Please check your internet connection and reload the page.');
                return;
            }

            Swal.fire({
                title: 'Confirm Delivery Extension?',
                text: 'Are you sure you want to record this approved delivery extension?',
                icon: 'question',

                showCancelButton: true,

                confirmButtonColor: '#0a2540',
                cancelButtonColor: '#64748b',

                confirmButtonText: 'Yes, Save Extension',
                cancelButtonText: 'Cancel',

                reverseButtons: true,
                focusCancel: true

            }).then(function (result) {

                if (result.isConfirmed) {
                    HTMLFormElement.prototype.submit.call(extensionForm);
                }

            });

        });

    }

});
</script>
@endsection