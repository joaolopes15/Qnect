<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Answer extends Model
{
    protected $table = 'answer';
    protected $primaryKey = 'id';
    public $incrementing = true;
    public $timestamps = false;

    protected $fillable = [
        'id',
        'id_question',
    ];

    public function question()
    {
        return $this->belongsTo(Question::class, 'id_question', 'id');
    }

    public function content()
    {
        return $this->belongsTo(Content::class, 'id', 'id');
    }

    public function comments()
    {
        return $this->hasMany(Comment::class, 'parent_answer_id', 'id');
    }

    public function votes()
    {
        return $this->hasMany(Vote::class, 'id_content', 'id');
    }
}
