<?php

namespace App\Console\Commands;

use App\Models\ChatbotInfoLog;
use App\Models\ChatbotInfoVersion;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PurgeDeletedChatbotVersions extends Command
{
    protected $signature = 'chatbot:purge-deleted';

    protected $description = 'Permanently delete chatbot versions in Recently Deleted for over 30 days';

    public function handle(): int
    {
        $cutoff = now()->subDays(30);
        $deletedCount = 0;

        ChatbotInfoVersion::onlyTrashed()
            ->where('deleted_at', '<', $cutoff)
            ->chunkById(100, function ($versions) use (&$deletedCount): void {
                foreach ($versions as $version) {
                    DB::transaction(function () use ($version, &$deletedCount): void {
                        ChatbotInfoLog::create([
                            'chatbot_info_id' => $version->chatbot_info_id,
                            'action' => 'Permanently deleted',
                            'status' => $version->status,
                            'admin_id' => $version->admin_id ?? 'En. Razak',
                        ]);

                        $version->forceDelete();
                        $deletedCount++;
                    });
                }
            });

        $this->info("Permanently deleted {$deletedCount} expired chatbot versions.");

        return self::SUCCESS;
    }
}
