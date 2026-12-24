<?php

namespace Tests\Feature;

use App\Models\ChatbotInfo;
use App\Models\ChatbotInfoVersion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ChatbotInfoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(['role' => 'admin']));
    }

    public function test_admin_initializes_chatbot_record_when_none_exists(): void
    {
        $this->get('/admin?modal=chatbot')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin')
                ->where('showChatbot', true)
                ->where('chatbot.content_id', 'INFO-KTR-001')
                ->where('chatbot.status', 'not deployed'));

        $this->assertDatabaseHas('chatbot_infos', [
            'id' => 1,
            'content_id' => 'INFO-KTR-001',
            'status' => 'not deployed',
        ]);
    }

    public function test_admin_chatbot_navigation_state_uses_the_modal_query(): void
    {
        ChatbotInfo::create([
            'title' => 'Chatbot information',
            'content' => 'Chatbot response.',
        ]);

        $this->get('/admin')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin')
                ->where('showChatbot', false));

        $this->get('/admin?modal=chatbot')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin')
                ->where('showChatbot', true));
    }

    public function test_admin_lists_versions_from_all_chatbot_entries(): void
    {
        $firstChatbot = ChatbotInfo::create([
            'title' => 'Registration topic',
            'content' => 'Registration content.',
        ]);
        $secondChatbot = ChatbotInfo::create([
            'title' => 'Merit topic',
            'content' => 'Merit content.',
            'category' => 'Merit',
        ]);
        $firstVersion = ChatbotInfoVersion::create([
            'chatbot_info_id' => $firstChatbot->id,
            'category' => 'Registration Guidelines',
            'target_audience' => 'All Undergraduate Residents',
            'title' => 'Registration version',
            'content' => 'Registration content.',
            'status' => 'draft',
        ]);
        $secondVersion = ChatbotInfoVersion::create([
            'chatbot_info_id' => $secondChatbot->id,
            'category' => 'Merit',
            'target_audience' => 'All Undergraduate Residents',
            'title' => 'Merit version',
            'content' => 'Merit content.',
            'status' => 'draft',
        ]);

        $this->get(route('admin', ['modal' => 'chatbot']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('chatbotEntries', 2)
                ->where('chatbotEntries.0.content', 'Registration content.')
                ->has('chatbotVersions', 2));

        $this->assertDatabaseHas('chatbot_info_versions', [
            'id' => $firstVersion->id,
            'chatbot_info_id' => $firstChatbot->id,
        ]);
    }

    public function test_new_chatbot_entry_gets_a_distinct_content_id(): void
    {
        ChatbotInfo::create([
            'content_id' => 'INFO-KTR-001',
            'title' => 'Registration topic',
            'content' => 'Registration content.',
        ]);

        $this->get('/admin?modal=chatbot')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('chatbotEntries', 1)
                ->has('chatbotVersions', 0));
        $this->assertDatabaseCount('chatbot_infos', 1);

        $this->post('/chatbot-info', [
            'category' => 'Merit',
            'target_audience' => 'All Undergraduate Residents',
            'title' => 'Merit information',
            'keywords' => 'merit',
            'content' => 'Merit instructions.',
            'faqs' => [],
            'status' => 'draft',
        ])
            ->assertRedirect(route('admin', ['modal' => 'chatbot']))
            ->assertSessionHas('success', 'Draft saved');

        $this->assertDatabaseHas('chatbot_infos', [
            'id' => 2,
            'content_id' => 'INFO-KTR-002',
            'status' => 'draft',
            'title' => 'Merit information',
        ]);
        $this->assertDatabaseHas('chatbot_info_versions', [
            'chatbot_info_id' => 2,
            'title' => 'Merit information',
            'status' => 'draft',
            'is_current' => false,
        ]);
        $this->assertDatabaseHas('chatbot_info_logs', [
            'chatbot_info_id' => 2,
            'action' => 'Draft saved',
        ]);
        $this->get('/admin?modal=chatbot')
            ->assertInertia(fn (Assert $page) => $page
                ->has('chatbotEntries', 2)
                ->has('chatbotVersions', 1)
                ->where('chatbotVersions.0.title', 'Merit information'));
    }

    public function test_invalid_new_chatbot_entry_save_does_not_create_a_row(): void
    {
        ChatbotInfo::create([
            'content_id' => 'INFO-KTR-001',
            'title' => 'Registration topic',
            'content' => 'Registration content.',
        ]);

        $this->post('/chatbot-info', [
            'category' => 'Merit',
            'target_audience' => 'All Undergraduate Residents',
            'title' => '',
            'content' => '',
            'status' => 'draft',
        ])->assertSessionHasErrors(['title', 'content']);

        $this->assertDatabaseCount('chatbot_infos', 1);
        $this->assertDatabaseMissing('chatbot_infos', ['content_id' => 'INFO-KTR-002']);
    }

    public function test_empty_chatbot_entry_can_be_deleted(): void
    {
        $chatbot = ChatbotInfo::create([
            'title' => 'Empty chatbot entry',
            'content' => 'No version history.',
            'status' => 'deployed',
        ]);

        $this->delete("/chatbot-info/{$chatbot->id}")
            ->assertRedirect(route('admin', ['modal' => 'chatbot']))
            ->assertSessionHas('success', 'Chatbot entry deleted.');

        $this->assertDatabaseMissing('chatbot_infos', ['id' => $chatbot->id]);
    }

    public function test_new_chatbot_entry_is_created_as_deployed_only_when_deploy_is_submitted(): void
    {
        ChatbotInfo::create([
            'content_id' => 'INFO-KTR-001',
            'title' => 'Registration topic',
            'content' => 'Registration content.',
        ]);

        $this->post('/chatbot-info', [
            'category' => 'Activities',
            'target_audience' => 'All Undergraduate Residents',
            'title' => 'Activities information',
            'keywords' => 'activities',
            'content' => 'Activities instructions.',
            'faqs' => [],
            'status' => 'deployed',
        ])
            ->assertRedirect(route('admin', ['modal' => 'chatbot']))
            ->assertSessionHas('success', 'Chatbot deployed successfully.');

        $this->assertDatabaseHas('chatbot_infos', [
            'id' => 2,
            'content_id' => 'INFO-KTR-002',
            'status' => 'deployed',
        ]);
        $this->assertDatabaseHas('chatbot_info_versions', [
            'chatbot_info_id' => 2,
            'status' => 'deployed',
            'is_current' => true,
        ]);
        $this->assertDatabaseHas('chatbot_info_logs', [
            'chatbot_info_id' => 2,
            'action' => 'Deployed',
        ]);
    }

    public function test_existing_chatbot_content_is_copied_to_the_first_deployed_version_without_being_changed(): void
    {
        $faqs = [['question' => 'Where can I register?', 'answer' => 'Use the KTR Portal.']];
        $chatbot = ChatbotInfo::create([
            'title' => 'Existing chatbot title',
            'content' => 'Existing chatbot content.',
            'faqs' => $faqs,
            'status' => 'draft',
        ]);

        Schema::dropIfExists('chatbot_info_versions');
        $migration = require database_path('migrations/2026_11_26_140000_create_chatbot_info_versions_table.php');
        $migration->up();

        $this->assertSame('Existing chatbot title', $chatbot->fresh()->title);
        $this->assertSame('Existing chatbot content.', $chatbot->fresh()->content);
        $this->assertSame($faqs, $chatbot->fresh()->faqs);
        $this->assertSame('draft', $chatbot->fresh()->status);
        $this->assertDatabaseHas('chatbot_info_versions', [
            'chatbot_info_id' => $chatbot->id,
            'title' => 'Existing chatbot title',
            'status' => 'deployed',
            'is_current' => true,
        ]);
    }

    public function test_saving_chatbot_information_redirects_to_admin_with_success_message(): void
    {
        $chatbot = ChatbotInfo::create([
            'title' => 'Old chatbot title',
            'content' => 'Old chatbot content',
        ]);

        $this->from('/admin?modal=chatbot')
            ->put("/chatbot-info/{$chatbot->id}", [
                'category' => 'Registration Guidelines',
                'target_audience' => 'All Undergraduate Residents',
                'title' => 'Updated chatbot title',
                'keywords' => 'registration, rooms',
                'content' => 'Updated chatbot content',
            ])
            ->assertRedirect(route('admin', ['modal' => 'chatbot']))
            ->assertSessionHas('success', 'Draft saved');

        $this->assertDatabaseHas('chatbot_infos', [
            'id' => $chatbot->id,
            'title' => 'Updated chatbot title',
            'status' => 'draft',
        ]);
        $this->assertDatabaseHas('chatbot_info_versions', [
            'chatbot_info_id' => $chatbot->id,
            'title' => 'Updated chatbot title',
            'status' => 'draft',
            'is_current' => false,
        ]);

        $this->get(route('admin', ['modal' => 'chatbot']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin')
                ->where('showChatbot', true)
                ->where('successMessage', 'Draft saved')
                ->has('chatbotVersions', 1));
    }

    public function test_deploying_chatbot_redirects_to_admin_and_marks_it_deployed(): void
    {
        $chatbot = ChatbotInfo::create([
            'title' => 'Room registration guidance',
            'content' => 'Current registration instructions.',
            'status' => 'pending',
        ]);
        $previousVersion = ChatbotInfoVersion::create([
            'chatbot_info_id' => $chatbot->id,
            'category' => 'Registration Guidelines',
            'target_audience' => 'All Undergraduate Residents',
            'title' => 'Previously deployed information',
            'content' => 'Previously public content.',
            'status' => 'deployed',
            'is_current' => true,
        ]);

        $this->post("/chatbot-info/{$chatbot->id}/deploy")
            ->assertRedirect(route('admin', ['modal' => 'chatbot']))
            ->assertSessionHas('success', 'Chatbot deployed successfully.');

        $this->assertDatabaseHas('chatbot_infos', [
            'id' => $chatbot->id,
            'status' => 'deployed',
        ]);

        $this->assertDatabaseHas('chatbot_info_logs', [
            'chatbot_info_id' => $chatbot->id,
            'action' => 'Deployed',
            'status' => 'deployed',
        ]);
        $this->assertDatabaseHas('chatbot_info_versions', [
            'chatbot_info_id' => $chatbot->id,
            'status' => 'deployed',
            'is_current' => true,
        ]);
        $this->assertDatabaseHas('chatbot_info_versions', [
            'id' => $previousVersion->id,
            'status' => 'archived',
            'is_current' => false,
        ]);
    }

    public function test_deploying_a_draft_archives_the_previous_deployment(): void
    {
        $chatbot = ChatbotInfo::create([
            'title' => 'Currently deployed information',
            'content' => 'Current public content.',
            'status' => 'deployed',
        ]);
        $currentVersion = ChatbotInfoVersion::create([
            'chatbot_info_id' => $chatbot->id,
            'category' => 'Registration Guidelines',
            'target_audience' => 'All Undergraduate Residents',
            'title' => 'Currently deployed information',
            'content' => 'Current public content.',
            'status' => 'deployed',
            'is_current' => true,
        ]);
        $draftVersion = ChatbotInfoVersion::create([
            'chatbot_info_id' => $chatbot->id,
            'category' => 'General Assistance',
            'target_audience' => 'All Undergraduate Residents',
            'title' => 'Updated assistance information',
            'keywords' => 'help, support',
            'content' => 'Updated public content.',
            'faqs' => [['question' => 'How can I get help?', 'answer' => 'Contact the office.']],
            'admin_id' => 'En. Razak',
            'status' => 'draft',
            'is_current' => false,
        ]);

        $this->post("/chatbot-info/{$chatbot->id}/versions/{$draftVersion->id}/deploy")
            ->assertRedirect(route('admin', ['modal' => 'chatbot']))
            ->assertSessionHas('success', 'Chatbot deployed successfully.');

        $this->assertDatabaseHas('chatbot_info_versions', [
            'id' => $currentVersion->id,
            'status' => 'archived',
            'is_current' => false,
        ]);
        $this->assertDatabaseHas('chatbot_info_versions', [
            'id' => $draftVersion->id,
            'status' => 'deployed',
            'is_current' => true,
        ]);
        $this->assertSame('Updated assistance information', $chatbot->fresh()->title);
        $this->assertSame('Updated public content.', $chatbot->fresh()->content);
        $this->assertSame('deployed', $chatbot->fresh()->status);
    }

    public function test_deploying_the_saved_chatbot_draft_promotes_it_and_archives_the_previous_version(): void
    {
        $chatbot = ChatbotInfo::create([
            'title' => 'Saved draft information',
            'content' => 'Saved draft content.',
            'status' => 'draft',
        ]);
        $previousVersion = ChatbotInfoVersion::create([
            'chatbot_info_id' => $chatbot->id,
            'category' => 'Registration Guidelines',
            'target_audience' => 'All Undergraduate Residents',
            'title' => 'Previous deployed information',
            'content' => 'Previous public content.',
            'status' => 'deployed',
            'is_current' => true,
        ]);
        $draftVersion = ChatbotInfoVersion::create([
            'chatbot_info_id' => $chatbot->id,
            'category' => 'General Assistance',
            'target_audience' => 'All Undergraduate Residents',
            'title' => 'Saved draft information',
            'content' => 'Saved draft content.',
            'status' => 'draft',
            'is_current' => false,
        ]);

        $this->post("/chatbot-info/{$chatbot->id}/deploy")
            ->assertRedirect(route('admin', ['modal' => 'chatbot']));

        $this->assertDatabaseHas('chatbot_info_versions', [
            'id' => $draftVersion->id,
            'status' => 'deployed',
            'is_current' => true,
        ]);
        $this->assertDatabaseHas('chatbot_info_versions', [
            'id' => $previousVersion->id,
            'status' => 'archived',
            'is_current' => false,
        ]);
        $this->assertSame(2, ChatbotInfoVersion::where('chatbot_info_id', $chatbot->id)->count());
    }

    public function test_only_draft_versions_can_be_deployed_from_the_list(): void
    {
        $chatbot = ChatbotInfo::create([
            'title' => 'Archived information',
            'content' => 'Historical content.',
        ]);
        $version = ChatbotInfoVersion::create([
            'chatbot_info_id' => $chatbot->id,
            'category' => 'Registration Guidelines',
            'target_audience' => 'All Undergraduate Residents',
            'title' => 'Archived information',
            'content' => 'Historical content.',
            'status' => 'archived',
            'is_current' => false,
        ]);

        $this->post("/chatbot-info/{$chatbot->id}/versions/{$version->id}/deploy")
            ->assertStatus(409);

        $this->assertDatabaseHas('chatbot_info_versions', [
            'id' => $version->id,
            'status' => 'archived',
        ]);
    }

    public function test_chatbot_cannot_be_deployed_until_changes_are_saved(): void
    {
        $chatbot = ChatbotInfo::create([
            'title' => 'Room registration guidance',
            'content' => 'Current registration instructions.',
            'status' => 'not deployed',
        ]);

        $this->post("/chatbot-info/{$chatbot->id}/deploy")
            ->assertStatus(409);

        $this->assertDatabaseHas('chatbot_infos', [
            'id' => $chatbot->id,
            'status' => 'not deployed',
        ]);
        $this->assertDatabaseMissing('chatbot_info_logs', [
            'chatbot_info_id' => $chatbot->id,
        ]);
    }

    public function test_chatbot_faqs_can_be_saved_as_a_draft_and_appear_in_the_activity_log(): void
    {
        $chatbot = ChatbotInfo::create([
            'title' => 'Room registration guidance',
            'content' => 'Current registration instructions.',
        ]);
        $faqs = [
            ['question' => 'When can I register?', 'answer' => 'Check the KTR Portal.'],
        ];

        $this->put("/chatbot-info/{$chatbot->id}", [
            'category' => 'Registration Guidelines',
            'target_audience' => 'All Undergraduate Residents',
            'title' => 'Room registration guidance',
            'keywords' => 'registration',
            'content' => 'Current registration instructions.',
            'faqs' => $faqs,
            'status' => 'draft',
        ])->assertRedirect(route('admin', ['modal' => 'chatbot']));

        $this->assertSame($faqs, $chatbot->fresh()->faqs);
        $this->assertDatabaseHas('chatbot_infos', [
            'id' => $chatbot->id,
            'status' => 'draft',
        ]);
        $this->assertDatabaseHas('chatbot_info_logs', [
            'chatbot_info_id' => $chatbot->id,
            'action' => 'Draft saved',
            'status' => 'draft',
        ]);
        $this->assertDatabaseMissing('chatbot_info_logs', [
            'chatbot_info_id' => $chatbot->id,
            'action' => 'Changes submitted for review',
        ]);
        $this->assertDatabaseHas('chatbot_info_versions', [
            'chatbot_info_id' => $chatbot->id,
            'status' => 'draft',
            'faqs' => json_encode($faqs),
        ]);

        $this->get('/admin?modal=chatbot')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('chatbot.status', 'draft')
                ->where('chatbot.faqs.0.question', 'When can I register?')
                ->has('chatbotLogs', 1)
                ->where('chatbotLogs.0.action', 'Draft saved')
                ->has('chatbotVersions', 1)
                ->where('chatbotVersions.0.status', 'draft'));
    }

    public function test_current_deployed_version_can_be_moved_to_recently_deleted(): void
    {
        $chatbot = ChatbotInfo::create([
            'title' => 'Current chatbot',
            'content' => 'Current chatbot content.',
            'status' => 'deployed',
        ]);
        $version = ChatbotInfoVersion::create([
            'chatbot_info_id' => $chatbot->id,
            'category' => 'Registration Guidelines',
            'target_audience' => 'All Undergraduate Residents',
            'title' => $chatbot->title,
            'content' => $chatbot->content,
            'status' => 'deployed',
            'is_current' => true,
        ]);

        $this->delete("/chatbot-info/{$chatbot->id}/versions/{$version->id}")
            ->assertRedirect(route('admin', ['modal' => 'chatbot']))
            ->assertSessionHas('success', 'Version moved to Recently Deleted.');

        $this->assertNotNull(ChatbotInfoVersion::withTrashed()->findOrFail($version->id)->deleted_at);
        $this->assertFalse((bool) ChatbotInfoVersion::withTrashed()->findOrFail($version->id)->is_current);
        $this->assertDatabaseHas('chatbot_infos', [
            'id' => $chatbot->id,
            'status' => 'not deployed',
        ]);
        $this->assertDatabaseHas('chatbot_info_logs', [
            'chatbot_info_id' => $chatbot->id,
            'action' => 'Version deleted',
            'status' => 'deployed',
        ]);
    }

    public function test_chatbot_entry_with_version_history_cannot_be_permanently_deleted_by_entry_route(): void
    {
        $chatbot = ChatbotInfo::create([
            'title' => 'Versioned chatbot',
            'content' => 'Versioned content.',
        ]);
        ChatbotInfoVersion::create([
            'chatbot_info_id' => $chatbot->id,
            'category' => 'Registration Guidelines',
            'target_audience' => 'All Undergraduate Residents',
            'title' => $chatbot->title,
            'content' => $chatbot->content,
            'status' => 'draft',
        ]);

        $this->delete("/chatbot-info/{$chatbot->id}")
            ->assertStatus(409);

        $this->assertDatabaseHas('chatbot_infos', ['id' => $chatbot->id]);
    }

    public function test_historical_version_can_be_deleted(): void
    {
        $chatbot = ChatbotInfo::create([
            'title' => 'Current chatbot',
            'content' => 'Current chatbot content.',
        ]);
        $version = ChatbotInfoVersion::create([
            'chatbot_info_id' => $chatbot->id,
            'category' => 'Registration Guidelines',
            'target_audience' => 'All Undergraduate Residents',
            'title' => 'Old chatbot',
            'content' => 'Old chatbot content.',
            'status' => 'draft',
            'is_current' => false,
        ]);

        $this->delete("/chatbot-info/{$chatbot->id}/versions/{$version->id}")
            ->assertRedirect(route('admin', ['modal' => 'chatbot']));

        $this->assertNotNull(ChatbotInfoVersion::withTrashed()->findOrFail($version->id)->deleted_at);
        $this->assertDatabaseHas('chatbot_info_logs', [
            'chatbot_info_id' => $chatbot->id,
            'action' => 'Version deleted',
        ]);

        $this->get(route('admin', ['modal' => 'chatbot', 'chatbot_id' => $chatbot->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('chatbotVersions', 0)
                ->where('recentlyDeletedCount', 1)
                ->has('recentlyDeletedVersions', 1));
    }

    public function test_restoring_a_deleted_version_makes_it_a_draft_without_changing_the_live_version(): void
    {
        $chatbot = ChatbotInfo::create([
            'title' => 'Current chatbot',
            'content' => 'Live chatbot content.',
            'status' => 'deployed',
        ]);
        $currentVersion = ChatbotInfoVersion::create([
            'chatbot_info_id' => $chatbot->id,
            'category' => 'Registration Guidelines',
            'target_audience' => 'All Undergraduate Residents',
            'title' => 'Current chatbot',
            'content' => 'Live chatbot content.',
            'status' => 'deployed',
            'is_current' => true,
        ]);
        $deletedVersion = ChatbotInfoVersion::create([
            'chatbot_info_id' => $chatbot->id,
            'category' => 'Merit',
            'target_audience' => 'All Undergraduate Residents',
            'title' => 'Deleted chatbot draft',
            'content' => 'Restored draft content.',
            'status' => 'archived',
            'is_current' => false,
        ]);
        $deletedVersion->delete();

        $this->post("/chatbot-info/{$chatbot->id}/versions/{$deletedVersion->id}/restore")
            ->assertRedirect(route('admin', ['modal' => 'chatbot']));

        $this->assertDatabaseHas('chatbot_info_versions', [
            'id' => $deletedVersion->id,
            'deleted_at' => null,
            'status' => 'draft',
            'is_current' => false,
        ]);
        $this->assertDatabaseHas('chatbot_info_versions', [
            'id' => $currentVersion->id,
            'status' => 'deployed',
            'is_current' => true,
        ]);
        $this->assertSame('draft', $chatbot->fresh()->status);
        $this->assertDatabaseHas('chatbot_info_logs', [
            'chatbot_info_id' => $chatbot->id,
            'action' => 'Version restored',
            'status' => 'draft',
        ]);
    }

    public function test_deleted_version_can_be_permanently_deleted_with_a_log_entry(): void
    {
        $chatbot = ChatbotInfo::create([
            'title' => 'Chatbot',
            'content' => 'Content.',
        ]);
        $version = ChatbotInfoVersion::create([
            'chatbot_info_id' => $chatbot->id,
            'category' => 'Registration Guidelines',
            'target_audience' => 'All Undergraduate Residents',
            'title' => 'Deleted version',
            'content' => 'Old content.',
            'status' => 'draft',
        ]);
        $version->delete();

        $this->delete("/chatbot-info/{$chatbot->id}/versions/{$version->id}/permanently")
            ->assertRedirect(route('admin', ['modal' => 'chatbot']));

        $this->assertDatabaseMissing('chatbot_info_versions', ['id' => $version->id]);
        $this->assertDatabaseHas('chatbot_info_logs', [
            'chatbot_info_id' => $chatbot->id,
            'action' => 'Permanently deleted',
        ]);
    }

    public function test_purge_command_only_removes_deleted_versions_older_than_thirty_days(): void
    {
        $chatbot = ChatbotInfo::create([
            'title' => 'Chatbot',
            'content' => 'Content.',
        ]);
        $expiredVersion = ChatbotInfoVersion::create([
            'chatbot_info_id' => $chatbot->id,
            'category' => 'Registration Guidelines',
            'target_audience' => 'All Undergraduate Residents',
            'title' => 'Expired version',
            'content' => 'Expired content.',
            'status' => 'draft',
        ]);
        $recentVersion = ChatbotInfoVersion::create([
            'chatbot_info_id' => $chatbot->id,
            'category' => 'Registration Guidelines',
            'target_audience' => 'All Undergraduate Residents',
            'title' => 'Recent version',
            'content' => 'Recent content.',
            'status' => 'draft',
        ]);
        $expiredVersion->delete();
        $recentVersion->delete();
        $expiredVersion->forceFill(['deleted_at' => now()->subDays(31)])->save();

        $this->artisan('chatbot:purge-deleted')
            ->expectsOutput('Permanently deleted 1 expired chatbot versions.')
            ->assertSuccessful();

        $this->assertDatabaseMissing('chatbot_info_versions', ['id' => $expiredVersion->id]);
        $this->assertDatabaseHas('chatbot_info_versions', ['id' => $recentVersion->id]);
        $this->assertDatabaseHas('chatbot_info_logs', [
            'chatbot_info_id' => $chatbot->id,
            'action' => 'Permanently deleted',
        ]);
    }

    public function test_chatbot_faq_questions_and_answers_are_required(): void
    {
        $chatbot = ChatbotInfo::create([
            'title' => 'Room registration guidance',
            'content' => 'Current registration instructions.',
        ]);

        $this->from('/admin?modal=chatbot')
            ->put("/chatbot-info/{$chatbot->id}", [
                'category' => 'Registration Guidelines',
                'target_audience' => 'All Undergraduate Residents',
                'title' => 'Room registration guidance',
                'content' => 'Current registration instructions.',
                'faqs' => [['question' => '', 'answer' => '']],
                'status' => 'draft',
            ])
            ->assertRedirect('/admin?modal=chatbot')
            ->assertSessionHasErrors(['faqs.0.question', 'faqs.0.answer']);

        $this->assertDatabaseMissing('chatbot_info_logs', [
            'chatbot_info_id' => $chatbot->id,
        ]);
    }
}