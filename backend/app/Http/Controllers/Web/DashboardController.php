<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\MaintenanceTicket;
use App\Models\StockBalance;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        Gate::authorize('view-reports');

        $statusCounts = Asset::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        $lowStock = StockBalance::query()
            ->with([
                'item' => fn ($q) => $q->withTrashed(),
                'location' => fn ($q) => $q->withTrashed(),
            ])
            ->whereColumn('quantity', '<=', 'min_quantity')
            ->orderBy('quantity')
            ->limit(5)
            ->get();

        $openTickets = MaintenanceTicket::query()
            ->with(['asset' => fn ($q) => $q->withTrashed()])
            ->where('status', 'OPEN')
            ->latest('reported_at')
            ->limit(5)
            ->get();

        return view('dashboard.index', [
            'statusCounts' => $statusCounts,
            'lowStock' => $lowStock,
            'openTickets' => $openTickets,
        ]);
    }
}
