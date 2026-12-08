@extends('layouts.teacher')

@section('title', 'Kết quả Đề thi')

@section('content')
<div class="max-w-6xl mx-auto space-y-6">
    <div class="flex items-center justify-between gap-4">
        <div class="flex items-center gap-2">
            <a href="{{ route('teacher.exams.index') }}" class="text-sm font-medium text-gray-500 hover:text-blue-600 transition-colors">Quản lý kỳ thi</a>
            <span class="text-gray-400">/</span>
            <span class="text-sm font-semibold text-gray-900">Kết quả Đề thi</span>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('teacher.exams.export-excel', ['exam' => $exam->id, 'class_id' => $selectedClassId ?? 'all']) }}" class="px-3.5 py-2 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-700 rounded-xl transition-colors font-semibold text-sm flex items-center gap-2 shadow-2xs" title="Tải bảng điểm Excel (.xls)">
                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                Xuất Excel
            </a>
            <a href="{{ route('teacher.exams.export-pdf', ['exam' => $exam->id, 'class_id' => $selectedClassId ?? 'all', 'print' => 1]) }}" target="_blank" class="px-3.5 py-2 bg-rose-50 hover:bg-rose-100 border border-rose-200 text-rose-700 rounded-xl transition-colors font-semibold text-sm flex items-center gap-2 shadow-2xs" title="In hoặc lưu báo cáo PDF">
                <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                Xuất PDF
            </a>
            <a href="{{ route('teacher.exams.monitor', $exam) }}" class="px-4 py-2 bg-blue-50 border border-blue-200 text-blue-700 rounded-xl hover:bg-blue-100 transition-colors font-semibold text-sm flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-blue-600 animate-ping"></span>
                Giám sát trực tiếp
            </a>
            <a href="{{ route('teacher.exams.index') }}" class="px-4 py-2 bg-white border border-gray-200 text-gray-700 rounded-xl hover:bg-gray-50 transition-colors font-medium text-sm">
                Quay lại
            </a>
        </div>
    </div>
    
    <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <div class="flex items-center gap-2.5 flex-wrap">
                <h2 class="text-2xl font-bold text-gray-900">Kết quả: {{ $exam->title }}</h2>
                @if($hasEssay ?? false)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-purple-50 text-purple-700 border border-purple-200">
                        Có phần tự luận
                    </span>
                @endif
            </div>
            <p class="text-sm text-gray-500 mt-1">Mã đề: <span class="font-bold text-gray-800">{{ $exam->code }}</span> - Môn: <span class="font-bold text-gray-800">{{ $exam->subject->name ?? 'N/A' }}</span> • Thang điểm: <span class="font-bold text-gray-800">{{ $maxTotalPoints ?? 10 }}</span></p>
        </div>
        <div class="text-right">
            <p class="text-sm text-gray-600">Tổng quan: <span class="font-bold text-blue-600">{{ $stats['total'] }}</span> lượt nộp bài</p>
            @if(($stats['pending_essay'] ?? 0) > 0)
                <p class="text-xs font-bold text-amber-600 mt-1">Chờ chấm tự luận: {{ $stats['pending_essay'] }} bài</p>
            @else
                <p class="text-xs text-gray-500 mt-1">Trạng thái đề: <span class="font-medium {{ $exam->status === 'published' ? 'text-blue-600' : 'text-rose-600' }}">{{ $exam->status === 'published' ? 'Mở' : 'Đóng' }}</span></p>
            @endif
        </div>
    </div>

    <!-- Bộ lọc Xem điểm theo Lớp -->
    @if(isset($examClasses) && $examClasses->isNotEmpty())
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-indigo-100 shadow-sm space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                    </span>
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">Xem điểm theo lớp học phần</h3>
                        <p class="text-xs text-gray-500">Chọn lớp để xem riêng bảng điểm và thống kê của lớp đó</p>
                    </div>
                </div>
                <span class="text-xs font-bold px-3 py-1 rounded-full bg-blue-50 text-blue-700 border border-blue-200 self-start sm:self-auto">
                    @if($selectedClass)
                        Đang xem: {{ $selectedClass->name }}
                    @elseif(($selectedClassId ?? 'all') === 'unassigned')
                        Đang xem: Chưa xếp lớp
                    @else
                        Đang xem: Tất cả lớp
                    @endif
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-2 pt-1">
                @foreach($examClasses as $cls)
                    @php
                        $isActiveClass = ((string)($selectedClassId ?? '') === (string)$cls->id);
                        $clsCount = $classCounts[$cls->id] ?? 0;
                    @endphp
                    <a href="{{ route('teacher.exams.results', ['exam' => $exam->id, 'class_id' => $cls->id]) }}"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold transition-all {{ $isActiveClass ? 'bg-blue-600 text-white shadow-sm ring-2 ring-blue-200' : 'bg-slate-50 hover:bg-blue-50 text-slate-700 hover:text-blue-700 border border-slate-200' }}">
                        <span>{{ $cls->name }}</span>
                        <span class="px-1.5 py-0.5 rounded-md text-[10px] {{ $isActiveClass ? 'bg-blue-700 text-white' : 'bg-white text-slate-500 border border-slate-200' }}">{{ $clsCount }}</span>
                    </a>
                @endforeach

                @if(($unassignedCount ?? 0) > 0)
                    <a href="{{ route('teacher.exams.results', ['exam' => $exam->id, 'class_id' => 'unassigned']) }}"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold transition-all {{ ($selectedClassId ?? '') === 'unassigned' ? 'bg-amber-600 text-white shadow-sm ring-2 ring-amber-200' : 'bg-slate-50 hover:bg-amber-50 text-slate-700 hover:text-amber-700 border border-slate-200' }}">
                        <span>Chưa xếp lớp</span>
                        <span class="px-1.5 py-0.5 rounded-md text-[10px] {{ ($selectedClassId ?? '') === 'unassigned' ? 'bg-amber-700 text-white' : 'bg-white text-slate-500 border border-slate-200' }}">{{ $unassignedCount }}</span>
                    </a>
                @endif

                <a href="{{ route('teacher.exams.results', ['exam' => $exam->id, 'class_id' => 'all']) }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold transition-all {{ ($selectedClassId ?? '') === 'all' ? 'bg-slate-800 text-white shadow-sm' : 'bg-white hover:bg-slate-100 text-slate-600 border border-slate-200' }}">
                    <span>Tất cả lớp</span>
                    <span class="px-1.5 py-0.5 rounded-md text-[10px] {{ ($selectedClassId ?? '') === 'all' ? 'bg-slate-700 text-white' : 'bg-slate-100 text-slate-500' }}">{{ $totalAllAttempts ?? $attempts->count() }}</span>
                </a>
            </div>
        </div>
    @endif

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm text-center">
            <p class="text-xs text-gray-500 font-bold uppercase tracking-wider mb-1">Điểm trung bình</p>
            <p class="text-3xl font-black text-blue-600">{{ number_format($stats['average'], 1) }}</p>
        </div>
        <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm text-center">
            <p class="text-xs text-gray-500 font-bold uppercase tracking-wider mb-1">Cao nhất</p>
            <p class="text-3xl font-black text-emerald-600">{{ $stats['max'] }}</p>
        </div>
        <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm text-center">
            <p class="text-xs text-gray-500 font-bold uppercase tracking-wider mb-1">Thấp nhất</p>
            <p class="text-3xl font-black text-rose-600">{{ $stats['min'] }}</p>
        </div>
        <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm text-center">
            <p class="text-xs text-gray-500 font-bold uppercase tracking-wider mb-1">Tỉ lệ đạt (>= 5)</p>
            <p class="text-3xl font-black text-indigo-600">{{ $stats['pass_rate'] }}%</p>
        </div>
    </div>

    <!-- Bảng điểm & Theo dõi hành vi -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
            <h3 class="font-bold text-gray-900 text-base">Danh sách kết quả & Nhật ký hành vi</h3>
            <span class="text-xs text-gray-500">Nhấp vào thí sinh hoặc nút <span class="font-bold text-blue-600">"Xem hành vi"</span> để đối soát nhật ký chống gian lận.</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50/60 text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        <th class="px-6 py-3.5 border-b border-gray-100 w-12 text-center">STT</th>
                        <th class="px-6 py-3.5 border-b border-gray-100">Thí sinh</th>
                        <th class="px-6 py-3.5 border-b border-gray-100 text-center">Tình trạng</th>
                        <th class="px-6 py-3.5 border-b border-gray-100 text-center">Nộp bài lúc</th>
                        <th class="px-6 py-3.5 border-b border-gray-100 text-center">Điểm số</th>
                        <th class="px-6 py-3.5 border-b border-gray-100 text-center">Chi tiết (Đ/S/B)</th>
                        <th class="px-6 py-3.5 border-b border-gray-100 text-center">Khớp Face ID</th>
                        <th class="px-6 py-3.5 border-b border-gray-100 text-center">Vi phạm</th>
                        <th class="px-6 py-3.5 border-b border-gray-100 text-center">Rời màn hình</th>
                        <th class="px-6 py-3.5 border-b border-gray-100 text-right">Hành vi & Nhật ký</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($attempts as $index => $attempt)
                        <tr class="hover:bg-blue-50/30 transition-colors cursor-pointer" onclick="openStudentBehaviorModal({{ $attempt->id }})">
                            <td class="px-6 py-4 text-center text-sm text-gray-500">{{ $index + 1 }}</td>
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full bg-blue-100 text-blue-700 flex items-center justify-center font-bold text-sm shrink-0">
                                        {{ substr($attempt->student->name ?? '?', 0, 1) }}
                                    </div>
                                    <div>
                                        <p class="text-sm font-bold text-gray-900">{{ $attempt->student->name ?? 'Sinh viên vô danh' }}</p>
                                        <p class="text-xs text-gray-500 font-mono">{{ $attempt->student->code ?? '' }} • {{ $attempt->student->email ?? '' }}</p>
                                        @if($attempt->student && $attempt->student->schoolClasses->isNotEmpty())
                                            <div class="flex flex-wrap gap-1 mt-1">
                                                @foreach($attempt->student->schoolClasses as $stClass)
                                                    <span class="inline-block px-1.5 py-0.5 rounded text-[10px] font-semibold bg-indigo-50 text-indigo-700 border border-indigo-100">{{ $stClass->name }}</span>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-center">
                                @if($attempt->status === 'submitted')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700">Đã nộp bài</span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-50 text-amber-700">Đang thi</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center">
                                @if($attempt->submitted_at)
                                    <span class="font-bold text-gray-900 font-mono text-xs block">{{ $attempt->submitted_at->format('H:i:s') }}</span>
                                    <span class="text-[11px] text-gray-500">{{ $attempt->submitted_at->format('d/m/Y') }}</span>
                                @else
                                    <span class="text-xs text-amber-600 italic">Đang làm bài</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center">
                                @if($attempt->status === 'submitted')
                                    <div class="flex flex-col items-center gap-1">
                                        <span class="text-lg font-black {{ ($hasEssay ?? false) && $attempt->grading_status === 'pending_essay' ? 'text-amber-600' : 'text-blue-600' }}">{{ $attempt->score_value }}</span>
                                        @if($hasEssay ?? false)
                                            @if($attempt->grading_status === 'pending_essay')
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                                    Chờ chấm TL ({{ $attempt->graded_essay_count ?? 0 }}/{{ $attempt->total_essay_count ?? 0 }})
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                    Đã chấm TL
                                                </span>
                                            @endif
                                        @endif
                                    </div>
                                @else
                                    <span class="text-sm text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center">
                                @if($attempt->status === 'submitted')
                                    <div class="flex items-center justify-center gap-2 text-xs font-medium">
                                        <span class="text-emerald-600 font-bold" title="Câu đúng">{{ $attempt->correct_answers }} Đ</span>
                                        <span class="text-gray-300">|</span>
                                        <span class="text-rose-600 font-bold" title="Câu sai">{{ $attempt->wrong_answers }} S</span>
                                        <span class="text-gray-300">|</span>
                                        <span class="text-amber-600 font-bold" title="Chưa làm">{{ $attempt->unanswered }} B</span>
                                    </div>
                                @else
                                    <span class="text-sm text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center">
                                @php
                                    $latestSnap = $attempt->proctorSnapshots ? $attempt->proctorSnapshots->first() : null;
                                    $snapSim = $latestSnap ? $latestSnap->face_similarity : null;
                                @endphp
                                <div class="flex flex-col items-center gap-1">
                                    @if($snapSim !== null)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold {{ $snapSim >= 50 ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}" title="Độ so khớp khuôn mặt camera lúc thi">
                                            <span>Lúc thi:</span>
                                            <strong>{{ $snapSim }}%</strong>
                                        </span>
                                    @elseif($attempt->face_similarity !== null)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold {{ $attempt->face_similarity >= 50 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}" title="Độ so khớp lúc vào thi">
                                            <span>Vào thi:</span>
                                            <strong>{{ $attempt->face_similarity }}%</strong>
                                        </span>
                                    @else
                                        <span class="text-xs text-gray-400 font-medium">Chưa có</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-6 py-4 text-center">
                                @if($attempt->cheat_warnings > 0)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-100 text-rose-800">
                                        {{ $attempt->cheat_warnings }} lần
                                    </span>
                                @else
                                    <span class="text-xs text-gray-400 font-medium">0</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center text-xs">
                                @if($attempt->out_of_screen_time > 0)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 font-bold border border-amber-200">
                                        {{ $attempt->out_of_screen_time }}s
                                    </span>
                                @else
                                    <span class="text-gray-400">0s</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="inline-flex items-center justify-end gap-1.5 flex-wrap">
                                    @if(($hasEssay ?? false) && $attempt->status === 'submitted')
                                        <button type="button" onclick="event.stopPropagation(); openEssayGradingModal({{ $attempt->id }});"
                                            class="inline-flex items-center gap-1 px-3 py-1.5 {{ $attempt->grading_status === 'pending_essay' ? 'bg-amber-500 hover:bg-amber-600 text-white border-amber-600 animate-pulse' : 'bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border-indigo-200' }} font-bold text-xs rounded-xl transition-colors border shadow-sm cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                            {{ $attempt->grading_status === 'pending_essay' ? 'Chấm tự luận' : 'Sửa điểm TL' }}
                                        </button>
                                    @endif
                                    <button type="button" onclick="event.stopPropagation(); openStudentBehaviorModal({{ $attempt->id }});" class="inline-flex items-center px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold text-xs rounded-xl transition-colors border border-blue-200 shadow-sm cursor-pointer">
                                        Xem hành vi
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-6 py-12 text-center text-gray-500">
                                Chưa có sinh viên nào tham gia hoặc nộp bài thi này.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ====================================================
     STUDENT BEHAVIOR & PROCTOR SNAPSHOTS MODAL
     ==================================================== -->
<!-- ====================================================
     STUDENT BEHAVIOR & FACE COMPARISON MODAL
     ==================================================== -->
<div id="behaviorModal" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-gray-900/60 backdrop-blur-sm transition-opacity" onclick="closeBehaviorModal()"></div>
    <div class="flex items-center justify-center min-h-screen px-2 sm:px-4 py-3 sm:py-5 text-center">
        <div class="relative bg-white rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all w-[96vw] max-w-7xl max-h-[96vh] h-[93vh] p-4 sm:p-6 space-y-3.5 flex flex-col z-10">
            
            <!-- Modal Top Bar -->
            <div class="flex items-center justify-between pb-3 border-b border-gray-100 shrink-0">
                <div class="flex items-center gap-3">
                    <div class="w-3 h-3 rounded-full bg-blue-600 animate-pulse"></div>
                    <h3 class="text-base sm:text-lg font-black text-gray-900">Chi tiết Giám sát AI & Nhật ký Thí sinh</h3>
                    <span id="modalAttemptStatus" class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-gray-100 text-gray-700">Đã nộp</span>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="toggleTopOverview()" id="btnToggleTopOverview" class="text-xs font-bold text-slate-600 hover:text-blue-600 px-3 py-1.5 rounded-xl border border-slate-200 hover:bg-slate-50 flex items-center gap-1.5 transition-all shadow-2xs" title="Thu gọn / Mở rộng thông tin sinh viên để tăng không gian">
                        <svg id="toggleTopIcon" class="w-3.5 h-3.5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"></path></svg>
                        <span id="toggleTopText">Thu gọn thông tin</span>
                    </button>
                    <button type="button" onclick="closeBehaviorModal()" class="text-gray-400 hover:text-gray-600 p-1.5 rounded-xl hover:bg-gray-100 transition-colors">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
            </div>

            <!-- Unified Compact Header Bar (Student Identity + Quick Stats + Face ID Comparison) -->
            <div id="modalTopOverview" class="bg-gradient-to-r from-slate-50 via-indigo-50/20 to-blue-50/30 border border-slate-200/80 rounded-2xl p-3 sm:p-3.5 shrink-0 transition-all duration-300">
                <div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-3 sm:gap-4">
                    <!-- Left: Student Info & Stat Badges -->
                    <div class="flex items-center gap-3.5 min-w-0">
                        <div id="modalStudentAvatar" class="w-12 h-12 rounded-2xl bg-gradient-to-br from-blue-600 to-indigo-700 text-white flex items-center justify-center font-black text-lg shadow-md overflow-hidden shrink-0">
                            ?
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <h3 id="modalStudentName" class="text-base sm:text-lg font-black text-gray-900 truncate">Đang tải...</h3>
                            </div>
                            <p class="text-[11px] text-gray-500 mt-0.5 truncate">
                                Mã SV: <span id="modalStudentCode" class="font-bold text-gray-700">...</span> • 
                                Email: <span id="modalStudentEmail" class="text-gray-700">...</span>
                            </p>
                            <!-- Quick Compact Stat Badges -->
                            <div class="flex items-center gap-2 mt-2 flex-wrap">
                                <div class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-rose-50 border border-rose-200 rounded-lg text-rose-700 text-xs font-bold shadow-2xs">
                                    <span>Cảnh báo:</span>
                                    <span id="modalCheatWarnings" class="font-black text-rose-800">0</span>
                                </div>
                                <div class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-amber-50 border border-amber-200 rounded-lg text-amber-700 text-xs font-bold shadow-2xs">
                                    <span>Điện thoại:</span>
                                    <span id="modalPhoneViolations" class="font-black text-amber-800">0</span>
                                </div>
                                <div class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-purple-50 border border-purple-200 rounded-lg text-purple-700 text-xs font-bold shadow-2xs">
                                    <span>Khuôn mặt:</span>
                                    <span id="modalPersonViolations" class="font-black text-purple-800">0</span>
                                </div>
                                <div class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-blue-50 border border-blue-200 rounded-lg text-blue-700 text-xs font-bold shadow-2xs">
                                    <span>Rời màn hình:</span>
                                    <span id="modalOutOfScreen" class="font-black text-blue-800">0s</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right: 3 Face Comparison Photos (Phần Đối soát Face ID rộng rãi, hiển thị đầy đủ các span) -->
                    <div class="bg-white/95 backdrop-blur-xs border border-slate-200/90 rounded-2xl p-3.5 sm:p-4 shadow-xs shrink-0 flex items-center gap-3.5 sm:gap-5 justify-around sm:justify-start self-stretch lg:self-auto">
                        <div class="hidden sm:flex flex-col items-center justify-center pr-3.5 border-r border-slate-200 text-center shrink-0 min-w-[95px]">
                            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Đối soát</span>
                            <span class="text-xs font-black text-indigo-600">Face ID</span>
                            <span id="faceMatchScoreBadge" class="mt-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-indigo-100 text-indigo-800 text-center shadow-2xs whitespace-nowrap">
                                Đang đối chiếu
                            </span>
                        </div>

                        <!-- 1. Enrolled -->
                        <div class="text-center flex flex-col items-center min-w-[92px] sm:min-w-[105px]">
                            <div class="w-18 h-18 sm:w-20 sm:h-20 rounded-2xl bg-slate-100 overflow-hidden border border-slate-200 shadow-xs flex items-center justify-center relative">
                                <img id="compEnrolledImg" class="w-full h-full object-cover hidden" alt="Ảnh hồ sơ gốc">
                                <span id="compEnrolledPlaceholder" class="text-xs text-slate-400 font-semibold">Gốc</span>
                            </div>
                            <span class="text-xs font-bold text-slate-800 mt-2 block whitespace-nowrap">1. Hồ sơ gốc</span>
                            <span class="text-[10px] text-slate-400 block whitespace-nowrap mt-0.5">Đăng ký ban đầu</span>
                        </div>

                        <!-- 2. Pre-exam Scan -->
                        <div class="text-center flex flex-col items-center min-w-[92px] sm:min-w-[105px]">
                            <div class="w-18 h-18 sm:w-20 sm:h-20 rounded-2xl bg-slate-100 overflow-hidden border border-slate-200 shadow-xs flex items-center justify-center relative">
                                <img id="compVerifyImg" class="w-full h-full object-cover hidden" alt="Ảnh quét trước thi">
                                <span id="compVerifyPlaceholder" class="text-xs text-slate-400 font-semibold">Vào thi</span>
                                <div id="compVerifyBadge" class="hidden absolute bottom-1 right-1 px-1.5 py-0.5 rounded-md bg-emerald-600 text-white text-[9px] font-bold shadow-xs">
                                    --%
                                </div>
                            </div>
                            <span class="text-xs font-bold text-slate-800 mt-2 block whitespace-nowrap">2. Quét vào thi</span>
                            <span id="compVerifyTime" class="text-[10px] text-slate-500 font-medium block whitespace-nowrap mt-0.5">Chưa quét</span>
                        </div>

                        <!-- 3. Latest In-exam Snapshot -->
                        <div class="text-center flex flex-col items-center min-w-[92px] sm:min-w-[105px]">
                            <div class="w-18 h-18 sm:w-20 sm:h-20 rounded-2xl bg-slate-100 overflow-hidden border border-slate-200 shadow-xs flex items-center justify-center relative">
                                <img id="compLatestImg" class="w-full h-full object-cover hidden" alt="Ảnh mới nhất">
                                <span id="compLatestPlaceholder" class="text-xs text-slate-400 font-semibold">Chưa có</span>
                                <div id="compLatestStatusBadge" class="hidden absolute top-1 right-1 px-1.5 py-0.5 rounded-md text-[9px] font-bold bg-emerald-500 text-white shadow-xs">
                                    OK
                                </div>
                                <div id="compLatestSimBadge" class="hidden absolute bottom-1 right-1 px-1.5 py-0.5 rounded-md text-[9px] font-bold bg-indigo-600 text-white shadow-xs">
                                    --%
                                </div>
                            </div>
                            <span class="text-xs font-bold text-slate-800 mt-2 block whitespace-nowrap">3. Chụp lúc thi</span>
                            <span id="compLatestSimText" class="text-[10px] font-extrabold text-indigo-700 block whitespace-nowrap mt-0.5">Độ khớp: --%</span>
                            <span id="compLatestTime" class="text-[10px] text-slate-500 font-mono block whitespace-nowrap">Camera phòng thi</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Nav Tabs between Snapshots, Timeline, and Split View -->
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 pb-2.5 shrink-0">
                <div class="flex items-center gap-1.5 sm:gap-2">
                    <button type="button" onclick="switchBehaviorTab('snapshots')" id="tabBtnSnapshots" class="px-3.5 py-1.5 text-xs font-bold rounded-xl bg-blue-600 text-white shadow-sm flex items-center gap-1.5 transition-all">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path></svg>
                        <span>Bộ sưu tập Ảnh AI (<span id="snapshotsCountBadge">0</span>)</span>
                    </button>
                    <button type="button" onclick="switchBehaviorTab('timeline')" id="tabBtnTimeline" class="px-3.5 py-1.5 text-xs font-bold rounded-xl bg-gray-100 text-gray-600 hover:bg-gray-200 transition-colors flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <span>Nhật ký Thao tác (Timeline)</span>
                    </button>
                    <button type="button" onclick="switchBehaviorTab('split')" id="tabBtnSplit" class="px-3.5 py-1.5 text-xs font-bold rounded-xl bg-gray-100 text-gray-600 hover:bg-gray-200 transition-colors flex items-center gap-1.5" title="Xem song song Ảnh AI bên trái và Nhật ký thao tác bên phải">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2"></path></svg>
                        <span class="hidden sm:inline">Xem song song (Ảnh AI + Nhật ký)</span>
                        <span class="sm:hidden">Song song</span>
                    </button>
                </div>

                <!-- Snapshot filters -->
                <div id="snapshotFilterButtons" class="flex items-center gap-1.5">
                    <span class="text-[11px] text-gray-400 font-medium hidden md:inline">Lọc ảnh:</span>
                    <button type="button" onclick="filterSnapshots('all')" class="snapshot-filter-btn px-2.5 py-1 text-xs font-semibold rounded-lg bg-blue-600 text-white shadow-2xs" data-snap-filter="all">Tất cả</button>
                    <button type="button" onclick="filterSnapshots('violations')" class="snapshot-filter-btn px-2.5 py-1 text-xs font-semibold rounded-lg bg-gray-100 text-gray-600 hover:bg-gray-200" data-snap-filter="violations">Vi phạm AI</button>
                    <button type="button" onclick="filterSnapshots('normal')" class="snapshot-filter-btn px-2.5 py-1 text-xs font-semibold rounded-lg bg-gray-100 text-gray-600 hover:bg-gray-200" data-snap-filter="normal">Bình thường</button>
                </div>

                <!-- Timeline filters -->
                <div id="timelineFilterButtons" class="hidden flex items-center gap-1.5">
                    <span class="text-[11px] text-gray-400 font-medium hidden md:inline">Lọc sự kiện:</span>
                    <button type="button" onclick="filterTimeline('all')" class="timeline-tab px-2.5 py-1 text-xs font-semibold rounded-lg bg-blue-600 text-white shadow-2xs" data-filter="all">Tất cả</button>
                    <button type="button" onclick="filterTimeline('violations')" class="timeline-tab px-2.5 py-1 text-xs font-semibold rounded-lg bg-gray-100 text-gray-600 hover:bg-gray-200" data-filter="violations">Vi phạm</button>
                    <button type="button" onclick="filterTimeline('screen')" class="timeline-tab px-2.5 py-1 text-xs font-semibold rounded-lg bg-gray-100 text-gray-600 hover:bg-gray-200" data-filter="screen">Rời màn hình</button>
                </div>
            </div>

            <!-- Content Display Area (Expansive Spacious Viewport) -->
            <div id="contentDisplayArea" class="flex-1 min-h-0 overflow-hidden relative">
                <!-- Content Area 1: Snapshots Gallery -->
                <div id="snapshotsContainer" class="h-full overflow-y-auto pr-1">
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6 gap-3.5 p-1" id="snapshotsGrid">
                        <div class="col-span-full text-center py-12 text-gray-400 text-sm">Đang tải ảnh giám sát...</div>
                    </div>
                </div>

                <!-- Content Area 2: Timeline Event List -->
                <div id="timelineContainer" class="hidden h-full overflow-y-auto pr-2 max-w-4xl mx-auto py-1">
                    <div class="text-center py-12 text-gray-400 text-sm">Đang tải nhật ký thao tác...</div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="pt-2.5 border-t border-gray-100 flex items-center justify-between shrink-0">
                <span class="text-[11px] text-gray-400 hidden sm:inline">Gợi ý: Nhấp vào bất kỳ ảnh nào để phóng to và xem hộp nhận diện AI (Bounding boxes). Dùng "Xem song song" để đối chiếu ảnh và nhật ký cùng lúc.</span>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="closeBehaviorModal()" class="px-4 py-1.5 bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold rounded-xl transition-colors shadow-2xs">
                        Đóng cửa sổ
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ====================================================
     SNAPSHOT BOUNDING BOX INSPECTION LIGHTBOX
     ==================================================== -->
<div id="snapshotLightbox" class="fixed inset-0 z-[60] hidden">
    <div class="absolute inset-0 bg-black/85 backdrop-blur-md" onclick="closeSnapshotLightbox()"></div>
    <div class="flex items-center justify-center min-h-screen p-4 sm:p-6">
        <div class="relative bg-slate-900 text-white rounded-3xl overflow-hidden shadow-2xl max-w-3xl w-full p-5 space-y-4 z-10 border border-slate-700">
            <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                <div>
                    <h4 class="font-black text-sm text-slate-200">Chi tiết Phân tích AI & Bounding Boxes</h4>
                    <p id="lightboxTime" class="text-xs text-slate-400 mt-0.5">--:--:--</p>
                </div>
                <button type="button" onclick="closeSnapshotLightbox()" class="text-slate-400 hover:text-white p-2">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            <!-- Image Viewport with Overlaid Bounding Boxes -->
            <div class="relative aspect-[4/3] w-full max-h-[55vh] bg-black rounded-2xl overflow-hidden flex items-center justify-center">
                <img id="lightboxImg" class="w-full h-full object-contain" alt="Snapshot Phóng to">
                <div id="lightboxBoxLayer" class="absolute inset-0 pointer-events-none"></div>
            </div>

            <!-- Details Description & Detected Labels -->
            <div class="bg-slate-800/80 rounded-xl p-3 border border-slate-700 text-xs space-y-2">
                <div class="flex items-center justify-between">
                    <span class="font-bold text-slate-300">Kết quả phân tích:</span>
                    <span id="lightboxStatusBadge" class="px-2.5 py-0.5 rounded text-[10px] font-bold bg-emerald-500 text-white">Bình thường</span>
                </div>
                <div class="flex items-center justify-between bg-slate-900/60 p-2 rounded-lg border border-slate-700/50">
                    <span class="font-bold text-slate-300">Độ so khớp khuôn mặt (Face ID):</span>
                    <span id="lightboxFaceSimBadge" class="px-2.5 py-0.5 rounded text-[10px] font-bold bg-indigo-600 text-white">
                        --% Khớp
                    </span>
                </div>
                <p id="lightboxDetails" class="text-slate-400 leading-relaxed"></p>
                <div id="lightboxLabelsList" class="flex flex-wrap gap-1.5 pt-1"></div>
            </div>
        </div>
    </div>
</div>

<script>
    const examId = '{{ $exam->id }}';
    let currentAttemptId = null;
    let currentLogsData = [];
    let currentSnapshotsData = [];
    let currentActiveFilter = 'all';
    let currentSnapFilter = 'all';
    let currentTab = 'snapshots';

    function toggleTopOverview() {
        const overview = document.getElementById('modalTopOverview');
        const icon = document.getElementById('toggleTopIcon');
        const text = document.getElementById('toggleTopText');
        if (!overview) return;

        if (overview.classList.contains('hidden')) {
            overview.classList.remove('hidden');
            if (icon) icon.classList.remove('rotate-180');
            if (text) text.innerText = 'Thu gọn thông tin';
        } else {
            overview.classList.add('hidden');
            if (icon) icon.classList.add('rotate-180');
            if (text) text.innerText = 'Mở rộng thông tin';
        }
    }

    function openStudentBehaviorModal(attemptId) {
        currentAttemptId = attemptId;
        document.getElementById('behaviorModal').classList.remove('hidden');
        switchBehaviorTab('snapshots');
        loadStudentBehaviorData(attemptId);
    }

    function closeBehaviorModal() {
        document.getElementById('behaviorModal').classList.add('hidden');
        currentAttemptId = null;
    }

    function filterSnapshots(filter) {
        currentSnapFilter = filter;
        document.querySelectorAll('.snapshot-filter-btn').forEach(btn => {
            if (btn.dataset.snapFilter === filter) {
                btn.className = 'snapshot-filter-btn px-2.5 py-1 text-xs font-semibold rounded-lg bg-blue-600 text-white shadow-2xs';
            } else {
                btn.className = 'snapshot-filter-btn px-2.5 py-1 text-xs font-semibold rounded-lg bg-gray-100 text-gray-600 hover:bg-gray-200';
            }
        });
        renderSnapshotsGrid();
    }

    function switchBehaviorTab(tab) {
        currentTab = tab;
        const btnSnap = document.getElementById('tabBtnSnapshots');
        const btnTime = document.getElementById('tabBtnTimeline');
        const btnSplit = document.getElementById('tabBtnSplit');
        const contentArea = document.getElementById('contentDisplayArea');
        const snapContainer = document.getElementById('snapshotsContainer');
        const timeContainer = document.getElementById('timelineContainer');
        const snapGrid = document.getElementById('snapshotsGrid');
        const snapFilters = document.getElementById('snapshotFilterButtons');
        const timeFilters = document.getElementById('timelineFilterButtons');

        if (tab === 'snapshots') {
            btnSnap.className = 'px-3.5 py-1.5 text-xs font-bold rounded-xl bg-blue-600 text-white shadow-sm flex items-center gap-1.5 transition-all';
            btnTime.className = 'px-3.5 py-1.5 text-xs font-bold rounded-xl bg-gray-100 text-gray-600 hover:bg-gray-200 transition-colors flex items-center gap-1.5';
            if (btnSplit) btnSplit.className = 'px-3.5 py-1.5 text-xs font-bold rounded-xl bg-gray-100 text-gray-600 hover:bg-gray-200 transition-colors flex items-center gap-1.5';

            contentArea.className = 'flex-1 min-h-0 overflow-hidden relative';
            snapContainer.className = 'h-full overflow-y-auto pr-1';
            timeContainer.className = 'hidden h-full overflow-y-auto pr-2 max-w-4xl mx-auto py-1';
            snapGrid.className = 'grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6 gap-3.5 p-1';

            snapFilters.classList.remove('hidden');
            timeFilters.classList.add('hidden');
        } else if (tab === 'timeline') {
            btnTime.className = 'px-3.5 py-1.5 text-xs font-bold rounded-xl bg-blue-600 text-white shadow-sm flex items-center gap-1.5 transition-all';
            btnSnap.className = 'px-3.5 py-1.5 text-xs font-bold rounded-xl bg-gray-100 text-gray-600 hover:bg-gray-200 transition-colors flex items-center gap-1.5';
            if (btnSplit) btnSplit.className = 'px-3.5 py-1.5 text-xs font-bold rounded-xl bg-gray-100 text-gray-600 hover:bg-gray-200 transition-colors flex items-center gap-1.5';

            contentArea.className = 'flex-1 min-h-0 overflow-hidden relative';
            snapContainer.className = 'hidden h-full overflow-y-auto pr-1';
            timeContainer.className = 'h-full overflow-y-auto pr-2 max-w-4xl mx-auto py-1';

            snapFilters.classList.add('hidden');
            timeFilters.classList.remove('hidden');
        } else if (tab === 'split') {
            if (btnSplit) btnSplit.className = 'px-3.5 py-1.5 text-xs font-bold rounded-xl bg-blue-600 text-white shadow-sm flex items-center gap-1.5 transition-all';
            btnSnap.className = 'px-3.5 py-1.5 text-xs font-bold rounded-xl bg-gray-100 text-gray-600 hover:bg-gray-200 transition-colors flex items-center gap-1.5';
            btnTime.className = 'px-3.5 py-1.5 text-xs font-bold rounded-xl bg-gray-100 text-gray-600 hover:bg-gray-200 transition-colors flex items-center gap-1.5';

            contentArea.className = 'flex-1 min-h-0 overflow-hidden grid grid-cols-1 lg:grid-cols-12 gap-3.5';
            snapContainer.className = 'lg:col-span-7 h-full overflow-y-auto pr-2 border-b lg:border-b-0 lg:border-r border-slate-200/80';
            timeContainer.className = 'lg:col-span-5 h-full overflow-y-auto pr-2 py-1';
            snapGrid.className = 'grid grid-cols-2 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-3 p-1';

            snapContainer.classList.remove('hidden');
            timeContainer.classList.remove('hidden');
            snapFilters.classList.remove('hidden');
            timeFilters.classList.remove('hidden');
        }
    }

    function loadStudentBehaviorData(attemptId) {
        fetch(`/giang-vien/de-thi/${examId}/sinh-vien/${attemptId}/hanh-vi`)
            .then(res => res.json())
            .then(data => {
                if (data.error) {
                    alert(data.error);
                    return;
                }

                // Fill Student Info
                const avatarEl = document.getElementById('modalStudentAvatar');
                if (data.student.enrolled_image_url) {
                    avatarEl.innerHTML = `<img src="${data.student.enrolled_image_url}" class="w-full h-full object-cover">`;
                } else {
                    avatarEl.textContent = data.student.initial || '?';
                }
                document.getElementById('modalStudentName').textContent = data.student.name;
                document.getElementById('modalStudentCode').textContent = data.student.code;
                document.getElementById('modalStudentEmail').textContent = data.student.email;
                document.getElementById('modalAttemptStatus').textContent = data.attempt.status_text;
                
                // Fill Stats Overview
                document.getElementById('modalCheatWarnings').textContent = data.stats.cheat_warnings;
                document.getElementById('modalPhoneViolations').textContent = data.stats.phone_violations || 0;
                document.getElementById('modalPersonViolations').textContent = (data.stats.multiple_persons || 0) + (data.stats.face_absent || 0);
                document.getElementById('modalOutOfScreen').textContent = `${data.stats.out_of_screen_time}s`;

                // Fill 3 Comparison Photos
                // 1. Enrolled
                if (data.student.enrolled_image_url) {
                    document.getElementById('compEnrolledImg').src = data.student.enrolled_image_url;
                    document.getElementById('compEnrolledImg').classList.remove('hidden');
                    document.getElementById('compEnrolledPlaceholder').classList.add('hidden');
                } else {
                    document.getElementById('compEnrolledImg').classList.add('hidden');
                    document.getElementById('compEnrolledPlaceholder').classList.remove('hidden');
                }

                // 2. Verification
                if (data.attempt.verification_image_url) {
                    document.getElementById('compVerifyImg').src = data.attempt.verification_image_url;
                    document.getElementById('compVerifyImg').classList.remove('hidden');
                    document.getElementById('compVerifyPlaceholder').classList.add('hidden');
                    document.getElementById('compVerifyBadge').classList.remove('hidden');
                    document.getElementById('compVerifyBadge').innerText = `${data.attempt.face_similarity ?? 70}% Khớp`;
                    document.getElementById('compVerifyTime').innerText = data.attempt.face_verified_at || 'Đã xác thực';
                    
                    document.getElementById('faceMatchScoreBadge').className = 'mt-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800 text-center shadow-2xs whitespace-nowrap';
                    document.getElementById('faceMatchScoreBadge').innerText = `Trùng khớp ${data.attempt.face_similarity ?? 70}%`;
                } else {
                    document.getElementById('compVerifyImg').classList.add('hidden');
                    document.getElementById('compVerifyPlaceholder').classList.remove('hidden');
                    document.getElementById('compVerifyBadge').classList.add('hidden');
                    document.getElementById('compVerifyTime').innerText = 'Chưa quét';

                    document.getElementById('faceMatchScoreBadge').className = 'mt-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-gray-100 text-gray-500 text-center shadow-2xs whitespace-nowrap';
                    document.getElementById('faceMatchScoreBadge').innerText = 'Chưa quét Face ID';
                }

                // 3. Latest in-exam snapshot
                currentSnapshotsData = data.snapshots || [];
                document.getElementById('snapshotsCountBadge').innerText = currentSnapshotsData.length;

                if (currentSnapshotsData.length > 0) {
                    const latest = currentSnapshotsData[0];
                    document.getElementById('compLatestImg').src = latest.image_url;
                    document.getElementById('compLatestImg').classList.remove('hidden');
                    document.getElementById('compLatestPlaceholder').classList.add('hidden');
                    
                    const badge = document.getElementById('compLatestStatusBadge');
                    badge.classList.remove('hidden');
                    if (latest.status === 'violation') {
                        badge.className = 'absolute top-1 right-1 px-1.5 py-0.5 rounded text-[9px] font-bold bg-rose-500 text-white';
                        badge.innerText = 'Vi phạm';
                    } else {
                        badge.className = 'absolute top-1 right-1 px-1.5 py-0.5 rounded text-[9px] font-bold bg-emerald-500 text-white';
                        badge.innerText = 'Bình thường';
                    }

                    const simBadge = document.getElementById('compLatestSimBadge');
                    const simText = document.getElementById('compLatestSimText');
                    if (latest.face_similarity !== null && latest.face_similarity !== undefined) {
                        const simVal = Number(latest.face_similarity);
                        simBadge.classList.remove('hidden');
                        simBadge.className = `absolute bottom-1 right-1 px-1.5 py-0.5 rounded text-[9px] font-bold text-white shadow-xs ${simVal >= 50 ? 'bg-indigo-600' : 'bg-rose-600'}`;
                        simBadge.innerText = `${simVal}% Khớp`;
                        
                        if (simText) {
                            simText.className = `text-[10px] font-extrabold ${simVal >= 50 ? 'text-indigo-700' : 'text-rose-600'} block`;
                            simText.innerText = `Độ khớp lúc thi: ${simVal}%`;
                        }
                    } else {
                        simBadge.classList.add('hidden');
                        if (simText) {
                            simText.className = 'text-[10px] text-slate-400 block';
                            simText.innerText = 'Chưa so khớp mặt';
                        }
                    }

                    document.getElementById('compLatestTime').innerText = latest.captured_time || latest.captured_at;

                    // Update Top Comparison Badge to show both
                    const vSim = data.attempt.face_similarity ? `${data.attempt.face_similarity}% (Vào thi)` : '';
                    const lSim = latest.face_similarity !== null && latest.face_similarity !== undefined ? `${latest.face_similarity}% (Lúc thi)` : '';
                    const combinedText = [vSim, lSim].filter(Boolean).join(' • ');
                    if (combinedText) {
                        document.getElementById('faceMatchScoreBadge').className = 'mt-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-indigo-100 text-indigo-800 text-center shadow-2xs whitespace-nowrap';
                        document.getElementById('faceMatchScoreBadge').innerText = `Khớp Face ID: ${combinedText}`;
                    }
                } else {
                    document.getElementById('compLatestImg').classList.add('hidden');
                    document.getElementById('compLatestPlaceholder').classList.remove('hidden');
                    document.getElementById('compLatestStatusBadge').classList.add('hidden');
                    document.getElementById('compLatestSimBadge').classList.add('hidden');
                    const simText = document.getElementById('compLatestSimText');
                    if (simText) {
                        simText.className = 'text-[10px] text-slate-400 block whitespace-nowrap mt-0.5';
                        simText.innerText = 'Chưa có ảnh';
                    }
                    document.getElementById('compLatestTime').innerText = 'Chưa có ảnh';
                }

                // Render Snapshots Gallery & Timeline
                renderSnapshotsGrid();
                currentLogsData = data.logs || [];
                renderTimeline();
            })
            .catch(err => {
                console.error(err);
            });
    }

    function renderSnapshotsGrid() {
        const grid = document.getElementById('snapshotsGrid');
        grid.innerHTML = '';

        if (currentSnapshotsData.length === 0) {
            grid.innerHTML = `
                <div class="col-span-full bg-gray-50 rounded-2xl p-10 text-center border border-gray-100 flex flex-col items-center justify-center">
                    <svg class="w-10 h-10 text-gray-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                    <p class="text-xs font-semibold text-gray-500">Chưa có ảnh chụp giám sát nào trong bài thi này.</p>
                </div>
            `;
            return;
        }

        let filteredSnaps = currentSnapshotsData;
        if (currentSnapFilter === 'violations') {
            filteredSnaps = currentSnapshotsData.filter(s => s.status === 'violation');
        } else if (currentSnapFilter === 'normal') {
            filteredSnaps = currentSnapshotsData.filter(s => s.status !== 'violation');
        }

        if (filteredSnaps.length === 0) {
            grid.innerHTML = `
                <div class="col-span-full bg-gray-50 rounded-2xl p-10 text-center border border-gray-100 flex flex-col items-center justify-center">
                    <svg class="w-10 h-10 text-gray-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path></svg>
                    <p class="text-xs font-semibold text-gray-500">Không có ảnh nào khớp với bộ lọc "${currentSnapFilter === 'violations' ? 'Vi phạm AI' : 'Bình thường'}".</p>
                </div>
            `;
            return;
        }

        filteredSnaps.forEach((snap) => {
            const originalIdx = currentSnapshotsData.indexOf(snap);
            const isViolation = snap.status === 'violation';
            const card = document.createElement('div');
            card.className = `group bg-white rounded-2xl p-2.5 border ${isViolation ? 'border-rose-300 ring-2 ring-rose-100 shadow-rose-100/50' : 'border-slate-200'} shadow-xs hover:shadow-md hover:border-blue-400 transition-all cursor-pointer flex flex-col justify-between`;
            card.onclick = () => openSnapshotLightbox(originalIdx);

            let tagHtml = `<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800">Hợp lệ</span>`;
            if (isViolation) {
                tagHtml = `<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-600 text-white shadow-xs animate-pulse">Vi phạm AI</span>`;
            }

            let simBadgeHtml = '';
            let simTextHtml = '';
            if (snap.face_similarity !== null && snap.face_similarity !== undefined) {
                const simVal = Number(snap.face_similarity);
                const colorClass = simVal >= 50 ? 'bg-indigo-600 text-white' : 'bg-rose-600 text-white';
                simBadgeHtml = `<span class="px-1.5 py-0.5 rounded text-[9px] font-bold ${colorClass} shadow-xs">${simVal}% Khớp</span>`;
                simTextHtml = `
                    <div class="flex items-center justify-between text-[11px] font-bold px-1.5 py-0.5 bg-slate-50 rounded-md border border-slate-100 mt-1">
                        <span class="text-slate-600">Khớp khuôn mặt:</span>
                        <span class="${simVal >= 50 ? 'text-indigo-700' : 'text-rose-600'} font-extrabold">${simVal}%</span>
                    </div>
                `;
            }

            card.innerHTML = `
                <div>
                    <div class="relative aspect-[4/3] rounded-xl overflow-hidden bg-slate-900 mb-1.5">
                        <img src="${snap.image_url}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                        <div class="absolute top-1.5 right-1.5">${tagHtml}</div>
                        ${simBadgeHtml ? `<div class="absolute top-1.5 left-1.5">${simBadgeHtml}</div>` : ''}
                        <div class="absolute bottom-1.5 left-1.5 px-1.5 py-0.5 bg-black/70 backdrop-blur-xs rounded text-[9px] font-mono text-white">
                            ${snap.captured_time || snap.captured_at}
                        </div>
                    </div>
                    ${simTextHtml}
                </div>
                <p class="text-[11px] text-gray-600 line-clamp-2 leading-tight mt-1.5">${snap.details || 'Khung hình bình thường.'}</p>
            `;
            grid.appendChild(card);
        });
    }

    function openSnapshotLightbox(idx) {
        const snap = currentSnapshotsData[idx];
        if (!snap) return;

        document.getElementById('lightboxImg').src = snap.image_url;
        document.getElementById('lightboxTime').innerText = `Chụp lúc: ${snap.captured_at || ''}`;
        document.getElementById('lightboxDetails').innerText = snap.details || 'Không ghi nhận vi phạm.';
        
        const badge = document.getElementById('lightboxStatusBadge');
        if (snap.status === 'violation') {
            badge.className = 'px-2.5 py-0.5 rounded text-[10px] font-bold bg-rose-500 text-white';
            badge.innerText = 'Phát hiện vi phạm (AI Flag)';
        } else {
            badge.className = 'px-2.5 py-0.5 rounded text-[10px] font-bold bg-emerald-500 text-white';
            badge.innerText = 'Bình thường';
        }

        const faceSimBadge = document.getElementById('lightboxFaceSimBadge');
        if (faceSimBadge) {
            if (snap.face_similarity !== null && snap.face_similarity !== undefined) {
                const simVal = Number(snap.face_similarity);
                faceSimBadge.className = `px-2.5 py-0.5 rounded text-[10px] font-bold text-white ${simVal >= 50 ? 'bg-indigo-600' : 'bg-rose-600'}`;
                faceSimBadge.innerText = `${simVal}% Trùng khớp (${simVal >= 50 ? 'Đạt chuẩn' : 'Cảnh báo: Lệch nhận diện'})`;
            } else {
                faceSimBadge.className = 'px-2.5 py-0.5 rounded text-[10px] font-bold bg-slate-700 text-slate-300';
                faceSimBadge.innerText = 'Không phát hiện khuôn mặt';
            }
        }

        // Draw Bounding Boxes
        const boxLayer = document.getElementById('lightboxBoxLayer');
        boxLayer.innerHTML = '';

        const labelsList = document.getElementById('lightboxLabelsList');
        labelsList.innerHTML = '';

        if (snap.detections && snap.detections.length > 0) {
            snap.detections.forEach(det => {
                const isCheat = ['cell phone', 'book'].includes(det.label);
                const isSecondaryPerson = det.label === 'person';
                const boxColor = isCheat ? '#ef4444' : (isSecondaryPerson ? '#f59e0b' : '#10b981');

                const tag = document.createElement('span');
                tag.className = `px-2 py-0.5 rounded text-[10px] font-bold text-white`;
                tag.style.backgroundColor = boxColor;
                tag.innerText = `${det.label} (${det.confidence}%)`;
                labelsList.appendChild(tag);

                if (det.normalized_box) {
                    const [nx1, ny1, nx2, ny2] = det.normalized_box;
                    const boxEl = document.createElement('div');
                    boxEl.style.position = 'absolute';
                    boxEl.style.left = `${nx1 * 100}%`;
                    boxEl.style.top = `${ny1 * 100}%`;
                    boxEl.style.width = `${(nx2 - nx1) * 100}%`;
                    boxEl.style.height = `${(ny2 - ny1) * 100}%`;
                    boxEl.style.border = `2px solid ${boxColor}`;
                    boxEl.style.borderRadius = '6px';
                    boxEl.style.boxShadow = `0 0 8px ${boxColor}88`;

                    const labelEl = document.createElement('span');
                    labelEl.style.position = 'absolute';
                    labelEl.style.top = '-20px';
                    labelEl.style.left = '0';
                    labelEl.style.backgroundColor = boxColor;
                    labelEl.style.color = '#fff';
                    labelEl.style.fontSize = '10px';
                    labelEl.style.fontWeight = 'bold';
                    labelEl.style.padding = '1px 4px';
                    labelEl.style.borderRadius = '4px';
                    labelEl.style.whiteSpace = 'nowrap';
                    labelEl.innerText = `${det.label} ${det.confidence}%`;
                    boxEl.appendChild(labelEl);

                    boxLayer.appendChild(boxEl);
                }
            });
        }

        document.getElementById('snapshotLightbox').classList.remove('hidden');
    }

    function closeSnapshotLightbox() {
        document.getElementById('snapshotLightbox').classList.add('hidden');
    }

    function filterTimeline(filter) {
        currentActiveFilter = filter;
        document.querySelectorAll('.timeline-tab').forEach(tab => {
            if (tab.dataset.filter === filter) {
                tab.className = 'timeline-tab px-3 py-1 text-xs font-semibold rounded-lg bg-blue-600 text-white';
            } else {
                tab.className = 'timeline-tab px-3 py-1 text-xs font-semibold rounded-lg bg-gray-100 text-gray-600 hover:bg-gray-200';
            }
        });
        renderTimeline();
    }

    function renderTimeline() {
        const container = document.getElementById('timelineContainer');
        container.innerHTML = '';

        let filteredLogs = currentLogsData;
        if (currentActiveFilter === 'violations') {
            filteredLogs = currentLogsData.filter(l => l.severity === 'high' || l.severity === 'medium');
        } else if (currentActiveFilter === 'screen') {
            filteredLogs = currentLogsData.filter(l => ['fullscreen_exit', 'fullscreen_enter', 'tab_switch', 'window_blur', 'window_focus'].includes(l.event_type));
        }

        if (filteredLogs.length === 0) {
            container.innerHTML = `
                <div class="bg-gray-50 rounded-2xl p-8 text-center border border-gray-100">
                    <h5 class="font-bold text-gray-800 text-sm">Không có sự kiện nào</h5>
                    <p class="text-xs text-gray-500 mt-1">Chưa ghi nhận sự kiện vi phạm nào theo bộ lọc này.</p>
                </div>
            `;
            return;
        }

        const timelineList = document.createElement('div');
        timelineList.className = 'relative border-l-2 border-gray-200 ml-4 space-y-5 py-2';

        filteredLogs.forEach(log => {
            let dotColor = 'bg-blue-500 ring-4 ring-blue-100';
            if (log.severity === 'high') dotColor = 'bg-rose-500 ring-4 ring-rose-100';
            else if (log.severity === 'medium') dotColor = 'bg-amber-500 ring-4 ring-amber-100';

            const item = document.createElement('div');
            item.className = 'relative pl-6';
            item.innerHTML = `
                <span class="absolute -left-2 top-1.5 w-3.5 h-3.5 rounded-full ${dotColor}"></span>
                <div class="bg-gray-50/80 hover:bg-gray-100/80 transition-colors p-3.5 rounded-2xl border border-gray-200/80 shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-bold text-gray-900">${log.title}</span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold border ${log.badge}">${log.event_type}</span>
                        </div>
                        <div class="text-right">
                            <span class="text-xs font-mono font-bold text-gray-700">${log.occurred_time || log.occurred_at}</span>
                        </div>
                    </div>
                    <p class="text-xs text-gray-600 leading-relaxed">${log.description}</p>
                    ${log.snapshot_url ? `
                        <div class="mt-2.5 flex items-center gap-3">
                            <a href="${log.snapshot_url}" target="_blank" class="block w-20 h-14 rounded-xl overflow-hidden border border-slate-300 hover:border-blue-500 shadow-sm transition-all group shrink-0">
                                <img src="${log.snapshot_url}" class="w-full h-full object-cover group-hover:scale-105 transition-transform" alt="Snapshot">
                            </a>
                            <a href="${log.snapshot_url}" target="_blank" class="text-xs font-bold text-indigo-600 hover:text-indigo-800 hover:underline">
                                Xem ảnh chụp bằng chứng vi phạm
                            </a>
                        </div>
                    ` : ''}
                    ${log.duration_seconds ? `<div class="mt-2 text-xs font-bold text-amber-700 bg-amber-50 inline-block px-2 py-0.5 rounded-md border border-amber-200">Thời gian vi phạm: ${log.duration_seconds} giây</div>` : ''}
                </div>
            `;
            timelineList.appendChild(item);
        });

        container.appendChild(timelineList);
    }
</script>

<!-- ====================================================
     ESSAY GRADING MODAL (CHẤM ĐIỂM TỰ LUẬN)
     ==================================================== -->
<div id="essayGradingModal" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-gray-900/60 backdrop-blur-sm transition-opacity" onclick="closeEssayGradingModal()"></div>
    <div class="flex items-center justify-center min-h-screen px-3 sm:px-4 py-4">
        <div class="relative bg-white rounded-3xl text-left overflow-hidden shadow-2xl w-full max-w-4xl max-h-[92vh] flex flex-col z-10">
            <!-- Modal Header -->
            <div class="px-6 py-4 border-b border-gray-100 bg-gradient-to-r from-indigo-50/80 to-purple-50/70 flex items-center justify-between shrink-0">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-purple-100 text-purple-800">Chấm phần Tự luận</span>
                        <h3 id="essayStudentName" class="text-lg font-black text-gray-900">Đang tải...</h3>
                    </div>
                    <p id="essayStudentMeta" class="text-xs text-gray-500 mt-0.5">...</p>
                </div>
                <button type="button" onclick="closeEssayGradingModal()" class="text-gray-400 hover:text-gray-600 p-1.5 rounded-xl hover:bg-white transition-colors">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            <!-- Score Overview Strip -->
            <div class="px-6 py-3 bg-slate-50 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-3 text-xs shrink-0">
                <div class="flex items-center gap-4 flex-wrap">
                    <span class="text-slate-600">Điểm trắc nghiệm: <strong id="essayMcScore" class="text-slate-900">0</strong></span>
                    <span class="text-slate-300">|</span>
                    <span class="text-slate-600">Tự luận tối đa: <strong id="essayMaxSectionScore" class="text-purple-700">0</strong></span>
                </div>
                <div class="bg-white px-3 py-1 rounded-xl border border-indigo-200 shadow-2xs">
                    <span class="text-slate-600 font-semibold">Tổng điểm dự kiến: </span>
                    <strong id="essayLiveTotalScore" class="text-indigo-700 font-black text-sm">0</strong>
                </div>
            </div>

            <!-- Questions Body -->
            <div id="essayQuestionsList" class="flex-1 overflow-y-auto p-6 space-y-5 bg-slate-50/50">
                <div class="text-center py-12 text-gray-400 text-sm">Đang tải danh sách câu tự luận...</div>
            </div>

            <!-- Modal Footer -->
            <div class="px-6 py-4 border-t border-gray-100 bg-white flex flex-wrap items-center justify-between gap-3 shrink-0">
                <p id="essaySaveStatusMsg" class="text-xs text-slate-500">Chọn Đúng/Sai hoặc nhập số điểm trên điểm tối đa của từng câu rồi bấm Lưu.</p>
                <div class="flex items-center gap-2.5">
                    <button type="button" onclick="closeEssayGradingModal()" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold rounded-xl transition-colors cursor-pointer">
                        Đóng
                    </button>
                    <button type="button" id="btnSaveEssayGrading" onclick="submitEssayGrading()" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow-md transition-colors flex items-center gap-1.5 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        <span>Lưu kết quả chấm bài</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    let gradingAttemptId = null;
    let gradingState = {
        mcScore: 0,
        totalMaxPoints: 10,
        essays: []
    };

    function escapeHtmlText(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    async function openEssayGradingModal(attemptId) {
        gradingAttemptId = attemptId;
        document.getElementById('essayGradingModal').classList.remove('hidden');
        document.getElementById('essayQuestionsList').innerHTML = '<div class="text-center py-12 text-gray-400 text-sm">Đang tải bài làm tự luận...</div>';
        document.getElementById('essaySaveStatusMsg').className = 'text-xs text-slate-500';
        document.getElementById('essaySaveStatusMsg').textContent = 'Chọn Đúng/Sai hoặc nhập số điểm trên điểm tối đa của từng câu rồi bấm Lưu.';

        try {
            const res = await fetch(`/giang-vien/de-thi/${examId}/luot-thi/${attemptId}/cham-tu-luan`, {
                headers: { 'Accept': 'application/json' }
            });
            if (!res.ok) throw new Error('Không thể tải dữ liệu chấm bài');
            const data = await res.json();

            document.getElementById('essayStudentName').textContent = data.student.name;
            document.getElementById('essayStudentMeta').textContent = `Mã SV: ${data.student.code} • Nộp lúc: ${data.attempt.submitted_at}`;
            document.getElementById('essayMcScore').textContent = `${data.summary.mc_score} / ${data.summary.mc_max_points} đ`;
            document.getElementById('essayMaxSectionScore').textContent = `${data.summary.essay_max_points} đ`;

            gradingState.mcScore = Number(data.summary.mc_score || 0);
            gradingState.totalMaxPoints = Number(data.summary.total_max_points || 10);
            gradingState.essays = (data.essays || []).map(item => ({
                ...item,
                // Giữ nguyên null nếu chưa chấm để giảng viên tự xác nhận
                draft_is_correct: item.is_graded ? Boolean(item.is_correct) : null,
                draft_points: item.is_graded && item.points_earned !== null ? Number(item.points_earned) : '',
                draft_comment: item.teacher_comment || ''
            }));

            renderEssayGradingCards();
            updateLiveEssayTotal();
        } catch (err) {
            console.error(err);
            document.getElementById('essayQuestionsList').innerHTML = '<div class="text-center py-12 text-rose-600 text-sm font-semibold">Lỗi tải dữ liệu bài tự luận. Vui lòng thử lại!</div>';
        }
    }

    function closeEssayGradingModal() {
        document.getElementById('essayGradingModal').classList.add('hidden');
        gradingAttemptId = null;
    }

    function updateLiveEssayTotal() {
        let essaySum = 0;
        gradingState.essays.forEach(item => {
            const p = parseFloat(item.draft_points);
            if (!isNaN(p) && p > 0) essaySum += p;
        });
        const total = gradingState.mcScore + essaySum;
        document.getElementById('essayLiveTotalScore').textContent = `${total.toFixed(2)} / ${gradingState.totalMaxPoints.toFixed(2)} đ`;
    }

    function setEssayCorrectness(idx, isCorrect) {
        const item = gradingState.essays[idx];
        if (!item) return;

        item.draft_is_correct = isCorrect;
        if (isCorrect) {
            const currentVal = parseFloat(item.draft_points);
            if (isNaN(currentVal) || currentVal === 0) {
                item.draft_points = item.max_points;
            }
        } else {
            item.draft_points = 0;
        }
        renderEssayGradingCards();
        updateLiveEssayTotal();
    }

    function onEssayPointsInput(idx, rawVal) {
        const item = gradingState.essays[idx];
        if (!item) return;

        if (rawVal === '') {
            item.draft_points = '';
            updateLiveEssayTotal();
            return;
        }

        let val = parseFloat(rawVal);
        if (isNaN(val) || val < 0) val = 0;
        if (val > item.max_points) val = item.max_points;

        item.draft_points = val;
        // Gợi ý xác nhận đúng/sai theo điểm nhập (vẫn có thể đổi bằng nút Đúng/Sai)
        item.draft_is_correct = val > 0;
        syncEssayButtonStyles(idx);
        updateLiveEssayTotal();
    }

    function syncEssayButtonStyles(idx) {
        const item = gradingState.essays[idx];
        const btnTrue = document.getElementById(`essayBtnTrue-${idx}`);
        const btnFalse = document.getElementById(`essayBtnFalse-${idx}`);
        if (!btnTrue || !btnFalse) return;

        if (item.draft_is_correct === true) {
            btnTrue.className = 'px-3.5 py-2 rounded-xl text-xs font-bold bg-emerald-600 text-white border border-emerald-700 shadow-sm cursor-pointer transition-all';
            btnFalse.className = 'px-3.5 py-2 rounded-xl text-xs font-bold bg-white text-slate-600 border border-slate-300 hover:bg-rose-50 hover:text-rose-700 hover:border-rose-300 cursor-pointer transition-all';
        } else if (item.draft_is_correct === false) {
            btnTrue.className = 'px-3.5 py-2 rounded-xl text-xs font-bold bg-white text-slate-600 border border-slate-300 hover:bg-emerald-50 hover:text-emerald-700 hover:border-emerald-300 cursor-pointer transition-all';
            btnFalse.className = 'px-3.5 py-2 rounded-xl text-xs font-bold bg-rose-600 text-white border border-rose-700 shadow-sm cursor-pointer transition-all';
        } else {
            btnTrue.className = 'px-3.5 py-2 rounded-xl text-xs font-bold bg-white text-emerald-700 border border-emerald-300 hover:bg-emerald-50 cursor-pointer transition-all';
            btnFalse.className = 'px-3.5 py-2 rounded-xl text-xs font-bold bg-white text-rose-700 border border-rose-300 hover:bg-rose-50 cursor-pointer transition-all';
        }
    }

    function renderEssayGradingCards() {
        const container = document.getElementById('essayQuestionsList');
        if (gradingState.essays.length === 0) {
            container.innerHTML = '<div class="text-center py-10 text-gray-500 text-sm">Đề thi này không có câu hỏi tự luận nào.</div>';
            return;
        }

        container.innerHTML = '';
        gradingState.essays.forEach((item, idx) => {
            const card = document.createElement('div');
            card.className = 'bg-white rounded-2xl border border-slate-200 shadow-xs p-5 space-y-4';

            const statusBadge = item.draft_is_correct === true
                ? '<span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800">Xác nhận: Đúng</span>'
                : (item.draft_is_correct === false
                    ? '<span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-100 text-rose-800">Xác nhận: Sai</span>'
                    : '<span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800">Chờ chấm</span>');

            const studentAnsHtml = item.student_answer && item.student_answer.trim() !== ''
                ? `<div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-sm text-slate-800 whitespace-pre-wrap leading-relaxed">${escapeHtmlText(item.student_answer)}</div>`
                : '<div class="p-3.5 rounded-xl bg-amber-50/60 border border-amber-200 text-xs text-amber-800 italic">Sinh viên bỏ trống không trả lời câu này.</div>';

            card.innerHTML = `
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-3">
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="px-2.5 py-0.5 rounded-lg bg-indigo-50 text-indigo-700 font-black text-xs">Câu ${item.order}</span>
                            <span class="text-xs font-bold text-slate-500">Điểm tối đa: <strong class="text-slate-900">${item.max_points} điểm</strong></span>
                            ${statusBadge}
                        </div>
                        <p class="text-sm font-semibold text-slate-900 mt-2 leading-relaxed">${escapeHtmlText(item.content).replace(/\n/g, '<br>')}</p>
                    </div>
                </div>

                <div>
                    <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Bài làm của sinh viên:</p>
                    ${studentAnsHtml}
                </div>

                <div class="pt-2 border-t border-slate-100 grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
                    <div class="md:col-span-5 flex items-center gap-2 flex-wrap">
                        <button type="button" id="essayBtnTrue-${idx}" onclick="setEssayCorrectness(${idx}, true)">
                            ✓ Đúng (${item.max_points} đ)
                        </button>
                        <button type="button" id="essayBtnFalse-${idx}" onclick="setEssayCorrectness(${idx}, false)">
                            ✕ Sai (0 đ)
                        </button>
                    </div>

                    <div class="md:col-span-4 flex items-center gap-2">
                        <label class="text-xs font-semibold text-slate-600 whitespace-nowrap">Điểm chấm:</label>
                        <div class="relative flex-1 max-w-[140px]">
                            <input type="number" step="0.01" min="0" max="${item.max_points}"
                                value="${item.draft_points !== '' ? item.draft_points : ''}"
                                placeholder="0 - ${item.max_points}"
                                oninput="onEssayPointsInput(${idx}, this.value)"
                                class="w-full px-3 py-1.5 pr-12 text-sm font-bold text-indigo-900 bg-white border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500 text-right">
                            <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[11px] text-slate-500 font-semibold pointer-events-none">/ ${item.max_points}</span>
                        </div>
                    </div>

                    <div class="md:col-span-3">
                        <input type="text"
                            value="${escapeHtmlText(item.draft_comment)}"
                            oninput="gradingState.essays[${idx}].draft_comment = this.value"
                            placeholder="Nhận xét (tùy chọn)"
                            class="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500">
                    </div>
                </div>
            `;

            container.appendChild(card);
            syncEssayButtonStyles(idx);
        });
    }

    async function submitEssayGrading() {
        if (!gradingAttemptId) return;

        const msgEl = document.getElementById('essaySaveStatusMsg');
        const btn = document.getElementById('btnSaveEssayGrading');

        const grades = [];
        for (let i = 0; i < gradingState.essays.length; i++) {
            const item = gradingState.essays[i];
            const pts = parseFloat(item.draft_points);
            if (isNaN(pts) || pts < 0 || pts > item.max_points) {
                msgEl.className = 'text-xs text-rose-600 font-bold';
                msgEl.textContent = `Vui lòng nhập điểm hợp lệ (0 - ${item.max_points}) cho Câu ${item.order}.`;
                return;
            }
            if (item.draft_is_correct === null) {
                msgEl.className = 'text-xs text-rose-600 font-bold';
                msgEl.textContent = `Vui lòng chọn xác nhận Đúng hoặc Sai cho Câu ${item.order}.`;
                return;
            }
            grades.push({
                question_id: item.question_id,
                is_correct: item.draft_is_correct,
                points_earned: Number(pts.toFixed(2)),
                teacher_comment: item.draft_comment || ''
            });
        }

        btn.disabled = true;
        msgEl.className = 'text-xs text-indigo-600 font-semibold';
        msgEl.textContent = 'Đang lưu kết quả chấm tự luận...';

        try {
            const res = await fetch(`/giang-vien/de-thi/${examId}/luot-thi/${gradingAttemptId}/cham-tu-luan`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ grades })
            });

            const data = await res.json();
            if (!res.ok || !data.success) {
                throw new Error(data.error || 'Lỗi lưu kết quả chấm bài.');
            }

            closeEssayGradingModal();
            window.location.reload();
        } catch (err) {
            msgEl.className = 'text-xs text-rose-600 font-bold';
            msgEl.textContent = err.message || 'Có lỗi xảy ra khi lưu.';
        } finally {
            btn.disabled = false;
        }
    }
</script>
@endsection
