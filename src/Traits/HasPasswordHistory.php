<?php

namespace Beliven\PasswordHistory\Traits;

use Beliven\PasswordHistory\Exceptions\PasswordAlreadyHashedException;
use Beliven\PasswordHistory\Exceptions\PasswordInHistoryException;
use Beliven\PasswordHistory\Facades\PasswordHistory;
use Illuminate\Database\Eloquent\Model;
use LogicException;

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
        $column = $this->passwordHistoryColumn();

        // A set mutator runs instead of the cast, so the plain password would never reach the history.
        if ($this->hasSetMutator($column) || $this->hasAttributeSetMutator($column)) {
            throw new LogicException(sprintf(
                '%s mutates the [%s] attribute, which bypasses the password history. Remove the mutator: %s applies the hashed cast itself.',
                static::class,
                $column,
                HasPasswordHistory::class,
            ));
        }

        $this->mergeCasts([$column => 'hashed']);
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

        if ($key === $this->passwordHistoryColumn()) {
            $this->pendingPassword = is_string($value) && is_string($hashed) && $hashed !== $value
                ? ['plain' => $value, 'hash' => $hashed]
                : null;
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
            $this->guardHashedPasswordChange();

            return;
        }

        if (PasswordHistory::hasPasswordInHistory($this, $plain)) {
            throw new PasswordInHistoryException($this->passwordHistoryColumn());
        }
    }

    // Creation stays permissive because factories and seeders commonly assign Hash::make() values.
    protected function guardHashedPasswordChange(): void
    {
        $stored = $this->attributes[$this->passwordHistoryColumn()] ?? null;

        if ($stored !== null && config('password-history.reject_hashed_updates', true)) {
            throw new PasswordAlreadyHashedException;
        }
    }

    protected function recordPendingPassword(bool $written = true): void
    {
        $plain = $this->pendingPlainPassword();
        $this->pendingPassword = null;

        if ($plain === null || !$written) {
            return;
        }

        PasswordHistory::recordPassword($this, $plain);
    }

    protected function clearPasswordHistory(): void
    {
        // A soft deleted model can be restored, so its history must survive until the row is gone.
        if (method_exists($this, 'isForceDeleting') && !$this->isForceDeleting()) {
            return;
        }

        PasswordHistory::clearHistory($this);
    }

    private function pendingPlainPassword(): ?string
    {
        // Assignments that skip the cast, such as null or setRawAttributes(), leave a stale entry behind.
        if ($this->pendingPassword === null || ($this->attributes[$this->passwordHistoryColumn()] ?? null) !== $this->pendingPassword['hash']) {
            return null;
        }

        return $this->pendingPassword['plain'];
    }
}
