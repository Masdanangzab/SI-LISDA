<?php
namespace App\Support;

final class Ipm2026
{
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
