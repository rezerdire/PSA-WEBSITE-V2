@extends('layouts.app')

@section('title', 'Annual Convention Evaluation Form')

@section('content')
    <x-about-us-header
        title="Annual Convention Evaluation"
        description="Verify your PSA ID before opening the evaluation form."
    />

    <main class="min-h-[60vh] bg-slate-50 px-4 py-12 sm:px-6">
        <section class="mx-auto max-w-xl rounded-xl border border-slate-200 bg-white p-6 shadow-md sm:p-8">
            @if (($status ?? null) === 'eligible')
                <div class="mb-6 rounded-xl border-2 border-emerald-300 bg-emerald-50 p-4 text-center">
                    <p class="mb-3 font-semibold text-emerald-900">Your evaluation form is ready.</p>
                    <a id="open-evaluation-form" data-psa-id="{{ $psaId }}" href="{{ $formUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex w-full items-center justify-center rounded-lg bg-emerald-700 px-6 py-4 text-lg font-bold text-white shadow-lg transition hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:ring-offset-2">
                        Open Evaluation Form &rarr;
                    </a>
                </div>
            @endif

            <h2 class="mb-2 text-xl font-semibold text-[#000066]">Check your PSA ID</h2>
            <p class="mb-6 text-sm leading-relaxed text-slate-600">
                Enter the PSA ID used for the Annual Convention 2026. We will check our system and the evaluation response sheet before showing the form link.
            </p>

            <form id="evaluation-check-form" method="POST" action="{{ route('annual-convention-evaluation.check') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="psa_id" class="mb-1 block text-sm font-medium text-slate-700">PSA ID</label>
                    <input
                        id="psa_id"
                        name="psa_id"
                        type="text"
                        value="{{ old('psa_id', $psaId ?? '') }}"
                        maxlength="100"
                        required
                        autocomplete="off"
                        class="w-full rounded-lg border border-slate-300 px-4 py-3 text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-200"
                    >
                    @error('psa_id')
                        <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit" class="w-full rounded-lg bg-[#000066] px-5 py-3 font-semibold text-white transition hover:bg-blue-900 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2">
                    Verify PSA ID
                </button>
            </form>

            @if (isset($masterListRecord))
                <div class="mt-6 rounded-lg border border-blue-200 bg-blue-50 p-4 text-blue-950">
                    <p class="text-sm font-medium">Name</p>
                    <p class="mt-1 text-lg font-bold">{{ implode(' ', array_filter([$masterListRecord->first_name, $masterListRecord->middle_name, $masterListRecord->last_name], fn ($part) => filled($part))) }}</p>
                </div>
            @endif

            @if (($status ?? null) === 'not-registered')
                <p role="status" class="mt-6 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                    We could not find this PSA ID in our system. Check the ID or contact the psainc_sec@yahoo.com.
                </p>
            @elseif (($status ?? null) === 'completed')
                <div role="status" class="mt-6 rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
                    You have already completed the Annual Convention evaluation for this PSA ID. Thank you for participating.
                </div>
                <form id="certificate-download-form" method="POST" action="{{ route('annual-convention-evaluation.certificate') }}" class="mt-5">
                    @csrf
                    <input type="hidden" name="psa_id" value="{{ $psaId }}">
                    <button type="submit" class="flex w-full items-center justify-center gap-3 rounded-lg bg-red-700 px-5 py-4 text-left font-bold text-white shadow-md transition hover:bg-red-800 focus:outline-none focus:ring-2 focus:ring-red-600 focus:ring-offset-2">
                        <svg aria-hidden="true" class="h-9 w-9 shrink-0" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M7 3h14l8 8v22H7V3Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                            <path d="M21 3v8h8" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                            <text x="18" y="25" text-anchor="middle" fill="currentColor" font-size="9" font-weight="bold">PDF</text>
                        </svg>
                        <span>Download Certificate of Attendance <span class="block text-sm font-normal text-red-100">PDF certificate</span></span>
                    </button>
                </form>
                <p id="certificate-download-error" role="alert" hidden class="mt-4 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700"></p>
                <dialog id="certificate-download-dialog" aria-labelledby="certificate-download-title" aria-describedby="certificate-download-description"
                    class="m-auto w-[calc(100%-2rem)] max-w-sm rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-xl backdrop:bg-slate-900/50">
                    <div role="status" aria-live="polite">
                        <div aria-hidden="true" class="mx-auto h-10 w-10 animate-spin rounded-full border-4 border-blue-100 border-t-blue-600 motion-reduce:animate-none"></div>
                        <h2 id="certificate-download-title" class="mt-4 text-lg font-semibold text-slate-900">Preparing your certificate</h2>
                        <p id="certificate-download-description" class="mt-2 text-sm text-slate-600">Please wait while your PDF is generated and downloaded.</p>
                    </div>
                    <button id="certificate-download-cancel" type="button" class="mt-5 rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 ">Cancel</button>
                </dialog>
            @elseif (($status ?? null) === 'eligible')
                <div role="status" class="mt-6 rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
                    Your PSA ID is verified, and no evaluation response was found.
                </div>

            @elseif (($status ?? null) === 'not-configured')
                <p role="status" class="mt-6 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                    Your PSA ID is verified, but the evaluation form is not configured yet. Please contact the convention organizers.
                </p>
            @elseif (($status ?? null) === 'unavailable')
                <p role="status" class="mt-6 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                    We could not verify the evaluation response sheet right now. The form link is hidden until verification is available; please try again later.
                </p>
            @endif
        </section>
    </main>
    <script>
        (() => {
            const storageKey = 'annual-convention-evaluation-return-id';
            const link = document.getElementById('open-evaluation-form');
            const form = document.getElementById('evaluation-check-form');
            const input = document.getElementById('psa_id');
            const certificateForm = document.getElementById('certificate-download-form');
            const downloadDialog = document.getElementById('certificate-download-dialog');
            const downloadError = document.getElementById('certificate-download-error');
            const cancelDownload = document.getElementById('certificate-download-cancel');
            let downloadController;

            cancelDownload?.addEventListener('click', () => downloadController?.abort());
            downloadDialog?.addEventListener('cancel', (event) => {
                event.preventDefault();
                downloadController?.abort();
            });

            certificateForm?.addEventListener('submit', async (event) => {
                event.preventDefault();
                if (downloadController) return;

                const button = certificateForm.querySelector('button[type="submit"]');
                downloadController = new AbortController();
                button.disabled = true;
                downloadError.hidden = true;
                downloadDialog.showModal();

                try {
                    const response = await fetch(certificateForm.action, {
                        method: 'POST',
                        body: new FormData(certificateForm),
                        headers: { 'Accept': 'application/pdf' },
                        signal: downloadController.signal,
                    });

                    if (!response.ok || !response.headers.get('Content-Type')?.toLowerCase().startsWith('application/pdf')) {
                        throw new Error('Certificate download failed');
                    }

                    const disposition = response.headers.get('Content-Disposition') || '';
                    const encodedName = disposition.match(/filename\*=utf-8''([^;]+)/i);
                    const quotedName = disposition.match(/filename="((?:\\.|[^"])*)"/i);
                    const plainName = disposition.match(/filename=([^;]+)/i);
                    const filename = encodedName
                        ? decodeURIComponent(encodedName[1])
                        : quotedName ? quotedName[1].replace(/\\(.)/g, '$1')
                            : plainName ? plainName[1].trim() : 'certificate.pdf';
                    const url = URL.createObjectURL(await response.blob());
                    const link = document.createElement('a');
                    link.href = url;
                    link.download = filename;
                    link.click();
                    setTimeout(() => URL.revokeObjectURL(url), 60000);
                } catch (error) {
                    if (error.name !== 'AbortError') {
                        downloadError.textContent = 'The certificate could not be downloaded. Please try again later.';
                        downloadError.hidden = false;
                    }
                } finally {
                    downloadController = null;
                    downloadDialog.close();
                    button.disabled = false;
                    button.focus();
                }
            });

            link?.addEventListener('click', () => {
                try {
                    localStorage.setItem(storageKey, link.dataset.psaId);
                } catch (error) {
                    // Verification remains available manually when browser storage is blocked.
                }
            });

            @if (! isset($status) && ! $errors->any())
                try {
                    const savedId = localStorage.getItem(storageKey);
                    if (savedId) {
                        localStorage.removeItem(storageKey);
                        input.value = savedId;
                        form.requestSubmit();
                    }
                } catch (error) {
                    // The user can enter their PSA ID manually.
                }
            @endif
        })();
    </script>
@endsection
