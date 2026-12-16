<?php

use Beliven\PasswordHistory\Models\PasswordHash;
use Beliven\PasswordHistory\PasswordHistory;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Date;

beforeEach(function () {
    $this->service = new PasswordHistory;
    $this->model = TestModel::create();
});

it('trims the history down to a reduced depth', function () {
    Config::set('password-history.depth', 10);
    foreach (range(1, 6) as $i) {
        $this->service->addPasswordToHistory($this->model, "password-{$i}");
    }

    Config::set('password-history.depth', 2);
    $this->service->addPasswordToHistory($this->model, 'password-7');

    expect(PasswordHash::byModel($this->model)->count())->toBe(2)
        ->and($this->service->hasPasswordInHistory($this->model, 'password-6'))->toBeTrue()
        ->and($this->service->hasPasswordInHistory($this->model, 'password-7'))->toBeTrue();
});

it('keeps the newest password when entries share the same timestamp', function () {
    Config::set('password-history.depth', 2);
    Date::setTestNow('2026-01-01 10:00:00');

    $this->service->addPasswordToHistory($this->model, 'password-1');
    $this->service->addPasswordToHistory($this->model, 'password-2');
    PasswordHash::query()->update(['created_at' => '2026-01-01 10:00:00']);
    $this->service->addPasswordToHistory($this->model, 'password-3');

    Date::setTestNow();

    expect($this->service->hasPasswordInHistory($this->model, 'password-3'))->toBeTrue()
        ->and($this->service->hasPasswordInHistory($this->model, 'password-1'))->toBeFalse();
});

it('keeps every password when the depth is not positive', function (int $depth) {
    Config::set('password-history.depth', $depth);
    foreach (range(1, 4) as $i) {
        $this->service->addPasswordToHistory($this->model, "password-{$i}");
    }

    expect(PasswordHash::byModel($this->model)->count())->toBe(4);
})->with([0, -1]);
