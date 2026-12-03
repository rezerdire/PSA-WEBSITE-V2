@extends('layouts.app')

@section('title', 'Annual Convention Evaluation Form')

@section('content')
    <x-about-us-header
        title="Annual Convention Evaluation"
        description="Verify your PSA ID before opening the evaluation form."
    />

    <main class="min-h-[60vh] bg-slate-50 px-4 py-12 sm:px-6">
        <section class="mx-auto max-w-xl rounded-xl border border-slate-200 bg-white p-6 shadow-md sm:p-8">
            <div id="in-app-browser-notice" hidden role="status" class="mb-6 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm leading-relaxed text-amber-900">
                You may be using an in-app browser. If the certificate preview or download does not work, tap the menu (⋯), choose <strong>Open in browser</strong>, and enter your PSA ID again in Chrome or Safari.
                <div id="iphone-browser-help" hidden class="mt-4">
                    <label for="evaluation-page-link" class="block font-semibold">Or copy this link and paste it into Safari:</label>
                    <input id="evaluation-page-link" type="text" readonly value="{{ route('annual-convention-evaluation') }}"
                        class="mt-2 w-full rounded-lg border border-amber-200 bg-white px-3 py-2 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600">
                    <button id="copy-evaluation-link" type="button" class="mt-2 rounded-lg border border-amber-300 bg-white px-4 py-2 font-semibold text-amber-900 hover:bg-amber-100 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2">Copy link</button>
                    <p id="copy-evaluation-status" class="mt-2" aria-live="polite"></p>
                </div>
            </div>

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
                <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-lg bg-[#000066] px-5 py-3 font-semibold text-white transition hover:bg-blue-900 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2 disabled:cursor-wait disabled:opacity-75">
                    <svg id="evaluation-check-spinner" hidden aria-hidden="true" class="h-5 w-5 animate-spin motion-reduce:animate-none" viewBox="0 0 24 24" fill="none">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.4 0 0 5.4 0 12h4Z"></path>
                    </svg>
                    <span id="evaluation-check-label" role="status" aria-live="polite">Verify PSA ID</span>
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
                <form method="POST" action="{{ route('annual-convention-evaluation.certificate') }}" target="_blank" class="mt-5">
                    @csrf
                    <input type="hidden" name="psa_id" value="{{ $psaId }}">
                    <input type="hidden" name="preview" value="1">
                    <button type="submit" class="w-full rounded-lg border border-blue-600 bg-white px-5 py-3 font-semibold text-blue-700 transition hover:bg-blue-50 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2">
                        Preview Certificate (opens a new tab)
                    </button>
                </form>
                <form id="certificate-download-form" method="POST" action="{{ route('annual-convention-evaluation.certificate') }}" class="mt-3">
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
                <dialog id="certificate-download-dialog" aria-labelledby="certificate-download-title" aria-describedby="certificate-download-description"
                    class="m-auto w-[calc(100%-2rem)] max-w-sm rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-xl backdrop:bg-slate-900/50">
                    <div role="status" aria-live="polite">
                        <div aria-hidden="true" class="mx-auto h-10 w-10 animate-spin rounded-full border-4 border-blue-100 border-t-blue-600 motion-reduce:animate-none"></div>
                        <h2 id="certificate-download-title" class="mt-4 text-lg font-semibold text-slate-900">Preparing your certificate</h2>
                        <p id="certificate-download-description" class="mt-2 text-sm text-slate-600">Your browser is preparing the PDF. You can close this message once the download starts.</p>
                    </div>
                    <button id="certificate-download-close" type="button" class="mt-5 rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2">Close</button>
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
            if (/FBAN|FBAV|FB_IAB|MessengerFor|Instagram/i.test(navigator.userAgent)) {
                document.getElementById('in-app-browser-notice').hidden = false;
                if (/iPhone|iPad|iPod/i.test(navigator.userAgent)) {
                    document.getElementById('iphone-browser-help').hidden = false;
                }
            }

            document.getElementById('copy-evaluation-link').addEventListener('click', async () => {
                const link = document.getElementById('evaluation-page-link');
                const status = document.getElementById('copy-evaluation-status');

                try {
                    await navigator.clipboard.writeText(link.value);
                    status.textContent = 'Link copied. Open Safari and paste it into the address bar.';
                } catch (error) {
                    link.focus();
                    link.select();
                    status.textContent = 'Press and hold the selected link to copy it, then paste it into Safari.';
                }
            });

            const storageKey = 'annual-convention-evaluation-return-id';
            const link = document.getElementById('open-evaluation-form');
            const form = document.getElementById('evaluation-check-form');
            const input = document.getElementById('psa_id');
            const certificateForm = document.getElementById('certificate-download-form');
            const downloadDialog = document.getElementById('certificate-download-dialog');
            const closeDownload = document.getElementById('certificate-download-close');
            const checkButton = form.querySelector('button[type="submit"]');
            const checkSpinner = document.getElementById('evaluation-check-spinner');
            const checkLabel = document.getElementById('evaluation-check-label');

            form.addEventListener('submit', (event) => {
                if (checkButton.disabled) {
                    event.preventDefault();
                    return;
                }
                checkButton.disabled = true;
                checkSpinner.removeAttribute('hidden');
                checkLabel.textContent = 'Checking PSA ID…';
            });

            window.addEventListener('pageshow', (event) => {
                if (event.persisted) {
                    checkButton.disabled = false;
                    checkSpinner.setAttribute('hidden', '');
                    checkLabel.textContent = 'Verify PSA ID';
                }
            });

            certificateForm?.addEventListener('submit', () => {
                if (typeof downloadDialog?.showModal === 'function' && !downloadDialog.open) {
                    downloadDialog.showModal();
                }
            });
            closeDownload?.addEventListener('click', () => downloadDialog.close());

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
