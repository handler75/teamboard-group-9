<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'uploaded_by_id',
    'title',
    'description',
    'category',
    'visibility',
    'path',
    'original_name',
    'extension',
    'mime_type',
    'size_bytes',
    'archived_at',
])]
class Document extends Model
{
    public const CATEGORIES = ['General', 'People', 'Policy', 'Technology', 'Templates', 'Knowledge'];

    public const VISIBILITY_COMPANY = 'company';

    public const VISIBILITY_DEPARTMENT = 'department';

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'archived_at' => 'datetime',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_id');
    }

    public function departments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        return $query
            ->whereNull('archived_at')
            ->where(function (Builder $query) use ($user): void {
                $query->where('visibility', self::VISIBILITY_COMPANY);

                if ($user->department_id !== null) {
                    $query->orWhere(fn (Builder $departmentQuery) => $departmentQuery
                        ->where('visibility', self::VISIBILITY_DEPARTMENT)
                        ->whereHas('departments', fn (Builder $departmentQuery) => $departmentQuery->whereKey($user->department_id)));
                }
            });
    }

    public function isVisibleTo(User $user): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($this->archived_at !== null && ! $user->can('manage-documents')) {
            return false;
        }

        return $this->visibility === self::VISIBILITY_COMPANY
            || ($this->visibility === self::VISIBILITY_DEPARTMENT
                && $user->department_id !== null
                && $this->departments()->whereKey($user->department_id)->exists());
    }

    public function formattedSize(): string
    {
        $size = $this->size_bytes;

        if ($size < 1024) {
            return $size.' B';
        }

        if ($size < 1024 * 1024) {
            return number_format($size / 1024, 1).' KB';
        }

        return number_format($size / (1024 * 1024), 1).' MB';
    }
}
