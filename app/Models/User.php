<?php

namespace App\Models;

use App\Http\Controllers\FileController;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasOne;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    public $timestamps = false;

    protected $table = 'reader';

    protected $fillable = [
        'username',
        'email',
        'password',
        'profile_picture',
        'registration_date',
        'is_banned',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'registration_date' => 'datetime',
            'is_banned' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function content(): HasMany
    {
        return $this->hasMany(Content::class, 'id_author');
    }

    public function questions(): Builder
    {
        return Question::whereHas('content', fn($q) => $q->where('id_author', $this->id));
    }

    public function answers(): Builder
    {
        return Answer::whereHas('content', fn($q) => $q->where('id_author', $this->id));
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
}