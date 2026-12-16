<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\DeliveryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeliverySettingController;
use App\Http\Controllers\DeliveryProcessingController;
use App\Http\Controllers\InspectionAcceptanceReportController;
use App\Http\Controllers\RequisitionIssueSlipController;
use App\Http\Controllers\InventoryCustodianSlipController;
use App\Http\Controllers\PropertyAcknowledgmentReceiptController;
use App\Http\Controllers\DisbursementVoucherController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\DocumentStorageController;
use App\Http\Middleware\RequireControlNo;

// ======================================================
// DASHBOARD
// ======================================================

Route::get('/', [DashboardController::class, 'index'])
    ->name('dashboard');


// ======================================================
// DELIVERY PRINT (search results)
// DAPAT NASA ITAAS NG Route::resource('deliveries') PARA HINDI
// MAPAGKAMALANG {delivery} ANG SALITANG "print"
// ======================================================

Route::get('/deliveries/print', [DeliveryController::class, 'print'])
    ->name('deliveries.print');


// ======================================================
// RECYCLE BIN ROUTES
// ======================================================

Route::get('/deliveries/recycle-bin', [DeliveryController::class, 'recycleBin'])
    ->name('deliveries.recycleBin');

Route::patch('/deliveries/{id}/restore', [DeliveryController::class, 'restore'])
    ->name('deliveries.restore');

Route::delete('/deliveries/{id}/force-delete', [DeliveryController::class, 'forceDelete'])
    ->name('deliveries.forceDelete');


// ======================================================
// DELIVERY DOCUMENT ROUTES
// ======================================================

Route::post('/deliveries/{deliveryId}/documents', [DeliveryController::class, 'uploadDocument'])
    ->name('deliveries.documents.upload');

Route::get('/deliveries/{deliveryId}/documents/{documentId}/view', [DeliveryController::class, 'viewDocument'])
    ->name('deliveries.documents.view');

Route::get('/deliveries/{deliveryId}/documents/{documentId}/download', [DeliveryController::class, 'downloadDocument'])
    ->name('deliveries.documents.download');

Route::delete('/deliveries/{deliveryId}/documents/{documentId}', [DeliveryController::class, 'deleteDocument'])
    ->name('deliveries.documents.delete');


// ======================================================
// DELIVERY RESOURCE
// ======================================================

Route::resource('deliveries', DeliveryController::class);


// ======================================================
// DELIVERY SETTINGS
// ======================================================

Route::get('/settings', [DeliverySettingController::class, 'index'])
    ->name('settings.index');

Route::post('/settings', [DeliverySettingController::class, 'update'])
    ->name('settings.update');


// ======================================================
// DELIVERY EXTENSION ROUTES
// ======================================================

Route::post(
    '/deliveries/{delivery}/extensions',
    [DeliveryController::class, 'storeExtension']
)->name('deliveries.extensions.store');


// ======================================================
// NOTICE OF DELIVERY (NOD) ROUTES
// ======================================================

// STORE NOTICE
Route::post(
    '/deliveries/{delivery}/notices',
    [DeliveryProcessingController::class, 'storeNotice']
)->name('deliveries.notices.store');

// VIEW NOTICE
Route::get(
    '/deliveries/{delivery}/notices/{notice}/view',
    [DeliveryProcessingController::class, 'viewNotice']
)->name('deliveries.notices.view');

// DOWNLOAD NOTICE
Route::get(
    '/deliveries/{delivery}/notices/{notice}/download',
    [DeliveryProcessingController::class, 'downloadNotice']
)->name('deliveries.notices.download');

// DELETE NOTICE
Route::delete(
    '/deliveries/{delivery}/notices/{notice}',
    [DeliveryProcessingController::class, 'deleteNotice']
)->name('deliveries.notices.delete');

// UPDATE NOTICE
Route::put(
    '/deliveries/{delivery}/notices/{notice}',
    [DeliveryProcessingController::class, 'updateNotice']
)->name('deliveries.notices.update');

// CREATE NOTICE
Route::get(
    '/deliveries/{delivery}/notices/create',
    [DeliveryProcessingController::class, 'createNotice']
)->name('deliveries.notices.create');

// EDIT NOTICE
Route::get(
    '/deliveries/{delivery}/notices/{notice}/edit',
    [DeliveryProcessingController::class, 'editNotice']
)->name('deliveries.notices.edit');

// PRINT NOTICE
Route::get(
    '/deliveries/{delivery}/notices/{notice}/print',
    [DeliveryProcessingController::class, 'printNotice']
)->name('deliveries.notices.print');


// ======================================================
// REQUEST FOR INSPECTION (RFI) ROUTES
// ======================================================

// STORE REQUEST
Route::post(
    '/deliveries/{delivery}/inspection-requests',
    [DeliveryProcessingController::class, 'storeInspectionRequest']
)->name('deliveries.inspection-requests.store');

// VIEW REQUEST
Route::get(
    '/deliveries/{delivery}/inspection-requests/{inspectionRequest}/view',
    [DeliveryProcessingController::class, 'viewInspectionRequest']
)->name('deliveries.inspection-requests.view');

// DOWNLOAD REQUEST
Route::get(
    '/deliveries/{delivery}/inspection-requests/{inspectionRequest}/download',
    [DeliveryProcessingController::class, 'downloadInspectionRequest']
)->name('deliveries.inspection-requests.download');

// DELETE REQUEST
Route::delete(
    '/deliveries/{delivery}/inspection-requests/{inspectionRequest}',
    [DeliveryProcessingController::class, 'deleteInspectionRequest']
)->name('deliveries.inspection-requests.delete');

// CREATE REQUEST
Route::get(
    '/deliveries/{delivery}/inspection-requests/create',
    [DeliveryProcessingController::class, 'createInspectionRequest']
)->name('deliveries.inspection-requests.create');

// EDIT REQUEST
Route::get(
    '/deliveries/{delivery}/inspection-requests/{inspectionRequest}/edit',
    [DeliveryProcessingController::class, 'editInspectionRequest']
)->name('deliveries.inspection-requests.edit');

// UPDATE REQUEST
Route::put(
    '/deliveries/{delivery}/inspection-requests/{inspectionRequest}',
    [DeliveryProcessingController::class, 'updateInspectionRequest']
)->name('deliveries.inspection-requests.update');

// PRINT REQUEST
Route::get(
    '/deliveries/{delivery}/inspection-requests/{inspectionRequest}/print',
    [DeliveryProcessingController::class, 'printInspectionRequest']
)->name('deliveries.inspection-requests.print');


// ======================================================
// INSPECTION AND ACCEPTANCE REPORT (IAR) ROUTES
// ======================================================

Route::get(
    '/deliveries/{delivery}/iars/preview',
    [InspectionAcceptanceReportController::class, 'preview']
)->name('deliveries.iars.preview');

Route::get(
    '/deliveries/{delivery}/iars/create',
    [InspectionAcceptanceReportController::class, 'create']
)->name('deliveries.iars.create')
    ->middleware(RequireControlNo::class);

Route::post(
    '/deliveries/{delivery}/iars',
    [InspectionAcceptanceReportController::class, 'store']
)->name('deliveries.iars.store')
    ->middleware(RequireControlNo::class);

Route::get(
    '/deliveries/{delivery}/iars/{iar}/edit',
    [InspectionAcceptanceReportController::class, 'edit']
)->name('deliveries.iars.edit')
    ->middleware(RequireControlNo::class);

Route::put(
    '/deliveries/{delivery}/iars/{iar}',
    [InspectionAcceptanceReportController::class, 'update']
)->name('deliveries.iars.update')
    ->middleware(RequireControlNo::class);

Route::get(
    '/deliveries/{delivery}/iars/{iar}/view',
    [InspectionAcceptanceReportController::class, 'view']
)->name('deliveries.iars.view');

Route::get(
    '/deliveries/{delivery}/iars/{iar}/print',
    [InspectionAcceptanceReportController::class, 'print']
)->name('deliveries.iars.print')
    ->middleware(RequireControlNo::class);

Route::delete(
    '/deliveries/{delivery}/iars/{iar}',
    [InspectionAcceptanceReportController::class, 'destroy']
)->name('deliveries.iars.delete');


// ======================================================
// REQUISITION AND ISSUE SLIP (RIS) ROUTES
// ======================================================

Route::get(
    '/deliveries/{delivery}/riss/create',
    [RequisitionIssueSlipController::class, 'create']
)->name('deliveries.riss.create');

Route::post(
    '/deliveries/{delivery}/riss',
    [RequisitionIssueSlipController::class, 'store']
)->name('deliveries.riss.store');

Route::get(
    '/deliveries/{delivery}/riss/{ris}/edit',
    [RequisitionIssueSlipController::class, 'edit']
)->name('deliveries.riss.edit');

Route::put(
    '/deliveries/{delivery}/riss/{ris}',
    [RequisitionIssueSlipController::class, 'update']
)->name('deliveries.riss.update');

Route::get(
    '/deliveries/{delivery}/riss/{ris}/view',
    [RequisitionIssueSlipController::class, 'view']
)->name('deliveries.riss.view');

Route::get(
    '/deliveries/{delivery}/riss/{ris}/print',
    [RequisitionIssueSlipController::class, 'print']
)->name('deliveries.riss.print');

Route::delete(
    '/deliveries/{delivery}/riss/{ris}',
    [RequisitionIssueSlipController::class, 'destroy']
)->name('deliveries.riss.delete');


// ======================================================
// INVENTORY CUSTODIAN SLIP (ICS)
// ======================================================

Route::get('/deliveries/{delivery}/ics/create', [InventoryCustodianSlipController::class, 'create'])
    ->name('deliveries.ics.create');

Route::post('/deliveries/{delivery}/ics', [InventoryCustodianSlipController::class, 'store'])
    ->name('deliveries.ics.store');

Route::get('/deliveries/{delivery}/ics/{ics}/edit', [InventoryCustodianSlipController::class, 'edit'])
    ->name('deliveries.ics.edit');

Route::put('/deliveries/{delivery}/ics/{ics}', [InventoryCustodianSlipController::class, 'update'])
    ->name('deliveries.ics.update');

Route::get('/deliveries/{delivery}/ics/{ics}/view', [InventoryCustodianSlipController::class, 'view'])
    ->name('deliveries.ics.view');

Route::get('/deliveries/{delivery}/ics/{ics}/print', [InventoryCustodianSlipController::class, 'print'])
    ->name('deliveries.ics.print');

Route::delete('/deliveries/{delivery}/ics/{ics}', [InventoryCustodianSlipController::class, 'destroy'])
    ->name('deliveries.ics.delete');

// ADD COPY ICS
Route::post('/deliveries/{delivery}/ics/{ics}/copy', [InventoryCustodianSlipController::class, 'copy'])
    ->name('deliveries.ics.copy');


// ======================================================
// PROPERTY ACKNOWLEDGMENT RECEIPT (PAR)
// ======================================================

Route::get('/deliveries/{delivery}/pars/create', [PropertyAcknowledgmentReceiptController::class, 'create'])
    ->name('deliveries.pars.create');

Route::post('/deliveries/{delivery}/pars', [PropertyAcknowledgmentReceiptController::class, 'store'])
    ->name('deliveries.pars.store');

Route::get('/deliveries/{delivery}/pars/{par}/edit', [PropertyAcknowledgmentReceiptController::class, 'edit'])
    ->name('deliveries.pars.edit');

Route::put('/deliveries/{delivery}/pars/{par}', [PropertyAcknowledgmentReceiptController::class, 'update'])
    ->name('deliveries.pars.update');

Route::get('/deliveries/{delivery}/pars/{par}/view', [PropertyAcknowledgmentReceiptController::class, 'view'])
    ->name('deliveries.pars.view');

Route::get('/deliveries/{delivery}/pars/{par}/print', [PropertyAcknowledgmentReceiptController::class, 'print'])
    ->name('deliveries.pars.print');

Route::delete('/deliveries/{delivery}/pars/{par}', [PropertyAcknowledgmentReceiptController::class, 'destroy'])
    ->name('deliveries.pars.delete');

// ADD COPY PAR
Route::post('/deliveries/{delivery}/pars/{par}/copy', [PropertyAcknowledgmentReceiptController::class, 'copy'])
    ->name('deliveries.pars.copy');


// ======================================================
// DISBURSEMENT VOUCHER (DV)
// ======================================================

Route::get('/deliveries/{delivery}/dvs/create', [DisbursementVoucherController::class, 'create'])
    ->name('deliveries.dvs.create');

Route::post('/deliveries/{delivery}/dvs', [DisbursementVoucherController::class, 'store'])
    ->name('deliveries.dvs.store');

Route::get('/deliveries/{delivery}/dvs/{dv}/edit', [DisbursementVoucherController::class, 'edit'])
    ->name('deliveries.dvs.edit');

Route::put('/deliveries/{delivery}/dvs/{dv}', [DisbursementVoucherController::class, 'update'])
    ->name('deliveries.dvs.update');

Route::get('/deliveries/{delivery}/dvs/{dv}/view', [DisbursementVoucherController::class, 'view'])
    ->name('deliveries.dvs.view');

Route::get('/deliveries/{delivery}/dvs/{dv}/print', [DisbursementVoucherController::class, 'print'])
    ->name('deliveries.dvs.print');

Route::delete('/deliveries/{delivery}/dvs/{dv}', [DisbursementVoucherController::class, 'destroy'])
    ->name('deliveries.dvs.delete');


// ======================================================
// SUPPLIER MANAGEMENT
// ======================================================

// LIVE CHECK (auto-search kung registered na ang supplier)
// DAPAT NASA ITAAS NG Route::resource('suppliers')
Route::get('/suppliers/check', [SupplierController::class, 'check'])
    ->name('suppliers.check');

// LIVE SEARCH (auto-filter ng supplier list habang nagta-type)
Route::get('/suppliers/search', [SupplierController::class, 'search'])
    ->name('suppliers.search');

Route::resource('suppliers', SupplierController::class)
    ->except(['show']);


// ======================================================
// DOCUMENT STORAGE
// ======================================================

Route::prefix('document-storage')->name('document-storage.')->group(function () {
    Route::get('/', [DocumentStorageController::class, 'index'])
        ->name('index');

    Route::get('/{delivery}/files/{type}/{record}/view', [DocumentStorageController::class, 'viewFile'])
        ->name('files.view');

    Route::get('/{delivery}/files/{type}/{record}/download', [DocumentStorageController::class, 'downloadFile'])
        ->name('files.download');

    Route::get('/{delivery}/download-all', [DocumentStorageController::class, 'downloadAll'])
        ->name('download-all');
});