<?php

namespace App\Modules\TahfidzKeagamaan\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAsrama\Models\DormitoryBuilding;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\MasterDataSantri\Models\Student;
use App\Modules\TahfidzKeagamaan\Http\Requests\StoreReligiousActivityRequest;
use App\Modules\TahfidzKeagamaan\Http\Requests\StoreTahfidzRecordRequest;
use App\Modules\TahfidzKeagamaan\Models\ReligiousActivity;
use App\Modules\TahfidzKeagamaan\Models\TahfidzRecord;
use App\Modules\TahfidzKeagamaan\Services\TahfidzService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Coordinates Tahfidz memorization records and pesantren religious activities.
 */
class TahfidzController extends Controller
{
    public function __construct(
        private readonly TahfidzService $tahfidzService,
    ) {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', TahfidzRecord::class);

        $recordType = $request->string('record_type')->toString();

        $records = TahfidzRecord::query()
            ->with(['student.educationUnit', 'mentor'])
            ->when($recordType !== '', fn ($q) => $q->where('record_type', $recordType))
            ->latest('record_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $activities = ReligiousActivity::query()
            ->with(['educationUnit', 'dormitoryBuilding', 'recorder'])
            ->latest('activity_date')
            ->latest('id')
            ->limit(10)
            ->get();

        return view('modules.tahfidz.index', [
            'records' => $records,
            'activities' => $activities,
            'activeStudents' => Student::query()->where('status', 'aktif')->orderBy('full_name')->get(['id', 'nis', 'full_name']),
            'educationUnits' => EducationUnit::query()->orderBy('name')->get(['id', 'name']),
            'dormitoryBuildings' => DormitoryBuilding::query()->orderBy('name')->get(['id', 'name']),
            'recordTypes' => TahfidzRecord::RECORD_TYPES,
            'qualityGrades' => TahfidzRecord::QUALITY_GRADES,
            'activityTypes' => ReligiousActivity::ACTIVITY_TYPES,
            'selectedRecordType' => $recordType,
        ]);
    }

    public function storeRecord(StoreTahfidzRecordRequest $request): RedirectResponse
    {
        Gate::authorize('create', TahfidzRecord::class);

        /** @var User $actor */
        $actor = Auth::user();
        $record = $this->tahfidzService->recordHafalan($request->validated(), $actor);

        return redirect()->route('tahfidz.index')
            ->with('status', "Setoran {$record->record_type} ({$record->surah_name} {$record->ayah_start}-{$record->ayah_end}) berhasil dicatat.");
    }

    public function storeActivity(StoreReligiousActivityRequest $request): RedirectResponse
    {
        Gate::authorize('create', ReligiousActivity::class);

        /** @var User $actor */
        $actor = Auth::user();
        $activity = $this->tahfidzService->recordActivity($request->validated(), $actor);

        return redirect()->route('tahfidz.index')
            ->with('status', "Kegiatan keagamaan {$activity->title} berhasil disimpan.");
    }
}
