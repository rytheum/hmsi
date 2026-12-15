<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DivisionController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\EvaluationController;
use App\Http\Controllers\FeedbackAchievementController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\KasController;
use App\Http\Controllers\LetterController;
use App\Http\Controllers\MeetingController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\PeriodController;
use App\Http\Controllers\ProkerController;
use App\Http\Controllers\RecruitmentController;
use App\Http\Controllers\SettingController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $activePeriod = \App\Models\Period::active();
    $divisions = $activePeriod
        ? \App\Models\Division::query()->where('period_id', $activePeriod->id)->withCount('memberPeriods')->orderBy('name')->get()
        : collect();
    $membersCount = $activePeriod
        ? \App\Models\MemberPeriod::query()->where('period_id', $activePeriod->id)->where('status', 'aktif')->count()
        : 0;
    $prokersCount = $activePeriod
        ? \App\Models\Proker::query()->where('period_id', $activePeriod->id)->count()
        : 0;

    return view('welcome', compact('activePeriod', 'divisions', 'membersCount', 'prokersCount'));
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/password', [AuthController::class, 'showChangePassword'])->name('password.edit');
    Route::put('/password', [AuthController::class, 'updatePassword'])->name('password.update');
    Route::post('/tata-tertib/agree', [AuthController::class, 'agreeTataTertib'])->name('tata-tertib.agree');
    Route::post('/periods/switch', [PeriodController::class, 'switch'])->name('periods.switch');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/members', [MemberController::class, 'index'])->name('members.index');
    Route::middleware('period.role:ketua,wakil,sekretaris,koordinator')->group(function () {
        Route::post('/members', [MemberController::class, 'store'])->name('members.store');
        Route::put('/members/{memberPeriod}', [MemberController::class, 'update'])->name('members.update');
        Route::delete('/members/{memberPeriod}', [MemberController::class, 'destroy'])->name('members.destroy');
    });

    Route::get('/recruitments', [RecruitmentController::class, 'index'])->name('recruitments.index');
    Route::middleware('period.role:ketua,wakil,sekretaris,koordinator')->group(function () {
        Route::post('/recruitments', [RecruitmentController::class, 'store'])->name('recruitments.store');
        Route::put('/recruitments/{recruitment}', [RecruitmentController::class, 'update'])->name('recruitments.update');
        Route::delete('/recruitments/{recruitment}', [RecruitmentController::class, 'destroy'])->name('recruitments.destroy');
    });

    Route::get('/meetings', [MeetingController::class, 'index'])->name('meetings.index');
    Route::get('/meetings/{meeting}', [MeetingController::class, 'show'])->name('meetings.show');
    Route::middleware('period.role:ketua,wakil,sekretaris,koordinator')->group(function () {
        Route::post('/meetings', [MeetingController::class, 'store'])->name('meetings.store');
        Route::put('/meetings/{meeting}', [MeetingController::class, 'update'])->name('meetings.update');
        Route::delete('/meetings/{meeting}', [MeetingController::class, 'destroy'])->name('meetings.destroy');
        Route::post('/meetings/{meeting}/attendances', [MeetingController::class, 'saveAttendances'])->name('meetings.attendances.save');
    });

    Route::get('/kas', [KasController::class, 'index'])->name('kas.index');
    Route::post('/kas/{bill}/pay', [KasController::class, 'pay'])->name('kas.pay');
    Route::middleware('period.role:ketua,wakil,bendahara')->group(function () {
        Route::post('/kas/generate', [KasController::class, 'generate'])->name('kas.generate');
        Route::post('/kas/bills', [KasController::class, 'storeBill'])->name('kas.bills.store');
        Route::put('/kas/bills/{bill}', [KasController::class, 'updateBill'])->name('kas.bills.update');
        Route::delete('/kas/bills/{bill}', [KasController::class, 'destroyBill'])->name('kas.bills.destroy');
        Route::post('/kas/payments/{payment}/verify', [KasController::class, 'verify'])->name('kas.payments.verify');
    });

    Route::get('/finance', [FinanceController::class, 'index'])->name('finance.index');
    Route::middleware('period.role:ketua,wakil,bendahara')->group(function () {
        Route::post('/finance/transactions', [FinanceController::class, 'storeTransaction'])->name('finance.transactions.store');
        Route::put('/finance/transactions/{transaction}', [FinanceController::class, 'updateTransaction'])->name('finance.transactions.update');
        Route::delete('/finance/transactions/{transaction}', [FinanceController::class, 'destroyTransaction'])->name('finance.transactions.destroy');
        Route::post('/finance/fund-sources', [FinanceController::class, 'storeFundSource'])->name('finance.fund-sources.store');
        Route::put('/finance/fund-sources/{fundSource}', [FinanceController::class, 'updateFundSource'])->name('finance.fund-sources.update');
        Route::delete('/finance/fund-sources/{fundSource}', [FinanceController::class, 'destroyFundSource'])->name('finance.fund-sources.destroy');
    });

    Route::get('/prokers', [ProkerController::class, 'index'])->name('prokers.index');
    Route::get('/prokers/{proker}', [ProkerController::class, 'show'])->name('prokers.show');
    Route::middleware('period.role:ketua,wakil,sekretaris,bendahara,koordinator')->group(function () {
        Route::post('/prokers', [ProkerController::class, 'store'])->name('prokers.store');
        Route::put('/prokers/{proker}', [ProkerController::class, 'update'])->name('prokers.update');
        Route::delete('/prokers/{proker}', [ProkerController::class, 'destroy'])->name('prokers.destroy');
        Route::post('/prokers/{proker}/squad', [ProkerController::class, 'saveSquad'])->name('prokers.squad.save');
        Route::post('/prokers/{proker}/squad/members', [ProkerController::class, 'addSquadMember'])->name('prokers.squad.members.add');
        Route::delete('/squad-members/{squadMember}', [ProkerController::class, 'removeSquadMember'])->name('prokers.squad.members.remove');
        Route::post('/prokers/{proker}/partners', [ProkerController::class, 'attachPartner'])->name('prokers.partners.attach');
        Route::post('/prokers/{proker}/proposals', [ProkerController::class, 'storeProposal'])->name('prokers.proposals.store');
        Route::post('/approval-steps/{step}/sign', [ProkerController::class, 'signApprovalStep'])->name('prokers.approval-steps.sign');
        Route::post('/prokers/{proker}/budget-requests', [ProkerController::class, 'storeBudgetRequest'])->name('prokers.budget-requests.store');
        Route::delete('/budget-requests/{budgetRequest}', [ProkerController::class, 'destroyBudgetRequest'])->name('prokers.budget-requests.destroy');
        Route::post('/budget-requests/{budgetRequest}/items', [ProkerController::class, 'addBudgetItem'])->name('prokers.budget-items.store');
        Route::delete('/budget-items/{budgetItem}', [ProkerController::class, 'destroyBudgetItem'])->name('prokers.budget-items.destroy');
        Route::post('/prokers/{proker}/reports', [ProkerController::class, 'storeReport'])->name('prokers.reports.store');
        Route::patch('/reports/{report}/status', [ProkerController::class, 'updateReportStatus'])->name('prokers.reports.status');
        Route::delete('/reports/{report}', [ProkerController::class, 'destroyReport'])->name('prokers.reports.destroy');
    });

    Route::get('/letters', [LetterController::class, 'index'])->name('letters.index');
    Route::middleware('period.role:ketua,wakil,sekretaris,koordinator')->group(function () {
        Route::post('/letters', [LetterController::class, 'store'])->name('letters.store');
        Route::put('/letters/{letter}', [LetterController::class, 'update'])->name('letters.update');
        Route::delete('/letters/{letter}', [LetterController::class, 'destroy'])->name('letters.destroy');
    });

    Route::get('/documents', [DocumentController::class, 'index'])->name('documents.index');
    Route::middleware('period.role:ketua,wakil,sekretaris,bendahara,koordinator')->group(function () {
        Route::post('/documents', [DocumentController::class, 'store'])->name('documents.store');
        Route::put('/documents/{document}', [DocumentController::class, 'update'])->name('documents.update');
        Route::delete('/documents/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');
    });

    Route::get('/evaluations', [EvaluationController::class, 'index'])->name('evaluations.index');
    Route::middleware('period.role:ketua,wakil,sekretaris,koordinator')->group(function () {
        Route::post('/evaluations/indicators', [EvaluationController::class, 'storeIndicator'])->name('evaluations.indicators.store');
        Route::delete('/evaluations/indicators/{indicator}', [EvaluationController::class, 'destroyIndicator'])->name('evaluations.indicators.destroy');
        Route::post('/evaluations/scores', [EvaluationController::class, 'storeScore'])->name('evaluations.scores.store');
        Route::post('/evaluations/findings', [EvaluationController::class, 'storeFinding'])->name('evaluations.findings.store');
        Route::patch('/evaluations/findings/{finding}', [EvaluationController::class, 'updateFindingStatus'])->name('evaluations.findings.status');
        Route::delete('/evaluations/findings/{finding}', [EvaluationController::class, 'destroyFinding'])->name('evaluations.findings.destroy');
    });

    Route::get('/feedbacks', [FeedbackAchievementController::class, 'indexFeedbacks'])->name('feedbacks.index');
    Route::post('/feedbacks', [FeedbackAchievementController::class, 'storeFeedback'])->name('feedbacks.store');
    Route::patch('/feedbacks/{feedback}/status', [FeedbackAchievementController::class, 'updateFeedbackStatus'])
        ->middleware('period.role:ketua,wakil,sekretaris')
        ->name('feedbacks.status');
    Route::delete('/feedbacks/{feedback}', [FeedbackAchievementController::class, 'destroyFeedback'])
        ->middleware('period.role:ketua,wakil,sekretaris')
        ->name('feedbacks.destroy');

    Route::get('/achievements', [FeedbackAchievementController::class, 'indexAchievements'])->name('achievements.index');
    Route::middleware('period.role:ketua,wakil,sekretaris,koordinator')->group(function () {
        Route::post('/achievements', [FeedbackAchievementController::class, 'storeAchievement'])->name('achievements.store');
        Route::delete('/achievements/{achievement}', [FeedbackAchievementController::class, 'destroyAchievement'])->name('achievements.destroy');
    });

    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::middleware('period.role:ketua,wakil,sekretaris,koordinator')->group(function () {
        Route::post('/inventory/items', [InventoryController::class, 'storeItem'])->name('inventory.items.store');
        Route::put('/inventory/items/{item}', [InventoryController::class, 'updateItem'])->name('inventory.items.update');
        Route::delete('/inventory/items/{item}', [InventoryController::class, 'destroyItem'])->name('inventory.items.destroy');
        Route::post('/inventory/loans', [InventoryController::class, 'storeLoan'])->name('inventory.loans.store');
        Route::patch('/inventory/loans/{loan}/return', [InventoryController::class, 'returnLoan'])->name('inventory.loans.return');
        Route::delete('/inventory/loans/{loan}', [InventoryController::class, 'destroyLoan'])->name('inventory.loans.destroy');
    });

    Route::get('/periods', [PeriodController::class, 'index'])->name('periods.index');
    Route::middleware('period.role:ketua,wakil,sekretaris')->group(function () {
        Route::post('/periods', [PeriodController::class, 'store'])->name('periods.store');
        Route::put('/periods/{period}', [PeriodController::class, 'update'])->name('periods.update');
        Route::delete('/periods/{period}', [PeriodController::class, 'destroy'])->name('periods.destroy');
        Route::post('/periods/{period}/activate', [PeriodController::class, 'activate'])->name('periods.activate');
    });

    Route::get('/divisions', [DivisionController::class, 'index'])->name('divisions.index');
    Route::middleware('period.role:ketua,wakil,sekretaris')->group(function () {
        Route::post('/divisions', [DivisionController::class, 'store'])->name('divisions.store');
        Route::put('/divisions/{division}', [DivisionController::class, 'update'])->name('divisions.update');
        Route::delete('/divisions/{division}', [DivisionController::class, 'destroy'])->name('divisions.destroy');
    });

    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::middleware('period.role:ketua,wakil,sekretaris,bendahara')->group(function () {
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
        Route::post('/settings/custom', [SettingController::class, 'storeCustom'])->name('settings.custom.store');
        Route::delete('/settings/{setting}', [SettingController::class, 'destroy'])->name('settings.destroy');
    });

    Route::get('/audit-logs', [AuditLogController::class, 'index'])
        ->middleware('period.role:ketua,wakil,sekretaris')
        ->name('audit-logs.index');
    Route::delete('/audit-logs/clear', [AuditLogController::class, 'clear'])
        ->middleware('period.role:ketua,wakil,sekretaris')
        ->name('audit-logs.clear');
});
