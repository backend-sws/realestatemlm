<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ChangeSponsorRequest;
use App\Models\Associate;
use App\Services\GenealogyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GenealogyController extends Controller
{
    public function __construct(
        private readonly GenealogyService $genealogyService,
    ) {}

    public function index(Request $request): View
    {
        $search = $request->string('search')->toString();
        $statusFilter = $request->string('status')->toString();
        $focusId = $request->integer('focus') ?: null;

        return view('admin.genealogy.index', array_merge(
            $this->genealogyService->getTreePayload($search, $statusFilter, $focusId),
            [
                'search' => $search,
                'statusFilter' => $statusFilter,
            ],
        ));
    }

    public function changeSponsor(ChangeSponsorRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $associate = Associate::query()->findOrFail($data['associate_id']);

        $result = $this->genealogyService->changeSponsor(
            $request->user(),
            $associate,
            isset($data['new_sponsor_id']) ? (int) $data['new_sponsor_id'] : null,
            $data['reason'],
        );

        return $this->respondWithResult($request, $result, 'admin.genealogy.index');
    }
}
