<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'kategori_id',
        'judul',
        'deskripsi',
        'lokasi',
        'gambar',
        'tanggal_waktu',
        'status_publikasi'
    ];

    protected $casts = [
        'tanggal_waktu' => 'datetime',
    ];

    protected static function booted()
    {
        static::updated(function ($event) {
            if ($event->isDirty('status_publikasi')) {
                EventStatusHistory::create([
                    'event_id' => $event->id,
                    'old_status' => $event->getOriginal('status_publikasi'),
                    'new_status' => $event->status_publikasi,
                    'changed_by' => \Illuminate\Support\Facades\Auth::id(),
                ]);
            }
        });
        
        static::created(function ($event) {
            EventStatusHistory::create([
                'event_id' => $event->id,
                'old_status' => null,
                'new_status' => $event->status_publikasi ?? 'Published',
                'changed_by' => \Illuminate\Support\Facades\Auth::id(),
            ]);
        });
    }

    public function statusHistories()
    {
        return $this->hasMany(EventStatusHistory::class);
    }

    public function tikets()
    {
        return $this->hasMany(Tiket::class);
    }

    public function kategori()
    {
        return $this->belongsTo(Kategori::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function getStatusAttribute()
    {
        if ($this->tanggal_waktu > now()) {
            return 'Upcoming';
        } elseif ($this->tanggal_waktu <= now() && $this->tanggal_waktu > now()->subHours(3)) {
            return 'Ongoing';
        } else {
            return 'Completed';
        }
    }

    public function hasSales()
    {
        return $this->orders()->exists();
    }

    public function scopeUpcoming($query)
    {
        return $query->where('tanggal_waktu', '>', now());
    }

    public function scopeOngoing($query)
    {
        return $query->where('tanggal_waktu', '<=', now())
            ->where('tanggal_waktu', '>', now()->subHours(3));
    }

    public function scopeCompleted($query)
    {
        return $query->where('tanggal_waktu', '<=', now()->subHours(3));
    }

    public function getImageUrlAttribute()
    {
        if ($this->gambar && filter_var($this->gambar, FILTER_VALIDATE_URL)) {
            return $this->gambar;
        }

        if ($this->gambar) {
            return asset('storage/' . $this->gambar);
        }

        return asset('konser.jpg');
    }
}
