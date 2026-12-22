<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PublicInquiry extends Model
{
    public const STATUS_NEW = 'new';

    public const STATUS_CONTACTED = 'contacted';

    public const STATUS_RESOLVED = 'resolved';

    public const STATUSES = [
        self::STATUS_NEW => 'New',
        self::STATUS_CONTACTED => 'Contacted',
        self::STATUS_RESOLVED => 'Resolved',
    ];

    protected $fillable = [
        'name',
        'phone',
        'email',
        'subject',
        'message',
        'status',
        'admin_notes',
        'ip_address',
    ];

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function whatsappUrl(): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->phone);
        if (! $digits) {
            return null;
        }
        if (strlen($digits) === 10) {
            $digits = '91'.$digits;
        }

        $text = "Namaste {$this->name}, thank you for contacting *Shri L.D. Ramawat Travels*!";
        if ($this->subject) {
            $text .= " Regarding: {$this->subject}.";
        }

        return 'https://wa.me/'.$digits.'?text='.rawurlencode($text);
    }
}
