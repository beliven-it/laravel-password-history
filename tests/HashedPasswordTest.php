<?php

use Beliven\PasswordHistory\Exceptions\PasswordAlreadyHashedException;
use Beliven\PasswordHistory\Models\PasswordHash;
use Beliven\PasswordHistory\PasswordHistory;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;

function savedWithPassword(string $password): TestModelWithTrait
{
    $model = new TestModelWithTrait;
    $model->password = $password;
    $model->save();

    return $model;
}

it('rejects an already hashed password on update', function () {
    $model = savedWithPassword('password');

    $model->password = Hash::make('new-password');

    expect(fn () => $model->save())->toThrow(PasswordAlreadyHashedException::class)
        ->and(Hash::check('password', $model->fresh()->password))->toBeTrue();
});

it('accepts an already hashed password on create', function () {
    $model = savedWithPassword(Hash::make('password'));

    expect($model->exists)->toBeTrue()
        ->and(PasswordHash::byModel($model)->count())->toBe(0);
});

it('accepts an already hashed password on update when the check is disabled', function () {
    Config::set('password-history.reject_hashed_updates', false);
    $model = savedWithPassword('password');

    $model->password = Hash::make('new-password');
    $model->save();

    expect(Hash::check('new-password', $model->fresh()->password))->toBeTrue();
});

it('still allows clearing the password', function () {
    $model = savedWithPassword('password');

    $model->password = null;
    $model->save();

    expect($model->fresh()->password)->toBeNull();
});

it('rejects an already hashed password passed to the service', function () {
    (new PasswordHistory)->addPasswordToHistory(TestModel::create(), Hash::make('password'));
})->throws(PasswordAlreadyHashedException::class);
