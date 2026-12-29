<?php

namespace App\Modules\OpenRouter\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A person's own OpenRouter key (encrypted, never shown again) and the model they chose. */
#[Table('openrouter_connections')]
#[Fillable(['user_id', 'api_key', 'model', 'consented_at'])]
#[Hidden(['api_key'])]
class OpenRouterConnection extends Model
{
    protected function casts(): array
    {
        return [
            'api_key' => 'encrypted',
            'consented_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function of(User $user): ?self
    {
        return self::query()->where('user_id', $user->getKey())->first();
    }
}
