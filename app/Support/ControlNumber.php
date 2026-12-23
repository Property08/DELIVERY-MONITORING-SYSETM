<?php

namespace App\Support;

use App\Models\Delivery;
use App\Models\InspectionAcceptanceReport;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ControlNumber
{
    /** 26-7 at 2026-007 ay iisang number: 2026-007 */
    public static function normalize(?string $number): ?string
    {
        if (!preg_match('/^(\d{2}|\d{4})-(\d+)$/', trim((string) $number), $m)) {
            return null;
        }

        $year = strlen($m[1]) === 2 ? '20' . $m[1] : $m[1];

        return sprintf('%s-%03d', $year, (int) $m[2]);
    }

    /** [number => detalye] ng lahat ng nagamit na, pinakamataas muna. */
    public static function used(?int $ignoreDeliveryId = null): Collection
    {
        $iars = InspectionAcceptanceReport::whereNotNull('document_number')
            ->when($ignoreDeliveryId, fn ($q) => $q->where('delivery_id', '!=', $ignoreDeliveryId))
            ->pluck('document_number')
            ->map(fn ($n) => ['number' => $n, 'info' => 'Nasa IAR record']);

        $deliveries = Delivery::withTrashed()
            ->whereNotNull('control_no')
            ->when($ignoreDeliveryId, fn ($q) => $q->whereKeyNot($ignoreDeliveryId))
            ->get()
            ->map(fn ($d) => [
                'number' => $d->control_no,
                'info'   => 'PO ' . $d->po_number . ', ' . $d->supplier_name
                    . ($d->trashed() ? ' (nasa Recycle Bin)' : ''),
            ])
            ->toBase();

        return $iars->toBase()
            ->concat($deliveries)
            ->filter(fn ($r) => filled($r['number']))
            ->mapWithKeys(fn ($r) => [
                (self::normalize($r['number']) ?? $r['number']) => $r['info'],
            ])
            ->sortKeysDesc(SORT_NATURAL);
    }

    /** Kasunod na number ng kasalukuyang taon, hal. 2026-008 */
    public static function next(?int $ignoreDeliveryId = null): string
    {
        $year = now()->year;

        $last = self::used($ignoreDeliveryId)
            ->keys()
            ->filter(fn ($n) => str_starts_with($n, $year . '-'))
            ->map(fn ($n) => (int) substr($n, 5))
            ->max() ?? 0;

        return sprintf('%d-%03d', $year, $last + 1);
    }

    /**
     * Pila para sa sabay na pag-save. Tawagin ito bilang UNANG linya
     * sa loob ng DB::transaction().
     */
    public static function lock(): void
    {
        $key = ['type' => 'iar', 'year' => now()->year];

        DB::table('document_sequences')->insertOrIgnore($key + ['last_number' => 0]);
        DB::table('document_sequences')->where($key)->lockForUpdate()->first();
    }
}