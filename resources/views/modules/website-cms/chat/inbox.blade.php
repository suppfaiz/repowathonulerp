<x-layouts.app title="Live Chat" :breadcrumbs="[['label' => 'Website CMS'], ['label' => 'Live Chat']]">
    <div class="wc wc-admin" @if ($ready) data-chat data-admin data-url="{{ route('cms.admin.chat.index') }}" @endif>
        <div class="wc-title">
            <h1>Live Chat</h1>
            @if ($ready)
                <span data-pending aria-live="polite"></span>
            @endif
        </div>
        @if ($ready)
            <p class="text-xs text-[#64748B]">Percakapan dan pesan dihapus otomatis 30 hari setelah ditandai selesai.</p>
        @endif
        @if (!$ready)
            <form class="wc-install" method="POST" action="{{ route('cms.admin.chat.activate') }}">
                @csrf
                <span class="wc-avatar"><x-icon name="message-circle" /></span>
                <h2>Chat pengunjung website</h2>
                <p>Aktifkan untuk menampilkan tombol chat di beranda dan menerima pesan pengunjung di sini.</p>
                @error('chat') <p role="alert" class="wc-error">{{ $message }}</p> @enderror
                <button type="submit">Aktifkan Live Chat</button>
            </form>
        @else
            <div class="wc-inbox">
                <aside class="wc-list">
                    <div class="wc-tabs" aria-label="Filter percakapan">
                        <button type="button" data-filter="open" aria-pressed="true">Aktif</button>
                        <button type="button" data-filter="pending" aria-pressed="false">Belum dibalas</button>
                        <button type="button" data-filter="closed" aria-pressed="false">Selesai</button>
                    </div>
                    <p class="wc-error" role="alert" data-list-error hidden></p>
                    <div data-chats></div>
                    <nav aria-label="Halaman percakapan" data-pages hidden>
                        <button type="button" data-prev>Sebelumnya</button><span data-page></span><button type="button" data-next>Berikutnya</button>
                    </nav>
                </aside>
                <div class="wc-blank" data-blank>
                    <span class="wc-avatar"><x-icon name="message-circle" class="size-7" /></span>
                    <h2>Pilih percakapan</h2>
                    <p>Buka pesan pengunjung untuk membaca dan membalasnya.</p>
                </div>
                <section class="wc-thread" data-thread hidden aria-label="Percakapan pengunjung">
                    <header class="wc-head">
                        <button type="button" data-back-chat aria-label="Kembali ke daftar"><x-icon name="arrow-left" /></button>
                        <span class="wc-avatar" data-initial></span>
                        <div><h2 data-name></h2><p>Pengunjung website</p></div>
                        <button type="button" data-close-chat><x-icon name="check" class="size-4" /> Selesai</button>
                    </header>
                    @include('modules.website-cms.chat.conversation', ['admin' => true])
                </section>
            </div>
            @vite('resources/js/chat.js')
        @endif
    </div>
</x-layouts.app>
