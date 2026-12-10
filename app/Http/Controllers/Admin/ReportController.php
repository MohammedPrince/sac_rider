<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\ReportService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Rider performance reports (every admin role may read them). */
class ReportController extends Controller
{
    public function __construct(protected ReportService $reportService)
    {
    }

    public function index(Request $request)
    {
        [$from, $to, $groupId] = $this->filters($request);
        $sort = in_array($request->query('sort'), ['rides', 'distance_km', 'moving_seconds', 'avg_power', 'best_20', 'consistency', 'plan_pct'], true)
            ? $request->query('sort') : 'distance_km';

        $report = $this->reportService->clubReport($from, $to, $groupId);
        $report['rows'] = $report['rows']->sortByDesc(fn($r) => $r[$sort] ?? -1)->values();

        return view('admin.reports.index', $report + [
            'from' => $from,
            'to' => $to,
            'groupId' => $groupId,
            'groups' => $this->reportService->groupOptions(),
            'sort' => $sort,
        ]);
    }

    public function rider(Request $request, int $id)
    {
        [$from, $to] = $this->filters($request);

        return view('admin.reports.rider', $this->reportService->riderReport($id, $from, $to) + [
            'from' => $from,
            'to' => $to,
        ]);
    }

    /** The club table as a CSV file (opens in Excel; UTF-8 with BOM so Arabic names show). */
    public function export(Request $request): StreamedResponse
    {
        [$from, $to, $groupId] = $this->filters($request);
        $rows = $this->reportService->csvRows($from, $to, $groupId);
        $name = 'sac-riders-' . $from->format('Ymd') . '-' . $to->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filters(Request $request): array
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'group_id' => ['nullable', 'integer'],
        ]);
        [$from, $to] = $this->reportService->period($request->query('from'), $request->query('to'));

        return [$from, $to, $request->integer('group_id') ?: null];
    }
}
