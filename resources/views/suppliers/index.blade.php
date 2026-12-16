@extends('layouts.app')
@section('title', 'Supplier Management')
@section('content')

<style>
    .sp-page {
        max-width: 1250px;
        margin: auto;
        padding: 24px;
    }

    /* ---------- Header ---------- */
    .sp-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        margin-bottom: 22px;
    }

    .sp-header h1 {
        color: #0A2540;
        font-size: 25px;
        font-weight: 700;
        margin: 0;
    }

    .sp-header p {
        color: #64748b;
        margin: 5px 0 0;
        font-size: 14px;
    }

    .sp-btn-primary {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        background: #0A2540;
        color: #fff;
        padding: 10px 16px;
        border-radius: 8px;
        text-decoration: none;
        font-size: 13px;
        font-weight: 600;
        transition: background .15s;
        white-space: nowrap;
    }

    .sp-btn-primary:hover { background: #12365e; }

    .sp-btn-primary:focus-visible,
    .sp-search button:focus-visible,
    .sp-action:focus-visible {
        outline: 2px solid #0A2540;
        outline-offset: 2px;
    }

    .sp-icon {
        width: 15px;
        height: 15px;
        flex-shrink: 0;
    }

    /* ---------- Alerts ---------- */
    .sp-alert {
        display: flex;
        align-items: center;
        gap: 9px;
        padding: 12px 14px;
        border-radius: 8px;
        margin-bottom: 16px;
        font-size: 13px;
    }

    .sp-alert.success {
        background: #dcfce7;
        color: #166534;
        border: 1px solid #bbf7d0;
    }

    .sp-alert.error {
        background: #fee2e2;
        color: #991b1b;
        border: 1px solid #fecaca;
    }

    /* ---------- Card & toolbar ---------- */
    .sp-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        box-shadow: 0 2px 8px rgba(0,0,0,.04);
        overflow: hidden;
    }

    .sp-toolbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        padding: 16px 20px;
        border-bottom: 1px solid #e2e8f0;
    }

    .sp-search {
        display: flex;
        gap: 8px;
        flex: 1;
        min-width: 260px;
        max-width: 480px;
    }

    .sp-search-field {
        position: relative;
        flex: 1;
    }

    .sp-search-field svg {
        position: absolute;
        left: 11px;
        top: 50%;
        transform: translateY(-50%);
        width: 15px;
        height: 15px;
        color: #94a3b8;
        pointer-events: none;
    }

    .sp-search-field input {
        width: 100%;
        padding: 10px 12px 10px 34px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 13px;
        box-sizing: border-box;
        outline: none;
    }

    .sp-search-field input:focus {
        border-color: #0A2540;
        box-shadow: 0 0 0 3px rgba(10,37,64,.08);
    }

    .sp-search button {
        background: #0A2540;
        color: #fff;
        border: none;
        padding: 0 18px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
    }

    .sp-search button:hover { background: #12365e; }

    .sp-clear {
        display: inline-flex;
        align-items: center;
        padding: 0 4px;
        font-size: 13px;
        color: #64748b;
        text-decoration: none;
        white-space: nowrap;
    }

    .sp-clear[hidden] { display: none; }

    .sp-clear:hover { color: #0A2540; text-decoration: underline; }

    .sp-count {
        color: #64748b;
        font-size: 13px;
    }

    .sp-count strong { color: #0A2540; }

    /* live search loading state */
    #spResults { transition: opacity .15s; }
    #spResults.loading { opacity: .45; pointer-events: none; }

    /* ---------- Table ---------- */
    .sp-table-wrap {
        width: 100%;
        overflow-x: auto;
    }

    .sp-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 820px;
    }

    .sp-table th {
        background: #f8fafc;
        color: #475569;
        font-size: 12px;
        font-weight: 600;
        text-align: left;
        padding: 12px 16px;
        white-space: nowrap;
        border-bottom: 1px solid #e2e8f0;
    }

    .sp-table td {
        padding: 14px 16px;
        border-bottom: 1px solid #eef2f7;
        font-size: 13px;
        color: #334155;
        vertical-align: middle;
    }

    .sp-table tbody tr:last-child td { border-bottom: none; }
    .sp-table tbody tr:hover td { background: #f8fafc; }

    .sp-num {
        width: 48px;
        color: #94a3b8;
        font-variant-numeric: tabular-nums;
    }

    /* Supplier cell */
    .sp-name {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 210px;
    }

    .sp-avatar {
        width: 36px;
        height: 36px;
        border-radius: 9px;
        background: #e8eef6;
        color: #0A2540;
        font-weight: 700;
        font-size: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .sp-name-text strong {
        display: block;
        color: #0f172a;
        font-size: 13.5px;
        font-weight: 600;
        line-height: 1.3;
    }

    .sp-name-text span {
        display: block;
        color: #64748b;
        font-size: 12px;
        margin-top: 2px;
    }

    .sp-tin {
        display: inline-block;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        padding: 3px 8px;
        border-radius: 6px;
        font-size: 12px;
        font-variant-numeric: tabular-nums;
        letter-spacing: .2px;
        white-space: nowrap;
    }

    .sp-address {
        max-width: 260px;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        line-height: 1.45;
    }

    .sp-contact div { line-height: 1.5; }
    .sp-contact .email { color: #64748b; font-size: 12px; word-break: break-all; }

    .sp-muted { color: #94a3b8; }

    /* ---------- Actions ---------- */
    .sp-actions {
        display: flex;
        gap: 6px;
        align-items: center;
    }

    .sp-actions form { margin: 0; }

    .sp-action {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        border: none;
        padding: 7px 11px;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        transition: background .15s;
    }

    .sp-action.edit { background: #e0f2fe; color: #075985; }
    .sp-action.edit:hover { background: #bae6fd; }

    .sp-action.delete { background: #fee2e2; color: #b91c1c; }
    .sp-action.delete:hover { background: #fecaca; }

    /* ---------- Empty ---------- */
    .sp-empty {
        text-align: center;
        padding: 48px 20px;
        color: #64748b;
    }

    .sp-empty svg {
        width: 38px;
        height: 38px;
        color: #cbd5e1;
        margin-bottom: 10px;
    }

    .sp-empty h3 {
        margin: 0 0 4px;
        color: #334155;
        font-size: 15px;
    }

    .sp-empty p {
        margin: 0 0 16px;
        font-size: 13px;
    }

    /* ---------- Pagination ---------- */
    .sp-pagination {
        padding: 14px 20px;
        border-top: 1px solid #e2e8f0;
    }

    .sp-pagination:empty { display: none; }

    /* ---------- Mobile ---------- */
    @media (max-width: 760px) {
        .sp-page { padding: 14px; }

        .sp-header {
            flex-direction: column;
            align-items: flex-start;
        }

        .sp-search { max-width: none; min-width: 100%; }

        .sp-table { min-width: 0; }

        .sp-table thead { display: none; }

        .sp-table,
        .sp-table tbody,
        .sp-table tr,
        .sp-table td {
            display: block;
            width: 100%;
            box-sizing: border-box;
        }

        .sp-table tr {
            padding: 14px 16px;
            border-bottom: 1px solid #e2e8f0;
        }

        .sp-table tbody tr:last-child { border-bottom: none; }

        .sp-table td {
            padding: 5px 0;
            border: none;
        }

        .sp-table tbody tr:hover td { background: transparent; }

        .sp-table td[data-label]:not(.sp-num):not(.sp-name-cell)::before {
            content: attr(data-label);
            display: block;
            font-size: 11px;
            color: #94a3b8;
            margin-bottom: 2px;
        }

        .sp-num { display: none !important; }

        .sp-address { max-width: none; }

        .sp-actions { margin-top: 8px; }
    }

    /* ===== Redesign: header band + supplier cards ===== */
    .sp-page { max-width: 1400px; padding: 0; }
    .sp-page .sp-header { background: #0b2942; border-bottom: 5px solid #c9a227; border-radius: 8px; padding: 22px 24px; flex-wrap: wrap; }
    .sp-page .sp-header h1 { color: #fff; }
    .sp-page .sp-header p { color: #b6cde6; }
    .sp-page .sp-header .sp-btn-primary { background: #fff; color: #0b2942; }
    .sp-page .sp-card { background: transparent; border: 0; box-shadow: none; overflow: visible; }
    .sp-page .sp-toolbar { background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; margin-bottom: 16px; }
    .sp-page .sp-table-wrap { overflow: visible; }
    .sp-page .sp-table, .sp-page .sp-table tbody { display: block; width: 100%; min-width: 0; }
    .sp-page .sp-table thead { display: none; }
    .sp-page .sp-table tbody { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(320px, 100%), 1fr)); gap: 16px; }
    .sp-page .sp-table tr { display: flex; flex-direction: column; min-width: 0; margin: 0; padding: 18px; background: #fff; border: 1px solid #e2e8f0; border-top: 4px solid #0b2942; border-radius: 8px; }
    .sp-page .sp-table td { display: block; width: 100%; padding: 6px 0; border: 0; text-align: left; background: transparent; overflow-wrap: anywhere; }
    .sp-page .sp-table td.sp-num { display: none; }
    .sp-page .sp-table td.sp-name-cell { padding-bottom: 12px; border-bottom: 1px solid #e2e8f0; margin-bottom: 6px; }
    .sp-page .sp-table td[data-label]::before { content: attr(data-label) !important; display: block; font-size: 11.5px; color: #64748b; margin-bottom: 2px; }
    .sp-page .sp-table td:last-child { margin-top: auto; padding-top: 14px; }
    .sp-page .sp-avatar { background: #0b2942; color: #fff; }
    .sp-page .sp-address { max-width: none; white-space: normal; }
    .sp-page .sp-actions { justify-content: flex-start; }
    .sp-page .sp-table td[colspan] { margin: 0; }
    .sp-page .sp-table tr:has(td[colspan]) { grid-column: 1 / -1; }
    .sp-page .sp-pagination { margin-top: 16px; }

    /* ---------- Pagination links ---------- */
    .sp-pager { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; }
    .sp-pager-info { font-size: 12.5px; color: #64748b; }
    .sp-pager-links { display: flex; flex-wrap: wrap; gap: 6px; }
    .sp-pager-links a,
    .sp-pager-links span {
        min-width: 36px; height: 36px; padding: 0 11px;
        display: inline-flex; align-items: center; justify-content: center;
        border: 1px solid #e2e8f0; border-radius: 8px; background: #fff;
        font-size: 13px; font-weight: 600; color: #0b2942; text-decoration: none;
    }
    .sp-pager-links a:hover { background: #f1f5f9; }
    .sp-pager-links .current { background: #0b2942; border-color: #0b2942; color: #fff; }
    .sp-pager-links .disabled { color: #cbd5e1; }
</style>

<div class="sp-page">

    {{-- Header --}}
    <div class="sp-header">
        <div>
            <h1>Supplier Management</h1>
            <p>Manage and maintain your registered suppliers.</p>
        </div>

        <a href="{{ route('suppliers.create') }}" class="sp-btn-primary">
            <svg class="sp-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
                <path d="M12 5v14M5 12h14"/>
            </svg>
            Add supplier
        </a>
    </div>

    {{-- Alerts --}}
    @if(session('success'))
        <div class="sp-alert success" role="status">
            <svg class="sp-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20 6 9 17l-5-5"/>
            </svg>
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="sp-alert error" role="alert">
            <svg class="sp-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="9"/>
                <path d="M12 8v4M12 16h.01"/>
            </svg>
            {{ session('error') }}
        </div>
    @endif

    <div class="sp-card">

        {{-- Toolbar --}}
        <div class="sp-toolbar">

            <form method="GET" action="{{ route('suppliers.index') }}" class="sp-search" id="spSearchForm" role="search">
                <div class="sp-search-field">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <circle cx="11" cy="11" r="7"/>
                        <path d="m20 20-3.5-3.5"/>
                    </svg>

                    <input
                        type="text"
                        id="spSearchInput"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Search name, TIN, or address"
                        aria-label="Search suppliers"
                        autocomplete="off"
                    >
                </div>

                <button type="submit">Search</button>

                <a href="{{ route('suppliers.index') }}"
                   class="sp-clear"
                   id="spClearLink"
                   @if(!$search) hidden @endif>Clear</a>
            </form>

            <div class="sp-count" id="spCount">
                <strong>{{ $suppliers->total() }}</strong>
                {{ \Illuminate\Support\Str::plural('supplier', $suppliers->total()) }}

                @if($search)
                    found for "{{ $search }}"
                @endif
            </div>

        </div>

        {{-- Results (table + pagination) - napapalitan habang nagta-type --}}
        <div id="spResults">
            @include('suppliers._table')
        </div>

    </div>
</div>

{{-- SweetAlert2 CDN --}}
{{-- Kung naka-load na ito sa layouts.app, tanggalin ang CDN line na ito. --}}
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

{{-- Live search --}}
<script>
(function () {
    const SEARCH_URL = @json(route('suppliers.search'));
    const INDEX_URL  = @json(route('suppliers.index'));

    const form    = document.getElementById('spSearchForm');
    const input   = document.getElementById('spSearchInput');
    const clear   = document.getElementById('spClearLink');
    const results = document.getElementById('spResults');
    const count   = document.getElementById('spCount');

    let timer = null;
    let controller = null;

    function renderCount(total, search) {
        count.textContent = '';

        const strong = document.createElement('strong');
        strong.textContent = total;
        count.appendChild(strong);
        count.appendChild(document.createTextNode(' ' + (total === 1 ? 'supplier' : 'suppliers')));

        if (search) {
            count.appendChild(document.createTextNode(' found for "' + search + '"'));
        }
    }

    function load(queryString, updateUrl) {
        if (controller) controller.abort();
        controller = new AbortController();

        results.classList.add('loading');

        fetch(SEARCH_URL + queryString, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            signal: controller.signal,
            credentials: 'same-origin'
        })
        .then(function (r) { return r.ok ? r.json() : Promise.reject(r); })
        .then(function (data) {
            results.innerHTML = data.html;
            results.classList.remove('loading');
            renderCount(data.total, data.search);

            if (updateUrl) {
                history.replaceState(null, '', INDEX_URL + queryString);
            }
        })
        .catch(function (err) {
            if (err && err.name === 'AbortError') return;
            results.classList.remove('loading');
        });
    }

    function searchNow() {
        const term = input.value.trim();
        clear.hidden = (term === '');

        load(term !== '' ? '?search=' + encodeURIComponent(term) : '', true);
    }

    function resetSearch() {
        input.value = '';
        input.focus();
        searchNow();
    }

    // auto-search habang nagta-type
    input.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(searchNow, 250);
    });

    // Enter / Search button = search agad, walang page reload
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        clearTimeout(timer);
        searchNow();
    });

    // Clear link sa toolbar
    clear.addEventListener('click', function (e) {
        e.preventDefault();
        resetSearch();
    });

    // Clicks sa loob ng results: "Clear search" button at pagination
    results.addEventListener('click', function (e) {
        const clearBtn = e.target.closest('.js-clear-search');
        if (clearBtn) {
            e.preventDefault();
            resetSearch();
            return;
        }

        const pageLink = e.target.closest('.sp-pager-links a[href]');
        if (pageLink) {
            e.preventDefault();
            const url = new URL(pageLink.href, window.location.origin);
            load(url.search, true);
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    });

    // Delete confirmation (SweetAlert2) - gumagana pa rin kahit napalitan ang results
    document.addEventListener('submit', function (e) {
        const deleteForm = e.target.closest('.supplier-delete-form');
        if (!deleteForm) return;

        e.preventDefault();

        const supplierName = deleteForm.dataset.supplier || 'this supplier';

        // Fallback kung hindi available ang SweetAlert2
        if (typeof Swal === 'undefined') {
            if (confirm('Are you sure you want to delete "' + supplierName + '"? This action cannot be undone.')) {
                HTMLFormElement.prototype.submit.call(deleteForm);
            }
            return;
        }

        Swal.fire({
            title: 'Delete Supplier?',
            text: 'Are you sure you want to delete "' + supplierName + '"? This action cannot be undone.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#b91c1c',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Yes, delete it',
            cancelButtonText: 'Cancel',
            reverseButtons: true,
            focusCancel: true
        }).then(function (result) {
            if (result.isConfirmed) {
                HTMLFormElement.prototype.submit.call(deleteForm);
            }
        });
    });

    // Back button -> reload para tama ang laman
    window.addEventListener('pageshow', function (e) {
        if (e.persisted) window.location.reload();
    });
})();
</script>

@endsection