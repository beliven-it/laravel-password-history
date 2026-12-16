<?php

use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::post('/password/{class}', function (string $class) {
        $model = new $class;
        $model->forceFill([$model->passwordHistoryColumn() => 'password'])->save();
        $model->forceFill([$model->passwordHistoryColumn() => 'password'])->save();
    });
});

it('answers a reused password with a validation error on the password field', function () {
    $this->postJson('/password/' . TestModelWithTrait::class)
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['password' => 'Password already in history']);
});

it('reports the validation error on a custom password column', function () {
    $this->postJson('/password/' . CustomColumnModel::class)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('secret');
});

it('redirects back with the error on a web request', function () {
    $this->from('/profile')
        ->post('/password/' . TestModelWithTrait::class)
        ->assertRedirect('/profile')
        ->assertSessionHasErrors('password');
});
