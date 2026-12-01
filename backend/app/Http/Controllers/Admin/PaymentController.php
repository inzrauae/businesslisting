<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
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

    public function markPaid(Request $request, Payment $payment): RedirectResponse
    {
        $v = $request->validate([
            'method' => 'required|in:bank_transfer,cash,online',
            'reference' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:500',
        ]);
        $payment->update($v + ['status' => 'paid', 'paid_at' => now(), 'recorded_by' => $request->user()->id]);

        // paid + still waiting for review: publish now if the admin ticked "approve the ad too"
        $listing = $payment->listing;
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
