<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    protected $table = 'question';
    protected $fillable = ['title', 'vote_count', 'id_accepted_answer', 'id'];

    public function content()
    {
        return $this->belongsTo(Content::class, 'id');
    }

    public function answers()
    {
        return $this->hasMany(Answer::class, 'id_question');
    }
}
