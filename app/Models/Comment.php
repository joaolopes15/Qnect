<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Comment extends Model
{
    use HasFactory;

    protected $table = 'comment';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'id',
        'parent_answer_id',
        'parent_comment_id',
    ];

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class, 'id', 'id');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class, 'id_content', 'id');
    }

    public function replies()
    {
        return $this->hasMany(Comment::class, 'parent_comment_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Comment::class, 'parent_comment_id');
    }

    public function getNestingDepth(): int
    {
        $depth = 1;
        $current = $this;

        while ($current->parent_comment_id !== null) {
            $depth++;
            $current = $current->parent;
        }

        return $depth;
    }
}
