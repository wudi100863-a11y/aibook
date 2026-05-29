<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AiController;
use App\Http\Controllers\AiModelController;
use App\Http\Controllers\AiSkillController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\ChapterWorkflowController;
use App\Http\Controllers\PayoutRequestController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\SkillCommerceController;
use App\Http\Controllers\TenChapterGuideController;
use App\Http\Controllers\UserCenterController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()
        ->view('app')
        ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
        ->header('Pragma', 'no-cache');
});

Route::get('/login', function () {
    return response()
        ->view('app')
        ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
        ->header('Pragma', 'no-cache');
})->name('login');

Route::prefix('api')->group(function () {
    Route::get('/session', [AuthController::class, 'session']);
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth');

    Route::middleware('auth')->group(function () {
        Route::get('/projects', [ProjectController::class, 'index']);
        Route::post('/projects', [ProjectController::class, 'store']);
        Route::get('/projects/{project}', [ProjectController::class, 'show']);
        Route::patch('/projects/{project}', [ProjectController::class, 'update']);
        Route::delete('/projects/{project}', [ProjectController::class, 'destroy']);
        Route::get('/projects/{project}/ten-chapter-guide', [TenChapterGuideController::class, 'show']);
        Route::post('/projects/{project}/ten-chapter-guide/actions', [TenChapterGuideController::class, 'action']);
        Route::post('/projects/{project}/world-items', [ProjectController::class, 'storeWorldItem']);
        Route::patch('/projects/{project}/world-items/{worldItem}', [ProjectController::class, 'updateWorldItem']);
        Route::delete('/projects/{project}/world-items/{worldItem}', [ProjectController::class, 'destroyWorldItem']);
        Route::post('/projects/{project}/story-nodes', [ProjectController::class, 'storeStoryNode']);
        Route::post('/projects/{project}/chapters', [ProjectController::class, 'storeChapter']);
        Route::patch('/projects/{project}/chapters/{chapter}', [ProjectController::class, 'updateChapter']);
        Route::get('/projects/{project}/chapters/{chapter}/workflow', [ChapterWorkflowController::class, 'show']);
        Route::patch('/projects/{project}/chapters/{chapter}/workflow/{step}', [ChapterWorkflowController::class, 'update']);
        Route::post('/projects/{project}/chapters/{chapter}/workflow/{step}/run-ai', [ChapterWorkflowController::class, 'runAi']);
        Route::get('/projects/{project}/export/{format}', [ProjectController::class, 'export']);
        Route::get('/projects/{project}/ai/messages', [AiController::class, 'messages']);
        Route::post('/projects/{project}/ai/run', [AiController::class, 'run']);
        Route::get('/ai-models/selectable', [AiModelController::class, 'selectable']);
        Route::get('/ai-jobs/{job}', [AiController::class, 'job']);
        Route::post('/projects/{project}/draft-candidates/{candidate}/accept', [AiController::class, 'accept']);
        Route::post('/projects/{project}/draft-candidates/{candidate}/discard', [AiController::class, 'discard']);
        Route::get('/billing/summary', [BillingController::class, 'summary']);
        Route::get('/billing/plans', [BillingController::class, 'plans']);
        Route::get('/billing/ledger', [BillingController::class, 'ledger']);
        Route::post('/billing/membership-orders', [BillingController::class, 'membershipOrder']);
        Route::post('/billing/quota-pack-orders', [BillingController::class, 'quotaPackOrder']);
        Route::get('/user/center', [UserCenterController::class, 'show']);
        Route::get('/skills', [AiSkillController::class, 'index']);
        Route::post('/skills', [AiSkillController::class, 'store']);
        Route::get('/skills/{skill}', [AiSkillController::class, 'show']);
        Route::post('/skills/{skill}/favorite', [AiSkillController::class, 'favorite']);
        Route::post('/skills/{skill}/purchase-orders', [SkillCommerceController::class, 'store']);
        Route::get('/payment-orders/{order}', [SkillCommerceController::class, 'show']);
        Route::post('/payout-requests', [PayoutRequestController::class, 'store']);

        Route::middleware('admin')->prefix('admin')->group(function () {
            Route::get('/dashboard', [AdminController::class, 'dashboard']);
            Route::post('/invitations', [AdminController::class, 'storeInvitation']);
            Route::post('/model-configs', [AdminController::class, 'storeModelConfig']);
            Route::patch('/model-configs/{modelConfig}', [AdminController::class, 'updateModelConfig']);
            Route::delete('/model-configs/{modelConfig}', [AdminController::class, 'destroyModelConfig']);
            Route::post('/billing-plans', [AdminController::class, 'storeBillingPlan']);
            Route::patch('/billing-plans/{billingPlan}', [AdminController::class, 'updateBillingPlan']);
            Route::delete('/billing-plans/{billingPlan}', [AdminController::class, 'destroyBillingPlan']);
            Route::patch('/billing-settings', [AdminController::class, 'updateBillingSettings']);
            Route::patch('/payment-gateways/{channel}', [AdminController::class, 'updatePaymentGateway']);
            Route::post('/payment-orders/{order}/mark-paid', [AdminController::class, 'markOrderPaid']);
            Route::post('/users/{user}/quota-adjustments', [AdminController::class, 'adjustUserQuota']);
            Route::post('/announcements', [AdminController::class, 'storeAnnouncement']);
            Route::post('/projects/{project}/audit', [AdminController::class, 'auditProject']);
            Route::patch('/skills/{skill}', [AdminController::class, 'updateSkill']);
            Route::patch('/payout-requests/{payoutRequest}', [AdminController::class, 'updatePayout']);
        });
    });
});

Route::post('/api/payments/{channel}/notify', [SkillCommerceController::class, 'notify']);

Route::get('/{any}', function () {
    return response()
        ->view('app')
        ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
        ->header('Pragma', 'no-cache');
})->where('any', '.*');
