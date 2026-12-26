<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

trait HasUuidAndSoftDelete
{
    public static function bootHasUuidAndSoftDelete(): void
    {
        static::creating(function ($model) {
            if (empty($model->uid)) {
                $model->uid = (string) Str::uuid();
            }
            if (! isset($model->is_delete)) {
                $model->is_delete = false;
            }
        });

        static::addGlobalScope('not_deleted', function (Builder $builder) {
            $builder->where($builder->getModel()->getTable().'.is_delete', false);
        });
    }

    public function delete(): ?bool
    {
        $this->is_delete = true;

        return $this->save();
    }

    public function scopeWithDeleted(Builder $query): Builder
    {
        return $query->withoutGlobalScope('not_deleted');
    }
}
