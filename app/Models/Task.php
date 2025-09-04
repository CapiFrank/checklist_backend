<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Task extends Model
{
    /** @use HasFactory<\Database\Factories\TaskFactory> */
    use HasFactory;
    protected $guarded = [];
    protected $casts = [
        'is_my_day' => 'boolean',
        'is_important' => 'boolean',
        'is_scheduled' => 'boolean',
    ];


    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }
}
