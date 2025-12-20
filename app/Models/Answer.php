<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo; 
use Illuminate\Database\Eloquent\Relations\HasMany;   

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

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class, 'id_question', 'id');
    }

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class, 'id', 'id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class, 'parent_answer_id', 'id');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class, 'id_content', 'id');
    }

    public function isAccepted(): bool
    {
        return \DB::table('accepted_answer')
            ->where('question_id', $this->id_question)
            ->where('answer_id', $this->id)
            ->exists();
    }
}