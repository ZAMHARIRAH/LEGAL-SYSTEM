<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    protected $fillable = [
        'created_by',
        'title',
        'message',
        'urgency_level',
        'display_scope',
        'is_active',
        'start_date',
        'end_date',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function urgencyLabel(): string
    {
        return match ($this->urgency_level) {
            'low' => 'Low',
            'high' => 'High',
            default => 'Medium',
        };
    }

    public function scopeVisibleForHomepage($query)
    {
        $today = now('Asia/Kuala_Lumpur')->toDateString();

        return $query
            ->where('is_active', true)
            ->whereIn('display_scope', ['homepage', 'all'])
            ->where(function ($q) use ($today) {
                $q->whereNull('start_date')->orWhereDate('start_date', '<=', $today);
            })
            ->where(function ($q) use ($today) {
                $q->whereNull('end_date')->orWhereDate('end_date', '>=', $today);
            });
    }
}
