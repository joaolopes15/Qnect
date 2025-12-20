<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Question extends Model
{
    protected $table = 'question';
    protected $primaryKey = 'id';
    public $timestamps = false;

    protected $fillable = [
        'id',
        'title',
    ];

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class, 'id', 'id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(Answer::class, 'id_question', 'id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'content_tag', 'id_content', 'id_tag');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class, 'id_content', 'id');
    }

    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'reader_question_follow', 'id_question', 'id_reader');
    }
    
    public function acceptedAnswer(): ?Answer
    {
        return Answer::whereHas('question', function ($q) {
            $q->where('id', $this->id);
        })->whereExists(function ($query) {
            $query->selectRaw(1)
                ->from('accepted_answer')
                ->whereColumn('accepted_answer.answer_id', 'answer.id')
                ->where('accepted_answer.question_id', $this->id);
        })->first();
    }

    public function hasAcceptedAnswer(): bool
    {
        return \DB::table('accepted_answer')
            ->where('question_id', $this->id)
            ->exists();
    }

    public function getAcceptedAnswerId(): ?int
    {
        return \DB::table('accepted_answer')
            ->where('question_id', $this->id)
            ->value('answer_id');
    }
}
