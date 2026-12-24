<?php

namespace App\Modules\WebsiteCms\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\WebsiteCms\Services\ChatSchema;
use App\Modules\WebsiteCms\Services\WebsiteChat;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class WebsiteChatController extends Controller
{
    private const SESSION_KEY = 'website_chat_id';

    public function __construct(private readonly WebsiteChat $chat)
    {
    }

    public function index(): View
    {
        WebsiteChat::scheduleCleanup();

        return view('modules.website-cms.chat.inbox', ['ready' => ChatSchema::ready()]);
    }

    public function activate(): RedirectResponse
    {
        try {
            Cache::lock('website-chat-install', 60)->get(fn () => ChatSchema::install());
        } catch (QueryException $e) {
            report($e);

            return back()->withErrors(['chat' => 'Tabel chat belum bisa dibuat. Periksa izin CREATE dan REFERENCES untuk pengguna database di cPanel.']);
        }

        return to_route('cms.admin.chat.index');
    }

    public function visitor(Request $request): JsonResponse
    {
        // A visitor never chooses the conversation ID, even when signed into the ERP.
        try {
            $thread = $this->thread($request, $request->session()->get(self::SESSION_KEY));
        } catch (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException) {
            $request->session()->forget(self::SESSION_KEY);
            $thread = null;
        }

        return $this->json(['thread' => $thread]);
    }

    public function send(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:60'],
            'body' => ['required', 'string', 'max:1500'],
            'restart' => ['sometimes', 'boolean'],
        ]);
        abort_unless(ChatSchema::ready(), 503, 'Chat belum tersedia.');
        $id = $this->chat->send($request->session()->get(self::SESSION_KEY), $data['body'], null, $data['name'] ?? null, $request->boolean('restart'));
        $request->session()->put(self::SESSION_KEY, $id);

        return $this->json(['sent' => true]);
    }

    public function inbox(Request $request): JsonResponse
    {
        $request->validate([
            'filter' => ['sometimes', 'in:open,pending,closed'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
            'chat' => ['nullable', 'ulid'],
        ]);

        return $this->json([
            ...$this->chat->inbox($request->input('filter', 'open'), $request->integer('page', 1)),
            'thread' => $this->thread($request, $request->input('chat')),
        ]);
    }

    public function reply(Request $request, string $id): JsonResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:1500']]);
        $this->chat->send($id, $data['body'], $request->user()->id);

        return $this->json(['sent' => true]);
    }

    public function close(Request $request, string $id): JsonResponse
    {
        $request->validate(['last' => ['required', 'integer', 'min:1']]);
        $this->chat->close($id, $request->integer('last'));

        return $this->json(['closed' => true]);
    }

    private function thread(Request $request, ?string $id): ?array
    {
        $request->validate([
            'before' => ['sometimes', 'integer', 'min:1', 'prohibits:after'],
            'after' => ['sometimes', 'integer', 'min:1'],
        ]);

        return $this->chat->thread($id, $request->integer('after'), $request->integer('before'));
    }

    private function json(array $data): JsonResponse
    {
        return response()->json($data, 200, ['Cache-Control' => 'private, no-store']);
    }
}
