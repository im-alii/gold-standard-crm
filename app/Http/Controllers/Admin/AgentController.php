<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\Team;
use App\Models\Transfer;
use App\Models\User;
use App\Services\Telephony\TransferService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class AgentController extends Controller implements HasMiddleware
{
    /** Manual availability states. Anything but Available reads as busy on the desk. */
    public const STATUSES = ['Available', 'Busy', 'Paused', 'Offline'];

    public static function middleware(): array
    {
        return [
            new Middleware('permission:agents.view', only: ['index']),
            new Middleware('permission:agents.create', only: ['create', 'store']),
            new Middleware('permission:agents.edit', only: ['edit', 'update']),
            new Middleware('permission:agents.delete', only: ['destroy']),
        ];
    }

    /** Agents admin: live availability + queue, server-side table. */
    public function index(Request $request): View|JsonResponse
    {
        if ($request->ajax()) {
            // One query for every agent currently holding a call — no N+1.
            $busyAgentIds = Transfer::whereIn('status', TransferService::ACTIVE_STATUSES)
                ->pluck('agent_id')
                ->all();

            $query = Agent::query()
                ->select(['id', 'user_id', 'team_id', 'status', 'queue_open', 'queue_capacity'])
                ->with(['user:id,name,phone', 'team:id,name']);

            return DataTables::of($query)
                ->filter(function ($query) use ($request): void {
                    $search = $request->input('search.value');

                    if (is_string($search) && $search !== '') {
                        $query->whereHas('user', fn ($q) => $q->where('name', 'like', "%{$search}%"));
                    }
                })
                ->addColumn('agent', fn (Agent $agent): string => '<strong>'.e($agent->user?->name ?? '—').'</strong>')
                ->addColumn('team', fn (Agent $agent): string => e($agent->team?->name ?? '—'))
                ->addColumn('phone', fn (Agent $agent): string => e($agent->user?->phone ?? '—'))
                ->addColumn('status', function (Agent $agent) use ($busyAgentIds): string {
                    $busy = $agent->status !== 'Available' || in_array($agent->id, $busyAgentIds, true);
                    $label = $busy ? ($agent->status === 'Available' ? 'Busy' : $agent->status) : 'Available';
                    $badge = match ($label) {
                        'Available' => 'badge-status-active',
                        'Offline' => 'badge-status-muted',
                        default => 'badge-status-warning',
                    };

                    return '<span class="badge badge-status '.$badge.'">'.e($label).'</span>';
                })
                ->addColumn('queue', fn (Agent $agent): string => $agent->queue_open ? 'Open (max '.$agent->queue_capacity.')' : 'Closed')
                ->addColumn('action', function (Agent $agent): string {
                    $actions = [];

                    if (auth()->user()->can('agents.edit')) {
                        $actions[] = '<a href="'.route('admin.agents.edit', $agent).'" class="badge text-bg-gold rounded-pill">Edit</a>';
                    }

                    if (auth()->user()->can('agents.delete')) {
                        $actions[] = '<form method="POST" action="'.route('admin.agents.destroy', $agent).'" class="d-inline js-delete-form" data-delete-message="Delete agent '.e($agent->user?->name ?? '').'?">'.csrf_field().method_field('DELETE').'<button type="submit" class="badge text-bg-danger rounded-pill border-0">Delete</button></form>';
                    }

                    return implode(' ', $actions);
                })
                ->rawColumns(['agent', 'status', 'action'])
                ->make(true);
        }

        return view('admin.agents.index');
    }

    /** New agent: pick an LOA user who has no agent row yet. */
    public function create(): View
    {
        return view('admin.agents.create', [
            'users' => User::role('LOA')->whereDoesntHave('agent')->orderBy('name')->get(['id', 'name', 'phone']),
            'teams' => Team::orderBy('name')->get(['id', 'name']),
            'statuses' => self::STATUSES,
        ]);
    }

    /** Save a new agent row; the phone is stored on the linked user (Twilio dials it). */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id', 'unique:agents,user_id'],
            'team_id' => ['nullable', 'exists:teams,id'],
            'status' => ['required', 'in:'.implode(',', self::STATUSES)],
            'queue_open' => ['sometimes', 'boolean'],
            'queue_capacity' => ['required', 'integer', 'min:1', 'max:10'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $user = User::findOrFail($validated['user_id']);

        if (! $user->hasRole('LOA')) {
            return back()->withInput()->withErrors(['user_id' => 'Only a user with the LOA role can be an agent.']);
        }

        if (! empty($validated['phone'])) {
            $user->update(['phone' => $validated['phone']]);
        }

        Agent::create([
            'user_id' => $user->id,
            'team_id' => $validated['team_id'],
            'status' => $validated['status'],
            'queue_open' => $request->boolean('queue_open'),
            'queue_capacity' => $validated['queue_capacity'],
        ]);

        return redirect()->route('admin.agents.index')
            ->with('success', "Agent {$user->name} added — they now appear on the Transfer Desk.");
    }

    /** Edit an agent: team, status, queue and phone (the linked user cannot change). */
    public function edit(Agent $agent): View
    {
        return view('admin.agents.edit', [
            'agent' => $agent->load(['user', 'team']),
            'teams' => Team::orderBy('name')->get(['id', 'name']),
            'statuses' => self::STATUSES,
        ]);
    }

    /** Save agent changes; the phone is stored on the linked user. */
    public function update(Request $request, Agent $agent): RedirectResponse
    {
        $validated = $request->validate([
            'team_id' => ['nullable', 'exists:teams,id'],
            'status' => ['required', 'in:'.implode(',', self::STATUSES)],
            'queue_open' => ['sometimes', 'boolean'],
            'queue_capacity' => ['required', 'integer', 'min:1', 'max:10'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        if (! empty($validated['phone'])) {
            $agent->user?->update(['phone' => $validated['phone']]);
        }

        $agent->update([
            'team_id' => $validated['team_id'],
            'status' => $validated['status'],
            'queue_open' => $request->boolean('queue_open'),
            'queue_capacity' => $validated['queue_capacity'],
        ]);

        return redirect()->route('admin.agents.index')
            ->with('success', "Agent {$agent->user?->name} updated.");
    }

    /** Delete an agent row (the user stays). Blocked while they hold a live transfer. */
    public function destroy(Agent $agent): RedirectResponse
    {
        $hasLiveTransfer = Transfer::where('agent_id', $agent->id)
            ->whereIn('status', TransferService::ACTIVE_STATUSES)
            ->exists();

        if ($hasLiveTransfer) {
            return redirect()->route('admin.agents.index')
                ->with('error', "Cannot delete {$agent->user?->name} — they hold a live transfer.");
        }

        $name = $agent->user?->name;
        $agent->delete();

        return redirect()->route('admin.agents.index')
            ->with('success', "Agent {$name} deleted.");
    }
}
