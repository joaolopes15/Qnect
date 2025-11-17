<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Question extends Model
{
    use HasFactory;

    protected $table = 'question';

    public $incrementing = false;

    public $timestamps = false;

    /**
     * Get the base content (body, author, etc.) for this question.
     */
    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class, 'id', 'id');
    }

    /**
     * Get all the answers for this question.
     */
    public function answers(): HasMany
    {
        return $this->hasMany(Answer::class, 'id_question');
    }
}