<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Visionai extends Model
{
    use HasFactory;

    protected $fillable = ['file_id', 'user_id', 'result'];

    /**
     * Get the file associated with this Vision AI record.
     */
    public function file(): BelongsTo
    {
        return $this->belongsTo(File::class);
    }
   public function folder(): BelongsTo
    {
        return $this->belongsTo(Folder::class);
    }

    /**
     * Get the user associated with this Vision AI record.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}