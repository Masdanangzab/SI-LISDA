<?php

namespace App\Support;

/** Peran dan kewenangannya. Peran yang tidak terdaftar selalu ditolak. */
final class Scope
{
    public const LABELS = [
        'admin' => 'Super Administrator',
        'kabupaten' => 'Administrator Kabupaten',
        'verifikator' => 'Verifikator',
        'kecamatan' => 'Administrator Kecamatan',
        'desa' => 'Administrator Desa/Kelurahan',
        'kepala_pelaksana' => 'Kepala Pelaksana Satlinmas',
        'posyandu' => 'Operator Posyandu Desa/Kelurahan',
        'pimpinan' => 'Pimpinan',
        'auditor' => 'Auditor',
        'anggota' => 'Anggota Satlinmas',
    ];

    public const ROLES = ['admin', 'kabupaten', 'verifikator', 'kecamatan', 'desa', 'kepala_pelaksana', 'posyandu', 'pimpinan', 'auditor', 'anggota'];

    /** Kewenangan => peran yang memilikinya. Dipakai oleh Gate di AppServiceProvider. */
    public const ABILITIES = [
        'use-silisda' => ['admin', 'kabupaten', 'verifikator', 'kecamatan', 'desa', 'kepala_pelaksana', 'pimpinan', 'auditor'],
        // Menu Posyandu 6 SPM: petugas lain ditambah satu akun khusus tiap desa, yang tidak membuka menu lain.
        'use-posyandu' => ['admin', 'kabupaten', 'verifikator', 'kecamatan', 'desa', 'kepala_pelaksana', 'posyandu', 'pimpinan', 'auditor'],
        'edit-records' => ['admin', 'kabupaten', 'kecamatan', 'desa', 'kepala_pelaksana', 'posyandu'],
        'view-cadres' => ['admin', 'kabupaten', 'verifikator', 'kecamatan', 'desa', 'kepala_pelaksana', 'posyandu', 'auditor'],
        'edit-cadres' => ['admin', 'kabupaten', 'kecamatan', 'desa', 'posyandu'],
        'manage-silisda' => ['admin'],
        'edit-silisda' => ['admin', 'kabupaten', 'kecamatan', 'desa', 'kepala_pelaksana'],
        'view-members' => ['admin', 'kabupaten', 'verifikator', 'kecamatan', 'desa', 'kepala_pelaksana', 'auditor'],
        'edit-members' => ['admin', 'kabupaten', 'kecamatan', 'desa'],
        'issue-cards' => ['admin', 'kabupaten'],
        'verify-reports' => ['admin', 'kabupaten', 'verifikator', 'kecamatan', 'desa'],
        'issue-assignments' => ['admin', 'kabupaten', 'kecamatan', 'kepala_pelaksana'],
        'view-evidence' => ['admin', 'kabupaten', 'verifikator', 'kecamatan', 'desa', 'kepala_pelaksana', 'posyandu', 'auditor'],
        'view-audit' => ['admin', 'auditor'],
        'view-ipm' => ['admin', 'kabupaten', 'verifikator', 'pimpinan', 'auditor'],
        'edit-ipm' => ['admin', 'kabupaten'],
        'verify-ipm' => ['verifikator'],
        // Bobot indeks diusulkan kabupaten dan disetujui orang lain yang berwenang.
        'approve-index' => ['admin', 'pimpinan'],
        // Temuan boleh dicatat petugas wilayah; surat peringatan dan penertiban hanya oleh kabupaten.
        'edit-cases' => ['admin', 'kabupaten', 'kecamatan', 'desa', 'kepala_pelaksana'],
        'handle-cases' => ['admin', 'kabupaten'],
        'manage-education' => ['admin', 'kabupaten'],
        'member-portal' => ['anggota'],
    ];

    /** Kepala pelaksana hanya mengubah data operasional, bukan kebijakan, anggaran, atau inventaris. */
    public const KEPALA_MODULES = ['kegiatan', 'poskamling', 'posyandu', 'aduan', 'kedaruratan', 'lapangan', 'pemilu', 'rentan'];

    /** Peran yang hanya boleh menjangkau modul Posyandu. */
    public static function reaches(string $role, string $module): bool
    {
        return $role !== 'posyandu' || in_array($module, Cadres::MODULES, true);
    }

    public static function valid(string $role, ?int $district, ?int $village): bool
    {
        return match ($role) {
            'admin', 'kabupaten', 'verifikator', 'pimpinan', 'auditor', 'anggota' => $district === null && $village === null,
            'kecamatan' => $district !== null && $village === null,
            'desa', 'kepala_pelaksana', 'posyandu' => $district === null && $village !== null,
            default => false,
        };
    }

    public static function county(string $role): bool
    {
        return in_array($role, ['admin', 'kabupaten', 'verifikator', 'pimpinan', 'auditor'], true);
    }

    public static function allows(string $role, ?int $district, ?int $village, int $targetDistrict, int $targetVillage): bool
    {
        if (! self::valid($role, $district, $village)) {
            return false;
        }

        return self::county($role)
            || ($role === 'kecamatan' && $district === $targetDistrict)
            || (in_array($role, ['desa', 'kepala_pelaksana', 'posyandu'], true) && $village === $targetVillage);
    }

    public static function write(string $role): bool
    {
        return in_array($role, self::ABILITIES['edit-silisda'], true);
    }

    public static function can(string $role, string $ability): bool
    {
        return in_array($role, self::ABILITIES[$ability] ?? [], true);
    }
}
