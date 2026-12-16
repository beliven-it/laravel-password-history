<?php

namespace Beliven\PasswordHistory;

use Beliven\PasswordHistory\Exceptions\PasswordAlreadyHashedException;
use Beliven\PasswordHistory\Exceptions\PasswordInHistoryException;
use Beliven\PasswordHistory\Hashing\RecordingHashManager;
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

        $hash = Hash::make($newPassword);
        $manager = Hash::getFacadeRoot();

        if ($manager instanceof RecordingHashManager) {
            $manager->pullPlainText($hash);
        }

        return $this->recordHash($model, $hash);
    }

    // Takes a hash the caller already holds, typically the model's own, and skips the history check it already ran.
    public function recordHash(Model $model, string $hash): PasswordHash
    {
        return DB::transaction(function () use ($model, $hash) {
            $entry = new PasswordHash;
            $entry->hash = $hash;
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
