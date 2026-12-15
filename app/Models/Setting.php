<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    public static function getVal(string $key, $default = '')
    {
        return static::where('key', $key)->value('value') ?? $default;
    }

    public static function setVal(string $key, $value)
    {
        return static::updateOrCreate(['key' => $key], ['value' => $value]);
    }
}