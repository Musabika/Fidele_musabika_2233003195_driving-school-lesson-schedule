<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\CsvExport;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The audit trail: who did what, when, and from where. */
class ActivityController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.activity', [
            'entries' => $this->filteredQuery($request)->with(['user', 'subject'])->paginate(25)->withQueryString(),
            'groups' => ActivityLog::GROUPS,
            'filters' => $request->only(['group', 'user_id', 'search', 'from', 'to']),
            'users' => User::orderBy('name')->pluck('name', 'id'),
            'failedToday' => ActivityLog::where('action', 'auth.failed')->where('created_at', '>=', today())->count(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        return CsvExport::download($this->filteredQuery($request)->with('user'), [
            'When' => fn (ActivityLog $a) => $a->created_at->format('Y-m-d H:i:s'),
            'Action' => fn (ActivityLog $a) => $a->action,
            'Description' => fn (ActivityLog $a) => $a->description,
            'By' => fn (ActivityLog $a) => $a->user?->name ?? 'System',
            'Role' => fn (ActivityLog $a) => $a->user?->role->label(),
            'Subject' => fn (ActivityLog $a) => $a->subject_type ? class_basename($a->subject_type).' #'.$a->subject_id : null,
            'IP address' => fn (ActivityLog $a) => $a->ip_address,
        ], 'activity-'.now()->format('Y-m-d').'.csv');
    }

    private function filteredQuery(Request $request): Builder
    {
        $request->validate([
            'group' => ['nullable', 'in:'.implode(',', array_keys(ActivityLog::GROUPS))],
            'user_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        return ActivityLog::query()
            ->when($request->query('group'), fn ($q, $g) => $q->where('action', 'like', $g.'.%'))
            ->when($request->query('user_id'), fn ($q, $id) => $q->where('user_id', $id))
            ->when($request->query('search'), fn ($q, $s) => $q->where(fn ($q) => $q
                ->where('description', 'like', "%{$s}%")
                ->orWhere('ip_address', 'like', "%{$s}%")))
            ->when($request->query('from'), fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->query('to'), fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->latest('created_at')
            ->orderByDesc('id');
    }
}
