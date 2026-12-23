<?php

namespace App\Exports;

use App\Models\JawabanResponden;
use App\Models\Survey;
use App\Models\User;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class JawabanRespondenExport extends DefaultValueBinder implements FromQuery, WithColumnFormatting, WithCustomValueBinder, WithHeadings, WithMapping, WithStyles
{
    protected array $surveyIds;

    protected array $selectedFields;

    protected ?string $submittedFrom = null;

    protected ?string $submittedUntil = null;

    protected ?Collection $usersCache = null;

    protected ?array $parsedSchema = null;

    public function __construct(array $surveyIds, array $selectedFields, ?string $submittedFrom = null, ?string $submittedUntil = null)
    {
        ini_set('memory_limit', '512M');
        set_time_limit(300);

        $this->surveyIds = $surveyIds;
        $this->selectedFields = $selectedFields;
        $this->submittedFrom = $submittedFrom;
        $this->submittedUntil = $submittedUntil;
    }

    protected function getUsersCache()
    {
        if ($this->usersCache === null) {
            // Fetch all users once with minimal columns to prevent N+1 and save memory
            $this->usersCache = User::select('id', 'name', 'email')->get()->keyBy('id');
        }

        return $this->usersCache;
    }

    public function query()
    {
        return JawabanResponden::query()
            ->with(['user', 'survey'])
            ->whereIn('survey_id', $this->surveyIds)
            ->when($this->submittedFrom, fn ($q, $date) => $q->whereDate('submitted_at', '>=', $date))
            ->when($this->submittedUntil, fn ($q, $date) => $q->whereDate('submitted_at', '<=', $date));
    }

    protected function getParsedSchema()
    {
        if (! isset($this->parsedSchema)) {
            $surveys = Survey::whereIn('id', $this->surveyIds)->get();
            $fields = [];
            $choices = [];
            foreach ($surveys as $survey) {
                $parsed = $survey->getParsedSchema();
                $fields = array_merge($fields, $parsed['fields'] ?? []);
                $choices = array_merge($choices, $parsed['choices'] ?? []);
            }
            $this->parsedSchema = ['fields' => $fields, 'choices' => $choices];
        }

        return $this->parsedSchema;
    }

    public function headings(): array
    {
        $schemaFields = $this->getParsedSchema()['fields'];

        return array_map(function ($field) use ($schemaFields) {
            // Use standard overrides first
            $overrides = [
                'survey_title' => 'Judul Survey',
                'waktu_submit' => 'Waktu Submit',
                'skor_kuis' => 'Skor Kuis',
                'nama_pewawancara' => 'Nama Pewawancara',
                'nama_peserta' => 'Nama Peserta',
                'email_peserta' => 'Email Peserta',
            ];

            if (isset($overrides[$field])) {
                return $overrides[$field];
            }

            // Fallback to schema title, then raw key
            return $schemaFields[$field] ?? ucwords(str_replace('_', ' ', $field));
        }, $this->selectedFields);
    }

    public function map($jawaban): array
    {
        $row = [];
        $payload = $jawaban->payload ?? [];
        $choicesMap = $this->getParsedSchema()['choices'];

        foreach ($this->selectedFields as $field) {
            switch ($field) {
                case 'survey_title':
                    $row[] = $jawaban->survey ? $jawaban->survey->title : '-';
                    break;
                case 'nama_pewawancara':
                    $row[] = $jawaban->user ? html_entity_decode($jawaban->user->name, ENT_QUOTES | ENT_HTML5, 'UTF-8') : 'Anonim';
                    break;
                case 'skor_kuis':
                    $row[] = $jawaban->score !== null ? $jawaban->score : '-';
                    break;
                case 'waktu_submit':
                    $row[] = $jawaban->submitted_at ? $jawaban->submitted_at->format('Y-m-d H:i:s') : '-';
                    break;
                case 'nama_peserta':
                case 'pilih_peserta':
                    $pesertaId = $payload['nama_peserta'] ?? $payload['pilih_peserta'] ?? null;
                    if ($pesertaId && is_numeric($pesertaId)) {
                        $peserta = $this->getUsersCache()->get($pesertaId);
                        $row[] = $peserta ? html_entity_decode($peserta->name, ENT_QUOTES | ENT_HTML5, 'UTF-8') : 'Unknown ('.$pesertaId.')';
                    } elseif ($pesertaId) {
                        $row[] = html_entity_decode((string) $pesertaId, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    } else {
                        $row[] = '-';
                    }
                    break;
                case 'email_peserta':
                    $pesertaId = $payload['nama_peserta'] ?? $payload['pilih_peserta'] ?? null;
                    if ($pesertaId && is_numeric($pesertaId)) {
                        $peserta = $this->getUsersCache()->get($pesertaId);
                        $row[] = $peserta ? $peserta->email : '-';
                    } else {
                        $row[] = $payload['email_peserta'] ?? '-';
                    }
                    break;
                default:
                    $val = $payload[$field] ?? null;

                    if (Survey::isImageDataUri($val)) {
                        $row[] = '[Tanda Tangan Tersimpan]';
                    } elseif (is_bool($val)) {
                        $row[] = $val ? 'Ya' : 'Tidak';
                    } elseif (is_array($val)) {
                        $isAssoc = $val !== [] && array_keys($val) !== range(0, count($val) - 1);
                        if ($isAssoc) {
                            $mappedAssoc = [];
                            foreach ($val as $subKey => $subVal) {
                                $subValStr = is_array($subVal) || is_object($subVal)
                                    ? json_encode($subVal, JSON_UNESCAPED_UNICODE)
                                    : (string) $subVal;
                                $mappedAssoc[] = "{$subKey}: ".html_entity_decode($subValStr, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                            }
                            $row[] = implode(' | ', $mappedAssoc);
                        } elseif (isset($choicesMap[$field])) {
                            $mappedArray = array_map(function ($v) use ($choicesMap, $field) {
                                if (is_array($v) || is_object($v)) {
                                    return json_encode($v, JSON_UNESCAPED_UNICODE);
                                }
                                $mapped = $choicesMap[$field][$v] ?? $v;

                                return is_string($mapped) ? html_entity_decode($mapped, ENT_QUOTES | ENT_HTML5, 'UTF-8') : $mapped;
                            }, $val);
                            $row[] = implode(', ', $mappedArray);
                        } else {
                            $row[] = implode(', ', array_map(function ($v) {
                                if (is_array($v) || is_object($v)) {
                                    return json_encode($v, JSON_UNESCAPED_UNICODE);
                                }

                                return is_string($v) ? html_entity_decode($v, ENT_QUOTES | ENT_HTML5, 'UTF-8') : $v;
                            }, $val));
                        }
                    } else {
                        // Map the single value if choice exists
                        if (is_scalar($val) && isset($choicesMap[$field][$val])) {
                            $mapped = $choicesMap[$field][$val];
                            $row[] = is_string($mapped) ? html_entity_decode($mapped, ENT_QUOTES | ENT_HTML5, 'UTF-8') : $mapped;
                        } else {
                            if (is_array($val) || is_object($val)) {
                                $row[] = json_encode($val);
                            } else {
                                $row[] = is_string($val) ? html_entity_decode($val, ENT_QUOTES | ENT_HTML5, 'UTF-8') : $val;
                            }
                        }
                    }
                    break;
            }
        }

        return $row;
    }

    public function bindValue(Cell $cell, $value)
    {
        if (is_numeric($value)) {
            $strVal = (string) $value;
            // Angka dengan 10 digit atau lebih (misalnya NIK 16 digit, No KK, No HP)
            // atau diawali angka 0 (misalnya No WA/HP 08..., SLS 001)
            // wajib diset sebagai DataType::TYPE_STRING agar Excel tidak merubahnya menjadi notasi ilmiah (3.32E+15)
            // atau memangkas presisi angka dan menghilangkan awalan 0.
            if (strlen($strVal) >= 10 || (strlen($strVal) > 1 && str_starts_with($strVal, '0'))) {
                $cell->setValueExplicit($strVal, DataType::TYPE_STRING);

                return true;
            }
        }

        return parent::bindValue($cell, $value);
    }

    public function columnFormats(): array
    {
        $formats = [];
        foreach ($this->selectedFields as $index => $field) {
            $colLetter = Coordinate::stringFromColumnIndex($index + 1);
            $fieldLower = strtolower($field);

            if (
                str_contains($fieldLower, 'nik') ||
                str_contains($fieldLower, 'kk') ||
                str_contains($fieldLower, 'hp') ||
                str_contains($fieldLower, 'wa') ||
                str_contains($fieldLower, 'telp') ||
                str_contains($fieldLower, 'sls') ||
                str_contains($fieldLower, 'kode')
            ) {
                $formats[$colLetter] = NumberFormat::FORMAT_TEXT;
            }
        }

        return $formats;
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
