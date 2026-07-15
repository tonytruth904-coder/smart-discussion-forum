<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Mark extends Model
{
    use HasFactory;

    // database/schema.sql's marks table has no created_at/updated_at columns.
    public $timestamps = false;

    protected $fillable = ['user_id', 'quiz_id', 'score', 'completion_date'];

    protected function casts(): array
    {
        return ['completion_date' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }
}
