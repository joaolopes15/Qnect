<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Reader;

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

    public function author()
    {
        return $this->belongsTo(Reader::class, 'id_author');
    }

    public function lastEditor()
    {
        return $this->belongsTo(Reader::class, 'id_last_editor');
    }

    protected static function booted()
    {
        static::created(function ($content) {
            \DB::statement("SELECT setval('content_id_seq', COALESCE((SELECT MAX(id) FROM content), 0) + 1)");
        });
    }
}
