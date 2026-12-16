<?php

it('tracks a password hashed by a set mutator', function (string $class) {
    $model = new $class;
    $model->password = 'password';
    $model->save();

    $model->password = 'new-password';
    $model->save();

    expect($model->hasPasswordInHistory('password'))->toBeTrue()
        ->and($model->hasPasswordInHistory('new-password'))->toBeTrue();
})->with([
    'attribute mutator' => AttributeMutatorModel::class,
    'legacy mutator'    => LegacyMutatorModel::class,
]);

it('accepts a model with a password accessor only', function () {
    expect(new AccessorOnlyModel)->toBeInstanceOf(AccessorOnlyModel::class);
});
