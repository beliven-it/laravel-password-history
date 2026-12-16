<?php

use Beliven\PasswordHistory\Tests\TestCase;
use Beliven\PasswordHistory\Traits\HasPasswordHistory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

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
