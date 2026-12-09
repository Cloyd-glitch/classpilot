<?php

namespace App\Services\Reports;

use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\File;

class ReportPdfRenderer
{
    /**
     * Render a Blade view to PDF bytes. Remote resources and embedded PHP stay disabled.
     *
     * @param  array<string, mixed>  $data
     */
    public function render(string $view, array $data): string
    {
        $workingDirectory = storage_path('framework/cache/dompdf');
        File::ensureDirectoryExists($workingDirectory);

        $options = new Options;
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setIsJavascriptEnabled(false);
        $options->setDefaultFont('DejaVu Sans');
        $options->setChroot($workingDirectory);
        $options->setFontDir($workingDirectory);
        $options->setFontCache($workingDirectory);
        $options->setTempDir($workingDirectory);

        $dompdf = new Dompdf($options);
        $dompdf->setPaper('A4');
        $dompdf->loadHtml(view($view, $data)->render(), 'UTF-8');
        $dompdf->render();

        return (string) $dompdf->output();
    }
}
