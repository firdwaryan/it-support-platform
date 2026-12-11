<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ItamStatusLabel extends Model
{
    use SoftDeletes;

    protected $table = 'status_labels';

    protected function casts(): array
    {
        return [
            'deployable' => 'boolean',
            'pending' => 'boolean',
            'archived' => 'boolean',
        ];
    }

    public function tone(): string
    {
        if ($this->deployable) {
            return 'available';
        }

        if ($this->pending) {
            return 'unconfigured';
        }

        return 'neutral';
    }
}
