<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;

class ItamAsset extends Model
{
    use SoftDeletes;

    protected $table = 'assets';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'purchase_cost' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<ItamModel, $this>
     */
    public function model(): BelongsTo
    {
        return $this->belongsTo(ItamModel::class, 'model_id');
    }

    /**
     * @return BelongsTo<ItamStatusLabel, $this>
     */
    public function statusLabel(): BelongsTo
    {
        return $this->belongsTo(ItamStatusLabel::class, 'status_id');
    }

    /**
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    /**
     * @return BelongsTo<Location, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function displayName(): string
    {
        return $this->name
            ?: ($this->_snipeit_hostname_3 ?: ($this->model?->name ?: ($this->asset_tag ?: "Aset #{$this->id}")));
    }

    public function hostnameValue(): ?string
    {
        return $this->_snipeit_hostname_3 ?: $this->name;
    }

    /**
     * @param  Builder<ItamAsset>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $clean = is_string($term) ? trim($term) : '';
        if ($clean === '') {
            return $query;
        }

        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $clean).'%';

        return $query->where(function (Builder $q) use ($like): void {
            $q->where('name', 'like', $like)
                ->orWhere('asset_tag', 'like', $like)
                ->orWhere('serial', 'like', $like)
                ->orWhere('_snipeit_hostname_3', 'like', $like)
                ->orWhere('_snipeit_ip_address_2', 'like', $like)
                ->orWhere('_snipeit_mac_address_1', 'like', $like)
                ->orWhere('order_number', 'like', $like)
                ->orWhereHas('model', fn (Builder $m) => $m->where('name', 'like', $like))
                ->orWhereHas('department', fn (Builder $d) => $d->where('name', 'like', $like))
                ->orWhereHas('location', fn (Builder $l) => $l->where('name', 'like', $like))
                ->orWhereHas('assignee', fn (Builder $u) => $u
                    ->where('first_name', 'like', $like)
                    ->orWhere('last_name', 'like', $like)
                    ->orWhere('username', 'like', $like));

            foreach ([
                '_snipeit_user_logon_7',
                '_snipeit_anydesk_id_8',
                '_snipeit_ekstensi_ip_phone_9',
                '_snipeit_remote_ip_rustdesk_22',
                '_snipeit_user_pemegang_23',
                '_snipeit_jabatan_level_24',
            ] as $col) {
                if (Schema::hasColumn('assets', $col)) {
                    $q->orWhere($col, 'like', $like);
                }
            }
        });
    }
}
