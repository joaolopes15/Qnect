<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Answer extends Model
{
    protected $table = 'answer';
    protected $primaryKey = 'id';
    public $incrementing = false; // because it references content.id
    public $timestamps = false;

    protected $fillable = [
        'id_question', // link to parent question
    ];

    // Relationship to the parent question
    public function question()
    {
        return $this->belongsTo(Question::class, 'id_question', 'id');
    }

    // Relationship to content (body, author, etc.)
    public function content()
    {
        return $this->belongsTo(Content::class, 'id', 'id');
    }

    // Relationship to comments
    public function comments()
    {
        return $this->hasMany(Comment::class, 'parent_answer_id', 'id');
    }

    public function votes()
    {
        return $this->hasMany(Vote::class, 'id_content', 'id');
    }
}
