<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PortalApp extends Model
{
    protected $fillable = ['name', 'description', 'url', 'icon', 'badge', 'order', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}