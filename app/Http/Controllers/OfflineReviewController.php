<?php

namespace App\Http\Controllers;

use App\Models\OfflineSyncReview;
use App\Models\Stock;
use App\Models\StockAssignment;
use App\Models\StockMovement;
use App\Services\MasterDataService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Main Offline — Admin Review list.
 *
 * Offline sync par jahan bhi quantity ka farq par jaye (stock kam,
 * return zyada, adjustment zyada), asal kaam record ho jata hai aur
 * farq yahan review ke liye aa jata hai. Admin do kaam kar sakta hai:
 *   Resolve — type ke hisaab se stock theek karke review band karein:
 *     stock_short / assignment_short — shortfall stock add (manual_in)
 *     return_excess                  — wapas aya zyada maal stock mein qabool
 *     stock_return_excess            — gaari se zyada wapas aya stock warehouse
 *     adjustment_short               — sirf note ke sath band (stock pehle hi 0 floor par hai)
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

        $filters = [
            'type'      => in_array($request->get('type'), array_keys(OfflineSyncReview::TYPE_LABELS), true) ? $request->get('type') : '',
            'date_from' => $request->get('date_from'),
            'date_to'   => $request->get('date_to'),
            'q'         => trim((string) $request->get('search', $request->get('q', ''))),
        ];

        $query = $this->filteredQuery($status, $filters);

        $reviews = $query->paginate(100)->withQueryString();

        $pendingCount   = OfflineSyncReview::pending()->count();
        $pendingShortfall = (float) OfflineSyncReview::pending()->sum('shortfall_qty');
        $resolvedCount  = OfflineSyncReview::where('status', OfflineSyncReview::STATUS_RESOLVED)->count();
        $dismissedCount = OfflineSyncReview::where('status', OfflineSyncReview::STATUS_DISMISSED)->count();
        $oldPendingCount = OfflineSyncReview::pending()
            ->where('created_at', '<', now()->subDays(3))
            ->count();

        return view('offline-reviews.index', compact(
            'reviews',
            'status',
            'filters',
            'pendingCount',
            'pendingShortfall',
            'resolvedCount',
            'dismissedCount',
            'oldPendingCount'
        ));
    }

    /** Status + type/date/search filters ke sath reviews query. */
    private function filteredQuery(string $status, array $filters)
    {
        $query = OfflineSyncReview::with(['sale.customer', 'product', 'location', 'resolver'])
            ->latest();

        if ($status !== 'all') {
            $query->where('status', $status);
        }
        if (($filters['type'] ?? '') !== '') {
            $query->where('type', $filters['type']);
        }
        if (!empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }
        if (($filters['q'] ?? '') !== '') {
            $q = '%' . $filters['q'] . '%';
            $query->where(function ($sub) use ($q) {
                $sub->whereHas('product', fn ($p) => $p->where('name', 'like', $q)->orWhere('sku', 'like', $q))
                    ->orWhereHas('sale', fn ($s) => $s->where('invoice_no', 'like', $q))
                    ->orWhere('note', 'like', $q);
            });
        }

        return $query;
    }

    /** Bulk dismiss: chune hue pending reviews ek note ke sath band karein. */
    public function bulkDismiss(Request $request)
    {
        $request->validate([
            'review_ids'   => 'required|array|min:1',
            'review_ids.*' => 'integer',
            'note'         => 'required|string|max:500',
        ]);

        $updated = OfflineSyncReview::pending()
            ->whereIn('id', $request->input('review_ids'))
            ->update([
                'status'      => OfflineSyncReview::STATUS_DISMISSED,
                'resolved_by' => auth()->id(),
                'resolved_at' => now(),
                'note'        => $request->note,
            ]);

        return back()->with('success', $updated . ' review(s) dismiss kar diye gaye hain.');
    }

    /** Mojooda filters ke reviews CSV mein download karein. */
    public function exportCsv(Request $request)
    {
        $status = $request->get('status', OfflineSyncReview::STATUS_PENDING);
        if (!in_array($status, ['pending', 'resolved', 'dismissed', 'all'], true)) {
            $status = OfflineSyncReview::STATUS_PENDING;
        }

        $filters = [
            'type'      => in_array($request->get('type'), array_keys(OfflineSyncReview::TYPE_LABELS), true) ? $request->get('type') : '',
            'date_from' => $request->get('date_from'),
            'date_to'   => $request->get('date_to'),
            'q'         => trim((string) $request->get('q', '')),
        ];

        $reviews = $this->filteredQuery($status, $filters)->get();

        $filename = 'offline-reviews-' . $status . '-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($reviews) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'Date', 'Reference', 'Type', 'Product / Record', 'Location', 'Manga Gaya', 'Available Tha', 'Farq (Review Qty)', 'Status', 'Resolved By', 'Note']);
            foreach ($reviews as $review) {
                fputcsv($out, [
                    $review->id,
                    $review->created_at->format('Y-m-d H:i'),
                    $review->referenceLabel() ?? '',
                    $review->typeLabel(),
                    $review->isMasterConflict()
                        ? ($review->conflictEntityLabel() ?? 'Master record')
                        : ($review->product?->name ?? ('Product #' . $review->product_id)),
                    $review->location?->name ?? '',
                    $review->isMasterConflict() ? '' : number_format((float) $review->requested_qty, 2, '.', ''),
                    $review->isMasterConflict() ? '' : number_format((float) $review->available_qty, 2, '.', ''),
                    $review->isMasterConflict() ? '' : number_format((float) $review->shortfall_qty, 2, '.', ''),
                    $review->status,
                    $review->resolver?->name ?? '',
                    $review->note ?? '',
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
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

        // Master conflict: "Offline wali tabdeeli lagao" — stock wala
        // rasta nahi, offline proposed values apply hote hain.
        if ($review->isMasterConflict()) {
            return $this->resolveMasterConflict($request, $review);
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

            $noteSuffix = $request->filled('note') ? ' Note: ' . $request->note : '';

            if ($locked->type === OfflineSyncReview::TYPE_STOCK_RETURN_EXCESS) {
                // Gaari par ab bhi mojood zyada stock warehouse le aayein
                $assignment = $locked->reference_type === StockAssignment::class
                    ? StockAssignment::with('items')->find($locked->reference_id)
                    : null;

                if ($assignment) {
                    $onVehicle = max(0.0, (float) (Stock::where('location_id', $assignment->to_location_id)
                        ->where('product_id', $locked->product_id)
                        ->value('quantity') ?? 0));
                    $moveQty = min((float) $locked->shortfall_qty, $onVehicle);

                    if ($moveQty > 0) {
                        $moved = Stock::move(
                            (int) $assignment->to_location_id,
                            (int) $assignment->from_location_id,
                            (int) $locked->product_id,
                            $moveQty
                        );

                        if ($moved > 0) {
                            $item = $assignment->items->firstWhere('product_id', $locked->product_id);
                            if ($item) {
                                $item->returned_quantity = (float) ($item->returned_quantity ?? 0) + $moved;
                                $item->save();
                            }

                            StockMovement::create([
                                'from_location_id' => $assignment->to_location_id,
                                'to_location_id'   => $assignment->from_location_id,
                                'product_id'       => $locked->product_id,
                                'quantity'         => $moved,
                                'type'             => 'return',
                                'reference_type'   => OfflineSyncReview::class,
                                'reference_id'     => $locked->id,
                                'created_by'       => auth()->id(),
                                'notes'            => 'Offline Review #' . $locked->id . ' Resolve — Assignment '
                                    . $assignment->assignment_no . ' ka zyada wapas aya stock warehouse laya gaya.' . $noteSuffix,
                            ]);
                        }
                    }
                }
            } elseif ($locked->type !== OfflineSyncReview::TYPE_ADJUSTMENT_SHORT) {
                // stock_short / assignment_short / return_excess:
                // shortfall quantity stock mein add karein (manual_in)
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

                $refLabel = $locked->referenceLabel() ?? ('#' . $locked->id);

                StockMovement::create([
                    'to_location_id' => $locked->location_id,
                    'product_id'     => $locked->product_id,
                    'quantity'       => (float) $locked->shortfall_qty,
                    'type'           => 'manual_in',
                    'reference_type' => OfflineSyncReview::class,
                    'reference_id'   => $locked->id,
                    'created_by'     => auth()->id(),
                    'notes'          => 'Offline Review #' . $locked->id . ' Resolve (' . $locked->typeLabel() . ') — '
                        . $refLabel . ' ka farq stock mein add kiya gaya.' . $noteSuffix,
                ]);
            }
            // adjustment_short: stock pehle hi 0 par floor hai — Resolve sirf
            // note ke sath band karta hai, stock change nahi hota.

            $locked->update([
                'status'      => OfflineSyncReview::STATUS_RESOLVED,
                'resolved_by' => auth()->id(),
                'resolved_at' => now(),
                'note'        => $request->filled('note') ? $request->note : $locked->note,
            ]);
        });

        return back()->with('success', 'Review resolve ho gaya — stock theek kar diya gaya hai.');
    }

    /**
     * Master conflict resolve: offline proposed values record par lagayein.
     * Record delete ho chuka ho ya unique rule toot raha ho to saaf error.
     */
    private function resolveMasterConflict(Request $request, OfflineSyncReview $review)
    {
        $payload = $review->conflictPayload();
        $entity  = $payload['entity'] ?? null;
        $fields  = [];

        foreach ($review->conflictFields() as $key => $info) {
            $fields[$key] = is_array($info) ? ($info['client'] ?? null) : null;
        }

        // Sirf conflict wale fields apply honge; baqi fields ke liye
        // current server values hi istemal honge (full-field apply).
        $service = app(MasterDataService::class);
        $modelClass = $entity ? $service->modelClass($entity) : null;
        if (!$modelClass || empty($fields)) {
            return back()->with('error', 'Is conflict ki tafseel mojood nahi — note likh kar Dismiss karein.');
        }

        try {
            DB::transaction(function () use ($request, $review, $service, $modelClass, $entity, $fields) {
                $locked = OfflineSyncReview::where('id', $review->id)->lockForUpdate()->firstOrFail();
                if (!$locked->isPending()) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'review' => 'Yeh review pehle hi band ho chuka hai.',
                    ]);
                }

                $model = $modelClass::where('id', $locked->reference_id)->lockForUpdate()->first();
                if (!$model) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'review' => 'Yeh record ab mojood nahi hai (delete ho chuka hai) — note likh kar Dismiss karein.',
                    ]);
                }

                $fullFields = array_merge($service->currentValues($entity, $model), $fields);
                $service->applyUpdate($entity, $model, $fullFields);

                $locked->update([
                    'status'      => OfflineSyncReview::STATUS_RESOLVED,
                    'resolved_by' => auth()->id(),
                    'resolved_at' => now(),
                    'note'        => $request->filled('note')
                        ? $request->note
                        : 'Offline wali tabdeeli laga di gayi.',
                ]);
            });
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first() ?? 'Conflict resolve nahi ho saka.');
        }

        return back()->with('success', 'Offline wali tabdeeli laga di gayi hai.');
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
