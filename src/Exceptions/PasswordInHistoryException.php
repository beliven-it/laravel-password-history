<?php

namespace Beliven\PasswordHistory\Exceptions;

use Beliven\PasswordHistory\Entities\Enums\DomainErrorsEnum;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

// Any exception handler, Livewire included, already renders a validation error on the field and never reports it.
class PasswordInHistoryException extends ValidationException
{
    public function __construct(public readonly string $attribute = 'password')
    {
        $validator = Validator::make([], []);
        $validator->errors()->add($attribute, __(DomainErrorsEnum::PASSWORD_IN_HISTORY->message()));

        parent::__construct($validator);
    }
}
