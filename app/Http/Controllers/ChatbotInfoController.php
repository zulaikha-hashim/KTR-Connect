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

        return redirect()->route('admin', ['modal' => 'chatbot'])->with('success', 'Draft saved successfully.');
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

            ChatbotInfoVersion::query()
                ->where('chatbot_info_id', $chatbot->id)
                ->where('is_current', true)
                ->update(['is_current' => false]);

            $chatbot->update(['status' => 'deployed']);
            $chatbot = $chatbot->fresh();
            $this->createVersion($chatbot, 'deployed', true);

            ChatbotInfoLog::create([
                'chatbot_info_id' => $chatbot->id,
                'action' => 'Deployed',
                'status' => 'deployed',
                'admin_id' => $chatbot->admin_id,
            ]);
        });

        return redirect()->route('admin', ['modal' => 'chatbot'])->with('success', 'Chatbot deployed successfully.');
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

            $version->delete();
        });

        return redirect()->route('admin', ['modal' => 'chatbot'])->with('success', 'Version deleted.');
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
}