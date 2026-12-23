<?php

namespace App\Modules\MasterDataSantri\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\MasterDataSantri\Http\Requests\EducationUnit\StoreEducationUnitRequest;
use App\Modules\MasterDataSantri\Http\Requests\EducationUnit\UpdateEducationUnitRequest;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\MasterDataSantri\Services\EducationUnitService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class EducationUnitController extends Controller
{
    public function __construct(
        private readonly EducationUnitService $service,
    ) {
    }

    public function index(): View
    {
        Gate::authorize('viewAny', EducationUnit::class);

        $units = EducationUnit::query()
            ->withCount('students')
            ->orderBy('level_order')
            ->orderBy('name')
            ->get();

        return view('modules.master-data-santri.education-units.index', [
            'units' => $units,
        ]);
    }

    public function store(StoreEducationUnitRequest $request): RedirectResponse
    {
        $this->service->create($request->validated(), $request->user());

        return redirect()
            ->route('master-data.education-units.index')
            ->with('status', 'Unit pendidikan berhasil ditambahkan.');
    }

    public function update(UpdateEducationUnitRequest $request, EducationUnit $educationUnit): RedirectResponse
    {
        $this->service->update($educationUnit, $request->validated(), $request->user());

        return redirect()
            ->route('master-data.education-units.index')
            ->with('status', 'Unit pendidikan berhasil diperbarui.');
    }
}
