<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProcurementActivity extends Model
{
    protected $table = 'tk_procurement_activities';

    public $timestamps = false;

    public const ACTIONS = [
        'created' => 'PR Dibuat',
        'updated' => 'PR Diperbarui',
        'submitted' => 'Diajukan ke Supervisor',
        'approved' => 'Disetujui Supervisor',
        'revision_requested' => 'Diminta Revisi',
        'rejected' => 'Ditolak Supervisor',
        'po_updated' => 'Proses PO / Pembelian',
        'received' => 'Barang Diterima',
        'handover' => 'Serah Terima (BAST)',
        'completed' => 'Pengadaan Selesai',
        'cancelled' => 'PR Dibatalkan',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'purchase_request_id',
        'actor_id',
        'actor_name',
        'action',
        'from_status',
        'to_status',
        'summary',
        'notes',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<PurchaseRequest, $this>
     */
    public function purchaseRequest(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequest::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function actionLabel(): string
    {
        return self::ACTIONS[$this->action] ?? ucfirst($this->action);
    }

    public function actorDisplayName(): string
    {
        return $this->actor?->name ?: $this->actor_name;
    }
}
