<?php

namespace App\Modules\CoreSystem\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\CoreSystem\Models\User;
use App\Modules\CoreSystem\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService,
    ) {
    }

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('modules.core-system.dashboard.index', [
            'user' => $user,
            'summary' => $this->dashboardService->buildForUser($user),
        ]);
    }
}
