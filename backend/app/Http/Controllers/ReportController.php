<?php

namespace App\Http\Controllers;

use App\Models\WasteLog;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ReportController extends Controller
{
    public function exportPdf(Request $request): Response
    {
        $startDate = $request->query('start_date') ?: now()->subDays(30)->toDateString();
        $endDate = $request->query('end_date') ?: now()->toDateString();
        $category = $request->query('category');
        $binId = $request->query('bin_id');

        $query = WasteLog::with('bin')
            ->whereBetween('sorted_at', ["{$startDate} 00:00:00", "{$endDate} 23:59:59"])
            ->latest('sorted_at');

        if ($category && in_array($category, ['organik', 'anorganik', 'residu'])) {
            $query->where('category', $category);
        }

        if ($binId) {
            $query->where('waste_bin_id', $binId);
        }

        $logs = $query->get();

        $totalLogs = $logs->count();
        $organikCount = $logs->where('category', 'organik')->count();
        $anorganikCount = $logs->where('category', 'anorganik')->count();
        $residuCount = $logs->where('category', 'residu')->count();
        $printedAt = now()->format('d M Y, H:i:s');

        $html = view('reports.waste_pdf', compact(
            'logs',
            'startDate',
            'endDate',
            'totalLogs',
            'organikCount',
            'anorganikCount',
            'residuCount',
            'printedAt'
        ))->render();

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $fileName = "laporan-pemilahan-sampah-{$startDate}-sd-{$endDate}.pdf";

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }
}
