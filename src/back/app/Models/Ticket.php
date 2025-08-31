<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Ticket extends Model
{
    use HasFactory;

    protected $fillable = [
        'ticket_number',
        'subject',
        'initial_message',
        'status',
        'priority',
        'client_id',
        'assigned_to',
        'last_reply_at',
        'last_reply_by_type'
    ];

    protected $casts = [
        'last_reply_at' => 'datetime'
    ];

    protected $appends = [
        'status_text',
        'priority_text',
        'is_overdue'
    ];

    // العلاقات
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'assigned_to');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(TicketMessage::class);
    }

    public function latestMessage(): HasMany
    {
        return $this->hasMany(TicketMessage::class)->latest();
    }

    public function unreadMessages(): HasMany
    {
        return $this->hasMany(TicketMessage::class)->whereNull('read_at');
    }

    // Accessors
    public function getStatusTextAttribute(): string
    {
        return match($this->status) {
            'open' => 'مفتوح',
            'in_progress' => 'قيد المعالجة',
            'resolved' => 'تم الحل',
            'closed' => 'مغلق',
            default => $this->status ?? 'غير محدد'
        };
    }

    public function getPriorityTextAttribute(): string
    {
        return match($this->priority) {
            'low' => 'منخفض',
            'medium' => 'متوسط',
            'high' => 'عالي',
            'urgent' => 'عاجل',
            default => $this->priority ?? 'متوسط'
        };
    }

    public function getIsOverdueAttribute(): bool
    {
        if (!$this->last_reply_at || $this->status === 'closed') {
            return false;
        }

        $hoursLimit = match($this->priority) {
            'urgent' => 2,
            'high' => 6,
            'medium' => 24,
            'low' => 48,
            default => 24
        };

        return $this->last_reply_at->diffInHours(now()) > $hoursLimit;
    }

    // Scopes
    public function scopeOpen($query)
    {
        return $query->where('status', 'open');
    }

    public function scopeInProgress($query)
    {
        return $query->where('status', 'in_progress');
    }

    public function scopeClosed($query)
    {
        return $query->where('status', 'closed');
    }

    public function scopeResolved($query)
    {
        return $query->where('status', 'resolved');
    }

    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    public function scopeByPriority($query, $priority)
    {
        return $query->where('priority', $priority);
    }

    public function scopeForClient($query, $clientId)
    {
        return $query->where('client_id', $clientId);
    }

    public function scopeAssignedTo($query, $adminId)
    {
        return $query->where('assigned_to', $adminId);
    }

    public function scopeUnassigned($query)
    {
        return $query->whereNull('assigned_to');
    }

    public function scopeOverdue($query)
    {
        return $query->where(function($q) {
            $q->where('status', '!=', 'closed')
              ->where(function($subQuery) {
                  $subQuery->where(function($urgent) {
                      $urgent->where('priority', 'urgent')
                             ->where('last_reply_at', '<', now()->subHours(2));
                  })->orWhere(function($high) {
                      $high->where('priority', 'high')
                           ->where('last_reply_at', '<', now()->subHours(6));
                  })->orWhere(function($medium) {
                      $medium->where('priority', 'medium')
                             ->where('last_reply_at', '<', now()->subHours(24));
                  })->orWhere(function($low) {
                      $low->where('priority', 'low')
                          ->where('last_reply_at', '<', now()->subHours(48));
                  });
              });
        });
    }

    // وظائف مساعدة
    public static function generateTicketNumber(): string
    {
        do {
            $number = 'TKT-' . strtoupper(Str::random(8));
        } while (static::where('ticket_number', $number)->exists());

        return $number;
    }

    public function markAsRead(): void
    {
        $this->unreadMessages()->update(['read_at' => now()]);
    }

    public function updateLastReply(string $senderType): void
    {
        $this->update([
            'last_reply_at' => now(),
            'last_reply_by_type' => $senderType
        ]);
    }

    public function canBeClosedBy(string $userType): bool
    {
        return $userType === 'admin' || ($userType === 'client' && $this->status === 'resolved');
    }

    public function getTotalMessages(): int
    {
        return $this->messages()->count();
    }

    public function getUnreadCount(): int
    {
        return $this->unreadMessages()->count();
    }

    // Events
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($ticket) {
            if (empty($ticket->ticket_number)) {
                $ticket->ticket_number = static::generateTicketNumber();
            }
            
            $ticket->last_reply_at = now();
            $ticket->last_reply_by_type = 'client';
        });
    }
}
