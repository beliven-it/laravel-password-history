<?php

namespace Beliven\PasswordHistory\Database\Factories;

use Beliven\PasswordHistory\Models\PasswordHash;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<PasswordHash>
 */
class ModelFactory extends Factory
{
    protected $model = PasswordHash::class;

    public function definition(): array
    {
        return [
            'hash' => Hash::make(fake()->password()),
        ];
    }
}
