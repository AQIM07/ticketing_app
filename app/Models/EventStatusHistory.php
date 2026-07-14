<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EventStatusHistory extends Model
{
    protected $fillable = ['event_id', 'old_status', 'new_status', 'changed_by'];

    public function event()
    {
        return $this->belongsTo(Event::class);
    }
    
    public function user()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
