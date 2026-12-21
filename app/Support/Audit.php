<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

final class Audit
{
    public static function record(string $module, string $action, ?int $subject = null, array $changes = []): void
    {
        $user = auth()->user();
        DB::table('events')->insert(['user_id' => $user->id, 'actor' => $user->name, 'roles' => $user->roleLabel(),
            'module' => $module, 'action' => $action, 'subject' => $subject, 'ip' => request()->ip(),
            'changes' => $changes ? json_encode($changes, JSON_THROW_ON_ERROR) : null, 'created_at' => now()]);
    }
}
