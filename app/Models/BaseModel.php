<?php

namespace App\Models;

use App\Traits\HasUuidAndSoftDelete;
use Illuminate\Database\Eloquent\Model;

abstract class BaseModel extends Model
{
    use HasUuidAndSoftDelete;

    protected $primaryKey = 'uid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $casts = [
        'is_delete' => 'boolean',
    ];
}
