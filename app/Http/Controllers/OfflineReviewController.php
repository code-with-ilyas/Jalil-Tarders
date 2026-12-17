<?php

namespace App\Http\Controllers;

use App\Models\OfflineSyncReview;
use App\Models\Stock;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Main Offline — Admin Review list.
 *
 * Offline sale sync par stock kam par jaye to sale record ho jati hai,
 * stock 0 par floor ho jata hai, aur kami yahan review ke liye aati hai.
 * Admin do kaam kar sakta hai:
 *   Resolve — maujooda stock adjustment mechanism (manual_in) se
 *             shortfall quantity stock mein add karke review band karein.
 *   Dismiss — note likh kar review band karein (stock change nahi hota).
 */
class OfflineReviewController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->get('status', OfflineSyncReview::STATUS_PENDING);
        if (!in_array($status, ['pending', 'resolved', 'dismissed', 'all'], true)) {
            $status = OfflineSyncReview::STATUS_PENDING;
        }

        $query = OfflineSyncReview::with(['sale.customer', 'product', 'location', 'resolver'])
            ->latest();

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $reviews = $query->paginate(20)->withQueryString();

        $pendingCount   = OfflineSyncReview::pending()->count();
        $pendingShortfall = (float) OfflineSyncReview::pending()->sum('shortfall_qty');
        $resolvedCount  = OfflineSyncReview::where('status', OfflineSyncReview::STATUS_RESOLVED)->count();
        $dismissedCount = OfflineSyncReview::where('status', OfflineSyncReview::STATUS_DISMISSED)->count();

        return view('offline-reviews.index', compact(
            'reviews',
            'status',
            'pendingCount',
            'pendingShortfall',
            'resolvedCount',
            'dismissedCount'
        ));
    }

    /**
     * Resolve: shortfall quantity stock mein add karein
     * (StockController::store ke manual_in adjustment jaisa hi mechanism).
     */
    public function resolve(Request $request, OfflineSyncReview $review)
    {
        $request->validate([
            'note' => 'nullable|string|max:500',
        ]);

        if (!$review->isPending()) {
            return back()->with('error', 'Yeh review pehle hi band ho chuka hai.');
        }

        if (!$review->location_id) {
            return back()->with('error', 'Is review ki location mojood nahi — stock add nahi ho sakta. Note likh kar Dismiss karein.');
        }

        DB::transaction(function () use ($request, $review) {
            // Row lock karke dobara check karein (do admin aik sath resolve na karein)
            $locked = OfflineSyncReview::where('id', $review->id)->lockForUpdate()->firstOrFail();
            if (!$locked->isPending()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'review' => 'Yeh review pehle hi band ho chuka hai.',
                ]);
            }

            $stock = Stock::where('location_id', $locked->location_id)
                ->where('product_id', $locked->product_id)
                ->lockForUpdate()
                ->first();

            if (!$stock) {
                $stock = Stock::create([
                    'location_id'       => $locked->location_id,
                    'product_id'        => $locked->product_id,
                    'quantity'          => 0,
                    'reserved_quantity' => 0,
                ]);
            }

            $stock->increment('quantity', (float) $locked->shortfall_qty);

            $invoice = $locked->sale?->invoice_no ?? ('#' . $locked->sale_id);

            StockMovement::create([
                'to_location_id' => $locked->location_id,
                'product_id'     => $locked->product_id,
                'quantity'       => (float) $locked->shortfall_qty,
                'type'           => 'manual_in',
                'reference_type' => OfflineSyncReview::class,
                'reference_id'   => $locked->id,
                'created_by'     => auth()->id(),
                'notes'          => 'Offline Review #' . $locked->id . ' Resolve — Sale ' . $invoice
                    . ' ka shortfall stock add kiya gaya.'
                    . ($request->filled('note') ? ' Note: ' . $request->note : ''),
            ]);

            $locked->update([
                'status'      => OfflineSyncReview::STATUS_RESOLVED,
                'resolved_by' => auth()->id(),
                'resolved_at' => now(),
                'note'        => $request->filled('note') ? $request->note : $locked->note,
            ]);
        });

        return back()->with('success', 'Review resolve ho gaya — shortfall stock add kar diya gaya hai.');
    }

    /**
     * Dismiss: note ke sath review band karein (stock change nahi hota).
     */
    public function dismiss(Request $request, OfflineSyncReview $review)
    {
        $request->validate([
            'note' => 'required|string|max:500',
        ]);

        if (!$review->isPending()) {
            return back()->with('error', 'Yeh review pehle hi band ho chuka hai.');
        }

        $review->update([
            'status'      => OfflineSyncReview::STATUS_DISMISSED,
            'resolved_by' => auth()->id(),
            'resolved_at' => now(),
            'note'        => $request->note,
        ]);

        return back()->with('success', 'Review dismiss kar diya gaya hai.');
    }
}
