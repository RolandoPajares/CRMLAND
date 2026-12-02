<?php

namespace App\Support\Reports;

use App\Enums\ReportFormat;
use App\Enums\ReportType;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

trait ExportsModuleReports
{
    /**
     * Build a scoped report through the same hardened exporter used by Reports.
     * The caller must authorize access and query only records visible to the user.
     *
     * @param  list<list<string|int|float|null>>  $rows
     * @param  list<string>  $headings
     */
    protected function downloadModuleReport(
        ReportType $type,
        string $title,
        array $headings,
        array $rows,
        string $format = 'csv',
        ?string $from = null,
        ?string $to = null,
    ): StreamedResponse {
        $reportFormat = ReportFormat::tryFrom(strtolower(trim($format)));

        abort_if($reportFormat === null, 422, 'Formato de exportación no válido.');

        $user = Auth::user();
        $today = now()->toDateString();

        return app(ReportExporter::class)->download(new ReportDocument(
            type: $type,
            rows: $rows,
            from: $from ?? $today,
            to: $to ?? $today,
            scope: $user->role !== null ? $user->role->name : 'Usuario autorizado',
            author: $user->name,
            generatedAt: now()->toImmutable(),
            title: $title,
            headings: $headings,
            filenameStem: Str::slug($title),
        ), $reportFormat);
    }
}
