<?php

namespace App\Modules\ManajemenAsrama\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAsrama\Http\Requests\PlaceStudentInDormitoryRequest;
use App\Modules\ManajemenAsrama\Http\Requests\StoreDormitoryBuildingRequest;
use App\Modules\ManajemenAsrama\Http\Requests\StoreDormitoryRoomRequest;
use App\Modules\ManajemenAsrama\Http\Requests\UpdateDormitoryBuildingRequest;
use App\Modules\ManajemenAsrama\Http\Requests\UpdateDormitoryRoomRequest;
use App\Modules\ManajemenAsrama\Models\DormitoryBuilding;
use App\Modules\ManajemenAsrama\Models\DormitoryPlacement;
use App\Modules\ManajemenAsrama\Models\DormitoryRoom;
use App\Modules\ManajemenAsrama\Services\DormitoryService;
use App\Modules\MasterDataPegawai\Models\StaffMember;
use App\Modules\MasterDataSantri\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Coordinates Dormitory buildings, capacity-guarded rooms, and student room placements.
 */
class DormitoryController extends Controller
{
    public function __construct(
        private readonly DormitoryService $dormitoryService,
    ) {
    }

    public function index(): View
    {
        Gate::authorize('viewAny', DormitoryBuilding::class);

        $buildings = DormitoryBuilding::query()
            ->with(['supervisor', 'rooms.musyrif'])
            ->withCount(['rooms'])
            ->orderBy('gender_policy')
            ->orderBy('code')
            ->get();

        $rooms = DormitoryRoom::query()
            ->with(['building', 'musyrif'])
            ->withCount('activePlacements')
            ->orderBy('code')
            ->get();

        $placements = DormitoryPlacement::query()
            ->with(['student.educationUnit', 'room.building'])
            ->latest('started_at')
            ->latest('id')
            ->paginate(15);

        return view('modules.dormitories.index', [
            'buildings' => $buildings,
            'rooms' => $rooms,
            'placements' => $placements,
            'staffMembers' => StaffMember::query()->where('employment_status', 'aktif')->orderBy('full_name')->get(['id', 'full_name']),
            'activeStudents' => Student::query()->where('status', 'aktif')->orderBy('full_name')->get(['id', 'nis', 'full_name', 'gender', 'current_dormitory_label']),
        ]);
    }

    public function storeBuilding(StoreDormitoryBuildingRequest $request): RedirectResponse
    {
        Gate::authorize('create', DormitoryBuilding::class);

        /** @var User $actor */
        $actor = Auth::user();
        $building = $this->dormitoryService->createBuilding($request->validated(), $actor);

        return redirect()->route('dormitories.index')
            ->with('status', "Gedung asrama {$building->name} berhasil ditambahkan.");
    }

    public function updateBuilding(UpdateDormitoryBuildingRequest $request, DormitoryBuilding $dormitoryBuilding): RedirectResponse
    {
        Gate::authorize('update', $dormitoryBuilding);

        /** @var User $actor */
        $actor = Auth::user();
        $this->dormitoryService->updateBuilding($dormitoryBuilding, $request->validated(), $actor);

        return redirect()->route('dormitories.index')
            ->with('status', "Gedung asrama {$dormitoryBuilding->name} berhasil diperbarui.");
    }

    public function storeRoom(StoreDormitoryRoomRequest $request): RedirectResponse
    {
        Gate::authorize('create', DormitoryRoom::class);

        /** @var User $actor */
        $actor = Auth::user();
        $room = $this->dormitoryService->createRoom($request->validated(), $actor);

        return redirect()->route('dormitories.index')
            ->with('status', "Kamar asrama {$room->name} berhasil ditambahkan.");
    }

    public function updateRoom(UpdateDormitoryRoomRequest $request, DormitoryRoom $dormitoryRoom): RedirectResponse
    {
        Gate::authorize('update', $dormitoryRoom);

        /** @var User $actor */
        $actor = Auth::user();
        $this->dormitoryService->updateRoom($dormitoryRoom, $request->validated(), $actor);

        return redirect()->route('dormitories.index')
            ->with('status', "Kamar asrama {$dormitoryRoom->name} berhasil diperbarui.");
    }

    public function storePlacement(PlaceStudentInDormitoryRequest $request): RedirectResponse
    {
        Gate::authorize('create', DormitoryPlacement::class);

        /** @var User $actor */
        $actor = Auth::user();
        $student = Student::query()->findOrFail((int) $request->validated('student_id'));
        $room = DormitoryRoom::query()->findOrFail((int) $request->validated('dormitory_room_id'));

        $this->dormitoryService->placeStudent(
            student: $student,
            room: $room,
            actor: $actor,
            startedAt: $request->validated('started_at'),
            notes: $request->validated('notes'),
        );

        return redirect()->route('dormitories.index')
            ->with('status', "Penempatan kamar untuk {$student->full_name} berhasil diperbarui.");
    }
}
