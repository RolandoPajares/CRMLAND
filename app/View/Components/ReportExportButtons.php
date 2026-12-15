<?php

namespace App\View\Components;

use App\Enums\ReportType;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

final class ReportExportButtons extends Component
{
    public function __construct(public ReportType $report) {}

    public function render(): View
    {
        return view('components.report-export-buttons');
    }
}
