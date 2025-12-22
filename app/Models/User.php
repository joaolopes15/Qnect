<?php

namespace App\Models;

use App\Http\Controllers\FileController;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    public $timestamps = false;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'reader';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'username',
        'email',
        'password',
        'profile_picture',
        'registration_date',
        'is_banned',
        'id_oauth',
    ];

    /**
     * The attributes that should be hidden when serializing the model
     * (e.g., to arrays or JSON).
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast to a specific type.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'registration_date' => 'datetime',
            'is_banned' => 'boolean',
            'password' => 'hashed',
        ];
    }

    /**
     * Get all the content (questions, answers, comments) written by this user.
     */
    public function content(): HasMany
    {
        return $this->hasMany(Content::class, 'id_author');
    }

    public function questions(): Builder
    {
        return Question::whereHas('content', fn ($q) => $q->where('id_author', $this->id));
    }

    public function answers(): Builder
    {
        return Answer::whereHas('content', fn ($q) => $q->where('id_author', $this->id));
    }

    public function getRouteKeyName(): string
    {
        return 'username';
    }

    public function administrator(): HasOne
    {
        return $this->hasOne(Administrator::class, 'id_reader');
    }

    public function moderator(): HasOne
    {
        return $this->hasOne(Moderator::class, 'id_reader');
    }

    public function isAdmin(): bool
    {
        return $this->administrator()->exists();
    }

    public function isModerator(): bool
    {
        return $this->moderator()->exists() || $this->isAdmin();
    }

    public function getProfilePicture(): string
    {
        return FileController::get('profiles', $this->id);
    }

    public function followedQuestions(): BelongsToMany
    {
        return $this->belongsToMany(Question::class, 'reader_question_follow', 'id_reader', 'id_question');
    }

    public function isFollowingQuestion($questionId): bool
    {
        return $this->followedQuestions()->where('question.id', $questionId)->exists();
    }

    public function followedTags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'reader_tag_follow', 'id_reader', 'id_tag');
    }

    public function isFollowingTag($tagId): bool
    {
        return $this->followedTags()->where('tag.id', $tagId)->exists();
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'id_reader');
    }

    public function unreadNotificationsCount(): int
    {
        $notifications = $this->notifications()
            ->where('is_read', false)
            ->with([
                'answerNotification.answer.content.author',
                'answerNotification.answer.question',
                'voteNotification.vote.voter',
                'voteNotification.vote.content.question',
                'voteNotification.vote.content.answer',
                'badgeNotification',
            ])
            ->get();

        return $notifications->filter(function ($notification) {
            $notificationRepo = app(\App\Repositories\NotificationRepository::class);
            $data = $notificationRepo->getNotificationDisplayData($notification);

            return $data !== null;
        })->count();
    }

    public function isDeleted(): bool
    {
        return str_starts_with($this->username, 'deleted-');
    }

    public function isBanned(): bool
    {
        return $this->is_banned;
    }

    public function getReputation(): int
    {
        return $this->content()
            ->where(function ($query) {
                $query->whereHas('question')
                    ->orWhereHas('answer');
            })
            ->with('votes')
            ->get()
            ->sum(function ($content) {
                return $content->votes->sum(fn($vote) => $vote->value === '+1' ? 1 : -1);
            });
    }

    public function appeals(): HasMany
    {
        return $this->hasMany(Appeal::class, 'reader_id');
    }

    public function badges(): BelongsToMany
    {
        return $this->belongsToMany(Badge::class, 'reader_badge', 'id_reader', 'id_badge');
    }

    public function hasBadge($badgeId): bool
    {
        return $this->badges()->where('badge.id', $badgeId)->exists();
    }
}
