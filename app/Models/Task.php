<?php

namespace App\Models;

use App\Enums\TaskStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Task extends Model
{
    use HasFactory;

    protected $attributes = [
        'status' => TaskStatus::INCOMPLETE->value,
        'description' => null,
    ];

    protected $fillable = [
        'name',
    ];

    protected function casts(): array
    {
        return [
            'project_id' => 'integer',
            'priority' => 'integer',
            'status' => TaskStatus::class,
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
