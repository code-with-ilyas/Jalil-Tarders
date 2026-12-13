<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Services\DailyReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DailyReportController extends Controller
{
    public function __construct(private readonly DailyReportService $dailyReportService)
    {
    }

    public function index(Request $request)
    {
        $payload = $this->resolveReportPayload($request);

        if ($request->ajax() || $request->wantsJson() || $request->has('ajax')) {
            return response()
                ->view('reports.daily.partials.content', $payload)
                ->header('Content-Type', 'text/html; charset=utf-8')
                ->header('Cache-Control', 'no-cache, no-store, must-revalidate');
        }

        return view('reports.daily.index', $payload);
    }

    public function print(Request $request)
    {
        $payload = $this->resolveReportPayload($request);

        return view('reports.daily.print', $payload);
    }

    public function pdf(Request $request)
    {
        $payload  = $this->resolveReportPayload($request);
        $filename = 'daily-operations-roznamcha-' . $payload['dateStr'] . '.pdf';

        $pdf = Pdf::loadView('reports.daily.print', array_merge($payload, ['isPdf' => true]))
            ->setPaper('a4', 'portrait');

        return $pdf->download($filename);
    }

    private function resolveReportPayload(Request $request): array
    {
        $tz   = config('app.timezone', 'Asia/Karachi') ?: 'Asia/Karachi';
        $user = auth()->user();

        // Parse target date safely (defaults to today in app timezone)
        $dateInput = $request->get('date');
        $preset    = $request->get('preset', 'today');

        if ($preset === 'yesterday' && !$request->filled('date')) {
            $date = Carbon::now($tz)->subDay()->startOfDay();
        } else {
            try {
                $date = $dateInput
                    ? Carbon::parse((string) $dateInput, $tz)->startOfDay()
                    : Carbon::now($tz)->startOfDay();
            } catch (\Throwable) {
                $date = Carbon::now($tz)->startOfDay();
            }
        }

        if ($date->isToday()) {
            $preset = 'today';
        } elseif ($date->isYesterday()) {
            $preset = 'yesterday';
        } else {
            $preset = 'custom';
        }

        // Branch filter for multi-branch tenants
        $branches = collect();
        $branchId = null;
        $branchLabel = 'All Branches';

        if ($user && $user->tenant && $user->tenant->isMultiBranch()) {
            $branches = $user->tenant->branches()
                ->where('is_active', true)
                ->orderByDesc('is_primary')
                ->orderBy('name')
                ->get();

            if ($request->filled('branch_id') && ctype_digit((string) $request->branch_id)) {
                $candidateId = (int) $request->branch_id;
                /** @var Branch|null $selected */
                $selected = $branches->firstWhere('id', $candidateId);
                if ($selected) {
                    $branchId    = $selected->id;
                    $branchLabel = $selected->name;
                }
            }
        }

        $data = $this->dailyReportService->build($date, $branchId);

        return array_merge($data, [
            'preset'      => $preset,
            'branches'    => $branches,
            'branchId'    => $branchId,
            'branchLabel' => $branchLabel,
            'isPdf'       => false,
        ]);
    }
}
