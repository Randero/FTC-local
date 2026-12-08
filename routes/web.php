<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\AccountController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Clinic;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Emergency;
use App\Http\Controllers\Immunisation;
use App\Http\Controllers\Laboratory;
use App\Http\Controllers\NoticeController;
use App\Http\Controllers\Patients;
use App\Http\Controllers\Pharmacy;
use App\Http\Controllers\Referral;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SickBay;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Guests
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:20,1')->name('login.store');
});
Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
// anyone holding a printout can check it (QR code or typed code); no sign-in, no clinical details
Route::get('/verify', [\App\Http\Controllers\VerifyController::class, 'index'])->name('verify.index');
Route::post('/verify', [\App\Http\Controllers\VerifyController::class, 'lookup'])->middleware('throttle:30,1')->name('verify.lookup');
Route::get('/verify/{code}', [\App\Http\Controllers\VerifyController::class, 'show'])->where('code', '[A-Za-z0-9-]{3,24}')->middleware('throttle:60,1')->name('verify.show');
// logos are public (the sign-in page shows one); photos need a signed-in user
Route::get('/media/brand/{file}', [\App\Http\Controllers\MediaController::class, 'brand'])->name('media.brand');

/*
|--------------------------------------------------------------------------
| Signed-in staff
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'clinic'])->group(function () {
    Route::redirect('/', '/dashboard');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/account', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('/account', [AccountController::class, 'updateProfile'])->name('account.profile');
    Route::put('/account/password', [AccountController::class, 'updatePassword'])->name('account.password');

    Route::get('/media/photo/{file}', [\App\Http\Controllers\MediaController::class, 'photo'])->middleware('can:patients.view')->name('media.photo');

    Route::post('/lists/{resource}/quick-add', [Admin\QuickAddController::class, 'store'])->middleware('can:lists.quickadd')->name('lists.quick-add');

    Route::get('/search', [SearchController::class, 'global'])->name('search');
    Route::get('/lookup/patients', [SearchController::class, 'patients'])->name('patients.lookup');
    Route::get('/alerts', [SearchController::class, 'alerts'])->name('alerts');
    Route::post('/ping', [SearchController::class, 'ping'])->name('ping');

    /* ---------------------------------------------------------- laboratory */
    Route::prefix('laboratory')->name('lab.')->middleware('can:lab.view')->group(function () {
        Route::get('/', [Laboratory\LabController::class, 'index'])->name('index');
        Route::get('create', [Laboratory\LabController::class, 'create'])->middleware('can:lab.request')->name('create');
        Route::post('/', [Laboratory\LabController::class, 'store'])->middleware('can:lab.request')->name('store');
        Route::get('{labRequest}', [Laboratory\LabController::class, 'show'])->whereNumber('labRequest')->name('show');
        Route::get('{labRequest}/print', [Laboratory\LabController::class, 'print'])->whereNumber('labRequest')->name('print');
        Route::post('{labRequest}/collect', [Laboratory\LabController::class, 'collect'])->middleware('can:lab.result')->name('collect');
        Route::put('{labRequest}/results', [Laboratory\LabController::class, 'results'])->middleware('can:lab.result')->name('results');
        Route::post('{labRequest}/cancel', [Laboratory\LabController::class, 'cancel'])->name('cancel');
    });

    /* ------------------------------------------------------------ patients */
    Route::prefix('patients')->name('patients.')->group(function () {
        Route::middleware('can:patients.import')->group(function () {
            Route::get('import', [Patients\ImportController::class, 'create'])->name('import');
            Route::get('import/template', [Patients\ImportController::class, 'template'])->name('import.template');
            Route::post('import/preview', [Patients\ImportController::class, 'preview'])->name('import.preview');
            Route::post('import', [Patients\ImportController::class, 'store'])->name('import.store');
        });
        Route::middleware('can:patients.promote')->group(function () {
            Route::get('promotion', [Patients\PromotionController::class, 'create'])->name('promotion');
            Route::post('promotion', [Patients\PromotionController::class, 'store'])->name('promotion.run');
        });

        Route::get('/', [Patients\PatientController::class, 'index'])->middleware('can:patients.view')->name('index');
        Route::get('create', [Patients\PatientController::class, 'create'])->middleware('can:patients.create')->name('create');
        Route::post('/', [Patients\PatientController::class, 'store'])->middleware('can:patients.create')->name('store');
        Route::get('{patient}', [Patients\PatientController::class, 'show'])->middleware('can:patients.view')->name('show');
        Route::get('{patient}/edit', [Patients\PatientController::class, 'edit'])->middleware('can:patients.update')->name('edit');
        Route::put('{patient}', [Patients\PatientController::class, 'update'])->middleware('can:patients.update')->name('update');
        Route::post('{patient}/photo', [Patients\PatientController::class, 'photo'])->middleware('can:patients.update')->name('photo');
        Route::post('{patient}/archive', [Patients\PatientController::class, 'archive'])->middleware('can:patients.archive')->name('archive');
        Route::post('{patient}/restore', [Patients\PatientController::class, 'restore'])->middleware('can:patients.archive')->name('restore');
        Route::get('{patient}/card', [Patients\PatientController::class, 'card'])->middleware('can:patients.medical')->name('card');
        Route::get('{patient}/report', [Patients\PatientController::class, 'report'])->middleware('can:patients.medical')->name('report');
        Route::put('{patient}/medical', [Patients\RecordController::class, 'medical'])->middleware('can:patients.medical_edit')->name('medical.update');

        // guardians are demographics; the rest of the medical profile needs clinical rights
        Route::post('{patient}/guardians', [Patients\RecordController::class, 'storeGuardian'])->middleware('can:patients.update')->name('guardians.store');
        Route::put('guardians/{guardian}', [Patients\RecordController::class, 'updateGuardian'])->middleware('can:patients.update')->name('guardians.update');
        Route::delete('guardians/{guardian}', [Patients\RecordController::class, 'destroyGuardian'])->middleware('can:patients.update')->name('guardians.destroy');

        Route::middleware('can:patients.medical_edit')->group(function () {
            Route::post('{patient}/allergies', [Patients\RecordController::class, 'storeAllergy'])->name('allergies.store');
            Route::put('allergies/{allergy}', [Patients\RecordController::class, 'updateAllergy'])->name('allergies.update');
            Route::delete('allergies/{allergy}', [Patients\RecordController::class, 'destroyAllergy'])->name('allergies.destroy');
            Route::post('{patient}/conditions', [Patients\RecordController::class, 'storeCondition'])->name('conditions.store');
            Route::put('conditions/{condition}', [Patients\RecordController::class, 'updateCondition'])->name('conditions.update');
            Route::delete('conditions/{condition}', [Patients\RecordController::class, 'destroyCondition'])->name('conditions.destroy');
            Route::post('{patient}/medications', [Patients\RecordController::class, 'storeMedication'])->name('medications.store');
            Route::delete('medications/{medication}', [Patients\RecordController::class, 'destroyMedication'])->name('medications.destroy');
            Route::post('{patient}/consents', [Patients\RecordController::class, 'storeConsent'])->name('consents.store');
            Route::post('{patient}/attachments', [Patients\RecordController::class, 'storeAttachment'])->name('attachments.store');
            Route::delete('attachments/{attachment}', [Patients\RecordController::class, 'destroyAttachment'])->name('attachments.destroy');
        });
        Route::get('attachments/{attachment}', [Patients\RecordController::class, 'showAttachment'])->middleware('can:patients.medical')->name('attachments.show');
    });

    /* ------------------------------------------------------- clinic visits */
    Route::middleware('can:visits.view')->group(function () {
        Route::get('/visits/queue', [Clinic\VisitController::class, 'queue'])->name('visits.queue');
        Route::get('/visits/queue/fragment', [Clinic\VisitController::class, 'queueFragment'])->name('visits.queue.fragment');
        Route::get('/visits', [Clinic\VisitController::class, 'index'])->name('visits.index');
        Route::get('/followups', [Clinic\VisitController::class, 'followUps'])->name('followups.index');
        Route::get('/visits/{visit}', [Clinic\VisitController::class, 'show'])->whereNumber('visit')->name('visits.show');
    });
    Route::get('/forms', [Clinic\DowntimeFormController::class, 'index'])->middleware('can:visits.view')->name('forms.index');
    Route::get('/forms/{form}', [Clinic\DowntimeFormController::class, 'show'])->middleware('can:visits.view')->name('forms.show');
    Route::get('/visits/create', [Clinic\VisitController::class, 'create'])->middleware('can:visits.create')->name('visits.create');
    Route::post('/visits', [Clinic\VisitController::class, 'store'])->middleware('can:visits.create')->name('visits.store');

    Route::prefix('visits/{visit}')->whereNumber('visit')->name('visits.')->group(function () {
        Route::post('call', [Clinic\VisitController::class, 'call'])->middleware('can:visits.triage')->name('call');
        Route::put('priority', [Clinic\VisitController::class, 'priority'])->middleware('can:visits.triage')->name('priority');
        Route::post('cancel', [Clinic\VisitController::class, 'cancel'])->middleware('can:visits.create')->name('cancel');
        Route::post('vitals', [Clinic\VitalController::class, 'store'])->middleware('can:visits.triage')->name('vitals.store');
        Route::post('notes', [Clinic\ConsultationController::class, 'storeNote'])->middleware('can:visits.consult')->name('notes.store');
        Route::post('diagnoses', [Clinic\ConsultationController::class, 'storeDiagnosis'])->middleware('can:visits.consult')->name('diagnoses.store');
        Route::post('tests', [Clinic\ConsultationController::class, 'storeTest'])->middleware('can:visits.consult')->name('tests.store');
        Route::post('treatments', [Clinic\ConsultationController::class, 'storeTreatment'])->middleware('can:visits.consult')->name('treatments.store');
        Route::post('outcome', [Clinic\ConsultationController::class, 'outcome'])->middleware('can:visits.outcome')->name('outcome');
        Route::post('reopen', [Clinic\ConsultationController::class, 'reopen'])->middleware('can:visits.consult')->name('reopen');
        Route::post('excuse', [Clinic\ExcuseSlipController::class, 'store'])->middleware('can:visits.outcome')->name('excuse.store');
        Route::post('contacts', [Clinic\ContactController::class, 'store'])->middleware('can:contacts.manage')->name('contacts.store');
        Route::get('prescribe', [Pharmacy\PrescriptionController::class, 'create'])->middleware('can:prescriptions.create')->name('prescribe');
    });
    Route::post('/notes/{note}/amend', [Clinic\ConsultationController::class, 'amendNote'])->middleware('can:visits.consult')->name('notes.amend');
    Route::post('/notes/{note}/review', [Clinic\ConsultationController::class, 'reviewNote'])->middleware('can:visits.review')->name('notes.review');
    Route::delete('/visit-diagnoses/{visitDiagnosis}', [Clinic\ConsultationController::class, 'destroyDiagnosis'])->middleware('can:visits.consult')->name('visits.diagnoses.destroy');
    Route::post('/followups/{visit}/done', [Clinic\VisitController::class, 'followUpDone'])->middleware('can:visits.view')->name('followups.done');

    Route::middleware('can:visits.outcome')->group(function () {
        Route::get('/excuse-slips', [Clinic\ExcuseSlipController::class, 'index'])->name('excuse-slips.index');
        Route::get('/excuse-slips/{slip}/print', [Clinic\ExcuseSlipController::class, 'print'])->name('excuse-slips.print');
        Route::delete('/excuse-slips/{slip}', [Clinic\ExcuseSlipController::class, 'destroy'])->name('excuse-slips.destroy');
    });
    Route::middleware('can:incidents.manage')->prefix('incidents')->name('incidents.')->group(function () {
        Route::get('/', [Clinic\IncidentController::class, 'index'])->name('index');
        Route::get('create', [Clinic\IncidentController::class, 'create'])->name('create');
        Route::post('/', [Clinic\IncidentController::class, 'store'])->name('store');
        Route::get('{incident}', [Clinic\IncidentController::class, 'show'])->name('show');
        Route::get('{incident}/print', [Clinic\IncidentController::class, 'print'])->name('print');
    });
    Route::middleware('can:contacts.manage')->group(function () {
        Route::get('/contacts', [Clinic\ContactController::class, 'index'])->name('contacts.index');
        Route::post('/contacts', [Clinic\ContactController::class, 'storeStandalone'])->name('contacts.store');
    });

    /* ------------------------------------------------------------- pharmacy */
    Route::prefix('prescriptions')->name('prescriptions.')->group(function () {
        Route::get('/', [Pharmacy\PrescriptionController::class, 'index'])->middleware('can:pharmacy.dispense')->name('index');
        Route::post('check', [Pharmacy\PrescriptionController::class, 'check'])->middleware('can:prescriptions.create')->name('check');
        Route::post('/', [Pharmacy\PrescriptionController::class, 'store'])->middleware('can:prescriptions.create')->name('store');
        Route::get('{prescription}', [Pharmacy\PrescriptionController::class, 'show'])->name('show');
        Route::post('{prescription}/dispense', [Pharmacy\PrescriptionController::class, 'dispense'])->middleware('can:pharmacy.dispense')->name('dispense');
        Route::post('{prescription}/cancel', [Pharmacy\PrescriptionController::class, 'cancel'])->name('cancel');
        Route::get('{prescription}/print', [Pharmacy\PrescriptionController::class, 'print'])->name('print');
        Route::get('items/{prescriptionItem}/label', [Pharmacy\PrescriptionController::class, 'label'])->name('label');
    });

    Route::middleware('can:pharmacy.view')->group(function () {
        Route::get('/pharmacy/items', [Pharmacy\ItemController::class, 'index'])->name('items.index');
        Route::get('/pharmacy/items/create', [Pharmacy\ItemController::class, 'create'])->middleware('can:pharmacy.catalogue')->name('items.create');
        Route::post('/pharmacy/items', [Pharmacy\ItemController::class, 'store'])->middleware('can:pharmacy.catalogue')->name('items.store');
        Route::get('/pharmacy/items/{item}', [Pharmacy\ItemController::class, 'show'])->name('items.show');
        Route::get('/pharmacy/items/{item}/edit', [Pharmacy\ItemController::class, 'edit'])->middleware('can:pharmacy.catalogue')->name('items.edit');
        Route::put('/pharmacy/items/{item}', [Pharmacy\ItemController::class, 'update'])->middleware('can:pharmacy.catalogue')->name('items.update');
        Route::delete('/pharmacy/items/{item}', [Pharmacy\ItemController::class, 'destroy'])->middleware('can:pharmacy.catalogue')->name('items.destroy');

        Route::get('/pharmacy/batches', [Pharmacy\BatchController::class, 'index'])->name('batches.index');
        Route::post('/pharmacy/batches/{batch}/adjust', [Pharmacy\BatchController::class, 'adjust'])->middleware('can:pharmacy.adjust')->name('batches.adjust');
        Route::post('/pharmacy/batches/{batch}/quarantine', [Pharmacy\BatchController::class, 'quarantine'])->middleware('can:pharmacy.adjust')->name('batches.quarantine');
        Route::post('/pharmacy/batches/write-off-expired', [Pharmacy\BatchController::class, 'writeOffExpired'])->middleware('can:pharmacy.adjust')->name('batches.write-off');
        Route::get('/pharmacy/movements', [Pharmacy\BatchController::class, 'movements'])->name('movements.index');
        Route::get('/pharmacy/receipts', [Pharmacy\ReceiptController::class, 'index'])->name('receipts.index');
        Route::get('/pharmacy/receipts/{receipt}', [Pharmacy\ReceiptController::class, 'show'])->name('receipts.show');
    });
    Route::get('/pharmacy/receive', [Pharmacy\ReceiptController::class, 'create'])->middleware('can:pharmacy.receive')->name('receipts.create');
    Route::post('/pharmacy/receive', [Pharmacy\ReceiptController::class, 'store'])->middleware('can:pharmacy.receive')->name('receipts.store');

    Route::middleware('can:pharmacy.stocktake')->prefix('pharmacy/stocktakes')->name('stocktakes.')->group(function () {
        Route::get('/', [Pharmacy\StocktakeController::class, 'index'])->name('index');
        Route::post('/', [Pharmacy\StocktakeController::class, 'store'])->name('store');
        Route::get('{stocktake}', [Pharmacy\StocktakeController::class, 'show'])->name('show');
        Route::put('{stocktake}', [Pharmacy\StocktakeController::class, 'update'])->name('update');
        Route::put('{stocktake}/finalise', [Pharmacy\StocktakeController::class, 'finalise'])->name('finalise');
    });

    Route::prefix('pharmacy/requisitions')->name('requisitions.')->group(function () {
        Route::get('/', [Pharmacy\RequisitionController::class, 'index'])->name('index');
        Route::get('create', [Pharmacy\RequisitionController::class, 'create'])->middleware('can:pharmacy.requisitions')->name('create');
        Route::post('/', [Pharmacy\RequisitionController::class, 'store'])->middleware('can:pharmacy.requisitions')->name('store');
        Route::get('{requisition}', [Pharmacy\RequisitionController::class, 'show'])->name('show');
        Route::post('{requisition}/submit', [Pharmacy\RequisitionController::class, 'submit'])->middleware('can:pharmacy.requisitions')->name('submit');
        Route::post('{requisition}/decide', [Pharmacy\RequisitionController::class, 'decide'])->middleware('can:pharmacy.approve')->name('decide');
        Route::post('{requisition}/progress', [Pharmacy\RequisitionController::class, 'progress'])->middleware('can:pharmacy.requisitions')->name('progress');
    });

    Route::middleware('can:pharmacy.suppliers')->group(function () {
        Route::get('/pharmacy/suppliers', [Pharmacy\SupplierController::class, 'index'])->name('suppliers.index');
        Route::post('/pharmacy/suppliers', [Pharmacy\SupplierController::class, 'store'])->name('suppliers.store');
        Route::get('/pharmacy/suppliers/{supplier}', [Pharmacy\SupplierController::class, 'show'])->name('suppliers.show');
        Route::put('/pharmacy/suppliers/{supplier}', [Pharmacy\SupplierController::class, 'update'])->name('suppliers.update');
        Route::delete('/pharmacy/suppliers/{supplier}', [Pharmacy\SupplierController::class, 'destroy'])->name('suppliers.destroy');
    });
    Route::middleware('can:pharmacy.catalogue')->prefix('pharmacy/dosing')->name('dosing.')->group(function () {
        Route::get('/', [Pharmacy\DosingTemplateController::class, 'index'])->name('index');
        Route::post('/', [Pharmacy\DosingTemplateController::class, 'store'])->name('store');
        Route::put('{template}', [Pharmacy\DosingTemplateController::class, 'update'])->name('update');
        Route::delete('{template}', [Pharmacy\DosingTemplateController::class, 'destroy'])->name('destroy');
    });

    Route::middleware('can:medication.administer')->group(function () {
        Route::get('/medication/round', [Pharmacy\MedicationController::class, 'round'])->name('medication.round');
        Route::post('/medication/doses/{dose}', [Pharmacy\MedicationController::class, 'record'])->name('medication.record');
        Route::post('/medication/schedules', [Pharmacy\MedicationController::class, 'storeSchedule'])->name('medication.schedules.store');
        Route::post('/medication/schedules/{schedule}/stop', [Pharmacy\MedicationController::class, 'stopSchedule'])->name('medication.schedules.stop');
        Route::get('/medication/home-medicines', [Pharmacy\HomeMedicineController::class, 'index'])->name('home-medicines.index');
        Route::post('/medication/home-medicines', [Pharmacy\HomeMedicineController::class, 'store'])->name('home-medicines.store');
        Route::put('/medication/home-medicines/{homeMedicine}', [Pharmacy\HomeMedicineController::class, 'update'])->name('home-medicines.update');
    });

    /* ----------------------------------------------------- sick bay & referrals */
    Route::get('/sickbay/status', [SickBay\SickBayController::class, 'status'])->middleware('can:sickbay.status')->name('sickbay.status');
    Route::middleware('can:sickbay.manage')->prefix('sickbay')->name('sickbay.')->group(function () {
        Route::get('/', [SickBay\SickBayController::class, 'index'])->name('index');
        Route::get('fragment', [SickBay\SickBayController::class, 'fragment'])->name('fragment');
        Route::get('admissions', [SickBay\SickBayController::class, 'admissions'])->name('admissions');
        Route::get('admit', [SickBay\SickBayController::class, 'create'])->name('admit');
        Route::post('/', [SickBay\SickBayController::class, 'store'])->name('store');
        Route::get('admissions/{admission}', [SickBay\SickBayController::class, 'show'])->name('show');
        Route::post('admissions/{admission}/observations', [SickBay\SickBayController::class, 'observe'])->name('observe');
        Route::post('admissions/{admission}/move', [SickBay\SickBayController::class, 'move'])->name('move');
        Route::post('admissions/{admission}/discharge', [SickBay\SickBayController::class, 'discharge'])->name('discharge');
    });
    Route::middleware('can:sickbay.manage')->prefix('handovers')->name('handovers.')->group(function () {
        Route::get('/', [SickBay\HandoverController::class, 'index'])->name('index');
        Route::post('/', [SickBay\HandoverController::class, 'store'])->name('store');
        Route::post('{handover}/acknowledge', [SickBay\HandoverController::class, 'acknowledge'])->name('acknowledge');
    });

    Route::middleware('can:referrals.view')->group(function () {
        Route::get('/referrals', [Referral\ReferralController::class, 'index'])->name('referrals.index');
        Route::get('/referrals/{referral}', [Referral\ReferralController::class, 'show'])->whereNumber('referral')->name('referrals.show');
        Route::get('/referrals/{referral}/letter', [Referral\ReferralController::class, 'letter'])->whereNumber('referral')->name('referrals.letter');
        Route::get('/hospitals', [Referral\HospitalController::class, 'index'])->name('hospitals.index');
    });
    Route::middleware('can:referrals.manage')->group(function () {
        Route::get('/referrals/create', [Referral\ReferralController::class, 'create'])->name('referrals.create');
        Route::post('/referrals', [Referral\ReferralController::class, 'store'])->name('referrals.store');
        Route::put('/referrals/{referral}', [Referral\ReferralController::class, 'update'])->name('referrals.update');
        Route::post('/hospitals', [Referral\HospitalController::class, 'store'])->name('hospitals.store');
        Route::put('/hospitals/{hospital}', [Referral\HospitalController::class, 'update'])->name('hospitals.update');
        Route::delete('/hospitals/{hospital}', [Referral\HospitalController::class, 'destroy'])->name('hospitals.destroy');
    });

    /* ------------------------------------------------------------- emergency */
    Route::get('/emergency/protocols', [Emergency\ProtocolController::class, 'index'])->middleware('can:protocols.view')->name('protocols.index');
    Route::get('/emergency/protocols/{protocol}', [Emergency\ProtocolController::class, 'show'])->middleware('can:protocols.view')->name('protocols.show');
    Route::middleware('can:emergencies.manage')->prefix('emergency')->group(function () {
        Route::get('records', [Emergency\EmergencyController::class, 'index'])->name('emergencies.index');
        Route::get('records/create', [Emergency\EmergencyController::class, 'create'])->name('emergencies.create');
        Route::post('records', [Emergency\EmergencyController::class, 'store'])->name('emergencies.store');
        Route::get('records/patient/{patient}', [Emergency\EmergencyController::class, 'patientCard'])->name('emergencies.patient');
        Route::get('records/{emergency}', [Emergency\EmergencyController::class, 'show'])->name('emergencies.show');
        Route::put('records/{emergency}', [Emergency\EmergencyController::class, 'update'])->name('emergencies.update');
        Route::get('kits', [Emergency\KitController::class, 'index'])->name('kits.index');
        Route::post('kits', [Emergency\KitController::class, 'store'])->name('kits.store');
        Route::get('kits/{kit}', [Emergency\KitController::class, 'show'])->name('kits.show');
        Route::put('kits/{kit}', [Emergency\KitController::class, 'update'])->name('kits.update');
        Route::post('kits/{kit}/restock', [Emergency\KitController::class, 'restock'])->name('kits.restock');
    });

    /* --------------------------------------------------------- immunisations */
    Route::middleware('can:immunisations.view')->prefix('immunisations')->group(function () {
        Route::get('/', [Immunisation\ImmunisationController::class, 'index'])->name('immunisations.index');
        Route::get('due', [Immunisation\ImmunisationController::class, 'due'])->name('immunisations.due');
        Route::get('campaigns', [Immunisation\CampaignController::class, 'index'])->name('campaigns.index');
        Route::get('campaigns/{campaign}', [Immunisation\CampaignController::class, 'show'])->name('campaigns.show');
    });
    Route::middleware('can:immunisations.manage')->prefix('immunisations')->group(function () {
        Route::get('create', [Immunisation\ImmunisationController::class, 'create'])->name('immunisations.create');
        Route::post('/', [Immunisation\ImmunisationController::class, 'store'])->name('immunisations.store');
        Route::delete('{immunisation}', [Immunisation\ImmunisationController::class, 'destroy'])->name('immunisations.destroy');
        Route::post('campaigns', [Immunisation\CampaignController::class, 'store'])->name('campaigns.store');
        Route::put('campaigns/{campaign}', [Immunisation\CampaignController::class, 'update'])->name('campaigns.update');
        Route::post('campaigns/{campaign}/record', [Immunisation\CampaignController::class, 'record'])->name('campaigns.record');
    });

    /* --------------------------------------------------------------- reports */
    Route::middleware('can:reports.view')->prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('{report}', [ReportController::class, 'show'])->name('show');
        Route::get('{report}/export/{format}', [ReportController::class, 'export'])->whereIn('format', ['pdf', 'xlsx'])->middleware('can:reports.export')->name('export');
    });

    Route::get('/notices', [NoticeController::class, 'index'])->middleware('can:notices.view')->name('notices.index');

    /* --------------------------------------------------------- administration */
    Route::middleware('can:users.manage')->prefix('admin/users')->name('users.')->group(function () {
        Route::get('/', [Admin\UserController::class, 'index'])->name('index');
        Route::get('create', [Admin\UserController::class, 'create'])->name('create');
        Route::post('/', [Admin\UserController::class, 'store'])->name('store');
        Route::get('{user}/edit', [Admin\UserController::class, 'edit'])->name('edit');
        Route::put('{user}', [Admin\UserController::class, 'update'])->name('update');
        Route::post('{user}/suspend', [Admin\UserController::class, 'suspend'])->name('suspend');
        Route::post('{user}/activate', [Admin\UserController::class, 'activate'])->name('activate');
        Route::post('{user}/unlock', [Admin\UserController::class, 'unlock'])->name('unlock');
        Route::post('{user}/reset-password', [Admin\UserController::class, 'resetPassword'])->name('reset-password');
    });
    Route::middleware('can:roles.manage')->prefix('admin/roles')->name('roles.')->group(function () {
        Route::get('/', [Admin\RoleController::class, 'index'])->name('index');
        Route::get('{role}/edit', [Admin\RoleController::class, 'edit'])->name('edit');
        Route::put('{role}', [Admin\RoleController::class, 'update'])->name('update');
    });
    Route::middleware('can:settings.manage')->prefix('admin/settings')->name('settings.')->group(function () {
        Route::get('/', [Admin\SettingsController::class, 'index'])->name('index');
        Route::put('school', [Admin\SettingsController::class, 'school'])->name('school');
        Route::put('clinic', [Admin\SettingsController::class, 'clinic'])->name('clinic');
        Route::put('ranges', [Admin\SettingsController::class, 'ranges'])->name('ranges');
        Route::post('wards', [Admin\SettingsController::class, 'storeWard'])->name('wards.store');
        Route::delete('wards/{ward}', [Admin\SettingsController::class, 'destroyWard'])->name('wards.destroy');
        Route::post('wards/{ward}/beds', [Admin\SettingsController::class, 'storeBed'])->name('beds.store');
        Route::delete('beds/{bed}', [Admin\SettingsController::class, 'destroyBed'])->name('beds.destroy');
    });
    Route::middleware('can:master.manage')->prefix('admin/master')->name('master.')->group(function () {
        Route::get('/', [Admin\MasterController::class, 'index'])->name('index');
        Route::get('{resource}', [Admin\MasterController::class, 'list'])->name('list');
        Route::post('{resource}/bulk', [Admin\MasterController::class, 'bulk'])->name('bulk');
        Route::post('{resource}', [Admin\MasterController::class, 'store'])->name('store');
        Route::put('{resource}/{id}', [Admin\MasterController::class, 'update'])->name('update');
        Route::delete('{resource}/{id}', [Admin\MasterController::class, 'destroy'])->name('destroy');
    });
    Route::middleware('can:settings.manage')->group(function () {
        Route::get('/admin/roster', [Admin\RosterController::class, 'index'])->name('roster.index');
        Route::post('/admin/roster', [Admin\RosterController::class, 'store'])->name('roster.store');
        Route::delete('/admin/roster/{duty}', [Admin\RosterController::class, 'destroy'])->name('roster.destroy');
    });
    Route::get('/admin/audit', [Admin\AuditController::class, 'index'])->middleware('can:audit.view')->name('audit.index');
    Route::middleware('can:audit.view')->prefix('admin/documents')->name('verifications.')->group(function () {
        Route::get('/', [Admin\VerificationController::class, 'index'])->name('index');
        Route::post('{verification}/revoke', [Admin\VerificationController::class, 'revoke'])->name('revoke');
        Route::post('{verification}/restore', [Admin\VerificationController::class, 'restore'])->name('restore');
    });
    Route::middleware('can:backups.manage')->prefix('admin/backups')->name('backups.')->group(function () {
        Route::get('/', [Admin\BackupController::class, 'index'])->name('index');
        Route::post('/', [Admin\BackupController::class, 'store'])->name('store');
        Route::get('{backup}/download', [Admin\BackupController::class, 'download'])->name('download');
        Route::post('{backup}/restore', [Admin\BackupController::class, 'restore'])->name('restore');
        Route::delete('{backup}', [Admin\BackupController::class, 'destroy'])->name('destroy');
    });
    Route::middleware('can:privacy.manage')->prefix('admin/privacy')->name('privacy.')->group(function () {
        Route::get('/', [Admin\PrivacyController::class, 'index'])->name('index');
        Route::put('restricted/{user}', [Admin\PrivacyController::class, 'updateAccess'])->name('access');
        Route::put('notice', [Admin\PrivacyController::class, 'updateNotice'])->name('notice');
    });
});
