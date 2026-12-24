<?php

use App\Modules\WebsiteCms\Services\ChatSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        ChatSchema::install();
    }

    public function down(): void
    {
        Schema::dropIfExists('website_chat_messages');
        Schema::dropIfExists('website_chats');
    }
};
