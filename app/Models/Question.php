<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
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
    
    public function acceptedAnswerRecord(): HasOne
    {
        return $this->hasOne(AcceptedAnswer::class, 'question_id');
    }

    public function acceptedAnswer(): ?Answer
    {
        $record = $this->acceptedAnswerRecord;
        return $record ? Answer::find($record->answer_id) : null;
    }

    public function hasAcceptedAnswer(): bool
    {
        return $this->acceptedAnswerRecord()->exists();
    }

    public function getAcceptedAnswerId(): ?int
    {
        return $this->acceptedAnswerRecord?->answer_id;
    }
}
