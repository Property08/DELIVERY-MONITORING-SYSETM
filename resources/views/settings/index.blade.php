@extends('layouts.app')
@section('title', 'Delivery Settings')
@section('content')

<style>
    /* ============================================================
       Delivery Settings — same design language as the Dashboard
       (scoped sa .dash para hindi nito ma-override ang global styles)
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
        --d-success: #059669;
        max-width: 1200px;
        margin: 0 auto;
        padding-bottom: 40px;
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

    /* ---------- Alerts ---------- */
    .s-alert {
        display: flex; align-items: flex-start; gap: 10px;
        padding: 12px 16px; border-radius: 10px; margin-bottom: 20px;
        font-size: 13.5px; border: 1px solid;
    }
    .s-alert i { margin-top: 2px; }
    .s-alert-success { background: #f0fdf4; color: #166534; border-color: #bbf7d0; }
    .s-alert-danger  { background: #fff1f2; color: #9f1239; border-color: #fecdd3; }
    .s-alert-danger ul { margin: 4px 0 0 16px; padding: 0; }

    /* ---------- Panels ---------- */
    .panel {
        background: #fff; border: 1px solid var(--d-line); border-radius: 12px;
        padding: 22px 24px; margin-bottom: 20px;
    }
    .panel-head { display: flex; align-items: center; gap: 12px; margin-bottom: 4px; }
    .panel-icon {
        width: 36px; height: 36px; border-radius: 10px; flex-shrink: 0;
        display: grid; place-items: center; font-size: 14px;
        background: var(--d-navy-soft); color: var(--d-navy);
    }
    .panel-head h2 { font-size: 15px; font-weight: 700; color: var(--d-ink); margin: 0; }
    .panel-desc {
        color: var(--d-muted); font-size: 13px;
        margin: 8px 0 20px; padding-bottom: 16px; border-bottom: 1px solid var(--d-line);
    }

    /* ---------- Form ---------- */
    .dash .form-group { margin-bottom: 20px; }
    .dash .form-group:last-child { margin-bottom: 0; }
    .dash .form-group label {
        display: block; font-size: 12px; font-weight: 600;
        text-transform: uppercase; letter-spacing: .6px;
        color: var(--d-muted); margin-bottom: 7px;
    }
    .dash .form-control {
        display: block; width: 100%;
        padding: 10px 14px; border: 1px solid var(--d-line); border-radius: 8px;
        font-size: 14px; color: var(--d-ink); background: var(--d-soft);
        outline: none; transition: border-color .15s, box-shadow .15s, background .15s;
    }
    .dash .form-control:hover { border-color: #cbd5e1; }
    .dash .form-control:focus {
        border-color: var(--d-navy); background: #fff;
        box-shadow: 0 0 0 3px rgba(11, 58, 99, .12);
    }
    .dash textarea.form-control {
        resize: vertical; min-height: 150px; line-height: 1.6;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 13px;
    }
    .help-text { color: var(--d-muted); font-size: 12px; margin-top: 7px; line-height: 1.5; }
    .help-text code {
        background: var(--d-navy-soft); color: var(--d-navy);
        padding: 1px 6px; border-radius: 4px; font-size: 11.5px;
    }

    .settings-grid {
        display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 20px;
    }

    /* ---------- Info note ---------- */
    .info-note {
        display: flex; gap: 10px; align-items: flex-start;
        margin-top: 22px; padding: 14px 16px; border-radius: 10px;
        background: var(--d-navy-soft); color: #0a3050;
        border: 1px solid #c9dcee; font-size: 13px; line-height: 1.55;
    }
    .info-note i { color: var(--d-navy); margin-top: 3px; }

    /* ---------- Breakpoints ---------- */
    @media (max-width: 900px) {
        .settings-grid { grid-template-columns: 1fr; }
    }
    @media (max-width: 760px) {
        .panel { padding: 18px 16px; }
    }
    @media (max-width: 460px) {
        .dash-header-right { width: 100%; }
        .dash-header-right .btn { flex: 1; justify-content: center; text-align: center; }
    }

    /* ===== Shared theme: navy header, gold line ===== */
    .dash .dash-header { background: #0b2942; border: 0; border-bottom: 5px solid #c9a227; border-radius: 8px; padding: 22px 24px; margin-bottom: 18px; }
    .dash .dash-header h1, .dash .dash-header h2 { color: #fff; }
    .dash .dash-header p, .dash .dash-header .dash-eyebrow { color: #b6cde6; }
    .dash .panel { border-radius: 8px; border-top: 3px solid #0b2942; box-shadow: none; }
    .dash .dash-header .btn-primary { background: #fff; color: #0b2942; }
    @media (max-width: 560px) { .dash .dash-header { padding: 18px 16px; } }
</style>

<div class="dash">

    <form action="{{ route('settings.update') }}" method="POST">
        @csrf

        {{-- ===================== HEADER ===================== --}}
        <div class="dash-header">
            <div>
                <div class="dash-eyebrow">Delivery Monitoring System</div>
                <h1>Delivery Settings</h1>
                <p>Manage holiday exclusions and Liquidated Damages configurations.</p>
            </div>

            <div class="dash-header-right">
                <a href="{{ route('dashboard') }}" class="btn btn-secondary">
                    <i class="fa-solid fa-arrow-left"></i> Back
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-floppy-disk"></i> Save Changes
                </button>
            </div>
        </div>

        {{-- SUCCESS MESSAGE --}}
        @if(session('success'))
            <div class="s-alert s-alert-success">
                <i class="fa-solid fa-circle-check"></i>
                <div>{{ session('success') }}</div>
            </div>
        @endif

        {{-- VALIDATION ERRORS --}}
        @if($errors->any())
            <div class="s-alert s-alert-danger">
                <i class="fa-solid fa-circle-xmark"></i>
                <div>
                    <strong>Please correct the following errors:</strong>
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        {{-- ===================== HOLIDAY SETTINGS ===================== --}}
        <section class="panel">
            <div class="panel-head">
                <div class="panel-icon"><i class="fa-regular fa-calendar-days"></i></div>
                <h2>Holiday Settings</h2>
            </div>
            <p class="panel-desc">
                Specify holiday dates that should be excluded from working days calculations.
            </p>

            <div class="form-group" style="max-width: 600px;">
                <label for="holidays">Holiday Dates</label>
                <textarea
                    id="holidays"
                    name="holidays"
                    class="form-control"
                    placeholder="2026-01-01&#10;2026-04-09&#10;2026-12-25"
                >{{ old('holidays', $holidays) }}</textarea>
                <div class="help-text">
                    Enter one date per line using the <code>YYYY-MM-DD</code> format.
                </div>
            </div>
        </section>

        {{-- ===================== LIQUIDATED DAMAGES ===================== --}}
        <section class="panel">
            <div class="panel-head">
                <div class="panel-icon"><i class="fa-solid fa-scale-balanced"></i></div>
                <h2>Liquidated Damages Configuration</h2>
            </div>
            <p class="panel-desc">
                Define the rules and computation framework for delayed deliveries.
            </p>

            <div class="settings-grid">
                {{-- COMPUTATION BASIS --}}
                <div class="form-group">
                    <label for="ld_basis">Computation Basis</label>
                    <select name="ld_basis" id="ld_basis" class="form-control" required>
                        <option value="daily" {{ old('ld_basis', $ldBasis) == 'daily' ? 'selected' : '' }}>
                            Daily
                        </option>
                        <option value="flat" {{ old('ld_basis', $ldBasis) == 'flat' ? 'selected' : '' }}>
                            Flat Fee
                        </option>
                    </select>
                    <div class="help-text">Daily calculates per delayed day; Flat applies a single charge.</div>
                </div>

                {{-- LD RATE --}}
                <div class="form-group">
                    <label for="ld_rate">Liquidated Damages Rate (%)</label>
                    <input
                        type="number"
                        name="ld_rate"
                        id="ld_rate"
                        class="form-control"
                        value="{{ old('ld_rate', $ldRate) }}"
                        min="0"
                        max="100"
                        step="0.0001"
                        required
                    >
                    <div class="help-text">Applicable penalty percentage rate.</div>
                </div>

                {{-- MAXIMUM LD CAP --}}
                <div class="form-group">
                    <label for="ld_cap">Maximum LD Cap (%)</label>
                    <input
                        type="number"
                        name="ld_cap"
                        id="ld_cap"
                        class="form-control"
                        value="{{ old('ld_cap', $ldCap) }}"
                        min="0"
                        max="100"
                        step="0.0001"
                        required
                    >
                    <div class="help-text">Maximum cap percentage of the total contract amount.</div>
                </div>
            </div>

            <div class="info-note">
                <i class="fa-solid fa-circle-info"></i>
                <div>
                    <strong>Compliance Note:</strong> Ensure that the selected LD rate and maximum cap adhere to standard procurement guidelines and contract provisions before running payment computations.
                </div>
            </div>
        </section>

    </form>
</div>

@endsection