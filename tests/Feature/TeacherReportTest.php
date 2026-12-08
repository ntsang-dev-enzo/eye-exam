<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\ExamAssignment;
use App\Models\ExamAttempt;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeacherReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_view_reports_dashboard_and_export_csv(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher', 'status' => 'active']);
        $otherTeacher = User::factory()->create(['role' => 'teacher', 'status' => 'active']);
        $student = User::factory()->create(['role' => 'student', 'code' => 'SV001', 'status' => 'active']);

        $subject = Subject::create([
            'code' => 'CS101',
            'name' => 'Cơ sở dữ liệu',
            'status' => true,
        ]);

        $class = SchoolClass::create([
            'code' => 'LHP_RPT',
            'name' => 'Lớp Báo Cáo 01',
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'max_students' => 50,
            'status' => 'open',
        ]);
        $class->students()->attach($student->id);

        $exam = Exam::create([
            'subject_id' => $subject->id,
            'created_by' => $teacher->id,
            'code' => 'RPT01',
            'title' => 'Kiểm tra Thống kê',
            'duration_minutes' => 30,
            'total_questions' => 5,
            'status' => 'published',
        ]);

        ExamAssignment::create([
            'exam_id' => $exam->id,
            'assigned_by' => $teacher->id,
            'class_id' => $class->id,
            'student_id' => $student->id,
            'assigned_at' => now(),
        ]);

        ExamAttempt::create([
            'exam_id' => $exam->id,
            'student_id' => $student->id,
            'started_at' => now()->subMinutes(10),
            'submitted_at' => now(),
            'status' => 'submitted',
            'score_value' => 8.5,
        ]);

        $response = $this->actingAs($teacher)->get(route('teacher.reports.index'));
        $response->assertOk();
        $response->assertSee('Báo Cáo & Thống Kê Giảng Viên', false);
        $response->assertSee('Lớp Báo Cáo 01');

        $exportResponse = $this->actingAs($teacher)->get(route('teacher.reports.export', ['class_id' => $class->id]));
        $exportResponse->assertOk();
        $this->assertStringContainsString('text/csv', (string) $exportResponse->headers->get('Content-Type'));

        $forbiddenExport = $this->actingAs($otherTeacher)->get(route('teacher.reports.export', ['class_id' => $class->id]));
        $forbiddenExport->assertForbidden();
    }
}
