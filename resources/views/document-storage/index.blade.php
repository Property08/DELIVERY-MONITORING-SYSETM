@extends('layouts.app')
@section('title', 'Documents & Forms Storage')
@section('content')

<style>
    .ds, .ds-overlay {
        --ds-navy: #0A2540;
        --ds-navy-2: #153b5c;
        --ds-ink: #1f2933;
        --ds-muted: #667085;
        --ds-line: #e4e7ec;
        --ds-soft: #f5f7fa;
        --ds-paper: #ffffff;
        --ds-green: #157347;
        --ds-amber: #b54708;
        color: var(--ds-ink);
    }
    .ds { max-width: 1100px; }
    .ds *, .ds *::before, .ds *::after,
    .ds-overlay *, .ds-overlay *::before, .ds-overlay *::after { box-sizing: border-box; }

    /* ---------- Page header ---------- */
    .ds-head {
        display: flex; justify-content: space-between; align-items: flex-end;
        flex-wrap: wrap; gap: 16px; margin-bottom: 18px;
    }
    .ds-title { margin: 0; font-size: 26px; font-weight: 700; color: var(--ds-navy); letter-spacing: -.01em; }
    .ds-sub { margin: 4px 0 0; font-size: 13px; color: var(--ds-muted); max-width: 520px; line-height: 1.5; }

    .ds-search { position: relative; width: 100%; max-width: 400px; display: flex; gap: 8px; }
    .ds-search svg {
        position: absolute; left: 12px; top: 50%; transform: translateY(-50%);
        width: 16px; height: 16px; color: var(--ds-muted); pointer-events: none;
    }
    .ds-search input {
        flex: 1; min-width: 0; height: 40px; padding: 0 12px 0 36px;
        border: 1px solid #cfd4dc; border-radius: 6px; background: var(--ds-paper);
        font-size: 14px; color: var(--ds-ink);
    }
    .ds-search input::placeholder { color: #98a2b3; }
    .ds-search input:focus { outline: none; border-color: var(--ds-navy); box-shadow: 0 0 0 3px rgba(10,37,64,.12); }
    .ds-search button {
        height: 40px; padding: 0 18px; border: 0; border-radius: 6px;
        background: var(--ds-navy); color: #fff; font-size: 14px; font-weight: 600; cursor: pointer;
    }
    .ds-search button:hover { background: var(--ds-navy-2); }

    /* ---------- Toolbar ---------- */
    .ds-bar {
        display: flex; align-items: center; flex-wrap: wrap; gap: 18px;
        padding: 10px 0 14px; border-bottom: 1px solid var(--ds-line);
        font-size: 13px; color: var(--ds-muted);
    }
    .ds-bar strong { color: var(--ds-navy); font-weight: 700; }
    .ds-clear { color: var(--ds-navy); text-decoration: underline; text-underline-offset: 2px; }

    /* ---------- Folder grid ---------- */
    .ds-grid {
        display: grid; gap: 14px; margin-top: 18px;
        grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
    }
    .ds-tile {
        position: relative; display: block; width: 100%; text-align: left; cursor: pointer;
        background: var(--ds-paper); border: 1px solid var(--ds-line); border-radius: 10px;
        padding: 16px 16px 15px; color: inherit; font: inherit;
        transition: border-color .15s ease, box-shadow .15s ease, transform .15s ease;
    }
    .ds-tile:hover {
        border-color: var(--ds-navy); box-shadow: 0 6px 18px rgba(10,37,64,.10); transform: translateY(-1px);
    }
    .ds-tile:focus-visible { outline: 3px solid rgba(10,37,64,.35); outline-offset: 2px; }
    .ds-tile-icon { display: block; width: 46px; height: 46px; color: var(--ds-navy); margin-bottom: 12px; }
    .ds-tile-supplier {
        display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
        font-size: 15px; font-weight: 700; color: var(--ds-navy); line-height: 1.3;
        word-break: break-word; min-height: 2.6em;
    }
    .ds-tile-po { display: block; margin-top: 10px; font-size: 12px; color: var(--ds-muted); }
    .ds-tile-po b {
        display: inline-block; margin-top: 3px;
        font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        font-size: 13px; font-weight: 600; color: var(--ds-ink);
        background: var(--ds-soft); border: 1px solid var(--ds-line); padding: 2px 8px; border-radius: 4px;
        word-break: break-all;
    }

    /* ---------- Floating modal (self-contained, no Bootstrap needed) ---------- */
    .ds-overlay {
        position: fixed; inset: 0; z-index: 10000;
        display: none; align-items: center; justify-content: center;
        padding: 20px; background: rgba(10, 37, 64, .55);
    }
    .ds-overlay.is-open { display: flex; }
    .ds-dialog {
        display: flex; flex-direction: column; width: 100%; max-width: 920px;
        max-height: calc(100vh - 40px); background: var(--ds-paper);
        border-radius: 10px; overflow: hidden; box-shadow: 0 24px 60px rgba(0,0,0,.35);
    }
    .ds-modal-head {
        flex: none; display: flex; justify-content: space-between; align-items: flex-start; gap: 12px;
        padding: 16px 20px; border-bottom: 1px solid var(--ds-line); background: var(--ds-paper);
    }
    .ds-modal-title { margin: 0; font-size: 18px; font-weight: 700; color: var(--ds-navy); line-height: 1.3; word-break: break-word; }
    .ds-modal-po { margin-top: 5px; font-size: 13px; color: var(--ds-muted); display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .ds-modal-po b {
        font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        font-size: 12.5px; font-weight: 600; color: var(--ds-ink);
        background: var(--ds-soft); border: 1px solid var(--ds-line); padding: 2px 8px; border-radius: 4px;
    }
    .ds-x {
        flex: none; width: 34px; height: 34px; border: 0; border-radius: 6px; background: transparent;
        color: var(--ds-muted); font-size: 24px; line-height: 1; cursor: pointer;
    }
    .ds-x:hover { background: var(--ds-soft); color: var(--ds-ink); }
    .ds-modal-body { flex: 1 1 auto; overflow-y: auto; background: var(--ds-soft); padding: 16px 20px; }
    .ds-modal-foot {
        flex: none; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;
        padding: 12px 20px; border-top: 1px solid var(--ds-line); background: var(--ds-paper);
    }
    .ds-counts { display: flex; gap: 6px; flex-wrap: wrap; }
    .ds-chip {
        font-size: 12px; color: #475467; background: var(--ds-soft);
        border: 1px solid var(--ds-line); border-radius: 999px; padding: 3px 10px; white-space: nowrap;
    }

    .ds-btn {
        display: inline-flex; align-items: center; gap: 6px; height: 36px; padding: 0 14px;
        border-radius: 6px; font-size: 13px; font-weight: 600; text-decoration: none; cursor: pointer;
        border: 1px solid var(--ds-navy); line-height: 1; white-space: nowrap; font-family: inherit;
    }
    .ds-btn svg { width: 15px; height: 15px; flex: none; }
    .ds-btn-solid { background: var(--ds-navy); color: #fff; }
    .ds-btn-solid:hover { background: var(--ds-navy-2); color: #fff; }
    .ds-btn-line { background: #fff; color: var(--ds-navy); }
    .ds-btn-line:hover { background: var(--ds-navy); color: #fff; }
    .ds-btn:focus-visible, .ds-x:focus-visible, .ds-file-btn:focus-visible {
        outline: 3px solid rgba(10,37,64,.35); outline-offset: 2px;
    }

    .ds-record {
        background: var(--ds-paper); border: 1px solid var(--ds-line); border-radius: 6px; margin-bottom: 10px;
    }
    .ds-record:last-child { margin-bottom: 0; }
    .ds-record-head {
        display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; flex-wrap: wrap;
        padding: 11px 14px; border-bottom: 1px solid var(--ds-line);
    }
    .ds-control { font-size: 14px; font-weight: 700; color: var(--ds-ink); }
    .ds-control.is-empty { color: var(--ds-muted); font-weight: 600; font-style: italic; }
    .ds-desc { margin-top: 2px; font-size: 13px; color: #475467; line-height: 1.45; }

    .ds-files { padding: 0 14px; }
    .ds-file {
        display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap;
        padding: 10px 0; border-bottom: 1px solid #eef0f3;
    }
    .ds-file:last-child { border-bottom: 0; }
    .ds-file-main { display: flex; align-items: center; gap: 12px; min-width: 0; }
    .ds-ext {
        flex: none; width: 44px; height: 30px; border-radius: 5px; display: grid; place-items: center;
        font-size: 10.5px; font-weight: 700; letter-spacing: .02em;
        background: #eaf0f7; color: var(--ds-navy);
    }
    .ds-ext.is-pdf { background: #fdecea; color: #b42318; }
    .ds-ext.is-doc { background: #e8f0fe; color: #1d4ed8; }
    .ds-ext.is-img { background: #e7f6ec; color: var(--ds-green); }
    .ds-ext.is-form { background: #fff4e5; color: var(--ds-amber); }
    .ds-file-name { font-size: 13.5px; font-weight: 600; color: var(--ds-ink); line-height: 1.35; word-break: break-word; }
    .ds-file-sub { font-size: 12px; color: var(--ds-muted); word-break: break-all; }
    .ds-file-actions { display: flex; gap: 6px; flex-wrap: wrap; }
    .ds-file-btn {
        display: inline-flex; align-items: center; height: 30px; padding: 0 12px;
        border-radius: 5px; font-size: 12.5px; font-weight: 600; text-decoration: none; border: 1px solid;
    }
    .ds-file-btn.view { color: var(--ds-navy); border-color: #b9c3d0; background: #fff; }
    .ds-file-btn.view:hover { background: var(--ds-navy); border-color: var(--ds-navy); color: #fff; }
    .ds-file-btn.dl { color: #fff; border-color: var(--ds-green); background: var(--ds-green); }
    .ds-file-btn.dl:hover { background: #0f5c37; border-color: #0f5c37; color: #fff; }
    .ds-unavailable { font-size: 12px; color: var(--ds-amber); background: #fff4e5; border-radius: 4px; padding: 4px 9px; }
    .ds-nofiles { padding: 14px 0; font-size: 13px; color: var(--ds-muted); }

    body.ds-lock { overflow: hidden; }

    /* ---------- Empty ---------- */
    .ds-empty {
        margin-top: 18px; text-align: center; background: var(--ds-paper);
        border: 1px dashed #c4cad4; border-radius: 8px; padding: 52px 20px; color: var(--ds-muted);
    }
    .ds-empty svg { width: 44px; height: 44px; color: #98a2b3; margin-bottom: 10px; }
    .ds-empty h5 { margin: 0 0 6px; font-size: 17px; font-weight: 700; color: var(--ds-ink); }
    .ds-empty p { margin: 0 auto; font-size: 13.5px; max-width: 420px; line-height: 1.5; }

    @media (max-width: 780px) {
        .ds-title { font-size: 22px; }
        .ds-grid { grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 10px; }
        .ds-overlay { padding: 10px; }
        .ds-dialog { max-height: calc(100vh - 20px); }
    }
    @media (prefers-reduced-motion: reduce) {
        .ds-tile { transition: none; }
        .ds-tile:hover { transform: none; }
    }

    /* ===== Shared theme: navy header, gold line ===== */
    .ds .ds-head { background: #0b2942; border: 0; border-bottom: 5px solid #c9a227; border-radius: 8px; padding: 22px 24px; margin-bottom: 18px; }
    .ds .ds-head h1, .ds .ds-head h2 { color: #fff; }
    .ds .ds-head p, .ds .ds-head .dash-eyebrow { color: #b6cde6; }
    .ds .ds-tile, .ds .ds-bar { border-radius: 8px; border-top: 3px solid #0b2942; box-shadow: none; }
    .ds .ds-tile-icon { background: #0b2942; color: #fff; }
    @media (max-width: 560px) { .ds .ds-head { padding: 18px 16px; } }
</style>

<div class="ds">

    {{-- Header --}}
    <div class="ds-head">
        <div>
            <h2 class="ds-title">Documents &amp; Forms Storage</h2>
            <p class="ds-sub">
                Click a folder to see its documents and forms. Folders are grouped by Supplier and P.O. Number.
            </p>
        </div>

        <form action="{{ route('document-storage.index') }}" method="GET" class="ds-search" role="search">
            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                <circle cx="9" cy="9" r="6"/><path d="m14 14 4 4"/>
            </svg>
            <input type="text" name="search" value="{{ $search }}"
                   placeholder="Search Supplier or P.O. Number" aria-label="Search Supplier or P.O. Number">
            <button type="submit">Search</button>
        </form>
    </div>

    {{-- Toolbar --}}
    <div class="ds-bar">
        <span><strong>{{ $groups->count() }}</strong> Supplier / P.O. folder(s)</span>
        @if(filled($search))
            <span>
                Results for “{{ $search }}” ·
                <a class="ds-clear" href="{{ route('document-storage.index') }}">Clear search</a>
            </span>
        @endif
    </div>

    @if($groups->isEmpty())

        <div class="ds-empty">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" aria-hidden="true">
                <path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z"/>
            </svg>
            <h5>No Documents or Forms Found</h5>
            <p>
                No Delivery Records with a Supplier and P.O. Number
                @if(filled($search)) matched “{{ $search }}”. Try a different keyword. @else were found. @endif
            </p>
        </div>

    @else

        {{-- Folder tiles: Supplier and P.O. Number only --}}
        <div class="ds-grid">
            @foreach($groups as $index => $group)
                <button type="button" class="ds-tile" data-ds-open="folderModal-{{ $index }}"
                        aria-haspopup="dialog"
                        aria-label="Open folder {{ $group['supplier_name'] }}, P.O. {{ $group['po_number'] }}">
                    <svg class="ds-tile-icon" viewBox="0 0 48 48" fill="none" aria-hidden="true">
                        <path d="M4 12a4 4 0 0 1 4-4h10l4 5h18a4 4 0 0 1 4 4v21a4 4 0 0 1-4 4H8a4 4 0 0 1-4-4V12Z"
                              fill="#eaf0f7" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                        <path d="M4 19h40" stroke="currentColor" stroke-width="2"/>
                    </svg>
                    <span class="ds-tile-supplier">{{ $group['supplier_name'] }}</span>
                    <span class="ds-tile-po">
                        P.O. Number<br>
                        <b>{{ $group['po_number'] }}</b>
                    </span>
                </button>
            @endforeach
        </div>

    @endif

</div>

{{-- Folder contents: one floating modal per folder (hidden until a folder is clicked) --}}
@foreach($groups as $index => $group)
    <div class="ds-overlay" id="folderModal-{{ $index }}" role="dialog" aria-modal="true"
         aria-labelledby="folderModalLabel-{{ $index }}">
        <div class="ds-dialog">

            <div class="ds-modal-head">
                <div style="min-width:0;">
                    <h5 class="ds-modal-title" id="folderModalLabel-{{ $index }}">{{ $group['supplier_name'] }}</h5>
                    <div class="ds-modal-po">
                        <span>P.O. Number</span>
                        <b>{{ $group['po_number'] }}</b>
                    </div>
                </div>
                <button type="button" class="ds-x" data-ds-close aria-label="Close">&times;</button>
            </div>

            <div class="ds-modal-body">

                @foreach($group['deliveries'] as $deliveryItem)

                    @php
                        $delivery = $deliveryItem['delivery'];
                        $files = $deliveryItem['files'];
                    @endphp

                    <div class="ds-record">

                        <div class="ds-record-head">
                            <div>
                                <div class="ds-control {{ $delivery->control_no ? '' : 'is-empty' }}">
                                    {{ $delivery->control_no ?: 'No Control Number' }}
                                </div>
                                <div class="ds-desc">
                                    {{ $delivery->item_description ?: 'No item description' }}
                                </div>
                            </div>

                            <span class="ds-chip">{{ $deliveryItem['file_count'] }} File(s)</span>
                        </div>

                        <div class="ds-files">

                            @forelse($files as $file)

                                @php
                                    $ext = strtolower(pathinfo($file['file_name'] ?? '', PATHINFO_EXTENSION));
                                    if ($ext === 'pdf') { $extClass = 'is-pdf'; }
                                    elseif (in_array($ext, ['doc', 'docx', 'xls', 'xlsx'])) { $extClass = 'is-doc'; }
                                    elseif (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) { $extClass = 'is-img'; }
                                    else { $extClass = 'is-form'; }
                                    $extLabel = $ext ? strtoupper($ext) : 'FORM';
                                @endphp

                                <div class="ds-file">

                                    <div class="ds-file-main">
                                        <span class="ds-ext {{ $extClass }}">{{ $extLabel }}</span>
                                        <div style="min-width:0;">
                                            <div class="ds-file-name">
                                                {{ $file['label'] ?? $file['file_name'] ?? 'Document' }}
                                            </div>
                                            @if(!empty($file['file_name']))
                                                <div class="ds-file-sub">{{ $file['file_name'] }}</div>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="ds-file-actions">
                                        @if(!empty($file['available']))
                                            <a class="ds-file-btn view"
                                               href="{{ route('document-storage.files.view', [
                                                   'delivery' => $delivery->id,
                                                   'type' => $file['type'],
                                                   'record' => $file['record_id']
                                               ]) }}"
                                               target="_blank" rel="noopener">
                                                View
                                            </a>

                                            <a class="ds-file-btn dl"
                                               href="{{ route('document-storage.files.download', [
                                                   'delivery' => $delivery->id,
                                                   'type' => $file['type'],
                                                   'record' => $file['record_id']
                                               ]) }}">
                                                Download
                                            </a>
                                        @else
                                            <span class="ds-unavailable">File unavailable</span>
                                        @endif
                                    </div>

                                </div>

                            @empty
                                <div class="ds-nofiles">
                                    No uploaded documents or generated forms for this Delivery Record.
                                </div>
                            @endforelse

                        </div>
                    </div>

                @endforeach

            </div>

            <div class="ds-modal-foot">
                <div class="ds-counts">
                    <span class="ds-chip">{{ $group['delivery_count'] }} Delivery Record(s)</span>
                    <span class="ds-chip">{{ $group['document_count'] }} Document(s) / Form(s)</span>
                </div>

                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                    @if(!empty($group['representative_delivery_id']))
                        <a class="ds-btn ds-btn-solid"
                           href="{{ route('document-storage.download-all', $group['representative_delivery_id']) }}">
                            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M10 3v9m0 0-3.5-3.5M10 12l3.5-3.5M4 16h12"/>
                            </svg>
                            Download all as one PDF
                        </a>
                    @endif
                    <button type="button" class="ds-btn ds-btn-line" data-ds-close>Close</button>
                </div>
            </div>

        </div>
    </div>
@endforeach

<script>
    (function () {
        var openOverlay = null;
        var lastTrigger = null;

        function openModal(id, trigger) {
            var el = document.getElementById(id);
            if (!el) return;
            // Move to <body> so it floats above the whole layout (sidebar/navbar included)
            if (el.parentNode !== document.body) document.body.appendChild(el);
            el.classList.add('is-open');
            document.body.classList.add('ds-lock');
            openOverlay = el;
            lastTrigger = trigger || null;
            var closeBtn = el.querySelector('.ds-x');
            if (closeBtn) closeBtn.focus();
        }

        function closeModal() {
            if (!openOverlay) return;
            openOverlay.classList.remove('is-open');
            document.body.classList.remove('ds-lock');
            openOverlay = null;
            if (lastTrigger) lastTrigger.focus();
        }

        document.addEventListener('click', function (e) {
            var opener = e.target.closest('[data-ds-open]');
            if (opener) {
                openModal(opener.getAttribute('data-ds-open'), opener);
                return;
            }
            if (e.target.closest('[data-ds-close]')) {
                closeModal();
                return;
            }
            // click on the dark backdrop (outside the dialog)
            if (openOverlay && e.target === openOverlay) closeModal();
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeModal();
        });
    })();
</script>

@endsection