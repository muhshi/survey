<?php

use App\Enums\SurveyMode;
use App\Exports\JawabanRespondenExport;
use App\Filament\Resources\JawabanResponden\Pages\ListJawabanResponden;
use App\Filament\Resources\Survey\Pages\ViewSubmissions;
use App\Models\JawabanResponden;
use App\Models\Survey;
use App\Models\User;
use Database\Seeders\BukuTamuSurveySeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

const SAMPLE_SIGNATURE_PNG = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

test('buku tamu seeder creates active public multi-mode survey with signaturepad schema', function () {
    $this->seed(BukuTamuSurveySeeder::class);

    $survey = Survey::where('slug', 'buku-tamu')->first();

    expect($survey)->not->toBeNull()
        ->and($survey->mode)->toBe(SurveyMode::Multi)
        ->and($survey->access_level)->toBe('public')
        ->and($survey->is_active)->toBeTrue()
        ->and($survey->is_quiz)->toBeFalse();

    $parsed = $survey->getParsedSchema();

    expect($parsed['fields'])->toHaveKeys(['nama', 'instansi', 'keperluan', 'ttd'])
        ->and($parsed['types']['ttd'] ?? null)->toBe('signaturepad');
});

test('public guest can view and submit multiple guestbook entries with signature', function () {
    $this->seed(BukuTamuSurveySeeder::class);
    $survey = Survey::where('slug', 'buku-tamu')->firstOrFail();

    $this->get(route('survey.show', $survey))
        ->assertSuccessful()
        ->assertSee('Buku Tamu Digital BPS Kabupaten Demak')
        ->assertSee('signaturepad');

    $this->postJson(route('survey.submit', $survey), [
        'payload' => [
            'nama' => 'Siti Aminah',
            'instansi' => 'Dinas Kominfo Kab. Demak',
            'keperluan' => 'Koordinasi data statistik sektoral',
            'ttd' => SAMPLE_SIGNATURE_PNG,
        ],
    ])
        ->assertSuccessful()
        ->assertJsonPath('success', true);

    $this->postJson(route('survey.submit', $survey), [
        'payload' => [
            'nama' => 'Ahmad Fauzi',
            'instansi' => 'Universitas Diponegoro',
            'keperluan' => 'Permintaan data penelitian',
            'ttd' => SAMPLE_SIGNATURE_PNG,
        ],
    ])
        ->assertSuccessful()
        ->assertJsonPath('success', true);

    expect(JawabanResponden::where('survey_id', $survey->id)->count())->toBe(2);
});

test('logged-in user is not auto-prefilled on public multi-mode survey runner', function () {
    $this->seed(BukuTamuSurveySeeder::class);
    $survey = Survey::where('slug', 'buku-tamu')->firstOrFail();
    $operator = User::factory()->create(['name' => 'Operator Resepsionis']);

    $response = $this->actingAs($operator)->get(route('survey.show', $survey));

    $response->assertSuccessful()
        ->assertDontSee('"nama": "Operator Resepsionis"', false);
});

test('image data uri validator accepts valid base64 images and rejects unsafe strings', function () {
    expect(Survey::isImageDataUri(SAMPLE_SIGNATURE_PNG))->toBeTrue()
        ->and(Survey::isImageDataUri('data:image/jpeg;base64,/9j/4AAQSkZJRg=='))->toBeTrue()
        ->and(Survey::isImageDataUri('javascript:alert(1)'))->toBeFalse()
        ->and(Survey::isImageDataUri('data:text/html;base64,PHNjcmlwdD4='))->toBeFalse()
        ->and(Survey::isImageDataUri('Teks Biasa'))->toBeFalse()
        ->and(Survey::isImageDataUri(null))->toBeFalse();
});

test('print recap requires authentication and authorization', function () {
    $this->seed(BukuTamuSurveySeeder::class);
    $survey = Survey::where('slug', 'buku-tamu')->firstOrFail();

    $this->get(route('survey.print-recap', $survey))
        ->assertRedirect();

    $regularUser = User::factory()->create();
    $this->actingAs($regularUser)
        ->get(route('survey.print-recap', $survey))
        ->assertForbidden();
});

test('authorized admin can view and filter printable guestbook recap with rendered signatures', function () {
    $this->seed(BukuTamuSurveySeeder::class);
    $survey = Survey::where('slug', 'buku-tamu')->firstOrFail();

    $admin = User::factory()->create();
    Permission::firstOrCreate(['name' => 'View:Survey']);
    $admin->givePermissionTo('View:Survey');

    JawabanResponden::factory()->create([
        'survey_id' => $survey->id,
        'user_id' => null,
        'payload' => [
            'nama' => 'Budi Santoso',
            'instansi' => 'Bappeda Demak',
            'keperluan' => 'Konsultasi indikator makro',
            'ttd' => SAMPLE_SIGNATURE_PNG,
        ],
        'submitted_at' => Carbon::parse('2026-12-20 09:30:00'),
    ]);

    JawabanResponden::factory()->create([
        'survey_id' => $survey->id,
        'user_id' => null,
        'payload' => [
            'nama' => 'Rina Kusuma',
            'instansi' => 'Masyarakat Umum',
            'keperluan' => 'Legalisasi dokumen',
            'ttd' => SAMPLE_SIGNATURE_PNG,
        ],
        'submitted_at' => Carbon::parse('2026-12-23 10:15:00'),
    ]);

    $this->actingAs($admin)
        ->get(route('survey.print-recap', $survey))
        ->assertSuccessful()
        ->assertSee('Budi Santoso')
        ->assertSee('Bappeda Demak')
        ->assertSee('Rina Kusuma')
        ->assertSee(SAMPLE_SIGNATURE_PNG, false);

    $this->actingAs($admin)
        ->get(route('survey.print-recap', [
            'survey' => $survey,
            'submitted_from' => '2026-12-22',
            'submitted_until' => '2026-12-23',
        ]))
        ->assertSuccessful()
        ->assertSee('Rina Kusuma')
        ->assertDontSee('Budi Santoso');
});

test('admin view submissions and list jawaban responden render signature previews safely', function () {
    $this->seed(BukuTamuSurveySeeder::class);
    $survey = Survey::where('slug', 'buku-tamu')->firstOrFail();

    $admin = User::factory()->create();
    foreach (['ViewAny:Survey', 'View:Survey', 'ViewAny:JawabanResponden', 'View:JawabanResponden'] as $perm) {
        Permission::firstOrCreate(['name' => $perm]);
        $admin->givePermissionTo($perm);
    }

    $submission = JawabanResponden::factory()->create([
        'survey_id' => $survey->id,
        'user_id' => null,
        'payload' => [
            'nama' => 'Dewi Lestari',
            'instansi' => 'SMAN 1 Demak',
            'keperluan' => 'Kunjungan edukasi statistik',
            'ttd' => SAMPLE_SIGNATURE_PNG,
        ],
        'submitted_at' => now(),
    ]);

    $this->actingAs($admin);

    Livewire::test(ViewSubmissions::class, ['record' => $survey])
        ->assertOk()
        ->assertSee('Dewi Lestari')
        ->assertSee('SMAN 1 Demak')
        ->assertSee('Cetak Rekap (TTD)')
        ->assertSee(SAMPLE_SIGNATURE_PNG, false)
        ->mountAction('qrCode')
        ->assertActionMounted('qrCode')
        ->unmountAction()
        ->mountAction(TestAction::make('view')->table($submission))
        ->assertActionMounted(TestAction::make('view')->table($submission));

    $qrHtml = view('filament.resources.survey.modals.qr-code', ['survey' => $survey])->render();
    expect($qrHtml)
        ->toContain('data:image/svg+xml')
        ->toContain($survey->getPublicUrl());

    $previewHtml = view('filament.components.submission-payload-preview', [
        'getRecord' => fn () => $submission,
    ])->render();
    expect($previewHtml)
        ->toContain('Kunjungan edukasi statistik')
        ->toContain(SAMPLE_SIGNATURE_PNG);

    Livewire::test(ListJawabanResponden::class, ['selectedSurveyId' => $survey->id])
        ->assertOk()
        ->assertSee('Dewi Lestari')
        ->assertSee(SAMPLE_SIGNATURE_PNG, false);
});

test('excel export replaces signature base64 uri with readable placeholder', function () {
    $this->seed(BukuTamuSurveySeeder::class);
    $survey = Survey::where('slug', 'buku-tamu')->firstOrFail();

    $submission = JawabanResponden::factory()->create([
        'survey_id' => $survey->id,
        'user_id' => null,
        'payload' => [
            'nama' => 'Hendra Wijaya',
            'instansi' => 'BPS Provinsi',
            'keperluan' => 'Supervisi',
            'ttd' => SAMPLE_SIGNATURE_PNG,
        ],
        'submitted_at' => now(),
    ]);

    $export = new JawabanRespondenExport([$survey->id], ['nama', 'instansi', 'keperluan', 'ttd']);
    $mapped = $export->map($submission);

    expect($mapped)->toBe([
        'Hendra Wijaya',
        'BPS Provinsi',
        'Supervisi',
        '[Tanda Tangan Tersimpan]',
    ]);
});
