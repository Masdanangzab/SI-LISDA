<?php
// Read-only gate; checks one known advisory, not a replacement for composer audit.
function frameworkLockSafe(array $lock): bool {
    $matches = array_values(array_filter($lock['packages'] ?? [], static fn($p) => ($p['name'] ?? null) === 'laravel/framework'));
    if (count($matches) !== 1) return false;
    $version = $matches[0]['version'] ?? '';
    return is_string($version) && preg_match('/^v?13\.\d+\.\d+$/D', $version) === 1
        && version_compare(ltrim($version, 'v'), '13.46.0', '>=');
}
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    try {
        $path = $argv[1] ?? dirname(__DIR__).'/composer.lock';
        if (!is_file($path)) throw new RuntimeException('Lock tidak tersedia');
        $lock = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        if (!frameworkLockSafe($lock)) throw new RuntimeException('Framework tidak memenuhi baseline stabil 13.46.0');
        echo "PASS: baseline GHSA-hr84-34m6-4g4j dan GHSA-mgcq-m6gm-6rf9; audit lengkap tetap wajib.\n";
    } catch (Throwable $e) { fwrite(STDERR, "BLOCKED: pemeriksaan framework gagal.\n"); exit(1); }
}
