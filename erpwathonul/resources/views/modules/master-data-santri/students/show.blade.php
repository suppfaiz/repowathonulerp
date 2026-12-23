<x-layouts.app title="Profil Santri" :breadcrumbs="[['label' => 'Master Data'], ['label' => 'Data Santri', 'url' => route('master-data.students.index')], ['label' => $student->full_name]]">
    @php
        $sections = ['profil' => 'Profil', 'dokumen' => 'Dokumen'];
        if (class_exists(\App\Modules\ManajemenAkademik\Models\StudentEnrollment::class) && auth()->user()->can('enrollments.view')) {
            $sections['kelas'] = 'Riwayat kelas';
        }
        $active = in_array(request('tab'), array_keys($sections), true) ? request('tab') : 'profil';
        $address = collect([$student->address_line, $student->rt_rw ? 'RT/RW '.$student->rt_rw : null, $student->village, $student->district, $student->city, $student->province, $student->postal_code])->filter()->implode(', ');
    @endphp
    <div class="student-page" x-data="{ section: @js($active) }">
        <header class="student-panel student-profile">
            <div class="student-heading">
                <div class="student-identity">
                    @include('modules.master-data-santri.students.partials.avatar')
                    <div>
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                            <h1>{{ $student->full_name }}</h1>
                            @include('modules.master-data-santri.students.partials.status')
                        </div>
                        <div class="student-numbers">
                            <span>NIS <b>{{ $student->nis }}</b></span>
                            <span>NISN <b>{{ $student->nisn ?: '—' }}</b></span>
                        </div>
                    </div>
                </div>
                <div class="student-actions">
                    @can('exportBiodata', $student)
                        <a class="student-btn" href="{{ route('master-data.students.biodata-pdf', $student) }}">
                            <x-icon name="printer" /> Biodata PDF
                        </a>
                    @endcan
                    @can('update', $student)
                        <a class="student-btn is-primary" href="{{ route('master-data.students.edit', $student) }}">
                            <x-icon name="pencil" /> Edit Profil
                        </a>
                    @endcan
                    @can('archive', $student)
                        <form method="POST" action="{{ route('master-data.students.archive', $student) }}" onsubmit="return confirm('Arsipkan data santri ini? Data historis tetap tersimpan.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="student-btn is-archive" title="Arsipkan santri" aria-label="Arsipkan santri"><x-icon name="archive" /></button>
                        </form>
                    @endcan
                </div>
            </div>
            <nav class="student-tabs" aria-label="Bagian profil santri">
                @foreach ($sections as $key => $label)
                    <a href="{{ route('master-data.students.show', ['student' => $student, 'tab' => $key]) }}"
                       :aria-current="section === '{{ $key }}' ? 'page' : null"
                       @click="if (!$event.ctrlKey && !$event.metaKey && !$event.shiftKey) { $event.preventDefault(); section = '{{ $key }}'; history.replaceState(history.state, '', $el.href) }">
                        {{ $label }}
                    </a>
                @endforeach
            </nav>
        </header>

        <div class="student-content student-overview" x-show="section === 'profil'" x-cloak>
            <section class="student-panel student-info">
                <h2><x-icon name="user" /> Biodata santri</h2>
                <dl>
                    <div><dt>Jenis kelamin</dt><dd>{{ $student->gender === 'L' ? 'Laki-laki (Putra)' : 'Perempuan (Putri)' }}</dd></div>
                    <div><dt>Tempat, tanggal lahir</dt><dd>{{ collect([$student->birth_place, $student->birth_date?->translatedFormat('d F Y')])->filter()->implode(', ') ?: '—' }}</dd></div>
                    <div><dt>Asal sekolah</dt><dd>{{ $student->previous_school_name ?: '—' }} {{ $student->previous_school_year ? '('.$student->previous_school_year.')' : '' }}</dd></div>
                    <div><dt>Golongan darah</dt><dd>{{ $student->blood_type ?: '—' }}</dd></div>
                    <div><dt>Catatan kesehatan</dt><dd>{{ $student->health_notes ?: '—' }}</dd></div>
                    <div><dt>Alamat domisili</dt><dd>{{ $address ?: '—' }}</dd></div>
                    <div><dt>ID internal</dt><dd class="student-id">{{ $student->public_id }}</dd></div>
                </dl>
            </section>
            <div class="student-side">
                <section class="student-panel student-info">
                    <h2><x-icon name="graduation-cap" /> Pendidikan &amp; penempatan</h2>
                    <dl>
                        <div><dt>Unit pendidikan</dt><dd>{{ $student->educationUnit?->name ?: '—' }}</dd></div>
                        <div><dt>Tahun masuk</dt><dd>{{ $student->entry_year }}</dd></div>
                        <div><dt>Kelas</dt><dd>{{ $student->current_class_label ?: '—' }}</dd></div>
                        <div><dt>Asrama</dt><dd>{{ $student->current_dormitory_label ?: '—' }}</dd></div>
                    </dl>
                </section>
                <section class="student-panel student-info">
                    <h2><x-icon name="users" /> Orang tua &amp; wali</h2>
                    <div class="student-family">
                        @include('modules.master-data-santri.students.partials.guardians')
                    </div>
                </section>
            </div>
        </div>
        <div class="student-content student-docs" x-show="section === 'dokumen'" x-cloak>
            @include('modules.master-data-santri.documents._panel', [
                'ownerType' => 'student',
                'ownerPublicId' => $student->public_id,
                'documents' => $student->documents,
                'canManage' => auth()->user()->can('documents.manage'),
                'showGuardianFlag' => true,
            ])
        </div>
        @if (isset($sections['kelas']))
            <div class="student-content" x-show="section === 'kelas'" x-cloak>
                @include('modules.master-data-santri.students.partials.history')
            </div>
        @endif
    </div>
</x-layouts.app>
