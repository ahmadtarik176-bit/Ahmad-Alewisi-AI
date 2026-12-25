<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AiSetting extends Model {
    protected $fillable = ['key','value','is_secret'];
    protected $casts = ['is_secret'=>'boolean'];
    public static function get(string $key, mixed $default=null): mixed { $setting=static::query()->where('key',$key)->first(); if(!$setting) return config('ai.'.$key,$default); if($setting->is_secret && $setting->value) return \Illuminate\Support\Facades\Crypt::decryptString($setting->value); return $setting->value; }
}
