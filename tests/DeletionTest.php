<?php

use Beliven\PasswordHistory\Models\PasswordHash;

it('removes the history when the model is deleted', function () {
    $model = new TestModelWithTrait;
    $model->password = 'password';
    $model->save();

    $model->delete();

    expect(PasswordHash::count())->toBe(0);
});

it('keeps the history of a soft deleted model until it is force deleted', function () {
    $model = new SoftDeletingModel;
    $model->password = 'password';
    $model->save();

    $model->delete();
    expect(PasswordHash::count())->toBe(1);

    $model->forceDelete();
    expect(PasswordHash::count())->toBe(0);
});

it('leaves the history of other models untouched', function () {
    $kept = new TestModelWithTrait;
    $kept->password = 'password';
    $kept->save();

    $deleted = new TestModelWithTrait;
    $deleted->password = 'password';
    $deleted->save();
    $deleted->delete();

    expect(PasswordHash::byModel($kept)->count())->toBe(1);
});
