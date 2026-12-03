<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\Notifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'pending');
        $q = Payment::with(['listing', 'plan', 'user', 'recorder'])->latest();
        if ($status !== 'all') {
            $q->where('status', $status);
        }

        return view('admin.payments.index', [
            'payments' => $q->paginate(25)->withQueryString(),
            'status' => $status,
            'totals' => [
                'pending' => (int) Payment::where('status', 'pending')->sum('amount'),
                'month' => (int) Payment::where('status', 'paid')->where('paid_at', '>=', now()->startOfMonth())->sum('amount'),
                'all' => (int) Payment::where('status', 'paid')->sum('amount'),
            ],
        ]);
    }

    public function markPaid(Request $request, Payment $payment, Notifier $notifier): RedirectResponse
    {
        $v = $request->validate([
            'method' => 'required|in:bank_transfer,cash,online',
            'reference' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:500',
        ]);
        $payment->update($v + ['status' => 'paid', 'paid_at' => now(), 'recorded_by' => $request->user()->id]);

        $listing = $payment->listing;

        // upgrade of a live ad: switch the package and extend the end date
        if ($payment->isUpgrade() && $listing) {
            $listing->upgradeTo($payment->plan);
            $notifier->toUser($listing->user, "Your ad {$listing->ref} is now {$payment->plan->name}", 'Upgrade done', [
                "Ad: {$listing->ref} — {$listing->title}",
                "Package: {$payment->plan->name}. Your ad now runs until " . $listing->expires_at->format('j M Y') . '.',
                'Thank you for your payment.',
            ], 'View my ads', route('my-ads'), "Trilink: your ad {$listing->ref} is now {$payment->plan->name}, until " . $listing->expires_at->format('j M Y') . '.');

            return back()->with('ok', "Payment recorded. Ad {$listing->ref} upgraded to {$payment->plan->name}.");
        }

        // paid + still waiting for review: publish now if the admin ticked "approve the ad too"
        if ($request->boolean('publish') && $listing && $listing->status === 'pending') {
            $listing->publish();

            return back()->with('ok', "Payment recorded and ad {$listing->ref} is now live.");
        }

        return back()->with('ok', 'Payment recorded.');
    }

    public function cancel(Payment $payment): RedirectResponse
    {
        $payment->update(['status' => 'cancelled']);

        return back()->with('ok', 'Payment cancelled.');
    }
}
