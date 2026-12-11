<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ItamModel extends Model
{
    use SoftDeletes;

    protected $table = 'models';

    /**
     * @return BelongsTo<ItamCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ItamCategory::class, 'category_id');
    }
}
