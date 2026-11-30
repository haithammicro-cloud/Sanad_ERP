<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\ActuarialStudyController;
use App\Http\Controllers\AnnualReportController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\BankController;
use App\Http\Controllers\BankReconciliationController;
use App\Http\Controllers\BenefitClaimController;
use App\Http\Controllers\BenefitController;
use App\Http\Controllers\BoardMemberController;
use App\Http\Controllers\BrandingIdentityController;
use App\Http\Controllers\CheckbookController;
use App\Http\Controllers\CheckController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\ComplianceController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DisbursementLetterTemplateController;
use App\Http\Controllers\FinancialPeriodController;
use App\Http\Controllers\FinancialReportController;
use App\Http\Controllers\FixedAssetController;
use App\Http\Controllers\FundOperatorController;
use App\Http\Controllers\FundSettingsController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\InsuranceSettingController;
use App\Http\Controllers\InvestmentController;
use App\Http\Controllers\JournalEntryController;
use App\Http\Controllers\LawsuitController;
use App\Http\Controllers\LegalRegisterController;
use App\Http\Controllers\LicenseController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\ManagementAllowanceController;
use App\Http\Controllers\MeetingMinuteController;
use App\Http\Controllers\MemberCareerMovementController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\MemberSalaryController;
use App\Http\Controllers\MemberUnpaidLeaveController;
use App\Http\Controllers\Migration\DataMigrationController;
use App\Http\Controllers\MonthlyClosingController;
use App\Http\Controllers\MonthlySubscriptionController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\OverpaymentRecoveryController;
use App\Http\Controllers\PayrollDeficitCollectionController;
use App\Http\Controllers\PayrollReconciliationController;
use App\Http\Controllers\PensionableWageRuleController;
use App\Http\Controllers\RefundController;
use App\Http\Controllers\RegulatoryOperationsController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\Reports\DynamicReportController;
use App\Http\Controllers\Reports\ProjectionReportController;
use App\Http\Controllers\Reports\RegulatoryReportController;
use App\Http\Controllers\ReportSignatureController;
use App\Http\Controllers\SalaryUpdateController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SubscriptionEnrollmentController;
use App\Http\Controllers\SubscriptionTypeController;
use App\Http\Controllers\TreasuryReportController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\PaymentMethodController;
use App\Http\Controllers\VoucherController;
use App\Http\Controllers\VoucherTypeController;
use App\Models\JournalEntry;
use App\Models\Theme as ThemeModel;
use App\Themes\CssGenerator;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
});

Route::get('/lang/{locale}', function ($locale) {
    if (in_array($locale, ['ar', 'en'])) {
        session()->put('locale', $locale);
        session()->save();
    }

    return redirect()->back();
})->name('lang.switch');

// صفحة التحقق العامة من مصداقية وثائق التقارير الرسمية (خارج auth مع throttle)
Route::get('/reports/verify/{serial?}', [\App\Http\Controllers\Reports\ReportEngineController::class, 'verify'])->name('reports.verify')->middleware('throttle:30,1');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

    Route::get('/forgot-password', [AuthController::class, 'showForgotPasswordForm'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLinkEmail'])->name('password.email')->middleware('throttle:5,1');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPasswordForm'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPasswordWithToken'])->name('password.update')->middleware('throttle:5,1');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

Route::middleware('auth')->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/profile/change-password', [UserController::class, 'showChangePasswordForm'])->name('profile.change_password');
    Route::put('/profile/change-password', [UserController::class, 'changePassword'])->name('profile.update_password');

    Route::get('/ajax/members/search', [MemberController::class, 'searchAjax'])->name('members.search.ajax')->middleware('can:members.view');

    Route::prefix('salaries')->name('salaries.')->group(function () {
        Route::get('/batch-update', [SalaryUpdateController::class, 'index'])->name('batch')->middleware('can:members.view');
        Route::get('/wage-rules', [PensionableWageRuleController::class, 'index'])->name('wage_rules')->middleware('can:settings.view');
        Route::post('/wage-rules/simulate', [PensionableWageRuleController::class, 'simulate'])->name('wage_rules.simulate')->middleware('can:settings.view');
        Route::get('/template', [SalaryUpdateController::class, 'downloadTemplate'])->name('template')->middleware('can:members.view');
        Route::post('/import', [SalaryUpdateController::class, 'importExcel'])->name('import')->middleware('can:members.manage');
        Route::post('/global-increase', [SalaryUpdateController::class, 'applyGlobalIncrease'])->name('global.increase')->middleware('can:members.manage');
        Route::put('/batch/{id}', [SalaryUpdateController::class, 'updateBatch'])->name('batch.update')->middleware('can:members.manage');
        Route::delete('/batch/{id}', [SalaryUpdateController::class, 'destroyBatch'])->name('batch.destroy')->middleware('can:members.manage');
        Route::post('/batch/relink', [SalaryUpdateController::class, 'relinkBatch'])->name('batch.relink')->middleware('can:members.manage');
        Route::post('/batch/recalibrate', [SalaryUpdateController::class, 'recalibrateBatches'])->name('batch.recalibrate')->middleware('can:members.manage');
        Route::post('/batch/sync-derived', [SalaryUpdateController::class, 'syncDerivedBatches'])->name('batch.sync_derived')->middleware('can:members.manage');
    });

    Route::prefix('settings/pensionable-wage-rules')->name('settings.pensionable_wage_rules.')->group(function () {
        Route::get('/', [PensionableWageRuleController::class, 'index'])->name('index')->middleware('can:settings.view');
        Route::post('/', [PensionableWageRuleController::class, 'store'])->name('store')->middleware('can:settings.rules.manage');
        Route::put('/{id}', [PensionableWageRuleController::class, 'update'])->name('update')->middleware('can:settings.rules.manage');
        Route::post('/{id}/toggle', [PensionableWageRuleController::class, 'toggleStatus'])->name('toggle')->middleware('can:settings.rules.manage');
        Route::post('/simulate', [PensionableWageRuleController::class, 'simulate'])->name('simulate')->middleware('can:settings.view');
    });

    Route::prefix('payroll-reconciliation')->name('payroll_reconciliation.')->group(function () {
        Route::get('/', [PayrollReconciliationController::class, 'index'])->name('index')->middleware('can:members.view');
        Route::get('/matrix', [PayrollReconciliationController::class, 'matrix'])->name('matrix')->middleware('can:members.view');
        Route::get('/print', [PayrollReconciliationController::class, 'printMatrix'])->name('print')->middleware('can:members.view');
        Route::get('/download-template', [PayrollReconciliationController::class, 'downloadTemplate'])->name('template')->middleware('can:members.view');
        Route::post('/preview', [PayrollReconciliationController::class, 'preview'])->name('preview')->middleware('can:subscriptions.post');
        Route::post('/commit', [PayrollReconciliationController::class, 'commit'])->name('commit')->middleware('can:subscriptions.post');
        Route::get('/dossier/{batchId}', [PayrollReconciliationController::class, 'dossier'])->name('dossier')->middleware('can:members.view');
        Route::get('/refunds', [RefundController::class, 'index'])->name('refunds.index')->middleware('can:members.view');
        Route::get('/refunds/create', [RefundController::class, 'create'])->name('refunds.create')->middleware('can:subscriptions.post');
        Route::post('/refunds', [RefundController::class, 'store'])->name('refunds.store')->middleware('can:subscriptions.post');
        Route::get('/collections', [PayrollDeficitCollectionController::class, 'index'])->name('collections.index')->middleware('can:members.view');
        Route::get('/collections/create', [PayrollDeficitCollectionController::class, 'create'])->name('collections.create')->middleware('can:subscriptions.post');
        Route::post('/collections', [PayrollDeficitCollectionController::class, 'store'])->name('collections.store')->middleware('can:subscriptions.post');
    });

    Route::prefix('members')->name('members.')->group(function () {
        Route::get('/template/download', [MemberController::class, 'downloadTemplate'])->name('template')->middleware('can:members.view');
        Route::post('/import', [MemberController::class, 'importExcel'])->name('import')->middleware('can:members.manage');
        Route::post('/calculate-fee', [MemberController::class, 'calculateInitialFee'])->name('calculate_fee')->middleware('can:members.view');
        Route::get('/{id}/statement', [MemberController::class, 'statement'])->name('statement')->middleware('can:members.view');
        Route::get('/{id}/print-statement', [MemberController::class, 'printStatement'])->name('print_statement')->middleware('can:members.view');
        Route::get('/{id}/reports/annual-subscriptions', [MemberController::class, 'annualSubscriptionsReport'])->name('reports.annual_subscriptions')->middleware('can:members.view');
        Route::get('/{id}/reports/default-notice', [MemberController::class, 'defaultNoticeLetter'])->name('reports.default_notice')->middleware('can:members.view');
        Route::post('/{id}/pay-joining-fee', [MemberController::class, 'payMemberJoiningFee'])->name('pay_joining_fee')->middleware('can:members.manage');
        Route::get('/{member}/settlement', [MemberController::class, 'getSettlement'])->name('settlement')->middleware('can:members.view');
        Route::get('/{member}/salaries', [MemberSalaryController::class, 'index'])->name('salaries.index')->middleware('can:members.view');
        Route::post('/{member}/salaries', [MemberSalaryController::class, 'store'])->name('salaries.store')->middleware('can:members.manage');
        Route::post('/{member}/salaries/recalibrate', [MemberSalaryController::class, 'recalibrateTimeline'])->name('salaries.recalibrate')->middleware('can:members.manage');
        Route::post('/{member}/career-movements', [MemberCareerMovementController::class, 'store'])->name('career_movements.store')->middleware('can:members.manage');
        Route::delete('/career-movements/{movement}', [MemberCareerMovementController::class, 'destroy'])->name('career_movements.destroy')->middleware('can:members.manage');
        Route::put('/salaries/{salaryId}', [MemberSalaryController::class, 'update'])->name('salaries.update')->middleware('can:members.manage');
        Route::delete('/salaries/{salaryId}', [MemberSalaryController::class, 'destroy'])->name('salaries.destroy')->middleware('can:members.manage');
        Route::post('/store-claim', [MemberController::class, 'storeClaim'])->name('store_claim')->middleware('can:members.manage');
        Route::get('/pending-claims', [MemberController::class, 'pendingClaims'])->name('pending_claims')->middleware('can:members.view');
        Route::get('/pending-claims/{id}/print', [MemberController::class, 'printClaim'])->name('pending_claims.print')->middleware('can:members.view');
        Route::delete('/pending-claims/{id}/cancel', [MemberController::class, 'cancelClaim'])->name('pending_claims.cancel')->middleware('can:members.manage');
        Route::post('/pending-claims/{id}/payment', [MemberController::class, 'addPayment'])->name('pending_claims.payment')->middleware('can:members.manage');
    });

    Route::resource('members', MemberController::class)->except(['index', 'show'])->middleware('can:members.manage');
    Route::resource('members', MemberController::class)->only(['index', 'show'])->middleware('can:members.view');

    Route::prefix('settings/organization')->name('organization.')->group(function () {
        Route::get('/', [OrganizationController::class, 'index'])->name('index')->middleware('can:settings.view');
        Route::get('/template', [OrganizationController::class, 'downloadTemplate'])->name('template')->middleware('can:settings.view');
        Route::post('/import', [OrganizationController::class, 'import'])->name('import')->middleware('can:settings.organization.manage');
        Route::post('/store', [OrganizationController::class, 'store'])->name('store')->middleware('can:settings.organization.manage');
        Route::put('/{type}/{id}', [OrganizationController::class, 'update'])->name('update')->middleware('can:settings.organization.manage');
        Route::post('/{type}/bulk-destroy', [OrganizationController::class, 'bulkDestroy'])->name('bulk_destroy')->middleware('can:settings.organization.manage');
        Route::delete('/{type}/{id}', [OrganizationController::class, 'destroy'])->name('destroy')->middleware('can:settings.organization.manage');
    });

    Route::prefix('subscriptions')->name('subscriptions.')->group(function () {
        Route::get('/', [MonthlySubscriptionController::class, 'index'])->name('index')->middleware('can:members.view');
        Route::get('/department-batch', [MonthlySubscriptionController::class, 'departmentBatchView'])->name('department_batch')->middleware('can:members.view');
        Route::get('/annual-entity-report', [MonthlySubscriptionController::class, 'annualEntityReport'])->name('annual_entity_report')->middleware('can:members.view');
        Route::get('/annual-entity-report/export', [MonthlySubscriptionController::class, 'exportAnnualEntityReport'])->name('annual_entity_report.export')->middleware('can:members.view');
        Route::post('/department-batch/save', [MonthlySubscriptionController::class, 'saveDepartmentBatch'])->name('department_batch.save')->middleware('can:subscriptions.post');
        Route::post('/department-batch/post-payment', [MonthlySubscriptionController::class, 'postDepartmentBatchPayment'])->name('department_batch.post_payment')->middleware('can:subscriptions.post');
        Route::get('/department-batch/export-template', [MonthlySubscriptionController::class, 'exportDepartmentBatchTemplate'])->name('department_batch.export_template')->middleware('can:members.view');
        Route::post('/department-batch/import-excel', [MonthlySubscriptionController::class, 'importDepartmentBatchExcel'])->name('department_batch.import_excel')->middleware('can:subscriptions.post');
        Route::get('/counter-collection', [MonthlySubscriptionController::class, 'counterCollectionView'])->name('counter_collection')->middleware('can:members.view');
        Route::post('/counter-collection/pay', [MonthlySubscriptionController::class, 'postCounterPayment'])->name('counter_collection.pay')->middleware('can:subscriptions.post');
        Route::get('/dossier/{year}/{month}', [MonthlySubscriptionController::class, 'dossier'])->name('dossier')->middleware('can:members.view');
        Route::get('/print-report', [MonthlySubscriptionController::class, 'printReport'])->name('print_report')->middleware('can:members.view');
        Route::post('/generate', [MonthlySubscriptionController::class, 'generate'])->name('generate')->middleware('can:subscriptions.post');
        Route::post('/toggle/{id}', [MonthlySubscriptionController::class, 'togglePayment'])->name('toggle')->middleware('can:subscriptions.post');
        Route::get('/export', [MonthlySubscriptionController::class, 'exportExcel'])->name('export')->middleware('can:subscriptions.post');
        Route::post('/import', [MonthlySubscriptionController::class, 'importExcel'])->name('import')->middleware('can:subscriptions.post');
        Route::get('/import-report', [MonthlySubscriptionController::class, 'showImportReport'])->name('import_report')->middleware('can:subscriptions.post');
        Route::get('/template', [MonthlySubscriptionController::class, 'downloadTemplate'])->name('template')->middleware('can:subscriptions.post');
        Route::put('/update-single/{id}', [MonthlySubscriptionController::class, 'updateSingle'])->name('update_single')->middleware('can:subscriptions.post');
        Route::post('/store-single', [MonthlySubscriptionController::class, 'storeSingle'])->name('store_single')->middleware('can:subscriptions.post');
        Route::post('/members/{member}/save-month', [MonthlySubscriptionController::class, 'saveMemberMonthSubscriptions'])->name('save_member_month')->middleware('can:subscriptions.post');
        Route::post('/members/{member}/pay-month', [MonthlySubscriptionController::class, 'payMemberMonthSubscriptions'])->name('pay_member_month')->middleware('can:subscriptions.post');
        Route::post('/members/{member}/reverse-month', [MonthlySubscriptionController::class, 'reverseMemberMonthSubscriptions'])->name('reverse_member_month')->middleware('can:subscriptions.post');
        Route::post('/reverse-batch', [MonthlySubscriptionController::class, 'reverseBatchSubscriptions'])->name('reverse_batch')->middleware('can:subscriptions.post');
        Route::post('/members/{member}/save-year', [MonthlySubscriptionController::class, 'saveMemberYearSubscriptions'])->name('save_member_year')->middleware('can:subscriptions.post');
        Route::post('/members/{member}/pay-year', [MonthlySubscriptionController::class, 'payMemberYearSubscriptions'])->name('pay_member_year')->middleware('can:subscriptions.post');
        Route::delete('/{id}', [MonthlySubscriptionController::class, 'destroy'])->name('destroy')->middleware('can:subscriptions.post');
    });

    Route::resource('subscription-types', SubscriptionTypeController::class)->only(['index'])->names('subscription.types')->middleware('can:settings.view');
    Route::resource('subscription-types', SubscriptionTypeController::class)->only(['store', 'update', 'destroy'])->names('subscription.types')->middleware('can:settings.rules.manage');
    Route::resource('subscription-enrollments', SubscriptionEnrollmentController::class);
    Route::post('/subscription-types/{type}/details', [SubscriptionTypeController::class, 'storeDetail'])->name('subscription.details.store')->middleware('can:settings.rules.manage');
    Route::put('/subscription-details/{detail}', [SubscriptionTypeController::class, 'updateDetail'])->name('subscription.details.update')->middleware('can:settings.rules.manage');
    Route::delete('/subscription-details/{detail}', [SubscriptionTypeController::class, 'destroyDetail'])->name('subscription.details.destroy')->middleware('can:settings.rules.manage');

    Route::prefix('unpaid-leaves')->name('unpaid_leaves.')->group(function () {
        Route::get('/', [MemberUnpaidLeaveController::class, 'index'])->name('index');
        Route::get('/report', [MemberUnpaidLeaveController::class, 'report'])->name('report');
        Route::get('/preview-calculation', [MemberUnpaidLeaveController::class, 'previewCalculation'])->name('preview_calculation');
        Route::post('/', [MemberUnpaidLeaveController::class, 'store'])->name('store')->middleware('can:unpaid_leaves.manage');
        Route::post('/{leave}/payments', [MemberUnpaidLeaveController::class, 'recordPayment'])->name('payments.store')->middleware('can:unpaid_leaves.manage');
        Route::get('/{leave}/print', [MemberUnpaidLeaveController::class, 'printReport'])->name('print');
        Route::post('/{leave}/recalculate', [MemberUnpaidLeaveController::class, 'recalculate'])->name('recalculate')->middleware('can:unpaid_leaves.manage');
        Route::delete('/{leave}', [MemberUnpaidLeaveController::class, 'destroy'])->name('destroy')->middleware('can:unpaid_leaves.manage');
    });

    Route::prefix('loans')->name('loans.')->group(function () {
        Route::get('/', [LoanController::class, 'index'])->name('index');
        Route::get('/approvals', [LoanController::class, 'approvals'])->name('approvals');
        Route::post('/memos/store', [LoanController::class, 'storeMemo'])->name('memos.store')->middleware('can:loans.create');
        Route::get('/memos/{id}/print', [LoanController::class, 'printMemo'])->name('memos.print');
        Route::post('/memos/{id}/approve', [LoanController::class, 'approveMemo'])->name('memos.approve')->middleware('can:loans.approve');
        Route::delete('/memos/{id}', [LoanController::class, 'destroyMemo'])->name('memos.destroy')->middleware('can:loans.manage');
        Route::get('/create/{member?}', [LoanController::class, 'create'])->name('create');
        Route::get('/quotation/print/{memberId}', [LoanController::class, 'printQuotation'])->name('quotation.print');
        Route::post('/store', [LoanController::class, 'store'])->name('store')->middleware('can:loans.create');
        Route::post('/{id}/approve', [LoanController::class, 'approve'])->name('approve')->middleware('can:loans.approve');
        Route::post('/{id}/reject', [LoanController::class, 'reject'])->name('reject')->middleware('can:loans.approve');
        Route::get('/{loan}/settle', [LoanController::class, 'settlementForm'])->name('settlement.form');
        Route::post('/{loan}/settle', [LoanController::class, 'settle'])->name('settle')->middleware('can:loans.settle');
        Route::get('/settlements/{settlement}', [LoanController::class, 'settlementShow'])->name('settlement.show');
        Route::post('/penalties', [LoanController::class, 'applyDelayPenalties'])->name('penalties')->middleware('can:loans.settle');
        Route::delete('/{id}', [LoanController::class, 'destroy'])->name('destroy')->middleware('can:loans.manage');
        Route::get('/department-batch', [LoanController::class, 'departmentBatchView'])->name('department_batch')->middleware('can:loans.view');
        Route::post('/department-batch/save', [LoanController::class, 'saveDepartmentBatch'])->name('department_batch.save')->middleware('can:loans.manage');
        Route::post('/department-batch/settle-selected', [LoanController::class, 'settleSelectedBatch'])->name('department_batch.settle_selected')->middleware('can:loans.manage');
        Route::get('/department-batch/export-excel', [LoanController::class, 'exportDepartmentBatchExcel'])->name('department_batch.export_excel')->middleware('can:loans.view');
        Route::get('/installments/import-report', [LoanController::class, 'installmentsImportReport'])->name('installments.import_report')->middleware('can:loans.view');
        Route::get('/installments/upload', [LoanController::class, 'uploadExcelView'])->name('installments.upload_view')->middleware('can:loans.manage');
        Route::post('/installments/upload', [LoanController::class, 'processExcelUpload'])->name('installments.process_upload')->middleware('can:loans.manage');
        Route::get('/installments/download-template', [LoanController::class, 'downloadInstallmentsTemplate'])->name('installments.download_template')->middleware('can:loans.manage');
        Route::post('/installments/{id}/update', [LoanController::class, 'updateInstallment'])->name('installments.update')->middleware('can:loans.manage');
        Route::get('/{loan}/installments-report', [LoanController::class, 'installmentsReport'])->name('installments_report');
        Route::post('/{id}/check-tracking', [LoanController::class, 'updateCheckTracking'])->name('check_tracking')->middleware('can:loans.manage');
        Route::post('/memos/loans/{loanId}/remove', [LoanController::class, 'removeLoanFromMemo'])->name('memos.loans.remove')->middleware('can:loans.create');
        Route::get('/{loan}/dossier', [LoanController::class, 'dossier'])->name('dossier')->middleware('can:loans.view');
        Route::get('/{loan}', [LoanController::class, 'show'])->name('show')->middleware('can:loans.view');
    });
    Route::get('/members/{member}/loans/create', [LoanController::class, 'create'])->name('loans.create_for_member')->middleware('can:loans.create');

    Route::prefix('benefits')->name('benefits.')->group(function () {
        Route::get('/calculate', [BenefitController::class, 'calculate'])->name('calculate')->middleware('can:benefits.view');
        Route::post('/calculate', [BenefitController::class, 'calculate'])->name('process')->middleware('can:benefits.create');
        Route::get('/member-info/{member}', [BenefitController::class, 'memberInfo'])->name('member_info')->middleware('can:benefits.view');
        Route::get('/create', [BenefitController::class, 'calculate'])->name('create')->middleware('can:benefits.create');
        Route::get('/claims', [BenefitClaimController::class, 'index'])->name('claims.index')->middleware('can:benefits.view');
        Route::get('/memos', [\App\Http\Controllers\BenefitMemoController::class, 'index'])->name('memos.index')->middleware('can:benefits.view');
        Route::post('/memos/store', [\App\Http\Controllers\BenefitMemoController::class, 'store'])->name('memos.store')->middleware('can:benefits.create');
        Route::get('/memos/{id}/print', [\App\Http\Controllers\BenefitMemoController::class, 'print'])->name('memos.print')->middleware('can:benefits.view');
        Route::post('/memos/{id}/approve', [\App\Http\Controllers\BenefitMemoController::class, 'approve'])->name('memos.approve')->middleware('can:benefits.approve');
        Route::post('/memos/claims/{claimId}/remove', [\App\Http\Controllers\BenefitMemoController::class, 'removeClaim'])->name('memos.claims.remove')->middleware('can:benefits.create');
        Route::delete('/memos/{id}', [\App\Http\Controllers\BenefitMemoController::class, 'destroy'])->name('memos.destroy');
        Route::get('/claims/retroactive', [BenefitClaimController::class, 'retroactiveDifferences'])->name('claims.retroactive')->middleware('can:benefits.view');
        Route::get('/claims/create', [BenefitClaimController::class, 'create'])->name('claims.create')->middleware('can:benefits.create');
        Route::post('/claims/preview', [BenefitClaimController::class, 'preview'])->name('claims.preview');
        Route::get('/tafqeet', [BenefitClaimController::class, 'tafqeet'])->name('tafqeet');
        Route::post('/claims', [BenefitClaimController::class, 'store'])->name('claims.store')->middleware('can:benefits.create');
        Route::get('/claims/{claim}', [BenefitClaimController::class, 'show'])->name('claims.show')->middleware('can:benefits.view');
        Route::get('/claims/{claim}/pdf', [BenefitClaimController::class, 'pdf'])->name('claims.pdf')->middleware('can:benefits.view');
        Route::get('/claims/{claim}/dossier', [BenefitClaimController::class, 'dossier'])->name('claims.dossier')->middleware('can:benefits.view');
        Route::get('/claims/{claim}/edit', [BenefitClaimController::class, 'edit'])->name('claims.edit')->middleware('can:benefits.create');
        Route::put('/claims/{claim}', [BenefitClaimController::class, 'update'])->name('claims.update')->middleware('can:benefits.create');
        Route::delete('/claims/{claim}', [BenefitClaimController::class, 'destroy'])->name('claims.destroy')->middleware('can:benefits.create');
        Route::post('/claims/{claim}/approve', [BenefitClaimController::class, 'approve'])->name('claims.approve')->middleware('can:benefits.approve');
        Route::post('/claims/{claim}/unapprove', [BenefitClaimController::class, 'unapprove'])->name('claims.unapprove')->middleware('can:benefits.approve');
        Route::post('/claims/{claim}/toggle-fraction-deduction', [BenefitClaimController::class, 'toggleFractionDeduction'])->name('claims.toggle_fraction_deduction')->middleware('can:benefits.approve');
        Route::post('/claims/{claim}/reject', [BenefitClaimController::class, 'reject'])->name('claims.reject')->middleware('can:benefits.approve');
        Route::post('/claims/{claim}/pay', [BenefitClaimController::class, 'pay'])->name('claims.pay')->middleware('can:benefits.pay');
        Route::post('/claims/{claim}/sync-snapshot', [BenefitClaimController::class, 'syncSnapshot'])->name('claims.sync_snapshot')->middleware('can:benefits.create');
        Route::get('/claims/{claim}/adjustments/create', [BenefitClaimController::class, 'createAdjustment'])->name('claims.adjustments.create')->middleware('can:benefits.create');
        Route::post('/claims/{claim}/adjustments', [BenefitClaimController::class, 'storeAdjustment'])->name('claims.adjustments.store')->middleware('can:benefits.create');

        // إدارة استرداد المزايا التأمينية المنصرفة بالزيادة للأعضاء السابقين (OVP-01)
        Route::prefix('overpayment-recoveries')->name('overpayment_recoveries.')->group(function () {
            Route::get('/', [OverpaymentRecoveryController::class, 'index'])->name('index')->middleware('can:benefits.view');
            Route::get('/create', [OverpaymentRecoveryController::class, 'create'])->name('create')->middleware('can:benefits.create');
            Route::post('/', [OverpaymentRecoveryController::class, 'store'])->name('store')->middleware('can:benefits.create');
            Route::get('/{overpaymentRecovery}', [OverpaymentRecoveryController::class, 'show'])->name('show')->middleware('can:benefits.view');
            Route::post('/{overpaymentRecovery}/approve', [OverpaymentRecoveryController::class, 'approve'])->name('approve')->middleware('can:benefits.approve');
            Route::post('/{overpaymentRecovery}/payment', [OverpaymentRecoveryController::class, 'recordPayment'])->name('payment')->middleware('can:benefits.pay');
            Route::post('/{overpaymentRecovery}/refer-to-legal', [OverpaymentRecoveryController::class, 'referToLegal'])->name('refer_to_legal')->middleware('can:benefits.create');

            // مستندات الطباعة الرسمية المكتفية ذاتياً
            Route::get('/{overpaymentRecovery}/print-memo', [OverpaymentRecoveryController::class, 'printMemo'])->name('print_memo')->middleware('can:benefits.view');
            Route::get('/{overpaymentRecovery}/print-demand-notice', [OverpaymentRecoveryController::class, 'printDemandNotice'])->name('print_demand_notice')->middleware('can:benefits.view');
            Route::get('/{overpaymentRecovery}/print-installments', [OverpaymentRecoveryController::class, 'printInstallmentsAgreement'])->name('print_installments')->middleware('can:benefits.view');
            Route::get('/{overpaymentRecovery}/print-legal-referral', [OverpaymentRecoveryController::class, 'printLegalReferral'])->name('print_legal_referral')->middleware('can:benefits.view');
        });
    });

    Route::get('/vouchers/{voucher}/print', [VoucherController::class, 'print'])->name('vouchers.print')->middleware('can:vouchers.view');
    Route::get('/vouchers', [VoucherController::class, 'index'])->name('vouchers.index')->middleware('can:vouchers.view');
    Route::get('/vouchers/create', [VoucherController::class, 'create'])->name('vouchers.create')->middleware('can:vouchers.manage');
    Route::post('/vouchers', [VoucherController::class, 'store'])->name('vouchers.store')->middleware('can:vouchers.manage');
    Route::get('/vouchers/{voucher}', [VoucherController::class, 'show'])->name('vouchers.show')->middleware('can:vouchers.view');
    Route::get('/vouchers/{voucher}/edit', [VoucherController::class, 'edit'])->name('vouchers.edit')->middleware('can:vouchers.manage');
    Route::put('/vouchers/{voucher}', [VoucherController::class, 'update'])->name('vouchers.update')->middleware('can:vouchers.manage');
    Route::delete('/vouchers/{voucher}', [VoucherController::class, 'destroy'])->name('vouchers.destroy')->middleware('can:vouchers.manage');
    Route::get('/voucher-types', [VoucherTypeController::class, 'index'])->name('voucher-types.index')->middleware('can:vouchers.view');
    Route::post('/voucher-types', [VoucherTypeController::class, 'store'])->name('voucher-types.store')->middleware('can:settings.rules.manage');
    Route::put('/voucher-types/{voucher_type}', [VoucherTypeController::class, 'update'])->name('voucher-types.update')->middleware('can:settings.rules.manage');
    Route::delete('/voucher-types/{voucher_type}', [VoucherTypeController::class, 'destroy'])->name('voucher-types.destroy')->middleware('can:settings.rules.manage');
    Route::get('/payment-methods', [PaymentMethodController::class, 'index'])->name('payment-methods.index')->middleware('can:settings.view');
    Route::post('/payment-methods', [PaymentMethodController::class, 'store'])->name('payment-methods.store')->middleware('can:settings.mappings.manage');
    Route::put('/payment-methods/{payment_method}', [PaymentMethodController::class, 'update'])->name('payment-methods.update')->middleware('can:settings.mappings.manage');
    Route::delete('/payment-methods/{payment_method}', [PaymentMethodController::class, 'destroy'])->name('payment-methods.destroy')->middleware('can:settings.mappings.manage');
    Route::resource('checkbooks', CheckbookController::class)->except(['index', 'show'])->middleware('can:manage-checkbooks');
    Route::resource('checkbooks', CheckbookController::class)->only(['index', 'show'])->middleware('can:checks.view');
    Route::get('/checkbooks/{checkbook}/next-check-number', [CheckbookController::class, 'nextCheckNumber'])->name('checkbooks.next_check_number');

    Route::prefix('checks')->name('checks.')->group(function () {
        Route::get('/', [CheckController::class, 'index'])->name('index')->middleware('can:checks.view');
        Route::post('/{check}/approve', [CheckController::class, 'approve'])->name('approve')->middleware('can:checks.approve');
        Route::post('/{check}/deliver', [CheckController::class, 'deliver'])->name('deliver')->middleware('can:checks.deliver');
        Route::post('/{check}/review-bank', [CheckController::class, 'reviewBank'])->name('review_bank')->middleware('can:checks.review_bank');
        Route::post('/{check}/clear', [CheckController::class, 'clear'])->name('clear')->middleware('can:checks.clear');
        Route::post('/{check}/return', [CheckController::class, 'returnCheck'])->name('return')->middleware('can:checks.return');
        Route::post('/{check}/cancel', [CheckController::class, 'cancel'])->name('cancel')->middleware('can:checks.cancel');
        Route::post('/{check}/replace', [CheckController::class, 'replace'])->name('replace')->middleware('can:checks.replace');
        Route::post('/{check}/tracking', [CheckController::class, 'updateTracking'])->name('tracking')->middleware('can:checks.issue');
    });

    Route::get('/financial-periods/{id}/closing', [FinancialPeriodController::class, 'closingWizard'])->name('financial-periods.closing')->middleware('can:financial_period.close');
    Route::get('/financial-periods/{id}/dossier', [FinancialPeriodController::class, 'dossier'])->name('financial-periods.dossier')->middleware('can:financial_period.view');
    Route::post('/financial-periods/{id}/execute-closing', [FinancialPeriodController::class, 'executeClosing'])->name('financial-periods.execute-closing')->middleware('can:financial_period.close');
    Route::post('/financial-periods/{id}/reopen', [FinancialPeriodController::class, 'reopenPeriod'])->name('financial-periods.reopen')->middleware('can:financial_period.reopen');
    Route::resource('financial-periods', FinancialPeriodController::class)->except(['index', 'show'])->middleware('can:financial_period.close');
    Route::resource('financial-periods', FinancialPeriodController::class)->only(['index', 'show'])->middleware('can:financial_period.view');

    Route::prefix('monthly-closings')->name('monthly_closings.')->group(function () {
        Route::get('/', [MonthlyClosingController::class, 'index'])->name('index')->middleware('can:financial_period.view');
        Route::post('/initialize', [MonthlyClosingController::class, 'initializeYear'])->name('initialize')->middleware('can:financial_period.close');
        Route::get('/{monthlyClosing}', [MonthlyClosingController::class, 'show'])->name('show')->middleware('can:financial_period.view');
        Route::post('/{monthlyClosing}/execute', [MonthlyClosingController::class, 'executeClosing'])->name('execute')->middleware('can:financial_period.close');
        Route::post('/{monthlyClosing}/reopen', [MonthlyClosingController::class, 'reopen'])->name('reopen')->middleware('can:financial_period.reopen');
        Route::get('/{monthlyClosing}/print', [MonthlyClosingController::class, 'printReport'])->name('print')->middleware('can:financial_period.view');
    });

    Route::prefix('banks')->name('banks.')->middleware('can:bank_reconciliation.view')->group(function () {
        Route::get('/', [BankController::class, 'index'])->name('index');
        Route::post('/store', [BankController::class, 'storeBank'])->name('store')->middleware('can:bank_reconciliation.manage');
        Route::post('/checkbooks/store', [BankController::class, 'storeCheckbook'])->name('checkbooks.store')->middleware('can:checks.issue');
        Route::post('/{bank}/return-rates', [BankController::class, 'storeReturnRate'])->name('return_rates.store')->middleware('can:bank_reconciliation.manage');
        Route::get('/export-all', [BankController::class, 'exportAllData'])->name('export.all');
    });

    Route::get('/accounting/accounts', [AccountController::class, 'index'])->name('accounts.index')->middleware('can:accounts.view');
    Route::post('/accounting/accounts', [AccountController::class, 'store'])->name('accounts.store')->middleware('can:accounts.manage');
    Route::put('/accounting/accounts/{id}', [AccountController::class, 'update'])->name('accounts.update')->middleware('can:accounts.manage');
    Route::delete('/accounting/accounts/{account}', [AccountController::class, 'destroy'])->name('accounts.destroy')->middleware('can:accounts.manage');

    Route::get('/journal-entries', [JournalEntryController::class, 'index'])->name('journal_entries.index')->middleware('can:journal_entry.view');
    Route::get('/journal-entries/create', [JournalEntryController::class, 'create'])->name('journal_entries.create')->middleware('can:journal_entry.create');
    Route::post('/journal-entries', [JournalEntryController::class, 'store'])->name('journal_entries.store')->middleware('can:journal_entry.create');
    Route::delete('/journal-entries/{id}', [JournalEntryController::class, 'destroy'])->name('journal_entries.destroy')->middleware('can:journal_entry.delete');
    Route::post('/journal-entries/{id}/reverse', [JournalEntryController::class, 'destroy'])->name('journal_entries.reverse')->middleware('can:journal_entry.reverse');

    Route::get('/accounting/vouchers/{id}/print', function ($id) {
        $entry = JournalEntry::with(['lines.account'])->findOrFail($id);
        $lawText = request('law_text', '');

        return view('accounting.vouchers.print', compact('entry', 'lawText'));
    })->name('accounting.voucher.print');

    // سجل الأصول الثابتة والإهلاك السنوي التاريخي (AST-DEP-01)
    Route::prefix('fixed-assets')->name('fixed-assets.')->group(function () {
        Route::get('/', [FixedAssetController::class, 'index'])->name('index')->middleware('can:financial.view');
        Route::post('/', [FixedAssetController::class, 'store'])->name('store')->middleware('can:financial.post');
        Route::get('/print-register', [FixedAssetController::class, 'printRegister'])->name('print-register')->middleware('can:financial.view');
        Route::post('/post-depreciation', [FixedAssetController::class, 'postDepreciation'])->name('post-depreciation')->middleware('can:financial.post');
        Route::get('/{asset}', [FixedAssetController::class, 'show'])->name('show')->middleware('can:financial.view');
        Route::put('/{asset}', [FixedAssetController::class, 'update'])->name('update')->middleware('can:financial.post');
        Route::delete('/{asset}', [FixedAssetController::class, 'destroy'])->name('destroy')->middleware('can:financial.post');
        Route::get('/{asset}/print', [FixedAssetController::class, 'printAsset'])->name('print')->middleware('can:financial.view');
    });

    Route::prefix('bank-reconciliations')->name('bank_reconciliations.')->middleware('can:bank_reconciliation.view')->group(function () {
        Route::get('/', [BankReconciliationController::class, 'index'])->name('index')->middleware('can:bank_reconciliation.view');
        Route::get('/create', [BankReconciliationController::class, 'create'])->name('create')->middleware('can:bank_reconciliation.manage');
        Route::post('/store', [BankReconciliationController::class, 'store'])->name('store')->middleware('can:bank_reconciliation.manage');
        Route::get('/{id}/workspace', [BankReconciliationController::class, 'workspace'])->name('workspace')->middleware('can:bank_reconciliation.view');
        Route::post('/{id}/add-manual-line', [BankReconciliationController::class, 'addManualLine'])->name('add_line')->middleware('can:bank_reconciliation.manage');
        Route::post('/{id}/add-bulk-lines', [BankReconciliationController::class, 'addBulkLines'])->name('add_bulk_lines')->middleware('can:bank_reconciliation.manage');
        Route::delete('/{id}/lines/{lineId}', [BankReconciliationController::class, 'deleteLine'])->name('delete_line')->middleware('can:bank_reconciliation.manage');
        Route::put('/{id}/lines/{lineId}', [BankReconciliationController::class, 'updateLine'])->name('update_line')->middleware('can:bank_reconciliation.manage');
        Route::post('/{id}/upload-excel', [BankReconciliationController::class, 'uploadExcel'])->name('upload_excel')->middleware('can:bank_reconciliation.manage');
        Route::get('/download-template', [BankReconciliationController::class, 'downloadTemplate'])->name('download_template')->middleware('can:bank_reconciliation.view');
        Route::post('/match-action', [BankReconciliationController::class, 'matchAction'])->name('match_action')->middleware('can:bank_reconciliation.manage');
        Route::post('/{id}/auto-match', [BankReconciliationController::class, 'autoMatch'])->name('auto_match')->middleware('can:bank_reconciliation.manage');
        Route::post('/{id}/close', [BankReconciliationController::class, 'closeStatement'])->name('close')->middleware('can:bank_reconciliation.manage');
        Route::delete('/{id}', [BankReconciliationController::class, 'destroy'])->name('destroy')->middleware('can:bank_reconciliation.manage');
        Route::post('/{id}/bulk-adjustments', [BankReconciliationController::class, 'generateBulkAdjustments'])->name('bulk_adjustments')->middleware('can:bank_reconciliation.manage');
        Route::post('/{id}/reopen', [BankReconciliationController::class, 'reopenStatement'])->name('reopen')->middleware('can:bank_reconciliation.reopen');
        Route::get('/{id}/print-report', [BankReconciliationController::class, 'printReport'])->name('print_report')->middleware('can:bank_reconciliation.view');
    });

    Route::prefix('reports')->name('reports.')->middleware('can:reports.view')->group(function () {
        Route::get('/', [\App\Http\Controllers\Reports\ReportEngineController::class, 'index'])->name('index');
        Route::get('/dashboard', [\App\Http\Controllers\Reports\ReportEngineController::class, 'dashboard'])->name('dashboard')->middleware('can:reports.dashboard.view');
        Route::post('/dashboard/pdf', [\App\Http\Controllers\Reports\ReportEngineController::class, 'exportDashboardPdf'])->name('dashboard.pdf')->middleware('can:reports.dashboard.view');
        Route::get('/downloads/{id}', [\App\Http\Controllers\Reports\ReportEngineController::class, 'download'])->name('download');
        Route::get('/export-status/{id}', [\App\Http\Controllers\Reports\ReportEngineController::class, 'exportStatus'])->name('export_status');
        Route::get('/trial-balance', [FinancialReportController::class, 'trialBalance'])->name('trial_balance');
        Route::get('/general-ledger', [FinancialReportController::class, 'generalLedger'])->name('general_ledger');
        Route::get('/ledger', [FinancialReportController::class, 'generalLedger'])->name('ledger');
        Route::get('/income-statement', [FinancialReportController::class, 'incomeStatement'])->name('income_statement');
        Route::get('/trial-balance/export', [FinancialReportController::class, 'exportTrialBalanceExcel'])->name('trial_balance.export')->middleware('can:reports.export');
        Route::get('/general-ledger/export', [FinancialReportController::class, 'exportGeneralLedgerExcel'])->name('general_ledger.export')->middleware('can:reports.export');
        Route::get('/income-statement/export', [FinancialReportController::class, 'exportIncomeStatementExcel'])->name('income_statement.export')->middleware('can:reports.export');
        Route::get('/journal', [ReportController::class, 'journalReport'])->name('journal');
        Route::get('/balance-sheet', [ReportController::class, 'balanceSheetReport'])->name('balance_sheet');
        Route::get('/treasury', [TreasuryReportController::class, 'index'])->name('treasury');
        Route::get('/annual', [AnnualReportController::class, 'index'])->name('annual');
        Route::get('/checks', [ReportController::class, 'checksReport'])->name('checks');
        Route::get('/checkbooks', [ReportController::class, 'checkbooksReport'])->name('checkbooks');
        Route::get('/data-gaps', [ReportController::class, 'dataGaps'])->name('data_gaps');
        Route::get('/subscription-audit', [ReportController::class, 'subscriptionAudit'])->name('subscription_audit');
        // السطر الجديد الخاص بتقرير الفروق
        Route::get('/subscription-arrears', [ReportController::class, 'subscriptionArrears'])->name('subscription_arrears');

        // تقرير التدقيق الجنائي لتواريخ التعيين والاشتراك (256 عضواً)
        Route::get('/member-dates-audit/export', [ReportController::class, 'exportMemberDatesAuditExcel'])->name('member_dates_audit.export');

        // مركز بناء التقارير المخصصة
        Route::get('/custom-builder', [ReportController::class, 'customBuilder'])->name('custom_builder');
        Route::match(['get', 'post'], '/custom-builder/generate', [ReportController::class, 'generateCustomReport'])->name('custom_builder.generate');
        Route::get('/custom-builder/export', [ReportController::class, 'exportCustomReport'])->name('custom_builder.export')->middleware('can:reports.export');
        Route::get('/custom-builder/print', [ReportController::class, 'printCustomReport'])->name('custom_builder.print');

        // REPX: محرك التقارير الديناميكي المقيد (Dynamic Query Reports)
        Route::prefix('query')->name('query.')->group(function () {
            Route::get('/fields', [DynamicReportController::class, 'indexFields'])->name('fields');
            Route::get('/builder', [DynamicReportController::class, 'builder'])->name('builder')->middleware('can:reports.query.run');
            Route::post('/run', [DynamicReportController::class, 'run'])->name('run')->middleware('can:reports.query.run');
            Route::get('/saved-views', [DynamicReportController::class, 'savedViews'])->name('saved_views.index');
            Route::post('/saved-views', [DynamicReportController::class, 'storeSavedView'])->name('saved_views.store')->middleware('can:reports.query.save');
            Route::post('/saved-views/{id}/share', [DynamicReportController::class, 'shareSavedView'])->name('saved_views.share')->middleware('can:reports.query.share');
            Route::delete('/saved-views/{id}', [DynamicReportController::class, 'destroySavedView'])->name('saved_views.destroy');
            Route::get('/sensitive-fields', [DynamicReportController::class, 'sensitiveFields'])->name('sensitive_fields')->middleware('can:reports.sensitive.view');
        });

        // REPX-03: محرك الإسقاط للمستحقات المستقبلية (Benefit Projection Engine)
        Route::prefix('projection')->name('projection.')->group(function () {
            Route::get('/', [ProjectionReportController::class, 'create'])->name('create');
            Route::post('/run', [ProjectionReportController::class, 'project'])->name('run');
        });

        // التقارير والنماذج الرقابية (FRA Regulatory Forms - قرار 548 لسنة 1994)
        Route::prefix('regulatory')->name('regulatory.')->group(function () {
            Route::get('/', [RegulatoryReportController::class, 'index'])->name('index');
            Route::get('/form-2', [RegulatoryReportController::class, 'form2'])->name('form2');
            Route::post('/form-2/save', [RegulatoryReportController::class, 'saveForm2'])->name('form2.save');
            Route::get('/form-2/print', [RegulatoryReportController::class, 'printForm2'])->name('form2.print');
            Route::get('/form-2/export', [RegulatoryReportController::class, 'exportForm2'])->name('form2.export')->middleware('can:reports.export');
            Route::get('/form-6', [RegulatoryReportController::class, 'form6'])->name('form6');
            Route::post('/form-6/save', [RegulatoryReportController::class, 'saveForm6'])->name('form6.save');
            Route::get('/form-6/print', [RegulatoryReportController::class, 'printForm6'])->name('form6.print');
            Route::get('/form-6/export', [RegulatoryReportController::class, 'exportForm6'])->name('form6.export')->middleware('can:reports.export');
        });

        // مسارات محرك التقارير الموحد (SANAD_REPORTS_02_ENGINE)
        Route::get('/{key}', [\App\Http\Controllers\Reports\ReportEngineController::class, 'show'])->name('show')->where('key', '[a-zA-Z0-9_\-\.]+');
        Route::get('/{key}/export/{format}', [\App\Http\Controllers\Reports\ReportEngineController::class, 'export'])->name('export')->where('key', '[a-zA-Z0-9_\-\.]+')->where('format', 'pdf|xlsx|csv');
        Route::post('/{key}/freeze', [\App\Http\Controllers\Reports\ReportEngineController::class, 'freezeSnapshot'])->name('freeze')->where('key', '[a-zA-Z0-9_\-\.]+');
    });

    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index')->middleware('can:audit_logs.view');
    Route::post('/audit-logs/verify-integrity', [AuditLogController::class, 'verifyIntegrity'])->name('audit-logs.verify_integrity')->middleware('can:forensic_audit.run');

    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('/', [SettingController::class, 'index'])->name('index')->middleware('can:settings.view');
        Route::post('/update', [SettingController::class, 'update'])->name('update')->middleware('can:settings.globals.manage');

        // مركز إدارة الصندوق المرن والقواعد اللائحية والخريطة المحاسبية
        Route::prefix('fund')->name('fund.')->group(function () {
            Route::get('/', [FundSettingsController::class, 'index'])->name('index')->middleware('can:settings.view');
            Route::post('/profile', [FundSettingsController::class, 'updateProfile'])->name('profile.update')->middleware('can:settings.rules.manage');
            Route::post('/rules', [FundSettingsController::class, 'updateRules'])->name('rules.update')->middleware('can:settings.rules.manage');
            Route::post('/mappings', [FundSettingsController::class, 'updateAccountingMappings'])->name('mappings.update')->middleware('can:settings.mappings.manage');
            Route::post('/signers', [FundSettingsController::class, 'updateSigners'])->name('signers.update')->middleware('can:settings.signers.manage');
            Route::put('/bylaw-versions/{id}/regulatory-dates', [FundSettingsController::class, 'updateBylawRegulatoryDates'])->name('bylaw_versions.regulatory_dates')->middleware('can:settings.rules.manage');
        });

        // المسار الجديد الخاص بتسجيل الثوابت العامة في الأرشيف
        Route::post('/globals', [SettingController::class, 'storeGlobalArchive'])->name('globals.store')->middleware('can:settings.globals.manage');

        // أدوات السجل المرجعي وبيئة الاختبار والاسترجاع الذري
        Route::get('/reference-doc', [SettingController::class, 'downloadReferenceDoc'])->name('reference_doc.download')->middleware('can:settings.view');
        Route::post('/sandbox/empty', [SettingController::class, 'emptySettingsSandbox'])->name('sandbox.empty')->middleware('can:settings.globals.manage');
        Route::post('/sandbox/restore', [SettingController::class, 'restoreSettingsSnapshot'])->name('sandbox.restore')->middleware('can:settings.globals.manage');

        Route::get('/signatures', [ReportSignatureController::class, 'index'])->name('signatures.index')->middleware('can:settings.view');
        Route::post('/signatures', [ReportSignatureController::class, 'store'])->name('signatures.store')->middleware('can:settings.signatures.manage');
        Route::put('/signatures/{id}', [ReportSignatureController::class, 'update'])->name('signatures.update')->middleware('can:settings.signatures.manage');
        Route::delete('/signatures/{id}', [ReportSignatureController::class, 'destroy'])->name('signatures.destroy')->middleware('can:settings.signatures.manage');
        Route::post('/signatures/sync-fund-profile', [ReportSignatureController::class, 'syncFundProfile'])->name('signatures.sync_fund_profile')->middleware('can:settings.signatures.manage');
        Route::post('/secondment', [SettingController::class, 'storeSecondment'])->name('secondment.store')->middleware('can:settings.secondment.manage');
        Route::put('/secondment/{id}', [SettingController::class, 'updateSecondment'])->name('secondment.update')->middleware('can:settings.secondment.manage');
        Route::delete('/secondment/{id}', [SettingController::class, 'destroySecondment'])->name('secondment.destroy')->middleware('can:settings.secondment.manage');

        // مسارات شرائح اشتراكات الأعضاء الفعلية (SG-03: contribution_rates)
        Route::post('/contribution-rates', [SettingController::class, 'storeContributionRate'])->name('contributionRates.store')->middleware('can:settings.globals.manage');
        Route::put('/contribution-rates/{id}', [SettingController::class, 'updateContributionRate'])->name('contributionRates.update')->middleware('can:settings.globals.manage');
        Route::delete('/contribution-rates/{id}', [SettingController::class, 'destroyContributionRate'])->name('contributionRates.destroy')->middleware('can:settings.globals.manage');
        Route::post('/exit-age', [SettingController::class, 'storeExitAge'])->name('exitAge.store')->middleware('can:settings.exit_age.manage');
        Route::put('/exit-age/{id}', [SettingController::class, 'updateExitAge'])->name('exitAge.update')->middleware('can:settings.exit_age.manage');
        Route::delete('/exit-age/{id}', [SettingController::class, 'destroyExitAge'])->name('exitAge.destroy')->middleware('can:settings.exit_age.manage');

        // مسارات رسوم الانضمام (تم نقلها لتكون تحت مسمى الإعدادات رسمياً) (SG-05 & SG-10)
        Route::post('/membership-fees', [SettingController::class, 'storeMembershipFee'])->name('membershipFees.store')->middleware('can:settings.membership_fees.manage');
        Route::put('/membership-fees/batch', [SettingController::class, 'batchUpdateMembershipFees'])->name('membershipFees.batchUpdate')->middleware('can:settings.membership_fees.manage');
        Route::put('/membership-fees/{id}', [SettingController::class, 'updateMembershipFee'])->name('membershipFees.update')->middleware('can:settings.membership_fees.manage');
        Route::delete('/membership-fees/{id}', [SettingController::class, 'destroyMembershipFee'])->name('membershipFees.destroy')->middleware('can:settings.membership_fees.manage');
        // مسارات الدراسات الاكتوارية
        Route::post('/actuarial-studies', [ActuarialStudyController::class, 'store'])->name('actuarialStudies.store')->middleware('can:settings.studies.manage');
        Route::put('/actuarial-studies/{id}', [ActuarialStudyController::class, 'update'])->name('actuarialStudies.update')->middleware('can:settings.studies.manage');

        // مسارات قاموس مصطلحات ومسميات النظام (SET-TERM)
        Route::post('/terminologies/update', [SettingController::class, 'updateTerminologies'])->name('terminologies.update')->middleware('can:settings.rules.manage');
        Route::post('/terminologies/reset/{id}', [SettingController::class, 'resetTerminology'])->name('terminologies.reset')->middleware('can:settings.rules.manage');

        // مسارات إدارة ديباجات خطابات الصرف والموعد النهائي للتقارير الرقابية (من الإعدادات فقط)
        Route::put('/disbursement-letters/{template}', [DisbursementLetterTemplateController::class, 'update'])->name('disbursement_letters.update')->middleware('can:settings.rules.manage');
        Route::post('/disbursement-letters/{template}/reset', [DisbursementLetterTemplateController::class, 'reset'])->name('disbursement_letters.reset')->middleware('can:settings.rules.manage');
        Route::post('/regulatory-deadline', [DisbursementLetterTemplateController::class, 'updateRegulatoryDeadline'])->name('regulatory_deadline.update')->middleware('can:settings.rules.manage');
    });

    // الشاشة المستقلة لإدارة اللوائح والدراسات الاكتوارية وملفاتها الشاملة
    Route::post('/actuarial-studies/{id}/approve', [ActuarialStudyController::class, 'approve'])->name('actuarial_studies.approve')->middleware('can:settings.studies.manage');
    Route::resource('actuarial-studies', ActuarialStudyController::class)->names('actuarial_studies')->except(['index', 'show'])->middleware('can:settings.studies.manage');
    Route::resource('actuarial-studies', ActuarialStudyController::class)->names('actuarial_studies')->only(['index', 'show'])->middleware('can:settings.view');

    // مسارات إدارة أنواع المزايا التأمينية وحالات الصرف (خارج مجموعة settings لمنع تكرار البادئة)
    Route::post('/benefit-types', [SettingController::class, 'storeBenefitType'])->name('benefitTypes.store')->middleware(['auth', 'can:settings.benefit_types.manage']);
    Route::put('/benefit-types/{id}', [SettingController::class, 'updateBenefitType'])->name('benefitTypes.update')->middleware(['auth', 'can:settings.benefit_types.manage']);
    Route::delete('/benefit-types/{id}', [SettingController::class, 'destroyBenefitType'])->name('benefitTypes.destroy')->middleware(['auth', 'can:settings.benefit_types.manage']);
    Route::post('/benefit-types/restore-defaults', [SettingController::class, 'restoreDefaultBenefitTypes'])->name('benefitTypes.restoreDefaults')->middleware(['auth', 'can:settings.benefit_types.manage']);

    // إعدادات الميزة التأمينية والشرائح العمرية (INS-01)
    Route::prefix('insurance-settings')->name('insurance.settings.')->group(function () {
        Route::get('/', [InsuranceSettingController::class, 'index'])->name('index')->middleware('can:settings.view');
        Route::post('/', [InsuranceSettingController::class, 'store'])->name('store')->middleware('can:settings.rules.manage');
        Route::delete('/{setting}', [InsuranceSettingController::class, 'destroy'])->name('destroy')->middleware('can:settings.rules.manage');
    });

    // بدلات ومكافآت إدارة الصندوق (MGT-ALL-01)
    Route::prefix('management-allowances')->name('management-allowances.')->group(function () {
        Route::get('/', [ManagementAllowanceController::class, 'index'])->name('index')->middleware('can:settings.view');
        Route::post('/', [ManagementAllowanceController::class, 'store'])->name('store')->middleware('can:settings.rules.manage');
        Route::put('/{allowance}', [ManagementAllowanceController::class, 'update'])->name('update')->middleware('can:settings.rules.manage');
        Route::delete('/{allowance}', [ManagementAllowanceController::class, 'destroy'])->name('destroy')->middleware('can:settings.rules.manage');
        Route::post('/{allowance}/assignments', [ManagementAllowanceController::class, 'storeAssignment'])->name('assignments.store')->middleware('can:settings.rules.manage');
        Route::put('/{allowance}/assignments/reorder', [ManagementAllowanceController::class, 'reorderAssignments'])->name('assignments.reorder')->middleware('can:settings.rules.manage');
        Route::delete('/assignments/{assignment}', [ManagementAllowanceController::class, 'destroyAssignment'])->name('assignments.destroy')->middleware('can:settings.rules.manage');
        Route::post('/batches/generate', [ManagementAllowanceController::class, 'generateBatch'])->name('batches.generate')->middleware('can:settings.rules.manage');
        Route::put('/batches/{batch}/reorder', [ManagementAllowanceController::class, 'reorderBatchItems'])->name('batches.reorder')->middleware('can:settings.rules.manage');
        Route::post('/batches/{batch}/approve', [ManagementAllowanceController::class, 'approveBatch'])->name('batches.approve')->middleware('can:settings.rules.manage');
        Route::post('/batches/{batch}/pay', [ManagementAllowanceController::class, 'payBatch'])->name('batches.pay')->middleware('can:financial.post');
        Route::get('/batches/{batch}/print', [ManagementAllowanceController::class, 'printBatch'])->name('batches.print')->middleware('can:settings.view');
        Route::delete('/batches/{batch}', [ManagementAllowanceController::class, 'destroyBatch'])->name('batches.destroy')->middleware('can:settings.rules.manage');
    });

    Route::middleware('can:users.manage')->group(function () {
        Route::get('/settings/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/settings/users-list', [UserController::class, 'index'])->name('settings.users.index');
        Route::post('/settings/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/settings/users/{id}/roles', [UserController::class, 'updateRoles'])->name('users.update_roles');
        Route::put('/settings/users/{id}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset_password');
        Route::delete('/settings/users/{id}', [UserController::class, 'destroy'])->name('users.destroy');
    });

    Route::middleware('can:settings.branding.manage')->group(function () {
        Route::get('/branding', [BrandingIdentityController::class, 'index'])->name('branding.index');
        Route::get('/branding/preview', [BrandingIdentityController::class, 'comparisonPreview'])->name('branding.preview');
        Route::post('/branding/themes/activate/{theme}', [BrandingIdentityController::class, 'activateTheme'])->name('branding.theme.activate');
        Route::post('/branding/themes/preview/{theme}', [BrandingIdentityController::class, 'previewTheme'])->name('branding.theme.preview');
        Route::post('/branding/themes/reset-preview', [BrandingIdentityController::class, 'resetPreview'])->name('branding.theme.reset_preview');
        Route::post('/branding/layout-mode', [BrandingIdentityController::class, 'switchLayout'])->name('branding.layout.switch');
    });

    Route::prefix('settings/backups')->name('settings.backups.')->middleware('can:settings.backups.manage')->group(function () {
        Route::get('/', [BackupController::class, 'index'])->name('index');
        Route::post('/create', [BackupController::class, 'create'])->name('create');
        Route::get('/download/{filename}', [BackupController::class, 'download'])->name('download');
        Route::post('/restore/{filename}', [BackupController::class, 'restore'])->name('restore');
        Route::post('/upload-restore', [BackupController::class, 'uploadAndRestore'])->name('upload_restore');
        Route::delete('/delete/{filename}', [BackupController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('archive')->name('attachments.')->group(function () {
        Route::get('/', [AttachmentController::class, 'index'])->name('index');
        Route::post('/store', [AttachmentController::class, 'store'])->name('store');
        Route::get('/preview/{id}', [AttachmentController::class, 'preview'])->name('preview');
        Route::get('/download/{id}', [AttachmentController::class, 'download'])->name('download');
        Route::delete('/destroy/{id}', [AttachmentController::class, 'destroy'])->name('destroy');
    });

    Route::middleware('can:governance.view')->group(function () {
        Route::get('/board-members/print', [BoardMemberController::class, 'print'])->name('board-members.print');
        Route::get('/board-members', [BoardMemberController::class, 'index'])->name('board-members.index');

        Route::get('/fund-operators/print', [FundOperatorController::class, 'print'])->name('fund-operators.print')->middleware('can:view-fund-operators');
        Route::get('/fund-operators', [FundOperatorController::class, 'index'])->name('fund-operators.index')->middleware('can:view-fund-operators');

        Route::get('/meeting-minutes/{meetingMinute}/print', [MeetingMinuteController::class, 'printMinute'])->name('meeting-minutes.print');
        Route::get('/meeting-minutes', [MeetingMinuteController::class, 'index'])->name('meeting-minutes.index');
    });

    Route::middleware('can:governance.manage')->group(function () {
        Route::post('/board-members/reorder', [BoardMemberController::class, 'reorder'])->name('board-members.reorder');
        Route::resource('board-members', BoardMemberController::class)->except(['index', 'show']);

        Route::post('/fund-operators/reorder', [FundOperatorController::class, 'reorder'])->name('fund-operators.reorder')->middleware('can:manage-fund-operators');
        Route::resource('fund-operators', FundOperatorController::class)->except(['index', 'show'])->middleware('can:manage-fund-operators');

        Route::resource('meeting-minutes', MeetingMinuteController::class)->except(['index', 'show']);
    });

    Route::middleware('can:governance.view')->group(function () {
        Route::get('/board-members/{board_member}', [BoardMemberController::class, 'show'])->name('board-members.show');
        Route::get('/fund-operators/{fund_operator}', [FundOperatorController::class, 'show'])->name('fund-operators.show')->middleware('can:view-fund-operators');
        Route::get('/meeting-minutes/{meeting_minute}', [MeetingMinuteController::class, 'show'])->name('meeting-minutes.show');
    });

    Route::prefix('investments')->name('investments.')->group(function () {
        Route::get('/', [InvestmentController::class, 'index'])->name('index')->middleware('can:investments.view');
        Route::get('/create', [InvestmentController::class, 'create'])->name('create')->middleware('can:investments.manage');
        Route::post('/', [InvestmentController::class, 'store'])->name('store')->middleware('can:investments.manage');
        Route::get('/{investment}/edit', [InvestmentController::class, 'edit'])->name('edit')->middleware('can:investments.manage');
        Route::put('/{investment}', [InvestmentController::class, 'update'])->name('update')->middleware('can:investments.manage');
        Route::delete('/{investment}', [InvestmentController::class, 'destroy'])->name('destroy')->middleware('can:investments.manage');
        Route::post('/{investment}/collect-return', [InvestmentController::class, 'collectReturn'])->name('collect_return')->middleware('can:investments.manage');
    });

    Route::get('/legal-registers', [LegalRegisterController::class, 'index'])->name('legal_registers.index')->middleware('can:registers.view');
    Route::prefix('complaints')->name('complaints.')->group(function () {
        Route::get('/', [ComplaintController::class, 'index'])->name('index')->middleware('can:registers.view');
        Route::get('/create', [ComplaintController::class, 'create'])->name('create')->middleware('can:registers.manage');
        Route::post('/', [ComplaintController::class, 'store'])->name('store')->middleware('can:registers.manage');
        Route::delete('/{complaint}', [ComplaintController::class, 'destroy'])->name('destroy')->middleware('can:registers.manage');
    });
    Route::prefix('lawsuits')->name('lawsuits.')->group(function () {
        Route::get('/', [LawsuitController::class, 'index'])->name('index')->middleware('can:registers.view');
        Route::get('/create', [LawsuitController::class, 'create'])->name('create')->middleware('can:registers.manage');
        Route::post('/', [LawsuitController::class, 'store'])->name('store')->middleware('can:registers.manage');
        Route::delete('/{lawsuit}', [LawsuitController::class, 'destroy'])->name('destroy')->middleware('can:registers.manage');
    });

    Route::prefix('compliance')->name('compliance.')->middleware('can:governance.view')->group(function () {
        Route::get('/', [ComplianceController::class, 'index'])->name('index');
        Route::get('/print', [ComplianceController::class, 'printReport'])->name('print');
        Route::get('/warning-letter/{member}', [ComplianceController::class, 'printWarningLetter'])->name('warning_letter')->middleware('can:governance.manage');
    });

    // منظومة خطابات الصرف الموجهة (بناءً على الديباجات المعتمدة من الإعدادات)
    Route::prefix('disbursement-letters')->name('disbursement_letters.')->middleware('can:reports.view')->group(function () {
        Route::get('/', [DisbursementLetterTemplateController::class, 'index'])->name('index');
        Route::get('/print', [DisbursementLetterTemplateController::class, 'print'])->name('print');
    });

    // قسم التقارير الرقابية المالية والإجراءات الشهرية والمتابعة والتنبيهات
    Route::prefix('regulatory-operations')->name('regulatory.operations.')->group(function () {
        Route::get('/', [RegulatoryOperationsController::class, 'index'])->name('index')->middleware('can:reports.view');
        Route::get('/print', [RegulatoryOperationsController::class, 'print'])->name('print')->middleware('can:reports.view');
        Route::patch('/tasks/{task}', [RegulatoryOperationsController::class, 'updateTask'])->name('tasks.update')->middleware('can:reports.export');
    });

    Route::get('/help', [HelpController::class, 'index'])->name('help.index');
    Route::get('/about', [AboutController::class, 'index'])->name('about');
    Route::post('/about/developer', [AboutController::class, 'updateDeveloper'])->name('about.developer.update')->middleware('can:settings.globals.manage');

    // //////////////////////

    /* ═══════════════════════════════════════════════════
       منصة الهجرة التاريخية والفحص الاستباقي الذكي (Cold Start Migration Toolkit)
       ═══════════════════════════════════════════════════ */
    Route::prefix('system-migration')->name('migration.')->middleware('can:settings.globals.manage')->group(function () {
        Route::get('/', [DataMigrationController::class, 'index'])->name('index');
        Route::get('/template/{type}', [DataMigrationController::class, 'downloadTemplate'])->name('template');
        Route::post('/upload/{type}', [DataMigrationController::class, 'upload'])->name('upload');
        Route::get('/batch/{id}', [DataMigrationController::class, 'show'])->name('show');
        Route::post('/batch/{id}/commit', [DataMigrationController::class, 'commit'])->name('commit');
        Route::post('/batch/{id}/recheck', [DataMigrationController::class, 'recheck'])->name('recheck');
        Route::delete('/batch/{id}/cancel', [DataMigrationController::class, 'cancel'])->name('cancel');
        Route::get('/batch/{id}/errors', [DataMigrationController::class, 'exportErrors'])->name('errors');
    });

    Route::get('/ai-dashboard', function () {
        return back()->with('info', 'ميزة مساعد الذكاء الاصطناعي قيد التطوير والتجهيز للبيئة المغلقة.');
    })->name('ai.dashboard');

    Route::post('/members/clear-import-errors', [MemberController::class, 'clearImportErrors'])->name('members.clear_errors')->middleware('can:members.manage');
});

/* ═══════════════════════════════════════════════════
نظام السمات — Routes عامة (خارج auth للسماح بالمعاينة)
═══════════════════════════════════════════════════ */

// 1. خدمة CSS لأي سمة مع كاش متقدم
Route::get('/theme/{theme:slug}.css', function (ThemeModel $theme, CssGenerator $gen) {
    $etag = '"'.md5(($theme->updated_at?->timestamp ?? 0).'-'.$theme->id).'"';
    if (request()->header('If-None-Match') === $etag) {
        return response('', 304, [
            'Content-Type' => 'text/css; charset=utf-8',
            'Cache-Control' => 'public, max-age=86400, stale-while-revalidate=604800',
            'ETag' => $etag,
        ]);
    }

    return response($gen->for($theme), 200, [
        'Content-Type' => 'text/css; charset=utf-8',
        'Cache-Control' => 'public, max-age=86400, stale-while-revalidate=604800',
        'ETag' => $etag,
    ]);
})->name('theme.css');

// 2. صفحة المعاينة الرئيسية — تعرض كل السمات
Route::get('/theme-demo', function () {
    $themes = ThemeModel::active()->ordered()->get();

    return view('theme-demo.index', compact('themes'));
})->name('theme.demo.index');

// 3. معاينة سمة واحدة بمكوّنات كاملة
Route::get('/theme-demo/{theme:slug}', function (ThemeModel $theme) {
    return view('theme-demo.show', compact('theme'));
})->name('theme.demo.show');

/* ═══════════════════════════════════════════════════
   منظومة التراخيص وبصمة الملكية الفكرية
   (مسارات عامة خارج auth لتفعيل النسخة قبل تسجيل الدخول لأول مرة)
   ═══════════════════════════════════════════════════ */
Route::get('/license/activate', [LicenseController::class, 'showActivationForm'])->name('license.activate');
Route::post('/license/activate', [LicenseController::class, 'activate'])->name('license.store')->middleware('throttle:5,1');
Route::get('/license/status', [LicenseController::class, 'status'])->name('license.status')->middleware('throttle:10,1');


// مسار اختبار أساس التقارير (بيئة local فقط)
if (app()->environment('local', 'testing')) {
    Route::get('/_reports/sample', [\App\Http\Controllers\Reports\SampleReportController::class, 'index'])->name('reports.sample');
}

