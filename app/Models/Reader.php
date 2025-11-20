<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reader extends Model
{
    protected $table = 'reader';
    protected $primaryKey = 'id';
    public $timestamps = false;
}
