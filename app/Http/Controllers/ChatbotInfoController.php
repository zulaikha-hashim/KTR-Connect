<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ChatbotInfo;
use App\Models\ChatbotInfoLog;
use App\Models\ChatbotInfoVersion;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ChatbotInfoController extends Controller
{
    public function store()
    {
        $chatbot = DB::transaction(function () {
            $chatbot = ChatbotInfo::create([
                'content_id' => 'INFO-KTR-NEW',
                'category' => 'Registration Guidelines',
                'target_audience' => 'All Undergraduate Residents',
                'title' => 'New chatbot information',
                'keywords' => null,
                'content' => '',
                'faqs' => [],
                'admin_id' => 'En. Razak',
                'status' => 'draft',
            ]);

            $nextContentId = $chatbot->id;
            do {
                $contentId = 'INFO-KTR-'.str_pad((string) $nextContentId++, 3, '0', STR_PAD_LEFT);
            } while (ChatbotInfo::query()
                ->where('content_id', $contentId)
                ->where('id', '!=', $chatbot->id)
                ->exists());

            $chatbot->update(['content_id' => $contentId]);

            return $chatbot;
        });

        return redirect()
            ->route('admin', ['modal' => 'chatbot', 'chatbot_id' => $chatbot->id])
            ->with('success', 'Chatbot information created. Add details and save it as a draft.');
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'category' => 'required|string',
            'target_audience' => 'required|string',
            'title' => 'required|string|max:255',
            'keywords' => 'nullable|string',
            'content' => 'required|string',
            'faqs' => 'nullable|array|max:20',
            'faqs.*.question' => 'required|string|max:255',
            'faqs.*.answer' => 'required|string|max:2000',
            'status' => ['nullable', Rule::in(['draft', 'pending'])],
        ]);

        DB::transaction(function () use ($id, $validated) {
            $chatbot = ChatbotInfo::whereKey($id)->lockForUpdate()->firstOrFail();
            $chatbot->update([
                'category' => $validated['category'],
                'target_audience' => $validated['target_audience'],
                'title' => $validated['title'],
                'keywords' => $validated['keywords'] ?? null,
                'content' => $validated['content'],
                'faqs' => $validated['faqs'] ?? $chatbot->faqs ?? [],
                'admin_id' => 'En. Razak',
                'status' => 'draft',
            ]);

            $chatbot = $chatbot->fresh();
            $this->createVersion($chatbot, 'draft');

            ChatbotInfoLog::create([
                'chatbot_info_id' => $chatbot->id,
                'action' => 'Draft saved',
                'status' => 'draft',
                'admin_id' => $chatbot->admin_id,
            ]);
        });

        return redirect()->route('admin', ['modal' => 'chatbot', 'chatbot_id' => $id])->with('success', 'Draft saved successfully.');
    }

    public function deploy($id)
    {
        DB::transaction(function () use ($id) {
            $chatbot = ChatbotInfo::whereKey($id)->lockForUpdate()->firstOrFail();
            abort_unless(
                in_array($chatbot->status, ['draft', 'pending'], true),
                409,
                'Save the chatbot as a draft before deploying it.',
            );

            $this->archiveCurrentDeployment($chatbot->id);

            $chatbot->update(['status' => 'deployed']);
            $chatbot = $chatbot->fresh();
            $draftVersion = ChatbotInfoVersion::query()
                ->where('chatbot_info_id', $chatbot->id)
                ->where('status', 'draft')
                ->latest('created_at')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if ($draftVersion) {
                $draftVersion->update([
                    'status' => 'deployed',
                    'is_current' => true,
                ]);
            } else {
                $this->createVersion($chatbot, 'deployed', true);
            }

            ChatbotInfoLog::create([
                'chatbot_info_id' => $chatbot->id,
                'action' => 'Deployed',
                'status' => 'deployed',
                'admin_id' => $chatbot->admin_id,
            ]);
        });

        return redirect()->route('admin', ['modal' => 'chatbot', 'chatbot_id' => $id])->with('success', 'Chatbot deployed successfully.');
    }

    public function deployVersion($id, $versionId)
    {
        DB::transaction(function () use ($id, $versionId) {
            $chatbot = ChatbotInfo::whereKey($id)->lockForUpdate()->firstOrFail();
            $version = ChatbotInfoVersion::query()
                ->where('chatbot_info_id', $chatbot->id)
                ->lockForUpdate()
                ->findOrFail($versionId);

            abort_unless($version->status === 'draft', 409, 'Only draft versions can be deployed.');

            $this->archiveCurrentDeployment($chatbot->id);
            $chatbot->update([
                'category' => $version->category,
                'target_audience' => $version->target_audience,
                'title' => $version->title,
                'keywords' => $version->keywords,
                'content' => $version->content,
                'faqs' => $version->faqs ?? [],
                'admin_id' => $version->admin_id,
                'status' => 'deployed',
            ]);
            $version->update([
                'status' => 'deployed',
                'is_current' => true,
            ]);

            ChatbotInfoLog::create([
                'chatbot_info_id' => $chatbot->id,
                'action' => 'Deployed',
                'status' => 'deployed',
                'admin_id' => $version->admin_id,
            ]);
        });

        return redirect()->route('admin', ['modal' => 'chatbot', 'chatbot_id' => $id])->with('success', 'Chatbot deployed successfully.');
    }

    public function destroyVersion($id, $versionId)
    {
        DB::transaction(function () use ($id, $versionId) {
            $chatbot = ChatbotInfo::whereKey($id)->lockForUpdate()->firstOrFail();
            $version = ChatbotInfoVersion::query()
                ->where('chatbot_info_id', $chatbot->id)
                ->lockForUpdate()
                ->findOrFail($versionId);

            abort_if(
                $version->status === 'deployed' && $version->is_current,
                409,
                'The currently deployed chatbot version cannot be deleted.',
            );

            ChatbotInfoLog::create([
                'chatbot_info_id' => $chatbot->id,
                'action' => 'Version deleted',
                'status' => $version->status,
                'admin_id' => 'En. Razak',
            ]);

            $version->delete();
        });

        return redirect()->route('admin', ['modal' => 'chatbot', 'chatbot_id' => $id])->with('success', 'Version moved to Recently Deleted.');
    }

    public function restoreVersion($id, $versionId)
    {
        DB::transaction(function () use ($id, $versionId) {
            $chatbot = ChatbotInfo::whereKey($id)->lockForUpdate()->firstOrFail();
            $version = ChatbotInfoVersion::withTrashed()
                ->where('chatbot_info_id', $chatbot->id)
                ->lockForUpdate()
                ->findOrFail($versionId);

            abort_unless($version->trashed(), 409, 'Only deleted chatbot versions can be restored.');

            $version->restore();
            $version->update([
                'status' => 'draft',
                'is_current' => false,
            ]);
            $chatbot->update([
                'category' => $version->category,
                'target_audience' => $version->target_audience,
                'title' => $version->title,
                'keywords' => $version->keywords,
                'content' => $version->content,
                'faqs' => $version->faqs ?? [],
                'admin_id' => $version->admin_id ?? $chatbot->admin_id,
                'status' => 'draft',
            ]);

            ChatbotInfoLog::create([
                'chatbot_info_id' => $chatbot->id,
                'action' => 'Version restored',
                'status' => 'draft',
                'admin_id' => $version->admin_id ?? 'En. Razak',
            ]);
        });

        return redirect()->route('admin', ['modal' => 'chatbot', 'chatbot_id' => $id])->with('success', 'Version restored as a draft.');
    }

    public function permanentlyDeleteVersion($id, $versionId)
    {
        DB::transaction(function () use ($id, $versionId) {
            $chatbot = ChatbotInfo::whereKey($id)->lockForUpdate()->firstOrFail();
            $version = ChatbotInfoVersion::withTrashed()
                ->where('chatbot_info_id', $chatbot->id)
                ->lockForUpdate()
                ->findOrFail($versionId);

            abort_unless($version->trashed(), 409, 'Only deleted chatbot versions can be permanently deleted.');
            abort_if(
                $version->status === 'deployed' && $version->is_current,
                409,
                'The currently deployed chatbot version cannot be deleted.',
            );

            ChatbotInfoLog::create([
                'chatbot_info_id' => $chatbot->id,
                'action' => 'Permanently deleted',
                'status' => $version->status,
                'admin_id' => 'En. Razak',
            ]);

            $version->forceDelete();
        });

        return redirect()->route('admin', ['modal' => 'chatbot', 'chatbot_id' => $id])->with('success', 'Version permanently deleted.');
    }

    private function createVersion(ChatbotInfo $chatbot, string $status, bool $isCurrent = false): void
    {
        ChatbotInfoVersion::create([
            'chatbot_info_id' => $chatbot->id,
            'category' => $chatbot->category,
            'target_audience' => $chatbot->target_audience,
            'title' => $chatbot->title,
            'keywords' => $chatbot->keywords,
            'content' => $chatbot->content,
            'faqs' => $chatbot->faqs ?? [],
            'admin_id' => $chatbot->admin_id,
            'status' => $status,
            'is_current' => $isCurrent,
        ]);
    }

    private function archiveCurrentDeployment(int $chatbotId): void
    {
        ChatbotInfoVersion::query()
            ->where('chatbot_info_id', $chatbotId)
            ->where('status', 'deployed')
            ->where('is_current', true)
            ->update([
                'status' => 'archived',
                'is_current' => false,
                'updated_at' => now(),
            ]);
    }
}