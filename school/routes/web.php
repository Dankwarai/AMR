<?php
/** @var Router $router */

// Auth
$router->get('/login',  'AuthController@loginPage');
$router->post('/login', 'AuthController@login');
$router->get('/logout', 'AuthController@logout');
$router->get('/forgot-password', 'AuthController@forgotPasswordPage');
$router->post('/forgot-password', 'AuthController@forgotPassword');
$router->get('/reset-password', 'AuthController@resetPasswordPage');
$router->post('/reset-password', 'AuthController@resetPassword');
$router->get('/login/2fa',          'AuthController@twoFactorChallengePage');
$router->post('/login/2fa/verify',  'AuthController@twoFactorVerify');
$router->post('/login/2fa/recovery','AuthController@twoFactorRecovery');
$router->get('/verify-email',        'EmailVerificationController@verify');
$router->post('/verify-email/resend','EmailVerificationController@resend');

// Dashboard
$router->get('/dashboard',   'DashboardController@index');
$router->post('/set-section', 'DashboardController@setSection');

// Profile
$router->get('/profile',      'UserController@profile');
$router->post('/save-profile', 'UserController@saveProfile');
$router->post('/update-password', 'UserController@updatePassword');
$router->get('/profile/2fa/setup',                     'TwoFactorController@setup');
$router->post('/profile/2fa/enable',                   'TwoFactorController@enable');
$router->get('/profile/2fa/recovery-codes',             'TwoFactorController@showRecoveryCodes');
$router->post('/profile/2fa/recovery-codes/regenerate', 'TwoFactorController@regenerateRecoveryCodes');
$router->post('/profile/2fa/disable',                  'TwoFactorController@disable');

// Students
$router->get('/students',                  'StudentController@index');
$router->get('/students/create',           'StudentController@create');
$router->post('/students/store',           'StudentController@store');
$router->get('/students/import',           'StudentController@importForm');
$router->post('/students/import',          'StudentController@importCsv');
$router->get('/students/promote',          'StudentController@promotePage');
$router->post('/students/promote',         'StudentController@promote');
$router->post('/students/promote-chain',   'StudentController@saveChain');
$router->get('/students/{id}/edit',        'StudentController@edit');
$router->post('/students/{id}/update',     'StudentController@update');
$router->post('/students/{id}/delete',      'StudentController@delete');
$router->get('/students/{id}/profile',     'StudentController@profile');
$router->post('/students/{id}/link-parent', 'StudentController@linkParent');

// Parents
$router->get('/parents',        'ParentController@index');
$router->get('/parents/create', 'ParentController@create');
$router->post('/parents/store', 'ParentController@store');
$router->post('/students/{id}/toggle',      'StudentController@toggleStatus');
$router->post('/students/{id}/archive-alumni', 'AlumniController@archive');
$router->get('/alumni',                     'AlumniController@index');
$router->post('/alumni/{id}/restore',       'AlumniController@restore');
$router->get('/students/{id}/exam-card',   'StudentController@examCard');
$router->get('/students/{id}/id-card',     'StudentController@idCard');

// Teachers
$router->get('/teachers',               'TeacherController@index');
$router->get('/teachers/create',         'TeacherController@create');
$router->post('/teachers/store',         'TeacherController@store');
$router->get('/teachers/{id}/edit',     'TeacherController@edit');
$router->post('/teachers/{id}/update',  'TeacherController@update');
$router->post('/teachers/{id}/delete',   'TeacherController@delete');
$router->post('/teachers/{id}/toggle',   'TeacherController@toggleStatus');
$router->get('/teachers/{id}/profile',  'TeacherController@profile');

// Classes
$router->get('/classes',                             'ClassController@index');
$router->post('/classes/store',                      'ClassController@store');
$router->post('/classes/{id}/update',                'ClassController@update');
$router->post('/classes/{id}/delete',                 'ClassController@delete');
$router->post('/classes/{id}/subjects',              'ClassController@updateSubjects');
$router->post('/classes/{id}/assign-subject',        'ClassController@assignSubject');
$router->post('/classes/{id}/remove-subject/{sid}',   'ClassController@removeSubject');
$router->get('/api/class-subjects/{id}',             'ClassController@apiSubjects');

// Subjects
$router->get('/subjects',            'SubjectController@index');
$router->post('/subjects/store',     'SubjectController@store');
$router->post('/subjects/{id}/update','SubjectController@update');
$router->post('/subjects/{id}/delete','SubjectController@delete');

// Timetable
$router->get('/timetable',                          'TimetableController@index');
$router->get('/timetable/builder',                  'TimetableController@builder');
$router->post('/timetable/store',                   'TimetableController@store');
$router->post('/timetable/quick-setup',             'TimetableController@quickSetup');
$router->post('/timetable/generate',                'TimetableController@generate');
$router->post('/timetable/template/save',           'TimetableController@saveTemplateSlot');
$router->post('/timetable/template/assign',         'TimetableController@assignTemplateSlot');
$router->post('/timetable/template/{id}/delete',     'TimetableController@deleteTemplateSlot');
$router->post('/timetable/{id}/delete',              'TimetableController@delete');
$router->post('/timetable/save',                    'TimetableController@save');

// Attendance
$router->get('/attendance',        'AttendanceController@index');
$router->post('/attendance/save',  'AttendanceController@save');
$router->get('/attendance/report', 'AttendanceController@report');
$router->post('/attendance/qr/generate', 'AttendanceController@qrGenerate');
$router->get('/attendance/qr/{id}',      'AttendanceController@qrDisplay');
$router->get('/attendance/scan/{token}', 'AttendanceController@scan');

// Results
$router->get('/results',                      'ResultController@index');
$router->get('/results/enter',                'ResultController@enter');
$router->post('/results/save',                'ResultController@save');
$router->post('/results/save-one',            'ResultController@saveOne');
$router->get('/results/report-card/{id}/{tid}', 'ResultController@reportCard');
$router->post('/results/approve',             'ResultController@approve');
$router->get('/results/csv-template/{id}/{tid}', 'ResultController@csvTemplate');
$router->post('/results/upload-csv',          'ResultController@uploadCsv');
$router->post('/results/push-to-admin',        'ResultController@pushToAdmin');
$router->get('/results/gpa/{id}',              'ResultController@studentGpa');

// Assignments
$router->get('/assignments',             'AssignmentController@index');
$router->get('/assignments/create',      'AssignmentController@create');
$router->post('/assignments/store',      'AssignmentController@store');
$router->get('/assignments/{id}/view',   'AssignmentController@show');
$router->post('/assignments/{id}/submit','AssignmentController@submit');
$router->post('/assignments/grade/{id}', 'AssignmentController@grade');
$router->post('/assignments/{id}/delete','AssignmentController@delete');

// CBT Exams
$router->get('/exams',                      'ExamController@index');
$router->get('/exams/create',               'ExamController@create');
$router->post('/exams/store',               'ExamController@store');
$router->get('/exams/{id}/edit',            'ExamController@edit');
$router->post('/exams/{id}/update',          'ExamController@update');
$router->get('/exams/{id}/questions',       'ExamController@questions');
$router->post('/exams/{id}/questions/add',  'ExamController@addQuestion');
$router->post('/exams/questions/{id}/delete','ExamController@deleteQuestion');
$router->post('/exams/{id}/toggle',              'ExamController@toggleActive');
$router->get('/exams/{id}/take',                'ExamController@take');
$router->post('/exams/{id}/submit',             'ExamController@submit');
$router->get('/exams/{id}/results',             'ExamController@results');
$router->get('/exams/{id}/my-result',           'ExamController@myResult');
$router->get('/exams/{id}/card',                'ExamController@examCard');
$router->get('/exams/{id}/mark-entry',          'ExamController@markEntry');
$router->post('/exams/{id}/marks/save',         'ExamController@saveMarks');
$router->get('/exams/{id}/attendance',          'ExamController@attendanceSheet');
$router->post('/exams/{id}/check-in',            'ExamController@checkIn');
$router->post('/exams/{id}/attendance/toggle',  'ExamController@toggleAttendance');
$router->post('/exams/{id}/push-to-term',        'ExamController@pushToTerm');

// Finance
$router->get('/finance',                      'FinanceController@index');
$router->get('/finance/fees',                 'FinanceController@fees');
$router->post('/finance/fees/store',          'FinanceController@storeFee');
$router->post('/finance/fees/copy',           'FinanceController@copyFeeStructure');
$router->post('/finance/fees/{id}/delete',    'FinanceController@deleteFee');
$router->post('/finance/record-payment',      'FinanceController@recordPayment');
$router->get('/finance/debtors',              'FinanceController@debtors');
$router->get('/finance/receipt/{id}',         'FinanceController@receipt');
$router->get('/finance/receipt/{id}/pdf',     'FinanceController@receiptPdf');
$router->get('/finance/invoice/{studentId}/{termId}/pdf', 'FinanceController@invoicePdf');
$router->post('/finance/installment-plan',    'FinanceController@storeInstallmentPlan');
$router->post('/finance/send-reminder',       'FinanceController@sendFeeReminder');
$router->get('/finance/salaries',             'SalaryController@index');
$router->post('/finance/salaries/store',      'SalaryController@store');
$router->post('/finance/salaries/{id}/paid',   'SalaryController@markPaid');
$router->get('/finance/salaries/export',      'SalaryController@exportCsv');
$router->get('/finance/salaries/{id}/payslip', 'SalaryController@payslip');
$router->post('/finance/salaries/generate',    'SalaryController@generateMonth');
$router->post('/finance/salaries/deductions/store',        'SalaryController@storeDeduction');
$router->post('/finance/salaries/deductions/{id}/delete',  'SalaryController@deleteDeduction');

// Fee Adjustments (discounts, scholarships, waivers)
$router->get('/finance/adjustments',               'FinanceController@adjustments');
$router->post('/finance/adjustments/store',        'FinanceController@storeAdjustment');
$router->post('/finance/adjustments/{id}/delete',  'FinanceController@deleteAdjustment');

// Expenses
$router->get('/finance/expenses',              'ExpenseController@index');
$router->post('/finance/expenses/store',       'ExpenseController@store');
$router->post('/finance/expenses/{id}/approve','ExpenseController@approve');
$router->post('/finance/expenses/{id}/paid',   'ExpenseController@markPaid');
$router->post('/finance/expenses/{id}/delete', 'ExpenseController@delete');
$router->get('/finance/expenses/export',       'ExpenseController@exportCsv');

// General Journal & Refunds
$router->get('/finance/journal',                'FinanceController@journal');
$router->post('/finance/journal/store',         'FinanceController@storeJournal');
$router->post('/finance/payments/{id}/refund',  'FinanceController@refundPayment');

// Finance Dashboard & Reports
$router->get('/finance/dashboard',                    'FinanceController@dashboard');
$router->get('/finance/reports/profit-loss',          'FinanceController@profitLoss');
$router->get('/finance/reports/profit-loss/export',   'FinanceController@profitLossExport');
$router->get('/finance/reports/balance-sheet',        'FinanceController@balanceSheet');
$router->get('/finance/reports/balance-sheet/export', 'FinanceController@balanceSheetExport');
$router->get('/finance/reports/cash-flow',            'FinanceController@cashFlow');
$router->get('/finance/reports/cash-flow/export',     'FinanceController@cashFlowExport');

// Payments
$router->get('/payment',          'PaymentController@index');
$router->get('/payment/initiate', 'PaymentController@initiate');
$router->get('/payment/checkout', 'PaymentController@checkout');
$router->post('/payment/process', 'PaymentController@process');
$router->post('/payment/verify',  'PaymentController@verify');

// Messages & Notifications
$router->get('/messages',         'MessageController@index');
$router->get('/messages/{id}',    'MessageController@thread');
$router->post('/messages/send',   'MessageController@send');
$router->get('/notifications',    'NotificationController@index');
$router->post('/notifications/broadcast', 'NotificationController@broadcast');
$router->get('/api/notifications', 'NotificationController@apiList');
$router->get('/api/today-schedule', 'ApiController@todaySchedule');
$router->get('/api/search-students', 'ApiController@searchStudents');
$router->get('/api/search-parents',  'ApiController@searchParents');
$router->get('/api/classes-by-section', 'ApiController@classesBySection');
$router->get('/api/attendance-qr-count/{id}', 'ApiController@attendanceQrCount');
$router->post('/api/paystack-webhook', 'ApiController@paystackWebhook');

// Token-authenticated REST API (mobile app integration) — see ApiV1Controller
$router->post('/api/v1/login',        'ApiV1Controller@login');
$router->post('/api/v1/logout',       'ApiV1Controller@logout');
$router->get('/api/v1/me',            'ApiV1Controller@me');
$router->get('/api/v1/notifications', 'ApiV1Controller@notifications');
$router->get('/api/v1/students',      'ApiV1Controller@students');

// Library
$router->get('/library',           'LibraryController@index');
$router->get('/library/borrows',   'LibraryController@borrows');
$router->post('/library/store',    'LibraryController@store');
$router->post('/library/{id}/delete', 'LibraryController@delete');
$router->post('/library/{id}/borrow', 'LibraryController@borrow');
$router->post('/library/{id}/return', 'LibraryController@returnBook');

// Transport
$router->get('/transport',                     'TransportController@index');
$router->post('/transport/store',              'TransportController@storeBus');
$router->post('/transport/{id}/update',        'TransportController@updateBus');
$router->post('/transport/{id}/delete',        'TransportController@deleteBus');
$router->get('/transport/{id}/routes',         'TransportController@routes');
$router->post('/transport/{id}/route/store',   'TransportController@storeRoute');
$router->post('/transport/route/{id}/update',   'TransportController@updateRoute');
$router->post('/transport/route/{id}/delete',   'TransportController@deleteRoute');
$router->post('/transport/route/{id}/allocate', 'TransportController@allocate');
$router->post('/transport/route/{id}/deallocate', 'TransportController@deallocate');

// Holidays
$router->get('/holidays',                     'HolidayController@index');
$router->get('/holidays/all',                  'HolidayController@all');
$router->post('/holidays/store',              'HolidayController@store');
$router->post('/holidays/{id}/update',         'HolidayController@update');
$router->post('/holidays/{id}/delete',         'HolidayController@delete');

// Settings
$router->get('/settings',                 'SettingsController@index');
$router->post('/settings/save',           'SettingsController@save');
$router->post('/settings/database/backup', 'SettingsController@backupDatabase');
$router->post('/settings/database/upload', 'SettingsController@uploadDatabaseBackup');
$router->post('/settings/database/restore','SettingsController@restoreDatabaseBackup');
$router->post('/settings/database/delete', 'SettingsController@deleteDatabaseBackup');
$router->get('/settings/database/download','SettingsController@downloadDatabaseBackup');
$router->post('/settings/database/reset',  'SettingsController@resetDatabase');
$router->post('/settings/sessions/{id}/activate', 'SettingsController@activateSession');
$router->get('/settings/roles',   'RoleController@index');
$router->post('/settings/roles/update', 'RoleController@update');
$router->post('/settings/roles/store',  'RoleController@store');
$router->get('/settings/activities',              'ActivityController@index');
$router->post('/settings/activities/store',       'ActivityController@store');
$router->post('/settings/activities/{id}/update', 'ActivityController@update');
$router->post('/settings/activities/{id}/delete', 'ActivityController@delete');
$router->get('/settings/login-activity',        'LoginActivityController@index');
$router->get('/settings/notification-templates',              'NotificationTemplateController@index');
$router->post('/settings/notification-templates/{id}/update', 'NotificationTemplateController@update');
$router->get('/settings/sections',              'SectionController@index');
$router->post('/settings/sections/store',       'SectionController@store');
$router->post('/settings/sections/{id}/update', 'SectionController@update');
$router->post('/settings/sections/{id}/delete', 'SectionController@delete');

// Users & Roles
$router->get('/users',            'UserController@index');
$router->post('/users/store',      'UserController@store');
$router->get('/users/{id}/update', 'UserController@index'); // Fallback
$router->post('/users/{id}/update','UserController@update');
$router->get('/users/{id}/delete', 'UserController@index'); // Fallback
$router->post('/users/{id}/delete','UserController@delete');
$router->post('/users/{id}/role',  'UserController@updateRole');
$router->post('/switch-student',   'UserController@switchStudent');
$router->post('/user/theme',       'UserController@updateTheme');

// Reports
$router->get('/reports', 'ReportController@index');

// Email Center
$router->get('/emails',                'EmailController@index');
$router->get('/emails/compose',        'EmailController@compose');
$router->post('/emails/send',          'EmailController@send');
$router->post('/emails/resend/{id}',    'EmailController@resend');
$router->post('/emails/delete/{id}',    'EmailController@delete');
$router->get('/emails/view/{id}',      'EmailController@preview');

// My Class (Class Master)
$router->get('/my-class',                        'ClassMasterController@index');
$router->get('/my-class/students',               'ClassMasterController@students');
$router->get('/my-class/attendance',             'ClassMasterController@attendance');
$router->post('/my-class/attendance/save',       'ClassMasterController@saveAttendance');
$router->get('/my-class/results',                'ClassMasterController@results');
$router->post('/my-class/results/save',          'ClassMasterController@saveResults');
$router->get('/my-class/assignments',            'ClassMasterController@assignments');
$router->get('/my-class/timetable',              'ClassMasterController@timetable');
$router->get('/my-class/exams',                  'ClassMasterController@exams');
$router->post('/my-class/exams/send',            'ClassMasterController@sendExam');
$router->get('/my-class/export-students',        'ClassMasterController@exportStudents');
$router->get('/my-class/import-template',        'ClassMasterController@importTemplate');

// Certificates
$router->get('/certificates',          'CertificateController@index');
$router->get('/certificates/{id}/print','CertificateController@print');
$router->post('/certificates/generate','CertificateController@generate');

// Online registrations viewer (admin)
$router->get('/registrations',              'RegistrationController@index');
$router->post('/registrations/{id}/status',               'RegistrationController@updateStatus');
$router->post('/registrations/{id}/child/{childId}/status', 'RegistrationController@updateChildStatus');
$router->get('/registrations/{id}/letter',                'RegistrationController@admissionLetter');
$router->post('/registrations/bulk-admit',                'RegistrationController@bulkAdmit');

// Public landing page
$router->get('/',          'LandingController@index');
$router->post('/register', 'LandingController@register');
$router->get('/status',    'LandingController@status');
// Question Bank
$router->get('/question-bank',                       'QuestionBankController@index');
$router->get('/question-bank/create',                'QuestionBankController@create');
$router->post('/question-bank/store',                'QuestionBankController@store');
$router->post('/question-bank/{id}/delete',          'QuestionBankController@delete');
$router->post('/question-bank/import-to-exam/{id}',  'QuestionBankController@importToExam');

// Affective & Psychomotor Assessment
$router->get('/affective',                   'AffectiveController@index');
$router->post('/affective/save',             'AffectiveController@save');
$router->get('/affective/traits',            'AffectiveController@traits');
$router->post('/affective/traits/store',     'AffectiveController@storeTrait');
$router->post('/affective/traits/{id}/delete','AffectiveController@deleteTrait');

// Exam Schedule / Timetabling
$router->get('/exam-schedule',                  'ExamScheduleController@index');
$router->get('/exam-schedule/{id}',             'ExamScheduleController@create');
$router->post('/exam-schedule/{id}/store',      'ExamScheduleController@store');
$router->post('/exam-schedule/{id}/delete',     'ExamScheduleController@delete');

// Malpractice / Incident Logging
$router->get('/malpractices',                   'MalpracticeController@index');
$router->get('/malpractices/report/{id}',       'MalpracticeController@report');
$router->post('/malpractices/store',            'MalpracticeController@store');
$router->post('/malpractices/{id}/resolve',     'MalpracticeController@resolve');

// External Exam Types (WAEC/NECO/JAMB)
$router->get('/external-exams',                         'ExternalExamController@index');
$router->post('/external-exams/store',                  'ExternalExamController@storeType');
$router->post('/external-exams/{id}/toggle',            'ExternalExamController@toggleType');
$router->get('/external-exams/{id}/grading',            'ExternalExamController@grading');
$router->post('/external-exams/{id}/grading/store',     'ExternalExamController@storeGrading');

// Transcripts
$router->get('/transcripts',                'TranscriptController@index');
$router->post('/transcripts/generate',      'TranscriptController@generate');
$router->get('/transcripts/{id}/view',      'TranscriptController@view');
$router->get('/transcripts/{id}/print',     'TranscriptController@print');

$router->dispatch();
