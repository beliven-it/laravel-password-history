<?php

it('refuses a model that mutates the password column', function (string $class) {
    new $class;
})->with([
    'attribute mutator' => AttributeMutatorModel::class,
    'legacy mutator'    => LegacyMutatorModel::class,
])->throws(LogicException::class, 'hashed cast');

it('accepts a model with a password accessor only', function () {
    expect(new AccessorOnlyModel)->toBeInstanceOf(AccessorOnlyModel::class);
});
