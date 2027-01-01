<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as Reader;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as Writer;

/** Impor anggota: semua baris sah disimpan bersama, atau tidak satu pun. Laporan kesalahan tidak memuat NIK. */
final class MemberImport
{
    public const COLUMNS = ['kode_desa' => 'Kode desa', 'nama' => 'Nama lengkap', 'nik' => 'NIK', 'jk' => 'L/P', 'tempat_lahir' => 'Tempat lahir', 'tanggal_lahir' => 'Tanggal lahir', 'pendidikan' => 'Pendidikan', 'pekerjaan' => 'Pekerjaan', 'whatsapp' => 'Nomor WhatsApp', 'alamat' => 'Alamat', 'jabatan' => 'Jabatan', 'tanggal_pengangkatan' => 'Tanggal pengangkatan', 'nomor_sk' => 'Nomor SK'];

    public const MAX_ROWS = 1000;

    public static function template()
    {
        return self::sheetTemplate(self::COLUMNS, 'Anggota', 'templat-impor-anggota.xlsx');
    }

    public static function sheetTemplate(array $columns, string $title, string $file)
    {
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet()->setTitle($title);
        foreach (array_values($columns) as $i => $label) {
            $sheet->setCellValueExplicit([$i + 1, 1], $label, DataType::TYPE_STRING);
            $sheet->getColumnDimensionByColumn($i + 1)->setWidth(20);
        }
        $last = Coordinate::stringFromColumnIndex(count($columns));
        $sheet->getStyle('A1:'.$last.'1')->getFont()->setBold(true);
        $sheet->getStyle('A2:'.$last.'1001')->getNumberFormat()->setFormatCode('@');
        $ref = $book->createSheet()->setTitle('Kode desa');
        $ref->setCellValue('A1', 'Kode desa')->setCellValue('B1', 'Desa/kelurahan')->setCellValue('C1', 'Kecamatan');
        foreach (Access::options() as $n => $v) {
            $ref->setCellValueExplicit([1, $n + 2], $v->code, DataType::TYPE_STRING);
            $ref->setCellValueExplicit([2, $n + 2], $v->name, DataType::TYPE_STRING);
            $ref->setCellValueExplicit([3, $n + 2], $v->district_name, DataType::TYPE_STRING);
        }
        $book->setActiveSheetIndex(0);
        $path = ExportTemp::create(storage_path('app/silisda-exports'));
        (new Writer($book))->save($path);

        return response()->download($path, $file, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->deleteFileAfterSend();
    }

    /** Isi lembar pertama tanpa baris kosong. @return array<int,array<string,mixed>> nomor baris => kolom */
    public static function rows(string $path, array $columns): array
    {
        $reader = (new Reader)->setReadDataOnly(true);
        try {
            $info = $reader->listWorksheetInfo($path);
            if (($info[0]['totalRows'] ?? 0) > self::MAX_ROWS + 1 || ($info[0]['totalColumns'] ?? 0) > 50) {
                throw ValidationException::withMessages(['file' => 'Maksimal '.self::MAX_ROWS.' baris per berkas, sesuai templat.']);
            }
            $reader->setLoadSheetsOnly($info[0]['worksheetName']);
            $book = $reader->load($path);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable) {
            throw ValidationException::withMessages(['file' => 'Berkas Excel tidak dapat dibaca.']);
        }
        // Rumus sengaja tidak dihitung.
        $rows = $book->getSheet(0)->toArray(null, false, false, false);
        $head = array_map(fn ($h) => trim((string) $h), array_slice(array_shift($rows) ?? [], 0, count($columns)));
        if ($head !== array_values($columns)) {
            throw ValidationException::withMessages(['file' => 'Judul kolom tidak sesuai templat. Unduh templat terbaru.']);
        }
        $book->disconnectWorksheets();
        $out = [];
        foreach ($rows as $i => $cells) {
            $cells = array_slice(array_pad($cells, count($columns), null), 0, count($columns));
            if (array_filter($cells, fn ($c) => trim((string) $c) !== '')) {
                $out[$i + 2] = array_combine(array_keys($columns), $cells);
            }
        }

        return $out;
    }

    /** @return array{total:int,saved:int,errors:list<array{row:int,message:string}>,checked:bool} */
    public static function run(string $path, bool $apply): array
    {
        $rows = self::rows($path, self::COLUMNS);
        $villages = Access::options()->pluck('id', 'code');
        [$valid, $errors, $seen, $total] = [[], [], [], count($rows)];
        foreach ($rows as $line => $row) {
            $problems = [];
            if (is_int($row['nik']) || is_float($row['nik'])) {
                // Excel membulatkan angka di atas 15 digit, jadi NIK numerik tidak dapat dipercaya.
                $problems[] = 'NIK harus berformat teks, bukan angka';
            }
            $data = [
                'village_id' => $villages[trim((string) $row['kode_desa'])] ?? null, 'name' => trim((string) $row['nama']), 'nik' => preg_replace('/\s+/', '', (string) $row['nik']),
                'gender' => strtoupper(trim((string) $row['jk'])), 'birth_place' => self::text($row['tempat_lahir']), 'birth_date' => self::date($row['tanggal_lahir']), 'education' => self::text($row['pendidikan']),
                'occupation' => self::text($row['pekerjaan']), 'phone' => self::text($row['whatsapp']), 'address' => self::text($row['alamat']), 'position' => self::text($row['jabatan']),
                'appointed_on' => self::date($row['tanggal_pengangkatan']), 'sk_number' => self::text($row['nomor_sk']), 'active' => true,
            ];
            $check = Validator::make($data, ['village_id' => 'required', 'name' => 'required|max:150', 'nik' => 'required|digits:16', 'gender' => 'required|in:L,P', 'birth_place' => 'nullable|max:100', 'birth_date' => 'nullable|date_format:Y-m-d|before_or_equal:today', 'education' => ['nullable', Rule::in(Members::EDUCATION)], 'occupation' => 'nullable|max:100', 'phone' => 'nullable|max:40', 'address' => 'nullable|max:1000', 'position' => 'nullable|max:100', 'appointed_on' => 'nullable|date_format:Y-m-d|before_or_equal:today', 'sk_number' => 'nullable|max:150'],
                ['village_id.required' => 'Kode desa tidak dikenal atau di luar wilayah akun Anda'], ['name' => 'nama', 'nik' => 'NIK', 'gender' => 'L/P', 'birth_date' => 'tanggal lahir', 'education' => 'pendidikan', 'appointed_on' => 'tanggal pengangkatan']);
            $problems = array_merge($problems, $check->errors()->all());
            if ($data['phone'] !== null && Phone::normalize($data['phone']) === null) {
                $problems[] = 'Nomor WhatsApp tidak dikenali';
            }
            if (! $problems) {
                foreach (['NIK' => NikIndex::digest($data['nik'], NikIndex::configuredKey()), 'Nomor WhatsApp' => $data['phone'] ? Phone::digest(Phone::normalize($data['phone'])) : null] as $label => $hash) {
                    if ($hash && isset($seen[$hash])) {
                        $problems[] = $label.' sama dengan baris '.$seen[$hash];
                    } elseif ($hash && DB::table('members')->where($label === 'NIK' ? 'nik_hash' : 'phone_hash', $hash)->exists()) {
                        $problems[] = $label.' sudah terdaftar';
                    }
                    $hash && $seen[$hash] ??= $line;
                }
            }
            $problems ? $errors[] = ['row' => $line, 'message' => implode('; ', $problems)] : $valid[] = [$line, $data];
        }
        if ($apply && ! $errors) {
            DB::transaction(function () use ($valid) {
                foreach ($valid as [$line, $data]) {
                    try {
                        Members::save($data);
                    } catch (ValidationException $e) {
                        throw ValidationException::withMessages(['file' => 'Baris '.$line.': '.$e->getMessage()]);
                    }
                }
            });
        }

        return ['total' => $total, 'saved' => $apply && ! $errors ? count($valid) : 0, 'errors' => array_slice($errors, 0, 200), 'checked' => ! $apply];
    }

    public static function text(mixed $v): ?string
    {
        $v = trim((string) $v);

        return $v === '' ? null : $v;
    }

    public static function date(mixed $v): ?string
    {
        if (is_numeric($v) && $v > 1000 && $v < 100000) {
            return Date::excelToDateTimeObject((float) $v)->format('Y-m-d');
        }
        $v = trim((string) $v);
        if (preg_match('/^(\d{1,2})[\/-](\d{1,2})[\/-](\d{4})$/', $v, $m)) {
            return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        }

        return $v === '' ? null : $v;
    }
}
