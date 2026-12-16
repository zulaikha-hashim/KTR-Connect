<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chatbot_info_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chatbot_info_id')->constrained('chatbot_infos')->cascadeOnDelete();
            $table->string('category');
            $table->string('target_audience');
            $table->string('title');
            $table->text('keywords')->nullable();
            $table->text('content');
            $table->json('faqs')->nullable();
            $table->string('admin_id')->nullable();
            $table->string('status');
            $table->boolean('is_current')->default(false);
            $table->timestamps();
            $table->index(['chatbot_info_id', 'status']);
        });

        DB::table('chatbot_infos')->orderBy('id')->get()->each(function ($chatbot) {
            $timestamp = $chatbot->updated_at ?? $chatbot->created_at ?? now();
            $status = $chatbot->status === 'deployed' ? 'deployed' : 'draft';

            DB::table('chatbot_info_versions')->insert([
                'chatbot_info_id' => $chatbot->id,
                'category' => $chatbot->category,
                'target_audience' => $chatbot->target_audience,
                'title' => $chatbot->title,
                'keywords' => $chatbot->keywords,
                'content' => $chatbot->content,
                'faqs' => $chatbot->faqs ?? '[]',
                'admin_id' => $chatbot->admin_id,
                'status' => $status,
                'is_current' => $status === 'deployed',
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chatbot_info_versions');
    }
};
