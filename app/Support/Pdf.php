<?php

namespace App\Support;

use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Component\HttpFoundation\Response;

final class Pdf
{
    public static function response(string $view, array $data, string $name, string|array $paper = 'A4', string $orientation = 'portrait', array $fonts = []): Response
    {
        $o = new Options;
        $o->set(['isRemoteEnabled' => false, 'isPhpEnabled' => false, 'isJavascriptEnabled' => false, 'defaultFont' => 'DejaVu Sans', 'tempDir' => sys_get_temp_dir()]);
        if ($fonts) {
            // Berkas hasil olahan huruf disimpan di storage, bukan di folder vendor.
            $dir = storage_path('framework/cache/dompdf');
            is_dir($dir) || @mkdir($dir, 0775, true);
            $o->set(['fontHeightRatio' => .9, 'fontDir' => $dir, 'fontCache' => $dir, 'chroot' => [resource_path('fonts'), $dir]]);
        }
        $pdf = new Dompdf($o);
        foreach ($fonts as [$family, $weight, $file]) {
            $pdf->getFontMetrics()->registerFont(['family' => $family, 'weight' => $weight, 'style' => 'normal'], resource_path('fonts/'.$file));
        }
        $pdf->loadHtml(view($view, $data)->render(), 'UTF-8');
        $pdf->setPaper($paper, $orientation);
        $pdf->render();

        return response($pdf->output(), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="'.$name.'.pdf"', 'Cache-Control' => 'private, no-store']);
    }
}
