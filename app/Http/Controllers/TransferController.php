<?php

namespace App\Http\Controllers;

use App\Models\Agent;
use App\Models\Lead;
use App\Models\Transfer;
use App\Services\Telephony\TransferService;
use App\Services\Telephony\TwilioConfig;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use RuntimeException;

class TransferController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            // The desk is where vendors work; Owner/VP may open it
            // read-only (transfers.view.all) without creating transfers.
            new Middleware('permission:transfers.create|transfers.view.all', only: ['desk', 'store', 'cancel']),
            new Middleware('permission:transfers.view.own', only: ['workstation']),
        ];
    }

    /** Vendor Transfer Desk: live agent availability + Transfer Now / Add to Queue. */
    public function desk(): View
    {
        $user = Auth::user();
        $vendorIds = $user->vendorUsers()->pluck('vendor_id');

        $agents = Agent::with(['user:id,name', 'team:id,name'])
            ->orderBy('id')->get(['id', 'user_id', 'team_id', 'status']);

        // One query for every agent currently holding a call — no N+1.
        $busyAgentIds = Transfer::whereIn('status', TransferService::ACTIVE_STATUSES)
            ->pluck('agent_id')
            ->all();

        $agents->each(function (Agent $agent) use ($busyAgentIds): void {
            $agent->is_busy = $agent->status !== 'Available' || in_array($agent->id, $busyAgentIds, true);
        });

        $leads = Lead::when($vendorIds->isNotEmpty(), fn ($query) => $query->whereIn('vendor_id', $vendorIds))
            ->latest()
            ->take(50)
            ->get(['id', 'client_name', 'state', 'coverage_amount']);

        $myTransfers = Transfer::when($vendorIds->isNotEmpty(), fn ($query) => $query->whereIn('vendor_id', $vendorIds))
            ->with(['lead:id,client_name', 'agent:id,user_id', 'agent.user:id,name'])
            ->latest()
            ->take(10)
            ->get(['id', 'lead_id', 'agent_id', 'status', 'created_at']);

        return view('transfers.desk', [
            'agents' => $agents,
            'leads' => $leads,
            'myTransfers' => $myTransfers,
            'canCreate' => $user->can('transfers.create'),
            'twilioLive' => TwilioConfig::provider() === 'twilio',
        ]);
    }

    /** Reserve an agent (Transfer Now) or queue behind them (Add to Queue). */
    public function store(Request $request, TransferService $service): RedirectResponse
    {
        $validated = $request->validate([
            'lead_id' => ['required', 'exists:leads,id'],
            'agent_id' => ['required', 'exists:agents,id'],
            'action' => ['required', 'in:transfer_now,queue'],
        ]);

        $user = Auth::user();
        $vendorIds = $user->vendorUsers()->pluck('vendor_id');

        $lead = Lead::findOrFail($validated['lead_id']);

        if ($vendorIds->isNotEmpty() && ! $vendorIds->contains($lead->vendor_id)) {
            abort(403, 'That lead does not belong to your vendor.');
        }

        $agent = Agent::findOrFail($validated['agent_id']);
        $type = $validated['action'] === 'queue' ? 'queued' : 'direct';

        try {
            $result = $service->createTransfer($lead, $agent, $type);
        } catch (RuntimeException $exception) {
            return redirect()->route('transfers.desk')->with('error', $exception->getMessage());
        }

        $transfer = $result['transfer'];
        $secret = $result['secret'];

        // Transfer Now dials right away when a live provider is
        // configured: the agent leg starts ringing, and the vendor joins
        // the same conference by calling the shared DID. A failed dial
        // releases the reservation instead of leaving a transfer that
        // can never connect. In demo mode nothing is dialled.
        $dialled = false;

        if ($type === 'direct' && TwilioConfig::provider() === 'twilio') {
            try {
                $service->dialAgent($transfer);
                $dialled = true;
            } catch (RuntimeException $exception) {
                $service->cancelTransfer($transfer, $exception->getMessage());

                return redirect()->route('transfers.desk')->with('error', $exception->getMessage());
            }
        }

        $message = $type === 'queued'
            ? "Transfer #{$transfer->id} queued behind {$agent->user?->name} (position {$transfer->queueEntry?->position})."
            : ($dialled
                ? "Transfer #{$transfer->id} is dialling {$agent->user?->name} via Twilio — call the shared DID from your phone to join the conference."
                : "Transfer #{$transfer->id} reserved for {$agent->user?->name} (demo mode — no live provider connected, so nothing is dialled yet).");

        if ($secret === null) {
            $message .= ' Note: no OneTimeSecret was created — OneTimeSecret is not configured in Admin > Settings yet.';
        }

        return redirect()->route('transfers.desk')
            ->with('success', $message)
            ->with('secret_url', $secret['url'] ?? null);
    }

    /** LOA Closer Workstation: live queue + incoming-call screen-pop. */
    public function workstation(): View
    {
        $agent = Auth::user()->agent;

        $queue = $agent === null ? collect() : $agent->queueEntries()
            ->where('status', 'waiting')
            ->with(['transfer:id,lead_id,vendor_id', 'transfer.lead:id,client_name,state', 'transfer.vendor:id,name'])
            ->orderBy('position')
            ->get(['id', 'transfer_id', 'position', 'enqueued_at']);

        $activeTransfer = $agent === null ? null : Transfer::where('agent_id', $agent->id)
            ->whereIn('status', ['ringing', 'answered', 'joined'])
            ->with(['lead:id,client_name,state,callback_number,coverage_amount', 'vendor:id,name', 'oneTimeSecretRecord'])
            ->latest()
            ->first(['id', 'lead_id', 'vendor_id', 'status']);

        $myTransfers = $agent === null ? collect() : Transfer::where('agent_id', $agent->id)
            ->with(['lead:id,client_name', 'vendor:id,name'])
            ->latest()
            ->take(10)
            ->get(['id', 'lead_id', 'vendor_id', 'status', 'created_at']);

        return view('transfers.workstation', [
            'agent' => $agent,
            'queue' => $queue,
            'activeTransfer' => $activeTransfer,
            'myTransfers' => $myTransfers,
        ]);
    }

    /** Cancel a live or queued transfer (vendor who owns it, or Owner). */
    public function cancel(Transfer $transfer, TransferService $service): RedirectResponse
    {
        $user = Auth::user();
        $vendorIds = $user->vendorUsers()->pluck('vendor_id');

        if (! $user->hasRole('Owner') && ($vendorIds->isEmpty() || ! $vendorIds->contains($transfer->vendor_id))) {
            abort(403, 'That transfer does not belong to your vendor.');
        }

        $service->cancelTransfer($transfer, 'Cancelled from the Transfer Desk.');

        return redirect()->route('transfers.desk')
            ->with('success', "Transfer #{$transfer->id} cancelled.");
    }
}
