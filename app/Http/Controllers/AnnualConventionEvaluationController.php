<?php

namespace App\Http\Controllers;

use App\Models\MasterList;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;
use Throwable;

class AnnualConventionEvaluationController extends Controller
{
    public function show(): View
    {
        return view('pages.CME.evaluation');
    }

    public function check(Request $request): View
    {
        $validated = $request->validate([
            'psa_id' => ['required', 'string', 'max:100'],
        ]);

        $psaId = trim($validated['psa_id']);
        $masterListRecord = MasterList::query()
            ->whereRaw('LOWER(TRIM(psa_id)) = ?', [mb_strtolower($psaId)])
            ->first();

        if (! $masterListRecord) {
            return view('pages.CME.evaluation', [
                'status' => 'not-registered',
                'psaId' => $psaId,
            ]);
        }

        $responsesUrl = config('convention.evaluation_responses_csv_url');
        $formUrl = config('convention.evaluation_form_url');

        if (! filled($responsesUrl) || ! filled($formUrl)) {
            return view('pages.CME.evaluation', [
                'status' => 'not-configured',
                'psaId' => $psaId,
                'masterListRecord' => $masterListRecord,
            ]);
        }

        try {
            $alreadyCompleted = $this->hasCompletedEvaluation($responsesUrl, $masterListRecord->psa_id);
        } catch (Throwable $exception) {
            report($exception);

            return view('pages.CME.evaluation', [
                'status' => 'unavailable',
                'psaId' => $psaId,
                'masterListRecord' => $masterListRecord,
            ]);
        }

        return view('pages.CME.evaluation', [
            'status' => $alreadyCompleted ? 'completed' : 'eligible',
            'psaId' => $psaId,
            'masterListRecord' => $masterListRecord,
            'formUrl' => $formUrl,
        ]);
    }

    public function certificate(Request $request)
    {
        $validated = $request->validate(['psa_id' => ['required', 'string', 'max:100']]);
        $record = MasterList::query()
            ->whereRaw('LOWER(TRIM(psa_id)) = ?', [mb_strtolower(trim($validated['psa_id']))])
            ->firstOrFail();

        $responsesUrl = config('convention.evaluation_responses_csv_url');
        abort_unless(filled($responsesUrl), 503, 'Evaluation verification is not configured.');

        try {
            $completed = $this->hasCompletedEvaluation($responsesUrl, $record->psa_id);
        } catch (Throwable $exception) {
            report($exception);
            abort(503, 'Evaluation verification is unavailable.');
        }

        abort_unless($completed, 403, 'The evaluation must be completed before downloading a certificate.');

        $name = implode(' ', array_filter(
            [$record->first_name, $record->middle_name, $record->last_name],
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

        $filenameId = preg_replace('/[\\\\\/:*?"<>|\x00-\x1F]/u', '-', trim($record->psa_id));
        $filenameName = preg_replace('/[\\\\\/:*?"<>|\x00-\x1F]/u', '-', $name);

        return $pdf->download($filenameId . ' - ' . $filenameName . ' - Annual Convention 2026 Certification.pdf')
            ->header('Cache-Control', 'private, no-store');
    }

    private function hasCompletedEvaluation(string $responsesUrl, string $psaId): bool
    {
        $response = Http::accept('text/csv')->timeout(10)->get($responsesUrl);

        if (! $response->successful()) {
            throw new \RuntimeException('Evaluation response sheet request failed.');
        }

        return $this->responseSheetContains($response->body(), $psaId);
    }


    private function responseSheetContains(string $csv, string $psaId): bool
    {
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $csv);
        rewind($stream);

        try {
            $headers = fgetcsv($stream);

            if ($headers === false) {
                throw new \RuntimeException('Evaluation response sheet is empty.');
            }

            $psaIdColumn = null;
            foreach ($headers as $index => $header) {
                $normalizedHeader = preg_replace('/[^a-z0-9]/', '', mb_strtolower((string) $header));

                if (in_array($normalizedHeader, ['psaid', 'psaidno', 'psaidnumber', 'psamemberid', 'psamemberidnumber'], true)) {
                    $psaIdColumn = $index;
                    break;
                }
            }

            if ($psaIdColumn === null) {
                throw new \RuntimeException('Evaluation response sheet has no PSA ID column.');
            }

            while (($row = fgetcsv($stream)) !== false) {
                if (isset($row[$psaIdColumn]) && mb_strtolower(trim($row[$psaIdColumn])) === mb_strtolower($psaId)) {
                    return true;
                }
            }

            return false;
        } finally {
            fclose($stream);
        }
    }
}
