<?php

namespace Beliven\PasswordHistory\Exceptions;

use Beliven\PasswordHistory\Entities\Enums\DomainErrorsEnum;

class PasswordInHistoryException extends BaseException
{
    public function __construct(public readonly string $attribute = 'password')
    {
        parent::__construct(DomainErrorsEnum::PASSWORD_IN_HISTORY);
    }
}
