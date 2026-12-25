<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class Conversation extends Model {
    protected $fillable = ['user_id','guest_token','title'];
    public function messages(): HasMany { return $this->hasMany(Message::class)->orderBy('id'); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
