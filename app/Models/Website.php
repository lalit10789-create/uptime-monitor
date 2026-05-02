<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Website extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'url',
        'is_up',
        'last_checked_at',
        'last_error',
    ];

    protected $casts = [
        'is_up'           => 'boolean',
        'last_checked_at' => 'datetime',
    ];

    /**
     * Each website belongs to one client.
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
