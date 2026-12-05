<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** One audit-trail entry. Entries are written once and never updated. */
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    /** Filter groups shown on the activity page => [label, icon, tone]. */
    public const GROUPS = [
        'auth' => ['Sign-ins', 'lock', 'slate'],
        'lesson' => ['Lessons', 'calendar', 'violet'],
        'payment' => ['Payments', 'wallet', 'mint'],
        'review' => ['Reviews', 'star', 'lemon'],
        'user' => ['Accounts', 'users', 'sky'],
    ];

    protected $fillable = ['user_id', 'action', 'description', 'subject_type', 'subject_id', 'properties', 'ip_address'];

    protected function casts(): array
    {
        return [
            'properties' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function group(): string
    {
        return strtok($this->action, '.') ?: 'lesson';
    }

    /** [label, icon, tone] for the action's group; failures are highlighted. */
    public function style(): array
    {
        $style = self::GROUPS[$this->group()] ?? self::GROUPS['lesson'];

        if (str_contains($this->action, 'failed') || str_contains($this->action, 'cancelled') || str_contains($this->action, 'deactivated') || str_contains($this->action, 'deleted')) {
            $style[2] = 'pink';
        }

        return $style;
    }
}
