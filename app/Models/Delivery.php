<?php

namespace App\Models;

use App\Models\Concerns\HasDeliveryStage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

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

    // CONTROL NO. (ito rin ang IAR No.)
    public function hasControlNo(): bool
    {
        return filled($this->control_no);
    }

    /**
     * Bigyan ng susunod na Control No. (hal. 26-001) at gawin itong IAR No.
     * Isang beses lang; hindi na napapalitan kapag mayroon na.
     */
    public function assignControlNo(): void
    {
        DB::transaction(function () {
            $locked = static::whereKey($this->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->hasControlNo()) {
                return;
            }

            // Kung may IAR nang may number, iyon ang gagamitin.
            $iar = $locked->iars()
                ->whereNotNull('document_number')
                ->where('document_number', '!=', '')
                ->latest('id')
                ->first();

            // (26-001 na format lang)
            $number = preg_match('/^\d{2}-\d{3,}$/', (string) $iar?->document_number)
                ? $iar->document_number
                : null;

            if (!$number) {
                // Laktawan ang mga number na nagamit na.
                do {
                    $number = InspectionAcceptanceReport::generateNumber();
                } while (
                    static::withTrashed()->where('control_no', $number)->exists()
                    || InspectionAcceptanceReport::where('document_number', $number)->exists()
                );
            }

            $locked->forceFill([
                'control_no' => $number,
                'iar_no'     => $number,
                'iar_date'   => $iar?->document_date ?? today(),
            ])->save();

            // I-update ang existing na IAR para tumugma.
            $locked->iars()->latest('id')->first()?->save();
        });

        $this->refresh();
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
     * - IAR No.: ang Control No. (wala kung walang Control No.).
     * - DV: pinakabago ang ginagamit.
     * - RIS, ICS, PAR: lahat ng number, pinaghihiwalay ng kuwit
     *   (dahil puwedeng higit sa isa ang ICS/PAR sa isang delivery).
     * - iar_date: petsa kung kailan nagkaroon ng IAR No.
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

        if ($this->hasControlNo()) {
            $data['iar_no'] = $this->control_no;

            if (!$this->iar_date) {
                $data['iar_date'] = today();
            }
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