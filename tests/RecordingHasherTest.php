<?php

use Beliven\PasswordHistory\Hashing\RecordingHasher;
use Beliven\PasswordHistory\Hashing\RecordingHashManager;
use Beliven\PasswordHistory\Models\PasswordHash;
use Illuminate\Console\Events\CommandFinished;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Hashing\HashManager;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Queue\Events\JobExceptionOccurred;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;

it('replaces the hash manager with a compatible one', function () {
    expect(app('hash'))->toBeInstanceOf(RecordingHashManager::class)
        ->toBeInstanceOf(HashManager::class)
        ->and(app(Hasher::class))->toBeInstanceOf(RecordingHasher::class);
});

it('hashes and verifies passwords as before', function () {
    $hash = Hash::make('password');

    expect(Hash::check('password', $hash))->toBeTrue()
        ->and(Hash::isHashed($hash))->toBeTrue()
        ->and(Hash::verifyConfiguration($hash))->toBeTrue()
        ->and(Hash::needsRehash($hash))->toBeFalse()
        ->and(Hash::info($hash)['algoName'])->toBe('bcrypt');
});

it('hands out each plain text once', function () {
    $hash = Hash::make('password');

    expect(app('hash')->pullPlainText($hash))->toBe('password')
        ->and(app('hash')->pullPlainText($hash))->toBeNull();
});

it('keeps only the most recent plain texts', function () {
    $hashes = collect(range(1, 6))->map(fn (int $i) => Hash::make("password-{$i}"));

    expect(app('hash')->pullPlainText($hashes->first()))->toBeNull()
        ->and(app('hash')->pullPlainText($hashes->last()))->toBe('password-6');
});

it('forgets the plain texts when a request, a job or a command ends', function (object $event) {
    $hash = Hash::make('password');

    Event::dispatch($event);

    expect(app('hash')->pullPlainText($hash))->toBeNull();
})->with([
    'request'    => fn () => new RequestHandled(Request::create('/'), new Response),
    'job'        => fn () => new JobProcessed('sync', Mockery::mock(Job::class)),
    'failed job' => fn () => new JobExceptionOccurred('sync', Mockery::mock(Job::class), new RuntimeException),
    'command'    => fn () => new CommandFinished('inspire', new ArrayInput([]), new NullOutput, 0),
]);

it('does not keep the plain text of a password assigned to a model', function () {
    $model = new TestModelWithTrait;
    $model->password = 'password';
    $model->save();

    expect(app('hash')->pullPlainText($model->password))->toBeNull()
        ->and(app('hash')->pullPlainText(PasswordHash::first()->hash))->toBeNull();
});
