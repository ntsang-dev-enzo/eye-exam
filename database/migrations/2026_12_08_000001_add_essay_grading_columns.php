<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('exam_answers', function (Blueprint $table) {
            if (!Schema::hasColumn('exam_answers', 'teacher_comment')) {
                $table->text('teacher_comment')->nullable()->after('points_earned');
            }
            if (!Schema::hasColumn('exam_answers', 'graded_at')) {
                $table->timestamp('graded_at')->nullable()->after('answered_at');
            }
        });

        Schema::table('exam_attempts', function (Blueprint $table) {
            if (!Schema::hasColumn('exam_attempts', 'grading_status')) {
                $table->string('grading_status', 32)->default('graded')->after('status');
            }
            if (!Schema::hasColumn('exam_attempts', 'graded_at')) {
                $table->timestamp('graded_at')->nullable()->after('submitted_at');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('exam_answers', function (Blueprint $table) {
            $cols = [];
            if (Schema::hasColumn('exam_answers', 'teacher_comment')) {
                $cols[] = 'teacher_comment';
            }
            if (Schema::hasColumn('exam_answers', 'graded_at')) {
                $cols[] = 'graded_at';
            }
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('exam_attempts', function (Blueprint $table) {
            $cols = [];
            if (Schema::hasColumn('exam_attempts', 'grading_status')) {
                $cols[] = 'grading_status';
            }
            if (Schema::hasColumn('exam_attempts', 'graded_at')) {
                $cols[] = 'graded_at';
            }
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
