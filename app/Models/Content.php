<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\User;

class Content extends Model
{
    protected $table = 'content';
    protected $primaryKey = 'id';
    public $timestamps = false;
    public $incrementing = true;

    protected $fillable = [
        'content_body',
        'id_author',
        'creation_date',
        'last_edited_date',
        'id_last_editor',
        'is_deleted'
    ];

    protected function casts(): array
    {
        return [
            'creation_date' => 'datetime',
            'last_edited_date' => 'datetime',
            'is_deleted' => 'boolean',
            'id_author' => 'integer',
            'id_last_editor' => 'integer',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_author');
    }

    public function lastEditor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_last_editor');
    }

    public function question(): HasOne
    {
        return $this->hasOne(Question::class, 'id', 'id');
    }

    public function answer(): HasOne
    {
        return $this->hasOne(Answer::class, 'id', 'id');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class, 'id_content');
    }

    public function tags()
    {
        return $this->belongsToMany(
            Tag::class,
            'content_tag',
            'id_content',
            'id_tag'
        );
    }
}
