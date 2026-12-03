<?php

namespace App\Http\Controllers;

use App\Models\MasterList;
use App\Services\AnnualConventionCertificate;
use Illuminate\Http\Request;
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

    public function certificate(Request $request, AnnualConventionCertificate $certificate)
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

        $response = $certificate->download($record);

        if ($request->input('preview') === '1') {
            $response->headers->set('Content-Disposition', preg_replace('/^attachment(?=;|$)/i', 'inline', $response->headers->get('Content-Disposition')));
        }

        return $response;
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
