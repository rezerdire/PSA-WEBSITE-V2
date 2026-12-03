<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Schema::create('master_lists', function ($table) {
        $table->id();
        $table->string('psa_id', 100);
        $table->string('record_type', 20);
        $table->string('first_name');
        $table->string('last_name');
        $table->string('middle_name')->nullable();
        $table->string('payment_ref_no')->nullable();
        $table->timestamps();
    });

    config([
        'convention.evaluation_form_url' => 'https://forms.google.test/evaluation',
        'convention.evaluation_responses_csv_url' => 'https://sheets.google.test/responses.csv',
    ]);
});

afterEach(function () {
    Schema::dropIfExists('master_lists');
});

function createMasterListRecord(string $psaId, string $recordType = 'member'): void
{
    DB::table('master_lists')->insert([
        'psa_id' => $psaId,
        'record_type' => $recordType,
        'first_name' => 'Test',
        'middle_name' => 'M.',
        'last_name' => 'Person',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

test('PSA IDs absent from the master list cannot access the evaluation link', function () {
    Http::fake();

    $this->post(route('annual-convention-evaluation.check'), ['psa_id' => 'PSA-404'])
        ->assertOk()
        ->assertSee('We could not find this PSA ID in our system')
        ->assertDontSee('Open Evaluation Form');

    Http::assertNothingSent();
});

test('a master-list PSA ID gets a configuration message when Google URLs are missing', function () {
    createMasterListRecord('PSA-123');
    config([
        'convention.evaluation_form_url' => null,
        'convention.evaluation_responses_csv_url' => null,
    ]);
    Http::fake();

    $this->post(route('annual-convention-evaluation.check'), ['psa_id' => 'PSA-123'])
        ->assertOk()
        ->assertSee('Your PSA ID is verified, but the evaluation form is not configured yet')
        ->assertSee('Test M. Person')
        ->assertDontSee('Open Evaluation Form');

    Http::assertNothingSent();
});

test('nonmember master-list IDs get the evaluation link when absent from the response sheet', function () {
    createMasterListRecord('PSA-123', 'nonmember');
    Http::fake([
        'sheets.google.test/*' => Http::response("Timestamp,PSA ID No. \n2026-11-13,PSA-OTHER\n", 200),
    ]);

    $this->post(route('annual-convention-evaluation.check'), ['psa_id' => ' psa-123 '])
        ->assertOk()
        ->assertSee('Your PSA ID is verified, and no evaluation response was found')
        ->assertSee('Test M. Person')
        ->assertSee('https://forms.google.test/evaluation')
        ->assertSee('Open Evaluation Form')
        ->assertDontSee('Download Certificate of Attendance');
});

test('a matching PSA ID shows the certificate download', function () {
    createMasterListRecord('PSA-123');
    Http::fake([
        'sheets.google.test/*' => Http::response("Timestamp,PSA ID No. \n2026-11-13,PSA-123\n", 200),
    ]);

    $this->post(route('annual-convention-evaluation.check'), ['psa_id' => 'PSA-123'])
        ->assertOk()
        ->assertSee('already completed the Annual Convention evaluation')
        ->assertSee('Test M. Person')
        ->assertDontSee('Open Evaluation Form')
        ->assertSee('Download Certificate of Attendance')
        ->assertSee(route('annual-convention-evaluation.certificate'));
});

test('opening the certificate link redirects to PSA ID verification', function () {
    $this->get(route('annual-convention-evaluation.certificate'))
        ->assertRedirect(route('annual-convention-evaluation'));

    $this->followingRedirects()
        ->get(route('annual-convention-evaluation.certificate'))
        ->assertOk()
        ->assertSee('Check your PSA ID');
});

test('certificate download requires a completed evaluation and a master list record', function () {
    createMasterListRecord('PSA-123');
    Http::fake([
        'sheets.google.test/*' => Http::response("Timestamp,PSA ID No.\n2026-11-13,PSA-OTHER\n", 200),
    ]);

    $this->post(route('annual-convention-evaluation.certificate'), ['psa_id' => 'PSA-123'])->assertForbidden();
    $this->post(route('annual-convention-evaluation.certificate'), ['psa_id' => 'UNKNOWN'])->assertNotFound();
});

test('completed attendees can download a personalized PDF', function () {
    createMasterListRecord('PSA-123');
    DB::table('master_lists')->where('psa_id', 'PSA-123')->update(['middle_name' => 'Manuel', 'payment_ref_no' => 'G260000456']);
    Http::fake([
        'sheets.google.test/*' => Http::response("Timestamp,PSA ID No.\n2026-11-13,PSA-123\n", 200),
    ]);

    $response = $this->post(route('annual-convention-evaluation.certificate'), ['psa_id' => 'PSA-123']);
    $response->assertOk()->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('Content-Disposition', 'attachment; filename="PSA-123 - Test M. Person, MD - Annual Convention 2026 Certification.pdf"');
    expect($response->getContent())->toStartWith('%PDF-');
});

test('certificate downloads when the font cache directory does not exist', function () {
    createMasterListRecord('PSA-123');
    DB::table('master_lists')->where('psa_id', 'PSA-123')->update(['middle_name' => null]);
    Http::fake([
        'sheets.google.test/*' => Http::response("PSA ID\nPSA-123\n", 200),
    ]);

    $originalStorage = storage_path();
    $temporaryStorage = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'psa-certificate-' . bin2hex(random_bytes(8));
    $this->app->useStoragePath($temporaryStorage);

    try {
        $this->post(route('annual-convention-evaluation.certificate'), ['psa_id' => 'PSA-123'])
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'attachment; filename="PSA-123 - Test Person, MD - Annual Convention 2026 Certification.pdf"');
    } finally {
        $this->app->useStoragePath($originalStorage);
        \Illuminate\Support\Facades\File::deleteDirectory($temporaryStorage);
    }
});

test('the evaluation link stays hidden when the response sheet cannot be checked', function () {
    createMasterListRecord('PSA-123');
    Http::fake([
        'sheets.google.test/*' => Http::response('unavailable', 503),
    ]);

    $this->post(route('annual-convention-evaluation.check'), ['psa_id' => 'PSA-123'])
        ->assertOk()
        ->assertSee('could not verify the evaluation response sheet')
        ->assertSee('Test M. Person')
        ->assertDontSee('Open Evaluation Form')
        ->assertDontSee('Download Certificate of Attendance');
});
