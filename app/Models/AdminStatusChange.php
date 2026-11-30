<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdminStatusChange extends Model
{
    protected $fillable = [
        'entity_type',
        'entity_id',
        'from_status',
        'to_status',
        'changed_by',
    ];

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
