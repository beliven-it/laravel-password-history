<?php

use Beliven\PasswordHistory\Models\PasswordHash;
use Illuminate\Support\Facades\Hash;

it('allows clearing a password that was set in plain text', function () {
    $model = new TestModelWithTrait;
    $model->password = 'password';
    $model->save();

    $model->password = null;
    $model->save();

    expect($model->fresh()->password)->toBeNull()
        ->and(PasswordHash::byModel($model)->count())->toBe(1);
});

it('does not keep the plain text password on the model after saving', function () {
    $model = new TestModelWithTrait;
    $model->password = 'plain-text-secret';
    $model->save();

    $model->password = 'another-plain-text-secret';
    $model->save();

    $values = array_values((array) $model);

    expect($values)->not->toContain('plain-text-secret')
        ->and($values)->not->toContain('another-plain-text-secret');
});

it('does not record a password when the update is cancelled', function () {
    $model = new TestModelWithTrait;
    $model->password = 'password';
    $model->save();

    TestModelWithTrait::updating(fn () => false);

    $model->password = 'new-password';
    $model->save();

    expect($model->hasPasswordInHistory('new-password'))->toBeFalse();
});

it('tracks a custom password column', function () {
    $model = new CustomColumnModel;
    $model->secret = 'password';
    $model->save();

    expect(Hash::check('password', $model->secret))->toBeTrue()
        ->and($model->hasPasswordInHistory('password'))->toBeTrue();
});

it('ignores other hashed attributes', function () {
    $model = new OtherHashedAttributeModel;
    $model->password = 'password';
    $model->name = 'not-a-password';
    $model->save();

    expect($model->hasPasswordInHistory('password'))->toBeTrue()
        ->and($model->hasPasswordInHistory('not-a-password'))->toBeFalse();
});

it('does not record a password saved quietly on a later save', function () {
    $model = new TestModelWithTrait;
    $model->password = 'password';
    $model->save();

    $model->password = 'quiet-password';
    $model->saveQuietly();

    $model->name = 'changed';
    $model->save();

    expect($model->hasPasswordInHistory('quiet-password'))->toBeFalse();
});
