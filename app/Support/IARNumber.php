<?php

namespace App\Support;

use App\Models\Delivery;
use App\Models\InspectionAcceptanceReport;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * IAR No. (hal. 26-001). Hiwalay sa Control No. (hal. 2026-001).
 */
class IarNumber
{
    /**
     * Gawing 26-001 ang format. Null kapag mali ang format.
     */
    public static function normalize(?string $input): ?string
    {
        if (!preg_match('/^(\d{2})-(\d{1,6})$/', trim((string) $input), $m)) {
            return null;
        }

        return sprintf('%s-%03d', $m[1], (int) $m[2]);
    }

    /**
     * Mga nagamit nang IAR No. [number => detalye].
     */
    public static function used(?int $ignoreDeliveryId = null): Collection
    {
        $fromReports = InspectionAcceptanceReport::query()
            ->whereNotNull('document_number')
            ->when($ignoreDeliveryId, fn ($q) => $q->where('delivery_id', '!=', $ignoreDeliveryId))
            ->get(['delivery_id', 'document_number'])
            ->toBase()
            ->map(fn ($r) => [$r->document_number, $r->delivery_id]);

        $fromDeliveries = Delivery::withTrashed()
            ->whereNotNull('iar_no')
            ->when($ignoreDeliveryId, fn ($q) => $q->where('id', '!=', $ignoreDeliveryId))
            ->get(['id', 'iar_no'])
            ->toBase()
            ->map(fn ($d) => [$d->iar_no, $d->id]);

        $all = $fromReports->concat($fromDeliveries);

        $deliveries = Delivery::withTrashed()
            ->whereIn('id', $all->pluck(1)->unique()->all())
            ->get(['id', 'supplier_name', 'po_number'])
            ->keyBy('id');

        $used = [];

        foreach ($all as [$raw, $deliveryId]) {
            $number = self::normalize($raw);

            // Hindi isinasama ang lumang IAR No. na kopya ng Control No. (2026-001)
            if ($number === null) {
                continue;
            }

            $d = $deliveries->get($deliveryId);

            $used[$number] = collect([
                $d?->supplier_name,
                $d?->po_number ? 'PO ' . $d->po_number : null,
            ])->filter()->implode(' · ') ?: 'Delivery #' . $deliveryId;
        }

        ksort($used);

        return collect($used);
    }

    /**
     * Susunod na bakanteng IAR No. ngayong taon.
     */
    public static function next(?int $ignoreDeliveryId = null): string
    {
        $year = now()->format('y');

        $last = self::used($ignoreDeliveryId)
            ->keys()
            ->filter(fn ($n) => str_starts_with($n, $year . '-'))
            ->map(fn ($n) => (int) substr($n, 3))
            ->max() ?? 0;

        return sprintf('%s-%03d', $year, $last + 1);
    }

    /**
     * Para hindi magdoble kapag sabay nag-save ang dalawang user.
     * Tawagin sa loob ng DB::transaction().
     */
    public static function lock(): void
    {
        $key = ['type' => 'iar', 'year' => (int) now()->format('Y')];

        DB::table('document_sequences')->insertOrIgnore($key + ['last_number' => 0]);

        DB::table('document_sequences')->where($key)->lockForUpdate()->first();
    }

    /**
     * I-check ang na-type at ibalik ang IAR No. na ise-save.
     */
    public static function resolve(?string $input, ?string $suggested, Delivery $delivery): string
    {
        $number = self::normalize($input);

        if ($number === null) {
            self::fail('The format of the IAR No. is YY-NUMBER, e.g., 26-001.');
        }

        if ($number === (string) $delivery->control_no) {
            self::fail('IAR No. and Control No. must be different.');
        }

        if (self::used($delivery->id)->has($number)) {
            // Auto-fill na naunahan ng ibang user: ibigay ang kasunod
            if (trim((string) $input) === $suggested) {
                return self::next($delivery->id);
            }

            self::fail("The IAR No. {$number} is already registered.");
        }

        return $number;
    }

    private static function fail(string $message): never
    {
        throw ValidationException::withMessages(['form_data.iar_no' => $message]);
    }
}