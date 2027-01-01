<?php

namespace App\Support;

/** Mencocokkan titik dengan GeoJSON batas resmi yang diimpor admin. Koordinat asli tidak pernah diubah. */
final class Boundary
{
    private static ?array $cache = null;

    private static ?string $cacheKey = null;

    public static function path(): string
    {
        return storage_path('app/private/wilayah-tanbu.geojson');
    }

    /** @return 'sesuai'|'di_luar'|'tanpa_batas' */
    public static function check(float $lat, float $lon, string $villageCode): string
    {
        $geometry = self::geometries()[$villageCode] ?? null;
        if (! $geometry) {
            return 'tanpa_batas';
        }

        return self::contains($geometry, $lat, $lon) ? 'sesuai' : 'di_luar';
    }

    public static function contains(array $geometry, float $lat, float $lon): bool
    {
        $polygons = match ($geometry['type'] ?? '') {
            'Polygon' => [$geometry['coordinates']],
            'MultiPolygon' => $geometry['coordinates'],
            default => [],
        };
        foreach ($polygons as $rings) {
            $inside = self::inRing($rings[0] ?? [], $lat, $lon);
            foreach (array_slice($rings, 1) as $hole) {
                $inside = $inside && ! self::inRing($hole, $lat, $lon);
            }
            if ($inside) {
                return true;
            }
        }

        return false;
    }

    private static function inRing(array $ring, float $lat, float $lon): bool
    {
        $inside = false;
        for ($i = 0, $j = count($ring) - 1, $n = count($ring); $i < $n; $j = $i++) {
            [$xi, $yi] = $ring[$i];
            [$xj, $yj] = $ring[$j];
            if (($yi > $lat) !== ($yj > $lat) && $lon < ($xj - $xi) * ($lat - $yi) / ($yj - $yi) + $xi) {
                $inside = ! $inside;
            }
        }

        return $inside;
    }

    private static function geometries(): array
    {
        $path = self::path();
        if (! is_file($path) || filesize($path) > 50_000_000) {
            return [];
        }
        $key = $path.':'.filemtime($path).':'.filesize($path);
        if (self::$cacheKey !== $key) {
            $out = [];
            foreach (json_decode((string) file_get_contents($path), true)['features'] ?? [] as $f) {
                $out[$f['properties']['code'] ?? ''] = $f['geometry'] ?? null;
            }
            [self::$cache, self::$cacheKey] = [$out, $key];
        }

        return self::$cache;
    }
}
