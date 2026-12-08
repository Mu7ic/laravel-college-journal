<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A group studies full-time or part-time and is in one semester of one year. Every journal
     * belongs to a semester, so the marks of one term stay apart from the marks of the next.
     */
    public function up(): void
    {
        Schema::table('groups', function (Blueprint $table): void {
            $table->string('study_form', 16)->default('full_time');
            $table->unsignedTinyInteger('semester')->default(1);
        });

        Schema::table('journals', function (Blueprint $table): void {
            $table->unsignedTinyInteger('course')->default(1);
            $table->unsignedTinyInteger('semester')->default(1);
        });

        DB::table('journals')->update([
            'course' => DB::raw('(select course from groups where groups.id = journals.group_id)'),
        ]);

        Schema::table('journals', function (Blueprint $table): void {
            $table->index('group_id');
            $table->dropUnique(['group_id', 'subject_id']);
            $table->unique(['group_id', 'subject_id', 'course', 'semester']);
        });
    }

    public function down(): void
    {
        Schema::table('journals', function (Blueprint $table): void {
            $table->dropUnique(['group_id', 'subject_id', 'course', 'semester']);
            $table->unique(['group_id', 'subject_id']);
            $table->dropIndex(['group_id']);
            $table->dropColumn(['course', 'semester']);
        });

        Schema::table('groups', function (Blueprint $table): void {
            $table->dropColumn(['study_form', 'semester']);
        });
    }
};
