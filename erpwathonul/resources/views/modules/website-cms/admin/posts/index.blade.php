<x-layouts.app title="Berita &amp; Pengumuman CMS" :breadcrumbs="[['label' => 'Website CMS'], ['label' => 'Berita &amp; Pengumuman']]">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-[#111827]">Berita, Artikel &amp; Pengumuman</h1>
            <p class="text-sm text-[#64748B]">Terbitkan berita kegiatan dan pengumuman resmi ke website pesantren.</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-[#FECACA] bg-[#FEF2F2] p-4 text-sm text-[#991B1B]">
            <ul class="list-disc pl-5 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        @can('cms.posts.manage')
            <div class="lg:col-span-1">
                <x-ui.card title="Buat Publikasi Baru">
                    <form method="POST" action="{{ route('cms.admin.posts.store') }}" enctype="multipart/form-data" class="space-y-3">
                        @csrf
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="mb-1 block text-xs font-medium text-[#111827]">Jenis</label>
                                <select name="type" class="w-full rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-xs">
                                    @foreach ($types as $tKey => $tLabel)
                                        <option value="{{ $tKey }}">{{ $tLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-[#111827]">Status</label>
                                <select name="status" class="w-full rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-xs">
                                    @foreach ($statuses as $sKey => $sLabel)
                                        <option value="{{ $sKey }}">{{ $sLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-[#111827]">Judul <span class="text-[#DC2626]">*</span></label>
                            <input type="text" name="title" required maxlength="200" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-1.5 text-xs" />
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="mb-1 block text-xs font-medium text-[#111827]">Kategori</label>
                                <input type="text" name="category" placeholder="Kegiatan / Akademik" maxlength="80" class="w-full rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-xs" />
                            </div>
                            <div class="flex items-end pb-1.5">
                                <label class="inline-flex items-center gap-1.5 text-xs text-[#111827]">
                                    <input type="checkbox" name="is_featured" value="1" class="rounded border-[#CBD5E1]" />
                                    Tampilkan Unggulan
                                </label>
                            </div>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-[#111827]">Ringkasan</label>
                            <textarea name="summary" rows="2" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-1.5 text-xs"></textarea>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-[#111827]">Isi Konten <span class="text-[#DC2626]">*</span></label>
                            <textarea name="content" rows="4" required class="w-full rounded-lg border border-[#E2E8F0] px-3 py-1.5 text-xs"></textarea>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-[#111827]">Meta SEO (Judul &amp; Deskripsi)</label>
                            <input type="text" name="meta_title" placeholder="Meta Title (opsional)" maxlength="160" class="mb-1.5 w-full rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-xs" />
                            <input type="text" name="meta_description" placeholder="Meta Description (opsional)" maxlength="320" class="w-full rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-xs" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-[#111827]">Gambar Sampul (Maks 3MB)</label>
                            <input type="file" name="cover_image" accept="image/*" class="w-full text-xs text-[#64748B]" />
                        </div>
                        <x-ui.button type="submit" class="w-full justify-center">Simpan Publikasi</x-ui.button>
                    </form>
                </x-ui.card>
            </div>
        @endcan

        <div class="{{ auth()->user()->can('cms.posts.manage') ? 'lg:col-span-2' : 'lg:col-span-3' }} space-y-4">
            <x-ui.card>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-[#E2E8F0] text-xs">
                        <thead class="bg-[#F8FAFC] text-left uppercase text-[#64748B]">
                            <tr>
                                <th class="px-3 py-2">Judul &amp; Slug</th>
                                <th class="px-3 py-2">Jenis</th>
                                <th class="px-3 py-2">Status</th>
                                <th class="px-3 py-2 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E2E8F0] bg-white">
                            @forelse ($posts as $post)
                                <tr>
                                    <td class="px-3 py-2.5">
                                        <p class="font-semibold text-[#111827]">{{ $post->title }}</p>
                                        <p class="font-mono text-[11px] text-[#64748B]">/{{ $post->type === 'berita' ? 'berita/' : 'pengumuman #' }}{{ $post->slug }}</p>
                                    </td>
                                    <td class="px-3 py-2.5">{{ $types[$post->type] ?? $post->type }}</td>
                                    <td class="px-3 py-2.5">
                                        <x-ui.badge :tone="$post->status === 'published' ? 'success' : ($post->status === 'archived' ? 'neutral' : 'warning')">
                                            {{ $statuses[$post->status] ?? $post->status }}
                                        </x-ui.badge>
                                    </td>
                                    <td class="px-3 py-2.5 text-right">
                                        @can('cms.posts.manage')
                                            <form method="POST" action="{{ route('cms.admin.posts.destroy', $post) }}" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-xs font-semibold text-[#DC2626] hover:underline">Hapus</button>
                                            </form>
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-3 py-6 text-center text-[#64748B]">Belum ada artikel atau pengumuman.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $posts->links() }}</div>
            </x-ui.card>
        </div>
    </div>
</x-layouts.app>
