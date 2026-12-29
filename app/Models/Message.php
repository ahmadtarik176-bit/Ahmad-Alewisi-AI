<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class Message extends Model {
    protected $fillable = ['conversation_id','role','content','prompt_tokens','completion_tokens','grounded_at'];
    protected $casts = ['grounded_at' => 'datetime'];
    public function conversation(): BelongsTo { return $this->belongsTo(Conversation::class); }
    public function attachments(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(MessageAttachment::class); }
}
