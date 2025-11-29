<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AcceptedAnswer extends Model
{
    protected $table = 'accepted_answer';
    public $timestamps = false;
    protected $fillable = ['question_id', 'answer_id'];

    protected $casts = [
        'question_id' => 'integer',
        'answer_id' => 'integer',
    ];

    public function question()
    {
        return $this->belongsTo(Question::class, 'question_id', 'id');
    }

    public function answer()
    {
        return $this->belongsTo(Answer::class, 'answer_id', 'id');
    }
}
