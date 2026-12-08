<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Faculty;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminClassEnrollmentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $teacher;
    private SchoolClass $class;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);

        $this->teacher = User::factory()->create([
            'role' => 'teacher',
            'status' => 'active',
        ]);

        $faculty = Faculty::create([
            'code' => 'CNTT',
            'name' => 'Công nghệ thông tin',
            'status' => 'active',
        ]);

        $department = Department::create([
            'faculty_id' => $faculty->id,
            'code' => 'KTPM',
            'name' => 'Kỹ thuật phần mềm',
            'status' => 'active',
        ]);

        $semester = Semester::create([
            'code' => 'HK1_2526',
            'name' => 'Học kỳ 1',
            'academic_year' => '2025-2026',
            'is_current' => true,
        ]);

        $subject = Subject::create([
            'department_id' => $department->id,
            'code' => 'IT101',
            'name' => 'Lập trình cơ bản',
            'credits' => 3,
            'status' => true,
        ]);

        $this->class = SchoolClass::create([
            'code' => 'LHP001',
            'name' => 'Lập trình cơ bản - Nhóm 1',
            'subject_id' => $subject->id,
            'semester_id' => $semester->id,
            'teacher_id' => $this->teacher->id,
            'max_students' => 2,
            'status' => 'open',
        ]);
    }

    public function test_admin_classes_index_shows_add_student_button_and_show_page_renders(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
            'code' => 'SV100',
            'name' => 'Nguyễn Văn A',
            'status' => 'active',
        ]);

        $indexResponse = $this->actingAs($this->admin)->get(route('admin.classes.index'));
        $indexResponse->assertOk();
        $indexResponse->assertSee('+ Sinh viên');
        $indexResponse->assertSee(route('admin.classes.show', $this->class));

        $showResponse = $this->actingAs($this->admin)->get(route('admin.classes.show', $this->class));
        $showResponse->assertOk();
        $showResponse->assertSee('Thêm sinh viên vào lớp');
        $showResponse->assertSee('SV100');
        $showResponse->assertSee($student->email);
    }

    public function test_admin_can_enroll_and_remove_students_with_capacity_and_role_checks(): void
    {
        $student1 = User::factory()->create(['role' => 'student', 'code' => 'SV001', 'status' => 'active']);
        $student2 = User::factory()->create(['role' => 'student', 'code' => 'SV002', 'status' => 'active']);
        $student3 = User::factory()->create(['role' => 'student', 'code' => 'SV003', 'status' => 'active']);

        // Reject enrolling non-student account
        $nonStudentResponse = $this->actingAs($this->admin)->post(route('admin.classes.enroll', $this->class), [
            'student_ids' => [$this->teacher->id],
        ]);
        $nonStudentResponse->assertSessionHasErrors('student_ids.0');

        // Enroll 1 student
        $res1 = $this->actingAs($this->admin)->post(route('admin.classes.enroll', $this->class), [
            'student_ids' => [$student1->id],
        ]);
        $res1->assertSessionHas('success');
        $this->assertDatabaseHas('class_students', [
            'class_id' => $this->class->id,
            'student_id' => $student1->id,
        ]);

        // Re-enrolling student1 + student2 counts only 1 new student (within max_students = 2)
        $res2 = $this->actingAs($this->admin)->post(route('admin.classes.enroll', $this->class), [
            'student_ids' => [$student1->id, $student2->id],
        ]);
        $res2->assertSessionHas('success');
        $this->assertEquals(2, $this->class->students()->count());

        // Exceeding max_students = 2 should fail cleanly
        $res3 = $this->actingAs($this->admin)->post(route('admin.classes.enroll', $this->class), [
            'student_ids' => [$student3->id],
        ]);
        $res3->assertSessionHas('error');
        $this->assertEquals(2, $this->class->students()->count());

        // Remove student1
        $removeRes = $this->actingAs($this->admin)->delete(route('admin.classes.remove-student', [$this->class, $student1]));
        $removeRes->assertSessionHas('success');
        $this->assertDatabaseMissing('class_students', [
            'class_id' => $this->class->id,
            'student_id' => $student1->id,
        ]);
    }
}
