<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LoginActivity;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class ActivityLogController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware('permission:activity_log.view', only: ['index'])];
    }

    /**
     * Login activity log: server-side table. By default only the last
     * 30 days are shown; the date filter searches the full history
     * (clearing both dates means all time).
     */
    public function index(Request $request): View|JsonResponse
    {
        if ($request->ajax()) {
            $query = LoginActivity::query()
                ->select([
                    'id', 'user_id', 'ip_address', 'browser', 'platform', 'device',
                    'city', 'country', 'latitude', 'longitude', 'address', 'location_source',
                    'created_at',
                ])
                ->with('user:id,name,email');

            $from = $request->input('from');
            $to = $request->input('to');

            if ($from || $to) {
                if ($from) {
                    $query->whereDate('login_activities.created_at', '>=', $from);
                }

                if ($to) {
                    $query->whereDate('login_activities.created_at', '<=', $to);
                }
            } else {
                $query->where('login_activities.created_at', '>=', now()->subDays(30));
            }

            if ($request->filled('user_id')) {
                $query->where('user_id', $request->input('user_id'));
            }

            return DataTables::of($query)
                ->filter(function ($query) use ($request): void {
                    $search = $request->input('search.value');

                    if (! is_string($search) || $search === '') {
                        return;
                    }

                    $query->where(function ($query) use ($search): void {
                        $query->where('ip_address', 'like', "%{$search}%")
                            ->orWhere('city', 'like', "%{$search}%")
                            ->orWhere('country', 'like', "%{$search}%")
                            ->orWhere('address', 'like', "%{$search}%")
                            ->orWhere('browser', 'like', "%{$search}%")
                            ->orWhereHas('user', fn ($q) => $q
                                ->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%"));
                    });
                })
                ->addColumn('user', fn (LoginActivity $activity): string => '<strong>'.e($activity->user?->name ?? '—').'</strong><br><small class="text-muted">'.e($activity->user?->email ?? '').'</small>')
                ->addColumn('browser', fn (LoginActivity $activity): string => e(trim(($activity->browser ?? 'Unknown').' · '.($activity->platform ?? '').' · '.($activity->device ?? ''), ' ·')))
                ->addColumn('location', function (LoginActivity $activity): string {
                    $place = trim(($activity->city ?? '').', '.($activity->country ?? ''), ', ');
                    $coords = $activity->latitude !== null && $activity->longitude !== null
                        ? $activity->latitude.', '.$activity->longitude
                        : null;
                    $source = $activity->location_source === 'browser' ? 'GPS' : ($activity->location_source === 'ip' ? 'IP' : null);

                    return e($place !== '' ? $place : '—')
                        .($activity->address ? '<br><small class="text-muted">'.e($activity->address).'</small>' : '')
                        .($coords ? '<br><small class="text-muted">'.$coords.'</small>' : '')
                        .($source ? ' <small class="text-muted">('.$source.')</small>' : '');
                })
                ->editColumn('created_at', fn (LoginActivity $activity): string => $activity->created_at->format('Y-m-d H:i'))
                ->rawColumns(['user', 'location'])
                ->make(true);
        }

        return view('admin.activity-log.index', [
            'users' => User::orderBy('name')->get(['id', 'name']),
            'defaultFrom' => now()->subDays(30)->toDateString(),
            'defaultTo' => now()->toDateString(),
        ]);
    }
}
