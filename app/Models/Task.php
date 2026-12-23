<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\belongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Carbon\Carbon;

class Task extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['title', 'description','status','priority', 'due_date'];

    protected function casts():array
    {
        return [
            'due_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getIsOverdueAttribute()
    {
         return $this->due_date !== null
           && $this->due_date->isBefore(today())
           && $this->status !== 'completed';
    }

    public function scopeOverdue($query)
    {
         return $query
           ->whereNotNull('due_date')
           ->whereDate('due_date', '<', today())
           ->where('status', '!=', 'completed');
    }
}
