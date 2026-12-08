<?php

namespace Database\Seeders;

use App\Enums\Absence;
use App\Enums\LessonType;
use App\Enums\StudyForm;
use App\Enums\UserRole;
use App\Models\Group;
use App\Models\Journal;
use App\Models\Lesson;
use App\Models\Mark;
use App\Models\MarkChange;
use App\Models\Subject;
use App\Models\User;
use App\Support\Term;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * A small IT department two months into the term, so every screen has something to show:
 * strong and weak students, truants, lessons still waiting for marks, a part-time group and the
 * journals of the semesters the second-year groups have already finished.
 */
class DatabaseSeeder extends Seeder
{
    public const ADMIN_EMAIL = 'office@example.com';

    public const TEACHER_EMAIL = 'teacher@example.com';

    public const STUDENT_EMAIL = 'student@example.com';

    public const PASSWORD = 'password';

    /** How many weeks of lessons the journals hold. */
    private const WEEKS = 8;

    private const TEACHERS = [
        'morozova' => 'Елена Морозова',
        'volkov' => 'Андрей Волков',
        'kim' => 'Марина Ким',
        'gromova' => 'Наталья Громова',
    ];

    /** subject key => [name, short name, planned hours, topics] */
    private const SUBJECTS = [
        'programming' => ['Основы программирования', 'Прогр.', 72, [
            'Переменные и типы данных', 'Условия и ветвления', 'Циклы', 'Функции',
            'Массивы и списки', 'Строки', 'Работа с файлами', 'Обработка ошибок',
        ]],
        'databases' => ['Базы данных', 'БД', 64, [
            'Реляционная модель', 'Проектирование таблиц', 'Запросы SELECT', 'Соединение таблиц',
            'Группировка и агрегаты', 'Индексы', 'Транзакции', 'Нормализация',
        ]],
        'networks' => ['Компьютерные сети', 'Сети', 64, [
            'Модель OSI', 'Адресация IPv4', 'Подсети и маски', 'Коммутация',
            'Маршрутизация', 'Протоколы TCP и UDP', 'Служба DNS', 'Протокол HTTP',
        ]],
        'os' => ['Операционные системы', 'ОС', 56, [
            'Устройство операционной системы', 'Процессы и потоки', 'Управление памятью', 'Файловые системы',
            'Командная строка Linux', 'Права доступа', 'Службы и планировщик', 'Сценарии оболочки',
        ]],
        'math' => ['Математика', 'Матем.', 80, [
            'Матрицы и определители', 'Системы линейных уравнений', 'Пределы', 'Производная',
            'Исследование функций', 'Неопределённый интеграл', 'Определённый интеграл', 'Комбинаторика',
        ]],
        'english' => ['Английский язык', 'Англ.', 48, [
            'Профессия программиста', 'Устройство компьютера', 'Времена группы Simple', 'Чтение документации',
            'Деловая переписка', 'Времена группы Continuous', 'Собеседование', 'Презентация проекта',
        ]],
    ];

    /** How far back the previous semester lies. */
    private const WEEKS_IN_SEMESTER = 26;

    /** group => [form, course, curator, [number of the semester in a row => [subject => teacher]], students] */
    private const GROUPS = [
        'ИТ-11' => [StudyForm::FullTime, 1, 'volkov', [1 => ['programming' => 'morozova', 'os' => 'volkov', 'math' => 'kim', 'english' => 'gromova']], [
            'Алексей Миронов', 'София Кузнецова', 'Тимур Валиев', 'Полина Егорова', 'Максим Захаров',
            'Вероника Лисина', 'Артём Гусев', 'Диана Сафина', 'Кирилл Носов',
        ]],
        'ИТ-21' => [StudyForm::FullTime, 2, 'morozova', [
            1 => ['programming' => 'morozova', 'math' => 'kim', 'english' => 'gromova'],
            2 => ['programming' => 'morozova', 'os' => 'volkov', 'english' => 'gromova'],
            3 => ['databases' => 'morozova', 'networks' => 'volkov', 'math' => 'kim', 'english' => 'gromova'],
        ], [
            'Анна Петрова', 'Иван Соколов', 'Дарья Орлова', 'Ольга Смирнова', 'Роман Фёдоров',
            'Елизавета Власова', 'Глеб Титов', 'Камила Ахмедова', 'Степан Жуков',
        ]],
        'ИТ-22з' => [StudyForm::PartTime, 2, 'kim', [
            1 => ['programming' => 'morozova', 'math' => 'kim'],
            2 => ['programming' => 'morozova', 'os' => 'volkov'],
            3 => ['databases' => 'morozova', 'networks' => 'volkov', 'english' => 'gromova'],
        ], [
            'Мария Лебедева', 'Никита Белов', 'Алина Комарова', 'Денис Попов', 'Юлия Маслова',
            'Павел Рябов', 'Ксения Давыдова', 'Илья Куликов', 'Арина Сорокина',
        ]],
    ];

    /** Students who skip a lot and students who are failing, so the reports are not empty. */
    private const TRUANTS = ['Глеб Титов', 'Кирилл Носов', 'Павел Рябов'];

    private const WEAK = ['Степан Жуков', 'Артём Гусев', 'Глеб Титов'];

    public function run(): void
    {
        mt_srand(2026);

        $password = Hash::make(self::PASSWORD);

        User::query()->create([
            'name' => 'Ольга Назарова', 'email' => self::ADMIN_EMAIL, 'password' => $password, 'role' => UserRole::Admin,
        ]);

        $teachers = [];
        foreach (self::TEACHERS as $key => $name) {
            $teachers[$key] = User::query()->create([
                'name' => $name,
                'email' => $key === 'morozova' ? self::TEACHER_EMAIL : $key.'@example.com',
                'password' => $password,
                'role' => UserRole::Teacher,
            ]);
        }

        $subjects = array_map(
            fn (array $subject): Subject => Subject::query()->create(['name' => $subject[0], 'short_name' => $subject[1]]),
            self::SUBJECTS,
        );

        $number = 0;
        $slot = 0;

        foreach (self::GROUPS as $groupName => [$form, $course, $curator, $plans, $studentNames]) {
            $group = Group::query()->create([
                'name' => $groupName, 'study_form' => $form, 'course' => $course, 'semester' => 1, 'curator_id' => $teachers[$curator]->id,
            ]);
            $current = $group->term()->number();

            $students = [];
            foreach ($studentNames as $name) {
                $number++;
                $students[] = User::query()->create([
                    'name' => $name,
                    'email' => $name === 'Анна Петрова' ? self::STUDENT_EMAIL : 'student'.$number.'@example.com',
                    'password' => $password,
                    'role' => UserRole::Student,
                    'group_id' => $group->id,
                ]);
            }

            foreach ($plans as $termNumber => $plan) {
                $term = Term::fromNumber($termNumber);

                foreach ($plan as $subjectKey => $teacherKey) {
                    $journal = Journal::query()->create([
                        'group_id' => $group->id,
                        'subject_id' => $subjects[$subjectKey]->id,
                        'teacher_id' => $teachers[$teacherKey]->id,
                        'course' => $term->course,
                        'semester' => $term->semester,
                        'hours' => self::SUBJECTS[$subjectKey][2],
                    ]);

                    $this->lessons($journal, self::SUBJECTS[$subjectKey][3], $students, $slot++, $teachers[$teacherKey], ($current - $termNumber) * self::WEEKS_IN_SEMESTER);
                }
            }
        }
    }

    /**
     * Two lessons a week: a lecture and then a practice on the same topic. Every fourth topic
     * ends with a test instead. A journal of an earlier semester holds the same weeks half a year or a year back.
     *
     * @param  list<string>  $topics
     * @param  list<User>  $students
     */
    private function lessons(Journal $journal, array $topics, array $students, int $slot, User $teacher, int $weeksBack = 0): void
    {
        $today = CarbonImmutable::today();
        $lastDay = $today->subWeeks($weeksBack);
        $firstMonday = $lastDay->startOfWeek()->subWeeks(self::WEEKS - 1);
        // Weekday pairs (Mon+Thu, Tue+Fri, Wed+Sat) so journals of one group do not all fall on the same day.
        $weekdays = [$slot % 3, $slot % 3 + 3];
        $marks = [];

        foreach ($topics as $week => $topic) {
            foreach ($weekdays as $half => $weekday) {
                $date = $firstMonday->addWeeks($week)->addDays($weekday);

                if ($date->isAfter($lastDay)) {
                    break 2;
                }

                $type = match (true) {
                    $half === 0 => LessonType::Lecture,
                    $week % 4 === 3 => LessonType::Test,
                    $week % 2 === 1 => LessonType::Lab,
                    default => LessonType::Practice,
                };

                $lesson = Lesson::query()->create([
                    'journal_id' => $journal->id,
                    'held_on' => $date,
                    'type' => $type,
                    'topic' => $type === LessonType::Test ? 'Контрольная работа: '.mb_lcfirst($topic) : $topic,
                    'homework' => $half === 1 && $type !== LessonType::Test ? 'Задания по теме «'.$topic.'»' : null,
                    'created_at' => $date->setTime(9, 0),
                    'updated_at' => $date->setTime(9, 0),
                ]);

                // The latest lessons are left for the visitor to fill in.
                $daysAgo = (int) $date->diffInDays($today);
                if ($daysAgo === 0) {
                    continue;
                }

                foreach ($students as $student) {
                    $mark = $this->mark($student, $type, $daysAgo <= 2);

                    if ($mark !== null) {
                        $marks[] = [
                            'lesson_id' => $lesson->id,
                            'student_id' => $student->id,
                            'score' => $mark['score'],
                            'absence' => $mark['absence']?->value,
                            'created_at' => $date->setTime(15, 0),
                            'updated_at' => $date->setTime(15, 0),
                        ];
                    }
                }
            }
        }

        foreach (array_chunk($marks, 200) as $chunk) {
            Mark::query()->insert($chunk);
        }

        $this->corrections($marks, $teacher);
    }

    /**
     * @return array{score: int|null, absence: Absence|null}|null
     */
    private function mark(User $student, LessonType $type, bool $recent): ?array
    {
        $absent = mt_rand(1, 100) <= (in_array($student->name, self::TRUANTS, true) ? 30 : 5);
        $absence = $absent ? (mt_rand(1, 3) === 1 ? Absence::Excused : Absence::Unexcused) : null;

        $chance = match ($type) {
            LessonType::Lecture => 20,
            LessonType::Practice => 55,
            LessonType::Lab => 85,
            LessonType::Test, LessonType::Exam => 100,
        };
        $graded = mt_rand(1, 100) <= ($recent ? intdiv($chance, 2) : $chance);

        if ($absent) {
            // A missed test is sometimes made up later.
            $madeUp = $type === LessonType::Test && mt_rand(1, 2) === 1;

            return ['score' => $madeUp ? $this->score($student, -1) : null, 'absence' => $absence];
        }

        return $graded ? ['score' => $this->score($student), 'absence' => null] : null;
    }

    private function score(User $student, int $shift = 0): int
    {
        // Each student keeps a level of their own, derived from the name so it is the same on every seed.
        $level = in_array($student->name, self::WEAK, true) ? 2.6 : 3.4 + (crc32($student->name) % 15) / 10;
        $score = (int) round($level + mt_rand(-10, 10) / 10) + $shift;

        return max(config()->integer('journal.min_score'), min(config()->integer('journal.max_score'), $score));
    }

    /**
     * A few marks were corrected after they were set, so the history of changes has entries.
     *
     * @param  list<array{lesson_id: int, student_id: int, score: int|null, absence: string|null, created_at: CarbonImmutable, updated_at: CarbonImmutable}>  $marks
     */
    private function corrections(array $marks, User $teacher): void
    {
        foreach ($marks as $index => $mark) {
            if ($index % 23 !== 7 || $mark['score'] === null || $mark['absence'] !== null || $mark['score'] <= config()->integer('journal.min_score')) {
                continue;
            }

            MarkChange::query()->create([
                'lesson_id' => $mark['lesson_id'],
                'student_id' => $mark['student_id'],
                'user_id' => $teacher->id,
                'old_value' => (string) ($mark['score'] - 1),
                'new_value' => (string) $mark['score'],
                'created_at' => $mark['created_at']->addDay(),
            ]);
        }
    }
}
