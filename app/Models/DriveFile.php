<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class DriveFile extends Model
{
    use SoftDeletes;

    protected $table = 'files';

    protected $fillable = [
        'user_id', 'folder_id', 'original_name', 'stored_name', 'path',
        'thumbnail_path', 'mime_type', 'media_type', 'width', 'height',
        'size_bytes', 'is_starred',
    ];

    protected function casts(): array
    {
        return [
            'is_starred' => 'boolean',
            'size_bytes' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function folder(): BelongsTo
    {
        return $this->belongsTo(Folder::class)->withTrashed();
    }

    public function shareLinks(): HasMany
    {
        return $this->hasMany(ShareLink::class, 'file_id');
    }

    public function scopeOwnedBy(Builder $query, User $user): Builder
    {
        return $query->where('user_id', $user->id);
    }
}
