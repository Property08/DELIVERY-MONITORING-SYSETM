@extends('layouts.app')
@section('title', 'Recycle Bin')
@section('content')

<style>
    .recycle-page { width: 100%; --danger: #dc2626; --danger-soft: #fee2e2; --ok: #15803d; --ok-soft: #dcfce7; }

    /* ---------- Header ---------- */
    .page-header { display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap; margin-bottom: 22px; }
    .page-title { display: flex; align-items: center; gap: 14px; }
    .page-title .icon-tile {
        width: 48px; height: 48px; border-radius: 14px; display: grid; place-items: center; flex-shrink: 0;
        background: linear-gradient(135deg, #fee2e2, #fecaca); color: var(--danger); font-size: 20px;
        box-shadow: 0 4px 12px rgba(220, 38, 38, .15);
    }
    .page-header h1 { color: var(--text-strong); font-size: clamp(22px, 3vw, 28px); font-weight: 700; letter-spacing: -.3px; margin: 0 0 3px; }
    .page-header p { color: var(--muted); font-size: 13.5px; max-width: 560px; margin: 0; }

    /* ---------- Alerts ---------- */
    .alert { display: flex; gap: 10px; align-items: flex-start; padding: 13px 16px; border-radius: 12px; font-size: 13px; margin-bottom: 16px; position: relative; animation: slideIn .3s ease; }
    .alert i { margin-top: 2px; }
    .alert span { flex: 1; }
    .alert-success { background: #ecfdf5; border: 1px solid #a7f3d0; color: #166534; font-weight: 500; }
    .alert-danger  { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
    .alert-info    { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; }
    .alert-close { background: none; border: none; cursor: pointer; color: inherit; opacity: .55; font-size: 13px; padding: 2px 4px; }
    .alert-close:hover { opacity: 1; }
    .alert.is-hiding { opacity: 0; transform: translateY(-6px); transition: all .3s; }
    @keyframes slideIn { from { opacity: 0; transform: translateY(-6px); } to { opacity: 1; transform: none; } }

    /* ---------- Search ---------- */
    .filter-card { background: var(--surface); border: 1px solid var(--border); padding: 16px; border-radius: var(--radius); margin-bottom: 18px; box-shadow: var(--shadow-sm); }
    .search-form { display: grid; grid-template-columns: minmax(220px, 1fr) auto auto; gap: 12px; align-items: center; }
    .search-input-wrap { position: relative; }
    .search-input-wrap > i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 13px; pointer-events: none; }
    .search-form input {
        width: 100%; height: 42px; padding: 8px 38px 8px 38px; border: 1px solid #d5dce8; border-radius: 10px;
        font-size: 13.5px; color: var(--text); outline: none; transition: border-color .2s, box-shadow .2s; background: #fff;
    }
    .search-form input:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(2, 132, 199, .14); }
    .search-clear { position: absolute; right: 8px; top: 50%; transform: translateY(-50%); width: 26px; height: 26px; border-radius: 50%; display: grid; place-items: center; color: #94a3b8; background: #f1f5f9; font-size: 11px; text-decoration: none; transition: all .15s; }
    .search-clear:hover { background: #e2e8f0; color: #475569; }
    .search-form .btn { height: 42px; }
    .search-result-note { margin-top: 12px; font-size: 12.5px; color: var(--muted); display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .search-result-note .chip { background: #e0f2fe; color: #0369a1; padding: 3px 10px; border-radius: 999px; font-weight: 600; }

    /* ---------- Table card ---------- */
    .recycle-card { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 20px 22px; box-shadow: var(--shadow-sm); }
    .table-heading { display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 16px; padding-bottom: 14px; border-bottom: 1px solid #f1f5f9; }
    .table-heading h3 { color: var(--text-strong); font-size: 16px; font-weight: 700; display: flex; align-items: center; gap: 9px; margin: 0; }
    .table-heading h3 i { color: #ef4444; }
    .record-count-pill { background: #fee2e2; color: #b91c1c; padding: 6px 13px; border-radius: 999px; font-size: 12px; font-weight: 600; }

    .table-responsive { width: 100%; overflow-x: auto; border: 1px solid var(--border); border-radius: 12px; -webkit-overflow-scrolling: touch; }
    .recycle-table { width: 100%; min-width: 1100px; border-collapse: collapse; }
    .recycle-table th {
        background: #f8fafc; color: #475569; padding: 13px 14px; text-align: left; white-space: nowrap;
        font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .5px; border-bottom: 1px solid var(--border);
        position: sticky; top: 0; z-index: 1;
    }
    .recycle-table td { padding: 14px; border-bottom: 1px solid #f1f5f9; font-size: 13px; color: #334155; vertical-align: middle; }
    .recycle-table tbody tr { transition: background .15s; }
    .recycle-table tbody tr:hover { background: #f8fafc; }
    .recycle-table tbody tr:last-child td { border-bottom: none; }
    .recycle-table tbody tr.is-removing { opacity: .45; pointer-events: none; }

    .col-control { white-space: nowrap; }
    .control-no { display: inline-block; font-weight: 700; color: var(--primary); background: rgba(2, 132, 199, .08); padding: 4px 10px; border-radius: 8px; font-size: 12.5px; }
    .col-po { white-space: nowrap; font-variant-numeric: tabular-nums; }
    .col-amount { font-weight: 700; color: var(--text-strong); white-space: nowrap; font-variant-numeric: tabular-nums; }
    .col-desc { max-width: 260px; }
    .desc-text { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; line-height: 1.45; }
    .col-date { white-space: nowrap; }
    .date-main { display: block; color: #334155; font-weight: 500; }
    .date-sub { display: block; color: var(--muted); font-size: 11.5px; margin-top: 2px; }

    .supplier-cell { display: flex; align-items: center; gap: 10px; min-width: 0; }
    .supplier-avatar { width: 32px; height: 32px; border-radius: 10px; background: linear-gradient(135deg, #e0f2fe, #bae6fd); color: #0369a1; display: grid; place-items: center; font-size: 12.5px; font-weight: 700; flex-shrink: 0; }
    .supplier-name { font-weight: 500; line-height: 1.35; }

    /* sticky action column */
    .recycle-table th:last-child, .recycle-table td:last-child {
        position: sticky; right: 0; background: #fff; box-shadow: -6px 0 10px -6px rgba(15, 23, 42, .12);
    }
    .recycle-table th:last-child { background: #f8fafc; z-index: 2; }
    .recycle-table tbody tr:hover td:last-child { background: #f8fafc; }

    /* ---------- Badges ---------- */
    .status-badge { display: inline-flex; align-items: center; gap: 6px; padding: 5px 11px; border-radius: 999px; font-size: 11px; font-weight: 600; white-space: nowrap; }
    .status-badge::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
    .badge-released   { background: #dcfce7; color: #15803d; }
    .badge-pending    { background: #fef3c7; color: #b45309; }
    .badge-inspection { background: #e0f2fe; color: #0369a1; }
    .badge-rejected   { background: #fee2e2; color: #b91c1c; }
    .badge-default    { background: #f1f5f9; color: #475569; }

    /* ---------- Actions ---------- */
    .action-buttons { display: flex; align-items: center; gap: 6px; }
    .action-buttons form { margin: 0; display: inline-flex; }
    .btn-act {
        display: inline-flex; align-items: center; justify-content: center; gap: 6px;
        padding: 8px 13px; border-radius: 9px; font-size: 11.5px; font-weight: 600;
        border: 1px solid transparent; cursor: pointer; white-space: nowrap; font-family: inherit; transition: all .15s;
    }
    .btn-act:hover { transform: translateY(-1px); box-shadow: 0 3px 8px rgba(15, 23, 42, .12); }
    .btn-act:focus-visible { outline: 3px solid rgba(2, 132, 199, .35); outline-offset: 2px; }
    .btn-act:disabled { opacity: .7; cursor: wait; transform: none; box-shadow: none; }
    .btn-restore { background: var(--ok-soft); color: var(--ok); }
    .btn-restore:hover { background: #bbf7d0; }
    .btn-delete  { background: #fff; color: #b91c1c; border-color: #fecaca; }
    .btn-delete:hover  { background: var(--danger-soft); }

    /* ---------- Empty ---------- */
    .empty-message { text-align: center; padding: 64px 20px !important; color: #94a3b8; }
    .empty-icon { width: 72px; height: 72px; border-radius: 50%; background: #f1f5f9; display: grid; place-items: center; margin: 0 auto 14px; }
    .empty-icon i { font-size: 28px; color: #94a3b8; }
    .empty-message strong { display: block; color: #475569; font-size: 15px; margin-bottom: 4px; }
    .empty-message .btn { margin-top: 14px; }

    .pagination-area { margin-top: 18px; overflow-x: auto; display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
    .pagination-info { font-size: 12.5px; color: var(--muted); }

    /* ---------- Responsive ---------- */
    @media (max-width: 900px) {
        .recycle-card { padding: 16px 14px; }
        .table-responsive { border: none; overflow: visible; border-radius: 0; }

        .recycle-table { min-width: 0; display: block; }
        .recycle-table thead { display: none; }
        .recycle-table tbody { display: block; }

        .recycle-table tbody tr {
            display: grid; grid-template-columns: 1fr 1fr; gap: 14px 16px;
            background: #fff; border: 1px solid var(--border); border-left: 4px solid #ef4444;
            border-radius: 14px; padding: 16px; margin-bottom: 14px; box-shadow: var(--shadow-sm);
        }
        .recycle-table tbody tr:hover { background: #fff; }

        .recycle-table td {
            display: block; padding: 0; border: none; min-width: 0;
            position: static !important; box-shadow: none !important; background: transparent !important;
            overflow-wrap: anywhere;
        }
        .recycle-table td::before {
            content: attr(data-label); display: block; margin-bottom: 4px;
            font-size: 10.5px; font-weight: 600; text-transform: uppercase; letter-spacing: .5px; color: var(--muted);
        }
        .recycle-table td.cell-full { grid-column: 1 / -1; }
        .recycle-table td.cell-head {
            grid-column: 1 / -1; padding-bottom: 12px; border-bottom: 1px dashed #e3e8f0;
        }
        .recycle-table td.cell-head::before { display: none; }
        .recycle-table td.cell-actions { grid-column: 1 / -1; padding-top: 12px; border-top: 1px dashed #e3e8f0; }
        .recycle-table td.cell-actions::before { display: none; }

        .col-desc { max-width: none; }
        .action-buttons > form { flex: 1 1 0; }
        .action-buttons .btn-act { width: 100%; padding: 11px 8px; }

        .recycle-table tr.empty-row { display: block; border: none; border-left: none; box-shadow: none; padding: 0; }
        .recycle-table td.empty-message { display: block; grid-column: 1 / -1; }
        .recycle-table td.empty-message::before { display: none; }
    }

    @media (max-width: 640px) {
        .search-form { grid-template-columns: 1fr 1fr; }
        .search-input-wrap { grid-column: 1 / -1; }
        .page-header .btn { width: 100%; }
    }

    @media (max-width: 480px) {
        .recycle-table tbody tr { grid-template-columns: 1fr; }
        .page-title .icon-tile { display: none; }
    }

    @media (prefers-reduced-motion: reduce) {
        .alert, .btn-act, .recycle-table tbody tr { animation: none; transition: none; }
    }

    /* ===== Shared theme: navy header, gold line ===== */
    .recycle-page .page-header { background: #0b2942; border: 0; border-bottom: 5px solid #c9a227; border-radius: 8px; padding: 22px 24px; margin-bottom: 18px; }
    .recycle-page .page-header h1, .recycle-page .page-header h2 { color: #fff; }
    .recycle-page .page-header p, .recycle-page .page-header .dash-eyebrow { color: #b6cde6; }
    .recycle-page .recycle-card, .recycle-page .filter-card { border-radius: 8px; border-top: 3px solid #0b2942; box-shadow: none; }
    .recycle-page .recycle-table th { background: #0b2942; color: #fff; }
    @media (max-width: 560px) { .recycle-page .page-header { padding: 18px 16px; } }
</style>

<div class="recycle-page">

    {{-- HEADER --}}
    <div class="page-header">
        <div class="page-title">
            <div class="icon-tile"><i class="fa-solid fa-trash-can-arrow-up"></i></div>
            <div>
                <h1>Recycle Bin</h1>
                <p>View, restore, or permanently delete removed delivery records.</p>
            </div>
        </div>

        <a href="{{ route('deliveries.index') }}" class="btn btn-secondary">
            <i class="fa-solid fa-arrow-left"></i> Back to Delivery Records
        </a>
    </div>

    {{-- MESSAGES --}}
    @if(session('success'))
        <div class="alert alert-success" data-autohide="6000" role="status">
            <i class="fa-solid fa-circle-check"></i>
            <span>{{ session('success') }}</span>
            <button type="button" class="alert-close" aria-label="Dismiss"><i class="fa-solid fa-xmark"></i></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>
            <span>{{ session('error') }}</span>
            <button type="button" class="alert-close" aria-label="Dismiss"><i class="fa-solid fa-xmark"></i></button>
        </div>
    @endif

    <div class="alert alert-info">
        <i class="fa-solid fa-triangle-exclamation"></i>
        <span><strong>Heads up:</strong> “Delete Forever” cannot be undone. Restore a record first if you might need it again.</span>
    </div>

    {{-- SEARCH --}}
    <div class="filter-card">
        <form action="{{ route('deliveries.recycleBin') }}" method="GET" class="search-form">
            <div class="search-input-wrap">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" name="search"
                       placeholder="Search control no., PO, supplier, or item..."
                       value="{{ request('search') }}"
                       autocomplete="off">
                @if(request('search'))
                    <a href="{{ route('deliveries.recycleBin') }}" class="search-clear" title="Clear search" aria-label="Clear search">
                        <i class="fa-solid fa-xmark"></i>
                    </a>
                @endif
            </div>

            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-magnifying-glass"></i> Search
            </button>

            <a href="{{ route('deliveries.recycleBin') }}" class="btn btn-secondary">
                <i class="fa-solid fa-rotate-left"></i> Reset
            </a>
        </form>

        @if(request('search'))
            <div class="search-result-note">
                <span>Showing results for</span>
                <span class="chip">“{{ request('search') }}”</span>
                <span>· {{ $deliveries->total() }} {{ \Illuminate\Support\Str::plural('record', $deliveries->total()) }} found</span>
            </div>
        @endif
    </div>

    <div class="recycle-card">

        <div class="table-heading">
            <h3><i class="fa-solid fa-trash-can"></i> Deleted Delivery Records</h3>
            <span class="record-count-pill">Total Deleted: {{ $deliveries->total() }}</span>
        </div>

        <div class="table-responsive">
            <table class="recycle-table">

                <thead>
                    <tr>
                        <th>Control No.</th>
                        <th>PO / Contract No.</th>
                        <th>Supplier</th>
                        <th>Item / Description</th>
                        <th>Amount</th>
                        <th>Stage</th>
                        <th>Date Deleted</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($deliveries as $delivery)

                        @php
                            $stageText  = $delivery->stage ?? $delivery->status ?? '-';
                            $stageLower = strtolower($stageText);

                            if (str_contains($stageLower, 'released') || str_contains($stageLower, 'stock') || str_contains($stageLower, 'accepted')) {
                                $stageClass = 'badge-released';
                            } elseif (str_contains($stageLower, 'inspection') || str_contains($stageLower, 'dv prepared')) {
                                $stageClass = 'badge-inspection';
                            } elseif (str_contains($stageLower, 'rejected') || str_contains($stageLower, 'deficient')) {
                                $stageClass = 'badge-rejected';
                            } elseif ($stageText === '-') {
                                $stageClass = 'badge-default';
                            } else {
                                $stageClass = 'badge-pending';
                            }

                            $supplier = $delivery->supplier_name ?? null;
                            $initial  = $supplier ? mb_strtoupper(mb_substr(trim($supplier), 0, 1)) : '?';
                        @endphp

                        <tr>
                            <td data-label="Control No." class="col-control cell-head">
                                <span class="control-no">{{ $delivery->control_no ?? '-' }}</span>
                            </td>

                            <td data-label="PO / Contract No." class="col-po">{{ $delivery->po_number ?? '-' }}</td>

                            <td data-label="Supplier">
                                <div class="supplier-cell">
                                    <span class="supplier-avatar" aria-hidden="true">{{ $initial }}</span>
                                    <span class="supplier-name">{{ $supplier ?? '-' }}</span>
                                </div>
                            </td>

                            <td data-label="Item / Description" class="col-desc cell-full">
                                <span class="desc-text" title="{{ $delivery->item_description }}">{{ $delivery->item_description ?? '-' }}</span>
                            </td>

                            <td data-label="Amount" class="col-amount">₱{{ number_format((float) $delivery->contract_amount, 2) }}</td>

                            <td data-label="Stage"><span class="status-badge {{ $stageClass }}">{{ $stageText }}</span></td>

                            <td data-label="Date Deleted" class="col-date cell-full">
                                @if($delivery->deleted_at)
                                    <span class="date-main">{{ $delivery->deleted_at->format('M d, Y h:i A') }}</span>
                                    <span class="date-sub">{{ $delivery->deleted_at->diffForHumans() }}</span>
                                @else
                                    -
                                @endif
                            </td>

                            <td data-label="Action" class="cell-actions">
                                <div class="action-buttons">

                                    {{-- RESTORE --}}
                                    <form action="{{ route('deliveries.restore', $delivery->id) }}" method="POST" class="restore-form"
                                          data-control="{{ $delivery->control_no }}" data-supplier="{{ $supplier }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn-act btn-restore">
                                            <i class="fa-solid fa-rotate-left"></i> Restore
                                        </button>
                                    </form>

                                    {{-- PERMANENT DELETE --}}
                                    <form action="{{ route('deliveries.forceDelete', $delivery->id) }}" method="POST" class="permanent-form"
                                          data-control="{{ $delivery->control_no }}" data-supplier="{{ $supplier }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-act btn-delete">
                                            <i class="fa-solid fa-trash"></i> Delete Forever
                                        </button>
                                    </form>

                                </div>
                            </td>
                        </tr>

                    @empty

                        <tr class="empty-row">
                            <td colspan="8" class="empty-message">
                                <div class="empty-icon"><i class="fa-regular fa-trash-can"></i></div>
                                @if(request('search'))
                                    <strong>No matching records.</strong>
                                    Nothing in the Recycle Bin matches “{{ request('search') }}”.
                                    <div>
                                        <a href="{{ route('deliveries.recycleBin') }}" class="btn btn-secondary">
                                            <i class="fa-solid fa-rotate-left"></i> Clear search
                                        </a>
                                    </div>
                                @else
                                    <strong>Recycle Bin is empty.</strong>
                                    No deleted delivery records found.
                                @endif
                            </td>
                        </tr>

                    @endforelse
                </tbody>

            </table>
        </div>

        {{-- PAGINATION --}}
        @if($deliveries->hasPages())
            <div class="pagination-area">
                <span class="pagination-info">
                    Showing {{ $deliveries->firstItem() }}–{{ $deliveries->lastItem() }} of {{ $deliveries->total() }}
                </span>
                <div>{{ $deliveries->withQueryString()->links() }}</div>
            </div>
        @endif

    </div>

</div>

{{-- SWEETALERT CONFIRMATION --}}
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    // ---------- Dismissible / auto-hiding alerts ----------
    document.querySelectorAll('.alert').forEach(function (alertEl) {
        function hide() {
            alertEl.classList.add('is-hiding');
            setTimeout(function () { alertEl.remove(); }, 300);
        }
        var closeBtn = alertEl.querySelector('.alert-close');
        if (closeBtn) closeBtn.addEventListener('click', hide);
        var delay = parseInt(alertEl.dataset.autohide, 10);
        if (delay) setTimeout(hide, delay);
    });

    // ---------- Helpers ----------
    function esc(str) {
        var d = document.createElement('div');
        d.textContent = str || '';
        return d.innerHTML;
    }

    function recordSummary(form) {
        var control  = form.dataset.control  || '';
        var supplier = form.dataset.supplier || '';
        if (!control && !supplier) return '';
        return '<div style="margin:12px auto 0;padding:10px 14px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;font-size:13px;text-align:left;display:inline-block;min-width:220px;">' +
               (control  ? '<div><span style="color:#64748b;">Control No.:</span> <strong>' + esc(control)  + '</strong></div>' : '') +
               (supplier ? '<div><span style="color:#64748b;">Supplier:</span> <strong>'    + esc(supplier) + '</strong></div>' : '') +
               '</div>';
    }

    function setLoading(form) {
        var btn = form.querySelector('button[type="submit"]');
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Please wait...';
        }
        var row = form.closest('tr');
        if (row) row.classList.add('is-removing');
    }

    function confirmSubmit(selector, buildOptions, fallbackMessage) {
        document.querySelectorAll(selector).forEach(function (form) {
            form.addEventListener('submit', function (e) {
                e.preventDefault();

                if (typeof Swal === 'undefined') {
                    if (confirm(fallbackMessage)) { setLoading(form); form.submit(); }
                    return;
                }

                Swal.fire(Object.assign({
                    showCancelButton: true,
                    cancelButtonColor: '#6b7280',
                    cancelButtonText: 'Cancel',
                    reverseButtons: true,
                    focusCancel: true
                }, buildOptions(form))).then(function (result) {
                    if (result.isConfirmed) { setLoading(form); form.submit(); }
                });
            });
        });
    }

    // ---------- RESTORE ----------
    confirmSubmit('.restore-form', function (form) {
        return {
            title: 'Restore Record?',
            html: 'This delivery record will be returned to Delivery Records.' + recordSummary(form),
            icon: 'question',
            confirmButtonColor: '#15803d',
            confirmButtonText: 'Yes, Restore',
            focusCancel: false
        };
    }, 'Restore this delivery record?');

    // ---------- PERMANENT DELETE (type the control no. to confirm) ----------
    confirmSubmit('.permanent-form', function (form) {
        var control = (form.dataset.control || '').trim();
        var opts = {
            title: 'Permanently Delete?',
            html: 'This record will be permanently deleted and <strong>cannot be restored</strong>.' + recordSummary(form),
            icon: 'warning',
            confirmButtonColor: '#dc2626',
            confirmButtonText: 'Yes, Delete Forever'
        };

        if (control) {
            opts.input = 'text';
            opts.inputLabel = 'Type the Control No. (' + control + ') to confirm';
            opts.inputPlaceholder = control;
            opts.inputAutoTrim = true;
            opts.preConfirm = function (value) {
                if ((value || '').trim().toLowerCase() !== control.toLowerCase()) {
                    Swal.showValidationMessage('Control No. does not match.');
                    return false;
                }
                return true;
            };
            opts.focusCancel = false;
        }
        return opts;
    }, 'Permanently delete this record? This cannot be undone.');

});
</script>

@endsection