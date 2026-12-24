<?php

namespace App\Modules\MasterDataSantri\Services;

use App\Modules\CoreSystem\Models\User;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\MasterDataSantri\Models\Guardian;
use App\Modules\MasterDataSantri\Models\Student;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use App\Modules\SystemSettingsAudit\Services\UploadProtection;
use App\Support\Spreadsheets\SpreadsheetSanitizer;
use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

/**
 * Validates and imports student records atomically from CSV/XLSX spreadsheets via OpenSpout.
 */
class StudentImportService
{
    public const MAX_ROWS = 1000;

    /**
     * Exact 18-column contract specified in contracts/import-export-spec.md.
     *
     * @var list<string>
     */
    public const TEMPLATE_HEADERS = [
        'nis',
        'nisn',
        'nama_lengkap',
        'jenis_kelamin',
        'tempat_lahir',
        'tanggal_lahir',
        'nik',
        'kode_unit_pendidikan',
        'tahun_masuk',
        'status_santri',
        'kelas_ringkas',
        'asrama_ringkas',
        'alamat',
        'kota_kabupaten',
        'asal_sekolah',
        'nama_wali',
        'hubungan_wali',
        'telepon_wali',
    ];

    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly UploadProtection $protection,
        private readonly SpreadsheetSanitizer $sanitizer,
    ) {
    }

    public function downloadTemplate(string $format = 'xlsx'): BinaryFileResponse
    {
        $format = strtolower($format) === 'csv' ? 'csv' : 'xlsx';
        $tmpBase = tempnam(sys_get_temp_dir(), 'tpl_santri_');
        $tmpPath = $tmpBase.'.'.$format;
        @unlink($tmpBase);

        $sampleRow = [
            '20260101',
            '0102030405',
            'Ahmad Zaki Mubarak',
            'L',
            'Lombok Timur',
            '2012-05-14',
            '5203011405120001',
            'MTs',
            '2026',
            'aktif',
            'VII-A',
            'Asrama Al-Ghazali',
            'Jl. Raya Pesantren No. 10',
            'Kab. Lombok Timur',
            'SDN 1 Sakra',
            'Bapak Abdul Karim',
            'ayah',
            '081234567890',
        ];

        $writer = $format === 'csv' ? new CsvWriter() : new XlsxWriter();
        $writer->openToFile($tmpPath);
        $writer->addRow(Row::fromValues(self::TEMPLATE_HEADERS));
        $writer->addRow(Row::fromValues($this->sanitizer->sanitizeRow($sampleRow)));
        $writer->close();

        return response()->download(
            $tmpPath,
            'template-impor-santri.'.$format,
            [
                'X-Content-Type-Options' => 'nosniff',
            ]
        )->deleteFileAfterSend(true);
    }

    /**
     * Parses, validates, and atomically imports students (+ optional guardians).
     *
     * @return array{ok: bool, created_students: int, linked_guardians: int, errors: list<string>}
     */
    public function import(UploadedFile $file, User $actor): array
    {
        try {
            $this->protection->inspect($file->get(), 'import/santri');
        } catch (\InvalidArgumentException $e) {
            return ['ok' => false, 'created_students' => 0, 'linked_guardians' => 0, 'errors' => [$e->getMessage()]];
        }
        $parsed = $this->parseSpreadsheet($file);

        if ($parsed['errors'] !== []) {
            return [
                'ok' => false,
                'created_students' => 0,
                'linked_guardians' => 0,
                'errors' => $parsed['errors'],
            ];
        }

        $rows = $parsed['rows'];
        $validationErrors = $this->validateRows($rows);

        if ($validationErrors !== []) {
            return [
                'ok' => false,
                'created_students' => 0,
                'linked_guardians' => 0,
                'errors' => $validationErrors,
            ];
        }

        $result = DB::transaction(function () use ($rows, $actor, $file): array {
            $createdStudents = 0;
            $linkedGuardians = 0;

            foreach ($rows as $row) {
                $student = Student::query()->create([
                    'public_id' => (string) Str::ulid(),
                    'education_unit_id' => $row['education_unit_id'],
                    'nis' => $row['nis'],
                    'nisn' => $row['nisn'],
                    'nik' => $row['nik'],
                    'full_name' => $row['full_name'],
                    'gender' => $row['gender'],
                    'birth_place' => $row['birth_place'],
                    'birth_date' => $row['birth_date'],
                    'entry_year' => $row['entry_year'],
                    'status' => $row['status'],
                    'status_changed_at' => now(),
                    'current_class_label' => $row['current_class_label'],
                    'current_dormitory_label' => $row['current_dormitory_label'],
                    'address_line' => $row['address_line'],
                    'city' => $row['city'],
                    'previous_school_name' => $row['previous_school_name'],
                    'created_by' => $actor->id,
                    'updated_by' => $actor->id,
                ]);
                $createdStudents++;

                if ($row['guardian_name'] !== null && $row['guardian_phone'] !== null) {
                    $guardian = Guardian::query()
                        ->where('phone', $row['guardian_phone'])
                        ->first();

                    if (! $guardian) {
                        $guardian = Guardian::query()->create([
                            'public_id' => (string) Str::ulid(),
                            'full_name' => $row['guardian_name'],
                            'relationship_label' => $row['guardian_relationship'],
                            'phone' => $row['guardian_phone'],
                        ]);
                    }

                    $student->guardians()->syncWithoutDetaching([
                        $guardian->id => [
                            'relationship_type' => $row['guardian_relationship'],
                            'is_primary_contact' => true,
                            'is_financial_responsible' => true,
                        ],
                    ]);
                    $linkedGuardians++;
                }
            }

            $this->auditLogService->record(
                event: 'students.imported',
                module: 'students',
                description: "Mengimpor {$createdStudents} data santri dan menautkan {$linkedGuardians} relasi wali",
                actor: $actor,
                auditableType: Student::class,
                newValues: [
                    'filename' => $file->getClientOriginalName(),
                    'created_students' => $createdStudents,
                    'linked_guardians' => $linkedGuardians,
                ],
            );

            return [
                'created_students' => $createdStudents,
                'linked_guardians' => $linkedGuardians,
            ];
        });

        return [
            'ok' => true,
            'created_students' => $result['created_students'],
            'linked_guardians' => $result['linked_guardians'],
            'errors' => [],
        ];
    }

    /**
     * @return array{rows: list<array{row_number: int, cells: list<mixed>}>, errors: list<string>}
     */
    private function parseSpreadsheet(UploadedFile $file): array
    {
        $realPath = $file->getRealPath();
        if ($realPath === false || ! is_file($realPath)) {
            return ['rows' => [], 'errors' => ['Berkas yang diunggah tidak dapat dibaca.']];
        }

        $extension = strtolower($file->getClientOriginalExtension());
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = (string) $finfo->file($realPath);

        $isXlsx = $extension === 'xlsx'
            || in_array($detectedMime, ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'], true);
        $isCsv = $extension === 'csv'
            || in_array($detectedMime, ['text/plain', 'text/csv', 'application/csv'], true);

        if (! $isXlsx && ! $isCsv) {
            return ['rows' => [], 'errors' => ['Format berkas harus berupa .xlsx atau .csv yang valid.']];
        }

        $reader = $isXlsx && $extension !== 'csv' ? new XlsxReader() : new CsvReader();
        $rows = [];
        $errors = [];

        try {
            $reader->open($realPath);
            $headerValidated = false;

            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $rowIndex => $row) {
                    $cells = array_values($row->toArray());

                    if (! $headerValidated) {
                        $normalizedHeaders = array_map(
                            fn (mixed $h): string => strtolower(trim((string) $h)),
                            array_slice($cells, 0, count(self::TEMPLATE_HEADERS))
                        );
                        if ($normalizedHeaders !== self::TEMPLATE_HEADERS) {
                            $errors[] = 'Header baris 1 tidak sesuai dengan templat resmi 18 kolom: '.implode(', ', self::TEMPLATE_HEADERS);
                            break;
                        }
                        $headerValidated = true;
                        continue;
                    }

                    $nonEmpty = array_filter($cells, fn (mixed $v): bool => $v !== null && trim((string) $v) !== '');
                    if ($nonEmpty === []) {
                        continue;
                    }

                    if (count($rows) >= self::MAX_ROWS) {
                        $errors[] = 'Jumlah baris melebihi batas maksimal '.self::MAX_ROWS.' data santri per unggahan.';
                        break;
                    }

                    $rows[] = [
                        'row_number' => $rowIndex,
                        'cells' => array_pad(array_slice($cells, 0, count(self::TEMPLATE_HEADERS)), count(self::TEMPLATE_HEADERS), null),
                    ];
                }
                break;
            }
        } catch (Throwable) {
            $errors[] = 'Berkas spreadsheet tidak dapat dibaca atau rusak.';
        } finally {
            try {
                $reader->close();
            } catch (Throwable) {
            }
        }

        if ($errors === [] && $rows === []) {
            $errors[] = 'Berkas tidak berisi baris data santri untuk diimpor.';
        }

        return ['rows' => $rows, 'errors' => $errors];
    }

    /**
     * Validates all rows against institutional rules and returns normalized row structures.
     *
     * @param  list<array{row_number: int, cells: list<mixed>}>  $rawRows
     * @return list<string>
     */
    private function validateRows(array &$rawRows): array
    {
        $errors = [];

        $unitsByUpperCode = EducationUnit::query()
            ->where('is_active', true)
            ->get(['id', 'code'])
            ->keyBy(fn (EducationUnit $unit): string => strtoupper($unit->code));

        $existingNis = Student::withTrashed()->pluck('nis')->map(fn (string $v): string => trim($v))->flip()->all();
        $existingNisn = Student::withTrashed()->whereNotNull('nisn')->pluck('nisn')->map(fn (string $v): string => trim($v))->flip()->all();

        $seenNis = [];
        $seenNisn = [];
        $normalized = [];

        foreach ($rawRows as $entry) {
            $rowNum = $entry['row_number'];
            $c = $entry['cells'];

            $nis = $this->cellString($c[0]);
            $nisn = $this->nullableCellString($c[1]);
            $fullName = $this->cellString($c[2]);
            $gender = strtoupper($this->cellString($c[3]));
            $birthPlace = $this->nullableCellString($c[4]);
            $birthDate = $this->parseDateCell($c[5]);
            $nik = $this->nullableCellString($c[6]);
            $unitCode = $this->cellString($c[7]);
            $entryYearRaw = $this->cellString($c[8]);
            $status = strtolower($this->cellString($c[9]) ?: 'aktif');
            $classLabel = $this->nullableCellString($c[10]);
            $dormLabel = $this->nullableCellString($c[11]);
            $addressLine = $this->nullableCellString($c[12]);
            $city = $this->nullableCellString($c[13]);
            $prevSchool = $this->nullableCellString($c[14]);
            $guardianName = $this->nullableCellString($c[15]);
            $guardianRel = strtolower($this->cellString($c[16]) ?: 'wali');
            $guardianPhone = $this->nullableCellString($c[17]);

            $rowErrors = [];

            if ($nis === '' || mb_strlen($nis) > 40) {
                $rowErrors[] = 'NIS wajib diisi (maks 40 karakter).';
            } elseif (isset($existingNis[$nis])) {
                $rowErrors[] = "NIS '{$nis}' sudah digunakan di database.";
            } elseif (isset($seenNis[$nis])) {
                $rowErrors[] = "NIS '{$nis}' duplikat di dalam berkas unggahan.";
            }

            if ($nisn !== null) {
                if (mb_strlen($nisn) > 20) {
                    $rowErrors[] = 'NISN maksimal 20 karakter.';
                } elseif (isset($existingNisn[$nisn])) {
                    $rowErrors[] = "NISN '{$nisn}' sudah digunakan di database.";
                } elseif (isset($seenNisn[$nisn])) {
                    $rowErrors[] = "NISN '{$nisn}' duplikat di dalam berkas unggahan.";
                }
            }

            if ($fullName === '' || mb_strlen($fullName) > 150) {
                $rowErrors[] = 'Nama lengkap wajib diisi (maks 150 karakter).';
            }

            if (! in_array($gender, ['L', 'P'], true)) {
                $rowErrors[] = "Jenis kelamin harus 'L' atau 'P'.";
            }

            if ($birthDate === null) {
                $rowErrors[] = 'Tanggal lahir wajib diisi dalam format YYYY-MM-DD.';
            }

            if ($nik !== null && ! preg_match('/^\d{16}$/', $nik)) {
                $rowErrors[] = 'NIK harus 16 digit angka jika diisi.';
            }

            $unit = $unitsByUpperCode->get(strtoupper($unitCode));
            if (! $unit instanceof EducationUnit) {
                $rowErrors[] = "Kode unit '{$unitCode}' tidak ditemukan atau nonaktif.";
            }

            if (! preg_match('/^\d{4}$/', $entryYearRaw) || (int) $entryYearRaw < 1990 || (int) $entryYearRaw > 2100) {
                $rowErrors[] = 'Tahun masuk harus berupa 4 digit tahun yang valid.';
            }

            if (! in_array($status, Student::STATUSES, true)) {
                $rowErrors[] = "Status santri '{$status}' tidak valid.";
            }

            if ($guardianName !== null && $guardianPhone === null) {
                $rowErrors[] = 'Telepon wali wajib diisi apabila nama wali diisi.';
            }

            if ($guardianName !== null && ! in_array($guardianRel, ['ayah', 'ibu', 'wali'], true)) {
                $rowErrors[] = "Hubungan wali harus salah satu dari 'ayah', 'ibu', atau 'wali'.";
            }

            if ($rowErrors !== []) {
                foreach ($rowErrors as $msg) {
                    $errors[] = "Baris {$rowNum}: {$msg}";
                }
                continue;
            }

            $seenNis[$nis] = true;
            if ($nisn !== null) {
                $seenNisn[$nisn] = true;
            }

            $normalized[] = [
                'education_unit_id' => $unit->id,
                'nis' => $nis,
                'nisn' => $nisn,
                'nik' => $nik,
                'full_name' => $fullName,
                'gender' => $gender,
                'birth_place' => $birthPlace,
                'birth_date' => $birthDate,
                'entry_year' => (int) $entryYearRaw,
                'status' => $status,
                'current_class_label' => $classLabel !== null ? mb_substr($classLabel, 0, 80) : null,
                'current_dormitory_label' => $dormLabel !== null ? mb_substr($dormLabel, 0, 80) : null,
                'address_line' => $addressLine,
                'city' => $city,
                'previous_school_name' => $prevSchool,
                'guardian_name' => $guardianName,
                'guardian_relationship' => $guardianRel,
                'guardian_phone' => $guardianPhone,
            ];
        }

        if ($errors === []) {
            $rawRows = $normalized;
        }

        return $errors;
    }

    private function cellString(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        return trim((string) $value);
    }

    private function nullableCellString(mixed $value): ?string
    {
        $str = $this->cellString($value);

        return $str !== '' ? $str : null;
    }

    private function parseDateCell(mixed $value): ?string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        $str = $this->cellString($value);
        if ($str === '') {
            return null;
        }

        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $str);
        if ($dt === false || $dt->format('Y-m-d') !== $str) {
            return null;
        }

        return $str;
    }
}
