<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'email',
    'password',
    'role',
    'department_id',
    'reports_to_id',
    'job_title',
    'phone',
    'photo_path',
    'bio',
    'is_active',
    'joined_at',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $attributes = [
        'is_active' => true,
    ];

    public const ROLE_ADMIN = 'admin';

    public const ROLE_EMPLOYEE = 'employee';

    public const ROLE_HR_MANAGER = 'hr-manager';

    public const ROLE_DEPARTMENT_MANAGER = 'department-manager';

    public const ROLE_COMMUNICATIONS_EDITOR = 'communications-editor';

    public const ROLE_DOCUMENT_MANAGER = 'document-manager';

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    public function chatConversations(): BelongsToMany
    {
        return $this->belongsToMany(ChatConversation::class, 'chat_conversation_user')
            ->withPivot('last_read_at')
            ->withTimestamps();
    }

    /**
     * @return array{notifications: Collection<int, DatabaseNotification>, count: int}
     */
    public function unreadNotificationSummary(): array
    {
        $notifications = $this->unreadNotifications()
            ->select('notifications.*')
            ->selectRaw('COUNT(*) OVER () AS unread_count')
            ->latest()
            ->limit(5)
            ->get();

        return [
            'notifications' => $notifications,
            'count' => (int) ($notifications->first()?->unread_count ?? 0),
        ];
    }

    public function sentChatMessages(): HasMany
    {
        return $this->hasMany(ChatMessage::class, 'sender_id');
    }

    public function hasRole(string $slug): bool
    {
        $this->loadMissing('roles');

        return $this->roles->contains('slug', $slug);
    }

    /**
     * @param  array<int, string>  $slugs
     */
    public function syncRoleSlugs(array $slugs): void
    {
        $roleIds = Role::query()->whereIn('slug', array_unique($slugs))->pluck('id');
        $this->roles()->sync($roleIds);
        $this->unsetRelation('roles');
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN || $this->hasRole('system-administrator');
    }

    public function isEmployee(): bool
    {
        return $this->role === self::ROLE_EMPLOYEE || $this->hasRole(self::ROLE_EMPLOYEE);
    }

    public function canManageDepartment(Department $department): bool
    {
        return $this->isAdmin()
            || $this->hasRole(self::ROLE_HR_MANAGER)
            || ($this->hasRole(self::ROLE_DEPARTMENT_MANAGER)
                && $this->department_id === $department->id);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reports_to_id');
    }

    public function directReports(): HasMany
    {
        return $this->hasMany(self::class, 'reports_to_id');
    }

    public function departmentsLed(): HasMany
    {
        return $this->hasMany(Department::class, 'head_user_id');
    }

    public function eventRsvps(): HasMany
    {
        return $this->hasMany(EventRsvp::class);
    }

    public function announcementAcknowledgements(): HasMany
    {
        return $this->hasMany(AnnouncementAcknowledgement::class);
    }

    public function canReportTo(?self $manager): bool
    {
        $visited = [];

        while ($manager !== null) {
            if (($this->exists && $manager->is($this)) || isset($visited[$manager->id])) {
                return false;
            }

            $visited[$manager->id] = true;
            $manager = $manager->manager()->first();
        }

        return true;
    }

    public function authoredAnnouncements(): HasMany
    {
        return $this->hasMany(Announcement::class, 'author_id');
    }

    public function uploadedDocuments(): HasMany
    {
        return $this->hasMany(Document::class, 'uploaded_by_id');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function scopeEmployees(Builder $query): Builder
    {
        return $query->where('role', self::ROLE_EMPLOYEE);
    }

    public function profileCompleteness(): int
    {
        $fields = [$this->department_id, $this->job_title, $this->phone, $this->bio, $this->photo_path];
        $completed = collect($fields)->filter(fn ($field) => filled($field))->count();

        return (int) round(($completed / count($fields)) * 100);
    }

    public function initials(): string
    {
        return collect(explode(' ', trim($this->name)))
            ->filter()
            ->take(2)
            ->map(fn (string $part) => mb_substr($part, 0, 1))
            ->implode('');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'joined_at' => 'date',
        ];
    }
}
