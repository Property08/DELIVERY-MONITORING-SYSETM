@extends('layouts.app')
@section('title', $supplier->exists ? 'Edit Supplier' : 'Add Supplier')
@section('content')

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

    /* ===== Live duplicate alert ===== */
    .dup-alert {
        display: none;
        gap: 12px;
        align-items: flex-start;
        padding: 14px 16px;
        border-radius: 12px;
        font-size: 13px;
        margin-bottom: 18px;
        line-height: 1.5;
    }

    .dup-alert.show {
        display: flex;
    }

    .dup-alert.exact {
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #991b1b;
    }

    .dup-alert.similar {
        background: #fffbeb;
        border: 1px solid #fde68a;
        color: #92400e;
    }

    .dup-alert > i {
        margin-top: 3px;
        font-size: 16px;
    }

    .dup-alert .dup-body {
        flex: 1;
        min-width: 0;
    }

    .dup-alert .dup-title {
        font-weight: 700;
        margin-bottom: 4px;
    }

    .dup-alert .dup-sub {
        font-size: 12.5px;
        margin-bottom: 8px;
        opacity: .9;
    }

    .dup-list {
        list-style: none;
        margin: 0;
        padding: 0;
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .dup-list li {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
        background: rgba(255, 255, 255, .65);
        border-radius: 8px;
        padding: 8px 12px;
    }

    .dup-list .dup-name {
        font-weight: 600;
    }

    .dup-list .dup-meta {
        font-size: 12px;
        opacity: .85;
    }

    .dup-list a {
        font-weight: 600;
        font-size: 12.5px;
        text-decoration: none;
        color: inherit;
        border-bottom: 1px solid currentColor;
        white-space: nowrap;
    }

    .dup-list mark {
        background: rgba(201, 162, 39, .35);
        color: inherit;
        padding: 0 1px;
        border-radius: 2px;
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

    .field .is-duplicate {
        border-color: #ef4444;
        background: #fffafa;
    }

    .field .is-similar {
        border-color: #f59e0b;
        background: #fffdf5;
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

    .btn.is-blocked,
    .btn:disabled {
        opacity: .55;
        cursor: not-allowed;
        pointer-events: none;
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

    /* keep the action bar aligned with the cards */
    .form-actions { margin: 0; padding: 12px 16px; }
</style>

<div class="page-header">
    <div>
        <h1>{{ $supplier->exists ? 'Edit Supplier' : 'Add Supplier' }}</h1>
        <p>{{ $supplier->exists ? 'Update the supplier details below.' : 'Enter the complete supplier information.' }}</p>
    </div>

    <a href="{{ route('suppliers.index') }}" class="btn btn-secondary">
        <i class="fa-solid fa-arrow-left"></i> Back to Suppliers
    </a>
</div>

<div class="form-page">

    @if($errors->any())
        <div class="alert alert-danger" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>
            <strong>Please fix the highlighted fields before saving.</strong>
        </div>
    @endif

    {{-- Live duplicate alert (filled in by JS) --}}
    <div class="dup-alert" id="dupAlert" role="alert" aria-live="polite">
        <i class="fa-solid fa-triangle-exclamation"></i>
        <div class="dup-body">
            <div class="dup-title" id="dupTitle"></div>
            <div class="dup-sub" id="dupSub"></div>
            <ul class="dup-list" id="dupList"></ul>
        </div>
    </div>

    <form
        method="POST"
        id="supplierForm"
        action="{{ $supplier->exists
            ? route('suppliers.update', $supplier)
            : route('suppliers.store') }}">

        @csrf

        @if($supplier->exists)
            @method('PUT')
        @endif

        {{-- Basic information --}}
        <section class="form-section">
            <div class="section-head">
                <div class="section-num">A</div>
                <div>
                    <h3>Basic Information</h3>
                    <p>Registered name, tax and address details of the supplier.</p>
                </div>
            </div>

            <div class="form-grid">

                <div class="field span-all">
                    <label for="supplier_name">
                        Supplier name <span class="req">*</span>
                    </label>

                    <input
                        type="text"
                        id="supplier_name"
                        name="supplier_name"
                        value="{{ old('supplier_name', $supplier->supplier_name) }}"
                        placeholder="e.g. ABC Trading Corporation"
                        class="@error('supplier_name') is-invalid @enderror"
                        autocomplete="off"
                        required
                        autofocus
                    >

                    @error('supplier_name')
                        <div class="error">{{ $message }}</div>
                    @else
                        <span class="hint">Checks automatically as you type for existing suppliers.</span>
                    @enderror
                </div>

                <div class="field">
                    <label for="tin">
                        TIN <span class="req">*</span>
                    </label>

                    <input
                        type="text"
                        id="tin"
                        name="tin"
                        value="{{ old('tin', $supplier->tin) }}"
                        placeholder="000-000-000-000"
                        inputmode="numeric"
                        autocomplete="off"
                        class="@error('tin') is-invalid @enderror"
                        required
                    >

                    @error('tin')
                        <div class="error">{{ $message }}</div>
                    @else
                        <span class="hint">Dashes are added automatically.</span>
                    @enderror
                </div>

                <div class="field span-all">
                    <label for="address">
                        Address
                    </label>

                    <textarea
                        id="address"
                        name="address"
                        rows="3"
                        placeholder="Street, barangay, city, province"
                        class="@error('address') is-invalid @enderror">{{ old('address', $supplier->address) }}</textarea>

                    @error('address')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </div>

            </div>
        </section>

        {{-- Contact details --}}
        <section class="form-section">
            <div class="section-head">
                <div class="section-num">B</div>
                <div>
                    <h3>Contact Details</h3>
                    <p>Who to reach and how.</p>
                </div>
            </div>

            <div class="form-grid">

                <div class="field">
                    <label for="contact_person">
                        Contact person
                    </label>

                    <input
                        type="text"
                        id="contact_person"
                        name="contact_person"
                        value="{{ old('contact_person', $supplier->contact_person) }}"
                        placeholder="Full name"
                        class="@error('contact_person') is-invalid @enderror"
                    >

                    @error('contact_person')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="field">
                    <label for="contact_number">
                        Contact number
                    </label>

                    <input
                        type="tel"
                        id="contact_number"
                        name="contact_number"
                        value="{{ old('contact_number', $supplier->contact_number) }}"
                        placeholder="e.g. 0917 123 4567"
                        class="@error('contact_number') is-invalid @enderror"
                    >

                    @error('contact_number')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="field span-all">
                    <label for="email">
                        Email address
                    </label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email', $supplier->email) }}"
                        placeholder="supplier@email.com"
                        class="@error('email') is-invalid @enderror"
                    >

                    @error('email')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </div>

            </div>
        </section>

        {{-- Remarks --}}
        <section class="form-section">
            <div class="section-head">
                <div class="section-num">C</div>
                <div>
                    <h3>Remarks</h3>
                    <p>Extra information.</p>
                </div>
            </div>

            <div class="form-grid">

                <div class="field span-all">
                    <label for="remarks">
                        Remarks
                    </label>

                    <textarea
                        id="remarks"
                        name="remarks"
                        rows="3"
                        placeholder="Anything else worth noting about this supplier"
                        class="@error('remarks') is-invalid @enderror">{{ old('remarks', $supplier->remarks) }}</textarea>

                    @error('remarks')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </div>

            </div>
        </section>

        {{-- Actions --}}
        <div class="form-actions">
            <a href="{{ route('suppliers.index') }}" class="btn btn-secondary">Cancel</a>

            <button type="submit" class="btn btn-primary" id="saveBtn">
                <i class="fa-solid fa-floppy-disk"></i>
                <span>{{ $supplier->exists ? 'Update supplier' : 'Save supplier' }}</span>
            </button>
        </div>

    </form>

</div>

<script>
    (function () {
        const nameInput = document.getElementById('supplier_name');
        const tin       = document.getElementById('tin');
        const form      = document.getElementById('supplierForm');
        const saveBtn   = document.getElementById('saveBtn');
        const saveLabel = saveBtn.querySelector('span');
        const saveIcon  = saveBtn.querySelector('i');
        const defaultSaveText = saveLabel ? saveLabel.textContent.trim() : 'Save supplier';

        // Auto-format TIN as 000-000-000-000 (digits only, max 12)
        tin.addEventListener('input', function () {
            const digits = this.value.replace(/\D/g, '').slice(0, 12);
            this.value = digits.match(/.{1,3}/g)?.join('-') ?? '';
        });

        // ===== Live duplicate / registered-supplier check =====
        const CHECK_URL = @json(route('suppliers.check'));
        const IGNORE_ID = @json($supplier->exists ? $supplier->getKey() : null);

        const alertBox = document.getElementById('dupAlert');
        const alertTtl = document.getElementById('dupTitle');
        const alertSub = document.getElementById('dupSub');
        const alertLst = document.getElementById('dupList');

        let timer = null;
        let controller = null;
        let hasExact = false;

        const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[c]));

        const escRe = (s) => s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

        function highlight(text, term) {
            const safe = esc(text);
            if (!term || term.length < 2) return safe;
            return safe.replace(new RegExp('(' + escRe(esc(term)) + ')', 'ig'), '<mark>$1</mark>');
        }

        function syncSaveState() {
            if (hasExact) {
                saveBtn.disabled = true;
                saveBtn.classList.add('is-blocked');
                saveBtn.setAttribute('aria-disabled', 'true');
                saveBtn.title = 'Duplicate supplier or TIN detected';
                if (saveLabel) saveLabel.textContent = 'Already Registered';
            } else {
                saveBtn.disabled = false;
                saveBtn.classList.remove('is-blocked');
                saveBtn.removeAttribute('aria-disabled');
                saveBtn.removeAttribute('title');
                if (saveLabel) saveLabel.textContent = defaultSaveText;
            }
        }

        function clearAlert() {
            alertBox.classList.remove('show', 'exact', 'similar');
            alertTtl.textContent = '';
            alertSub.textContent = '';
            alertLst.innerHTML = '';
            nameInput.classList.remove('is-duplicate', 'is-similar');
            tin.classList.remove('is-duplicate', 'is-similar');
            hasExact = false;
            syncSaveState();
        }

        function render(data, term) {
            const matches = data.matches || [];
            if (!matches.length) { clearAlert(); return; }

            hasExact = matches.some(m => m.exact_tin || m.exact_name);
            syncSaveState();

            alertBox.classList.add('show');
            alertBox.classList.toggle('exact', hasExact);
            alertBox.classList.toggle('similar', !hasExact);

            alertTtl.textContent = hasExact
                ? 'This supplier is already registered!'
                : 'Possible matching supplier found — review before saving:';

            alertSub.textContent = hasExact
                ? 'Saving is blocked for an exact supplier name or TIN match. Open the existing record below to view or edit it.'
                : 'A similar record already exists in the directory. Confirm this is a distinct supplier before proceeding.';

            alertLst.innerHTML = matches.map(m => `
                <li>
                    <div>
                        <div class="dup-name">${highlight(m.supplier_name, term)}</div>
                        <div class="dup-meta">
                            TIN: ${esc(m.tin || '—')}
                            ${m.address ? ' · ' + esc(m.address) : ''}
                            ${m.exact_tin ? ' · <strong>Exact TIN match</strong>' : ''}
                            ${m.exact_name ? ' · <strong>Exact name match</strong>' : ''}
                        </div>
                    </div>
                    <a href="${esc(m.edit_url)}" target="_blank" rel="noopener">View / Edit</a>
                </li>`).join('');

            const nameDup = matches.some(m => m.exact_name);
            const tinDup  = matches.some(m => m.exact_tin);

            nameInput.classList.toggle('is-duplicate', nameDup);
            nameInput.classList.toggle('is-similar', !nameDup);
            tin.classList.toggle('is-duplicate', tinDup);
            tin.classList.remove('is-similar');
        }

        function runCheck() {
            const name = nameInput.value.trim();
            const tinV = tin.value.trim();
            const tinDigits = tinV.replace(/\D/g, '');

            // Need at least 2 chars of name, or a complete 12-digit TIN
            if (name.length < 2 && tinDigits.length < 12) { clearAlert(); return; }

            if (controller) controller.abort();
            controller = new AbortController();

            const params = new URLSearchParams();
            if (name.length >= 2) params.set('name', name);
            if (tinDigits.length === 12) params.set('tin', tinV);
            if (IGNORE_ID) params.set('ignore', IGNORE_ID);

            fetch(CHECK_URL + '?' + params.toString(), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: controller.signal,
                credentials: 'same-origin'
            })
            .then(r => r.ok ? r.json() : Promise.reject(r))
            .then(data => render(data, name))
            .catch(err => { if (err && err.name === 'AbortError') return; });
        }

        function schedule() {
            clearTimeout(timer);
            timer = setTimeout(runCheck, 250); // Live search while typing
        }

        nameInput.addEventListener('input', schedule);
        tin.addEventListener('input', schedule);

        // Run once on load (e.g. after validation error or edit page)
        if (nameInput.value.trim() || tin.value.trim()) runCheck();

        // Prevent double submit + block exact duplicates
        form.addEventListener('submit', function (e) {
            if (hasExact) {
                e.preventDefault();
                syncSaveState();
                alertBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            }
            saveBtn.disabled = true;
            saveBtn.classList.add('is-blocked');
            if (saveIcon) saveIcon.className = 'fa-solid fa-spinner fa-spin';
            if (saveLabel) saveLabel.textContent = 'Saving...';
        });

        // Re-enable the button when the user returns with the browser Back button
        window.addEventListener('pageshow', function (e) {
            if (e.persisted) window.location.reload();
        });
    })();
</script>

@endsection