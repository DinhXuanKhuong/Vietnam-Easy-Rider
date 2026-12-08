<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inquiry extends Model
{
    protected $fillable = ['request_id', 'locale', 'service', 'name', 'email', 'message', 'consented_at'];
}
