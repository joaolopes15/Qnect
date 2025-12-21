<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Tag extends Model
{
    use HasFactory;

    protected $table = 'tag';

    public $timestamps = false;

    protected $fillable = ['name', 'is_deleted'];

    public function content(): BelongsToMany
    {
        return $this->belongsToMany(Content::class, 'content_tag', 'id_tag', 'id_content');
    }

    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'reader_tag_follow', 'id_tag', 'id_reader');
    }
}
