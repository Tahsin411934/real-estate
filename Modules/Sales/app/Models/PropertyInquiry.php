<?php

namespace Modules\Sales\Models;

use Illuminate\Database\Eloquent\Model;

class PropertyInquiry extends Model
{
    protected $table = 'contact_messages';
    protected $fillable = ['name', 'phone', 'email', 'message','project_id'];
}
