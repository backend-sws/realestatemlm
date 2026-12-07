<?php

declare(strict_types=1);

namespace App\Http\Controllers\Associate;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->load(['associate.sponsor.user']);

        return view('associate.dashboard', [
            'user' => $user,
            'associate' => $user->associate,
        ]);
    }
}
