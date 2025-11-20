<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory; // <--- CORRIGIDO (estava Illuminateate)
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Answer extends Model
{
    use HasFactory;

    protected $table = 'answer';

    public $incrementing = false;

    public $timestamps = false;
    
    /**
     * Get the base content (body, author, etc.) for this answer.
     */
    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class, 'id', 'id');
    }

    /**
     * Get the question this answer belongs to.
     */
    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class, 'id_question');
    }

    /**
     * Get all the comments for this answer.
     */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class, 'parent_answer_id');
    }
}