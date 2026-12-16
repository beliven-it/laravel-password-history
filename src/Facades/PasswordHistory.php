<?php

namespace Beliven\PasswordHistory\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static bool hasPasswordInHistory(\Illuminate\Database\Eloquent\Model $model, string $newPassword)
 * @method static \Beliven\PasswordHistory\Models\PasswordHash|null addPasswordToHistory(\Illuminate\Database\Eloquent\Model $model, string $newPassword)
 * @method static \Beliven\PasswordHistory\Models\PasswordHash recordPassword(\Illuminate\Database\Eloquent\Model $model, string $newPassword)
 * @method static void clearHistory(\Illuminate\Database\Eloquent\Model $model)
 *
 * @see \Beliven\PasswordHistory\PasswordHistory
 */
class PasswordHistory extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Beliven\PasswordHistory\PasswordHistory::class;
    }
}
