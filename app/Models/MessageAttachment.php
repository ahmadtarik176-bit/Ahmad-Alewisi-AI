<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MessageAttachment extends Model
{
    protected $fillable = ['name', 'mime', 'size', 'data_base64'];
    protected $hidden = ['data_base64'];
}
