<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

final class Audit
{
    /** Hanya mencatat siapa, apa, dan kapan. Jangan menaruh nilai pribadi di sini. */
    public static function log(string $action, string $resource, ?int $id = null, ?int $userId = null): void
    {
        DB::table('silisda_audit')->insert([
            'user_id' => $userId ?? auth()->id(),
            'action' => $action,
            'resource' => $resource,
            'resource_id' => $id,
            'created_at' => now(),
        ]);
    }
}
