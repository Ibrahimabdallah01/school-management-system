<?php

namespace App\Models;

use App\Scopes\SchoolScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

abstract class SchoolAwareModel extends Model
{
    protected static function booted(): void
    {
        static::addGlobalScope(new SchoolScope());

        static::creating(function (self $model) {
            if (empty($model->school_id) && app()->bound('current_school_id')) {
                $model->school_id = app('current_school_id');
            }
        });
    }

    public static function withoutSchoolScope(): Builder
    {
        return static::withoutGlobalScope(SchoolScope::class);
    }
}
