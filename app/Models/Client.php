<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    use HasFactory;

    protected $fillable = [
        'email',
    ];

    /**
     * A client can monitor up to 10 websites.
     */
    public function websites(): HasMany
    {
        return $this->hasMany(Website::class);
    }
}
