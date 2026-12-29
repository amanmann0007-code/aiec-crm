<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DiscountCodeAdminController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\EarningsController;
use App\Http\Controllers\GoogleChatSettingsController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PublicCustomerEntryController;
use App\Http\Controllers\QualificationAdminController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\StudentAuthController;
use App\Http\Controllers\StudentPortalController;
use App\Http\Controllers\UserAdminController;
use App\Http\Controllers\UserFileController;
use App\Http\Controllers\UserMentionController;
use App\Http\Controllers\MyProfileController;
use App\Http\Controllers\WebCustomerFeeController;
use App\Http\Controllers\WebCustomerEntryController;
use App\Http\Controllers\WebCustomerController;
use App\Http\Controllers\WebCustomerCollaborationController;
use App\Http\Controllers\WebDocumentController;
use App\Http\Controllers\WebFollowUpController;
use App\Http\Controllers\WebRemarkController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'home']);
Route::get('/customer-entry', [PublicCustomerEntryController::class, 'create'])->name('public.customer-entry.create');
Route::post('/customer-entry', [PublicCustomerEntryController::class, 'store'])->name('public.customer-entry.store');
Route::get('/customer-entry/thanks', [PublicCustomerEntryController::class, 'thanks'])->name('public.customer-entry.thanks');
Route::get('/verify/{certificateNumber}', [CertificateController::class, 'verify'])->name('certificates.verify');
Route::get('/certificate/{certificateNumber}', [CertificateController::class, 'show'])->name('certificates.show');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

// Student portal uses its own guard backed by customer records.
Route::get('/student/login', [StudentAuthController::class, 'showLogin'])->name('student.login');
Route::post('/student/login', [StudentAuthController::class, 'login'])->name('student.login.submit')->middleware('throttle:6,1');

Route::middleware('auth:student')->prefix('student')->name('student.')->group(function () {
    Route::get('/dashboard', [StudentPortalController::class, 'index'])->name('dashboard')->middleware('student.changed');
    Route::get('/password', [StudentPortalController::class, 'showPassword'])->name('password.edit');
    Route::post('/password', [StudentPortalController::class, 'updatePassword'])->name('password.update');
    Route::post('/logout', [StudentAuthController::class, 'logout'])->name('logout');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/my-profile', [MyProfileController::class, 'show'])->name('my-profile');
    Route::get('/my-profile/letters/{letter}', [MyProfileController::class, 'showLetter'])->name('my-profile.letters.show');
    Route::get('/my-profile/documents/{document}', [MyProfileController::class, 'showDocument'])->name('my-profile.documents.show');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
    Route::get('/earnings', [EarningsController::class, 'index'])->name('earnings.index')->middleware('role:admin,director');
    Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
    Route::get('/expenses/{expense}/attachment', [ExpenseController::class, 'attachment'])->name('expenses.attachment');

    Route::get('/search/customers', [SearchController::class, 'customers'])->name('search.customers');
    Route::get('/users/mention-search', [UserMentionController::class, 'search'])->name('users.mention-search');
    Route::get('/users', [UserAdminController::class, 'index'])->name('users.index')->middleware('role:admin,director');
    Route::post('/users', [UserAdminController::class, 'store'])->name('users.store')->middleware('role:admin,director');
    Route::get('/users/{user}/edit', [UserAdminController::class, 'edit'])->name('users.edit')->middleware('role:admin,director');
    Route::put('/users/{user}', [UserAdminController::class, 'update'])->name('users.update')->middleware('role:admin,director');
    Route::put('/users/{user}/password', [UserAdminController::class, 'updatePassword'])->name('users.password')->middleware('role:admin,director');
    Route::middleware('role:admin,director')->group(function () {
        Route::get('/users/{user}/file', [UserFileController::class, 'show'])->name('users.file');
        Route::put('/users/{user}/employment', [UserFileController::class, 'updateEmployment'])->name('users.employment.update');
        Route::post('/users/{user}/documents', [UserFileController::class, 'uploadDocuments'])->name('users.documents.store');
        Route::get('/user-documents/{document}', [UserFileController::class, 'showDocument'])->name('user-documents.show');
        Route::delete('/user-documents/{document}', [UserFileController::class, 'destroyDocument'])->name('user-documents.destroy');
        Route::post('/users/{user}/offer-letter', [UserFileController::class, 'generateOfferLetter'])->name('users.offer-letter.generate');
        Route::post('/users/{user}/experience-certificate', [UserFileController::class, 'generateExperienceCertificate'])->name('users.experience-certificate.generate');
        Route::get('/user-letters/{letter}', [UserFileController::class, 'showLetter'])->name('user-letters.show');
    });
    Route::get('/discount-codes', [DiscountCodeAdminController::class, 'index'])->name('discount-codes.index')->middleware('role:admin');
    Route::post('/discount-codes', [DiscountCodeAdminController::class, 'store'])->name('discount-codes.store')->middleware('role:admin');
    Route::delete('/discount-codes/{discountCode}', [DiscountCodeAdminController::class, 'destroy'])->name('discount-codes.destroy')->middleware('role:admin');
    Route::get('/qualifications', [QualificationAdminController::class, 'index'])->name('qualifications.index')->middleware('role:admin');
    Route::post('/qualifications', [QualificationAdminController::class, 'store'])->name('qualifications.store')->middleware('role:admin');
    Route::delete('/qualifications/{qualification}', [QualificationAdminController::class, 'destroy'])->name('qualifications.destroy')->middleware('role:admin');
    Route::get('/google-chat-settings', [GoogleChatSettingsController::class, 'edit'])->name('google-chat-settings.edit')->middleware('role:admin');
    Route::put('/google-chat-settings', [GoogleChatSettingsController::class, 'update'])->name('google-chat-settings.update')->middleware('role:admin');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::match(['post', 'patch'], '/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    Route::get('/visiting-clients', [WebCustomerController::class, 'visitingClients'])
        ->name('visiting-clients.index')
        ->middleware('role:receptionist,telecaller');
    Route::get('/tab-entries', [WebCustomerEntryController::class, 'index'])
        ->name('tab-entries.index')
        ->middleware('role:receptionist');
    Route::get('/new-cases', [WebCustomerController::class, 'newCases'])->name('new-cases.index');
    Route::get('/customers', [WebCustomerController::class, 'index'])->name('customers.index');
    Route::get('/customers/create', [WebCustomerController::class, 'create'])
        ->name('customers.create')
        ->middleware('role:admin,receptionist,director,agent');
    Route::post('/customers', [WebCustomerController::class, 'store'])
        ->name('customers.store')
        ->middleware('role:admin,receptionist,director,agent');
    Route::get('/customers/{customer}/edit', [WebCustomerController::class, 'edit'])
        ->name('customers.edit')
        ->middleware('role:admin,counselor,director,agent');
    Route::put('/customers/{customer}', [WebCustomerController::class, 'update'])
        ->name('customers.update')
        ->middleware('role:admin,counselor,director,agent');
    Route::get('/customers/leads/create', [WebCustomerController::class, 'createTelecaller'])
        ->name('customers.create-telecaller')
        ->middleware('role:telecaller');
    Route::post('/customers/leads', [WebCustomerController::class, 'storeTelecaller'])
        ->name('customers.store-telecaller')
        ->middleware('role:telecaller');
    Route::get('/customers/{customer}', [WebCustomerController::class, 'show'])->name('customers.show');
    Route::post('/customers/{customer}/collaborations', [WebCustomerCollaborationController::class, 'store'])
        ->name('customers.collaborations.store')
        ->middleware('role:agent');

    Route::post('/customers/{customer}/remarks', [WebRemarkController::class, 'store'])->name('customers.remarks.store');
    Route::post('/customers/{customer}/reminders', [WebRemarkController::class, 'storeReminder'])->name('customers.reminders.store');
    Route::post('/customers/{customer}/fees', [WebCustomerFeeController::class, 'store'])->name('customers.fees.store');
    Route::get('/customers/{customer}/fees/receipt', [WebCustomerFeeController::class, 'receipt'])->name('customers.fees.receipt');
    Route::post('/customers/{customer}/course-dates', [WebCustomerController::class, 'updateCourseDates'])
        ->name('customers.course-dates.update')
        ->middleware('role:admin,counselor,director,agent');
    Route::post('/customers/{customer}/agent-commercial', [WebCustomerController::class, 'updateAgentCommercial'])
        ->name('customers.agent-commercial.update')
        ->middleware('role:admin,director,agent');
    Route::get('/customers/{customer}/agent-commercial/quotation', [WebCustomerController::class, 'showAgentCommercialQuotation'])
        ->name('customers.agent-commercial.quotation')
        ->middleware('role:admin,director,agent');
    Route::post('/customers/{customer}/documents', [WebDocumentController::class, 'store'])->name('customers.documents.store');
    Route::post('/customers/{customer}/identity-proof', [WebDocumentController::class, 'storeIdentity'])->name('customers.identity.store');
    Route::get('/documents/{document}', [WebDocumentController::class, 'show'])->name('documents.show');
    Route::delete('/documents/{document}', [WebDocumentController::class, 'destroy'])->name('documents.destroy');

    Route::get('/follow-ups', [WebFollowUpController::class, 'index'])->name('follow-ups.index');
});
