<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\ApiToken;
use App\Models\Shop;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $today = today();

        return view('admin.dashboard', [
            'usersCount' => User::count(),
            'adminsCount' => Admin::count(),
            'tokensCount' => ApiToken::count(),
            'shopsCount' => Shop::count(),
            'activeSubscriptionsCount' => Subscription::where('status', 'active')->count(),
            'pendingPaymentsCount' => SubscriptionPayment::where('status', 'pending')->count(),
            'expiringSoonCount' => Subscription::where('status', 'active')
                ->whereNotNull('ends_at')
                ->whereDate('ends_at', '>=', $today)
                ->whereDate('ends_at', '<=', $today->copy()->addDays(7))
                ->count(),
            'monthlyApprovedRevenue' => (float) SubscriptionPayment::where('status', 'approved')
                ->whereYear('reviewed_at', $today->year)
                ->whereMonth('reviewed_at', $today->month)
                ->sum('amount'),
            'recentUsers' => User::latest()->take(5)->get(),
        ]);
    }
}
