<?php

namespace Beliven\PasswordHistory\Rules;

use Beliven\PasswordHistory\Traits\HasPasswordHistory;
use Illuminate\Contracts\Validation\Rule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rules\Password;
use ReflectionProperty;

class PasswordDefaults
{
    /** @param Password|callable|null $default */
    public function __construct(private mixed $default) {}

    // Laravel also accepts a custom legacy validation rule from the application's callback.
    public function __invoke(): object
    {
        $default = is_callable($this->default) ? ($this->default)() : $this->default;
        if ($default instanceof Rule && !$default instanceof Password) {
            return $default;
        }

        $policy = $default instanceof Password ? clone $default : Password::min(8);
        // Laravel 12.0 has no public accessor for the policy's existing custom rules.
        $rules = (new ReflectionProperty(Password::class, 'customRules'))->getValue($policy);
        $rules = is_array($rules) ? $rules : [];

        foreach ($rules as $rule) {
            // An explicit rule can target a different user, for example in an admin form.
            if ($rule instanceof HasPasswordInHistory) {
                return $policy;
            }
        }

        $user = auth()->user();
        $model = $user instanceof Model && in_array(HasPasswordHistory::class, class_uses_recursive($user), true)
            ? $user
            : null;

        return $policy->rules([...$rules, new HasPasswordInHistory($model)]);
    }
}
