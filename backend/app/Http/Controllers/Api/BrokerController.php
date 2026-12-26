<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\BrokerPackage;
use App\Models\BrokerSubscription;
use App\Models\Setting;
use App\Services\Notifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** A logged-in user reserves a broker package; it starts when admin records the bank payment. */
class BrokerController extends Controller
{
    public function subscribe(Request $request, Notifier $notifier): JsonResponse
    {
        $v = $request->validate(['package' => 'required|integer', 'agent' => 'nullable|string|max:12']);
        $user = $request->user();
        $pkg = BrokerPackage::with('plan')->where('is_active', true)->find($v['package']);
        if (! $pkg || ! $pkg->plan) {
            throw ValidationException::withMessages(['package' => 'This broker package is no longer available.']);
        }

        // optional: the Trilink agent who sold the package (earns a commission per package, not per ad)
        $agent = null;
        if (filled($v['agent'] ?? null)) {
            $agent = Agent::findActive($v['agent']);
            if (! $agent) {
                throw ValidationException::withMessages(['agent' => 'No Trilink agent has this ID. Check the ID with your agent, or leave it empty.']);
            }
        }

        // one unpaid order at a time: choosing again replaces the waiting one
        $sub = $user->brokerSubscriptions()->where('status', 'pending')->first() ?? new BrokerSubscription(['user_id' => $user->id]);
        $sub->fill([
            'agent_id' => $agent?->id, 'broker_package_id' => $pkg->id, 'name' => $pkg->name, 'ads_limit' => $pkg->ads_limit,
            'months' => $pkg->months, 'price' => $pkg->price, 'plan_id' => $pkg->plan_id, 'status' => 'pending',
        ])->save();

        $bank = Setting::get('bank_details');
        $price = 'Rs. ' . number_format($sub->price);
        $notifier->toUser($user, "Your broker package {$sub->ref()} ({$sub->name})", 'Thanks, your broker package is reserved', array_values(array_filter([
            "Package: {$sub->name}: {$sub->ads_limit} ads in {$pkg->periodLabel()}, each ad is a {$pkg->plan->name} ad.",
            "Please pay {$price} and use {$sub->ref()} as the reference" . ($bank ? ':' : '.'),
            $bank,
            'Your package starts when we confirm the payment. We will email you, and then you can post your ads without paying per ad.',
        ])), 'View my ads', route('my-ads'));
        $notifier->toAdmins("New broker package order {$sub->ref()} ({$sub->name}, {$price})", [
            "From {$user->name}" . ($user->email ? ", {$user->email}" : '') . ($user->phone ? ", {$user->phone}" : ''),
            $agent ? "Agent: {$agent->code} ({$agent->name})" : 'No agent ID',
            'Record the payment in Admin > Brokers to start the package.',
        ], route('admin.brokers.index'));

        return response()->json(['ref' => $sub->ref(), 'name' => $sub->name, 'price' => $price, 'bank_details' => $bank, 'agent' => $agent?->code], 201);
    }
}
