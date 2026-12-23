<x-layouts.app title="Galeri Foto CMS" :breadcrumbs="[['label' => 'Website CMS'], ['label' => 'Galeri Foto']]">
    <div>
        <h1 class="text-xl font-bold text-[#111827]">Galeri Foto Website</h1>
        <p class="text-sm text-[#64748B]">Unggah dokumentasi foto kegiatan pondok terverifikasi ke website publik.</p>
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
        @can('cms.gallery.manage')
            <div class="lg:col-span-1">
                <x-ui.card title="Tambah Foto Galeri">
                    <form method="POST" action="{{ route('cms.admin.gallery.store') }}" enctype="multipart/form-data" class="space-y-3">
                        @csrf
                        <div>
                            <label class="mb-1 block text-xs font-medium text-[#111827]">Judul Kegiatan <span class="text-[#DC2626]">*</span></label>
                            <input type="text" name="title" required maxlength="160" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-1.5 text-xs" />
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="mb-1 block text-xs font-medium text-[#111827]">Kategori</label>
                                <input type="text" name="category" placeholder="Kegiatan / Fasilitas" maxlength="80" class="w-full rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-xs" />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-[#111827]">Status</label>
                                <select name="status" class="w-full rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-xs">
                                    <option value="published">Terbit</option>
                                    <option value="draft">Draf</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-[#111827]">Keterangan</label>
                            <textarea name="caption" rows="2" class="w-full rounded-lg border border-[#E2E8F0] px-3 py-1.5 text-xs"></textarea>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-[#111827]">Berkas Gambar (JPG/PNG/WEBP, Maks 3MB) <span class="text-[#DC2626]">*</span></label>
                            <input type="file" name="image" accept="image/*" required class="w-full text-xs text-[#64748B]" />
                        </div>
                        <x-ui.button type="submit" class="w-full justify-center">Unggah Foto</x-ui.button>
                    </form>
                </x-ui.card>
            </div>
        @endcan

        <div class="{{ auth()->user()->can('cms.gallery.manage') ? 'lg:col-span-2' : 'lg:col-span-3' }}">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                @forelse ($items as $item)
                    <x-ui.card>
                        <img src="{{ route('cms.public.media', ['path' => $item->image_path]) }}" alt="{{ $item->title }}" class="mb-3 h-40 w-full rounded-lg object-cover border border-[#E2E8F0]" />
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h2 class="text-sm font-bold text-[#111827]">{{ $item->title }}</h2>
                                <p class="text-xs text-[#64748B]">{{ $item->category ?: 'Umum' }}</p>
                            </div>
                            <x-ui.badge :tone="$item->status === 'published' ? 'success' : 'neutral'">
                                {{ $item->status === 'published' ? 'Terbit' : 'Draf' }}
                            </x-ui.badge>
                        </div>
                        @can('cms.gallery.manage')
                            <form method="POST" action="{{ route('cms.admin.gallery.destroy', $item) }}" class="mt-3 text-right">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs font-semibold text-[#DC2626] hover:underline">Hapus</button>
                            </form>
                        @endcan
                    </x-ui.card>
                @empty
                    <div class="sm:col-span-2">
                        <x-ui.empty-state title="Belum Ada Foto Galeri" description="Unggah foto dokumentasi pondok menggunakan formulir di sebelah kiri." />
                    </div>
                @endforelse
            </div>
            <div class="mt-4">{{ $items->links() }}</div>
        </div>
    </div>
</x-layouts.app>
