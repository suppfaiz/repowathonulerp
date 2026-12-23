<div x-data="{ filters: false }">
    @php
        $exportParams = array_filter([
            'search' => $search, 'unit' => $unitFilter, 'status' => $statusFilter,
            'gender' => $genderFilter, 'entry_year' => $entryYearFilter,
        ], fn ($value) => $value !== '');
        $archived = $archivedFilter === 'archived';
        $filtered = $exportParams || $archived;
    @endphp
    <header class="student-heading">
        <div class="flex items-center gap-3">
            <h1>{{ $archived ? 'Arsip Santri' : 'Daftar Santri' }}</h1>
            <span class="student-count" aria-live="polite">{{ number_format($students->total(), 0, ',', '.') }} santri</span>
        </div>
        <div class="student-actions">
            @can('import', \App\Modules\MasterDataSantri\Models\Student::class)
                <a class="student-btn" href="{{ route('master-data.students.import.form') }}" title="Impor CSV/Excel">
                    <x-icon name="upload" /> Impor
                </a>
            @endcan
            @can('export', \App\Modules\MasterDataSantri\Models\Student::class)
                @unless ($archived)
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false; $refs.trigger.focus()">
                        <button class="student-btn" type="button" x-ref="trigger" @click="open = !open" :aria-expanded="open">
                            <x-icon name="download" /> Ekspor <x-icon name="chevron-down" class="student-caret" />
                        </button>
                        <div x-show="open" x-cloak x-transition.opacity.duration.120ms class="student-exports">
                            @foreach (['xlsx' => 'Excel (.xlsx)', 'csv' => 'CSV', 'pdf' => 'PDF'] as $format => $label)
                                <a href="{{ route('master-data.students.export', $exportParams + ['format' => $format]) }}" @click="open = false">
                                    <x-icon name="file-text" class="size-4" /> {{ $label }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endunless
            @endcan
            @can('create', \App\Modules\MasterDataSantri\Models\Student::class)
                <a class="student-btn is-primary" href="{{ route('master-data.students.create') }}">
                    <x-icon name="plus" /> Tambah Santri
                </a>
            @endcan
        </div>
    </header>

    <div class="student-panel student-list">
        <div class="student-tools" :class="{ 'is-open': filters }">
            <div class="student-search">
                <x-icon name="search" class="size-[18px]" />
                <input id="student-search" type="search" wire:model.live.debounce.300ms="search" aria-label="Cari santri" placeholder="Nama, NIS, atau NISN" />
            </div>
            <select id="student-unit" wire:model.live="unitFilter" aria-label="Unit pendidikan">
                <option value="">Semua unit</option>
                @foreach ($units as $unit)
                    <option value="{{ $unit->id }}">{{ $unit->code }} — {{ $unit->name }}</option>
                @endforeach
            </select>
            <select id="student-status" wire:model.live="statusFilter" aria-label="Status santri">
                <option value="">Semua status</option>
                @foreach (\App\Modules\MasterDataSantri\Models\Student::STATUSES as $status)
                    <option value="{{ $status }}">{{ ucfirst($status) }}</option>
                @endforeach
            </select>
            <button class="student-btn student-filter" type="button" @click="filters = !filters" :aria-expanded="filters" aria-label="Filter santri">
                <x-icon name="sliders" /><span>Filter</span>
            </button>
            @if ($filtered)
                <button class="student-reset" type="button" wire:click="clearFilters">Reset filter</button>
            @endif
            <div class="student-advanced" x-cloak x-show="filters" x-transition.opacity.duration.120ms>
                <label>Jenis kelamin
                    <select id="student-gender" wire:model.live="genderFilter">
                        <option value="">Semua</option>
                        <option value="L">Putra</option>
                        <option value="P">Putri</option>
                    </select>
                </label>
                <label>Tahun masuk
                    <input id="student-year" type="number" wire:model.live.debounce.300ms="entryYearFilter" placeholder="Semua tahun" />
                </label>
                @if ($hasBroadAccess && auth()->user()?->can('students.archive'))
                    <label>Arsip
                        <select wire:model.live="archivedFilter" aria-label="Filter arsip">
                            <option value="active">Non-arsip</option>
                            <option value="archived">Diarsipkan</option>
                        </select>
                    </label>
                @endif
            </div>
            <span wire:loading.delay class="student-progress" role="status"><span class="sr-only">Memuat data</span></span>
        </div>
        @if ($students->isEmpty())
            <div class="student-empty">
                <x-icon name="graduation-cap" class="size-8" />
                <strong>{{ $filtered ? 'Santri tidak ditemukan' : 'Belum ada data santri' }}</strong>
                @if ($filtered)
                    <button class="student-btn" type="button" wire:click="clearFilters">Tampilkan semua santri</button>
                @endif
            </div>
        @else
            <table class="student-table" aria-label="Daftar santri">
                <thead>
                    <tr>
                        <th>Nama santri</th>
                        <th>NIS / NISN</th>
                        <th>Penempatan</th>
                        <th>Wali utama</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($students as $student)
                        @php $guardian = $student->guardians->firstWhere('pivot.is_primary_contact', true); @endphp
                        <tr wire:key="student-{{ $student->id }}">
                            <td>
                                <div class="student-identity">
                                    @include('modules.master-data-santri.students.partials.avatar')
                                    <div>
                                        @if ($student->trashed())
                                            <strong>{{ $student->full_name }}</strong>
                                        @else
                                            <a href="{{ route('master-data.students.show', $student) }}">{{ $student->full_name }}</a>
                                        @endif
                                        <small>{{ $student->gender === 'L' ? 'Putra' : 'Putri' }} · Masuk {{ $student->entry_year }}</small>
                                    </div>
                                </div>
                            </td>
                            <td data-label="NIS / NISN">
                                {{ $student->nis }}
                                <small>{{ $student->nisn ?: '—' }}</small>
                            </td>
                            <td data-label="Penempatan">
                                {{ $student->educationUnit?->code ?? '—' }} @if ($student->current_class_label) · {{ $student->current_class_label }} @endif
                                <small>{{ $student->current_dormitory_label ? 'Asrama '.$student->current_dormitory_label : 'Tanpa asrama' }}</small>
                            </td>
                            <td data-label="Wali utama">
                                @if ($guardian)
                                    {{ $guardian->full_name }}
                                    <small>{{ $guardian->phone }}</small>
                                @else
                                    <span class="student-muted">{{ $student->guardians->isEmpty() ? 'Belum ditautkan' : 'Belum ditentukan' }}</span>
                                @endif
                            </td>
                            <td>@include('modules.master-data-santri.students.partials.status')</td>
                            <td>
                                <div class="student-actions">
                                    @if ($student->trashed())
                                        @can('restore', $student)
                                            <form method="POST" action="{{ route('master-data.students.restore', $student->public_id) }}">
                                                @csrf
                                                <button class="student-btn" type="submit"><x-icon name="rotate-ccw" /> Pulihkan</button>
                                            </form>
                                        @endcan
                                    @else
                                        <a class="student-btn is-detail" href="{{ route('master-data.students.show', $student) }}" aria-label="Detail {{ $student->full_name }}">
                                            Detail <x-icon name="chevron-right" />
                                        </a>
                                        @can('update', $student)
                                            <a class="student-btn is-edit" href="{{ route('master-data.students.edit', $student) }}" title="Edit santri" aria-label="Edit {{ $student->full_name }}">
                                                <x-icon name="pencil" /><span>Edit</span>
                                            </a>
                                        @endcan
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @if ($students->hasPages())
                <div class="border-t border-slate-200 p-4">{{ $students->links() }}</div>
            @endif
        @endif
    </div>
</div>
