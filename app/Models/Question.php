<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Content;
use App\Models\Tag;
use App\Models\Vote;

class Question extends Model
{
    protected $table = 'question';
    protected $primaryKey = 'id';
    public $timestamps = false;

    public function content()
    {
        return $this->belongsTo(Content::class, 'id', 'id');
    }

    public function author()
    {
        return $this->content()->with('author');
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class, 'content_tag', 'id_content', 'id_tag');
    }

    public function votes()
    {
        return $this->hasMany(Vote::class, 'id_content', 'id');
    }
}
