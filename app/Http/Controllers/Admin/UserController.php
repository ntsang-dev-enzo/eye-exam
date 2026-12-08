<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faculty;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * Display a listing of teacher and student accounts with search and filter capabilities.
     */
    public function index(Request $request)
    {
        $query = User::whereIn('role', ['teacher', 'student']);

        // Search by keyword (name, email, code)
        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        // Filter by role (teacher, student)
        if ($request->filled('role') && in_array($request->input('role'), ['teacher', 'student'])) {
            $query->where('role', $request->input('role'));
        }

        // Filter by status (active, inactive, locked)
        if ($request->filled('status') && in_array($request->input('status'), ['active', 'inactive', 'locked'])) {
            $query->where('status', $request->input('status'));
        }

        // Order newest accounts first and paginate with query params preserved
        $users = $query->latest('id')->paginate(12)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    /**
     * Show form to create a new student or teacher account.
     */
    public function create(Request $request)
    {
        $defaultRole = in_array($request->query('role'), ['teacher', 'student'], true)
            ? $request->query('role')
            : 'student';

        $faculties = Faculty::where('status', 'active')->orderBy('name')->get();
        $subjects = Subject::where('status', true)->orderBy('name')->get();

        return view('admin.users.create', compact('defaultRole', 'faculties', 'subjects'));
    }

    /**
     * Store a newly created student or teacher account.
     */
    public function store(Request $request)
    {
        $validated = $this->validateUserPayload($request);

        $user = DB::transaction(function () use ($validated, $request) {
            $user = User::create([
                'role' => $validated['role'],
                'code' => $validated['code'],
                'name' => trim($validated['name']),
                'email' => $validated['email'],
                'password' => $validated['password'],
                'department' => !empty($validated['department']) ? trim($validated['department']) : null,
                'status' => $validated['status'],
            ]);

            if ($user->role === 'teacher') {
                $this->syncTeacherSubjects($user, $request->input('subject_ids', []));
            }

            return $user;
        });

        $roleLabel = $user->role === 'teacher' ? 'giảng viên' : 'sinh viên';

        return redirect()->route('admin.users.index')
            ->with('success', "Đã thêm tài khoản {$roleLabel} {$user->name} ({$user->code}) thành công!");
    }

    /**
     * Show form to edit an existing student or teacher account.
     */
    public function edit(User $user)
    {
        if (!in_array($user->role, ['teacher', 'student'], true)) {
            return redirect()->route('admin.users.index')
                ->with('error', 'Không thể chỉnh sửa tài khoản quản trị tại đây.');
        }

        $faculties = Faculty::where('status', 'active')->orderBy('name')->get();
        $subjects = Subject::where('status', true)->orderBy('name')->get();
        $assignedSubjectIds = DB::table('subject_teacher')
            ->where('teacher_id', $user->id)
            ->pluck('subject_id')
            ->toArray();

        return view('admin.users.edit', compact('user', 'faculties', 'subjects', 'assignedSubjectIds'));
    }

    /**
     * Update an existing student or teacher account.
     */
    public function update(Request $request, User $user)
    {
        if (!in_array($user->role, ['teacher', 'student'], true)) {
            return redirect()->route('admin.users.index')
                ->with('error', 'Không thể chỉnh sửa tài khoản quản trị tại đây.');
        }

        $validated = $this->validateUserPayload($request, $user);

        DB::transaction(function () use ($user, $validated, $request) {
            $updateData = [
                'role' => $validated['role'],
                'code' => $validated['code'],
                'name' => trim($validated['name']),
                'email' => $validated['email'],
                'department' => !empty($validated['department']) ? trim($validated['department']) : null,
                'status' => $validated['status'],
            ];

            if (!empty($validated['password'])) {
                $updateData['password'] = $validated['password'];
            }

            $user->update($updateData);

            $subjectIds = $user->role === 'teacher' ? $request->input('subject_ids', []) : [];
            $this->syncTeacherSubjects($user, $subjectIds);
        });

        return redirect()->route('admin.users.index')
            ->with('success', "Đã cập nhật tài khoản {$user->name} ({$user->code}) thành công!");
    }

    /**
     * Normalize and validate payload for creating or updating a student/teacher account.
     */
    private function validateUserPayload(Request $request, ?User $existingUser = null): array
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code'))),
            'email' => strtolower(trim((string) $request->input('email'))),
        ]);

        $ignoreId = $existingUser?->id;
        $passwordRule = $existingUser ? 'nullable|string|min:6|confirmed' : 'required|string|min:6|confirmed';

        return $request->validate([
            'role' => 'required|in:teacher,student',
            'code' => ['required', 'string', 'max:50', Rule::unique('users', 'code')->ignore($ignoreId)],
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($ignoreId)],
            'password' => $passwordRule,
            'department' => 'nullable|string|max:255',
            'status' => 'required|in:active,inactive,locked',
            'subject_ids' => 'nullable|array',
            'subject_ids.*' => 'integer|exists:subjects,id',
        ], [
            'role.required' => 'Vui lòng chọn vai trò tài khoản.',
            'role.in' => 'Vai trò chỉ hỗ trợ Giảng viên hoặc Sinh viên.',
            'code.required' => 'Vui lòng nhập mã số (Mã SV / Mã GV).',
            'code.unique' => 'Mã số này đã tồn tại trong hệ thống.',
            'name.required' => 'Vui lòng nhập họ và tên.',
            'email.required' => 'Vui lòng nhập địa chỉ email.',
            'email.email' => 'Địa chỉ email không hợp lệ.',
            'email.unique' => 'Email này đã được sử dụng.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
            'password.min' => 'Mật khẩu phải có ít nhất 6 ký tự.',
            'password.confirmed' => 'Xác nhận mật khẩu không khớp.',
        ]);
    }

    /**
     * Delete a student or teacher account.
     */
    public function destroy(User $user)
    {
        if (!in_array($user->role, ['teacher', 'student'], true) || $user->id === auth()->id()) {
            return back()->with('error', 'Không thể xóa tài khoản quản trị hoặc tài khoản đang đăng nhập.');
        }

        try {
            $userName = $user->name;
            $userCode = $user->code;

            if ($user->avatar) {
                \App\Services\SecureMediaService::delete($user->avatar);
            }
            if (!empty($user->face_images) && is_array($user->face_images)) {
                foreach ($user->face_images as $p) {
                    \App\Services\SecureMediaService::delete($p);
                }
            }

            $user->delete();

            return redirect()->route('admin.users.index')
                ->with('success', "Đã xóa tài khoản {$userName} ({$userCode}) khỏi hệ thống.");
        } catch (\Throwable $e) {
            return back()->with('error', 'Không thể xóa tài khoản này vì đã phát sinh dữ liệu liên quan (lớp học, đề thi hoặc bài làm). Bạn có thể chuyển trạng thái sang Tạm khóa hoặc Đã khóa.');
        }
    }

    /**
     * Sync qualified subjects for a teacher across both subject_teacher and subject_user tables.
     */
    private function syncTeacherSubjects(User $user, array $subjectIds): void
    {
        $subjectIds = array_values(array_unique(array_map('intval', $subjectIds)));

        DB::table('subject_teacher')->where('teacher_id', $user->id)->delete();
        DB::table('subject_user')->where('user_id', $user->id)->delete();

        if (empty($subjectIds)) {
            return;
        }

        $now = now();
        DB::table('subject_teacher')->insert(array_map(fn ($subjectId) => [
            'subject_id' => $subjectId,
            'teacher_id' => $user->id,
            'created_at' => $now,
            'updated_at' => $now,
        ], $subjectIds));

        DB::table('subject_user')->insert(array_map(fn ($subjectId) => [
            'subject_id' => $subjectId,
            'user_id' => $user->id,
            'created_at' => $now,
            'updated_at' => $now,
        ], $subjectIds));
    }

    /**
     * Reset Face ID registration for a student to allow re-registration if errors occur.
     */
    public function resetFaceId(User $user)
    {
        if ($user->role !== 'student') {
            return back()->with('error', 'Chỉ có thể đặt lại Face ID cho tài khoản sinh viên.');
        }

        // Remove old photos from storage if present
        if (!empty($user->face_images) && is_array($user->face_images)) {
            foreach ($user->face_images as $p) {
                \App\Services\SecureMediaService::delete($p);
            }
        }
        if ($user->frontal_face_path) {
            \App\Services\SecureMediaService::delete($user->frontal_face_path);
        }
        if ($user->left_face_path) {
            \App\Services\SecureMediaService::delete($user->left_face_path);
        }
        if ($user->right_face_path) {
            \App\Services\SecureMediaService::delete($user->right_face_path);
        }

        $user->update([
            'face_registered' => false,
            'face_registered_at' => null,
            'face_embedding' => null,
            'face_images' => null,
            'frontal_face_path' => null,
            'left_face_path' => null,
            'right_face_path' => null,
        ]);

        return back()->with('success', "Đã đặt lại Face ID cho sinh viên {$user->name} ({$user->code}). Sinh viên đã được cấp quyền chụp lại khuôn mặt mới.");
    }

    /**
     * Upload and update a user's separate avatar image via Admin.
     */
    public function updateAvatar(Request $request, User $user)
    {
        $request->validate([
            'avatar' => 'required|image|mimes:jpeg,png,jpg,webp|max:3072',
        ], [
            'avatar.required' => 'Vui lòng chọn một tệp ảnh đại diện.',
            'avatar.image' => 'Tệp tải lên phải là hình ảnh hợp lệ.',
            'avatar.mimes' => 'Định dạng ảnh cho phép: jpeg, png, jpg, webp.',
            'avatar.max' => 'Dung lượng ảnh tối đa là 3MB.',
        ]);

        // Remove old avatar if exists
        if ($user->avatar) {
            \App\Services\SecureMediaService::delete($user->avatar);
        }

        $file = $request->file('avatar');
        $binary = file_get_contents($file->getRealPath());
        $folder = "avatars/{$user->id}";
        $fileName = "{$folder}/avatar_" . time() . ".enc";
        \App\Services\SecureMediaService::storeEncrypted($fileName, $binary, 'local');

        $user->update([
            'avatar' => $fileName,
        ]);

        return back()->with('success', "Đã cập nhật ảnh đại diện (avatar) cho {$user->name} thành công!");
    }

    /**
     * Delete user avatar and revert to default initial badge.
     */
    public function deleteAvatar(User $user)
    {
        if ($user->avatar) {
            \App\Services\SecureMediaService::delete($user->avatar);
            $user->update(['avatar' => null]);
        }

        return back()->with('success', "Đã xóa ảnh đại diện của {$user->name}. Hệ thống sẽ sử dụng biểu tượng chữ cái mặc định.");
    }
}
