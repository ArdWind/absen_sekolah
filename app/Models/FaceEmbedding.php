<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FaceEmbedding extends BaseModel
{
    protected $table = 'face_embeddings';

    protected $fillable = [
        'master_user_uid',
        'embedding_vector',
    ];

    protected $casts = [
        'embedding_vector' => 'array',
        'is_delete' => 'boolean',
    ];

    public function masterUser(): BelongsTo
    {
        return $this->belongsTo(MasterUser::class, 'master_user_uid', 'uid');
    }
}
