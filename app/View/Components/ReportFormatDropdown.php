<?php

namespace App\View\Components;

use App\Enums\ReportFormat;
use App\Enums\ReportType;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

final class ReportFormatDropdown extends Component
{
    /** @var array<string, string> */
    public array $calls = [];

    public function __construct(
        public string $method,
        public ?ReportType $report = null,
        public string $label = 'Exportar',
    ) {
        foreach (ReportFormat::cases() as $format) {
            $arguments = $report === null
                ? [$format->value]
                : [$report->value, $format->value];

            $this->calls[$format->value] = $method."('".implode("', '", $arguments)."')";
        }
    }

    public function render(): View
    {
        return view('components.report-format-dropdown');
    }
}
