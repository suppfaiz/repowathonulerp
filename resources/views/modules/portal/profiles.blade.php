@php $title = auth()->user()->hasRole('wali-santri') ? 'Profil Anak' : 'Profil Santri'; @endphp
<x-layouts.app :title="$title" :breadcrumbs="[['label' => $title]]">
    <h1 class="text-xl font-bold text-pondok-900">{{ $title }}</h1>
    @forelse ($students as $student)
        <x-ui.card :title="$student->full_name" :subtitle="$student->educationUnit?->name">
            <dl class="grid gap-4 text-sm sm:grid-cols-3">
                @foreach (['NIS' => $student->nis, 'Tahun masuk' => $student->entry_year, 'Kelas' => $student->current_class_label, 'Asrama' => $student->current_dormitory_label, 'Tempat lahir' => $student->birth_place, 'Tanggal lahir' => $student->birth_date?->translatedFormat('j F Y')] as $key => $value)
                    <div>
                        <dt class="text-xs text-slate-500">{{ $key }}</dt>
                        <dd class="mt-1 font-medium">{{ $value ?: '—' }}</dd>
                    </div>
                @endforeach
            </dl>
            @can('portal.documents.view')
                @if ($student->documents->isNotEmpty())
                    <h3 class="mt-5 border-t border-slate-100 pt-4 text-sm font-semibold">Dokumen yang dibagikan</h3>
                    @foreach ($student->documents as $document)
                        <a class="mt-3 flex items-center gap-2 text-sm text-emerald-700" href="{{ route('master-data.documents.download', $document) }}">
                            <x-icon name="download" class="size-4" /> {{ $document->title }}
                        </a>
                    @endforeach
                @endif
            @endcan
        </x-ui.card>
    @empty
        <x-ui.empty-state icon="graduation-cap" title="Belum ada santri tertaut" description="Hubungi administrator pondok untuk menghubungkan profil santri dengan akun ini." />
    @endforelse
</x-layouts.app>
