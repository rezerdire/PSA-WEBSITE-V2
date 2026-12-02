<?php

namespace App\Services;

use App\Models\MasterList;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;

class AnnualConventionCertificate
{
    public function download(MasterList $record): Response
    {
        $middleName = trim((string) $record->middle_name);
        $middleInitial = $middleName !== '' ? mb_strtoupper(mb_substr($middleName, 0, 1)) . '.' : null;
        $name = implode(' ', array_filter(
            [$record->first_name, $middleInitial, $record->last_name],
            fn ($part) => filled($part)
        )) . ', MD';
        $reference = filled($record->payment_ref_no) ? $record->payment_ref_no : 'N/A';

        $fontCache = storage_path('framework/cache');
        File::ensureDirectoryExists($fontCache);

        $pdf = Pdf::loadView('pdf.annual-certificate', [
            'template' => base64_encode(file_get_contents(resource_path('certificates/annual_cert_blank.png'))),
            'fontPath' => str_replace('\\', '/', resource_path('fonts/Roboto-Regular.ttf')),
        ])->setPaper([0, 0, 618, 799.6])
            ->setOption(['fontDir' => $fontCache, 'fontCache' => $fontCache]);
        $pdf->render();
        $dompdf = $pdf->getDomPDF();
        $canvas = $dompdf->getCanvas();
        $metrics = $dompdf->getFontMetrics();
        $font = $metrics->getFont('Roboto', 'normal');
        $fontSize = 27.1;
        $nameWidth = $metrics->getTextWidth($name, $font, $fontSize);
        if ($nameWidth > 540) {
            $fontSize *= 540 / $nameWidth;
        }
        $canvas->text((618 - $metrics->getTextWidth($name, $font, $fontSize)) / 2, 268, $name, $font, $fontSize);
        $referenceFont = $metrics->getFont('DejaVu Sans', 'bold');
        $referenceSize = 9;
        $referenceWidth = $metrics->getTextWidth($reference, $referenceFont, $referenceSize);
        if ($referenceWidth > 150) {
            $referenceSize *= 150 / $referenceWidth;
        }
        $canvas->text(350, 746, $reference, $referenceFont, $referenceSize);

        $filenameId = preg_replace('/[\\\\\/:*?"<>|\x00-\x1F]/u', '-', trim((string) $record->psa_id));
        $filenameName = preg_replace('/[\\\\\/:*?"<>|\x00-\x1F]/u', '-', $name);
        $prefix = $filenameId !== '' ? $filenameId . ' - ' : '';

        return $pdf->download($prefix . $filenameName . ' - Annual Convention 2026 Certification.pdf')
            ->header('Cache-Control', 'private, no-store');
    }
}
