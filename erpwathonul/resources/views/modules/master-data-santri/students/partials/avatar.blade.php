<span class="student-avatar" aria-hidden="true">
    @if ($student->photo_path && ! $student->trashed() && auth()->user()->can('viewPhoto', $student))
        <img src="{{ route('master-data.students.photo', $student) }}" loading="lazy" alt="" />
    @else
        {{ Str::upper(collect(preg_split('/\s+/', trim($student->full_name)))->take(2)->map(fn ($word) => Str::substr($word, 0, 1))->join('')) }}
    @endif
</span>
