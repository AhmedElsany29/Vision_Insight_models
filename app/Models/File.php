<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;


/**
 * App\Models\File
 * App\Models\File
 *
 * @property int $id
 * @property string $name
 * @property string $size_in_bytes
 * @property int|null $folder_id
 * @property int|null $folder_id
 * @property string $location
 * @property string $type
 * @property string $type
 * @property int $user_id
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read string $path
 */

class File extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'size_in_bytes',
        'folder_id',
        'location',
        'user_id',
        'type',
    ];

    protected $appends = ['path'];


    public function folder(): BelongsTo
    {
        return $this->belongsTo(Folder::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

   public function tags()
    {
        return $this->belongsToMany(Tag::class, 'file_tag')
            ->withPivot('user_id')
            ->withTimestamps();
    }

    public function getPathAttribute()
    {
        if (is_null($this->folder)) {
            return "/" . $this->name;
        }
        return $this->folder->path . '/' . $this->name;
    }
}
