<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory; 
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;    
use Illuminate\Database\Eloquent\Relations\HasMany;      
use Illuminate\Database\Eloquent\Relations\BelongsToMany; 

class Question extends Model
{
    use HasFactory; 

    protected $table = 'question';
    protected $primaryKey = 'id';
    public $timestamps = false;

    protected $fillable = [
        'id',
        'title',
    ];


    /**
     * Link to content table for body, last editor, creation date, etc.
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
        // Usamos as chaves explícitas da MAIN ('id_question', 'id')
        return $this->hasMany(Answer::class, 'id_question', 'id');
    }


    // Convenience method to get the author directly
    public function author()
    {
        return $this->content()->with('author');
    }

    // Tags (via content_tag pivot)
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'content_tag', 'id_content', 'id_tag');
    }

    // Votes (linked to content)
    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class, 'id_content', 'id');
    }
}