<?php
namespace App\Support;

final class Ipm
{
    /** Laporan tahun berjalan bila ada, selain itu tahun terbaru. */
    /** Penilaian yang berlaku sekarang. Tahun hanya kunci internal dan tidak ditampilkan. */
    public static function current(): ?object
    {
        $q = fn () => \Illuminate\Support\Facades\DB::table('silisda_ipm_reports')->orderByDesc('year');

        return $q()->where('year', '<=', now()->year)->first() ?? $q()->first();
    }

    /** Satu penilaian per tahun berjalan; penilaian baru terbuka setelah tahun berganti. */
    public static function canOpen(?object $last): bool
    {
        return $last === null || (int) $last->year < now()->year;
    }

    /** Instrumen yang berlaku pada satu tahun; tahun tanpa laporan memakai instrumen bawaan. */
    public static function forYear(int $year): array
    {
        $json = \Illuminate\Support\Facades\DB::table('silisda_ipm_reports')->where('year', $year)->value('instrument_snapshot');

        return $json ? json_decode($json, true, 512, JSON_THROW_ON_ERROR) : config('ipm');
    }

    public static function target(array $instrument, int $year): ?float
    {
        $t = $instrument['target_ikp'][$year] ?? null;

        return $t === null ? null : (float) $t;
    }

    /** Menyusun instrumen dari formulir. Kode lama dipertahankan; baris baru mendapat nomor berikutnya. */
    public static function rebuild(array $old, array $input): array
    {
        $fail = fn (string $m) => throw \Illuminate\Validation\ValidationException::withMessages(['g' => $m]);
        $groups = [];
        foreach ($input as $key => $g) {
            $key = strtoupper((string) $key);
            if (! preg_match('/^[A-Z]$/D', $key)) {
                $fail('Kode subdimensi tidak valid.');
            }
            if (trim($g['nama'] ?? '') === '') {
                continue;
            }
            $known = $old['kelompok'][$key]['indikator'] ?? [];
            $items = [];
            $next = max([0, ...array_map(fn ($c) => (int) substr($c, 1), array_keys($known))]) + 1;
            foreach ($g['i'] ?? [] as $code => $i) {
                if (trim($i['t'] ?? '') === '') {
                    continue;
                }
                $code = isset($known[$code]) ? $code : $key.$next++;
                $items[$code] = [(int) round(((float) ($i['w'] ?? 0)) * 1000), trim($i['t'])];
                if ($items[$code][0] < 1) {
                    $fail('Bobot '.$code.' harus lebih dari 0.');
                }
            }
            $sum = array_sum(array_column($items, 0));
            // Sumber resmi sendiri membulatkan sampai 1,001; selisih kecil diterima.
            if (abs($sum - 1000) > 5) {
                $fail('Jumlah bobot indikator '.$key.' adalah '.number_format($sum / 1000, 3, ',', '.').', seharusnya 1,000.');
            }
            $groups[$key] = ['dimensi' => trim($g['dimensi'] ?? ''), 'nama' => trim($g['nama']), 'bobot' => (int) round(((float) ($g['bobot'] ?? 0)) * 1000), 'indikator' => $items];
        }
        $total = array_sum(array_column($groups, 'bobot'));
        if ($total !== 1000) {
            $fail('Jumlah bobot subdimensi adalah '.number_format($total / 1000, 3, ',', '.').', seharusnya 1,000.');
        }

        return ['kelompok' => $groups] + $old;
    }

    public static function indicators(array $instrument): array
    {
        $out = [];
        foreach ($instrument['kelompok'] as $group => $g) {
            foreach ($g['indikator'] as $code => $i) {
                $out[$code] = ['group'=>$group, 'weight'=>$i[0], 'label'=>$i[1]];
            }
        }
        return $out;
    }

    // Internal readiness simulation only: binary evidence-backed status; not Kemendagri scoring.
    public static function readiness(array $instrument, array $answers, array $evidenceCounts): array
    {
        $groups=[]; $total=0.0; $answered=0; $supported=0;
        foreach ($instrument['kelompok'] as $key=>$g) {
            $numerator=0; $denominator=0;
            foreach ($g['indikator'] as $code=>$i) {
                $denominator += $i[0];
                $answer = $answers[$code] ?? null;
                if (in_array($answer, ['ada','tidak_ada'], true)) $answered++;
                if ($answer==='ada' && ($evidenceCounts[$code]??0)>0) {
                    $numerator += $i[0]; $supported++;
                }
            }
            $groups[$key]=100*$numerator/$denominator;
            $total += $groups[$key]*$g['bobot']/1000;
        }
        return ['groups'=>$groups,'score'=>round($total,2),'answered'=>$answered,'supported'=>$supported];
    }

    /**
     * Rumus 1 paparan Kemendagri: jumlah (WD x WV x S / k). Dikalikan 100 agar sebanding dengan target 75 sampai 85;
     * pengali ini simpulan dari contoh dan target, tidak tertulis pada rumus. Null sampai k dan 28 nilai lengkap.
     */
    public static function estimate(array $instrument, array $scores, ?int $k): ?float
    {
        if (!$k) return null;
        $sum=0.0;
        foreach ($instrument['kelompok'] as $g) {
            foreach ($g['indikator'] as $code=>$i) {
                if (!isset($scores[$code])) return null;
                $sum += ($g['bobot']/1000)*($i[0]/1000)*((float)$scores[$code]/$k);
            }
        }
        // Bobot indikator A dan D pada sumber berjumlah 1,001 sehingga nilai penuh sedikit melewati 100.
        return round(min(100, $sum*100),2);
    }

    /** Kriteria ini tercantum untuk indeks gabungan Trantibumlinmas, bukan khusus IPM Satlinmas. */
    public static function category(float $value): string
    {
        return $value<30 ? 'Buruk' : ($value<=60 ? 'Cukup Baik' : ($value<=80 ? 'Baik' : 'Sangat Baik'));
    }

    public static function missing(array $instrument, array $answers, array $evidenceCounts): array
    {
        $missing=[];
        foreach (self::indicators($instrument) as $code=>$i) {
            $answer=$answers[$code]??null;
            if (!in_array($answer,['ada','tidak_ada'],true)) $missing[]=$code.': jawaban belum diisi';
            elseif ($answer==='ada' && ($evidenceCounts[$code]??0)<1) $missing[]=$code.': bukti dukung belum tersedia';
        }
        return $missing;
    }
}
