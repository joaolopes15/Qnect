<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Answer extends Model
{
    protected $table = 'answer';

    public function content()
    {
        return $this->belongsTo(Content::class, 'id');
    }

    public function question()
    {
        return $this->belongsTo(Question::class, 'id_question');
    }
}
