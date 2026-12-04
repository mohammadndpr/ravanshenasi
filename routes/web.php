<?php

use App\Http\Controllers\AdminPsychologistReviewController;
use App\Http\Controllers\AdminClinicalAssignmentController;
use App\Http\Controllers\AdminAppointmentChangeRequestController;
use App\Http\Controllers\ClinicalCaseController;
use App\Http\Controllers\ClientClinicalConsentController;
use App\Http\Controllers\ReferralController;
use App\Http\Controllers\AdminAssessmentController;
use App\Http\Controllers\AssessmentController;
use App\Http\Controllers\SensitiveReauthenticationController;
use App\Http\Middleware\EnsureSensitiveReauthentication;
use App\Http\Controllers\UserNotificationController;
use App\Http\Controllers\NotificationPreferenceController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AppointmentHoldController;
use App\Http\Controllers\AvailabilityExceptionController;
use App\Http\Controllers\AppointmentChangeRequestController;
use App\Http\Controllers\AppointmentMeetingController;
use App\Http\Controllers\PsychologistApplicationController;
use App\Http\Controllers\PsychologistAvailabilityController;
use App\Http\Controllers\PsychologistDirectoryController;
use App\Http\Controllers\PsychologistClientController;
use App\Http\Controllers\PsychologistCalendarController;
use App\Http\Controllers\PsychologistProfileController;
use App\Http\Controllers\AdminBiographyReviewController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');
Route::get('/psychologists', [PsychologistDirectoryController::class, 'index'])->name('psychologists.index');
Route::get('/psychologist/apply', [PsychologistApplicationController::class, 'create'])->name('psychologist.apply');
Route::post('/psychologist/apply', [PsychologistApplicationController::class, 'store'])->name('psychologist.apply.store');

Route::middleware(['auth', \App\Http\Middleware\EnsureMfaVerified::class])->group(function (): void {
    Route::get('/admin/biography-reviews', [AdminBiographyReviewController::class, 'index'])->name('admin.biography-reviews.index');
    Route::patch('/admin/biography-reviews/{profile}', [AdminBiographyReviewController::class, 'review'])->name('admin.biography-reviews.review');
    Route::get('/psychologist/profile-settings', [PsychologistProfileController::class, 'show'])->name('psychologist.profile-settings');
    Route::patch('/psychologist/profile-settings/accepting', [PsychologistProfileController::class, 'accepting'])->name('psychologist.profile-settings.accepting');
    Route::patch('/psychologist/profile-settings/session-gap', [PsychologistProfileController::class, 'sessionGap'])->name('psychologist.profile-settings.session-gap');
    Route::post('/psychologist/profile-settings/biography', [PsychologistProfileController::class, 'requestBiography'])->name('psychologist.profile-settings.biography');
    Route::get('/admin/assessments', [AdminAssessmentController::class, 'index'])->name('admin.assessments.index');
    Route::post('/admin/assessments/templates', [AdminAssessmentController::class, 'storeTemplate'])->name('admin.assessments.templates.store');
    Route::post('/admin/assessments/assignments', [AdminAssessmentController::class, 'assign'])->name('admin.assessments.assign');
    Route::get('/client/assessments', [AssessmentController::class, 'clientIndex'])->name('client.assessments.index');
    Route::post('/client/assessments/{assessment}', [AssessmentController::class, 'respond'])->name('client.assessments.respond');
    Route::get('/psychologist/assessments', [AssessmentController::class, 'counselorIndex'])->name('psychologist.assessments.index');
    Route::get('/psychologist/assessments/{assessment}', [AssessmentController::class, 'show'])->middleware(EnsureSensitiveReauthentication::class)->name('psychologist.assessments.show');
    Route::get('/notifications/preferences', [NotificationPreferenceController::class, 'show'])->name('notifications.preferences');
    Route::post('/notifications/preferences', [NotificationPreferenceController::class, 'update'])->name('notifications.preferences.update');
    Route::get('/notifications', [UserNotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/read', [UserNotificationController::class, 'read'])->name('notifications.read');
    Route::get('/psychologists/{psychologist}/appointments/create', [AppointmentController::class, 'create'])->name('appointments.create');
    Route::post('/psychologists/{psychologist}/appointments', [AppointmentController::class, 'store'])->middleware('throttle:10,1')->name('appointments.store');
    Route::post('/appointments/{appointment}/release-hold', [AppointmentHoldController::class, 'release'])->name('appointments.hold.release');
    Route::post('/appointments/{appointment}/change-requests', [AppointmentChangeRequestController::class, 'store'])->name('appointments.change-requests.store');
    Route::get('/appointments/{appointment}', [AppointmentController::class, 'show'])->name('appointments.show');
    Route::get('/appointments', [AppointmentController::class, 'index'])->middleware(\App\Http\Middleware\EnsureNoteFilterReauthentication::class)->name('appointments.index');
    Route::get('/appointments/{appointment}/meeting', [AppointmentMeetingController::class, 'show'])->name('appointments.meeting');
    Route::post('/appointments/{appointment}/meeting/consent', [AppointmentMeetingController::class, 'consent'])->name('appointments.meeting.consent');
    Route::post('/appointments/{appointment}/meeting/join', [AppointmentMeetingController::class, 'join'])->name('appointments.meeting.join');
    Route::post('/appointments/{appointment}/meeting/report', [AppointmentMeetingController::class, 'report'])->name('appointments.meeting.report');
    Route::post('/psychologist/cases/{case}/referrals', [ReferralController::class, 'store'])->middleware(EnsureSensitiveReauthentication::class)->name('psychologist.referrals.store');
    Route::get('/psychologist/referrals', [ReferralController::class, 'incoming'])->name('psychologist.referrals.index');
    Route::post('/psychologist/referrals/{referral}', [ReferralController::class, 'respond'])->name('psychologist.referrals.respond');
    Route::get('/client/clinical-consents', [ClientClinicalConsentController::class, 'index'])->name('client.clinical-consents.index');
    Route::get('/client/clinical-consents/{case}/history', [ClientClinicalConsentController::class, 'history'])->name('client.clinical-consents.history');
    Route::post('/client/clinical-consents/{case}', [ClientClinicalConsentController::class, 'respond'])->name('client.clinical-consents.respond');
    Route::get('/client/referrals', [ReferralController::class, 'clientIndex'])->name('client.referrals.index');
    Route::post('/client/referrals/{referral}', [ReferralController::class, 'consent'])->name('client.referrals.consent');
    Route::get('/psychologist/cases/{case}', [ClinicalCaseController::class, 'show'])->middleware(EnsureSensitiveReauthentication::class)->name('psychologist.cases.show');
    Route::post('/psychologist/cases/{case}/notes', [ClinicalCaseController::class, 'storeNote'])->middleware(EnsureSensitiveReauthentication::class)->name('psychologist.cases.notes.store');
    Route::get('/admin/appointment-change-requests', [AdminAppointmentChangeRequestController::class, 'index'])->name('admin.appointment-change-requests.index');
    Route::patch('/admin/appointment-change-requests/{changeRequest}', [AdminAppointmentChangeRequestController::class, 'update'])->name('admin.appointment-change-requests.update');
    Route::get('/admin/clinical-assignments', [AdminClinicalAssignmentController::class, 'index'])->name('admin.clinical-assignments.index');
    Route::post('/admin/clinical-cases/{case}/close', [AdminClinicalAssignmentController::class, 'close'])->name('admin.clinical-assignments.close');
    Route::post('/admin/clinical-assignments/{appointment}', [AdminClinicalAssignmentController::class, 'store'])->name('admin.clinical-assignments.store');
    Route::get('/psychologist/appointment-lookup/{action}', function (\Illuminate\Http\Request $request, string $action) {
        abort_unless($request->user()->is_active && $request->user()->isPsychologist(), 403);
        abort_unless(in_array($action, ['cancel', 'change'], true), 404);
        return view('psychologists.appointment-lookup', ['action' => $action]);
    })->name('psychologist.appointment-lookup');
    Route::get('/psychologist/appointment-intake', function (\Illuminate\Http\Request $request) {
        abort_unless($request->user()->is_active && $request->user()->isPsychologist(), 403);
        return view('psychologists.appointment-intake');
    })->name('psychologist.appointment-intake');
    Route::get('/psychologist/case-intake', function (\Illuminate\Http\Request $request) {
        abort_unless($request->user()->is_active && $request->user()->isPsychologist(), 403);
        return view('psychologists.case-intake');
    })->name('psychologist.case-intake');
    Route::get('/psychologist/credit-lookup', function (\Illuminate\Http\Request $request) {
        abort_unless($request->user()->is_active && $request->user()->isPsychologist(), 403);
        return view('psychologists.credit-lookup');
    })->name('psychologist.credit-lookup');
    Route::get('/psychologist/manual-call', function (\Illuminate\Http\Request $request) {
        abort_unless($request->user()->is_active && $request->user()->isPsychologist(), 403);
        return view('psychologists.manual-call');
    })->name('psychologist.manual-call');
    Route::get('/psychologist/invoices', function (\Illuminate\Http\Request $request) {
        abort_unless($request->user()->is_active && $request->user()->isPsychologist(), 403);
        return view('psychologists.invoices');
    })->name('psychologist.invoices');
    Route::get('/psychologist/calendar', [PsychologistCalendarController::class, 'index'])->name('psychologist.calendar');
    Route::get('/psychologist/reauthenticate', [SensitiveReauthenticationController::class, 'show'])->name('psychologist.reauthenticate');
    Route::post('/psychologist/reauthenticate', [SensitiveReauthenticationController::class, 'confirm'])->middleware('throttle:10,1')->name('psychologist.reauthenticate.confirm');
    Route::get('/psychologist/clients', [PsychologistClientController::class, 'index'])->name('psychologist.clients.index');
    Route::post('/psychologist/availability/exceptions', [AvailabilityExceptionController::class, 'store'])->name('psychologist.availability.exceptions.store');
    Route::delete('/psychologist/availability/exceptions/{exception}', [AvailabilityExceptionController::class, 'destroy'])->name('psychologist.availability.exceptions.destroy');
    Route::get('/psychologist/availability', [PsychologistAvailabilityController::class, 'index'])->name('psychologist.availability.index');
    Route::post('/psychologist/availability', [PsychologistAvailabilityController::class, 'store'])->name('psychologist.availability.store');
    Route::delete('/psychologist/availability/{availability}', [PsychologistAvailabilityController::class, 'destroy'])->name('psychologist.availability.destroy');
    Route::get('/admin/psychologist-applications', [AdminPsychologistReviewController::class, 'index'])->name('admin.psychologist-applications.index');
    Route::patch('/admin/psychologist-applications/{profile}', [AdminPsychologistReviewController::class, 'update'])->name('admin.psychologist-applications.update');
});
