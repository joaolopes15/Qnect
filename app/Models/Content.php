<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Content extends Model
{
    use HasFactory;

    protected $table = 'content';

    public $timestamps = false;

    /**
     * Get the author (reader) of the content.
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_author');
    }

    /**
     * Get the question associated with this content (if any).
     */
    public function question(): HasOne
    {
        return $this->hasOne(Question::class, 'id', 'id');
    }

    /**
     * Get the answer associated with this content (if any).
     */
    public function answer(): HasOne
    {
        return $this->hasOne(Answer::class, 'id', 'id');
    }

    /**
     * Get all the votes for this content.
     */
    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class, 'id_content');
    }
}