<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Sale;
use App\Models\Stock;
use App\Models\StockAssignment;
use Illuminate\Http\Request;

class DriverMonitorController extends Controller
{
    /**
     * List all drivers with today's snapshot.
     */
    public function index(\Illuminate\Http\Request $request)
    {
        $auth = auth()->user();
        $drivers = User::role('Driver')
            ->when(!$auth->isSuperAdmin(), fn ($q) => $q->where('tenant_id', $auth->tenant_id))
            ->with(['vehicle.location'])
            ->when(trim((string) $request->get('search', '')) !== '', fn ($q) => $q->where(fn ($sub) => $sub->where('name', 'LIKE', '%' . trim((string) $request->get('search', '')) . '%')->orWhere('email', 'LIKE', '%' . trim((string) $request->get('search', '')) . '%')->orWhere('phone', 'LIKE', '%' . trim((string) $request->get('search', '')) . '%')))
            ->orderBy('name')
            ->paginate(100)->withQueryString();

        $driverStats = $drivers->getCollection()->map(function ($driver) {
            $vehicle    = $driver->vehicle;
            $locationId = $vehicle?->location_id;

            $todaySales = Sale::where('driver_id', $driver->id)
                ->whereDate('created_at', today())
                ->get();

            $stockItems = $locationId
                ? Stock::where('location_id', $locationId)->where('quantity', '>', 0)->count()
                : 0;

            $stockQty = $locationId
                ? (float) Stock::where('location_id', $locationId)->sum('quantity')
                : 0;

            return [
                'driver'         => $driver,
                'vehicle'        => $vehicle,
                'today_sales'    => $todaySales->count(),
                'today_total'    => $todaySales->sum('total_amount'),
                'today_cash'     => $todaySales->where('payment_type', 'cash')->sum('paid_amount'),
                'today_credit'   => $todaySales->sum('due_amount'),
                'stock_items'    => $stockItems,
                'stock_quantity' => $stockQty,
            ];
        });

        return view('admin.drivers.index', compact('driverStats', 'drivers'));
    }

    /**
     * Full detail for one driver.
     */
    public function show(User $user)
    {
        $auth = auth()->user();
        if (!$auth->isSuperAdmin() && (int) $user->tenant_id !== (int) $auth->tenant_id) {
            abort(403);
        }

        if (!$user->hasRole('Driver')) {
            abort(404, 'User is not a driver.');
        }

        $vehicle    = $user->vehicle;
        $locationId = $vehicle?->location_id;

        // Today's sales
        $todaySales = Sale::where('driver_id', $user->id)
            ->whereDate('created_at', today())
            ->with(['customer', 'items.product'])
            ->latest()
            ->get();

        // Recent sales (paginated)
        $recentSales = Sale::where('driver_id', $user->id)
            ->with(['customer'])
            ->latest()
            ->paginate(10, ['*'], 'sales_page')
            ->withQueryString();

        // Current vehicle stock
        $currentStocks = $locationId
            ? Stock::where('location_id', $locationId)
                ->where('quantity', '>', 0)
                ->with('product')
                ->get()
            : collect();

        // Assignments (paginated)
        $assignments = StockAssignment::where('vehicle_id', $vehicle?->id)
            ->with(['fromLocation', 'toLocation', 'items.product'])
            ->latest()
            ->paginate(10, ['*'], 'assignments_page')
            ->withQueryString();

        // Credit customers (paginated)
        $creditCustomers = Sale::where('driver_id', $user->id)
            ->where('due_amount', '>', 0)
            ->with('customer')
            ->latest()
            ->paginate(10, ['*'], 'credit_page')
            ->withQueryString();

        return view('admin.drivers.show', compact(
            'user',
            'vehicle',
            'locationId',
            'todaySales',
            'recentSales',
            'currentStocks',
            'assignments',
            'creditCustomers'
        ));
    }

    /**
     * ==========================================
     * Driver Customers Ledger
     * ==========================================
     * All sales made by drivers, filterable by driver and by due/paid.
     * Read-only audit view on the `sales` table where driver_id is set.
     */
    public function ledger(Request $request)
    {
        $filter   = $request->get('filter', 'all');   // all | due | paid
        $driverId = $request->get('driver_id');       // optional

        // Base: driver sales only
        $query = Sale::with(['customer', 'driver', 'location'])
            ->whereNotNull('driver_id');

        if (!empty($driverId)) {
            $query->where('driver_id', $driverId);
        }

        if ($filter === 'due') {
            $query->where('due_amount', '>', 0);
        } elseif ($filter === 'paid') {
            $query->where('due_amount', '<=', 0);
        }

        $sales = $query->latest()
            ->paginate(20, ['*'], 'sales_page')
            ->withQueryString();

        // Totals for the current filter (independent query)
        $totalsQuery = Sale::whereNotNull('driver_id');
        if (!empty($driverId)) {
            $totalsQuery->where('driver_id', $driverId);
        }
        if ($filter === 'due') {
            $totalsQuery->where('due_amount', '>', 0);
        } elseif ($filter === 'paid') {
            $totalsQuery->where('due_amount', '<=', 0);
        }

        $totalBilled = (float) (clone $totalsQuery)->sum('total_amount');
        $totalPaid   = (float) (clone $totalsQuery)->sum('paid_amount');
        $totalDue    = (float) (clone $totalsQuery)->sum('due_amount');
        $totalCount  = (clone $totalsQuery)->count();

        // Drivers who have at least one driver sale (dropdown)
        $drivers = User::whereIn('id', Sale::whereNotNull('driver_id')->select('driver_id'))
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('admin.drivers.ledger', compact(
            'sales',
            'drivers',
            'filter',
            'driverId',
            'totalBilled',
            'totalPaid',
            'totalDue',
            'totalCount'
        ));
    }
}