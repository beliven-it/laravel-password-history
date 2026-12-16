<?php

use Beliven\PasswordHistory\Entities\Enums\DomainErrorsEnum;
use Beliven\PasswordHistory\PasswordHistory;
use Beliven\PasswordHistory\Rules\HasPasswordInHistory;
use Illuminate\Support\Facades\Validator;

function passwordUsedBy(TestModelWithTrait $model, string $password): TestModelWithTrait
{
    $model->password = $password;
    $model->save();

    return $model;
}

it('fails when the password is in the history', function () {
    $model = passwordUsedBy(new TestModelWithTrait, 'password');

    $validator = Validator::make(['password' => 'password'], ['password' => [new HasPasswordInHistory($model)]]);

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->first('password'))->toBe(DomainErrorsEnum::PASSWORD_IN_HISTORY->message());
});

it('passes when the password is not in the history', function () {
    $model = passwordUsedBy(new TestModelWithTrait, 'password');

    $validator = Validator::make(['password' => 'another-password'], ['password' => [new HasPasswordInHistory($model)]]);

    expect($validator->passes())->toBeTrue();
});

it('ignores a value that is not a string', function (mixed $value) {
    $model = passwordUsedBy(new TestModelWithTrait, 'password');

    $validator = Validator::make(['password' => $value], ['password' => [new HasPasswordInHistory($model)]]);

    expect($validator->passes())->toBeTrue();
})->with([
    'array'   => [['password']],
    'integer' => [12345678],
]);

it('passes when there is no model to check', function () {
    $validator = Validator::make(['password' => 'password'], ['password' => [new HasPasswordInHistory(null)]]);

    expect($validator->passes())->toBeTrue();
});

it('checks a model that does not use the trait', function () {
    $model = TestModel::create();
    (new PasswordHistory)->addPasswordToHistory($model, 'password');

    $validator = Validator::make(['password' => 'password'], ['password' => [new HasPasswordInHistory($model)]]);

    expect($validator->fails())->toBeTrue();
});
