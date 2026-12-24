<?php

namespace Tests\Feature\WebsiteCms;

use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use App\Modules\WebsiteCms\Services\ChatSchema;
use App\Modules\WebsiteCms\Services\WebsiteChat;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WebsiteAndPpdbPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class WebsiteChatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, WebsiteAndPpdbPermissionSeeder::class]);
    }

    private function user(string $role): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach(Role::where('slug', $role)->firstOrFail());

        return $user;
    }

    public function test_cleanup_only_removes_chats_closed_for_at_least_thirty_days_and_their_messages(): void
    {
        $this->freezeTime();
        $chat = app(WebsiteChat::class);
        $old = $chat->send(null, 'Selesai');
        $chat->close($old, $chat->thread($old)['messages'][0]['id']);
        $active = $chat->send(null, 'Aktif');
        $this->travel(29)->days();
        $recent = $chat->send(null, 'Baru selesai');
        $chat->close($recent, $chat->thread($recent)['messages'][0]['id']);
        $this->assertSame(0, $chat->pruneClosed());
        $this->travel(1)->day();
        $this->withSession(['website_chat_id' => $old])->get('/')->assertOk();
        $this->assertDatabaseMissing('website_chats', ['id' => $old]);
        $this->assertDatabaseMissing('website_chat_messages', ['chat_id' => $old]);
        $this->assertDatabaseHas('website_chat_messages', ['chat_id' => $active]);
        $this->assertDatabaseHas('website_chat_messages', ['chat_id' => $recent]);
        $this->assertSame(0, $chat->pruneClosed());
        $this->getJson('/chat')->assertOk()->assertJsonPath('thread', null);
        $this->postJson('/chat', ['body' => 'Mulai lagi'])->assertOk();
        $this->assertDatabaseCount('website_chats', 3);
    }

    public function test_chat_is_scoped_to_the_visitor_session_and_only_an_admin_can_reply(): void
    {
        $this->get('/')->assertOk()->assertSee('data-open-chat', false);
        $this->postJson('/chat', ['name' => 'Iwan', 'body' => 'Jadwal PPDB?', 'from_admin' => true])->assertOk();
        $id = DB::table('website_chats')->value('id');
        $this->getJson('/chat')->assertJsonPath('thread.messages.0.admin', false)->assertJsonMissingPath('thread.id');
        $this->flushSession();
        $this->getJson('/chat?chat='.$id)->assertJsonPath('thread', null);
        $this->postJson('/chat', ['chat' => $id, 'name' => 'Dewi', 'body' => 'Program putri?'])->assertOk();
        $this->getJson('/chat')->assertJsonCount(1, 'thread.messages')->assertJsonMissing(['body' => 'Jadwal PPDB?']);
        $this->assertDatabaseCount('website_chats', 2);

        $admin = $this->user('administrator-pondok');
        $this->actingAs($admin)->get('/dashboard')->assertOk()->assertSee('2 chat belum dibalas');
        $this->getJson('/admin/cms/chat/inbox?filter=pending')->assertJsonPath('pending', 2);
        $this->postJson("/admin/cms/chat/$id/reply", ['body' => 'Silakan buka menu PPDB.'])->assertOk();
        $this->getJson('/admin/cms/chat/inbox?chat='.$id)->assertJsonPath('pending', 1)->assertJsonPath('thread.messages.1.admin', true);
        $this->withSession(['website_chat_id' => $id])->getJson('/chat')->assertJsonPath('thread.messages.1.body', 'Silakan buka menu PPDB.');
        $this->assertDatabaseHas('website_chat_messages', ['chat_id' => $id, 'admin_id' => $admin->id]);
    }

    public function test_non_admin_accounts_have_no_inbox_or_chat_management_access(): void
    {
        $id = app(WebsiteChat::class)->send(null, 'Pesan pribadi');
        $this->getJson('/admin/cms/chat/inbox')->assertUnauthorized();
        foreach (['wali-santri', 'santri', 'admin-akademik', 'guru-ustaz'] as $role) {
            $this->actingAs($this->user($role))->get('/dashboard')->assertOk()->assertDontSee('/admin/cms/chat')->assertDontSee('chat belum dibalas');
            $this->get('/admin/cms/chat')->assertForbidden();
            $this->post('/admin/cms/chat/activate')->assertForbidden();
            $this->getJson('/admin/cms/chat/inbox?chat='.$id)->assertForbidden();
            $this->postJson("/admin/cms/chat/$id/reply", ['body' => 'Balasan'])->assertForbidden();
            $this->postJson("/admin/cms/chat/$id/close", ['last' => 1])->assertForbidden();
        }
    }

    public function test_closed_chats_preserve_history_and_a_restart_creates_a_new_thread(): void
    {
        $this->postJson('/chat', ['body' => 'Satu'])->assertOk();
        $id = DB::table('website_chats')->value('id');
        $first = DB::table('website_chat_messages')->value('id');
        $this->postJson('/chat', ['body' => 'Dua'])->assertOk();
        $last = $this->getJson("/chat?after=$first")->assertJsonCount(1, 'thread.messages')->json('thread.messages.0.id');
        $this->actingAs($this->user('super-administrator'));
        $this->postJson("/admin/cms/chat/$id/close", ['last' => $first])->assertConflict();
        $this->postJson("/admin/cms/chat/$id/close", ['last' => $last])->assertOk();
        $this->getJson('/chat')->assertJsonPath('thread.closed', true);
        $this->postJson("/admin/cms/chat/$id/reply", ['body' => 'Terlambat'])->assertConflict();
        $this->postJson('/chat', ['body' => 'Tiga'])->assertConflict();
        $this->postJson('/chat', ['body' => 'Baru', 'restart' => true])->assertOk();
        $this->getJson('/chat')->assertJsonCount(1, 'thread.messages')->assertJsonPath('thread.messages.0.body', 'Baru');
        $this->getJson('/admin/cms/chat/inbox?filter=closed')->assertJsonCount(1, 'chats');
    }

    public function test_old_cpanel_installation_can_activate_without_terminal_or_data_loss(): void
    {
        Schema::drop('website_chat_messages');
        Schema::drop('website_chats');
        $this->get('/')->assertOk()->assertDontSee('data-open-chat', false);
        $this->postJson('/chat', ['body' => 'Tes'])->assertStatus(503);
        $this->assertFalse(ChatSchema::ready());
        $this->actingAs($this->user('super-administrator'))->get('/admin/cms/chat')->assertOk()->assertSee('Aktifkan Live Chat');
        $this->post('/admin/cms/chat/activate')->assertRedirect('/admin/cms/chat');
        $this->assertTrue(ChatSchema::ready());
        $this->postJson('/chat', ['body' => 'Tetap ada'])->assertOk();
        $this->post('/admin/cms/chat/activate')->assertRedirect('/admin/cms/chat');
        $this->assertDatabaseHas('website_chat_messages', ['body' => 'Tetap ada']);
    }

    public function test_polling_does_not_extend_an_idle_admin_session(): void
    {
        $time = now()->subMinutes(4)->timestamp;
        $this->actingAs($this->user('administrator-pondok'))->withSession(['last_activity_at' => $time])
            ->getJson('/admin/cms/chat/inbox')->assertOk()->assertSessionHas('last_activity_at', $time);
    }

    public function test_visitor_input_is_limited_and_history_is_paginated(): void
    {
        $this->postJson('/chat', ['body' => '    '])->assertUnprocessable();
        $this->postJson('/chat', ['body' => str_repeat('a', 1501)])->assertUnprocessable();
        $service = app(WebsiteChat::class);
        $id = null;
        for ($i = 1; $i <= 52; $i++) {
            $id = $service->send($id, "Pesan $i");
        }
        $first = $this->withSession(['website_chat_id' => $id])->getJson('/chat')
            ->assertJsonCount(50, 'thread.messages')->assertJsonPath('thread.older', true)->json('thread.messages.0.id');
        $this->getJson('/chat?before='.$first)->assertJsonCount(2, 'thread.messages')->assertJsonPath('thread.messages.0.body', 'Pesan 1');
    }
}
