<?php

use App\Http\Controllers\ActivityApplicationController;
use App\Http\Controllers\ChatbotInfoController;
use App\Models\ActivityApplication;
use App\Models\ChatbotInfo;
use App\Models\ChatbotInfoLog;
use App\Models\ChatbotInfoVersion;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function (Request $request) {
    return Inertia::render('Staff', [
        'applications' => ActivityApplication::query()
            ->when($request->user(), fn ($query, $user) => $query->where('felo_id', $user->getAuthIdentifier()))
            ->latest()
            ->get(),
    ]);
})->name('staff');

Route::post('/activity-applications', [ActivityApplicationController::class, 'store'])
    ->name('activity-applications.store');

Route::get('/admin', function () {
    $chatbot = ChatbotInfo::query()->find(request()->query('chatbot_id'))
        ?? ChatbotInfo::query()->first();

    if ($chatbot === null) {
        $chatbot = ChatbotInfo::create([
            'content_id' => 'INFO-KTR-001',
            'category' => 'Registration Guidelines',
            'target_audience' => 'All Undergraduate Residents',
            'title' => 'Room Registration Procedures & Guidelines',
            'keywords' => 'registration, guidelines, room booking, step by step',
            'content' => "1. Check Registration Period: Ensure your cohort's window is active in the KTR Portal.\n2. Browse Available Blocks: Review room configurations for Block TR01 - TR06.\n3. Review Eligibility & Merit Cutoff: Verify minimum collegiate merit requirement (>= 65 merit points).\n4. Select Desired Room & Bed: Choose your vacant bed slot (Bed A or Bed B).\n5. Confirm & Submit Reservation: Finalize acknowledgment of UTM Residential Regulations.\n6. Need Assistance? Contact your assigned Felo Penasihat Blok or visit the KTR Administration Office.",
            'faqs' => [
                ['question' => 'When can I register for a room?', 'answer' => 'Check the active registration period in the KTR Portal.'],
                ['question' => 'What is the minimum merit requirement?', 'answer' => 'A minimum of 65 merit points is required.'],
                ['question' => 'Who can help me with registration?', 'answer' => 'Contact your assigned Felo Penasihat Blok or visit the KTR Administration Office.'],
            ],
            'status' => 'not deployed',
        ]);
    }

    $chatbotEntries = ChatbotInfo::query()
        ->orderBy('id')
        ->get([
            'id',
            'content_id',
            'category',
            'target_audience',
            'title',
            'keywords',
            'content',
            'faqs',
            'status',
            'updated_at',
        ]);
    $chatbotEntryIds = $chatbotEntries->pluck('id');
    $chatbotLogs = ChatbotInfoLog::query()
        ->whereIn('chatbot_info_id', $chatbotEntryIds)
        ->whereIn('action', [
            'Draft saved',
            'Deployed',
            'Version deleted',
            'Version restored',
            'Permanently deleted',
        ])
        ->latest('id')
        ->limit(5)
        ->get();
    $chatbotVersions = ChatbotInfoVersion::query()
        ->with('chatbotInfo:id,content_id,title,category,status')
        ->latest('updated_at')
        ->latest('id')
        ->get();
    $recentlyDeletedVersions = ChatbotInfoVersion::onlyTrashed()
        ->with('chatbotInfo:id,content_id,title,category')
        ->latest('deleted_at')
        ->get();
    $lastDeployedVersion = $chatbotVersions->firstWhere('status', 'deployed');

    $applications = ActivityApplication::query()
        ->whereIn('status', ['pending', 'approved', 'rejected'])
        ->latest()
        ->get()
        ->each(fn (ActivityApplication $application) => $application->setAttribute(
            'has_proposal_document',
            $application->proposal_document_path !== null,
        ));

    return Inertia::render('Admin', [
        'applications' => $applications,
        'chatbot' => $chatbot,
        'chatbotLogs' => $chatbotLogs,
        'chatbotVersions' => $chatbotVersions,
        'chatbotEntries' => $chatbotEntries,
        'recentlyDeletedVersions' => $recentlyDeletedVersions,
        'recentlyDeletedCount' => $recentlyDeletedVersions->count(),
        'lastDeployedAt' => $lastDeployedVersion?->updated_at,
        'showChatbot' => request()->query('modal') === 'chatbot',
        'successMessage' => session('success'),
    ]);
})->name('admin');

Route::patch('/admin/activity-applications/{application}', [ActivityApplicationController::class, 'review'])
    ->name('admin.activity-applications.review');

Route::get('/admin/activity-applications/{application}/document', [ActivityApplicationController::class, 'document'])
    ->name('admin.activity-applications.document');

// Chatbot Management Routes
Route::post('/chatbot-info', [ChatbotInfoController::class, 'store'])->name('chatbot.store');
Route::put('/chatbot-info/{id}', [ChatbotInfoController::class, 'update'])->name('chatbot.update');
Route::delete('/chatbot-info/{id}', [ChatbotInfoController::class, 'destroy'])->name('chatbot.destroy');
Route::post('/chatbot-info/{id}/deploy', [ChatbotInfoController::class, 'deploy'])->name('chatbot.deploy');
Route::post('/chatbot-info/{id}/versions/{versionId}/deploy', [ChatbotInfoController::class, 'deployVersion'])
    ->name('chatbot.versions.deploy');
Route::post('/chatbot-info/{id}/submit', [ChatbotInfoController::class, 'deploy'])->name('chatbot.submit');
Route::delete('/chatbot-info/{id}/versions/{versionId}', [ChatbotInfoController::class, 'destroyVersion'])
    ->name('chatbot.versions.destroy');
Route::post('/chatbot-info/{id}/versions/{versionId}/restore', [ChatbotInfoController::class, 'restoreVersion'])
    ->name('chatbot.versions.restore');
Route::delete('/chatbot-info/{id}/versions/{versionId}/permanently', [ChatbotInfoController::class, 'permanentlyDeleteVersion'])
    ->name('chatbot.versions.permanently-delete');

Route::get('/chatbot-ui', function () {
    return redirect()->route('admin', ['modal' => 'chatbot']);
});

Route::get('/admin/support', function () {
    return inertia('AdminSupport');
});