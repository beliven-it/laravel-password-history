<?php

namespace Beliven\PasswordHistory;

use Beliven\PasswordHistory\Hashing\RecordingHashManager;
use Illuminate\Console\Events\CommandFinished;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Hashing\HashManager;
use Illuminate\Queue\Events\JobExceptionOccurred;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Support\Facades\Hash;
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

    public function packageRegistered(): void
    {
        // An application that binds its own hash manager keeps it: passwords it hashes are then treated as external.
        $this->app->extend('hash', function (mixed $manager, Application $app) {
            return $manager instanceof HashManager && $manager::class === HashManager::class
                ? new RecordingHashManager($app)
                : $manager;
        });

        Hash::clearResolvedInstance('hash');
    }

    public function packageBooted(): void
    {
        $this->forgetPlainTextsAfterEachUnitOfWork();
    }

    private function forgetPlainTextsAfterEachUnitOfWork(): void
    {
        $this->callAfterResolving('events', function (Dispatcher $events) {
            $events->listen(
                [RequestHandled::class, JobProcessed::class, JobExceptionOccurred::class, CommandFinished::class],
                function () {
                    $manager = Hash::getFacadeRoot();

                    if ($manager instanceof RecordingHashManager) {
                        $manager->forgetPlainTexts();
                    }
                },
            );
        });
    }
}
