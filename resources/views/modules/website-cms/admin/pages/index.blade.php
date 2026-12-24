<x-layouts.app title="Halaman &amp; Profil Website CMS" :breadcrumbs="[['label' => 'Website CMS'], ['label' => 'Halaman &amp; Profil']]">
    <div>
        <h1 class="text-xl font-bold text-[#111827]">Pengelolaan Konten Halaman Website</h1>
        <p class="text-sm text-[#64748B]">Kelola konten profil, sejarah, visi-misi, sambutan pengasuh, struktur organisasi, program pendidikan, fasilitas, dan kontak pondok.</p>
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

    <div class="space-y-4">
        @foreach ($pages as $page)
            <x-ui.card>
                <form method="POST" action="{{ route('cms.admin.pages.update', $page) }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="expected_updated_at" value="{{ $page->updated_at?->toIso8601String() }}" />

                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#E2E8F0] pb-3">
                        <div class="flex items-center gap-2">
                            <span class="rounded bg-[#F8FAFC] border border-[#E2E8F0] px-2 py-0.5 font-mono text-xs font-semibold text-pondok-900">{{ $page->section_key }}</span>
                            <h2 class="text-base font-bold text-[#111827]">{{ $page->title }}</h2>
                        </div>
                        <div class="flex items-center gap-2">
                            <x-ui.badge :tone="$page->status === 'published' ? 'success' : 'neutral'">
                                {{ $page->status === 'published' ? 'Terbit' : 'Draf' }}
                            </x-ui.badge>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-[#111827]">Judul Halaman <span class="text-[#DC2626]">*</span></label>
                            <input type="text" name="title" value="{{ $page->title }}" required maxlength="180" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-1.5 text-sm" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-[#111827]">Subjudul</label>
                            <input type="text" name="subtitle" value="{{ $page->subtitle }}" maxlength="220" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-1.5 text-sm" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-[#111827]">Status Publikasi</label>
                            <select name="status" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-1.5 text-sm">
                                <option value="published" @selected($page->status === 'published')>Terbit (Tampil di Website)</option>
                                <option value="draft" @selected($page->status === 'draft')>Draf (Tersembunyi)</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-[#111827]">Ringkasan</label>
                        <textarea name="summary" rows="2" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-1.5 text-xs">{{ $page->summary }}</textarea>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-[#111827]">Isi Konten <span class="text-[#DC2626]">*</span></label>
                        <textarea name="content" rows="4" required class="w-full rounded-lg border border-[#E2E8F0] px-3 py-1.5 text-xs">{{ $page->content }}</textarea>
                    </div>

                    <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-[#111827]">Meta Title (SEO)</label>
                            <input type="text" name="meta_title" value="{{ $page->meta_title }}" maxlength="160" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-1.5 text-xs" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-[#111827]">Meta Description (SEO)</label>
                            <input type="text" name="meta_description" value="{{ $page->meta_description }}" maxlength="320" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-1.5 text-xs" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-[#111827]">Gambar Unggulan (Opsional)</label>
                            <input type="file" name="featured_image" accept="image/*" class="w-full text-xs text-[#64748B]" />
                        </div>
                    </div>

                    @can('cms.pages.manage')
                        <div class="flex justify-end">
                            <x-ui.button type="submit" size="sm">Simpan Perubahan</x-ui.button>
                        </div>
                    @endcan
                </form>
            </x-ui.card>
        @endforeach
    </div>
</x-layouts.app>
