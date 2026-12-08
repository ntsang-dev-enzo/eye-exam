@extends('layouts.admin')

@section('title', 'Quản lý Sinh viên Lớp học phần: ' . $class->name)

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.classes.index') }}" class="text-slate-500 hover:text-slate-800 text-sm">← Quay lại danh sách lớp</a>
            </div>
            <h1 class="text-xl font-bold text-slate-900 tracking-tight mt-1">Lớp học phần: {{ $class->name }}</h1>
            <p class="text-sm text-slate-500 font-mono">{{ $class->code }} • {{ $class->semester->name ?? '' }} ({{ $class->semester->academic_year ?? '' }})</p>
        </div>
        <div>
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold {{ $class->students->count() >= $class->max_students ? 'bg-rose-100 text-rose-800' : 'bg-blue-100 text-blue-800' }}">
                Sĩ số: {{ $class->students->count() }} / {{ $class->max_students }} sinh viên
            </span>
        </div>
    </div>

    @if(session('success'))
        <div class="p-3.5 bg-emerald-50 border border-emerald-200 rounded-md flex items-center justify-between text-emerald-800 text-sm font-medium">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                <span>{{ session('success') }}</span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700">&times;</button>
        </div>
    @endif

    @if(session('error'))
        <div class="p-3.5 bg-rose-50 border border-rose-200 rounded-md flex items-center justify-between text-rose-800 text-sm font-medium">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                <span>{{ session('error') }}</span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-700">&times;</button>
        </div>
    @endif

    @if(session('info'))
        <div class="p-3.5 bg-blue-50 border border-blue-200 rounded-md flex items-center justify-between text-blue-800 text-sm font-medium">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                <span>{{ session('info') }}</span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-blue-500 hover:text-blue-700">&times;</button>
        </div>
    @endif

    @if($errors->any())
        <div class="p-3.5 bg-rose-50 border border-rose-200 rounded-md text-rose-800 text-sm">
            <ul class="list-disc pl-5 space-y-1">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Thông tin tổng quan lớp -->
    <div class="bg-white rounded-lg border border-slate-200 p-4 grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
        <div>
            <div class="text-xs text-slate-400 font-medium">Môn học</div>
            <div class="font-semibold text-slate-800">{{ $class->subject->name ?? '---' }}</div>
            <div class="text-xs text-blue-600 font-mono">{{ $class->subject->code ?? '' }} ({{ $class->subject->credits ?? 0 }} TC)</div>
        </div>
        <div>
            <div class="text-xs text-slate-400 font-medium">Giảng viên đứng lớp</div>
            <div class="font-semibold text-slate-800">{{ $class->teacher->name ?? 'Chưa phân công' }}</div>
            <div class="text-xs text-slate-500">{{ $class->teacher->email ?? '' }}</div>
        </div>
        <div>
            <div class="text-xs text-slate-400 font-medium">Trạng thái lớp</div>
            <div>
                @if($class->status === 'open')
                    <span class="inline-flex items-center gap-1.5 text-xs font-medium text-emerald-600">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0"></span>
                        Đang mở ĐK
                    </span>
                @elseif($class->status === 'ongoing')
                    <span class="inline-flex items-center gap-1.5 text-xs font-medium text-blue-600">
                        <span class="w-1.5 h-1.5 rounded-full bg-blue-500 shrink-0"></span>
                        Đang diễn ra
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-500">
                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400 shrink-0"></span>
                        Đã kết thúc
                    </span>
                @endif
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Danh sách sinh viên đã ghi danh (2 cột) -->
        <div class="lg:col-span-2 space-y-4">
            <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
                <div class="p-4 border-b border-slate-200 flex items-center justify-between">
                    <h3 class="font-bold text-slate-900 text-sm">Danh sách Sinh viên chính thức ({{ $class->students->count() }})</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                                <th class="py-2.5 px-3">STT</th>
                                <th class="py-2.5 px-3">Mã SV</th>
                                <th class="py-2.5 px-3">Họ và tên</th>
                                <th class="py-2.5 px-3">Email</th>
                                <th class="py-2.5 px-3 text-right">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            @forelse($class->students as $index => $student)
                                <tr class="hover:bg-slate-50/70 transition-colors">
                                    <td class="py-2.5 px-3 text-slate-400 text-xs">{{ $index + 1 }}</td>
                                    <td class="py-2.5 px-3 font-mono font-semibold text-slate-800 text-xs">{{ $student->code ?? '---' }}</td>
                                    <td class="py-2.5 px-3 font-medium text-slate-900">{{ $student->name }}</td>
                                    <td class="py-2.5 px-3 text-slate-500 text-xs">{{ $student->email }}</td>
                                    <td class="py-2.5 px-3 text-right">
                                        <form action="{{ route('admin.classes.remove-student', [$class, $student]) }}" method="POST" class="inline" onsubmit="return confirm('Bạn có chắc muốn xóa sinh viên này khỏi lớp?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-rose-600 hover:text-rose-800 text-xs font-medium">Xóa</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-6 text-center text-slate-400 text-xs">Chưa có sinh viên nào trong lớp này.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Panel Ghi danh & Import sinh viên (1 cột) -->
        <div class="space-y-6">
            <!-- Ghi danh sinh viên thủ công -->
            <div class="bg-white rounded-lg border border-slate-200 p-4 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="font-bold text-slate-900 text-sm">Thêm sinh viên vào lớp</h3>
                    <span class="text-[11px] font-medium text-slate-500">Còn trống {{ max(0, $class->max_students - $class->students->count()) }} chỗ</span>
                </div>

                @if($class->students->count() >= $class->max_students)
                    <div class="p-3 bg-amber-50 border border-amber-200 rounded text-amber-800 text-xs">
                        Lớp học phần này đã đạt sĩ số tối đa ({{ $class->max_students }}). Vui lòng nâng sĩ số tối đa nếu muốn thêm tiếp.
                    </div>
                @elseif($availableStudents->isEmpty())
                    <div class="p-3 bg-slate-50 border border-slate-200 rounded text-slate-500 text-xs text-center">
                        Tất cả sinh viên đang hoạt động đều đã có trong lớp này.
                    </div>
                @else
                    <form action="{{ route('admin.classes.enroll', $class) }}" method="POST" class="space-y-3"
                          x-data="studentPicker({{ $availableStudents->map(fn($s) => ['id' => $s->id, 'code' => $s->code ?? '', 'name' => $s->name, 'email' => $s->email])->values()->toJson() }})">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Tìm và chọn sinh viên</label>
                            <input type="text" x-model="search" placeholder="Tìm theo mã SV, họ tên, email..."
                                   class="w-full h-9 px-3 border border-slate-200 rounded-md text-xs bg-white focus:border-blue-600 focus:outline-none">
                        </div>

                        <div class="flex items-center justify-between text-[11px]">
                            <div class="flex items-center gap-2">
                                <button type="button" @click="selectFiltered()" class="text-blue-600 hover:underline font-semibold">Chọn tất cả</button>
                                <span class="text-slate-300">•</span>
                                <button type="button" @click="clearSelection()" class="text-slate-500 hover:underline">Bỏ chọn</button>
                            </div>
                            <span class="text-slate-600">Đã chọn: <strong class="text-blue-600" x-text="selected.length"></strong></span>
                        </div>

                        <div class="max-h-60 overflow-y-auto border border-slate-200 rounded-md divide-y divide-slate-100 bg-slate-50/40">
                            <template x-for="st in filteredStudents" :key="st.id">
                                <label class="flex items-start gap-2.5 px-3 py-2 hover:bg-blue-50/60 cursor-pointer text-xs select-none">
                                    <input type="checkbox" :value="String(st.id)" x-model="selected"
                                           class="mt-0.5 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                                    <div class="min-w-0 flex-1">
                                        <div class="font-semibold text-slate-800 truncate">
                                            <span class="font-mono text-blue-700" x-text="st.code ? st.code + ' - ' : ''"></span>
                                            <span x-text="st.name"></span>
                                        </div>
                                        <div class="text-[11px] text-slate-500 truncate" x-text="st.email"></div>
                                    </div>
                                </label>
                            </template>
                            <div x-show="filteredStudents.length === 0" class="py-4 text-center text-xs text-slate-400">
                                Không tìm thấy sinh viên phù hợp.
                            </div>
                        </div>

                        <template x-for="id in selected" :key="'selected-' + id">
                            <input type="hidden" name="student_ids[]" :value="id">
                        </template>

                        <button type="submit" :disabled="selected.length === 0"
                                :class="selected.length === 0 ? 'bg-slate-300 cursor-not-allowed' : 'bg-blue-600 hover:bg-blue-700'"
                                class="w-full py-2 text-white text-xs font-medium rounded-md shadow-xs transition-colors">
                            Ghi danh vào lớp (<span x-text="selected.length"></span>)
                        </button>
                    </form>
                @endif
            </div>

            <!-- Import nhanh theo danh sách mã / file -->
            <div class="bg-white rounded-lg border border-slate-200 p-4 space-y-4">
                <h3 class="font-bold text-slate-900 text-sm">Import theo Mã SV</h3>
                <form action="{{ route('admin.classes.import-students', $class) }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Dán danh sách mã SV (hoặc email)</label>
                        <textarea name="student_codes" rows="4" placeholder="VD:&#10;SV001&#10;SV002&#10;student3@school.edu.vn" class="w-full p-2 border border-slate-200 rounded-md text-xs font-mono focus:border-blue-600 focus:outline-none"></textarea>
                        <p class="text-[11px] text-slate-400 mt-1">Mỗi mã một dòng hoặc cách nhau bằng dấu phẩy.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Hoặc tải lên file CSV/TXT</label>
                        <input type="file" name="file" accept=".csv,.txt" class="block w-full text-xs text-slate-500 file:mr-2 file:py-1 file:px-2 file:rounded file:border-0 file:text-xs file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
                    </div>

                    <button type="submit" class="w-full py-2 bg-slate-800 hover:bg-slate-900 text-white text-xs font-medium rounded-md shadow-xs transition-colors">
                        Xác nhận Import
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function studentPicker(students) {
    return {
        students: students,
        search: '',
        selected: [],
        get filteredStudents() {
            const q = this.search.trim().toLowerCase();
            if (!q) return this.students;
            return this.students.filter(s =>
                (s.code && s.code.toLowerCase().includes(q)) ||
                (s.name && s.name.toLowerCase().includes(q)) ||
                (s.email && s.email.toLowerCase().includes(q))
            );
        },
        selectFiltered() {
            const ids = new Set(this.selected);
            this.filteredStudents.forEach(s => ids.add(String(s.id)));
            this.selected = Array.from(ids);
        },
        clearSelection() {
            this.selected = [];
        }
    };
}
</script>
@endsection
