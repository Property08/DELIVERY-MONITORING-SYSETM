<?php

namespace App\Models;

use App\Models\Concerns\HasDeliveryStage;
use App\Support\ControlNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;

class Delivery extends Model
{
    use SoftDeletes;
    use HasDeliveryStage; // automatic na stage

    /**
     * Mga dokumentong kailangan bago makagawa ng IAR.
     * [relationship => label]
     */
    public const IAR_REQUIRED_DOCUMENTS = [
        'notices'            => 'Notice of Delivery (NOD)',
        'inspectionRequests' => 'Request for Inspection (RFI)',
        'riss'               => 'Requisition and Issue Slip (RIS)',
        'ics'                => 'Inventory Custodian Slip (ICS)',
        'pars'               => 'Property Acknowledgment Receipt (PAR)',
    ];

    protected $fillable = [
        'control_no',
        'reference_no',
        'po_number',
        'po_date',

        // Supplier Information
        'supplier_id',
        'supplier_name',
        'supplier_tin',
        'supplier_address',
        'supplier_contact_number',

        'item_description',
        'office_division',
        'responsible_staff',
        'quantity',
        'unit',
        'classification',
        'uacs_category',
        'ors_burs_no',
        'invoice_no',
        'invoice_date',
        'contract_amount',
        'conforme_date',
        'number_of_days',
        'count_as',
        'delivery_date',
        'stage',
        'status',
        'delivery_receipt_no',
        'date_delivered',
        'iar_no',
        'iar_date',
        'ris_no',
        'ris_date',
        'ics_no',
        'par_no',
        'dv_no',
        'date_released_for_payment',
        'date_released',
        'received_by',
        'received_by_division',
        'received_by_management',
        'remarks',
    ];

    protected $casts = [
        'po_date' => 'date',
        'invoice_date' => 'date',
        'conforme_date' => 'date',
        'delivery_date' => 'date',
        'date_delivered' => 'date',
        'iar_date' => 'date',
        'ris_date' => 'date',
        'date_released_for_payment' => 'date',
        'date_released' => 'date',
    ];

    // DELIVERY DOCUMENTS
    public function documents(): HasMany
    {
        return $this->hasMany(DeliveryDocument::class);
    }

    // APPROVED DELIVERY EXTENSIONS
    public function extensions(): HasMany
    {
        return $this->hasMany(DeliveryExtension::class);
    }

    // NOTICE OF DELIVERY
    public function notices(): HasMany
    {
        return $this->hasMany(DeliveryNotice::class);
    }

    // REQUEST FOR INSPECTION
    public function inspectionRequests(): HasMany
    {
        return $this->hasMany(InspectionRequest::class);
    }

    // INSPECTION AND ACCEPTANCE REPORT
    public function iars(): HasMany
    {
        return $this->hasMany(InspectionAcceptanceReport::class);
    }

    // REQUISITION ISSUE SLIPS
    public function riss(): HasMany
    {
        return $this->hasMany(RequisitionIssueSlip::class);
    }

    // INVENTORY CUSTODIAN SLIPS
    public function ics(): HasMany
    {
        return $this->hasMany(InventoryCustodianSlip::class);
    }

    // PROPERTY ACKNOWLEDGMENT RECEIPTS
    public function pars(): HasMany
    {
        return $this->hasMany(PropertyAcknowledgmentReceipt::class);
    }

    // DISBURSEMENT VOUCHERS
    public function dvs(): HasMany
    {
        return $this->hasMany(DisbursementVoucher::class);
    }

    // SUPPLIER
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    // CONTROL NO. (hiwalay sa IAR No.)
    public function hasControlNo(): bool
    {
        return filled($this->control_no);
    }

    /**
     * I-save ang Control No. (hal. 2026-001).
     * Dapat tawagin sa loob ng DB::transaction() pagkatapos ng ControlNumber::lock().
     */
    public function setControlNo(?string $input, ?string $suggested = null): void
    {
        $input = trim((string) $input);

        // Blangko o walang binago: walang gagawin
        if ($input === '' || $input === (string) $this->control_no) {
            return;
        }

        if (!preg_match('/^\d{4}-\d{3,6}$/', $input)) {
            throw ValidationException::withMessages([
                'control_no' => 'The format of the Control No. is YEAR-NUMBER, e.g., 2026-001.',
            ]);
        }

        $number = ControlNumber::normalize($input);

        if (ControlNumber::used($this->id)->has($number)) {
            // Auto-fill na naunahan ng ibang user: ibigay ang kasunod
            if (!$this->hasControlNo() && $input === $suggested) {
                $number = ControlNumber::next($this->id);
            } else {
                throw ValidationException::withMessages([
                    'control_no' => "Control No. ... is already registered. {$number}.",
                ]);
            }
        }

        $this->forceFill(['control_no' => $number])->save();
    }

    /**
     * Checklist ng mga dokumentong kailangan bago makagawa ng IAR.
     * Bawat item: ['label' => ..., 'done' => bool, 'number' => ...]
     * Ang "done" ay kapag may record at may document number.
     */
    public function iarRequirements(): array
    {
        $requirements = [];

        foreach (self::IAR_REQUIRED_DOCUMENTS as $relation => $label) {
            $document = $this->{$relation}()
                ->whereNotNull('document_number')
                ->where('document_number', '!=', '')
                ->latest('id')
                ->first();

            $requirements[] = [
                'label'  => $label,
                'done'   => $document !== null,
                'number' => $document?->document_number,
            ];
        }

        return $requirements;
    }

    /**
     * Listahan ng mga kulang na dokumento (labels).
     */
    public function missingDocuments(): array
    {
        return collect($this->iarRequirements())
            ->where('done', false)
            ->pluck('label')
            ->values()
            ->all();
    }

    /**
     * Kumpleto na ba ang lahat ng kailangan para sa IAR?
     */
    public function isReadyForIar(): bool
    {
        return empty($this->missingDocuments());
    }

    /**
     * Ilagay sa Delivery Record ang mga document number galing sa mga
     * naka-save na dokumento (para sa "Supporting Documents and Payment").
     *
     * - IAR No.: galing sa naka-save na IAR.
     * - DV: pinakabago ang ginagamit.
     * - RIS, ICS, PAR: lahat ng number, pinaghihiwalay ng kuwit
     *   (dahil puwedeng higit sa isa ang ICS/PAR sa isang delivery).
     * - iar_date: petsa kung kailan nagkaroon ng IAR.
     * - Kapag wala pang number ang isang dokumento, hindi ginagalaw ang
     *   kasalukuyang laman ng field.
     */
    public function syncDocumentNumbers(): void
    {
        $latest = function (string $relation) {
            return $this->{$relation}()
                ->whereNotNull('document_number')
                ->where('document_number', '!=', '')
                ->latest('id')
                ->first();
        };

        $joined = function (string $relation): string {
            return $this->{$relation}()
                ->whereNotNull('document_number')
                ->where('document_number', '!=', '')
                ->orderBy('id')
                ->pluck('document_number')
                ->unique()
                ->implode(', ');
        };

        $data = [];

        if ($iar = $latest('iars')) {
            $data['iar_no'] = $iar->document_number;

            $data['iar_date'] = $iar->document_date ?? $this->iar_date ?? today();
        }

        if (($ris = $joined('riss')) !== '') {
            $data['ris_no'] = $ris;
        }

        if (($ics = $joined('ics')) !== '') {
            $data['ics_no'] = $ics;
        }

        if (($par = $joined('pars')) !== '') {
            $data['par_no'] = $par;
        }

        if ($dv = $latest('dvs')) {
            $data['dv_no'] = $dv->document_number;
        }

        if (!empty($data)) {
            $this->update($data);
        }
    }
}