<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tag extends Model
{
    protected $fillable = ['name'];

    public function files()
    {
        return $this->belongsToMany(File::class, 'file_tag') // ← make sure the pivot table is named correctly
            ->withPivot('user_id')                            // ← this is essential
            ->withTimestamps();
    }
}