<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Shift extends Model
{
    protected $fillable = ['nama', 'masuk_mulai', 'masuk_selesai', 'pulang_mulai', 'pulang_selesai'];
}
