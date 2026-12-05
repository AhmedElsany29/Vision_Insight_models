<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * App\Models\Folder
 *
 * @property int $id
 * @property string $name
 * @property int $user_id
 * @property int|null $parent_id
 * @property \App\Models\User|null $user
 * @property \App\Models\Folder|null $parent
 * @property \Illuminate\Support\Collection|\App\Models\Folder[] $children
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read string $path
 */
class Folder extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'parent_id', 'user_id','hidden'];
    protected $appends = ['path'];

    
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Folder::class, 'parent_id');
    }

 
    public function children(): HasMany
    {
        return $this->hasMany(Folder::class, 'parent_id');
    }

    public function files()
    {
        return $this->hasMany(File::class);
    }


    public function getPathAttribute()
    {
        if (is_null($this->parent)) {
            return "/" . $this->name;
        }
        return $this->parent->path . '/' . $this->name;
    }
    

    public static function getByPath($path)
    {
        $path = trim($path, '/');
    
        if ($path === '') {
            return null;
        }
    
        $parts = explode('/', $path);
        $parentId = null;
    
        foreach ($parts as $part) {
            $folder = self::where('name', $part)
                ->where('parent_id', $parentId)
                ->first();
    
            if (!$folder) {
                return null;
            }
    
            $parentId = $folder->id;
        }
    
        return $folder;
    }



}
