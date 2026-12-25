<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class UsageLog extends Model { protected $fillable=['user_id','conversation_id','model','prompt_tokens','completion_tokens','status','error_code']; }
