<div class="wc wc-widget" data-chat data-url="{{ route('chat.visitor') }}" data-existing="{{ session()->has('website_chat_id') ? '1' : '0' }}">
    <button class="wc-launch" type="button" aria-haspopup="dialog" aria-controls="pondok-chat" aria-label="Chat dengan admin" data-open-chat>
        <x-icon name="message-circle" class="size-6" /><span>Chat admin</span>
        <i hidden data-unread aria-label="Ada balasan baru"></i>
    </button>
    <dialog id="pondok-chat" aria-labelledby="chat-title" class="wc-panel">
        <header class="wc-head">
            <span class="wc-avatar"><x-icon name="message-circle" /></span>
            <div><h2 id="chat-title">Chat dengan admin</h2><p>{{ $pondokName }}</p></div>
            <button type="button" data-dismiss aria-label="Tutup jendela chat"><x-icon name="x" /></button>
        </header>
        @include('modules.website-cms.chat.conversation', ['admin' => false])
    </dialog>
</div>
@vite('resources/js/chat.js')
