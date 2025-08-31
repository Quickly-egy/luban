<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;

class TicketMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'ticket_id',
        'message',
        'sender_type',
        'sender_id',
        'attachments',
        'is_internal_note',
        'read_at'
    ];

    protected $casts = [
        'attachments' => 'array',
        'is_internal_note' => 'boolean',
        'read_at' => 'datetime'
    ];

    protected $appends = [
        'sender_name',
        'is_read',
        'attachment_urls'
    ];

    // العلاقات
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function sender(): MorphTo
    {
        return $this->morphTo();
    }

    // Accessors
    public function getSenderNameAttribute(): string
    {
        if ($this->sender_type === 'client') {
            $client = Client::find($this->sender_id);
            return $client ? $client->first_name . ' ' . $client->last_name : 'عميل محذوف';
        } elseif ($this->sender_type === 'admin') {
            $admin = Admin::find($this->sender_id);
            return $admin ? $admin->first_name . ' ' . $admin->last_name : 'إداري محذوف';
        }

        return 'مرسل غير معروف';
    }

    public function getIsReadAttribute(): bool
    {
        return !is_null($this->read_at);
    }

    public function getAttachmentUrlsAttribute(): array
    {
        if (!$this->attachments) {
            return [];
        }

        return collect($this->attachments)->map(function ($attachment) {
            return [
                'name' => $attachment['name'],
                'size' => $attachment['size'],
                'type' => $attachment['type'],
                'url' => Storage::url($attachment['path']),
                'download_url' => route('tickets.download-attachment', [
                    'messageId' => $this->id,
                    'fileName' => $attachment['name']
                ])
            ];
        })->toArray();
    }

    // Scopes
    public function scopeForTicket($query, $ticketId)
    {
        return $query->where('ticket_id', $ticketId);
    }

    public function scopeBySender($query, $senderType, $senderId)
    {
        return $query->where('sender_type', $senderType)
                     ->where('sender_id', $senderId);
    }

    public function scopeByClient($query, $clientId)
    {
        return $query->where('sender_type', 'client')
                     ->where('sender_id', $clientId);
    }

    public function scopeByAdmin($query, $adminId)
    {
        return $query->where('sender_type', 'admin')
                     ->where('sender_id', $adminId);
    }

    public function scopePublic($query)
    {
        return $query->where('is_internal_note', false);
    }

    public function scopeInternal($query)
    {
        return $query->where('is_internal_note', true);
    }

    public function scopeUnread($query)
    {
        return $query->whereNull('read_at');
    }

    public function scopeRead($query)
    {
        return $query->whereNotNull('read_at');
    }

    public function scopeWithAttachments($query)
    {
        return $query->whereNotNull('attachments');
    }

    // وظائف مساعدة
    public function markAsRead(): void
    {
        if (!$this->is_read) {
            $this->update(['read_at' => now()]);
        }
    }

    public function hasAttachments(): bool
    {
        return !empty($this->attachments);
    }

    public function getAttachmentCount(): int
    {
        return $this->attachments ? count($this->attachments) : 0;
    }

    public function canBeEditedBy(string $userType, int $userId): bool
    {
        // يمكن تعديل الرسالة خلال 5 دقائق من الإرسال
        $isRecent = $this->created_at->diffInMinutes(now()) <= 5;
        $isOwner = $this->sender_type === $userType && $this->sender_id === $userId;
        
        return $isRecent && $isOwner;
    }

    public function canBeDeletedBy(string $userType, int $userId): bool
    {
        // الأدمن يمكنه حذف أي رسالة، العميل يمكنه حذف رسائله خلال 10 دقائق
        if ($userType === 'admin') {
            return true;
        }

        $isRecent = $this->created_at->diffInMinutes(now()) <= 10;
        $isOwner = $this->sender_type === $userType && $this->sender_id === $userId;
        
        return $isRecent && $isOwner;
    }

    public static function storeAttachments(array $files): array
    {
        $attachments = [];

        foreach ($files as $file) {
            $path = $file->store('ticket-attachments', 'public');
            
            $attachments[] = [
                'name' => $file->getClientOriginalName(),
                'path' => $path,
                'size' => $file->getSize(),
                'type' => $file->getMimeType(),
                'uploaded_at' => now()->toISOString()
            ];
        }

        return $attachments;
    }

    public function deleteAttachments(): void
    {
        if ($this->attachments) {
            foreach ($this->attachments as $attachment) {
                Storage::disk('public')->delete($attachment['path']);
            }
        }
    }

    // Events
    protected static function boot()
    {
        parent::boot();

        static::created(function ($message) {
            // تحديث آخر رد في التذكرة
            $message->ticket->updateLastReply($message->sender_type);
            
            // تغيير حالة التذكرة إذا لزم الأمر
            if ($message->sender_type === 'client' && $message->ticket->status === 'resolved') {
                $message->ticket->update(['status' => 'open']);
            }
        });

        static::deleting(function ($message) {
            // حذف الملفات المرفقة
            $message->deleteAttachments();
        });
    }
}
