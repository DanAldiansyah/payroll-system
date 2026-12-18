<?php

namespace App\Services;

use App\Models\Employee;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class EmployeeCsvImporter
{
    /** @var list<string> */
    public const array REQUIRED_COLUMNS = [
        'nip',
        'name',
        'division',
        'basic_salary',
        'fingerprint_id',
    ];

    /** @var list<string> */
    public const array TEMPLATE_COLUMNS = [
        'nip',
        'name',
        'division',
        'basic_salary',
        'fixed_allowance',
        'fingerprint_id',
    ];

    /**
     * Validate and atomically import employees from a CSV file.
     *
     * @return array{imported: int, errors: list<string>}
     */
    public function importFromPath(string $absolutePath): array
    {
        if (! is_file($absolutePath) || ! is_readable($absolutePath)) {
            return [
                'imported' => 0,
                'errors' => ['File CSV tidak dapat dibaca.'],
            ];
        }

        $handle = fopen($absolutePath, 'r');

        if ($handle === false) {
            return [
                'imported' => 0,
                'errors' => ['File CSV gagal dibuka.'],
            ];
        }

        try {
            $firstLine = fgets($handle);

            if ($firstLine === false || trim($firstLine) === '') {
                return [
                    'imported' => 0,
                    'errors' => ['File CSV kosong.'],
                ];
            }

            $delimiter = $this->detectDelimiter($firstLine);
            rewind($handle);

            $rawHeaders = fgetcsv($handle, 0, $delimiter);

            if (! is_array($rawHeaders)) {
                return [
                    'imported' => 0,
                    'errors' => ['Header CSV tidak valid.'],
                ];
            }

            $headers = array_map(
                fn (?string $header): string => strtolower(trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $header))),
                $rawHeaders,
            );

            $missingColumns = array_values(array_diff(self::REQUIRED_COLUMNS, $headers));

            if ($missingColumns !== []) {
                return [
                    'imported' => 0,
                    'errors' => ['Kolom wajib tidak ditemukan: '.implode(', ', $missingColumns).'.'],
                ];
            }

            $existingNips = array_flip(Employee::query()->pluck('nip')->all());
            $existingFingerprints = array_flip(Employee::query()->pluck('fingerprint_id')->all());
            $seenNips = [];
            $seenFingerprints = [];

            $records = [];
            $errors = [];
            $lineNumber = 1;

            while (($rawRow = fgetcsv($handle, 0, $delimiter)) !== false) {
                $lineNumber++;

                if ($this->isEmptyRow($rawRow)) {
                    continue;
                }

                $row = [];

                foreach ($headers as $index => $column) {
                    if ($column === '') {
                        continue;
                    }

                    $row[$column] = isset($rawRow[$index]) ? trim((string) $rawRow[$index]) : '';
                }

                $payload = [
                    'nip' => $row['nip'] ?? '',
                    'name' => $row['name'] ?? '',
                    'division' => $row['division'] ?? '',
                    'basic_salary' => $row['basic_salary'] ?? '',
                    'fixed_allowance' => ($row['fixed_allowance'] ?? '') === '' ? '0' : $row['fixed_allowance'],
                    'fingerprint_id' => $row['fingerprint_id'] ?? '',
                ];

                $validator = Validator::make($payload, [
                    'nip' => ['required', 'string', 'max:255'],
                    'name' => ['required', 'string', 'max:255'],
                    'division' => ['required', 'string', 'max:255'],
                    'basic_salary' => ['required', 'numeric', 'min:0'],
                    'fixed_allowance' => ['required', 'numeric', 'min:0'],
                    'fingerprint_id' => ['required', 'string', 'max:255'],
                ]);

                if ($validator->fails()) {
                    $errors[] = "Baris {$lineNumber}: ".$validator->errors()->first();

                    continue;
                }

                $nip = $payload['nip'];
                $fingerprintId = $payload['fingerprint_id'];

                if (isset($existingNips[$nip])) {
                    $errors[] = "Baris {$lineNumber}: NIP {$nip} sudah terdaftar.";

                    continue;
                }

                if (isset($seenNips[$nip])) {
                    $errors[] = "Baris {$lineNumber}: NIP {$nip} duplikat di dalam file CSV.";

                    continue;
                }

                if (isset($existingFingerprints[$fingerprintId])) {
                    $errors[] = "Baris {$lineNumber}: Fingerprint ID {$fingerprintId} sudah terdaftar.";

                    continue;
                }

                if (isset($seenFingerprints[$fingerprintId])) {
                    $errors[] = "Baris {$lineNumber}: Fingerprint ID {$fingerprintId} duplikat di dalam file CSV.";

                    continue;
                }

                $seenNips[$nip] = true;
                $seenFingerprints[$fingerprintId] = true;

                $records[] = [
                    'nip' => $nip,
                    'name' => $payload['name'],
                    'division' => $payload['division'],
                    'basic_salary' => round((float) $payload['basic_salary'], 2),
                    'fixed_allowance' => round((float) $payload['fixed_allowance'], 2),
                    'fingerprint_id' => $fingerprintId,
                ];
            }
        } finally {
            fclose($handle);
        }

        if ($errors !== []) {
            return [
                'imported' => 0,
                'errors' => $errors,
            ];
        }

        if ($records === []) {
            return [
                'imported' => 0,
                'errors' => ['Tidak ada baris data karyawan di dalam file CSV.'],
            ];
        }

        DB::transaction(function () use ($records): void {
            foreach ($records as $record) {
                Employee::create($record);
            }
        });

        return [
            'imported' => count($records),
            'errors' => [],
        ];
    }

    public function templateCsv(): string
    {
        $handle = fopen('php://temp', 'r+');

        if ($handle === false) {
            return '';
        }

        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, self::TEMPLATE_COLUMNS);
        fputcsv($handle, ['ST-0010', 'Ahmad Fauzi', 'Kandang Layer', '3500000', '500000', 'FP010']);

        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        return is_string($content) ? $content : '';
    }

    private function detectDelimiter(string $headerLine): string
    {
        return substr_count($headerLine, ';') > substr_count($headerLine, ',') ? ';' : ',';
    }

    /**
     * @param  array<int, string|null>  $row
     */
    private function isEmptyRow(array $row): bool
    {
        foreach ($row as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }
}
