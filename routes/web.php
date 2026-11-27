<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{
    AuthController, DashboardController, ParentRequestController, EnquiryController, AdmissionController,
    StudentController, CourseController, BatchController, AttendanceController,
    FeeController, ExamController, LmsController, CertificateController,
    ExpenseController, ReportController, SettingsController, InstituteSignupController, BillingController, TenantExportController, PasswordResetController, SuperAdminSetupController
};
use App\Http\Controllers\ParentPortalController;
use App\Http\Controllers\LoginActivityController;

// Public Routes
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::get('/setup/super-admin', [SuperAdminSetupController::class, 'create'])->name('super-admin-setup');
Route::post('/setup/super-admin', [SuperAdminSetupController::class, 'store'])->middleware('throttle:3,1')->name('super-admin-setup.store');
Route::get('/quick-login/{type}', [AuthController::class, 'quickLogin'])->name('quick-login');
Route::get('/register-institute', [InstituteSignupController::class, 'create'])->name('institute-signup');
Route::post('/register-institute', [InstituteSignupController::class, 'store'])->middleware('throttle:5,1')->name('institute-signup.store');
Route::get('/forgot-password', [PasswordResetController::class, 'requestForm'])->name('password.request');
Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])->middleware('throttle:5,1')->name('password.email');
Route::get('/reset-password/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');
Route::get('/verify-certificate/{code}', [CertificateController::class, 'verify'])->name('certificates.verify');
Route::post('/billing/razorpay/webhook', [BillingController::class, 'webhook'])->name('billing.webhook');

// Authenticated Routes
// Logout must remain available to every signed-in user, including read-only roles.
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'portal.student', 'subscription.readonly', 'role.access'])->group(function () {
    Route::get('/settings/login-activity', [LoginActivityController::class, 'index'])->name('settings.login-activity');
    Route::get('/billing', [BillingController::class, 'show'])->name('billing.index');
    Route::post('/billing/subscribe', [BillingController::class, 'subscribe'])->name('billing.subscribe');
    Route::post('/billing/cancel', [BillingController::class, 'cancel'])->name('billing.cancel');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::get('/portal/timetable', [ParentPortalController::class, 'timetable'])->name('portal.timetable');
    Route::get('/portal/announcements', [ParentPortalController::class, 'announcements'])->name('portal.announcements');
    Route::get('/parent-requests', [ParentRequestController::class, 'index'])->name('parent-requests.index');
    Route::post('/parent-requests', [ParentRequestController::class, 'store'])->name('parent-requests.store');
    Route::patch('/parent-requests/{parentRequest}/review', [ParentRequestController::class, 'review'])->name('parent-requests.review');

    // CRM & Enquiries
    Route::resource('enquiries', EnquiryController::class);
    Route::post('/enquiries/{enquiry}/followup', [EnquiryController::class, 'addFollowup'])->name('enquiries.followup');

    // Admissions
    Route::resource('admissions', AdmissionController::class);

    // Students
    Route::resource('students', StudentController::class);

    // Courses & Syllabus
    Route::resource('courses', CourseController::class);
    Route::post('/courses/{course}/subjects', [CourseController::class, 'addSubject'])->name('courses.subjects.store');

    // Batches
    Route::resource('batches', BatchController::class);
    Route::post('/batches/{batch}/enroll', [BatchController::class, 'enrollStudent'])->name('batches.enroll');

    // Attendance
    Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
    Route::post('/attendance', [AttendanceController::class, 'store'])->name('attendance.store');

    // Fees & Payments
    Route::get('/fees', [FeeController::class, 'index'])->name('fees.index');
    Route::get('/fees/payments', [FeeController::class, 'payments'])->name('fees.payments');
    Route::get('/fees/collect', [FeeController::class, 'collect'])->name('fees.collect');
    Route::post('/fees/pay', [FeeController::class, 'storePayment'])->name('fees.pay');
    Route::get('/fees/receipt/{payment}', [FeeController::class, 'receipt'])->name('fees.receipt');

    // Examinations
    Route::resource('exams', ExamController::class);
    Route::post('/exams/{exam}/marks', [ExamController::class, 'saveMarks'])->name('exams.marks.store');
    Route::get('/exams/{exam}/report-card/{student}', [ExamController::class, 'reportCard'])->name('exams.report-card');

    // LMS & Digital Learning
    Route::get('/lms/assignments', [LmsController::class, 'assignments'])->name('lms.assignments');
    Route::post('/lms/assignments', [LmsController::class, 'storeAssignment'])->name('lms.assignments.store');
    Route::get('/lms/materials', [LmsController::class, 'materials'])->name('lms.materials');
    Route::post('/lms/materials', [LmsController::class, 'storeMaterial'])->name('lms.materials.store');

    // Certificates
    Route::get('/certificates', [CertificateController::class, 'index'])->name('certificates.index');
    Route::post('/certificates', [CertificateController::class, 'store'])->name('certificates.store');
    Route::get('/certificates/{certificate}', [CertificateController::class, 'show'])->name('certificates.show');

    // Expenses
    Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
    Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');

    // Reports & Analytics
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');

    // Settings & Master Management
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::get('/settings/export', [TenantExportController::class, 'download'])->name('settings.export');
    Route::post('/settings/branches', [SettingsController::class, 'storeBranch'])->name('settings.branches.store');
    Route::post('/settings/users', [SettingsController::class, 'storeUser'])->name('settings.users.store');
    Route::post('/settings/general', [SettingsController::class, 'updateSettings'])->name('settings.general.update');
});
