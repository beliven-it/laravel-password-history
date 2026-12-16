<?php

use Beliven\PasswordHistory\Exceptions\PasswordInHistoryException;
use Beliven\PasswordHistory\Models\PasswordHash;
use Illuminate\Database\Eloquent\Relations\Relation;

afterEach(function () {
    Relation::morphMap([], false);
    Relation::requireMorphMap(false);
});

it('finds the history of a model registered in a morph map', function () {
    Relation::enforceMorphMap(['user' => TestModelWithTrait::class]);

    $model = new TestModelWithTrait;
    $model->password = 'password';
    $model->save();

    expect(PasswordHash::byModel($model)->count())->toBe(1)
        ->and($model->hasPasswordInHistory('password'))->toBeTrue();
});

it('rejects a reused password of a model registered in a morph map', function () {
    Relation::enforceMorphMap(['user' => TestModelWithTrait::class]);

    $model = new TestModelWithTrait;
    $model->password = 'password';
    $model->save();

    $model->password = 'password';
    $model->save();
})->throws(PasswordInHistoryException::class);

it('finds the history of a model with a custom primary key', function () {
    $model = new CustomKeyModel;
    $model->password = 'password';
    $model->save();

    expect(PasswordHash::byModel($model)->count())->toBe(1)
        ->and($model->hasPasswordInHistory('password'))->toBeTrue();
});
