<?php

namespace Database\Seeders;

use App\Enums\SurveyMode;
use App\Models\Kategori;
use App\Models\Survey;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class BukuTamuSurveySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $schemaPath = database_path('surveys/buku-tamu.json');

        if (! File::exists($schemaPath)) {
            $this->command?->error("Schema file not found: {$schemaPath}");

            return;
        }

        $schema = json_decode(File::get($schemaPath), true);

        if (! is_array($schema)) {
            $this->command?->error('Invalid JSON schema for buku-tamu.');

            return;
        }

        $kategori = Kategori::firstOrCreate(
            ['slug' => 'public'],
            [
                'name' => 'Public',
                'description' => 'Layanan publik dan formulir terbuka untuk masyarakat umum.',
            ]
        );

        Survey::updateOrCreate(
            ['slug' => 'buku-tamu'],
            [
                'kategori_id' => $kategori->id,
                'title' => $schema['title'] ?? 'Buku Tamu Digital BPS Kabupaten Demak',
                'description' => $schema['description'] ?? null,
                'schema' => $schema,
                'mode' => SurveyMode::Multi,
                'is_quiz' => false,
                'is_active' => true,
                'access_level' => 'public',
                'allowed_roles' => null,
            ]
        );
    }
}
