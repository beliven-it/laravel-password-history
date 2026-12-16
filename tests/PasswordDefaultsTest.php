<?php

use Beliven\PasswordHistory\PasswordHistory;
use Beliven\PasswordHistory\PasswordHistoryServiceProvider;
use Beliven\PasswordHistory\Rules\HasPasswordInHistory;
use Beliven\PasswordHistory\Rules\PasswordDefaults;
use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Validation\Rule;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class ApplicationPasswordPolicy extends ServiceProvider
{
    public static Password $policy;

    public function boot(): void
    {
        self::$policy = Password::min(12)->mixedCase()->numbers()->symbols()->rules(['not_regex:/Forbidden/']);
        Password::defaults(fn () => self::$policy);
    }
}

trait UsesApplicationPasswordPolicy
{
    protected function getPackageProviders($app)
    {
        return [...parent::getPackageProviders($app), ApplicationPasswordPolicy::class];
    }
}

uses(UsesApplicationPasswordPolicy::class);

afterEach(function () {
    Password::$defaultCallback = null;
});

it('automatically renders reuse on the nested form field after app providers configure the policy', function () {
    $user = AuthenticatableModel::create(['password' => 'Existing-Secret-1!']);
    $this->actingAs($user);

    $validator = Validator::make(['data' => ['password' => 'Existing-Secret-1!']], ['data.password' => [Password::default()]]);

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->first('data.password'))->toBe('Password already in history')
        ->and($validator->errors()->has('password'))->toBeFalse();
});

it('accepts a fresh password through the default policy', function () {
    $user = AuthenticatableModel::create(['password' => 'Existing-Secret-1!']);
    $this->actingAs($user);

    expect(Validator::make(['password' => 'Fresh-Secret-2!'], ['password' => [Password::default()]])->passes())->toBeTrue();
});

it('preserves a shared policy object and its custom rules without mutating it', function () {
    $user = AuthenticatableModel::create(['password' => 'Existing-Secret-1!']);
    $this->actingAs($user);
    $policy = ApplicationPasswordPolicy::$policy;
    Password::defaults(new PasswordDefaults($policy));

    foreach (['Short-1!', 'missing-symbols-12', 'Forbidden-Secret-1!'] as $password) {
        expect(Validator::make(['password' => $password], ['password' => [Password::default()]])->fails())->toBeTrue();
    }

    expect(Validator::make(['password' => 'Fresh-Secret-2!'], ['password' => [Password::default()]])->passes())->toBeTrue()
        ->and(Validator::make(['password' => 'Existing-Secret-1!'], ['password' => [Password::default()]])->fails())->toBeTrue()
        ->and(Validator::make(['password' => 'Existing-Secret-1!'], ['password' => [$policy]])->passes())->toBeTrue();
});

it('resolves the current authenticated user each time defaults are built', function () {
    $first = AuthenticatableModel::create(['password' => 'First-Secret-1!']);
    $second = AuthenticatableModel::create(['password' => 'Second-Secret-2!']);
    $this->actingAs($first);
    expect(Validator::make(['password' => 'First-Secret-1!'], ['password' => [Password::default()]])->fails())->toBeTrue();

    $this->actingAs($second);
    expect(Validator::make(['password' => 'First-Secret-1!'], ['password' => [Password::default()]])->passes())->toBeTrue()
        ->and(Validator::make(['password' => 'Second-Secret-2!'], ['password' => [Password::default()]])->fails())->toBeTrue();
});

it('keeps the app policy for guests and users without the trait', function () {
    expect(Validator::make(['password' => 'Fresh-Secret-2!'], ['password' => [Password::default()]])->passes())->toBeTrue();

    $user = new class extends TestModel implements Illuminate\Contracts\Auth\Authenticatable
    {
        use Authenticatable;
    };
    $user->forceFill(['password' => 'Existing-Secret-1!'])->save();
    (new PasswordHistory)->addPasswordToHistory($user, 'Existing-Secret-1!');
    $this->actingAs($user);

    expect(Validator::make(['password' => 'Existing-Secret-1!'], ['password' => [Password::default()]])->passes())->toBeTrue();
});

it('can disable automatic registration without losing the app policy', function () {
    config(['password-history.register_default_rule' => false]);
    Password::defaults(ApplicationPasswordPolicy::$policy);
    app()->register(PasswordHistoryServiceProvider::class, force: true);
    $user = AuthenticatableModel::create(['password' => 'Existing-Secret-1!']);
    $this->actingAs($user);

    expect(Validator::make(['password' => 'Existing-Secret-1!'], ['password' => [Password::default()]])->passes())->toBeTrue()
        ->and(Validator::make(['password' => 'Short-1!'], ['password' => [Password::default()]])->fails())->toBeTrue();
});

it('keeps Laravels minimum and adds history validation when no app policy exists', function () {
    Password::defaults(new PasswordDefaults(null));
    $user = AuthenticatableModel::create(['password' => 'Existing-1!']);
    $this->actingAs($user);

    expect(Validator::make(['password' => 'Existing-1!'], ['password' => [Password::default()]])->fails())->toBeTrue()
        ->and(Validator::make(['password' => 'Fresh-2!'], ['password' => [Password::default()]])->passes())->toBeTrue()
        ->and(Validator::make(['password' => 'Short1!'], ['password' => [Password::default()]])->fails())->toBeTrue();
});

it('honors an explicit history rule for a target user instead of checking the admin', function () {
    $admin = AuthenticatableModel::create(['password' => 'Admin-Secret-1!']);
    $target = AuthenticatableModel::create(['password' => 'Target-Secret-2!']);
    $this->actingAs($admin);
    ApplicationPasswordPolicy::$policy->rules([new HasPasswordInHistory($target)]);

    expect(Validator::make(['password' => 'Admin-Secret-1!'], ['password' => [Password::default()]])->passes())->toBeTrue()
        ->and(Validator::make(['password' => 'Target-Secret-2!'], ['password' => [Password::default()]])->fails())->toBeTrue();
});

it('preserves callbacks that return a different validation rule', function () {
    Password::defaults(new PasswordDefaults(fn () => new class implements Rule
    {
        public function passes($attribute, $value): bool
        {
            return $value === 'custom';
        }

        public function message(): string
        {
            return 'The custom policy rejected this password.';
        }
    }));

    expect(Validator::make(['password' => 'custom'], ['password' => [Password::default()]])->passes())->toBeTrue()
        ->and(Validator::make(['password' => 'Fresh-Secret-2!'], ['password' => [Password::default()]])->fails())->toBeTrue();
});

it('reads automatic registration as a boolean from the environment', function (string $value, bool $expected) {
    $env = Env::getRepository();
    $key = 'PASSWORD_HISTORY_REGISTER_DEFAULT_RULE';
    $previous = $env->get($key);
    $env->clear($key);
    $env->set($key, $value);

    try {
        $config = require __DIR__ . '/../config/password-history.php';
        expect($config['register_default_rule'])->toBe($expected);
    } finally {
        $env->clear($key);
        if ($previous !== null) {
            $env->set($key, $previous);
        }
    }
})->with([
    'true'  => ['true', true],
    'false' => ['false', false],
    'one'   => ['1', true],
    'zero'  => ['0', false],
]);
