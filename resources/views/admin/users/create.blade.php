@extends('layouts.admin')

@section('title', 'Thêm tài khoản mới')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-bold text-slate-900 tracking-tight">Thêm tài khoản Sinh viên / Giảng viên</h1>
            <p class="text-sm text-slate-500 mt-0.5">Tạo mới tài khoản đăng nhập vào hệ thống cho sinh viên hoặc giảng viên</p>
        </div>
        <a href="{{ route('admin.users.index') }}" class="text-sm text-slate-600 hover:text-slate-900">← Quay lại</a>
    </div>

    @if($errors->any())
        <div class="p-3.5 bg-rose-50 border border-rose-200 rounded-md text-rose-800 text-sm">
            <ul class="list-disc pl-5 space-y-1">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.users.store') }}" method="POST"
          x-data="{ role: '{{ old('role', $defaultRole) }}' }"
          class="bg-white rounded-lg border border-slate-200 p-6 space-y-5">
        @csrf

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Vai trò <span class="text-rose-500">*</span></label>
                <select name="role" x-model="role" required
                        class="w-full h-10 px-3 border border-slate-200 rounded-md text-sm bg-white focus:border-blue-600 focus:outline-none">
                    <option value="student">Sinh viên</option>
                    <option value="teacher">Giảng viên</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">
                    <span x-text="role === 'teacher' ? 'Mã Giảng viên' : 'Mã Sinh viên'">Mã số</span>
                    <span class="text-rose-500">*</span>
                </label>
                <input type="text" name="code" value="{{ old('code') }}" required
                       :placeholder="role === 'teacher' ? 'VD: GV003' : 'VD: SV006'"
                       class="w-full h-10 px-3 border border-slate-200 rounded-md text-sm uppercase font-mono focus:border-blue-600 focus:outline-none">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Họ và tên <span class="text-rose-500">*</span></label>
                <input type="text" name="name" value="{{ old('name') }}" required placeholder="VD: Nguyễn Văn A"
                       class="w-full h-10 px-3 border border-slate-200 rounded-md text-sm focus:border-blue-600 focus:outline-none">
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Email đăng nhập <span class="text-rose-500">*</span></label>
                <input type="email" name="email" value="{{ old('email') }}" required placeholder="VD: user@example.com"
                       class="w-full h-10 px-3 border border-slate-200 rounded-md text-sm focus:border-blue-600 focus:outline-none">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Mật khẩu <span class="text-rose-500">*</span></label>
                <input type="password" name="password" required minlength="6" placeholder="Tối thiểu 6 ký tự"
                       class="w-full h-10 px-3 border border-slate-200 rounded-md text-sm focus:border-blue-600 focus:outline-none">
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Xác nhận mật khẩu <span class="text-rose-500">*</span></label>
                <input type="password" name="password_confirmation" required minlength="6" placeholder="Nhập lại mật khẩu"
                       class="w-full h-10 px-3 border border-slate-200 rounded-md text-sm focus:border-blue-600 focus:outline-none">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Khoa / Phòng ban</label>
                <input type="text" name="department" value="{{ old('department') }}" list="facultyDepartmentList"
                       placeholder="VD: Khoa CNTT"
                       class="w-full h-10 px-3 border border-slate-200 rounded-md text-sm focus:border-blue-600 focus:outline-none">
                <datalist id="facultyDepartmentList">
                    @foreach($faculties as $faculty)
                        <option value="{{ $faculty->name }}">
                    @endforeach
                </datalist>
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Trạng thái tài khoản <span class="text-rose-500">*</span></label>
                <select name="status" required
                        class="w-full h-10 px-3 border border-slate-200 rounded-md text-sm bg-white focus:border-blue-600 focus:outline-none">
                    <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>Hoạt động</option>
                    <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>Tạm khóa</option>
                    <option value="locked" {{ old('status') === 'locked' ? 'selected' : '' }}>Đã khóa</option>
                </select>
            </div>
        </div>

        <div x-show="role === 'teacher'" x-transition class="pt-2 border-t border-slate-100 space-y-2">
            <label class="block text-sm font-semibold text-slate-700">Môn học đủ điều kiện giảng dạy (tùy chọn)</label>
            <p class="text-xs text-slate-500">Chọn các môn giảng viên phụ trách để phân công ngay khi mở Lớp học phần.</p>
            @if($subjects->isEmpty())
                <p class="text-xs text-slate-400 italic">Chưa có môn học nào đang kích hoạt.</p>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-48 overflow-y-auto p-3 border border-slate-200 rounded-md bg-slate-50/50">
                    @foreach($subjects as $subject)
                        <label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                            <input type="checkbox" name="subject_ids[]" value="{{ $subject->id }}"
                                   {{ in_array($subject->id, old('subject_ids', [])) ? 'checked' : '' }}
                                   class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                            <span class="font-mono font-semibold text-blue-700">{{ $subject->code }}</span>
                            <span class="truncate">{{ $subject->name }}</span>
                        </label>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="pt-4 flex justify-end gap-3 border-t border-slate-100">
            <a href="{{ route('admin.users.index') }}" class="px-4 py-2 border border-slate-200 text-slate-700 text-sm rounded-md hover:bg-slate-50">Hủy</a>
            <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-md shadow-xs">
                Tạo tài khoản
            </button>
        </div>
    </form>
</div>
@endsection
