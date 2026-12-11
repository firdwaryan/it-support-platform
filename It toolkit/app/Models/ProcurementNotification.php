<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProcurementNotification extends Model
{
    protected $table = 'tk_procurement_notifications';

    public $timestamps = false;

    public const TYPES = [
        'approval_needed' => 'Menunggu Persetujuan',
        'approved' => 'Disetujui',
        'revision' => 'Perlu Revisi',
        'rejected' => 'Ditolak',
        'purchasing_update' => 'Pembaruan Purchasing',
        'received' => 'Barang Diterima',
        'completed' => 'Selesai',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'purchase_request_id',
        'title',
        'message',
        'type',
        'read_at',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<PurchaseRequest, $this>
     */
    public function purchaseRequest(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequest::class);
    }

    /**
     * @param  Builder<ProcurementNotification>  $query
     * @return Builder<ProcurementNotification>
     */
    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    public function isUnread(): bool
    {
        return $this->read_at === null;
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? ucfirst($this->type);
    }

    public function typeTone(): string
    {
        return match ($this->type) {
            'approved', 'received', 'completed' => 'available',
            'approval_needed', 'revision', 'purchasing_update' => 'unconfigured',
            'rejected' => 'danger',
            default => 'neutral',
        };
    }
}
