<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AcceptedAnswer extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $table = 'accepted_answer';

    protected $primaryKey = 'question_id';

    protected $fillable = [
        'question_id',
        'answer_id',
    ];

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class, 'question_id');
    }

    public function answer(): BelongsTo
    {
        return $this->belongsTo(Answer::class, 'answer_id');
    }
}
