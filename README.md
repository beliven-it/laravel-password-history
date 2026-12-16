# Laravel Password History

<br>
<p align="center"><img src="./repo/banner.png" /></p>
<br>
    
<p align="center">

[![Latest Version on Packagist](https://img.shields.io/packagist/v/beliven-it/laravel-password-history.svg?style=for-the-badge&labelColor=2a2c2e&color=0fbccd)](https://packagist.org/packages/beliven-it/laravel-password-history)
[![GitHub Tests Action Status](https://img.shields.io/github/actions/workflow/status/beliven-it/laravel-password-history/run-tests.yml?branch=main&label=tests&style=for-the-badge&labelColor=2a2c2e&color=0fbccd)](https://github.com/beliven-it/laravel-password-history/actions?query=workflow%3Arun-tests+branch%3Amain)
[![GitHub Code Style Action Status](https://img.shields.io/github/actions/workflow/status/beliven-it/laravel-password-history/fix-php-code-style-issues.yml?branch=main&label=code%20style&style=for-the-badge&labelColor=2a2c2e&color=0fbccd)](https://github.com/beliven-it/laravel-password-history/actions?query=workflow%3A"Fix+PHP+code+style+issues"+branch%3Amain)
[![Total Downloads](https://img.shields.io/packagist/dt/beliven-it/laravel-password-history.svg?style=for-the-badge&labelColor=2a2c2e&color=0fbccd)](https://packagist.org/packages/beliven-it/laravel-password-history)

</p>

This package keeps the last passwords of a model, usually `User`, and refuses a new password that is already in that history.

Add the trait and keep setting passwords the way your application already does, in plain text or through `Hash::make()`, Nova, Filament or a starter kit: the package checks each new password against the history, stores it and trims the old entries.

## Requirements

- PHP 8.3 or later
- Laravel 12 or 13

## Installation

You can install the package via composer:

```bash
composer require beliven-it/laravel-password-history
```

You can publish and run the migrations with:

```bash
php artisan vendor:publish --tag="password-history-migrations"
php artisan migrate
```

You can publish the config file with:

```bash
php artisan vendor:publish --tag="password-history-config"
```

This is the contents of the published config file:

```php
return [
    // Number of previous passwords remembered per model. Zero or a negative value keeps them all.
    'depth' => (int) env('PASSWORD_HISTORY_DEPTH', 10),

    // A hash made outside this application cannot be compared with the history, so changing to one is refused.
    'reject_hashed_updates' => (bool) env('PASSWORD_HISTORY_REJECT_HASHED_UPDATES', true),
];
```

The history includes the current password, so with a depth of 10 a user cannot reuse any of their last 10 passwords.

## Usage

Add the trait to your model:

```php
<?php

namespace App\Models;

use Beliven\PasswordHistory\Traits\HasPasswordHistory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasPasswordHistory;
}
```

Then set passwords through any Eloquent path, hashed or not:

```php
$user->password = $request->password;
$user->save();

$user->update(['password' => $request->password]);

$user->forceFill(['password' => Hash::make($request->password)])->save();

User::create(['email' => $email, 'password' => $password]);
```

The trait applies the `hashed` cast to the password column by itself. You do not need to declare it, and keeping `'password' => 'hashed'` in your model is harmless. Set mutators that hash the password with `Hash::make()` or `bcrypt()` keep working too.

### Validation rule

The package automatically adds history validation to Laravel's `Password::default()` and `Password::defaults()` rules. This makes forms such as Filament's edit profile show a reused password error under their own field, including nested fields such as `data.password`. The application's existing password policy and custom rules are preserved.

This automatic rule checks the currently authenticated user of the default auth guard, and only when that model uses `HasPasswordHistory`. Guests and models without the trait keep the application's password policy. The user is resolved each time the default rule is built.

If the default policy is also used to change **other users'** passwords, set `password-history.register_default_rule` to `false` (or `PASSWORD_HISTORY_REGISTER_DEFAULT_RULE=false` in `.env`) and pass the target model to `HasPasswordInHistory` explicitly. Do the same for forms using a different auth guard. Guest password reset forms can also use an explicit rule with the user resolved by the password broker; the trait still blocks reuse on save either way.

The rule reports a reused password together with the other validation errors of the form:

```php
use Beliven\PasswordHistory\Rules\HasPasswordInHistory;
use Illuminate\Validation\Rules\Password;

public function rules(): array
{
    return [
        'current_password' => ['required', 'current_password'],
        'password'         => [
            'required',
            'confirmed',
            'string',
            Password::min(8)->mixedCase()->numbers()->symbols()->uncompromised(),
            new HasPasswordInHistory($this->user()),
        ],
    ];
}
```

Saving a reused password still throws `PasswordInHistoryException`, which Laravel renders as a validation error on the model's password column (a 422 response for JSON requests, a redirect back with errors otherwise). Forms with a different state path need default-policy validation or an explicit rule to display that error next to the correct field.

### Hashed passwords

A password hash carries a random salt, so it cannot be compared with the history: the package needs the plain text. Nova, Filament and the starter kits hash the password before it reaches the model, so the package replaces Laravel's hash manager with a subclass that remembers the plain text behind the last few hashes it produced. When the model receives one of those hashes, the trait takes the plain text back and checks it as usual.

The plain text stays in memory only as long as the request already holds it: each entry is handed out once, only the 5 most recent are kept, and all of them are dropped when the request, job or console command ends.

| Situation | Behaviour |
|---|---|
| A hash made by `Hash::make()` or `bcrypt()` in the same request | Checked and recorded like a plain password |
| Laravel rehashing the current password on login or in `Auth::logoutOtherDevices()` | Accepted without touching the history |
| Updating to a hash made elsewhere (an import, another system) | `PasswordAlreadyHashedException`, unless `reject_hashed_updates` is `false` |
| Creating a model with a hash made elsewhere | Accepted without history |

If your application binds its own hash manager, the package leaves it in place, and every hashed password is treated as made elsewhere.

### Custom password column

Override `passwordHistoryColumn()` when the password is not stored in `password`:

```php
public function passwordHistoryColumn(): string
{
    return 'secret';
}
```

### UUID or ULID keys

The migration uses `morphs()`, which expects integer keys. For models with UUID or ULID keys, replace it with `uuidMorphs('model')` or `ulidMorphs('model')` in the published migration before running it.

### Deleting models

Deleting a model removes its history. A soft deleted model keeps it until it is force deleted, so a restored model keeps its history.

### What is not tracked

The history relies on model events, so changes that skip them are not checked or recorded: `saveQuietly()`, `updateQuietly()`, query builder updates such as `User::whereKey($id)->update([...])`, and raw queries.

Each check compares the new password with every stored hash, and each comparison costs as much as a login. Keep the depth reasonable, especially with an unlimited history.

## Upgrading from 1.x

- PHP 8.3 and Laravel 12 are now the minimum versions.
- Laravel's default password policy now includes history validation for the authenticated trait user. Apps that use that same policy to edit other users' passwords should disable `password-history.register_default_rule` and add a rule targeting the correct model.
- Override `passwordHistoryColumn()` to customize the password column; the former `password_field_column` trait property is no longer used.
- Passwords hashed with `Hash::make()` or `bcrypt()` before reaching the model are now checked and recorded, where 1.x skipped them silently. Updating to a hash made outside the application throws `PasswordAlreadyHashedException`, unless `reject_hashed_updates` is `false`.
- The `hash` binding resolves to `Beliven\PasswordHistory\Hashing\RecordingHashManager`, a subclass of `Illuminate\Hashing\HashManager`.
- `PasswordHistory::addPasswordToHistory()` throws `PasswordAlreadyHashedException` for a hashed value instead of returning `null`.
- `PasswordInHistoryException` extends `Illuminate\Validation\ValidationException` instead of `BaseException`, so a reused password answers 422 with a validation error instead of a 400 response, and it is no longer reported.
- For models registered in a morph map, 1.x stored the history but never found it, so it was never checked or trimmed. It is now: entries saved meanwhile count towards the history and are trimmed at the next password change.

## Testing

```bash
composer test
```

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Contributing

Please see [CONTRIBUTING](https://github.com/beliven-it/.github/blob/main/CONTRIBUTING.md) for details.

## Security Vulnerabilities

Please review [our security policy](https://github.com/beliven-it/.github/blob/main/SECURITY.md) on how to report security vulnerabilities.

## Credits

- [Fabrizio Gortani](https://github.com/beliven-it)
- [All Contributors](../../contributors)

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
