<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommentLike extends Model
{
    protected $fillable = [
        'comment_id',
        'user_id',
    ];

    /**
     * Comentário curtido
     */
    public function comment(): BelongsTo
    {
        return $this->belongsTo(Comment::class);
    }

    /**
     * Usuário que curtiu
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
