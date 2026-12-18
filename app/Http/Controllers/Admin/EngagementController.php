<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\SupportTicket;
use App\Services\SupportAndAnnouncementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EngagementController extends Controller
{
    public function __construct(
        private readonly SupportAndAnnouncementService $supportService,
    ) {}

    public function index(Request $request): View
    {
        $activeTab = in_array($request->string('tab')->toString(), ['tickets', 'announcements'], true)
            ? $request->string('tab')->toString()
            : 'tickets';

        return view('admin.engagement.index', [
            'activeTab' => $activeTab,
            'tickets' => SupportTicket::query()->with(['associate.user', 'user', 'resolver'])->latest()->paginate(15, ['*'], 'tickets_page')->withQueryString(),
            'announcements' => Announcement::query()->with('creator')->latest()->paginate(15, ['*'], 'ann_page')->withQueryString(),
        ]);
    }

    public function replyTicket(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:OPEN,IN_PROGRESS,RESOLVED,CLOSED'],
            'admin_reply' => ['required', 'string', 'min:3', 'max:2000'],
        ]);

        $result = $this->supportService->replyTicket($request->user(), $ticket, $validated['status'], $validated['admin_reply']);

        return $this->respondWithResult($request, $result, 'admin.engagement.index', ['tab' => 'tickets']);
    }

    public function storeAnnouncement(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:150'],
            'category' => ['required', 'string', 'in:GENERAL,LAUNCH,POLICY'],
            'body' => ['required', 'string', 'min:5', 'max:2000'],
            'is_pinned' => ['nullable', 'boolean'],
        ]);

        $result = $this->supportService->publishAnnouncement($request->user(), $validated);

        return $this->respondWithResult($request, $result, 'admin.engagement.index', ['tab' => 'announcements']);
    }

    public function toggleAnnouncement(Request $request, Announcement $announcement): RedirectResponse
    {
        $result = $this->supportService->toggleAnnouncement($request->user(), $announcement);

        return $this->respondWithResult($request, $result, 'admin.engagement.index', ['tab' => 'announcements']);
    }
}
