<?php

namespace Beliven\PasswordHistory;

use Beliven\PasswordHistory\Exceptions\PasswordAlreadyHashedException;
use Beliven\PasswordHistory\Exceptions\PasswordInHistoryException;
use Beliven\PasswordHistory\Models\PasswordHash;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PasswordHistory
{
    public function hasPasswordInHistory(Model $model, #[\SensitiveParameter] string $newPassword): bool
    {
        return PasswordHash::byModel($model)
            ->pluck('hash')
            ->contains(fn (string $hash) => Hash::check($newPassword, $hash));
    }

    public function addPasswordToHistory(Model $model, #[\SensitiveParameter] string $newPassword): PasswordHash
    {
        if (Hash::isHashed($newPassword)) {
            throw new PasswordAlreadyHashedException;
        }

        if ($this->hasPasswordInHistory($model, $newPassword)) {
            throw new PasswordInHistoryException;
        }

        return $this->recordPassword($model, $newPassword);
    }

    // Skips the history check so callers that already ran it do not pay the hash comparisons twice.
    public function recordPassword(Model $model, #[\SensitiveParameter] string $newPassword): PasswordHash
    {
        return DB::transaction(function () use ($model, $newPassword) {
            $entry = new PasswordHash;
            $entry->hash = Hash::make($newPassword);
            $entry->model()->associate($model);
            $entry->save();

            $this->trimHistory($model);

            return $entry;
        });
    }

    public function clearHistory(Model $model): void
    {
        PasswordHash::byModel($model)->delete();
    }

    private function trimHistory(Model $model): void
    {
        $depth = (int) config('password-history.depth');

        if ($depth <= 0) {
            return;
        }

        $kept = PasswordHash::byModel($model)
            ->orderByDesc('id')
            ->limit($depth)
            ->pluck('id');

        PasswordHash::byModel($model)
            ->whereNotIn('id', $kept)
            ->delete();
    }
}
