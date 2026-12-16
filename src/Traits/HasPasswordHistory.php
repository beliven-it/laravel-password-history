<?php

namespace Beliven\PasswordHistory\Traits;

use Beliven\PasswordHistory\Exceptions\PasswordAlreadyHashedException;
use Beliven\PasswordHistory\Exceptions\PasswordInHistoryException;
use Beliven\PasswordHistory\Facades\PasswordHistory;
use Beliven\PasswordHistory\Hashing\RecordingHashManager;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;

/**
 * @mixin Model
 */
trait HasPasswordHistory
{
    /** @var array{plain: string, hash: string}|null */
    private ?array $pendingPassword = null;

    public static function bootHasPasswordHistory(): void
    {
        static::updating(fn (self $model) => $model->guardPasswordChange());
        static::created(fn (self $model) => $model->recordPendingPassword());
        // A password saved quietly earlier is still pending: record only what this update wrote.
        static::updated(fn (self $model) => $model->recordPendingPassword($model->wasChanged($model->passwordHistoryColumn())));
        static::deleted(fn (self $model) => $model->clearPasswordHistory());
    }

    public function initializeHasPasswordHistory(): void
    {
        $this->mergeCasts([$this->passwordHistoryColumn() => 'hashed']);
    }

    public function passwordHistoryColumn(): string
    {
        return 'password';
    }

    public function hasPasswordInHistory(#[\SensitiveParameter] string $newPassword): bool
    {
        return PasswordHistory::hasPasswordInHistory($this, $newPassword);
    }

    /**
     * @param  string  $key
     * @param  mixed  $value
     * @return string|null
     */
    protected function castAttributeAsHashedString($key, #[\SensitiveParameter] $value)
    {
        $hashed = parent::castAttributeAsHashedString($key, $value);

        if ($key !== $this->passwordHistoryColumn()) {
            return $hashed;
        }

        if (is_string($value) && is_string($hashed) && $hashed !== $value) {
            $this->pendingPassword = ['plain' => $value, 'hash' => $hashed];
            // The trait keeps this plain text itself, so the copy the cast just left in the hash manager can go.
            $this->recordingHashManager()?->pullPlainText($hashed);
        } else {
            $this->pendingPassword = null;
        }

        return $hashed;
    }

    protected function guardPasswordChange(): void
    {
        if (!$this->isDirty($this->passwordHistoryColumn())) {
            return;
        }

        $plain = $this->pendingPlainPassword();

        if ($plain === null) {
            $plain = $this->recoverHashedPassword();

            if ($plain === null) {
                $this->guardExternalHashChange();

                return;
            }

            if ($this->isRehashOfOriginalPassword($plain)) {
                $this->pendingPassword = null;

                return;
            }
        }

        if (PasswordHistory::hasPasswordInHistory($this, $plain)) {
            throw new PasswordInHistoryException($this->passwordHistoryColumn());
        }
    }

    // Creation stays permissive because seeders and imports may carry hashes made outside the application.
    protected function guardExternalHashChange(): void
    {
        $stored = $this->attributes[$this->passwordHistoryColumn()] ?? null;

        if ($stored !== null && config('password-history.reject_hashed_updates', true)) {
            throw new PasswordAlreadyHashedException;
        }
    }

    protected function recordPendingPassword(bool $written = true): void
    {
        if ($this->pendingPlainPassword() === null) {
            $this->recoverHashedPassword();
        }

        $hash = $this->pendingPlainPassword() !== null ? $this->pendingPassword['hash'] ?? null : null;
        $this->pendingPassword = null;

        if ($hash === null || !$written) {
            return;
        }

        PasswordHistory::recordHash($this, $hash);
    }

    protected function clearPasswordHistory(): void
    {
        // A soft deleted model can be restored, so its history must survive until the row is gone.
        if (method_exists($this, 'isForceDeleting') && !$this->isForceDeleting()) {
            return;
        }

        PasswordHistory::clearHistory($this);
    }

    private function recoverHashedPassword(): ?string
    {
        $stored = $this->attributes[$this->passwordHistoryColumn()] ?? null;

        if (!is_string($stored)) {
            return null;
        }

        $plain = $this->recordingHashManager()?->pullPlainText($stored);

        if ($plain !== null) {
            $this->pendingPassword = ['plain' => $plain, 'hash' => $stored];
        }

        return $plain;
    }

    // Laravel rehashes the current password on login when the options change, and always when logging out other devices.
    private function isRehashOfOriginalPassword(#[\SensitiveParameter] string $plain): bool
    {
        $original = $this->getRawOriginal($this->passwordHistoryColumn());

        return is_string($original)
            && (Hash::needsRehash($original) || $this->isRehashedByUserProvider())
            && Hash::check($plain, $original);
    }

    // A user assigning their current password through Hash::make() must still be refused, so only the provider's rehash counts.
    private function isRehashedByUserProvider(): bool
    {
        foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS) as $frame) {
            if ($frame['function'] === 'rehashPasswordIfRequired' && isset($frame['class']) && is_a($frame['class'], UserProvider::class, true)) {
                return true;
            }
        }

        return false;
    }

    private function pendingPlainPassword(): ?string
    {
        // Assignments that skip the cast, such as null or setRawAttributes(), leave a stale entry behind.
        if ($this->pendingPassword === null || ($this->attributes[$this->passwordHistoryColumn()] ?? null) !== $this->pendingPassword['hash']) {
            return null;
        }

        return $this->pendingPassword['plain'];
    }

    private function recordingHashManager(): ?RecordingHashManager
    {
        $manager = Hash::getFacadeRoot();

        return $manager instanceof RecordingHashManager ? $manager : null;
    }
}
