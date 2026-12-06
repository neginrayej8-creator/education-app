<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lesson extends Model
{
    protected $fillable = ['title', 'description', 'video', 'file','order'];

    public function section()
    {
        return $this->belongsTo(Section::class, 'section_id');
    }
}
