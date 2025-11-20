<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    protected $table = 'question';
    protected $primaryKey = 'id';
    public $timestamps = false;

    protected $fillable = [
        'id',
        'title',
    ];

    // Link to content table for body, last editor, creation date, etc.
    public function content()
    {
        return $this->belongsTo(Content::class, 'id', 'id');
    }

    // Convenience method to get the author directly
    public function author()
    {
        return $this->content()->with('author');
    }

    // Tags (via content_tag pivot)
    public function tags()
    {
        return $this->belongsToMany(Tag::class, 'content_tag', 'id_content', 'id_tag');
    }

    // Votes (linked to content)
    public function votes()
    {
        return $this->hasMany(Vote::class, 'id_content', 'id');
    }

    // Answers
    public function answers()
    {
        return $this->hasMany(Answer::class, 'id_question', 'id');
    }
}

