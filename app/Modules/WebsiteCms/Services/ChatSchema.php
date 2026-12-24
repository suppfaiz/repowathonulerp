<?php

namespace App\Modules\WebsiteCms\Services;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

final class ChatSchema
{
    public static function ready(): bool
    {
        return Schema::hasTable('website_chats') && Schema::hasTable('website_chat_messages');
    }

    // Shared by migrations and the authenticated activation button for Git-only cPanel upgrades.
    public static function install(): void
    {
        if (! Schema::hasTable('website_chats')) {
            Schema::create('website_chats', function (Blueprint $table): void {
                $table->ulid('id')->primary();
                $table->string('name', 60);
                $table->unsignedBigInteger('last_message_id')->nullable()->index();
                $table->timestamp('closed_at')->nullable()->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('website_chat_messages')) {
            Schema::create('website_chat_messages', function (Blueprint $table): void {
                $table->id();
                $table->foreignUlid('chat_id')->constrained('website_chats')->cascadeOnDelete();
                $table->boolean('from_admin');
                $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
                $table->text('body');
                $table->timestamp('created_at');
                $table->index(['chat_id', 'id']);
            });
        }
    }
}
