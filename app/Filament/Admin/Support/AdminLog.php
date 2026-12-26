<?php

namespace App\Filament\Admin\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

/** Admin actions go to the server log, with ids only: no names or addresses. */
class AdminLog
{
    public static function write(string $what, ?Model $target = null): void
    {
        Log::info("Admin: {$what}", [
            'admin' => auth()->id(),
            'target' => $target === null ? null : class_basename($target).' '.$target->getKey(),
        ]);
    }
}
