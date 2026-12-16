<?php

use Beliven\PasswordHistory\Tests\TestCase;
use Beliven\PasswordHistory\Traits\HasPasswordHistory;
use Illuminate\Auth\Authenticatable as AuthenticatableTrait;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Hash;

uses(TestCase::class)->in(__DIR__);

class TestModel extends Model
{
    protected $guarded = [];

    public $timestamps = false;

    protected $table = 'test_models';
}

class TestModelWithTrait extends Model
{
    use HasPasswordHistory;

    protected $guarded = [];

    public $timestamps = false;

    protected $table = 'test_models';
}

class CustomKeyModel extends Model
{
    use HasPasswordHistory;

    protected $guarded = [];

    public $timestamps = false;

    protected $table = 'custom_key_models';

    protected $primaryKey = 'user_id';
}

class CustomColumnModel extends Model
{
    use HasPasswordHistory;

    protected $guarded = [];

    public $timestamps = false;

    protected $table = 'test_models';

    public function passwordHistoryColumn(): string
    {
        return 'secret';
    }
}

class OtherHashedAttributeModel extends Model
{
    use HasPasswordHistory;

    protected $guarded = [];

    public $timestamps = false;

    protected $table = 'test_models';

    protected function casts(): array
    {
        return ['name' => 'hashed'];
    }
}

class SoftDeletingModel extends Model
{
    use HasPasswordHistory;
    use SoftDeletes;

    protected $guarded = [];

    public $timestamps = false;

    protected $table = 'test_models';
}

class TestModelWithCast extends Model
{
    use HasPasswordHistory;

    protected $guarded = [];

    public $timestamps = false;

    protected $table = 'test_models';

    protected $casts = [
        'password' => 'hashed',
    ];
}

class AuthenticatableModel extends TestModelWithTrait implements Authenticatable
{
    use AuthenticatableTrait;
}

class AttributeMutatorModel extends Model
{
    use HasPasswordHistory;

    protected $table = 'test_models';

    protected function password(): Attribute
    {
        return Attribute::make(set: fn (string $value) => Hash::make($value));
    }
}

class LegacyMutatorModel extends Model
{
    use HasPasswordHistory;

    protected $table = 'test_models';

    public function setPasswordAttribute(string $value): void
    {
        $this->attributes['password'] = Hash::make($value);
    }
}

class AccessorOnlyModel extends Model
{
    use HasPasswordHistory;

    protected $table = 'test_models';

    protected function password(): Attribute
    {
        return Attribute::make(get: fn (?string $value) => $value);
    }
}
