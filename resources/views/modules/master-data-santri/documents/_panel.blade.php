@php
    $visibleDocuments = collect($documents ?? [])->filter(
        fn ($doc) => auth()->user()?->can('view', $doc) ?? false
    );
@endphp

<x-ui.card title="Dokumen Administrasi Privat" subtitle="Berkas disimpan terisolasi di storage privat dan setiap unduhan dicatat di Audit Log.">
    @if ($visibleDocuments->isEmpty())
        <p class="text-xs text-[#64748B]">Belum ada dokumen administrasi yang tersedia untuk dilihat.</p>
    @else
        <div class="space-y-2.5">
            @foreach ($visibleDocuments as $doc)
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] px-3.5 py-2.5 text-xs">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-semibold text-[#111827]">{{ $doc->title }}</span>
                            <x-ui.badge variant="info">{{ \App\Modules\MasterDataSantri\Models\PersonDocument::CATEGORIES[$doc->category] ?? $doc->category }}</x-ui.badge>
                            @if ($showGuardianFlag ?? false)
                                <x-ui.badge :variant="$doc->is_guardian_visible ? 'success' : 'neutral'">
                                    {{ $doc->is_guardian_visible ? 'Terbuka untuk Wali' : 'Internal Pondok' }}
                                </x-ui.badge>
                            @endif
                        </div>
                        <div class="mt-0.5 text-[11px] text-[#64748B]">
                            {{ $doc->original_filename }}
                            • {{ number_format(max(1, (int) round($doc->file_size_bytes / 1024))) }} KB
                            @if ($doc->document_number)
                                • No: {{ $doc->document_number }}
                            @endif
                            @if ($doc->issued_at)
                                • Terbit: {{ $doc->issued_at->format('d/m/Y') }}
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        @can('view', $doc)
                            <a
                                href="{{ route('master-data.documents.download', $doc) }}"
                                class="inline-flex items-center gap-1 rounded-lg border border-[#CBD5E1] bg-white px-2.5 py-1.5 text-xs font-medium text-pondok-900 hover:bg-[#F1F5F9]"
                            >
                                <x-icon name="download" class="h-3.5 w-3.5" />
                                Unduh
                            </a>
                        @endcan

                        @if ($canManage ?? false)
                            @can('delete', $doc)
                                <form method="POST" action="{{ route('master-data.documents.destroy', $doc) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        class="inline-flex items-center gap-1 rounded-lg border border-[#FECACA] bg-white px-2.5 py-1.5 text-xs font-medium text-[#DC2626] hover:bg-[#FEF2F2]"
                                        onclick="return confirm('Hapus dokumen {{ addslashes($doc->title) }} secara permanen?')"
                                    >
                                        <x-icon name="trash-2" class="h-3.5 w-3.5" />
                                        Hapus
                                    </button>
                                </form>
                            @endcan
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    @if ($canManage ?? false)
        <form
            method="POST"
            action="{{ route('master-data.documents.store', ['ownerType' => $ownerType, 'publicId' => $ownerPublicId]) }}"
            enctype="multipart/form-data"
            class="mt-4 space-y-3 border-t border-[#E2E8F0] pt-4"
        >
            @csrf
            <div class="text-xs font-semibold uppercase tracking-wide text-[#475569]">Unggah Dokumen Baru</div>

            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="doc_category" class="mb-1 block text-xs font-medium text-[#111827]">Kategori Dokumen</label>
                    <select id="doc_category" name="category" required class="w-full rounded-lg border border-[#CBD5E1] px-2.5 py-1.5 text-xs">
                        @foreach (\App\Modules\MasterDataSantri\Models\PersonDocument::CATEGORIES as $key => $label)
                            <option value="{{ $key }}" @selected(old('category') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="doc_title" class="mb-1 block text-xs font-medium text-[#111827]">Judul / Keterangan Dokumen</label>
                    <input id="doc_title" type="text" name="title" required maxlength="180" value="{{ old('title') }}" placeholder="Contoh: Kartu Keluarga 2026" class="w-full rounded-lg border border-[#CBD5E1] px-2.5 py-1.5 text-xs" />
                </div>

                <div>
                    <label for="doc_number" class="mb-1 block text-xs font-medium text-[#111827]">Nomor Dokumen (Opsional)</label>
                    <input id="doc_number" type="text" name="document_number" maxlength="80" value="{{ old('document_number') }}" class="w-full rounded-lg border border-[#CBD5E1] px-2.5 py-1.5 text-xs" />
                </div>

                <div>
                    <label for="doc_file" class="mb-1 block text-xs font-medium text-[#111827]">Berkas (PDF / JPG / PNG / WEBP, maks 5 MB)</label>
                    <input id="doc_file" type="file" name="document_file" required accept=".pdf,.jpg,.jpeg,.png,.webp" class="w-full rounded-lg border border-[#CBD5E1] px-2 py-1 text-xs" />
                </div>

                <div>
                    <label for="doc_issued_at" class="mb-1 block text-xs font-medium text-[#111827]">Tanggal Terbit (Opsional)</label>
                    <input id="doc_issued_at" type="date" name="issued_at" value="{{ old('issued_at') }}" class="w-full rounded-lg border border-[#CBD5E1] px-2.5 py-1.5 text-xs" />
                </div>

                <div>
                    <label for="doc_expires_at" class="mb-1 block text-xs font-medium text-[#111827]">Berlaku Hingga (Opsional)</label>
                    <input id="doc_expires_at" type="date" name="expires_at" value="{{ old('expires_at') }}" class="w-full rounded-lg border border-[#CBD5E1] px-2.5 py-1.5 text-xs" />
                </div>
            </div>

            @if ($showGuardianFlag ?? false)
                <label class="inline-flex items-center gap-2 text-xs text-[#111827]">
                    <input type="checkbox" name="is_guardian_visible" value="1" @checked(old('is_guardian_visible')) />
                    Izinkan Orang Tua / Wali Santri melihat dan mengunduh dokumen ini
                </label>
            @endif

            <div>
                <x-ui.button type="submit" variant="secondary" size="sm">
                    <x-icon name="upload" class="h-3.5 w-3.5" />
                    Unggah Dokumen Privat
                </x-ui.button>
            </div>
        </form>
    @endif
</x-ui.card>
