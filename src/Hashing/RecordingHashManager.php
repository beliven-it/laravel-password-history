<?php

namespace Beliven\PasswordHistory\Hashing;

use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Hashing\HashManager;

/**
 * Remembers the plain text behind the latest hashes, so a password hashed before reaching the model,
 * as Nova, Filament and the starter kits do, can still be checked against the history.
 */
class RecordingHashManager extends HashManager
{
    private const CAPACITY = 5;

    /** @var array<string, string> */
    private array $plainTexts = [];

    public function remember(string $hash, #[\SensitiveParameter] string $plainText): void
    {
        unset($this->plainTexts[$hash]);
        $this->plainTexts[$hash] = $plainText;

        if (count($this->plainTexts) > self::CAPACITY) {
            unset($this->plainTexts[array_key_first($this->plainTexts)]);
        }
    }

    public function pullPlainText(string $hash): ?string
    {
        $plainText = $this->plainTexts[$hash] ?? null;
        unset($this->plainTexts[$hash]);

        return $plainText;
    }

    public function forgetPlainTexts(): void
    {
        $this->plainTexts = [];
    }

    /**
     * @param  string  $driver
     */
    protected function createDriver($driver): Hasher
    {
        return new RecordingHasher(parent::createDriver($driver), $this);
    }
}
