<?php

use App\Http\Controllers\Admin\ApprovalChainController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Pcd\MaterialRequisitionController as PcdMaterialRequisitionController;
use App\Http\Controllers\Pcd\PcdJobPlanningController;
use App\Http\Controllers\Pcd\PcdReviewController;
use App\Http\Controllers\Pcd\WorkOrderSectionController;
use App\Http\Controllers\Admin\BrandingController;
use App\Http\Controllers\Admin\MachineController;
use App\Http\Controllers\Admin\MachiningOperationController;
use App\Http\Controllers\Admin\JobCategoryController;
use App\Http\Controllers\Admin\MaterialController;
use App\Http\Controllers\Admin\OperatorController;
use App\Http\Controllers\Admin\SectionController;
use App\Http\Controllers\CostEstimateController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\CustomerManagementController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\PortfolioController as AdminPortfolioController;
use App\Http\Controllers\Admin\WebsiteController as AdminWebsiteController;
use App\Http\Controllers\Admin\SystemResetController;
use App\Http\Controllers\Ied\GatePassController;
use App\Http\Controllers\Portfolio\PortfolioPublicController;
use App\Http\Controllers\Auth\CustomerLoginController;
use App\Http\Controllers\Customer\CustomerComplaintController;
use App\Http\Controllers\Customer\CustomerDashboardController;
use App\Http\Controllers\Customer\CustomerInvoiceController;
use App\Http\Controllers\Customer\CustomerWorkOrderController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeliveryController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LiveDashboardController;
use App\Http\Controllers\MRPController;
use App\Http\Controllers\NcrController;
use App\Http\Controllers\OperationSheetController;
use App\Http\Controllers\ProductionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserSignatureController;
use App\Http\Controllers\QcController;
use App\Http\Controllers\QuotationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RfqController;
use App\Http\Controllers\RfqLetterController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\ShopFloorController;
use App\Http\Controllers\WIPController;
use App\Http\Controllers\WorkOrderController;
use Illuminate\Support\Facades\Route;

// ======================================================================
// Center switcher — Head Office and the super admin (`view all centres`).
// No centre = every centre.
// ======================================================================
Route::post('/switch-center', function (\Illuminate\Http\Request $request) {
    abort_unless(auth()->check() && auth()->user()->can('view all centres'), 403);
    $centerId = $request->input('center_id');
    if ($centerId && \App\Models\Center::whereKey($centerId)->exists()) {
        session(['active_center_id' => (int) $centerId]);
    } else {
        session()->forget('active_center_id');
    }
    return back();
})->middleware('auth')->name('center.switch');

// ======================================================================
// The site root IS the public website (BITAC, 2026-10-23: "website ta main
// page hok"). It used to send everyone to the staff login, so a visitor typing
// the address landed on a sign-in form. Staff and stakeholders reach their
// sign-in from the website's own links; a signed-in user who opens /login or
// /customer/login is still sent on to their dashboard by the guest middleware.
// ======================================================================
Route::get('/', [PortfolioPublicController::class, 'index'])->name('portfolio.public.index');

// ======================================================================
// Staff Authentication (handled by Breeze)
// ======================================================================
require __DIR__.'/auth.php';

// ======================================================================
// Customer Authentication
// ======================================================================
Route::middleware('guest:customer')->prefix('customer')->group(function () {
    Route::get('login', [CustomerLoginController::class, 'showLoginForm'])->name('customer.login');
    Route::post('login', [CustomerLoginController::class, 'login'])->name('customer.login.post');

    // ─── Customer Password Reset ─────────────────────────────────
    Route::get('password/forgot',  [\App\Http\Controllers\Auth\CustomerPasswordResetController::class, 'showRequestForm'])->name('customer.password.request');
    Route::post('password/forgot', [\App\Http\Controllers\Auth\CustomerPasswordResetController::class, 'sendResetLink'])->name('customer.password.email');
    Route::get('password/reset/{token}',  [\App\Http\Controllers\Auth\CustomerPasswordResetController::class, 'showResetForm'])->name('customer.password.reset');
    Route::post('password/reset',         [\App\Http\Controllers\Auth\CustomerPasswordResetController::class, 'reset'])->name('customer.password.update');
});

Route::post('customer/logout', [CustomerLoginController::class, 'logout'])
    ->middleware('auth:customer')
    ->name('customer.logout');

// ======================================================================
// Live Operations Dashboard — staff only.
// ⚠️ It used to need no sign-in at all, and it shows the receivables, the
// month's quotations and the clients' names. An office TV signs in once
// ("remember me") with an account holding `view live dashboard`.
// ======================================================================
Route::get('/dashboard/live', [LiveDashboardController::class, 'index'])
    ->middleware(['auth', 'permission:view live dashboard'])
    ->name('dashboard.live');

// ======================================================================
// Public Portfolio — share BITAC's previous work with anyone, no auth needed.
// Designed to live cleanly under a future portfolio.bitac.gov.bd subdomain
// by wrapping in Route::domain(...) when DNS is configured.
// ======================================================================
// The home page used to live here; old links and bookmarks land on the root.
Route::permanentRedirect('/portfolio', '/');
// ⚠️ Every LITERAL section is declared BEFORE `/portfolio/{slug}`. Laravel
// matches in registration order, so the other way round `/portfolio/about`
// binds "about" as a project slug and 404s — the same trap as the receivables
// PDF, the PCD release routes and work-orders/create.
Route::get('/portfolio/about',        [PortfolioPublicController::class, 'about'])->name('portfolio.public.about');
Route::get('/portfolio/services',     [PortfolioPublicController::class, 'services'])->name('portfolio.public.services');
Route::get('/portfolio/products',     [PortfolioPublicController::class, 'products'])->name('portfolio.public.products');
Route::get('/portfolio/clients',      [PortfolioPublicController::class, 'clients'])->name('portfolio.public.clients');
Route::get('/portfolio/news',         [PortfolioPublicController::class, 'news'])->name('portfolio.public.news');
Route::get('/portfolio/news/{slug}',  [PortfolioPublicController::class, 'newsShow'])->name('portfolio.public.news.show');
Route::get('/portfolio/gallery',      [PortfolioPublicController::class, 'gallery'])->name('portfolio.public.gallery');
Route::get('/portfolio/videos',       [PortfolioPublicController::class, 'videos'])->name('portfolio.public.videos');
Route::get('/portfolio/contact',      [PortfolioPublicController::class, 'contact'])->name('portfolio.public.contact');
// "Request a quotation" — the one public form that writes. Guarded inside
// the controller (honeypot, time trap, 5/hour); the throttle here only caps
// raw volume.
Route::get('/portfolio/request-quotation',  [PortfolioPublicController::class, 'requestQuote'])->name('portfolio.public.quote');
Route::post('/portfolio/request-quotation', [\App\Http\Controllers\Portfolio\QuotationRequestController::class, 'store'])
    ->middleware('throttle:20,1')->name('portfolio.public.quote.store');
Route::get('/portfolio/{slug}',       [PortfolioPublicController::class, 'show'])->name('portfolio.public.show');

// The client's man signs for the goods on his own phone or BITAC's tablet —
// no login, the one-time token is the key (App\Services\DeliveryReceipt).
Route::get('/receive/{token}',  [\App\Http\Controllers\DeliveryReceiptController::class, 'show'])
    ->middleware('throttle:60,1')->name('delivery.receipt.show');
Route::post('/receive/{token}', [\App\Http\Controllers\DeliveryReceiptController::class, 'store'])
    ->middleware('throttle:10,1')->name('delivery.receipt.store');

// Public stakeholder form fill — no auth, identified by token.
Route::get('/stakeholder-form/{token}',             [\App\Http\Controllers\Public\StakeholderFormFillController::class, 'show'])->name('public.stakeholder-form.show');
Route::post('/stakeholder-form/{token}',            [\App\Http\Controllers\Public\StakeholderFormFillController::class, 'store'])->name('public.stakeholder-form.store');
Route::get('/stakeholder-form/{token}/success',     [\App\Http\Controllers\Public\StakeholderFormFillController::class, 'success'])->name('public.stakeholder-form.success');

// Public consultancy / student-assistance request form — no auth required.
Route::get('/consultancy/request',          [\App\Http\Controllers\Public\ConsultancyRequestController::class, 'showForm'])->name('public.consultancy.form');
Route::post('/consultancy/request',         [\App\Http\Controllers\Public\ConsultancyRequestController::class, 'store'])->name('public.consultancy.store');
Route::get('/consultancy/request/success',  [\App\Http\Controllers\Public\ConsultancyRequestController::class, 'success'])->name('public.consultancy.success');

// ======================================================================
// Staff Routes (authenticated)
// ======================================================================
Route::middleware(['auth'])->group(function () {

    // Global search (JSON API)
    Route::get('/search', SearchController::class)->name('search');

    // Notifications (JSON API for AJAX)
    Route::prefix('notifications')->group(function () {
        Route::get('/',           [NotificationController::class, 'index'])->name('notifications.index');
        Route::get('/unread-count', [NotificationController::class, 'unreadCount'])->name('notifications.unread-count');
        Route::post('/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
        Route::post('/read-all',  [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    });

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/avatar',    [ProfileController::class, 'updateAvatar'])->name('profile.avatar.update');
    // A user may keep several signature blocks and mark one as their default.
    Route::post('/profile/signatures', [UserSignatureController::class, 'store'])->name('profile.signatures.store');
    Route::patch('/profile/signatures/{signature}/default', [UserSignatureController::class, 'setDefault'])->name('profile.signatures.default');
    Route::delete('/profile/signatures/{signature}', [UserSignatureController::class, 'destroy'])->name('profile.signatures.destroy');
    // NOTE: there is deliberately no `profile.destroy`. A staff member must not
    // be able to delete their own account: `quotations.created_by` and
    // `work_orders.created_by` are ON DELETE CASCADE, so one person and their
    // own password would take with them every quotation and work order they
    // raised — and with the work orders their deliveries, invoices, payments,
    // QC inspections and production logs. Retiring an account is an admin act,
    // and the tool for it is Deactivate (users.is_active; LoginRequest refuses
    // an inactive staff login).

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // AI Report Download (force download header)
    Route::get('/ai-reports/download/{filename}', function (string $filename) {
        $path = storage_path("app/public/ai-reports/{$filename}");
        if (!file_exists($path)) abort(404);
        // Return JSON presentation files as inline JSON (for PresentationViewer)
        if (str_ends_with($filename, '.json')) {
            return response()->file($path, ['Content-Type' => 'application/json']);
        }
        return response()->download($path, $filename);
    })->where('filename', '.*')->name('ai-report.download');

    // AI Assist — small helpers outside the main Oli chat (e.g. approval notes)
    // All routes guarded by the master ai.enabled switch.
    Route::middleware('ai.enabled')->group(function () {
        Route::post('/ai-assist/approval-note', [\App\Http\Controllers\AiAssistController::class, 'approvalNote'])
            ->name('ai-assist.approval-note');
        Route::post('/ai-assist/quotation-terms', [\App\Http\Controllers\AiAssistController::class, 'quotationTerms'])
            ->name('ai-assist.quotation-terms');
        Route::post('/ai-assist/forwarding-letter', [\App\Http\Controllers\AiAssistController::class, 'forwardingLetter'])
            ->name('ai-assist.forwarding-letter');
        Route::post('/ai-assist/comment-reply', [\App\Http\Controllers\AiAssistController::class, 'commentReply'])
            ->name('ai-assist.comment-reply');
        Route::post('/ai-assist/sample-description', [\App\Http\Controllers\AiAssistController::class, 'sampleDescription'])
            ->name('ai-assist.sample-description');
    });

    // Entity comments (threaded conversation on cost estimates + quotations)
    Route::post('/entity-comments', [\App\Http\Controllers\EntityCommentController::class, 'store'])
        ->name('entity-comments.store');
    Route::delete('/entity-comments/{comment}', [\App\Http\Controllers\EntityCommentController::class, 'destroy'])
        ->name('entity-comments.destroy');

    // AI Agent — the main Oli chat endpoints. Guarded by the master switch too.
    Route::middleware('ai.enabled')->prefix('ai-agent')->group(function () {
        Route::get('/conversations',               [\App\Http\Controllers\AiAgentController::class, 'conversations'])->name('ai-agent.conversations');
        Route::get('/conversations/{id}/messages',  [\App\Http\Controllers\AiAgentController::class, 'messages'])->name('ai-agent.messages');
        Route::post('/chat',                        [\App\Http\Controllers\AiAgentController::class, 'chat'])->name('ai-agent.chat');
        Route::post('/stream',                      [\App\Http\Controllers\AiAgentController::class, 'stream'])->name('ai-agent.stream');
        Route::post('/conversations/{id}/pin',      [\App\Http\Controllers\AiAgentController::class, 'togglePin'])->name('ai-agent.pin');
        Route::post('/conversations/{id}/rename',   [\App\Http\Controllers\AiAgentController::class, 'rename'])->name('ai-agent.rename');
        Route::delete('/conversations/{id}',        [\App\Http\Controllers\AiAgentController::class, 'deleteConversation'])->name('ai-agent.delete');
        Route::post('/reset',                       [\App\Http\Controllers\AiAgentController::class, 'reset'])->name('ai-agent.reset');
    });

    // Material demands — a shop asks PCD for material for a job; PCD answers
    // by raising a requisition from it, or rejects it. Who sees and does what
    // is decided in the controller (shop by `view production`, PCD by
    // `view pcd-inbox`). `create` is declared by the resource before
    // `{material_demand}`, so it cannot be bound as a demand.
    Route::middleware('permission:view production|view pcd-inbox')->group(function () {
        Route::resource('material-demands', \App\Http\Controllers\MaterialDemandController::class)->except(['destroy']);
        Route::post('material-demands/{materialDemand}/cancel', [\App\Http\Controllers\MaterialDemandController::class, 'cancel'])->name('material-demands.cancel');
        Route::post('material-demands/{materialDemand}/reject', [\App\Http\Controllers\MaterialDemandController::class, 'reject'])->name('material-demands.reject');
    });

    // Section chats + the common chat — membership is checked in
    // ChatController against App\Services\SectionChat, not by a permission:
    // every staff member is in the common chat.
    Route::prefix('chat')->name('chat.')->group(function () {
        Route::get('/',                              [\App\Http\Controllers\ChatController::class, 'index'])->name('index');
        Route::get('/state',                         [\App\Http\Controllers\ChatController::class, 'stateJson'])->name('state');
        Route::get('/unread',                        [\App\Http\Controllers\ChatController::class, 'unread'])->name('unread');
        Route::get('/files/{file}',                  [\App\Http\Controllers\ChatController::class, 'file'])->name('file');
        Route::delete('/messages/{message}',         [\App\Http\Controllers\ChatController::class, 'destroy'])->name('destroy');
        Route::post('/messages/{message}/pin',       [\App\Http\Controllers\ChatController::class, 'pin'])->name('pin');
        Route::get('/{channel}/poll',                [\App\Http\Controllers\ChatController::class, 'poll'])->name('poll')->where('channel', 'common|[0-9]+');
        Route::get('/{channel}/older',               [\App\Http\Controllers\ChatController::class, 'older'])->name('older')->where('channel', 'common|[0-9]+');
        Route::post('/{channel}/messages',           [\App\Http\Controllers\ChatController::class, 'store'])->name('store')->where('channel', 'common|[0-9]+')->middleware('throttle:60,1');
    });

    // Meetings
    Route::prefix('meetings')->group(function () {
        Route::get('/',                             [\App\Http\Controllers\MeetingController::class, 'index'])->name('meetings.index');
        Route::post('/',                            [\App\Http\Controllers\MeetingController::class, 'store'])->name('meetings.store');
        Route::post('/join',                        [\App\Http\Controllers\MeetingController::class, 'join'])->name('meetings.join');
        Route::get('/{meeting}',                    [\App\Http\Controllers\MeetingController::class, 'show'])->name('meetings.show');
        Route::post('/{meeting}/messages',          [\App\Http\Controllers\MeetingController::class, 'sendMessage'])->name('meetings.send');
        Route::get('/{meeting}/poll',               [\App\Http\Controllers\MeetingController::class, 'poll'])->name('meetings.poll');
        Route::post('/{meeting}/start',             [\App\Http\Controllers\MeetingController::class, 'start'])->name('meetings.start');
        Route::post('/{meeting}/end',               [\App\Http\Controllers\MeetingController::class, 'end'])->name('meetings.end');
        Route::post('/{meeting}/leave',             [\App\Http\Controllers\MeetingController::class, 'leave'])->name('meetings.leave');
        Route::post('/{meeting}/presentation',      [\App\Http\Controllers\MeetingController::class, 'updatePresentation'])->name('meetings.presentation');
        Route::post('/{meeting}/voice-activity',    [\App\Http\Controllers\MeetingController::class, 'voiceActivity'])->name('meetings.voice-activity');
        // WebRTC audio call signaling
        Route::post('/{meeting}/call/join',          [\App\Http\Controllers\MeetingController::class, 'joinCall'])->name('meetings.call.join');
        Route::post('/{meeting}/call/leave',         [\App\Http\Controllers\MeetingController::class, 'leaveCall'])->name('meetings.call.leave');
        Route::post('/{meeting}/call/signal',        [\App\Http\Controllers\MeetingController::class, 'sendSignal'])->name('meetings.call.signal');
        Route::get('/{meeting}/call/poll',           [\App\Http\Controllers\MeetingController::class, 'pollSignals'])->name('meetings.call.poll');
        // Action items + decisions
        Route::post('/{meeting}/action-items',                         [\App\Http\Controllers\MeetingController::class, 'createActionItem'])->name('meetings.action-items.create');
        Route::put('/{meeting}/action-items/{actionItem}',             [\App\Http\Controllers\MeetingController::class, 'updateActionItem'])->name('meetings.action-items.update');
        Route::delete('/{meeting}/action-items/{actionItem}',          [\App\Http\Controllers\MeetingController::class, 'deleteActionItem'])->name('meetings.action-items.delete');
        Route::delete('/{meeting}/decisions/{decision}',               [\App\Http\Controllers\MeetingController::class, 'deleteDecision'])->name('meetings.decisions.delete');
        // Summary + Analytics
        Route::get('/{meeting}/summary',             [\App\Http\Controllers\MeetingController::class, 'summary'])->name('meetings.summary');
        Route::get('/{meeting}/notes',              [\App\Http\Controllers\MeetingController::class, 'notes'])->name('meetings.notes');
    });
    Route::get('/meeting-analytics',                 [\App\Http\Controllers\MeetingController::class, 'analytics'])->name('meetings.analytics');

    // Files (My Files / File Manager)
    Route::get('/files',               [\App\Http\Controllers\UserFileController::class, 'index'])->name('files.index');
    Route::get('/files/browse',        [\App\Http\Controllers\UserFileController::class, 'browse'])->name('files.browse');
    Route::post('/files',              [\App\Http\Controllers\UserFileController::class, 'store'])->name('files.store');
    Route::delete('/files/{file}',     [\App\Http\Controllers\UserFileController::class, 'destroy'])->name('files.destroy');
    Route::post('/files/{file}/preview',       [\App\Http\Controllers\UserFileController::class, 'generatePreview'])->name('files.preview');
    Route::get('/files/converter-status',      [\App\Http\Controllers\UserFileController::class, 'converterStatus'])->name('files.converter-status');
    // Folders
    Route::get('/file-folders',                      [\App\Http\Controllers\UserFileController::class, 'listFolders'])->name('folders.list');
    Route::post('/file-folders',                     [\App\Http\Controllers\UserFileController::class, 'storeFolder'])->name('folders.store');
    Route::put('/file-folders/{folder}',             [\App\Http\Controllers\UserFileController::class, 'updateFolder'])->name('folders.update');
    Route::delete('/file-folders/{folder}',          [\App\Http\Controllers\UserFileController::class, 'destroyFolder'])->name('folders.destroy');
    Route::post('/files/move',                       [\App\Http\Controllers\UserFileController::class, 'moveFiles'])->name('files.move');

    // RFQ
    // Declared before the resource so it isn't shadowed by rfqs/{rfq}.
    Route::post('rfqs/autosave', [RfqController::class, 'autosave'])
        ->middleware('permission:view rfqs')
        ->name('rfqs.autosave');
    Route::resource('rfqs', RfqController::class)
        ->middleware('permission:view rfqs');
    Route::get('rfqs/{rfq}/pdf', [RfqController::class, 'exportPdf'])
        ->middleware('permission:view rfqs')
        ->name('rfqs.pdf');
    Route::get('rfqs/{rfq}/letter', [RfqController::class, 'letter'])
        ->middleware('permission:view rfqs')
        ->name('rfqs.letter');

    // ─── IED Customer Complaint Inbox ─────────────────────────────────
    Route::prefix('ied/complaints')->middleware('permission:manage complaints')->name('ied.complaints.')->group(function () {
        Route::get('/',                       [\App\Http\Controllers\Ied\ComplaintController::class, 'index'])->name('index');
        Route::get('/{complaint}',            [\App\Http\Controllers\Ied\ComplaintController::class, 'show'])->name('show');
        Route::post('/{complaint}/respond',           [\App\Http\Controllers\Ied\ComplaintController::class, 'respond'])->name('respond');
        Route::post('/{complaint}/approve-rework',    [\App\Http\Controllers\Ied\ComplaintController::class, 'approveRework'])->name('approve-rework');
        Route::post('/{complaint}/status',            [\App\Http\Controllers\Ied\ComplaintController::class, 'updateStatus'])->name('status');
        // Deliberation panel — decision makers, discussion, AI draft
        Route::post('/{complaint}/decision-makers',                          [\App\Http\Controllers\Ied\ComplaintController::class, 'addDecisionMaker'])->name('add-decision-maker');
        Route::delete('/{complaint}/decision-makers/{decisionMaker}',        [\App\Http\Controllers\Ied\ComplaintController::class, 'removeDecisionMaker'])->name('remove-decision-maker');
        Route::post('/{complaint}/messages',                                 [\App\Http\Controllers\Ied\ComplaintController::class, 'postMessage'])->name('post-message');
        Route::get('/{complaint}/messages/poll',                             [\App\Http\Controllers\Ied\ComplaintController::class, 'pollMessages'])->name('poll-messages');
        Route::get('/{complaint}/draft',                                     [\App\Http\Controllers\Ied\ComplaintController::class, 'generateDraft'])->name('draft');
    });

    // ─── IED Emergency Production Requests ───────────────────────────
    // Reviewers — same permission gate as RFQ management.
    // ─── IED Work Order Acceptance Inbox — gate before PCD ────────────────────
    Route::prefix('ied/work-orders')->middleware('permission:view rfqs')->name('ied.work-orders.')->group(function () {
        Route::get('/',                       [\App\Http\Controllers\Ied\IedWorkOrderInboxController::class, 'index'])->name('index');
        Route::get('/files/{file}',           [\App\Http\Controllers\Ied\IedWorkOrderInboxController::class, 'file'])->name('files.show');
        Route::get('/{workOrder}',            [\App\Http\Controllers\Ied\IedWorkOrderInboxController::class, 'show'])->name('show');
        Route::post('/{workOrder}/accept',    [\App\Http\Controllers\Ied\IedWorkOrderInboxController::class, 'accept'])->name('accept');
        Route::post('/{workOrder}/reject',    [\App\Http\Controllers\Ied\IedWorkOrderInboxController::class, 'reject'])->name('reject');
    });

    // ─── IED Jobs — read-only browse of every WO past the IED gate ────────────
    Route::prefix('ied/jobs')->middleware('permission:view rfqs')->name('ied.jobs.')->group(function () {
        Route::get('/',            [\App\Http\Controllers\Ied\IedJobsController::class, 'index'])->name('index');
        Route::get('/{workOrder}', [\App\Http\Controllers\Ied\IedJobsController::class, 'show'])->name('show');
    });

    // Removing a production photo — whoever added it (shop) or PCD; the
    // controller decides which, and refuses once the job is completed.
    Route::delete('production-photos/{file}', [\App\Http\Controllers\JobCompletionController::class, 'destroy'])
        ->middleware('permission:view production|view pcd-inbox')->name('production-photos.destroy');

    Route::prefix('ied/emergency-requests')->middleware('permission:manage rfqs')->name('ied.emergency-requests.')->group(function () {
        Route::get('/',                              [\App\Http\Controllers\Ied\EmergencyRequestController::class, 'index'])->name('index');
        Route::get('/{emergencyRequest}',            [\App\Http\Controllers\Ied\EmergencyRequestController::class, 'show'])->name('show');
        Route::post('/{emergencyRequest}/approve',   [\App\Http\Controllers\Ied\EmergencyRequestController::class, 'approve'])->name('approve');
        Route::post('/{emergencyRequest}/reject',    [\App\Http\Controllers\Ied\EmergencyRequestController::class, 'reject'])->name('reject');
    });

    // ─── IED Gate Passes (Gate-In / Gate-Out for customer reference samples) ───
    // ─── Production-letter registers — আগত / প্রেরিত চিঠির রেকর্ড (2026-10-31).
    // One controller for both desks; the desk is fixed by the route's default
    // and each desk's pair sits behind that desk's own permission.
    // Each desk's single menu entry, "Documents Register", opens on the আগত register.
    Route::redirect('ied/letters', '/ied/letters/incoming')->middleware('permission:view rfqs');
    Route::redirect('pcd/letters', '/pcd/letters/incoming')->middleware('permission:view pcd-inbox|review pcd-inbox');
    foreach (['ied' => 'permission:view rfqs', 'pcd' => 'permission:view pcd-inbox|review pcd-inbox'] as $desk => $gate) {
        Route::prefix("{$desk}/letters/{direction}")->middleware($gate)->name("{$desk}.letter-register.")
            ->where(['direction' => 'incoming|outgoing'])
            ->group(function () use ($desk) {
                $c = \App\Http\Controllers\LetterRegisterController::class;
                Route::get('/', [$c, 'index'])->name('index')->defaults('desk', $desk);
                Route::post('/', [$c, 'store'])->name('store')->defaults('desk', $desk);
                Route::post('/{entry}', [$c, 'update'])->name('update')->defaults('desk', $desk);
                Route::delete('/{entry}', [$c, 'destroy'])->name('destroy')->defaults('desk', $desk);
                Route::get('/{entry}/file', [$c, 'file'])->name('file')->defaults('desk', $desk);
            });
    }

    Route::prefix('ied/gate-passes')->middleware('permission:manage gate-passes')->name('ied.gate-passes.')->group(function () {
        Route::get('/',                [GatePassController::class, 'index'])->name('index');
        Route::get('/create',          [GatePassController::class, 'create'])->name('create');
        Route::post('/',               [GatePassController::class, 'store'])->name('store');
        Route::get('/{gatePass}',      [GatePassController::class, 'show'])->name('show');
        Route::get('/{gatePass}/pdf',  [GatePassController::class, 'pdf'])->name('pdf');
        Route::post('/{gatePass}/cancel',   [GatePassController::class, 'cancel'])->name('cancel');
        Route::post('/{gatePass}/complete', [GatePassController::class, 'complete'])->name('complete');
        // Goods going back out again, item by item.
        Route::post('/{gatePass}/return',   [GatePassController::class, 'recordReturn'])->name('return');
        // …or as a proper Gate Pass Out raised against this In pass.
        Route::get('/{gatePass}/out',       [GatePassController::class, 'createOut'])->name('out.create');
        Route::post('/{gatePass}/out',      [GatePassController::class, 'storeOut'])->name('out.store');
        // IED's passes are approved by IED's own approvers (2026-10-27); the
        // controller checks the pass's desk, not the route it came through.
        Route::post('/{gatePass}/approve',  [GatePassController::class, 'approve'])->name('approve');
        Route::post('/{gatePass}/reject',   [GatePassController::class, 'reject'])->name('reject');
    });

    // ─── Notes — every department, plain legal paper, signed in order ────
    // (BITAC, 2026-10-20). `use notes` is held by every department's roles;
    // who may see / sign a particular note is NoteWorkflow's business.
    Route::middleware('permission:use notes')->group(function () {
        $n = \App\Http\Controllers\OfficeNoteController::class;
        Route::resource('office-notes', $n)->parameters(['office-notes' => 'officeNote']);
        Route::get('office-notes/{officeNote}/pdf', [$n, 'pdf'])->name('office-notes.pdf');
        Route::post('office-notes/{officeNote}/duplicate', [$n, 'duplicate'])->name('office-notes.duplicate');
        Route::post('office-notes/{officeNote}/submit', [$n, 'submit'])->name('office-notes.submit');
        Route::post('office-notes/{officeNote}/approve', [$n, 'approve'])->name('office-notes.approve');
        Route::post('office-notes/{officeNote}/send-back', [$n, 'sendBack'])->name('office-notes.send-back');
    });

    Route::middleware('permission:view rfqs')->group(function () {
        // Envelope printing — nothing is stored, it just asks for the PDF.
        Route::get('envelopes', [\App\Http\Controllers\EnvelopeController::class, 'index'])
            ->name('envelopes.index');
        Route::get('envelopes/pdf', [\App\Http\Controllers\EnvelopeController::class, 'pdf'])
            ->name('envelopes.pdf');
    });

    // ─── Billing & Accounts → মূসক ৬.৩ (কর চালানপত্র) ──────────────────────
    Route::middleware('permission:view invoices')->group(function () {
        Route::resource('musak-challans', \App\Http\Controllers\MusakChallanController::class)
            ->parameters(['musak-challans' => 'musakChallan'])
            ->except(['show']);
        Route::get('musak-challans/{musakChallan}/pdf', [\App\Http\Controllers\MusakChallanController::class, 'pdf'])
            ->name('musak-challans.pdf');
        // Sign Document — as on the bill, by the desk that raises bills.
        Route::post('musak-challans/{musakChallan}/sign', [\App\Http\Controllers\MusakChallanController::class, 'sign'])
            ->middleware('permission:create invoices')->name('musak-challans.sign');
        Route::delete('musak-challans/{musakChallan}/sign', [\App\Http\Controllers\MusakChallanController::class, 'unsign'])
            ->middleware('permission:create invoices')->name('musak-challans.unsign');
    });

    // ─── IED commercial reports (clients, sectors, quotation value,
    //     pipeline, target vs achievement) ──────────────────────────────────
    // Head Office (`view all centres`) reads them for every centre.
    Route::middleware('permission:view rfqs|view all centres')->group(function () {
        Route::get('ied/reports', [\App\Http\Controllers\Ied\IedReportController::class, 'index'])
            ->name('ied.reports');
        // The same report on the BITAC pad. ⚠️ Declared BEFORE nothing in
        // particular, but it takes the SAME query string as the page, which is
        // what makes the print and the screen agree.
        Route::get('ied/reports/pdf', [\App\Http\Controllers\Ied\IedReportController::class, 'pdf'])
            ->name('ied.reports.pdf');
    });

    // ─── IED factory visits — entered from the two IED Reports tabs ─────────
    Route::prefix('ied/factory-visits')->middleware('permission:manage factory-visits')->name('ied.factory-visits.')->group(function () {
        $c = \App\Http\Controllers\Ied\FactoryVisitController::class;
        Route::post('/',                     [$c, 'store'])->name('store');
        Route::put('/{factoryVisit}',        [$c, 'update'])->name('update');
        Route::post('/{factoryVisit}/visited', [$c, 'markVisited'])->name('visited');
        Route::delete('/{factoryVisit}',     [$c, 'destroy'])->name('destroy');
    });

    // ─── IED Stakeholder Forms ──────────────────────────────
    Route::prefix('ied/stakeholder-forms')->middleware('permission:view stakeholder-forms')->name('ied.stakeholder-forms.')->group(function () {
        Route::get('/',                              [\App\Http\Controllers\StakeholderFormController::class, 'index'])->name('index');
        Route::get('/create',                        [\App\Http\Controllers\StakeholderFormController::class, 'create'])->name('create');
        Route::post('/',                             [\App\Http\Controllers\StakeholderFormController::class, 'store'])->name('store');
        Route::get('/{stakeholderForm}/edit',        [\App\Http\Controllers\StakeholderFormController::class, 'edit'])->name('edit');
        Route::put('/{stakeholderForm}',             [\App\Http\Controllers\StakeholderFormController::class, 'update'])->name('update');
        Route::put('/{stakeholderForm}/builder',     [\App\Http\Controllers\StakeholderFormController::class, 'saveBuilder'])->name('save-builder');
        Route::post('/{stakeholderForm}/publish',    [\App\Http\Controllers\StakeholderFormController::class, 'publish'])->name('publish');
        Route::post('/{stakeholderForm}/close',      [\App\Http\Controllers\StakeholderFormController::class, 'close'])->name('close');
        Route::delete('/{stakeholderForm}',          [\App\Http\Controllers\StakeholderFormController::class, 'destroy'])->name('destroy');

        Route::get('/{stakeholderForm}/distribute',  [\App\Http\Controllers\StakeholderFormController::class, 'distribute'])->name('distribute');
        Route::post('/{stakeholderForm}/distribute', [\App\Http\Controllers\StakeholderFormController::class, 'sendInvites'])->name('send-invites');
        Route::post('/{stakeholderForm}/remind',     [\App\Http\Controllers\StakeholderFormController::class, 'sendReminders'])->name('send-reminders');

        Route::get('/{stakeholderForm}/responses',   [\App\Http\Controllers\StakeholderFormController::class, 'responses'])->name('responses');
        Route::get('/{stakeholderForm}/ai-summary',  [\App\Http\Controllers\StakeholderFormController::class, 'aiSummary'])->name('ai-summary');
        Route::get('/{stakeholderForm}/export',      [\App\Http\Controllers\StakeholderFormController::class, 'exportCsv'])->name('export-csv');
    });

    // ─── IED Stakeholder Directory ──────────────────────────
    // ─── IED Service Demand Log + Report ───
    Route::prefix('ied/service-demand')->middleware('permission:view service-demand')->name('ied.service-demand.')->group(function () {
        Route::get('/',                          [\App\Http\Controllers\ServiceDemandController::class, 'index'])->name('index');
        Route::get('/create',                    [\App\Http\Controllers\ServiceDemandController::class, 'create'])->name('create');
        Route::post('/',                         [\App\Http\Controllers\ServiceDemandController::class, 'store'])->name('store');
        Route::get('/report',                    [\App\Http\Controllers\ServiceDemandController::class, 'report'])->name('report');
        Route::get('/report/export',             [\App\Http\Controllers\ServiceDemandController::class, 'exportReport'])->name('report.export');
        Route::get('/{serviceDemand}/edit',      [\App\Http\Controllers\ServiceDemandController::class, 'edit'])->name('edit');
        Route::put('/{serviceDemand}',           [\App\Http\Controllers\ServiceDemandController::class, 'update'])->name('update');
        Route::delete('/{serviceDemand}',        [\App\Http\Controllers\ServiceDemandController::class, 'destroy'])->name('destroy');
    });

    // ─── IED Quote Requests — sent in from the public website ───
    Route::prefix('ied/quotation-requests')->name('ied.quotation-requests.')->group(function () {
        $c = \App\Http\Controllers\QuotationRequestController::class;
        Route::get('/',                         [$c, 'index'])->middleware('permission:view rfqs')->name('index');
        Route::get('/{quotationRequest}',       [$c, 'show'])->middleware('permission:view rfqs')->name('show');
        Route::get('/{quotationRequest}/files/{file}', [$c, 'file'])->middleware('permission:view rfqs')->name('file');
        Route::put('/{quotationRequest}',       [$c, 'update'])->middleware('permission:edit rfqs')->name('update');
        Route::delete('/{quotationRequest}',    [$c, 'destroy'])->middleware('permission:edit rfqs')->name('destroy');
        Route::post('/{quotationRequest}/convert', [$c, 'convert'])->middleware('permission:create rfqs')->name('convert');
    });

    // ─── IED Consultancy Requests inbox + report ───
    Route::prefix('ied/consultancy-requests')->middleware('permission:view consultancy-requests')->name('ied.consultancy-requests.')->group(function () {
        Route::get('/',                                       [\App\Http\Controllers\ConsultancyRequestController::class, 'index'])->name('index');
        Route::get('/report',                                 [\App\Http\Controllers\ConsultancyRequestController::class, 'report'])->name('report');
        Route::get('/report/export',                          [\App\Http\Controllers\ConsultancyRequestController::class, 'exportReport'])->name('report.export');
        Route::get('/{consultancyRequest}',                   [\App\Http\Controllers\ConsultancyRequestController::class, 'show'])->name('show');
        Route::post('/{consultancyRequest}/accept',           [\App\Http\Controllers\ConsultancyRequestController::class, 'accept'])->name('accept');
        Route::post('/{consultancyRequest}/reject',           [\App\Http\Controllers\ConsultancyRequestController::class, 'reject'])->name('reject');
        Route::post('/{consultancyRequest}/complete',         [\App\Http\Controllers\ConsultancyRequestController::class, 'complete'])->name('complete');
        Route::get('/{consultancyRequest}/attachment',        [\App\Http\Controllers\ConsultancyRequestController::class, 'downloadAttachment'])->name('attachment');
    });

    // ─── IED Completion Certificates inbox + download ───
    Route::prefix('ied/completion-certificates')->middleware('permission:view completion-certificates')->name('ied.completion-certificates.')->group(function () {
        Route::get('/',                            [\App\Http\Controllers\CompletionCertificateController::class, 'index'])->name('index');
        // IED uploads the client's signed paper certificate (2026-10-20).
        Route::post('/',                           [\App\Http\Controllers\CompletionCertificateController::class, 'store'])
            ->middleware('permission:manage completion-certificates')->name('store');
        Route::put('/{certificate}',               [\App\Http\Controllers\CompletionCertificateController::class, 'update'])
            ->middleware('permission:manage completion-certificates')->name('update');
        Route::delete('/{certificate}',            [\App\Http\Controllers\CompletionCertificateController::class, 'destroy'])
            ->middleware('permission:manage completion-certificates')->name('destroy');
        Route::get('/{certificate}/download',      [\App\Http\Controllers\CompletionCertificateController::class, 'download'])->name('download');
        Route::get('/{certificate}/preview',       [\App\Http\Controllers\CompletionCertificateController::class, 'preview'])->name('preview');
    });

    // ─── PCD Gate-Out (production team issues these for sample / finished items leaving the floor) ───
    Route::prefix('pcd/gate-passes')->middleware('permission:view pcd')->name('pcd.gate-passes.')->group(function () {
        Route::get('/',                     [GatePassController::class, 'index'])->name('index');
        Route::get('/create',               [GatePassController::class, 'create'])->name('create');
        Route::post('/',                    [GatePassController::class, 'store'])->name('store');
        Route::get('/{gatePass}',           [GatePassController::class, 'show'])->name('show');
        Route::get('/{gatePass}/pdf',       [GatePassController::class, 'pdf'])->name('pdf');
        Route::post('/{gatePass}/cancel',   [GatePassController::class, 'cancel'])->name('cancel');
        Route::post('/{gatePass}/complete', [GatePassController::class, 'complete'])->name('complete');
        Route::post('/{gatePass}/return',   [GatePassController::class, 'recordReturn'])->name('return');
        // A Gate Pass Out raised against an In pass. In PCD it needs approval
        // first, so the return is only booked once the approver issues it.
        Route::get('/{gatePass}/out',       [GatePassController::class, 'createOut'])->name('out.create');
        Route::post('/{gatePass}/out',      [GatePassController::class, 'storeOut'])->name('out.store');
        // Approval — any one configured approver finalises (→ issued) or rejects.
        Route::post('/{gatePass}/approve',  [GatePassController::class, 'approve'])->name('approve');
        Route::post('/{gatePass}/reject',   [GatePassController::class, 'reject'])->name('reject');
    });

    // Pending Approvals
    Route::get('/approvals', [\App\Http\Controllers\PendingApprovalsController::class, 'index'])
        ->middleware('permission:approve quotations')
        ->name('approvals.index');
    Route::post('/approvals/{approval}/approve', [\App\Http\Controllers\PendingApprovalsController::class, 'approve'])
        ->middleware('permission:approve quotations')
        ->name('approvals.approve');
    Route::post('/approvals/{approval}/reject', [\App\Http\Controllers\PendingApprovalsController::class, 'reject'])
        ->middleware('permission:reject quotations')
        ->name('approvals.reject');
    Route::post('/approvals/estimate/{approval}/approve', [\App\Http\Controllers\PendingApprovalsController::class, 'approveEstimate'])
        ->middleware('permission:approve quotations')
        ->name('approvals.estimate.approve');
    Route::post('/approvals/estimate/{approval}/reject', [\App\Http\Controllers\PendingApprovalsController::class, 'rejectEstimate'])
        ->middleware('permission:reject quotations')
        ->name('approvals.estimate.reject');

    // Cost Estimates (IED)
    Route::resource('cost-estimates', CostEstimateController::class)
        ->middleware('permission:view cost-estimates');
    Route::post('cost-estimates/{costEstimate}/use-as-quotation', [CostEstimateController::class, 'useAsQuotation'])
        ->middleware('permission:create quotations')
        ->name('cost-estimates.use-as-quotation');
    // Cost Estimate AI helpers
    Route::get('api/cost-estimates/rate-suggestions', [\App\Http\Controllers\CostEstimateAiController::class, 'rateSuggestions'])
        ->name('cost-estimates.rate-suggestions');
    // Copy an existing costing into a new estimate — declared before the
    // find-similar route's neighbours so {costEstimate} can't swallow it.
    Route::get('api/cost-estimates/copy-search', [CostEstimateController::class, 'copySearch'])
        ->middleware('permission:view cost-estimates')
        ->name('cost-estimates.copy-search');
    Route::get('api/cost-estimates/{costEstimate}/copy-source', [CostEstimateController::class, 'copySource'])
        ->middleware('permission:view cost-estimates')
        ->name('cost-estimates.copy-source');
    Route::get('api/cost-estimates/find-similar', [\App\Http\Controllers\CostEstimateAiController::class, 'findSimilar'])
        ->name('cost-estimates.find-similar');

    Route::post('cost-estimates/{costEstimate}/submit-approval', [CostEstimateController::class, 'submitForApproval'])
        ->middleware('permission:view cost-estimates')
        ->name('cost-estimates.submit-approval');
    // Job Costing — every part estimate of a job consolidated into one sheet.
    Route::get('cost-estimates/job/{rfqItem}', [\App\Http\Controllers\JobCostingController::class, 'show'])
        ->middleware('permission:view cost-estimates')
        ->name('cost-estimates.job');
    Route::get('cost-estimates/job/{rfqItem}/pdf', [\App\Http\Controllers\JobCostingController::class, 'pdf'])
        ->middleware('permission:view cost-estimates')
        ->name('cost-estimates.job.pdf');
    Route::get('cost-estimates/job/{rfqItem}/edit', [\App\Http\Controllers\JobCostingController::class, 'edit'])
        ->middleware('permission:view cost-estimates')
        ->name('cost-estimates.job.edit');
    Route::put('cost-estimates/job/{rfqItem}', [\App\Http\Controllers\JobCostingController::class, 'update'])
        ->middleware('permission:view cost-estimates')
        ->name('cost-estimates.job.update');
    // Job-wise alternative: sends every part estimate of the job in one batch.
    Route::post('cost-estimates/job/{rfqItem}/submit-approval', [CostEstimateController::class, 'submitJobForApproval'])
        ->middleware('permission:view cost-estimates')
        ->name('cost-estimates.submit-job-approval');
    // An RFQ's cost estimates go for approval together and are decided on one page.
    Route::post('cost-estimates/rfq/{rfq}/submit-approval', [CostEstimateController::class, 'submitRfqForApproval'])
        ->middleware('permission:view cost-estimates')
        ->name('cost-estimates.submit-rfq-approval');
    Route::get('cost-estimates/batch/{batch}', [CostEstimateController::class, 'batch'])
        ->middleware('permission:view cost-estimates')
        ->whereUuid('batch')
        ->name('cost-estimates.batch');
    Route::post('cost-estimates/{costEstimate}/approve', [CostEstimateController::class, 'approveEstimate'])
        ->middleware('permission:approve quotations')
        ->name('cost-estimates.approve');
    Route::post('cost-estimates/{costEstimate}/reject', [CostEstimateController::class, 'rejectEstimate'])
        ->middleware('permission:reject quotations')
        ->name('cost-estimates.reject');
    Route::post('cost-estimates/{costEstimate}/request-changes', [CostEstimateController::class, 'requestChangesEstimate'])
        ->middleware('permission:reject quotations')
        ->name('cost-estimates.request-changes');
    Route::get('cost-estimates/{costEstimate}/pdf', [CostEstimateController::class, 'exportSinglePdf'])
        ->middleware('permission:view cost-estimates')
        ->name('cost-estimates.pdf');
    Route::get('cost-estimates-export/excel', [CostEstimateController::class, 'exportExcel'])
        ->middleware('permission:view cost-estimates')
        ->name('cost-estimates.export.excel');
    Route::get('cost-estimates-export/pdf', [CostEstimateController::class, 'exportPdf'])
        ->middleware('permission:view cost-estimates')
        ->name('cost-estimates.export.pdf');

    // PCD Module
    // ─── PCD Inbox — where a work order ARRIVES, and the নির্বাহী প্রকৌশলী
    // reads it and passes it on (or sends it back to IED). A different
    // permission from the planning desk: accepting the work and planning it
    // are two jobs.
    Route::prefix('pcd')->middleware('permission:review pcd-inbox')->name('pcd.')->group(function () {
        Route::get('/inbox', [PcdReviewController::class, 'index'])->name('inbox.index');

        // Delivery challans waiting for his signature (2026-10-27). ⚠️ Before
        // `/inbox/{workOrder}` for the same reason as the release routes.
        Route::get('/inbox/challans/{delivery}/pdf', [\App\Http\Controllers\Pcd\ChallanSignController::class, 'pdf'])->name('inbox.challans.pdf');
        Route::post('/inbox/challans/{delivery}/approve', [\App\Http\Controllers\Pcd\ChallanSignController::class, 'approve'])->name('inbox.challans.approve');
        Route::post('/inbox/challans/{delivery}/reject', [\App\Http\Controllers\Pcd\ChallanSignController::class, 'reject'])->name('inbox.challans.reject');

        // Releasing a planned job to the shops — the second half of this
        // officer's job.
        //
        // ⚠️ These MUST be declared before `/inbox/{workOrder}`. Laravel matches
        // in registration order and takes the first hit, so with the parameter
        // route first, `/pcd/inbox/release/5` binds `release` as the work order
        // and 404s on the model.
        Route::get('/inbox/release/{workOrder}', [PcdReviewController::class, 'showRelease'])->name('inbox.release.show');
        Route::post('/inbox/release/{workOrder}/approve', [PcdReviewController::class, 'approveRelease'])->name('inbox.release.approve');
        Route::post('/inbox/release/{workOrder}/reject', [PcdReviewController::class, 'rejectRelease'])->name('inbox.release.reject');

        Route::get('/inbox/{workOrder}', [PcdReviewController::class, 'show'])->name('inbox.show');
        Route::post('/inbox/{workOrder}/forward', [PcdReviewController::class, 'forward'])->name('inbox.forward');
        Route::post('/inbox/{workOrder}/send-back', [PcdReviewController::class, 'sendBack'])->name('inbox.send-back');
    });

    // ─── The paperwork that travels with a job. Reachable from BOTH PCD
    // screens, so the permission is either one. The work order is in the path
    // because the document has to be proved to belong to it — see
    // PcdDocumentController.
    Route::prefix('pcd/job/{workOrder}')
        ->middleware('permission:view pcd-inbox|review pcd-inbox')
        ->name('pcd.job.')
        ->group(function () {
            Route::get('gate-passes/{gatePass}/pdf', [\App\Http\Controllers\Pcd\PcdDocumentController::class, 'gatePass'])
                ->name('gate-pass.pdf');
            Route::get('cost-estimates/{costEstimate}/pdf', [\App\Http\Controllers\Pcd\PcdDocumentController::class, 'costEstimate'])
                ->name('cost-estimate.pdf');
            Route::get('work-order/pdf', [\App\Http\Controllers\Pcd\PcdDocumentController::class, 'workOrder'])
                ->name('work-order.pdf');
            Route::get('operation-sheets/{operationSheet}/pdf', [\App\Http\Controllers\Pcd\PcdDocumentController::class, 'operationSheet'])
                ->name('operation-sheet.pdf');
        });

    // ─── Job Planning — the desk. Job number, material requisition, section
    // routing, operation sheets, release to the shops. This is the screen that
    // used to be called "PCD Inbox"; work never arrived there, it was done there.
    Route::prefix('pcd')->middleware('permission:view pcd-inbox')->name('pcd.')->group(function () {
        Route::get('/job-planning', [PcdJobPlanningController::class, 'index'])->name('job-planning.index');
        Route::get('/job-planning/{workOrder}', [PcdJobPlanningController::class, 'show'])->name('job-planning.show');
        Route::get('/job-planning/files/{file}', [PcdJobPlanningController::class, 'file'])->name('job-planning.files.show');
        Route::post('/job-planning/{workOrder}/cancel', [PcdJobPlanningController::class, 'cancel'])->name('job-planning.cancel');
        // Production photos + completing a fully delivered job.
        Route::post('/job-planning/{workOrder}/photos', [\App\Http\Controllers\JobCompletionController::class, 'storeForPcd'])->name('job-planning.photos');
        Route::post('/job-planning/{workOrder}/complete', [\App\Http\Controllers\JobCompletionController::class, 'complete'])->name('job-planning.complete');
        Route::post('/job-planning/{workOrder}/job-number', [PcdJobPlanningController::class, 'setJobNumber'])->name('job-planning.set-job-number');

        // Material Requisitions
        // show / pdf / check / approve / revert are below, where the
        // Executive Engineer (PCD) can reach them too.
        Route::resource('material-requisitions', PcdMaterialRequisitionController::class)->except('show');
        Route::post('material-requisitions/{materialRequisition}/submit', [PcdMaterialRequisitionController::class, 'submit'])
            ->name('material-requisitions.submit');
        Route::post('material-requisitions/{materialRequisition}/issue', [PcdMaterialRequisitionController::class, 'issue'])
            ->name('material-requisitions.issue');
        Route::patch('material-requisitions/{materialRequisition}/number', [PcdMaterialRequisitionController::class, 'setNumber'])
            ->name('material-requisitions.number');
        Route::post('material-requisitions/{materialRequisition}/receive', [PcdMaterialRequisitionController::class, 'receive'])
            ->name('material-requisitions.receive');
        Route::post('material-requisitions/{materialRequisition}/cancel', [PcdMaterialRequisitionController::class, 'cancel'])
            ->name('material-requisitions.cancel');

        // The delivery challan for a job, for anyone who can see the PCD job
        // detail — `delivery.pdf` is gated by `view delivery`, which a viewer
        // of the job page may not hold.
        Route::get('deliveries/{delivery}/challan', [\App\Http\Controllers\Pcd\PcdDeliveryController::class, 'challan'])
            ->name('deliveries.challan');

        // Section assignment
        Route::get('work-orders/{workOrder}/sections',  [WorkOrderSectionController::class, 'edit'])->name('sections.edit');
        Route::put('work-orders/{workOrder}/sections',  [WorkOrderSectionController::class, 'update'])->name('sections.update');
        // Reroute a live job's remaining routing (bottleneck handling).
        Route::get('work-orders/{workOrder}/reroute',   [WorkOrderSectionController::class, 'rerouteForm'])->name('reroute.form');
        Route::put('work-orders/{workOrder}/reroute',   [WorkOrderSectionController::class, 'reroute'])->name('reroute');
        Route::get('work-orders/{workOrder}/pdf',       [WorkOrderSectionController::class, 'pdf'])->name('work-orders.pdf');
    });

    // A material requisition is Checked by the Assistant Engineer (PCD) and
    // Approved by the Executive Engineer (PCD), who holds `review pcd-inbox`
    // and not `view pcd-inbox` — so reading it and signing a step are open to
    // both; RequisitionApproval decides who may sign. ⚠️ Registered AFTER the
    // resource above, or `material-requisitions/create` binds as a requisition.
    Route::prefix('pcd')->middleware('permission:view pcd-inbox|review pcd-inbox')->name('pcd.')->group(function () {
        $c = PcdMaterialRequisitionController::class;
        Route::get('material-requisitions/{materialRequisition}', [$c, 'show'])->name('material-requisitions.show');
        Route::get('material-requisitions/{materialRequisition}/pdf', [$c, 'pdf'])->name('material-requisitions.pdf');
        Route::post('material-requisitions/{materialRequisition}/check', [$c, 'check'])->name('material-requisitions.check');
        Route::post('material-requisitions/{materialRequisition}/approve', [$c, 'approve'])->name('material-requisitions.approve');
        Route::post('material-requisitions/{materialRequisition}/revert', [$c, 'revert'])->name('material-requisitions.revert');
    });

    // Quotations
    // Copy an existing quotation onto another customer, chain and all.
    Route::post('quotations/{quotation}/duplicate', [QuotationController::class, 'duplicateForCustomer'])
        ->middleware('permission:create quotations')
        ->name('quotations.duplicate');
    Route::resource('quotations', QuotationController::class)
        ->middleware('permission:view quotations');
    Route::delete('quotation-files/{file}', [QuotationController::class, 'deleteFile'])
        ->name('quotation-files.destroy');
    Route::post('quotations/{quotation}/submit-approval', [QuotationController::class, 'submitForApproval'])
        ->middleware('permission:view quotations')
        ->name('quotations.submit-approval');
    Route::post('quotations/{quotation}/approve', [QuotationController::class, 'approve'])
        ->middleware('permission:approve quotations')
        ->name('quotations.approve');
    Route::post('quotations/{quotation}/reject', [QuotationController::class, 'reject'])
        ->middleware('permission:reject quotations')
        ->name('quotations.reject');
    Route::post('quotations/{quotation}/request-changes', [QuotationController::class, 'requestChanges'])
        ->middleware('permission:reject quotations')
        ->name('quotations.request-changes');
    Route::get('quotations/{quotation}/pdf', [QuotationController::class, 'pdf'])
        ->name('quotations.pdf');
    // Forwarding letter as a separate PDF — same letterhead.
    Route::get('quotations/{quotation}/forwarding-letter/pdf', [QuotationController::class, 'exportForwardingLetterPdf'])
        ->name('quotations.forwarding-letter.pdf');
    Route::post('quotations/{quotation}/email', [QuotationController::class, 'emailToCustomer'])
        ->name('quotations.email');
    // Approver hands off their pending row to someone outside the chain.
    Route::post('quotations/{quotation}/forward-approval', [QuotationController::class, 'forwardApproval'])
        ->middleware('permission:approve quotations')
        ->name('quotations.forward-approval');
    Route::post('quotations/{quotation}/send', [QuotationController::class, 'sendToCustomer'])
        ->middleware('permission:convert quotations')
        ->name('quotations.send');
    Route::post('quotations/{quotation}/customer-response', [QuotationController::class, 'recordCustomerResponse'])
        ->middleware('permission:convert quotations')
        ->name('quotations.customer-response');
    Route::post('quotations/{quotation}/revision', [QuotationController::class, 'createRevision'])
        ->middleware('permission:create quotations')
        ->name('quotations.revision');
    Route::post('quotations/{quotation}/convert', [QuotationController::class, 'convertToWorkOrder'])
        ->middleware('permission:convert quotations')
        ->name('quotations.convert');
    Route::get('quotations-export/excel', [QuotationController::class, 'exportExcel'])
        ->middleware('permission:view quotations')
        ->name('quotations.export.excel');
    Route::get('quotations-export/pdf', [QuotationController::class, 'exportPdf'])
        ->middleware('permission:view quotations')
        ->name('quotations.export.pdf');

    // RFQ Letters — issue official BITAC letters against an RFQ (Bangla/English),
    // print as PDF or email to the customer.
    Route::resource('rfq-letters', RfqLetterController::class)
        ->except(['show'])
        ->parameters(['rfq-letters' => 'rfqLetter']);
    Route::get('rfq-letters/{rfqLetter}/pdf', [RfqLetterController::class, 'pdf'])
        ->name('rfq-letters.pdf');
    Route::post('rfq-letters/{rfqLetter}/email', [RfqLetterController::class, 'email'])
        ->name('rfq-letters.email');
    // Copy a letter into a fresh draft — same body, its own number.
    Route::post('rfq-letters/{rfqLetter}/duplicate', [RfqLetterController::class, 'duplicate'])
        ->name('rfq-letters.duplicate');

    // Work Orders
    // ⚠️ The whole resource used to sit behind `view work-orders` alone — a
    // permission nearly every role holds — so a shop engineer, a QC inspector
    // or a sales officer could create, edit or delete a work order. The
    // narrower permissions already existed and were simply not used.
    // ⚠️ create/store FIRST: Laravel matches in registration order, so with
    // `work-orders/{work_order}` registered ahead of it, `/work-orders/create`
    // binds "create" as the work order and 404s — for everyone, super admin
    // included. (Fourth time in this codebase; see the receivables PDF and the
    // PCD release routes.)
    Route::resource('work-orders', WorkOrderController::class)
        ->only(['create', 'store'])
        ->middleware('permission:create work-orders');
    Route::resource('work-orders', WorkOrderController::class)
        ->only(['index', 'show'])
        ->middleware('permission:view work-orders');
    Route::resource('work-orders', WorkOrderController::class)
        ->only(['edit', 'update', 'destroy'])
        ->middleware('permission:edit work-orders');
    // ⚠️ A deliberate SECOND door onto the work order PDF. PCD's own
    // `pcd.work-orders.pdf` is gated by `view pcd-inbox`, which nobody on the
    // shop floor holds — linking straight at it would hand them a document
    // they cannot open. Same generator, same bytes, gated by `view
    // work-orders`: whoever may read the job may print its work order. (The
    // production op-sheet PDF has exactly this shape; don't "tidy" it away.)
    Route::get('work-orders/{workOrder}/sheet-pdf', [\App\Http\Controllers\Pcd\WorkOrderSectionController::class, 'pdf'])
        ->middleware('permission:view work-orders')
        ->name('work-orders.sheet-pdf');
    Route::post('work-orders/{workOrder}/approve', [WorkOrderController::class, 'approve'])
        ->middleware('permission:approve work-orders')
        ->name('work-orders.approve');

    // MRP
    Route::prefix('mrp')->middleware('permission:view mrp')->group(function () {
        Route::get('{workOrder}', [MRPController::class, 'show'])->name('mrp.show');
        Route::post('{workOrder}/run', [MRPController::class, 'run'])->name('mrp.run');
        Route::post('{workOrder}/requisition', [MRPController::class, 'createRequisition'])->name('mrp.requisition');
    });

    // Operation Sheets
    Route::prefix('operation-sheets')->middleware('permission:view operation-sheets')->group(function () {
        Route::get('/', [OperationSheetController::class, 'index'])->name('operation-sheets.index');
        Route::get('{workOrder}/create', [OperationSheetController::class, 'create'])->name('operation-sheets.create');
        Route::post('{workOrder}', [OperationSheetController::class, 'store'])->name('operation-sheets.store');
        Route::get('{sheet}/edit', [OperationSheetController::class, 'edit'])->name('operation-sheets.edit');
        Route::put('{sheet}', [OperationSheetController::class, 'update'])->name('operation-sheets.update');
        Route::get('{sheet}', [OperationSheetController::class, 'show'])->name('operation-sheets.show');
        Route::get('{sheet}/pdf', [OperationSheetController::class, 'pdf'])->name('operation-sheets.pdf');
        Route::get('{sheet}/qr', [OperationSheetController::class, 'qr'])->name('operation-sheets.qr');

        // Production ↔ PCD query thread per operation sheet.
        Route::get('{sheet}/messages',  [\App\Http\Controllers\ProductionMessageController::class, 'index'])->name('production-messages.index');
        Route::post('{sheet}/messages', [\App\Http\Controllers\ProductionMessageController::class, 'store'])->name('production-messages.store');
    });

    // Streamed message attachment download/preview.
    Route::get('production-messages/files/{file}', [\App\Http\Controllers\ProductionMessageController::class, 'attachment'])
        ->name('production-messages.attachment');

    // ─── Maintenance Requests (shop-floor → manager → technician flow) ───
    // ⚠️ The list and a request's page had NO permission at all — any signed-in
    // user could open them. Gated on the maintenance vocabulary that already
    // existed (Spatie's `|` is OR): whoever raises one, approves one, performs
    // one, or oversees the lot. Each action below keeps its own tighter gate.
    Route::prefix('maintenance-requests')->name('maintenance-requests.')
        ->middleware('permission:submit maintenance-requests|approve maintenance-requests|perform maintenance|view maintenance-requests')
        ->group(function () {
        Route::get('/',                       [\App\Http\Controllers\MaintenanceRequestController::class, 'index'])->name('index');
        Route::get('/create',                 [\App\Http\Controllers\MaintenanceRequestController::class, 'create'])->middleware('permission:submit maintenance-requests')->name('create');
        Route::post('/',                      [\App\Http\Controllers\MaintenanceRequestController::class, 'store'])->middleware('permission:submit maintenance-requests')->name('store');
        Route::get('/{maintenanceRequest}',   [\App\Http\Controllers\MaintenanceRequestController::class, 'show'])->name('show');
        Route::post('/{maintenanceRequest}/approve',  [\App\Http\Controllers\MaintenanceRequestController::class, 'approve'])->middleware('permission:approve maintenance-requests')->name('approve');
        Route::post('/{maintenanceRequest}/reject',   [\App\Http\Controllers\MaintenanceRequestController::class, 'reject'])->middleware('permission:approve maintenance-requests')->name('reject');
        // Start/complete are gated *inline* in the controller — the requesting
        // section + anyone with `perform maintenance` can act, not just techs.
        Route::post('/{maintenanceRequest}/start',    [\App\Http\Controllers\MaintenanceRequestController::class, 'start'])->name('start');
        Route::post('/{maintenanceRequest}/complete', [\App\Http\Controllers\MaintenanceRequestController::class, 'complete'])->name('complete');
        Route::post('/{maintenanceRequest}/cancel',   [\App\Http\Controllers\MaintenanceRequestController::class, 'cancel'])->name('cancel');
    });
    // The two menu entries — Electrical / Mechanical Maintenance — each the list
    // narrowed to its category, on its own path so the sidebar lights it.
    Route::get('maintenance/{category}', [\App\Http\Controllers\MaintenanceRequestController::class, 'index'])
        ->whereIn('category', ['electrical', 'mechanical'])
        ->middleware('permission:submit maintenance-requests|approve maintenance-requests|perform maintenance|view maintenance-requests')
        ->name('maintenance.category');

    // Production (per-section supervisor queue + section handoff routing)
    Route::prefix('production')->middleware('permission:view production')->name('production.')->group(function () {
        Route::get('/queue', [ProductionController::class, 'queue'])->name('queue');
        Route::get('/wos/{workOrderSection}', [ProductionController::class, 'show'])->name('show');
        // Holistic production-cycle timeline for a whole work order.
        Route::get('/work-orders/{workOrder}/cycle', [ProductionController::class, 'cycle'])->name('cycle');
        Route::post('/wos/{workOrderSection}/complete', [ProductionController::class, 'complete'])->name('complete');
        // Partial forward — transfer a quantity of finished pieces to the next section.
        Route::post('/wos/{workOrderSection}/transfer', [ProductionController::class, 'transfer'])->name('transfer');
        // Shop-floor bottleneck flag (→ PCD reroute).
        Route::post('/wos/{workOrderSection}/bottleneck', [ProductionController::class, 'flagBottleneck'])->name('wos.bottleneck');
        Route::delete('/wos/{workOrderSection}/bottleneck', [ProductionController::class, 'clearBottleneck'])->name('wos.bottleneck.clear');
        // The shop's "material received or not" step for a job.
        Route::post('/wos/{workOrderSection}/material', [ProductionController::class, 'markMaterial'])->name('wos.material');
        // Production photos of the job, added from the shop's own job page.
        Route::post('/wos/{workOrderSection}/photos', [ProductionController::class, 'uploadPhotos'])->name('wos.photos');
        // View the PCD operation sheet PDF from the shop floor (production-permission gated).
        Route::get('/op-sheets/{sheet}/pdf', [\App\Http\Controllers\OperationSheetController::class, 'pdf'])->name('op-sheet.pdf');
        // ⚠️ And the WORK ORDER PCD issued — a third door onto the same routing
        // sheet, gated by `view production`. `pcd.work-orders.pdf` needs
        // `view pcd-inbox` and `work-orders.sheet-pdf` needs `view work-orders`,
        // and **`section_supervisor` holds NEITHER** — a bench supervisor
        // standing at this page would be handed a document he cannot open.
        Route::get('/work-orders/{workOrder}/sheet-pdf', [\App\Http\Controllers\Pcd\WorkOrderSectionController::class, 'pdf'])
            ->name('work-order.pdf');
        Route::post('/wos/{workOrderSection}/send-back', [ProductionController::class, 'sendBack'])->name('send-back');
        // The shop's own chain of command: the নির্বাহী প্রকৌশলী forwards a job
        // to one of his assistant engineers (or straight to a sub-section),
        // the engineer receives it, and can hand it back with a reason.
        Route::post('/wos/{workOrderSection}/forward', [ProductionController::class, 'forward'])->name('wos.forward');
        Route::post('/wos/{workOrderSection}/receive', [ProductionController::class, 'receive'])->name('wos.receive');
        Route::post('/wos/{workOrderSection}/hand-back', [ProductionController::class, 'handBack'])->name('wos.hand-back');
        Route::post('/op-steps/{step}/mark', [ProductionController::class, 'markStep'])->name('op-steps.mark');
        // Shop in-charge assigns a step to one of the shop's sub-sections.
        Route::post('/op-steps/{step}/assign-sub-section', [ProductionController::class, 'assignSubSection'])->name('op-steps.assign-sub');
        // Who is responsible for this one operation — the bench's select above
        // says WHERE, this says WHO, and it is how an AE/SAE finds the work.
        Route::post('/op-steps/{step}/assign-user', [ProductionController::class, 'assignStepUser'])->name('op-steps.assign-user');
        // Quantity-based daily production logging.
        Route::post('/op-steps/{step}/log', [ProductionController::class, 'logProduction'])->name('op-steps.log');
        Route::delete('/production-logs/{productionLog}', [ProductionController::class, 'deleteProductionLog'])->name('logs.destroy');
    });

    // Schedule (Gantt)
    Route::middleware('permission:view schedule')->group(function () {
        Route::get('/schedule', [ScheduleController::class, 'index'])->name('schedule.index');
        Route::post('/schedule', [ScheduleController::class, 'store'])->name('schedule.store');
        Route::post('/schedule/auto', [ScheduleController::class, 'autoSchedule'])->name('schedule.auto');
    });

    // Shop Floor
    Route::prefix('shop-floor')->middleware('permission:view shop-floor')->group(function () {
        Route::get('/', [ShopFloorController::class, 'index'])->name('shop-floor.index');
        Route::post('/start', [ShopFloorController::class, 'start'])->name('shop-floor.start');
        Route::post('/stop', [ShopFloorController::class, 'stop'])->name('shop-floor.stop');
        Route::post('/downtime', [ShopFloorController::class, 'downtime'])->name('shop-floor.downtime');
        Route::get('/scan/{qrCode}', [ShopFloorController::class, 'scan'])->name('shop-floor.scan');
    });

    // WIP (Work in Progress)
    Route::get('/wip', [WIPController::class, 'index'])
        ->middleware('permission:view wip')
        ->name('wip.index');

    // QC
    Route::prefix('qc')->middleware('permission:view qc')->group(function () {
        Route::get('/', [QcController::class, 'index'])->name('qc.index');
        Route::get('/create', [QcController::class, 'create'])->name('qc.create');
        Route::post('/', [QcController::class, 'store'])->name('qc.store');
        Route::get('inspection/{inspection}', [QcController::class, 'show'])->name('qc.show');
        Route::get('inspection/{inspection}/pdf', [QcController::class, 'pdf'])->name('qc.pdf');
        Route::post('inspection/{inspection}/share', [QcController::class, 'toggleShare'])->name('qc.share');
        // Combined Job-level QC certificate (multi-item) — only renders when
        // every operation sheet has a passing final inspection.
        Route::get('work-orders/{workOrder}/certificate', [QcController::class, 'jobCertificate'])->name('qc.job-certificate');
    });

    // NCR
    Route::prefix('ncrs')->middleware('permission:view qc')->group(function () {
        Route::get('/', [NcrController::class, 'index'])->name('ncrs.index');
        Route::post('/', [NcrController::class, 'store'])->name('ncrs.store');
        Route::get('{ncr}', [NcrController::class, 'show'])->name('ncrs.show');
        Route::post('{ncr}/rework', [NcrController::class, 'createRework'])->name('ncrs.rework');
    });

    // Delivery
    Route::prefix('delivery')->middleware('permission:view delivery')->group(function () {
        Route::get('/', [DeliveryController::class, 'index'])->name('delivery.index');
        // ⚠️ Reading the deliveries is `view delivery`; raising and confirming
        // one are their own permissions (they used to ride on `view delivery`).
        Route::get('create', [DeliveryController::class, 'create'])->middleware('permission:create delivery')->name('delivery.create');
        Route::post('/', [DeliveryController::class, 'store'])->middleware('permission:create delivery')->name('delivery.store');
        Route::get('{delivery}', [DeliveryController::class, 'show'])->name('delivery.show');
        Route::get('{delivery}/pdf', [DeliveryController::class, 'pdf'])->name('delivery.pdf');
        Route::post('{delivery}/complete', [DeliveryController::class, 'complete'])->middleware('permission:complete delivery')->name('delivery.complete');
        // A one-time link / QR code for the receiver to sign on his phone.
        Route::post('{delivery}/receipt-link', [DeliveryController::class, 'receiptLink'])->middleware('permission:complete delivery')->name('delivery.receipt-link');
    });

    // Invoices
    Route::prefix('invoices')->middleware('permission:view invoices')->group(function () {
        Route::get('/', [InvoiceController::class, 'index'])->name('invoices.index');
        // Raising a bill (App\Services\JobBilling): partial / full for delivered
        // challans, or an advance before delivery. ⚠️ Declared BEFORE
        // `{invoice}`, or "raise" / "advance" bind as an invoice and 404.
        // Billing is its own act — deliberately NOT a side effect of confirming a delivery.
        Route::middleware('permission:create invoices')->group(function () {
            Route::get('raise', [InvoiceController::class, 'raiseForm'])->name('invoices.raise');
            Route::post('raise', [InvoiceController::class, 'raise'])->name('invoices.raise.store');
            Route::get('advance', [InvoiceController::class, 'advanceForm'])->name('invoices.advance');
            Route::post('advance', [InvoiceController::class, 'storeAdvance'])->name('invoices.advance.store');
        });
        Route::get('{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
        Route::get('{invoice}/pdf', [InvoiceController::class, 'downloadPdf'])->name('invoices.pdf');
        Route::post('{invoice}/acknowledge', [InvoiceController::class, 'acknowledge'])->name('invoices.acknowledge');
        // Kept so old links and bookmarks land on a message, not a 404.
        Route::post('{invoice}/mark-paid', [InvoiceController::class, 'markPaid'])->name('invoices.mark-paid');

        // The forwarding letter that travels with the bill, and sending the
        // three together (letter + bill + মূসক ৬.৩).
        Route::get('{invoice}/letter', [InvoiceController::class, 'editLetter'])->name('invoices.letter.edit');
        Route::put('{invoice}/letter', [InvoiceController::class, 'updateLetter'])->name('invoices.letter.update');
        Route::get('{invoice}/letter/pdf', [InvoiceController::class, 'letterPdf'])->name('invoices.letter.pdf');
        // Letter · bill · Gate Pass Out · challan · মূসক ৬.৩ as one PDF, to view and print together.
        Route::get('{invoice}/documents/pdf', [InvoiceController::class, 'documentsPdf'])->name('invoices.documents.pdf');
        Route::post('{invoice}/email', [InvoiceController::class, 'email'])->name('invoices.email');

        // The Accounts Officer signs the bill itself. Same desk that raises
        // one, so the same permission — and separate from signing the letter.
        Route::middleware('permission:create invoices')->group(function () {
            Route::post('{invoice}/sign', [InvoiceController::class, 'sign'])->name('invoices.sign');
            Route::delete('{invoice}/sign', [InvoiceController::class, 'unsign'])->name('invoices.unsign');
        });
    });

    // ─── Billing & Accounts → Gate Pass Out: PCD's passes, read-only + PDF ─
    // A second door onto passes whose own screens sit behind `view pcd`.
    Route::middleware('permission:view invoices')->group(function () {
        Route::get('billing/gate-pass-out', [\App\Http\Controllers\BillingGatePassController::class, 'index'])->name('billing.gate-pass-out.index');
        Route::get('billing/gate-pass-out/{gatePass}/pdf', [\App\Http\Controllers\BillingGatePassController::class, 'pdf'])->name('billing.gate-pass-out.pdf');
        // …and the delivery challans, for the copy that goes with the bill.
        Route::get('billing/delivery-challans', [\App\Http\Controllers\BillingDeliveryChallanController::class, 'index'])->name('billing.delivery-challans.index');
        Route::get('billing/delivery-challans/{delivery}/pdf', [\App\Http\Controllers\BillingDeliveryChallanController::class, 'pdf'])->name('billing.delivery-challans.pdf');
    });

    // ─── Billing & Accounts → Money Receipt (2026-11-01) ───────────────────
    // A receipt for cash / cheque received, printed like the receipt book.
    // Its own book — it does not touch the payment ledger.
    Route::prefix('billing/money-receipts')->name('billing.money-receipts.')->group(function () {
        $c = \App\Http\Controllers\MoneyReceiptController::class;
        Route::middleware('permission:view payments')->group(function () use ($c) {
            Route::get('/', [$c, 'index'])->name('index');
            Route::get('/{receipt}/pdf', [$c, 'pdf'])->name('pdf');
        });
        Route::middleware('permission:record payments')->group(function () use ($c) {
            Route::post('/', [$c, 'store'])->name('store');
            Route::post('/{receipt}', [$c, 'update'])->name('update');
            Route::post('/{receipt}/cancel', [$c, 'cancel'])->name('cancel');
        });
    });

    // ─── Billing & Accounts → AIT Records / VAT Records (2026-11-01) ──────
    // What clients deducted at source, kept by hand with the certificate.
    // One controller; the kind is the route's default.
    foreach (['ait', 'vat'] as $kind) {
        $c = \App\Http\Controllers\TaxRecordController::class;
        Route::prefix("billing/{$kind}-records")->name("billing.{$kind}-records.")->group(function () use ($c, $kind) {
            Route::middleware('permission:view payments')->group(function () use ($c, $kind) {
                Route::get('/', [$c, 'index'])->name('index')->defaults('kind', $kind);
                Route::get('/{record}/file', [$c, 'file'])->name('file')->defaults('kind', $kind);
            });
            Route::middleware('permission:record payments')->group(function () use ($c, $kind) {
                Route::post('/', [$c, 'store'])->name('store')->defaults('kind', $kind);
                Route::post('/{record}', [$c, 'update'])->name('update')->defaults('kind', $kind);
                Route::delete('/{record}', [$c, 'destroy'])->name('destroy')->defaults('kind', $kind);
            });
        });
    }

    // ─── Payments ledger: advance, part payments, deductions, security ────
    // Collections are their own desk — see App\Services\PaymentLedger for the
    // three rules every figure here obeys.
    Route::middleware('permission:view payments')->group(function () {
        Route::get('payments', [\App\Http\Controllers\PaymentController::class, 'index'])->name('payments.index');
        Route::get('receivables', [\App\Http\Controllers\ReceivablesController::class, 'index'])->name('receivables.index');
        // ⚠️ BEFORE the {customer} route. Laravel matches in registration
        // order and takes the first hit, so declared after it, /receivables/pdf
        // would bind "pdf" as the customer and 404 on the model.
        Route::get('receivables/pdf', [\App\Http\Controllers\ReceivablesController::class, 'pdf'])->name('receivables.pdf');
        Route::get('receivables/{customer}', [\App\Http\Controllers\ReceivablesController::class, 'show'])->name('receivables.show');
        // Delivered value vs payment received, per job and per client.
        Route::get('delivered-vs-received', [\App\Http\Controllers\DeliveryCollectionController::class, 'index'])->name('delivered-vs-received.index');
        Route::get('delivered-vs-received/pdf', [\App\Http\Controllers\DeliveryCollectionController::class, 'pdf'])->name('delivered-vs-received.pdf');

        Route::middleware('permission:record payments')->group(function () {
            Route::post('payments', [\App\Http\Controllers\PaymentController::class, 'store'])->name('payments.store');
            Route::post('payments/apply-advance', [\App\Http\Controllers\PaymentController::class, 'applyAdvance'])
                ->name('payments.apply-advance');
            // One retention line at a time — the release settles the bill the
            // security was cut from, and a payment row points at one bill.
            Route::post('payments/release-security/{deduction}', [\App\Http\Controllers\PaymentController::class, 'releaseSecurity'])
                ->name('payments.release-security');
        });

        Route::delete('payments/{payment}', [\App\Http\Controllers\PaymentController::class, 'destroy'])
            ->middleware('permission:delete payments')->name('payments.destroy');
    });

    // Reports
    Route::prefix('reports')->middleware('permission:view reports')->group(function () {
        Route::get('/production', [ReportController::class, 'production'])->name('reports.production');
        Route::get('/rejection-rate', [ReportController::class, 'rejectionRate'])->name('reports.rejection-rate');
        Route::get('/lead-time', [ReportController::class, 'leadTime'])->name('reports.lead-time');
        Route::get('/oee', [ReportController::class, 'oee'])->name('reports.oee');
        Route::get('/{type}/export', [ReportController::class, 'export'])->name('reports.export');
    });

    // ─── Target vs Achievement ───────────────────────────────────────────
    // ⚠️ Deliberately OUTSIDE `permission:view reports`. The report moved to
    // IED → Reports (gated on `view rfqs`), and an IED officer does NOT hold
    // `view reports` — left in that group, saving a target or opening a
    // breakdown would 403 for exactly the people whose job it now is.
    Route::prefix('reports')->group(function () {
        // Just a redirect to the IED page; anyone signed in may follow an old link.
        Route::get('/target-achievement', [\App\Http\Controllers\TargetController::class, 'index'])
            ->name('reports.target-achievement');
        // Spatie's `|` is OR — IED reads it, the production reports desk still can.
        Route::get('/target-achievement/{center}/breakdown', [\App\Http\Controllers\TargetController::class, 'breakdown'])
            ->middleware('permission:view rfqs|view reports')
            ->name('reports.target-achievement.breakdown');
        Route::post('/target-achievement', [\App\Http\Controllers\TargetController::class, 'store'])
            ->middleware('permission:set targets')
            ->name('reports.target-achievement.store');
    });

    // Admin
    Route::prefix('admin')->group(function () {
        // ⚠️ Deleting a staff account is SUPER-ADMIN ONLY, and it is a role
        // check, not a permission — `manage users` is held by ordinary admins,
        // and the cascade behind this route takes a person's quotations and
        // work orders (with the whole money ledger) with them. The controller
        // still refuses an account that has worked; this decides who may even
        // delete one that hasn't.
        Route::delete('users/{user}', [UserController::class, 'destroy'])
            ->middleware('role:super-admin|super_admin')
            ->name('admin.users.destroy');
        Route::resource('users', UserController::class)
            ->except(['destroy'])
            ->middleware('permission:manage users')
            ->names('admin.users');
        Route::post('users/{user}/deactivate', [UserController::class, 'deactivate'])
            ->middleware('permission:manage users')
            ->name('admin.users.deactivate');
        Route::post('users/{user}/activate', [UserController::class, 'activate'])
            ->middleware('permission:manage users')
            ->name('admin.users.activate');
        // The post goes to the next person: a new account on the post's email,
        // the old one retired with its history (App\Services\PostHandover).
        Route::post('users/{user}/hand-over', [UserController::class, 'handOver'])
            ->middleware('permission:manage users')
            ->name('admin.users.hand-over');

        // Managing another user's signature blocks (same controller as the
        // profile routes; it decides whose signatures you may touch).
        Route::middleware('permission:manage users')->group(function () {
            Route::post('users/{user}/signatures', [UserSignatureController::class, 'store'])->name('admin.users.signatures.store');
            Route::patch('users/signatures/{signature}/default', [UserSignatureController::class, 'setDefault'])->name('admin.users.signatures.default');
            Route::delete('users/signatures/{signature}', [UserSignatureController::class, 'destroy'])->name('admin.users.signatures.destroy');
        });

        // PCD gate-pass approver pool (any one approves a pass).
        Route::middleware('permission:manage users')->group(function () {
            Route::get('gate-pass-approvers',  [\App\Http\Controllers\Admin\GatePassApproverController::class, 'index'])->name('admin.gate-pass-approvers.index');
            Route::post('gate-pass-approvers', [\App\Http\Controllers\Admin\GatePassApproverController::class, 'store'])->name('admin.gate-pass-approvers.store');
            Route::delete('gate-pass-approvers/{approver}', [\App\Http\Controllers\Admin\GatePassApproverController::class, 'destroy'])->name('admin.gate-pass-approvers.destroy');
        });

        // ⚠️ Super admin only (2026-10-26). Whoever edits roles can give their
        // own role `view all centres` or `manage users` — with several
        // centres, `manage roles` alone would let one centre's admin make
        // themselves everyone's.
        Route::resource('roles', RoleController::class)
            ->middleware(['permission:manage roles', 'role:super-admin|super_admin'])
            ->names('admin.roles')
            ->except(['show']);

        Route::resource('customers', CustomerManagementController::class)
            ->middleware('permission:manage customers')
            ->names('admin.customers');

        // ─── Portfolio (public-facing content management) ────────────────
        Route::resource('portfolio', AdminPortfolioController::class)
            ->middleware('permission:manage portfolio')
            ->names('admin.portfolio')
            ->parameters(['portfolio' => 'portfolio']);
        Route::post('portfolio/{portfolio}/toggle-publish', [AdminPortfolioController::class, 'togglePublish'])
            ->middleware('permission:manage portfolio')
            ->name('admin.portfolio.toggle-publish');
        Route::delete('portfolio-photos/{photo}', [AdminPortfolioController::class, 'deletePhoto'])
            ->middleware('permission:manage portfolio')
            ->name('admin.portfolio.delete-photo');

        // ─── Website (the public corporate site: copy, news, galleries, links) ──
        // Products come from `portfolio` above, clients from `customers` and the
        // address from the centre's letterhead — this is only what's left over.
        Route::prefix('website')->middleware('permission:manage portfolio')->group(function () {
            Route::get('/',      [AdminWebsiteController::class, 'index'])->name('admin.website.index');
            Route::put('text',   [AdminWebsiteController::class, 'updateText'])->name('admin.website.text');

            // ⚠️ `news/create` BEFORE `news/{post}`, or "create" binds as the
            // post and 404s. (Sixth time in this codebase.)
            Route::get('news/create',        [AdminWebsiteController::class, 'newsCreate'])->name('admin.website.news.create');
            Route::post('news',              [AdminWebsiteController::class, 'newsStore'])->name('admin.website.news.store');
            Route::get('news/{post}/edit',   [AdminWebsiteController::class, 'newsEdit'])->name('admin.website.news.edit');
            Route::put('news/{post}',        [AdminWebsiteController::class, 'newsUpdate'])->name('admin.website.news.update');
            Route::delete('news/{post}',     [AdminWebsiteController::class, 'newsDestroy'])->name('admin.website.news.destroy');

            Route::post('gallery',          [AdminWebsiteController::class, 'galleryStore'])->name('admin.website.gallery.store');
            Route::put('gallery/{item}',    [AdminWebsiteController::class, 'galleryUpdate'])->name('admin.website.gallery.update');
            Route::delete('gallery/{item}', [AdminWebsiteController::class, 'galleryDestroy'])->name('admin.website.gallery.destroy');

            Route::post('hero',           [AdminWebsiteController::class, 'heroStore'])->name('admin.website.hero.store');
            Route::put('hero/{slide}',    [AdminWebsiteController::class, 'heroUpdate'])->name('admin.website.hero.update');
            Route::delete('hero/{slide}', [AdminWebsiteController::class, 'heroDestroy'])->name('admin.website.hero.destroy');

            Route::post('offices',            [AdminWebsiteController::class, 'officeStore'])->name('admin.website.offices.store');
            Route::put('offices/{office}',      [AdminWebsiteController::class, 'officeUpdate'])->name('admin.website.offices.update');
            Route::delete('offices/{office}',   [AdminWebsiteController::class, 'officeDestroy'])->name('admin.website.offices.destroy');
            Route::post('offices/{office}/contacts', [AdminWebsiteController::class, 'contactStore'])->name('admin.website.contacts.store');
            Route::put('office-contacts/{contact}',  [AdminWebsiteController::class, 'contactUpdate'])->name('admin.website.contacts.update');
            Route::delete('office-contacts/{contact}', [AdminWebsiteController::class, 'contactDestroy'])->name('admin.website.contacts.destroy');

            Route::post('partners',           [AdminWebsiteController::class, 'partnerStore'])->name('admin.website.partners.store');
            Route::put('partners/{partner}',    [AdminWebsiteController::class, 'partnerUpdate'])->name('admin.website.partners.update');
            Route::delete('partners/{partner}', [AdminWebsiteController::class, 'partnerDestroy'])->name('admin.website.partners.destroy');

            Route::post('services',          [AdminWebsiteController::class, 'serviceStore'])->name('admin.website.services.store');
            Route::put('services/{service}',    [AdminWebsiteController::class, 'serviceUpdate'])->name('admin.website.services.update');
            Route::delete('services/{service}', [AdminWebsiteController::class, 'serviceDestroy'])->name('admin.website.services.destroy');

            Route::post('links',          [AdminWebsiteController::class, 'linkStore'])->name('admin.website.links.store');
            Route::put('links/{link}',    [AdminWebsiteController::class, 'linkUpdate'])->name('admin.website.links.update');
            Route::delete('links/{link}', [AdminWebsiteController::class, 'linkDestroy'])->name('admin.website.links.destroy');
        });

        // ─── System Reset (super-admin only — guarded inside controller) ───
        Route::get('system/reset',  [SystemResetController::class, 'index'])
            ->name('admin.system.reset.index');
        Route::post('system/reset', [SystemResetController::class, 'wipe'])
            ->name('admin.system.reset.wipe');

        Route::get('audit-log', [AuditLogController::class, 'index'])
            ->middleware('permission:view audit-log')
            ->name('admin.audit-log');

        Route::get('ai-usage', [\App\Http\Controllers\Admin\AiUsageController::class, 'index'])
            ->middleware('permission:view ai-usage')
            ->name('admin.ai-usage');

        // ⚠️ Branding and the chatbot are BITAC-wide — every centre and the
        // public website wear the same colour — so they are the super admin's,
        // not a centre admin's (who also holds `manage users`).
        Route::get('branding', [BrandingController::class, 'index'])
            ->middleware(['permission:manage users', 'role:super-admin|super_admin'])
            ->name('admin.branding');
        Route::post('branding', [BrandingController::class, 'update'])
            ->middleware(['permission:manage users', 'role:super-admin|super_admin'])
            ->name('admin.branding.update');

        Route::get('chatbot-settings', [\App\Http\Controllers\Admin\ChatbotSettingsController::class, 'index'])
            ->middleware(['permission:manage users', 'role:super-admin|super_admin'])
            ->name('admin.chatbot-settings');
        Route::post('chatbot-settings', [\App\Http\Controllers\Admin\ChatbotSettingsController::class, 'update'])
            ->middleware(['permission:manage users', 'role:super-admin|super_admin'])
            ->name('admin.chatbot-settings.update');

        // Centers — manage each BITAC center + its PDF letterhead config
        Route::get('centers',                [\App\Http\Controllers\Admin\CenterController::class, 'index'])
            ->middleware('permission:manage users')
            ->name('admin.centers.index');
        Route::post('centers',               [\App\Http\Controllers\Admin\CenterController::class, 'store'])
            ->middleware('role:super-admin|super_admin')
            ->name('admin.centers.store');
        Route::get('centers/{center}/edit',  [\App\Http\Controllers\Admin\CenterController::class, 'edit'])
            ->middleware('permission:manage users')
            ->name('admin.centers.edit');
        Route::post('centers/{center}',      [\App\Http\Controllers\Admin\CenterController::class, 'update'])
            ->middleware('permission:manage users')
            ->name('admin.centers.update');

        // Phase 0 — Foundation: Sections / Operators / Machines master data
        Route::resource('sections', SectionController::class)
            ->middleware('permission:manage sections')
            ->names('admin.sections');
        Route::resource('operators', OperatorController::class)
            ->middleware('permission:manage operators')
            ->names('admin.operators');
        Route::resource('machines', MachineController::class)
            ->middleware('permission:manage machines')
            ->names('admin.machines');
        Route::resource('materials', MaterialController::class)
            ->middleware('permission:manage materials-master')
            ->names('admin.materials');
        Route::resource('material-categories', \App\Http\Controllers\Admin\MaterialCategoryController::class)
            ->middleware('permission:manage materials-master')
            ->names('admin.material-categories')
            ->parameters(['material-categories' => 'materialCategory'])
            ->except(['show']);
        Route::resource('gate-pass-condition-notes', \App\Http\Controllers\Admin\GatePassConditionNoteController::class)
            ->middleware('permission:manage gate-pass-notes')
            ->names('admin.gate-pass-condition-notes')
            ->parameters(['gate-pass-condition-notes' => 'gatePassConditionNote'])
            ->except(['show']);
        Route::resource('operations', MachiningOperationController::class)
            ->middleware('permission:manage operations-master')
            ->names('admin.operations')
            ->parameters(['operations' => 'operation']);
        Route::resource('job-categories', JobCategoryController::class)
            ->middleware('permission:manage materials-master')
            ->names('admin.job-categories')
            ->parameters(['job-categories' => 'jobCategory'])
            ->except(['show']);
        // Client sectors — one NATIONAL list (not per centre), so IED's
        // sector-wise figures stay comparable across every BITAC centre.
        Route::resource('sectors', \App\Http\Controllers\Admin\SectorController::class)
            ->middleware('permission:manage materials-master')
            ->names('admin.sectors')
            ->parameters(['sectors' => 'sector'])
            ->only(['index', 'store', 'update', 'destroy']);
        // What a client cuts out of a payment. NATIONAL, like sectors —
        // "security held across BITAC" has to be one comparable figure.
        Route::resource('payment-deduction-types', \App\Http\Controllers\Admin\PaymentDeductionTypeController::class)
            ->middleware('permission:manage materials-master')
            ->names('admin.payment-deduction-types')
            ->parameters(['payment-deduction-types' => 'paymentDeductionType'])
            ->only(['index', 'store', 'update', 'destroy']);
        Route::resource('qc-checkpoints', \App\Http\Controllers\Admin\QcCheckpointController::class)
            ->middleware('permission:manage materials-master')
            ->names('admin.qc-checkpoints')
            ->parameters(['qc-checkpoints' => 'qcCheckpoint'])
            ->except(['show']);
        Route::resource('products', \App\Http\Controllers\Admin\ProductController::class)
            ->middleware('permission:manage materials-master')
            ->names('admin.products')
            ->parameters(['products' => 'product'])
            ->except(['show']);
        Route::post('machines/{machine}/state', [MachineController::class, 'changeState'])
            ->middleware('permission:manage machines')
            ->name('admin.machines.state');
        Route::post('machines/{machine}/maintenance', [MachineController::class, 'logMaintenance'])
            ->middleware('permission:manage machines')
            ->name('admin.machines.maintenance');

        Route::get('approval-chain', [ApprovalChainController::class, 'index'])
            ->middleware('permission:manage users')
            ->name('admin.approval-chain');
        Route::post('approval-chain', [ApprovalChainController::class, 'store'])
            ->middleware('permission:manage users')
            ->name('admin.approval-chain.store');
        Route::put('approval-chain/{approvalChain}', [ApprovalChainController::class, 'update'])
            ->middleware('permission:manage users')
            ->name('admin.approval-chain.update');
        Route::delete('approval-chain/{approvalChain}', [ApprovalChainController::class, 'destroy'])
            ->middleware('permission:manage users')
            ->name('admin.approval-chain.destroy');
        Route::post('approval-chain/reorder', [ApprovalChainController::class, 'reorder'])
            ->middleware('permission:manage users')
            ->name('admin.approval-chain.reorder');
    });
});

// ======================================================================
// Customer Portal Routes
// ======================================================================
// Force-change-password routes — auth required but exempt from the change-required gate
Route::middleware(['auth:customer'])->prefix('customer')->name('customer.')->group(function () {
    Route::get('/password/force',  [\App\Http\Controllers\Customer\CustomerForcePasswordController::class, 'show'])->name('password.force.show');
    Route::post('/password/force', [\App\Http\Controllers\Customer\CustomerForcePasswordController::class, 'update'])->name('password.force.update');
});

Route::middleware(['auth:customer', 'customer.password.changed'])->prefix('customer')->name('customer.')->group(function () {
    Route::get('/dashboard', [CustomerDashboardController::class, 'index'])->name('dashboard');

    // Notifications (bell + full-page list)
    Route::get('/notifications',                       [\App\Http\Controllers\Customer\CustomerNotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/poll',                  [\App\Http\Controllers\Customer\CustomerNotificationController::class, 'poll'])->name('notifications.poll');
    Route::post('/notifications/{notification}/read',  [\App\Http\Controllers\Customer\CustomerNotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all',             [\App\Http\Controllers\Customer\CustomerNotificationController::class, 'markAllRead'])->name('notifications.read-all');

    Route::get('/rfqs',                       [\App\Http\Controllers\Customer\CustomerRfqController::class, 'index'])->name('rfqs.index');
    Route::get('/rfqs/create',                [\App\Http\Controllers\Customer\CustomerRfqController::class, 'create'])->name('rfqs.create');
    Route::post('/rfqs',                      [\App\Http\Controllers\Customer\CustomerRfqController::class, 'store'])->name('rfqs.store');
    Route::get('/rfqs/{rfq}',                 [\App\Http\Controllers\Customer\CustomerRfqController::class, 'show'])->name('rfqs.show');
    Route::post('/rfqs/{rfq}/cancel',         [\App\Http\Controllers\Customer\CustomerRfqController::class, 'cancel'])->name('rfqs.cancel');
    Route::get('/rfqs/{rfq}/letter',          [\App\Http\Controllers\Customer\CustomerRfqController::class, 'letter'])->name('rfqs.letter');
    Route::post('/rfqs/{rfq}/issue-work-order', [\App\Http\Controllers\Customer\CustomerRfqController::class, 'issueWorkOrder'])->name('rfqs.issue-work-order');

    Route::get('/work-orders', [CustomerWorkOrderController::class, 'index'])->name('work-orders.index');
    Route::get('/work-orders/{workOrder}', [CustomerWorkOrderController::class, 'show'])->name('work-orders.show');
    Route::post('/work-orders/{workOrder}/emergency-request',
        [\App\Http\Controllers\Customer\CustomerEmergencyRequestController::class, 'store']
    )->name('work-orders.emergency-request');

    Route::get('/invoices',                     [CustomerInvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/invoices/{invoice}',           [CustomerInvoiceController::class, 'show'])->name('invoices.show');
    Route::get('/invoices/{invoice}/pdf',       [CustomerInvoiceController::class, 'pdf'])->name('invoices.pdf');
    Route::get('/invoices/{invoice}/download',  [CustomerInvoiceController::class, 'download'])->name('invoices.download');

    Route::get('/complaints',         [\App\Http\Controllers\Customer\CustomerComplaintController::class, 'index'])->name('complaints.index');
    Route::get('/complaints/create',  [\App\Http\Controllers\Customer\CustomerComplaintController::class, 'create'])->name('complaints.create');
    Route::get('/complaints/{complaint}', [\App\Http\Controllers\Customer\CustomerComplaintController::class, 'show'])->name('complaints.show');
    Route::post('/complaints',        [\App\Http\Controllers\Customer\CustomerComplaintController::class, 'store'])->name('complaints.store');

    Route::get('/documents', [\App\Http\Controllers\Customer\CustomerDocumentController::class, 'index'])->name('documents.index');
    Route::get('/documents/quotation/{quotation}',     [\App\Http\Controllers\Customer\CustomerDocumentController::class, 'quotation'])->name('documents.quotation');
    Route::get('/documents/quotation/{quotation}/forwarding-letter', [\App\Http\Controllers\Customer\CustomerDocumentController::class, 'quotationForwardingLetter'])->name('documents.quotation.forwarding-letter');
    Route::get('/documents/challan/{delivery}',        [\App\Http\Controllers\Customer\CustomerDocumentController::class, 'challan'])->name('documents.challan');
    Route::get('/documents/inspection/{inspection}',   [\App\Http\Controllers\Customer\CustomerDocumentController::class, 'inspectionCert'])->name('documents.inspection');
    Route::get('/documents/gate-pass/{gatePass}',      [\App\Http\Controllers\Customer\CustomerDocumentController::class, 'gatePass'])->name('documents.gate-pass');

    // Completion certificates — customer issues after WO delivered.
    Route::post('/work-orders/{workOrder}/completion-certificate',  [\App\Http\Controllers\Customer\CustomerCompletionCertificateController::class, 'store'])->name('work-orders.completion-certificate.store');
    Route::get('/documents/completion-certificate/{certificate}',   [\App\Http\Controllers\Customer\CustomerCompletionCertificateController::class, 'show'])->name('documents.completion-certificate');
});
