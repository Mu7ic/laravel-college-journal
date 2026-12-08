<?php

namespace App\Models;

use App\Enums\StudyForm;
use App\Support\Term;
use Database\Factories\GroupFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property StudyForm $study_form
 * @property int $course the year of study the group is in now
 * @property int $semester the semester of that year, 1 or 2
 */
#[Fillable(['name', 'course', 'semester', 'study_form', 'curator_id'])]
class Group extends Model
{
    /** @use HasFactory<GroupFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'course' => 'integer',
            'semester' => 'integer',
            'study_form' => StudyForm::class,
        ];
    }

    /**
     * The semester the group is in now.
     */
    public function term(): Term
    {
        return new Term(
            max(1, min($this->course, $this->study_form->years())),
            max(1, min($this->semester, Term::SEMESTERS)),
        );
    }

    /**
     * The semesters the group has reached, the current one last.
     *
     * @return list<Term>
     */
    public function terms(): array
    {
        return array_map(Term::fromNumber(...), range(1, $this->term()->number()));
    }

    /**
     * The asked semester when the group has reached it, otherwise the one it is in now.
     */
    public function reachedTerm(?int $number): Term
    {
        $current = $this->term();

        return $number !== null && $number >= 1 && $number <= $current->number() ? Term::fromNumber($number) : $current;
    }

    /**
     * "2 курс из 3, 1 семестр, очная форма"
     */
    public function studyLabel(): string
    {
        return __(':course year of :years, semester :semester, :form', [
            'course' => $this->course,
            'years' => $this->study_form->years(),
            'semester' => $this->term()->semester,
            'form' => mb_strtolower($this->study_form->getLabel()),
        ]);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function curator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'curator_id');
    }

    /**
     * @return HasMany<User, $this>
     */
    public function students(): HasMany
    {
        return $this->hasMany(User::class)->students()->orderBy('name');
    }

    /**
     * @return HasMany<Journal, $this>
     */
    public function journals(): HasMany
    {
        return $this->hasMany(Journal::class);
    }
}
