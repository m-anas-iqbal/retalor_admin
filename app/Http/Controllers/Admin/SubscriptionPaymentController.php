<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPayment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubscriptionPaymentController extends Controller
{
    public function index(): View
    {
        return view('admin.subscription-payments.index', [
            'payments' => SubscriptionPayment::with(['shop', 'plan', 'user', 'reviewer', 'subscription'])
                ->latest()
                ->paginate(15),
        ]);
    }

    public function edit(SubscriptionPayment $subscriptionPayment): View
    {
        return view('admin.subscription-payments.edit', [
            'payment' => $subscriptionPayment->load(['shop', 'plan', 'user', 'subscription']),
        ]);
    }

    public function approve(Request $request, SubscriptionPayment $subscriptionPayment): RedirectResponse
    {
        $approved = DB::transaction(function () use ($request, $subscriptionPayment): bool {
            $lockedPayment = SubscriptionPayment::query()
                ->whereKey($subscriptionPayment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPayment->status !== 'pending') {
                return false;
            }

            $adminNote = $request->string('admin_note')->toString() ?: null;

            $lockedPayment->update([
                'status' => 'approved',
                'admin_note' => $adminNote,
                'reviewed_by_admin_id' => $request->user('admin')->id,
                'reviewed_at' => now(),
            ]);

            $subscription = $lockedPayment->subscription()->with('plan')->lockForUpdate()->firstOrFail();
            $durationDays = max((int) ($subscription->plan?->duration_days ?? 30), 1);
            $today = now()->startOfDay();
            $currentEndsAt = $subscription->ends_at ? $subscription->ends_at->copy()->startOfDay() : null;
            $baseDate = ($currentEndsAt && $currentEndsAt->gt($today)) ? $currentEndsAt : $today;

            $subscription->update([
                'status' => 'active',
                'starts_at' => ($subscription->starts_at ?? $today)->toDateString(),
                'ends_at' => $baseDate->copy()->addDays($durationDays)->toDateString(),
                'subscribed_at' => now(),
                'notes' => $adminNote ?: $subscription->notes,
            ]);

            return true;
        });

        if (! $approved) {
            return redirect()
                ->route('admin.subscription-payments.index')
                ->withErrors(['payment' => 'Only pending payments can be approved.']);
        }

        return redirect()->route('admin.subscription-payments.index')->with('status', 'Payment approved and subscription activated.');
    }

    public function reject(Request $request, SubscriptionPayment $subscriptionPayment): RedirectResponse
    {
        $request->validate([
            'admin_note' => ['required', 'string', 'max:1000'],
        ]);

        $rejected = DB::transaction(function () use ($request, $subscriptionPayment): bool {
            $lockedPayment = SubscriptionPayment::query()
                ->whereKey($subscriptionPayment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPayment->status !== 'pending') {
                return false;
            }

            $adminNote = $request->string('admin_note')->toString();

            $lockedPayment->update([
                'status' => 'rejected',
                'admin_note' => $adminNote,
                'reviewed_by_admin_id' => $request->user('admin')->id,
                'reviewed_at' => now(),
            ]);

            $subscription = $lockedPayment->subscription()->lockForUpdate()->firstOrFail();
            $subscriptionUpdates = ['notes' => $adminNote];

            if ($subscription->status !== 'active') {
                $subscriptionUpdates['status'] = 'cancelled';
            }

            $subscription->update($subscriptionUpdates);

            return true;
        });

        if (! $rejected) {
            return redirect()
                ->route('admin.subscription-payments.index')
                ->withErrors(['payment' => 'Only pending payments can be rejected.']);
        }

        return redirect()->route('admin.subscription-payments.index')->with('status', 'Payment rejected.');
    }

    public function download(SubscriptionPayment $subscriptionPayment): StreamedResponse
    {
        abort_if(! $subscriptionPayment->screenshot_path, 404);

        if (Storage::disk('local')->exists($subscriptionPayment->screenshot_path)) {
            return Storage::disk('local')->download($subscriptionPayment->screenshot_path);
        }

        if (Storage::disk('public')->exists($subscriptionPayment->screenshot_path)) {
            return Storage::disk('public')->download($subscriptionPayment->screenshot_path);
        }

        abort(404);
    }
}
