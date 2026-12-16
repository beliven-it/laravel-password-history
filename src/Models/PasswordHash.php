<?php

namespace Beliven\PasswordHistory\Models;

use Beliven\PasswordHistory\Database\Factories\ModelFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property int $id
 * @property string $hash
 * @property string $model_type
 * @property int|string $model_id
 *
 * @method static Builder<PasswordHash> byModel(Model $model)
 */
class PasswordHash extends Model
{
    /** @use HasFactory<ModelFactory> */
    use HasFactory;

    protected $table = 'password_hashes';

    protected $hidden = [
        'hash',
    ];

    /**
     * @return MorphTo<Model, $this>
     */
    public function model(): MorphTo
    {
        return $this->morphTo('model');
    }

    protected static function newFactory(): ModelFactory
    {
        return ModelFactory::new();
    }

    /**
     * @param  Builder<PasswordHash>  $query
     * @return Builder<PasswordHash>
     */
    public function scopeByModel(Builder $query, Model $model): Builder
    {
        return $query
            ->where('model_type', $model->getMorphClass())
            ->where('model_id', $model->getKey());
    }
}
