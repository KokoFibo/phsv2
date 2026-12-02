<?php

namespace App\Support;

class Toast
{
    public static function ok(string $detail): array
    {
        return ['severity' => 'success', 'detail' => $detail];
    }

    public static function warn(string $detail): array
    {
        return ['severity' => 'warn', 'detail' => $detail];
    }

    public static function error(string $detail): array
    {
        return ['severity' => 'error', 'detail' => $detail];
    }
}
