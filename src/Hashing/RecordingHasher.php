<?php

namespace Beliven\PasswordHistory\Hashing;

use Illuminate\Contracts\Hashing\Hasher;

/**
 * Wraps every driver, because the bcrypt() helper and driver('...') calls skip the manager's make().
 */
class RecordingHasher implements Hasher
{
    public function __construct(
        private readonly Hasher $hasher,
        private readonly RecordingHashManager $manager,
    ) {}

    /**
     * @param  string  $hashedValue
     * @return array<string, mixed>
     */
    public function info($hashedValue): array
    {
        return $this->hasher->info($hashedValue);
    }

    /**
     * @param  string  $value
     * @param  array<string, mixed>  $options
     */
    public function make(#[\SensitiveParameter] $value, array $options = []): string
    {
        $hash = $this->hasher->make($value, $options);
        $this->manager->remember($hash, $value);

        return $hash;
    }

    /**
     * @param  string  $value
     * @param  string  $hashedValue
     * @param  array<string, mixed>  $options
     */
    public function check(#[\SensitiveParameter] $value, $hashedValue, array $options = []): bool
    {
        return $this->hasher->check($value, $hashedValue, $options);
    }

    /**
     * @param  string  $hashedValue
     * @param  array<string, mixed>  $options
     */
    public function needsRehash($hashedValue, array $options = []): bool
    {
        return $this->hasher->needsRehash($hashedValue, $options);
    }

    /**
     * @param  string  $value
     */
    public function verifyConfiguration($value): bool
    {
        return !method_exists($this->hasher, 'verifyConfiguration') || $this->hasher->verifyConfiguration($value);
    }

    /**
     * @param  array<int, mixed>  $arguments
     */
    public function __call(string $method, array $arguments): mixed
    {
        return $this->hasher->{$method}(...$arguments);
    }
}
