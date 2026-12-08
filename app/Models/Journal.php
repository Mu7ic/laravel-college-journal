<?php

namespace App\Models;

use App\Support\Term;
use Database\Factories\JournalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One subject taught to one group by one teacher in one semester: the unit a teacher opens to
 * put marks.
 *
 * @property int $course the year of study the subject belongs to
 * @property int $semester the semester of that year, 1 or 2
 */
#[Fillable(['group_id', 'subject_id', 'teacher_id', 'course', 'semester', 'hours'])]
class Journal extends Model
{
    /** @use HasFactory<JournalFactory> */
    use HasFactory;

    /**
     * A journal opened without a semester belongs to the semester the group is in now.
     */
    protected static function booted(): void
    {
        static::creating(function (self $journal): void {
            $current = $journal->group?->term() ?? new Term(1, 1);

            if ($journal->getAttribute('course') === null) {
                $journal->course = $current->course;
            }

            if ($journal->getAttribute('semester') === null) {
                $journal->semester = $current->semester;
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['course' => 'integer', 'semester' => 'integer'];
    }

    /**
     * @return BelongsTo<Group, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    /**
     * @return BelongsTo<Subject, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    /**
     * @return HasMany<Lesson, $this>
     */
    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class)->orderBy('held_on')->orderBy('id');
    }

    public function title(): string
    {
        return ($this->group->name ?? '').' · '.$this->subjectTitle();
    }

    /**
     * The subject, with the semester when the group has already moved on from it.
     */
    public function subjectTitle(): string
    {
        $subject = $this->subject->name ?? '';

        return $this->isCurrent() ? $subject : $subject.' ('.mb_strtolower($this->term()->label()).')';
    }

    public function term(): Term
    {
        return new Term($this->course, $this->semester);
    }

    public function isCurrent(): bool
    {
        return $this->group === null || $this->term()->number() === $this->group->term()->number();
    }

    /**
     * Journals of the semester their group is in now.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeCurrent(Builder $query): Builder
    {
        return $query->whereHas('group', fn (Builder $group): Builder => $group
            ->whereColumn('groups.course', 'journals.course')
            ->whereColumn('groups.semester', 'journals.semester'));
    }

    /**
     * The academic office sees every journal, a teacher their own, a student those of their group.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match (true) {
            $user->isAdmin() => $query,
            $user->isTeacher() => $query->where('teacher_id', $user->getKey()),
            default => $query->where('group_id', $user->group_id ?? 0),
        };
    }
}
