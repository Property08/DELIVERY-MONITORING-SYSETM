<?php

namespace App\Http\Controllers;

use App\Models\Delivery;
use Carbon\Carbon;
use Illuminate\Support\Facades\Route;

class DashboardController extends Controller
{
    public function index()
    {
        // ---------- Stage names ----------
        $awaitingStage   = 'Awaiting delivery';
        $inspectionStage = 'Delivered, for inspection';
        $releasedStage   = 'Released for payment';

        $today = Carbon::today();

        // Link to Delivery Details page (change if route name differs)
        $showUrl = fn ($d) => Route::has('deliveries.show')
            ? route('deliveries.show', $d->id)
            : route('deliveries.index');

        // ---------- Reusable queries (for count and preview) ----------
        $inspectionQ = fn () => Delivery::where('stage', $inspectionStage);

        $pendingQ = fn () => Delivery::whereNotIn('stage', [
            $awaitingStage,
            $releasedStage,
        ]);

        $releasedQ = fn () => Delivery::where('stage', $releasedStage);

        // Overdue for payment: more than 30 days since delivery but not yet released
        $overdueQ = fn () => Delivery::whereIn('stage', [
                $inspectionStage,
                'Accepted (IAR issued)',
                'Recorded in stock or property',
                'For payment (DV prepared)',
            ])
            ->whereNotNull('date_delivered')
            ->whereDate('date_delivered', '<', $today->copy()->subDays(30)->toDateString());

        // Past deadline but not yet delivered
        $pastDeadlineQ = fn () => Delivery::where('stage', $awaitingStage)
            ->whereNotNull('delivery_date')
            ->whereDate('delivery_date', '<', $today->toDateString());

        // Delivered late (actual delivery > deadline)
        $deliveredLateQ = fn () => Delivery::whereNotNull('date_delivered')
            ->whereNotNull('delivery_date')
            ->whereColumn('date_delivered', '>', 'delivery_date');

        // ---------- Counts ----------
        $totalDeliveries     = Delivery::count();
        $forInspection       = $inspectionQ()->count();
        $pendingDeliveries   = $pendingQ()->count();
        $releasedForPayment  = $releasedQ()->count();
        $overdueForPayment   = $overdueQ()->count();

        $registeredSuppliers = Delivery::whereNotNull('supplier_name')
            ->where('supplier_name', '!=', '')
            ->distinct()
            ->count('supplier_name');

        // ---------- Preview helper (latest 4 records per card) ----------
        $latest = fn ($query) => $query
            ->latest()
            ->take(4)
            ->get(['control_no', 'supplier_name', 'stage'])
            ->map(fn ($d) => [
                'title' => $d->control_no,
                'sub'   => $d->supplier_name,
            ])
            ->all();

        $supplierPreview = Delivery::whereNotNull('supplier_name')
            ->where('supplier_name', '!=', '')
            ->select('supplier_name')
            ->distinct()
            ->orderBy('supplier_name')
            ->take(4)
            ->pluck('supplier_name')
            ->map(fn ($name) => ['title' => $name, 'sub' => null])
            ->all();

        // Change if Supplier module route name differs
        $suppliersUrl = Route::has('suppliers.index')
            ? route('suppliers.index')
            : route('deliveries.index');

        // ---------- KPI cards ----------
        // NOTE: ?stage= / ?filter= must be handled by deliveries.index
        $cards = [
            [
                'label'   => 'Total Deliveries',
                'value'   => $totalDeliveries,
                'class'   => 'card-primary',
                'icon'    => 'fa-boxes-stacked',
                'url'     => route('deliveries.index'),
                'preview' => $latest(Delivery::query()),
            ],
            [
                'label'   => 'For Inspection',
                'value'   => $forInspection,
                'class'   => 'card-info',
                'icon'    => 'fa-magnifying-glass-chart',
                'url'     => route('deliveries.index', ['stage' => $inspectionStage]),
                'preview' => $latest($inspectionQ()),
            ],
            [
                'label'   => 'Overdue for Payment',
                'value'   => $overdueForPayment,
                'class'   => 'card-danger',
                'icon'    => 'fa-triangle-exclamation',
                'url'     => route('deliveries.index', ['filter' => 'overdue']),
                'preview' => $latest($overdueQ()),
            ],
            [
                'label'   => 'Pending',
                'value'   => $pendingDeliveries,
                'class'   => 'card-warning',
                'icon'    => 'fa-clock-rotate-left',
                'url'     => route('deliveries.index', ['filter' => 'pending']),
                'preview' => $latest($pendingQ()),
            ],
            [
                'label'   => 'Released for Payment',
                'value'   => $releasedForPayment,
                'class'   => 'card-success',
                'icon'    => 'fa-circle-check',
                'url'     => route('deliveries.index', ['stage' => $releasedStage]),
                'preview' => $latest($releasedQ()),
            ],
            [
                'label'   => 'Registered Suppliers',
                'value'   => $registeredSuppliers,
                'class'   => 'card-slate',
                'icon'    => 'fa-handshake',
                'url'     => $suppliersUrl,
                'preview' => $supplierPreview,
            ],
        ];

        // ---------- Alerts (needs attention) ----------
        $days = fn ($date) => (int) abs(Carbon::parse($date)->startOfDay()->diffInDays($today));

        $alerts = [
            [
                'level' => 'danger',
                'label' => 'Overdue for payment',
                'hint'  => 'More than 30 days since delivery',
                'count' => $overdueForPayment,
                'items' => $overdueQ()->orderBy('date_delivered')->take(3)->get()
                    ->map(fn ($d) => [
                        'title' => $d->control_no,
                        'sub'   => $d->supplier_name,
                        'meta'  => $days($d->date_delivered) . ' days since delivery',
                        'url'   => $showUrl($d),
                    ])->all(),
            ],
            [
                'level' => 'warning',
                'label' => 'Past delivery deadline',
                'hint'  => 'No delivery yet past the deadline',
                'count' => $pastDeadlineQ()->count(),
                'items' => $pastDeadlineQ()->orderBy('delivery_date')->take(3)->get()
                    ->map(fn ($d) => [
                        'title' => $d->control_no,
                        'sub'   => $d->supplier_name,
                        'meta'  => $days($d->delivery_date) . ' days past deadline',
                        'url'   => $showUrl($d),
                    ])->all(),
            ],
            [
                'level' => 'info',
                'label' => 'Delivered late',
                'hint'  => 'Delivered past the deadline (with penalty)',
                'count' => $deliveredLateQ()->count(),
                'items' => $deliveredLateQ()->orderByDesc('date_delivered')->take(3)->get()
                    ->map(fn ($d) => [
                        'title' => $d->control_no,
                        'sub'   => $d->supplier_name,
                        'meta'  => Carbon::parse($d->date_delivered)->startOfDay()
                                        ->diffInDays(Carbon::parse($d->delivery_date)->startOfDay(), true) . ' days late',
                        'url'   => $showUrl($d),
                    ])->all(),
            ],
        ];

        $alertTotal = collect($alerts)->sum('count');

        // ---------- Recent activity timeline ----------
        // Sourced from created_at of delivery and each document (no extra table needed)
        $docMap = [
            'notices' => ['NOD', 'Notice of Delivery'],
            'iars'    => ['IAR', 'Inspection & Acceptance Report'],
            'riss'    => ['RIS', 'Requisition & Issue Slip'],
            'ics'     => ['ICS', 'Inventory Custodian Slip'],
            'pars'    => ['PAR', 'Property Acknowledgment Receipt'],
            'dvs'     => ['DV',  'Disbursement Voucher'],
        ];

        $activityBase = Delivery::with(array_keys($docMap))
            ->latest('updated_at')
            ->take(15)
            ->get();

        $events = collect();

        foreach ($activityBase as $d) {
            if ($d->created_at) {
                $events->push([
                    'time' => $d->created_at,
                    'tag'  => 'NEW',
                    'type' => 'new',
                    'text' => 'Delivery recorded',
                    'ref'  => $d->control_no,
                    'sub'  => $d->supplier_name,
                    'url'  => $showUrl($d),
                ]);
            }

            foreach ($docMap as $relation => [$abbr, $name]) {
                foreach ($d->{$relation} ?? [] as $doc) {
                    if (! empty($doc->created_at)) {
                        $events->push([
                            'time' => $doc->created_at,
                            'tag'  => $abbr,
                            'type' => 'doc',
                            'text' => $name . ' generated',
                            'ref'  => $d->control_no,
                            'sub'  => $d->supplier_name,
                            'url'  => $showUrl($d),
                        ]);
                    }
                }
            }
        }

        $activity = $events->sortByDesc('time')->take(8)->values();

        // ---------- Recent delivery records ----------
        $recentDeliveries = Delivery::with([
                'notices',
                'inspectionRequests',
                'iars',
                'riss',
                'ics',
                'pars',
                'dvs',
            ])
            ->latest()
            ->take(5)
            ->get();

        return view('dashboard', compact(
            'cards',
            'alerts',
            'alertTotal',
            'activity',
            'recentDeliveries'
        ));
    }
}