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
        'id_reader'
    ];

    protected function casts(): array
    {
        return [
            'date' => 'datetime',
            'is_read' => 'boolean',
        ];
    }

    /**
     * Get the user that owns this notification.
     */
    public function reader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_reader');
    }

    /**
     * Get the answer notification if this is an answer notification.
     */
    public function answerNotification(): HasOne
    {
        return $this->hasOne(NewAnswerNotification::class, 'id');
    }

    /**
     * Get the vote notification if this is a vote notification.
     */
    public function voteNotification(): HasOne
    {
        return $this->hasOne(NewVoteNotification::class, 'id');
    }

    /**
     * Get the specific notification type data.
     */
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

    /**
     * Get the notification type.
     */
    public function getType(): string
    {
        if ($this->answerNotification()->exists()) {
            return 'answer';
        }
        if ($this->voteNotification()->exists()) {
            return 'vote';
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
        'id_answer'
    ];

    /**
     * Get the parent notification.
     */
    public function notification(): BelongsTo
    {
        return $this->belongsTo(Notification::class, 'id');
    }

    /**
     * Get the answer that triggered this notification.
     */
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
        'id_vote'
    ];

    /**
     * Get the parent notification.
     */
    public function notification(): BelongsTo
    {
        return $this->belongsTo(Notification::class, 'id');
    }

    /**
     * Get the vote that triggered this notification.
     */
    public function vote(): BelongsTo
    {
        return $this->belongsTo(Vote::class, 'id_vote');
    }
}

