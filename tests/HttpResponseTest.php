<?php

use Beliven\PasswordHistory\Exceptions\PasswordInHistoryException;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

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

it('answers 422 even when the exception handler is decorated', function () {
    $inner = app(ExceptionHandler::class);
    app()->instance(ExceptionHandler::class, new class($inner) implements ExceptionHandler
    {
        public function __construct(private ExceptionHandler $inner) {}

        public function report(Throwable $e): void
        {
            $this->inner->report($e);
        }

        public function shouldReport(Throwable $e): bool
        {
            return $this->inner->shouldReport($e);
        }

        public function render($request, Throwable $e)
        {
            return $this->inner->render($request, $e);
        }

        public function renderForConsole($output, Throwable $e): void
        {
            $this->inner->renderForConsole($output, $e);
        }
    });

    $this->postJson('/password/' . TestModelWithTrait::class)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('password');
});

it('is a validation exception that is never reported', function () {
    $exception = new PasswordInHistoryException('secret');

    expect($exception)->toBeInstanceOf(ValidationException::class)
        ->and($exception->errors())->toBe(['secret' => ['Password already in history']])
        ->and(app(ExceptionHandler::class)->shouldReport($exception))->toBeFalse();
});
