<?php

namespace App\Models;

use App\Enums\Absence;
use App\Support\MarkValue;
use Database\Factories\MarkFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property Absence|null $absence
 * @property-read Lesson $lesson
 */
#[Fillable(['lesson_id', 'student_id', 'score', 'absence'])]
class Mark extends Model
{
    /** @use HasFactory<MarkFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Lesson, $this>
     */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function value(): MarkValue
    {
        return new MarkValue($this->score, $this->absence);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'absence' => Absence::class,
        ];
    }
}
