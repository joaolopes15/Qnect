<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Notification extends Model
{
    public $timestamps = false;

    protected $table = 'notification';

    protected $fillable = [
        'date',
        'is_read',
        'id_reader',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'datetime',
            'is_read' => 'boolean',
        ];
    }

    public function reader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_reader');
    }

    public function answerNotification(): HasOne
    {
        return $this->hasOne(NewAnswerNotification::class, 'id');
    }

    public function voteNotification(): HasOne
    {
        return $this->hasOne(NewVoteNotification::class, 'id');
    }

    public function badgeNotification(): HasOne
    {
        return $this->hasOne(NewBadgeNotification::class, 'id');
    }

    public function getNotificationData()
    {
        if ($this->answerNotification) {
            return $this->answerNotification;
        }
        if ($this->voteNotification) {
            return $this->voteNotification;
        }

        return null;
    }

    public function getType(): string
    {
        if ($this->answerNotification()->exists()) {
            return 'answer';
        }
        if ($this->voteNotification()->exists()) {
            return 'vote';
        }
        if ($this->badgeNotification()->exists()) {
            return 'badge';
        }

        return 'unknown';
    }
}

class NewAnswerNotification extends Model
{
    public $timestamps = false;

    protected $table = 'new_answer_notification';

    protected $fillable = [
        'id',
        'id_answer',
    ];

    public function notification(): BelongsTo
    {
        return $this->belongsTo(Notification::class, 'id');
    }

    public function answer(): BelongsTo
    {
        return $this->belongsTo(Answer::class, 'id_answer');
    }
}

class NewVoteNotification extends Model
{
    public $timestamps = false;

    protected $table = 'new_vote_notification';

    protected $fillable = [
        'id',
        'id_vote',
    ];

    public function vote(): BelongsTo
    {
        return $this->belongsTo(Vote::class, 'id_vote');
    }
}

class NewBadgeNotification extends Model
{
    public $timestamps = false;

    protected $table = 'new_badge_notification';

    protected $fillable = ['id', 'id_badge'];

    public function notification(): BelongsTo
    {
        return $this->belongsTo(Notification::class, 'id');
    }

    public function badge(): BelongsTo
    {
        return $this->belongsTo(Badge::class, 'id_badge');
    }
}
