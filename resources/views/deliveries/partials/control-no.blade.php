@php
    $current = $delivery?->control_no;
    $used = \App\Support\ControlNumber::used($delivery?->id);
    $next = \App\Support\ControlNumber::next($delivery?->id);

    // Auto-fill lang kapag wala pang Control No.
    $value = old('control_no', $current ?: $next);
@endphp

<div class="field">
    <span>Control No. (IAR No.)</span>

    <input type="text" name="control_no" id="control_no" maxlength="20"
           value="{{ $value }}" placeholder="{{ $next }}" autocomplete="off"
           class="@error('control_no') is-invalid @enderror">
    <input type="hidden" name="control_no_suggested" value="{{ $next }}">

    <div class="error" id="control_no_msg" style="display:none"></div>
    @error('control_no')
        <div class="error">{{ $message }}</div>
    @enderror

    <span style="font-weight:400;font-size:12px;color:#64748b">
        Next available: <b>{{ $next }}</b>. Delete if you don't want to use it.
    </span>

    <details open style="font-weight:400;font-size:12.5px;border:1px solid #e2e8f0;border-radius:10px;padding:8px 12px">
        <summary style="cursor:pointer;font-weight:600">Already registered ({{ $used->count() }})</summary>
        <div style="max-height:150px;overflow-y:auto;margin-top:6px">
            @forelse($used as $number => $info)
                <div style="padding:4px 0;border-bottom:1px dashed #eef2f7">
                    <b>{{ $number }}</b> · {{ $info }}
                </div>
            @empty
                <div>None yet.</div>
            @endforelse
        </div>
    </details>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('control_no');
    const msg = document.getElementById('control_no_msg');
    const mirror = document.getElementById('iar_no_display');
    const used = @json($used);
    const current = @json((string) $current);

    function check() {
        const v = input.value.trim();
        let error = '';

        if (v && v !== current) {
            const m = v.match(/^(\d{4})-(\d{3,})$/);

            if (!m) {
                error = 'Ang format ay YEAR-NUMBER, hal. 2026-001.';
            } else {
                const key = m[1] + '-' + String(Number(m[2])).padStart(3, '0');
                if (used[key] !== undefined) {
                    error = 'Already registered ' + key + ' (' + used[key] + ').';
                }
            }
        }

        input.setCustomValidity(error); // haharangin ang pag-save
        msg.textContent = error;
        msg.style.display = error ? 'flex' : 'none';
        if (mirror) mirror.value = v;
    }

    input.addEventListener('input', check);
    check();
});
</script>