<?php

namespace App\Models;

use App\Enums\LessonType;
use App\Support\MarkValue;
use Database\Factories\LessonFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * @property LessonType $type
 * @property Carbon $held_on
 */
#[Fillable(['journal_id', 'held_on', 'type', 'topic', 'homework'])]
class Lesson extends Model
{
    /** @use HasFactory<LessonFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Journal, $this>
     */
    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class);
    }

    /**
     * @return HasMany<Mark, $this>
     */
    public function marks(): HasMany
    {
        return $this->hasMany(Mark::class);
    }

    /**
     * @return HasMany<MarkChange, $this>
     */
    public function markChanges(): HasMany
    {
        return $this->hasMany(MarkChange::class);
    }

    /**
     * A teacher's marks close some days after the lesson; see config/journal.php.
     */
    public function isOpenForMarks(): bool
    {
        return $this->held_on->copy()->addDays(config()->integer('journal.edit_days'))->endOfDay()->isFuture();
    }

    /**
     * Set, change or clear a student's mark and write the change to the history.
     */
    public function record(int $studentId, MarkValue $value, ?User $author = null): void
    {
        DB::transaction(function () use ($studentId, $value, $author): void {
            $mark = $this->marks()->where('student_id', $studentId)->lockForUpdate()->first();
            $old = $mark?->value() ?? new MarkValue;

            if ($old->label() === $value->label()) {
                return;
            }

            if ($value->isEmpty()) {
                $mark?->delete();
            } else {
                $this->marks()->updateOrCreate(
                    ['student_id' => $studentId],
                    ['score' => $value->score, 'absence' => $value->absence],
                );
            }

            $this->markChanges()->create([
                'student_id' => $studentId,
                'user_id' => $author?->getKey(),
                'old_value' => $old->isEmpty() ? null : $old->label(),
                'new_value' => $value->isEmpty() ? null : $value->label(),
                'created_at' => now(),
            ]);
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'held_on' => 'date',
            'type' => LessonType::class,
        ];
    }
}
