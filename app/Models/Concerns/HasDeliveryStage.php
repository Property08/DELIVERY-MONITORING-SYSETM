<?php

namespace App\Models\Concerns;

/*
|--------------------------------------------------------------------------
| AUTOMATIC DELIVERY STAGE
|--------------------------------------------------------------------------
| Sunod-sunod ang stages. Hindi makakalipat sa susunod
| hangga't hindi kumpleto ang nauna.
*/

trait HasDeliveryStage
{
    // Kusang tinatawag ng Laravel para sa trait na ito.
    protected static function bootHasDeliveryStage(): void
    {
        static::saving(function ($delivery) {
            $stage = $delivery->computeStage();

            $delivery->stage = $stage;
            $delivery->status = $stage;
        });
    }

    // Para ma-update ang stage kapag may na-save o na-delete na form.
    public static function registerStageListeners(): void
    {
        $delivery = new static;

        $relations = [
            'notices',
            'inspectionRequests',
            'iars',
            'riss',
            'ics',
            'pars',
            'dvs',
        ];

        foreach ($relations as $name) {
            $relation = $delivery->{$name}();
            $class = get_class($relation->getRelated());
            $foreignKey = $relation->getForeignKeyName();

            $sync = function ($record) use ($foreignKey) {
                static::find($record->{$foreignKey})?->save();
            };

            $class::saved($sync);
            $class::deleted($sync);
        }
    }

    public function computeStage(): string
    {
        // 1. Wala pang Delivery Receipt No. at Invoice No.
        if (blank($this->delivery_receipt_no) || blank($this->invoice_no)) {
            return 'Awaiting delivery';
        }

        // 2. Kailangan ng NOD at RFI para ma-Accepted
        if (
            !$this->exists ||
            !$this->hasNumbered('notices') ||
            !$this->hasNumbered('inspectionRequests')
        ) {
            return 'Delivered, for inspection';
        }

        // 3. Kailangan ng IAR No. at RIS (o ICS / PAR) para ma-For payment
        $hasIar = filled($this->iar_no) && $this->iars()->exists();

        $hasIssuance = $this->hasNumbered('riss')
            || $this->hasNumbered('ics')
            || $this->hasNumbered('pars');

        if (!$hasIar || !$hasIssuance) {
            return 'Accepted (IAR issued)';
        }

        // 4. Kumpletong DV para ma-release
        if (!$this->hasCompleteDv()) {
            return 'For payment (DV prepared)';
        }

        return 'Released for payment';
    }

    // May record na may document number
    private function hasNumbered(string $relation): bool
    {
        return $this->{$relation}()
            ->whereNotNull('document_number')
            ->where('document_number', '!=', '')
            ->exists();
    }

    private function hasCompleteDv(): bool
    {
        $dv = $this->dvs()->latest('id')->first();

        if (!$dv) {
            return false;
        }

        // Mga field sa DV na dapat may laman para masabing "complete".
        $requiredFields = ['document_number'];

        foreach ($requiredFields as $field) {
            if (blank($dv->{$field})) {
                return false;
            }
        }

        return true;
    }
}