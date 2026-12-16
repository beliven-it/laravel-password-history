<?php

namespace Beliven\PasswordHistory;

use Beliven\PasswordHistory\Exceptions\PasswordInHistoryException;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Validation\ValidationException;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class PasswordHistoryServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('laravel-password-history')
            ->hasConfigFile()
            ->hasMigration('create_password-history_table');
    }

    public function packageBooted(): void
    {
        $this->callAfterResolving(ExceptionHandler::class, function (ExceptionHandler $handler) {
            // map() lives on the framework handler, not on the contract: a custom handler may lack it.
            if (!method_exists($handler, 'map')) {
                return;
            }

            $handler->map(
                PasswordInHistoryException::class,
                fn (PasswordInHistoryException $e) => ValidationException::withMessages([$e->attribute => __($e->getMessage())]),
            );
        });
    }
}
