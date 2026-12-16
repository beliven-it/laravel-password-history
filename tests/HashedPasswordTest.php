<?php

use Beliven\PasswordHistory\Exceptions\PasswordAlreadyHashedException;
use Beliven\PasswordHistory\Exceptions\PasswordInHistoryException;
use Beliven\PasswordHistory\Models\PasswordHash;
use Beliven\PasswordHistory\PasswordHistory;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;

function savedWithPassword(string $password): TestModelWithTrait
{
    $model = new TestModelWithTrait;
    $model->password = $password;
    $model->save();

    return $model;
}

function externalHash(string $password): string
{
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 4]);
}

describe('passwords hashed by Laravel', function () {
    it('records a password hashed with Hash::make() on update', function () {
        $model = savedWithPassword('password');

        $model->forceFill(['password' => Hash::make('new-password')])->save();

        expect($model->hasPasswordInHistory('new-password'))->toBeTrue()
            ->and(Hash::check('new-password', $model->fresh()->password))->toBeTrue();
    });

    it('records a password hashed with the bcrypt() helper on update', function () {
        $model = savedWithPassword('password');

        $model->password = bcrypt('new-password');
        $model->save();

        expect($model->hasPasswordInHistory('new-password'))->toBeTrue();
    });

    it('rejects a reused password that arrives hashed', function () {
        $model = savedWithPassword('password');

        $model->password = Hash::make('password');
        $model->save();
    })->throws(PasswordInHistoryException::class);

    it('records a password hashed with Hash::make() on create', function () {
        $model = savedWithPassword(Hash::make('password'));

        expect($model->hasPasswordInHistory('password'))->toBeTrue();
    });

    it('accepts the same hash on several created models, as factories do', function () {
        $hash = Hash::make('password');

        $models = collect(range(1, 3))->map(fn () => savedWithPassword($hash));

        expect($models->every->exists)->toBeTrue();
    });

    it('lets a rehash on login through without touching the history', function () {
        Config::set('hashing.bcrypt.rounds', 4);
        $user = new AuthenticatableModel;
        $user->password = 'password';
        $user->save();

        Config::set('hashing.bcrypt.rounds', 5);
        app('hash')->forgetDrivers();
        (new EloquentUserProvider(app('hash'), AuthenticatableModel::class))
            ->rehashPasswordIfRequired($user, ['password' => 'password']);

        expect(password_get_info($user->fresh()->password)['options']['cost'])->toBe(5)
            ->and(PasswordHash::byModel($user)->count())->toBe(1);
    });

    it('lets logging out other devices rehash the current password', function () {
        Config::set('auth.providers.users.model', AuthenticatableModel::class);
        $user = new AuthenticatableModel;
        $user->password = 'password';
        $user->save();
        $previousHash = $user->password;

        Auth::login($user);
        Auth::logoutOtherDevices('password');

        expect($user->fresh()->password)->not->toBe($previousHash)
            ->and(Hash::check('password', $user->fresh()->password))->toBeTrue()
            ->and(PasswordHash::byModel($user)->count())->toBe(1);
    });
});

describe('passwords hashed elsewhere', function () {
    it('rejects them on update', function () {
        $model = savedWithPassword('password');

        $model->password = externalHash('new-password');

        expect(fn () => $model->save())->toThrow(PasswordAlreadyHashedException::class)
            ->and(Hash::check('password', $model->fresh()->password))->toBeTrue();
    });

    it('accepts them on update when the check is disabled', function () {
        Config::set('password-history.reject_hashed_updates', false);
        $model = savedWithPassword('password');

        $model->password = externalHash('new-password');
        $model->save();

        expect(Hash::check('new-password', $model->fresh()->password))->toBeTrue();
    });

    it('accepts them on create without history', function () {
        $model = savedWithPassword(externalHash('password'));

        expect($model->exists)->toBeTrue()
            ->and(PasswordHash::byModel($model)->count())->toBe(0);
    });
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
