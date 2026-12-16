<?php

namespace Beliven\PasswordHistory\Rules;

use Beliven\PasswordHistory\Facades\PasswordHistory;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;

class HasPasswordInHistory implements ValidationRule
{
    public function __construct(private ?Model $model) {}

    public function validate(string $attribute, #[\SensitiveParameter] mixed $value, Closure $fail): void
    {
        // Type checks belong to the `string` rule, which runs anyway because rules do not bail by default.
        if ($this->model === null || !is_string($value)) {
            return;
        }

        if (PasswordHistory::hasPasswordInHistory($this->model, $value)) {
            $fail(__('Password already in history'));
        }
    }
}
