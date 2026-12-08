<?php

namespace Tests\Feature;

use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);
    }

    public function test_admin_can_view_create_buttons_and_create_student_and_teacher(): void
    {
        $subject = Subject::create([
            'code' => 'SUBJ01',
            'name' => 'Lập trình Web',
            'status' => true,
        ]);

        $indexRes = $this->actingAs($this->admin)->get(route('admin.users.index'));
        $indexRes->assertOk();
        $indexRes->assertSee('Thêm Sinh viên');
        $indexRes->assertSee('Thêm Giảng viên');

        $createRes = $this->actingAs($this->admin)->get(route('admin.users.create', ['role' => 'teacher']));
        $createRes->assertOk();
        $createRes->assertSee('Lập trình Web');

        // Create student
        $studentRes = $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'role' => 'student',
            'code' => 'sv901',
            'name' => 'Trần Sinh Viên',
            'email' => 'SV901@Example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'department' => 'Khoa CNTT',
            'status' => 'active',
        ]);
        $studentRes->assertRedirect(route('admin.users.index'));
        $studentRes->assertSessionHas('success');

        $student = User::where('code', 'SV901')->firstOrFail();
        $this->assertEquals('student', $student->role);
        $this->assertEquals('sv901@example.com', $student->email);
        $this->assertTrue(Hash::check('secret123', $student->password));

        // Create teacher with subject qualification
        $teacherRes = $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'role' => 'teacher',
            'code' => 'gv901',
            'name' => 'Nguyễn Giảng Viên',
            'email' => 'gv901@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'department' => 'Khoa CNTT',
            'status' => 'active',
            'subject_ids' => [$subject->id],
        ]);
        $teacherRes->assertRedirect(route('admin.users.index'));
        $teacherRes->assertSessionHas('success');

        $teacher = User::where('code', 'GV901')->firstOrFail();
        $this->assertEquals('teacher', $teacher->role);
        $this->assertDatabaseHas('subject_teacher', [
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
        ]);
        $this->assertDatabaseHas('subject_user', [
            'subject_id' => $subject->id,
            'user_id' => $teacher->id,
        ]);
    }

    public function test_admin_can_update_and_delete_user_but_cannot_create_admin_role(): void
    {
        $invalidRoleRes = $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'role' => 'admin',
            'code' => 'AD999',
            'name' => 'Fake Admin',
            'email' => 'fakeadmin@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'status' => 'active',
        ]);
        $invalidRoleRes->assertSessionHasErrors('role');

        $student = User::factory()->create([
            'role' => 'student',
            'code' => 'SV800',
            'status' => 'active',
        ]);

        $editRes = $this->actingAs($this->admin)->get(route('admin.users.edit', $student));
        $editRes->assertOk();

        $updateRes = $this->actingAs($this->admin)->put(route('admin.users.update', $student), [
            'role' => 'student',
            'code' => 'SV800',
            'name' => 'Sinh Viên Đã Sửa',
            'email' => $student->email,
            'department' => 'Khoa Kinh tế',
            'status' => 'locked',
        ]);
        $updateRes->assertRedirect(route('admin.users.index'));
        $student->refresh();
        $this->assertEquals('Sinh Viên Đã Sửa', $student->name);
        $this->assertEquals('locked', $student->status);

        $deleteRes = $this->actingAs($this->admin)->delete(route('admin.users.destroy', $student));
        $deleteRes->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseMissing('users', ['id' => $student->id]);
    }
}
