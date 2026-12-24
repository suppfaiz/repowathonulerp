<?php

namespace App\Modules\WebsiteCms\Services;

use Illuminate\Support\Carbon;

use function Illuminate\Support\defer;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WebsiteChat
{
    public function pruneClosed(): int
    {
        if (! ChatSchema::ready()) {
            return 0;
        }

        $expired = DB::table('website_chats')->whereNotNull('closed_at')
            ->where('closed_at', '<=', now()->subDays(30));
        $ids = (clone $expired)->orderBy('closed_at')->limit(500)->pluck('id');

        // The foreign key deletes only messages belonging to these conversations.
        return $ids->isEmpty() ? 0 : $expired->whereIn('id', $ids)->delete();
    }

    public static function scheduleCleanup(): void
    {
        // cPanel without cron. Keep cleanup work out of the page response.
        defer(static function (): void {
            if (Cache::add('website-chat-prune', true, now()->addHour())) {
                app(self::class)->pruneClosed();
            }
        })->name('website-chat-prune');
    }

    public function send(?string $id, string $body, ?int $adminId = null, ?string $name = null, bool $restart = false): string
    {
        return DB::transaction(function () use ($id, $body, $adminId, $name, $restart): string {
            if ($id !== null) {
                $chat = DB::table('website_chats')->where('id', $id)->lockForUpdate()->first();
                abort_if(! $chat && $adminId !== null, 404);
                if (! $chat || ($chat->closed_at && $restart && $adminId === null)) {
                    $id = null;
                } else {
                    abort_if($chat->closed_at !== null || $restart, 409, 'Status percakapan sudah berubah.');
                }
            }

            if ($id === null) {
                $id = (string) Str::ulid();
                DB::table('website_chats')->insert([
                    'id' => $id, 'name' => $name ?: 'Pengunjung '.substr($id, -4), 'created_at' => now(),
                ]);
            }

            $messageId = DB::table('website_chat_messages')->insertGetId([
                'chat_id' => $id, 'from_admin' => $adminId !== null,
                'admin_id' => $adminId, 'body' => $body, 'created_at' => now(),
            ]);
            DB::table('website_chats')->where('id', $id)->update(['last_message_id' => $messageId, 'updated_at' => now()]);

            return $id;
        });
    }

    public function thread(?string $id, int $after = 0, int $before = 0): ?array
    {
        if (! $id) {
            return null;
        }
        $chat = DB::table('website_chats')->where('id', $id)->first();
        abort_if(! $chat, 404);
        $messages = DB::table('website_chat_messages')->where('chat_id', $id)
            ->when($before, fn ($query) => $query->where('id', '<', $before))
            ->where('id', '>', $after)
            ->orderBy('id', $after ? 'asc' : 'desc')->limit(51)->get();

        $page = $messages->take(50)->sortBy('id')->values();

        return [
            'name' => $chat->name,
            'closed' => $chat->closed_at !== null,
            'older' => ! $after && $messages->count() > 50,
            'messages' => $page->map(fn ($row) => [
                'id' => $row->id,
                'admin' => (bool) $row->from_admin,
                'body' => $row->body,
                'time' => Carbon::parse($row->created_at)->toIso8601String(),
            ]),
        ];
    }

    public static function pendingCount(): int
    {
        return DB::table('website_chats as c')->join('website_chat_messages as m', 'm.id', '=', 'c.last_message_id')
            ->whereNull('c.closed_at')->where('m.from_admin', false)->count();
    }

    public function inbox(string $filter, int $page): array
    {
        $query = DB::table('website_chats as c')->join('website_chat_messages as m', 'm.id', '=', 'c.last_message_id');
        $rows = $query->when($filter === 'closed', fn ($q) => $q->whereNotNull('c.closed_at'), fn ($q) => $q->whereNull('c.closed_at'))
            ->when($filter === 'pending', fn ($q) => $q->where('m.from_admin', false))
            ->orderByDesc('c.last_message_id')->simplePaginate(20, [
                'c.id', 'c.name', 'c.closed_at', 'm.from_admin', 'm.body', 'm.created_at',
            ], 'page', $page);

        return [
            'pending' => self::pendingCount(),
            'more' => $rows->hasMorePages(),
            'chats' => $rows->getCollection()->map(fn ($row) => [
                'id' => $row->id, 'name' => $row->name,
                'pending' => ! $row->closed_at && ! $row->from_admin,
                'preview' => ($row->from_admin ? 'Admin · ' : '').Str::limit($row->body, 85),
                'time' => Carbon::parse($row->created_at)->toIso8601String(),
            ]),
        ];
    }

    public function close(string $id, int $last): void
    {
        // Do not close over a new message that the operator has not seen.
        $updated = DB::table('website_chats')->where('id', $id)->whereNull('closed_at')
            ->where('last_message_id', $last)->update(['closed_at' => now(), 'updated_at' => now()]);
        abort_unless($updated, 409, 'Periksa pesan terbaru sebelum menyelesaikan chat.');
    }
}
