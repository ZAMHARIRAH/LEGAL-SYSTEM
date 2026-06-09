<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LegalFileController;
use App\Http\Controllers\Client\ClientDashboardController;
use App\Http\Controllers\Client\ClientRequestController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminMatterController;
use App\Http\Controllers\Admin\PublicHolidayController;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/login', fn() => redirect()->route('client.login'))->name('login');
Route::get('/admin/login', [AuthController::class, 'showAdminLogin'])->name('admin.login');
Route::get('/client/login', [AuthController::class, 'showClientLogin'])->name('client.login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/legal-files/{encoded}', [LegalFileController::class, 'show'])->name('legal.files.show');

Route::middleware('legal.role:client')->prefix('client')->name('client.')->group(function () {
    Route::get('/dashboard', [ClientDashboardController::class, 'index'])->name('dashboard');
    Route::get('/requests', [ClientRequestController::class, 'index'])->name('requests.index');
    Route::get('/requests/create', [ClientRequestController::class, 'create'])->name('requests.create');
    Route::post('/requests', [ClientRequestController::class, 'store'])->name('requests.store');
    Route::get('/requests/{legalRequest}', [ClientRequestController::class, 'show'])->name('requests.show');
    Route::post('/requests/{legalRequest}/info-requests/{infoRequest}/reply', [ClientRequestController::class, 'replyInfoRequest'])->name('requests.info.reply');
    Route::post('/requests/{legalRequest}/final-draft/approve', [ClientRequestController::class, 'approveFinalDraft'])->name('requests.final.approve');
    Route::post('/requests/{legalRequest}/final-draft/reject', [ClientRequestController::class, 'rejectFinalDraft'])->name('requests.final.reject');
    Route::post('/requests/{legalRequest}/duly-stamped', [ClientRequestController::class, 'uploadDulyStamped'])->name('requests.duly.upload');
});

Route::middleware('legal.role:admin')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/matters', [AdminMatterController::class, 'index'])->name('matters.index');
    Route::get('/matters/advisory/create', [AdminMatterController::class, 'createAdvisory'])->name('matters.advisory.create');
    Route::post('/matters/advisory', [AdminMatterController::class, 'storeAdvisory'])->name('matters.advisory.store');
    Route::get('/matters/dispute/create', [AdminMatterController::class, 'createDispute'])->name('matters.dispute.create');
    Route::post('/matters/dispute', [AdminMatterController::class, 'storeDispute'])->name('matters.dispute.store');
    Route::get('/matters/{legalRequest}', [AdminMatterController::class, 'show'])->name('matters.show');
    Route::get('/matters/{legalRequest}/print', [AdminMatterController::class, 'print'])->name('matters.print');
    Route::get('/matters/{legalRequest}/sla', [AdminMatterController::class, 'sla'])->name('matters.sla');
    Route::post('/matters/{legalRequest}/coo/approve', [AdminMatterController::class, 'cooApprove'])->name('matters.coo.approve');
    Route::post('/matters/{legalRequest}/coo/reject', [AdminMatterController::class, 'cooReject'])->name('matters.coo.reject');
    Route::post('/matters/{legalRequest}/clause-log', [AdminMatterController::class, 'storeClauseLog'])->name('matters.clause.store');
    Route::post('/matters/{legalRequest}/clause-autosave', [AdminMatterController::class, 'autosaveClause'])->name('matters.clause.autosave');
    Route::post('/matters/{legalRequest}/request-info', [AdminMatterController::class, 'requestClientInfo'])->name('matters.info.request');
    Route::post('/matters/{legalRequest}/proceed-clause', [AdminMatterController::class, 'proceedClause'])->name('matters.clause.proceed');
    Route::post('/matters/{legalRequest}/internal/approve', [AdminMatterController::class, 'internalApprove'])->name('matters.internal.approve');
    Route::post('/matters/{legalRequest}/internal/reject', [AdminMatterController::class, 'internalReject'])->name('matters.internal.reject');
    Route::post('/matters/{legalRequest}/final-draft', [AdminMatterController::class, 'uploadFinalDraft'])->name('matters.final.upload');
    Route::post('/matters/{legalRequest}/faircopy', [AdminMatterController::class, 'uploadFaircopy'])->name('matters.faircopy.upload');
    Route::post('/matters/{legalRequest}/complete-contract', [AdminMatterController::class, 'completeContract'])->name('matters.contract.complete');
    Route::post('/matters/{legalRequest}/advisory/category', [AdminMatterController::class, 'updateAdvisoryCategory'])->name('matters.advisory.category');
    Route::post('/matters/{legalRequest}/advisory/category/edit', [AdminMatterController::class, 'unlockAdvisoryCategory'])->name('matters.advisory.category.edit');
    Route::post('/matters/{legalRequest}/advisory/consultation', [AdminMatterController::class, 'updateAdvisoryConsultation'])->name('matters.advisory.consultation');
    Route::post('/matters/{legalRequest}/advisory/final', [AdminMatterController::class, 'uploadAdvisoryFinal'])->name('matters.advisory.final');
    Route::post('/matters/{legalRequest}/dispute/court-update', [AdminMatterController::class, 'updateDisputeCourt'])->name('matters.dispute.court.update');
    Route::post('/matters/{legalRequest}/dispute/close', [AdminMatterController::class, 'closeDispute'])->name('matters.dispute.close');
    Route::post('/matters/{legalRequest}/dispute/limitation', [AdminMatterController::class, 'updateDisputeLimitation'])->name('matters.dispute.limitation');
    Route::post('/matters/{legalRequest}/dispute/response', [AdminMatterController::class, 'uploadDisputeResponse'])->name('matters.dispute.response');
    Route::get('/obligations', [AdminMatterController::class, 'obligations'])->name('obligations.index');
    Route::get('/email-logs', [AdminMatterController::class, 'emailLogs'])->name('email.logs');
    Route::get('/settings/public-holidays', [PublicHolidayController::class, 'index'])->name('settings.public-holidays.index');
    Route::post('/settings/public-holidays', [PublicHolidayController::class, 'store'])->name('settings.public-holidays.store');
    Route::put('/settings/public-holidays/{publicHoliday}', [PublicHolidayController::class, 'update'])->name('settings.public-holidays.update');
    Route::delete('/settings/public-holidays/{publicHoliday}', [PublicHolidayController::class, 'destroy'])->name('settings.public-holidays.destroy');
});
