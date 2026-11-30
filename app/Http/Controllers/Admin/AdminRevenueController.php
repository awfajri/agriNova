<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\RevenueChartSvg;
use App\Services\RevenueReportService;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminRevenueController extends Controller
{
    public function data(Request $request, RevenueReportService $reports): JsonResponse
    {
        $validated = $request->validate([
            'period' => ['required', 'in:daily,weekly,monthly'],
        ]);
        $report = $reports->report($validated['period']);

        return response()->json([
            'period' => $report['period'],
            'periodLabel' => $report['periodLabel'],
            'total' => $report['total'],
            'transactionCount' => $report['transactionCount'],
            'points' => $report['points'],
        ]);
    }

    public function export(Request $request, RevenueReportService $reports): Response
    {
        $validated = $request->validate([
            'period' => ['required', 'in:daily,weekly,monthly'],
        ]);
        $report = $reports->report($validated['period']);
        $report['chartSvg'] = RevenueChartSvg::render($report['points']);
        $report['generatedAt'] = now('Asia/Jakarta');

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $pdf = new Dompdf($options);
        $pdf->loadHtml(view('admin.revenue-report', compact('report'))->render(), 'UTF-8');
        $pdf->setPaper('A4', 'portrait');
        $pdf->render();

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="laporan-pemasukan-' . $report['period'] . '-' . now('Asia/Jakarta')->format('Ymd-His') . '.pdf"',
        ]);
    }
}
