<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamAnswer;
use App\Models\ExamAssignment;
use App\Models\ExamQuestion;
use App\Models\Question;
use App\Models\Answer;
use App\Models\AntiCheatLog;
use Illuminate\Http\Request;

class ExamController extends Controller
{
    public function index(Request $request)
    {
        $assignments = ExamAssignment::with(['exam.subject', 'exam.category', 'schoolClass.course'])
            ->where('student_id', auth()->id())
            ->latest('id')
            ->get();

        // Also fetch any exams the student attempted even if not in assignments
        $attemptExamIds = ExamAttempt::where('student_id', auth()->id())->pluck('exam_id')->unique();
        $assignedExamIds = $assignments->pluck('exam_id')->unique();
        $missingExamIds = $attemptExamIds->diff($assignedExamIds);

        $directExams = collect();
        if ($missingExamIds->isNotEmpty()) {
            $directExams = Exam::with(['subject', 'category'])
                ->whereIn('id', $missingExamIds)
                ->get();
        }

        // Calculate status and available actions for each assigned exam
        $exams = $assignments->map(function ($assignment) {
            $exam = $assignment->exam;
            if (!$exam) return null;
            // Inherit semester from course if not directly set on exam
            if (empty($exam->semester) && $assignment->schoolClass && $assignment->schoolClass->course) {
                $exam->semester = $assignment->schoolClass->course->semester;
            }
            return $exam;
        })->filter();

        // Append direct attempted exams
        foreach ($directExams as $directExam) {
            $exams->push($directExam);
        }

        // De-duplicate by exam ID
        $exams = $exams->unique('id')->values();

        $now = now();
        $exams = $exams->map(function ($exam) use ($now) {
            $attempts = ExamAttempt::where('exam_id', $exam->id)
                ->where('student_id', auth()->id())
                ->latest('id')
                ->get();
                
            $latestAttempt = $attempts->first();
            $inProgressAttempt = $attempts->where('status', 'in_progress')->first();
            $submittedAttempts = $attempts->where('status', 'submitted');
            $submittedCount = $submittedAttempts->count();
            $gradedAttempts = $submittedAttempts->where('grading_status', '!=', 'pending_essay');
            $highestScore = $gradedAttempts->max('score_value');
                
            $isTimeEnded = $exam->end_at && $now->gt($exam->end_at);
            $isTimeNotStarted = $exam->start_at && $now->lt($exam->start_at);
            $isPublished = in_array($exam->status, ['published', 'ongoing']);
            $isUnlimited = $exam->isUnlimitedAttempts();
            $hasRetakeAvailable = ($isUnlimited || $submittedCount < ($exam->max_attempts ?? 1));

            $exam->attempt_status = $latestAttempt ? $latestAttempt->status : null;
            $exam->submitted_count = $submittedCount;
            $exam->score = $highestScore;
            $exam->latest_score = ($latestAttempt && $latestAttempt->grading_status !== 'pending_essay') ? $latestAttempt->score_value : null;
            $exam->is_pending_essay = ($submittedCount > 0 && $gradedAttempts->isEmpty());
            $exam->has_in_progress = (bool) $inProgressAttempt;
            $exam->can_review = ($submittedCount > 0 && (bool) $exam->allow_review);
            $exam->can_take = $isPublished && !$isTimeEnded && !$isTimeNotStarted && ($inProgressAttempt || $hasRetakeAvailable);
            
            if ($isTimeNotStarted) {
                $exam->calculated_status = 'Sắp thi';
                $exam->status_color = 'amber';
            } elseif ($isTimeEnded) {
                $exam->calculated_status = 'Đã hết hạn';
                $exam->status_color = 'rose';
            } elseif (!$isPublished) {
                $exam->calculated_status = 'Đang khóa';
                $exam->status_color = 'gray';
            } elseif ($inProgressAttempt) {
                $exam->calculated_status = 'Đang làm dở';
                $exam->status_color = 'blue';
            } elseif ($submittedCount > 0) {
                if ($hasRetakeAvailable) {
                    $exam->calculated_status = 'Có thể thi lại (' . $submittedCount . ($isUnlimited ? '/∞' : '/' . $exam->max_attempts) . ')';
                    $exam->status_color = 'indigo';
                } else {
                    $exam->calculated_status = 'Đã nộp (' . $submittedCount . '/' . $exam->max_attempts . ')';
                    $exam->status_color = 'emerald';
                }
            } else {
                $exam->calculated_status = 'Chưa làm';
                $exam->status_color = 'blue';
            }
            
            return $exam;
        });

        // Semester filter
        $selectedSemester = $request->query('semester');
        if (!empty($selectedSemester)) {
            $exams = $exams->filter(function($exam) use ($selectedSemester) {
                return $exam->semester === $selectedSemester;
            })->values();
        }

        $semesters = ['Học kỳ 1', 'Học kỳ 2', 'Học kỳ 3'];

        $categories = $exams->map(function ($exam) {
            return $exam->category ? [
                'id' => 'cat_' . $exam->category->id,
                'name' => $exam->category->name,
                'type' => 'category'
            ] : ($exam->subject ? [
                'id' => 'subj_' . $exam->subject->id,
                'name' => $exam->subject->name,
                'type' => 'subject'
            ] : null);
        })->filter()->unique('id')->values();
        
        return view('student.exams.index', compact('exams', 'categories', 'semesters', 'selectedSemester'));
    }

    public function join(Request $request)
    {
        $request->validate(['code' => 'required|string']);
        
        $exam = Exam::where('code', strtoupper($request->code))->first();
        
        if (!$exam) {
            return back()->withErrors(['code' => 'Mã đề thi không tồn tại.']);
        }
        
        if ($exam->status !== 'published' && $exam->status !== 'ongoing') {
            return back()->withErrors(['code' => 'Kỳ thi này hiện không mở.']);
        }
        
        if ($exam->start_at && now()->lt($exam->start_at)) {
            return back()->withErrors(['code' => 'Kỳ thi chưa bắt đầu.']);
        }
        
        if ($exam->end_at && now()->gt($exam->end_at)) {
            return back()->withErrors(['code' => 'Kỳ thi đã kết thúc.']);
        }

        // Check if there is an in_progress attempt
        $inProgress = ExamAttempt::where('exam_id', $exam->id)
            ->where('student_id', auth()->id())
            ->where('status', 'in_progress')
            ->latest('id')
            ->first();

        if ($inProgress) {
            return redirect()->route('student.exams.take', $exam);
        }

        // Check max attempts (if configured and > 0)
        if ($exam->max_attempts && $exam->max_attempts > 0) {
            $submittedCount = ExamAttempt::where('exam_id', $exam->id)
                ->where('student_id', auth()->id())
                ->where('status', 'submitted')
                ->count();

            if ($submittedCount >= $exam->max_attempts) {
                return back()->withErrors(['code' => 'Bạn đã hoàn thành tối đa ' . $exam->max_attempts . ' lần làm bài cho phép.']);
            }
        }

        // Bắt buộc sinh viên phải có khuôn mặt mới được tham gia thi
        if (!auth()->user()->face_registered) {
            return redirect()->route('student.face.register')
                ->with('error', 'Bạn chưa cập nhật khuôn mặt. Hệ thống bắt buộc phải đăng ký nhận diện khuôn mặt mới được tham gia thi!');
        }

        // Create new attempt
        ExamAttempt::create([
            'exam_id' => $exam->id,
            'student_id' => auth()->id(),
            'status' => 'in_progress',
            'started_at' => now(),
        ]);

        return redirect()->route('student.exams.take', $exam);
    }

    public function take(Exam $exam)
    {
        // Bắt buộc sinh viên phải có khuôn mặt mới được làm bài thi
        if (!auth()->user()->face_registered) {
            return redirect()->route('student.face.register')
                ->with('error', 'Bạn chưa cập nhật khuôn mặt. Hệ thống bắt buộc phải đăng ký nhận diện khuôn mặt mới được làm bài thi!');
        }

        $attempt = ExamAttempt::where('exam_id', $exam->id)
            ->where('student_id', auth()->id())
            ->where('status', 'in_progress')
            ->latest('id')
            ->first();

        if (!$attempt) {
            return redirect()->route('student.dashboard')->with('error', 'Bạn không thể truy cập bài thi này.');
        }

        // Student is actively taking the exam, clear any prior leave flag
        session()->forget('exam_left_' . $attempt->id);
        
        // Time check
        if ($exam->end_at && now()->gt($exam->end_at)) {
            return redirect()->route('student.exams.submit', $exam); // auto submit if late
        }

        $timeLimit = $exam->duration_minutes * 60;
        $elapsed = now()->diffInSeconds($attempt->started_at);
        $timeRemaining = max(0, $timeLimit - $elapsed);
        
        if ($timeRemaining <= 0) {
            return redirect()->route('student.exams.submit', $exam); // time's up
        }

        $exam->load(['questions.answers', 'subject']);

        $savedAnswers = ExamAnswer::where('attempt_id', $attempt->id)
            ->get()
            ->keyBy('question_id');

        return view('student.exams.take', compact('exam', 'attempt', 'timeRemaining', 'savedAnswers'));
    }

    /**
     * Leave the exam room cleanly and return to exam list.
     */
    public function leave(Request $request, Exam $exam)
    {
        $attempt = ExamAttempt::where('exam_id', $exam->id)
            ->where('student_id', auth()->id())
            ->where('status', 'in_progress')
            ->latest('id')
            ->first();

        if ($attempt) {
            // User requirement: "out ra luôn chứ chưa tính là thi nên không có nút tiếp tục"
            // Completely delete the attempt and its answers/snapshots/logs so it does not count
            $attempt->answers()->delete();
            $attempt->proctorSnapshots()->delete();
            $attempt->antiCheatLogs()->delete();
            $attempt->delete();

            session()->forget('exam_left_' . $attempt->id);
        }

        return redirect()->route('student.exams.index')->with('info', 'Bạn đã rời phòng thi thành công. Lượt thi này chưa được tính.');
    }

    public function saveAnswer(Request $request, $attemptId)
    {
        $attempt = ExamAttempt::where('id', $attemptId)
            ->where('student_id', auth()->id())
            ->where('status', 'in_progress')
            ->first();

        if (!$attempt) {
            return response()->json(['error' => 'Phiên làm bài không tồn tại hoặc đã kết thúc.'], 404);
        }

        $questionId = $request->input('question_id');
        $answerId = $request->input('answer_id');
        $answerText = $request->input('answer_text', $request->input('text_answer'));

        if (empty($answerId) && (is_null($answerText) || trim((string)$answerText) === '')) {
            ExamAnswer::where('attempt_id', $attempt->id)->where('question_id', $questionId)->delete();
            return response()->json([
                'success' => true,
                'cleared' => true,
                'question_id' => $questionId,
                'saved_at' => now()->format('H:i:s')
            ]);
        }

        $question = Question::find($questionId);
        if (!$question) {
            return response()->json(['error' => 'Câu hỏi không tồn tại.'], 404);
        }

        $isCorrect = null;
        $pointsEarned = 0;

        if ($question->type === 'multiple_choice' && $answerId) {
            $correctAnswer = Answer::where('question_id', $questionId)->where('is_correct', true)->first();
            $examQuestion = ExamQuestion::where('exam_id', $attempt->exam_id)->where('question_id', $questionId)->first();
            $maxPoints = $examQuestion->points ?? 1;

            if ($correctAnswer && $correctAnswer->id == $answerId) {
                $isCorrect = true;
                $pointsEarned = $maxPoints;
            } else {
                $isCorrect = false;
                $pointsEarned = 0;
            }
        }

        ExamAnswer::updateOrCreate(
            ['attempt_id' => $attempt->id, 'question_id' => $questionId],
            [
                'answer_id' => $question->type === 'multiple_choice' ? $answerId : null,
                'text_answer' => $question->type === 'essay' ? (string)$answerText : null,
                'is_correct' => $isCorrect,
                'points_earned' => $pointsEarned,
                'answered_at' => now(),
            ]
        );

        return response()->json([
            'success' => true,
            'question_id' => $questionId,
            'saved_at' => now()->format('H:i:s')
        ]);
    }

    public function syncOffline(Request $request, $attemptId)
    {
        $attempt = ExamAttempt::where('id', $attemptId)
            ->where('student_id', auth()->id())
            ->where('status', 'in_progress')
            ->first();

        if (!$attempt) {
            return response()->json(['error' => 'Phiên làm bài không tồn tại hoặc đã kết thúc.'], 404);
        }

        $answers = $request->input('answers', []);
        $logs = $request->input('logs', []);

        // Sync answers
        $syncedAnswersCount = 0;
        foreach ($answers as $item) {
            $qId = $item['question_id'] ?? null;
            $aId = $item['answer_id'] ?? null;
            $aText = $item['answer_text'] ?? $item['text_answer'] ?? null;
            if (!$qId) continue;

            if (empty($aId) && (is_null($aText) || trim((string)$aText) === '')) {
                ExamAnswer::where('attempt_id', $attempt->id)->where('question_id', $qId)->delete();
                $syncedAnswersCount++;
                continue;
            }

            $question = Question::find($qId);
            if (!$question) continue;

            $isCorrect = null;
            $pointsEarned = 0;

            if ($question->type === 'multiple_choice' && $aId) {
                $correctAnswer = Answer::where('question_id', $qId)->where('is_correct', true)->first();
                $examQuestion = ExamQuestion::where('exam_id', $attempt->exam_id)->where('question_id', $qId)->first();
                $maxPoints = $examQuestion->points ?? 1;

                if ($correctAnswer && $correctAnswer->id == $aId) {
                    $isCorrect = true;
                    $pointsEarned = $maxPoints;
                } else {
                    $isCorrect = false;
                    $pointsEarned = 0;
                }
            }

            ExamAnswer::updateOrCreate(
                ['attempt_id' => $attempt->id, 'question_id' => $qId],
                [
                    'answer_id' => $question->type === 'multiple_choice' ? $aId : null,
                    'text_answer' => $question->type === 'essay' ? (string)$aText : null,
                    'is_correct' => $isCorrect,
                    'points_earned' => $pointsEarned,
                    'answered_at' => isset($item['timestamp']) ? \Carbon\Carbon::parse($item['timestamp']) : now(),
                ]
            );
            $syncedAnswersCount++;
        }

        // Sync offline anti cheat logs
        $validEvents = [
            'tab_switch', 'window_blur', 'window_focus',
            'fullscreen_exit', 'fullscreen_enter',
            'copy', 'paste', 'cut', 'select_all', 'right_click',
            'page_reload', 'connection_lost', 'connection_restored'
        ];

        $syncedLogsCount = 0;
        $totalDuration = 0;
        $violationCount = 0;

        foreach ($logs as $logItem) {
            $rawEvent = $logItem['event_type'] ?? 'tab_switch';
            $savedEvent = in_array($rawEvent, $validEvents) ? $rawEvent : 'tab_switch';
            $duration = (int) ($logItem['duration_seconds'] ?? 0);

            if (in_array($rawEvent, ['fullscreen_exit', 'tab_switch', 'window_blur', 'copy', 'paste', 'cut', 'right_click', 'page_reload', 'print_screen'])) {
                $violationCount++;
            }
            if ($duration > 0) {
                $totalDuration += $duration;
            }

            AntiCheatLog::create([
                'attempt_id' => $attempt->id,
                'student_id' => auth()->id(),
                'event_type' => $savedEvent,
                'event_data' => $logItem['event_data'] ?? ($rawEvent !== $savedEvent ? ['raw_event' => $rawEvent] : null),
                'duration_seconds' => $duration > 0 ? $duration : null,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'occurred_at' => isset($logItem['timestamp']) ? \Carbon\Carbon::parse($logItem['timestamp']) : now(),
            ]);
            $syncedLogsCount++;
        }

        if ($violationCount > 0) {
            $attempt->increment('cheat_warnings', $violationCount);
        }
        if ($totalDuration > 0) {
            $attempt->increment('out_of_screen_time', $totalDuration);
        }

        return response()->json([
            'success' => true,
            'synced_answers' => $syncedAnswersCount,
            'synced_logs' => $syncedLogsCount,
            'synced_at' => now()->format('H:i:s')
        ]);
    }

    public function submit(Request $request, Exam $exam)
    {
        $attempt = ExamAttempt::where('exam_id', $exam->id)
            ->where('student_id', auth()->id())
            ->where('status', 'in_progress')
            ->latest('id')
            ->first();

        if (!$attempt) {
            return redirect()->route('student.dashboard');
        }

        $inputAnswers = $request->input('answers', []);

        // Process any answers submitted with form
        foreach ($exam->questions as $question) {
            $studentAnswerValue = $inputAnswers[$question->id] ?? null;

            if ($studentAnswerValue !== null && $studentAnswerValue !== '') {
                $isCorrect = null;
                $pointsEarned = 0;
                $answerId = null;
                $textAnswer = null;

                if ($question->type === 'multiple_choice') {
                    $answerId = is_numeric($studentAnswerValue) ? (int)$studentAnswerValue : null;
                    if ($answerId) {
                        $correctAnswer = $question->answers()->where('is_correct', true)->first();
                        $examQuestion = ExamQuestion::where('exam_id', $exam->id)->where('question_id', $question->id)->first();
                        $maxPoints = $examQuestion->points ?? 1;

                        if ($correctAnswer && $correctAnswer->id == $answerId) {
                            $isCorrect = true;
                            $pointsEarned = $maxPoints;
                        } else {
                            $isCorrect = false;
                            $pointsEarned = 0;
                        }
                    }
                } else {
                    $textAnswer = (string)$studentAnswerValue;
                }

                if ($answerId !== null || ($textAnswer !== null && trim($textAnswer) !== '')) {
                    ExamAnswer::updateOrCreate(
                        ['attempt_id' => $attempt->id, 'question_id' => $question->id],
                        [
                            'answer_id' => $answerId,
                            'text_answer' => $textAnswer,
                            'is_correct' => $isCorrect,
                            'points_earned' => $pointsEarned,
                            'answered_at' => now(),
                        ]
                    );
                }
            }
        }

        // Aggregate statistics from all ExamAnswers for this attempt
        $allAnswers = ExamAnswer::where('attempt_id', $attempt->id)->get()->keyBy('question_id');
        $totalScore = 0;
        $correct = 0;
        $wrong = 0;
        $unanswered = 0;

        foreach ($exam->questions as $question) {
            if ($allAnswers->has($question->id)) {
                $ans = $allAnswers[$question->id];
                if ($question->type === 'multiple_choice' && $ans->answer_id) {
                    $totalScore += $ans->points_earned;
                    if ($ans->is_correct === true) {
                        $correct++;
                    } elseif ($ans->is_correct === false) {
                        $wrong++;
                    }
                } elseif ($question->type === 'essay' && !empty(trim($ans->text_answer ?? ''))) {
                    // Essay question answered
                    $totalScore += ($ans->points_earned ?? 0);
                } else {
                    $unanswered++;
                }
            } else {
                $unanswered++;
            }
        }

        // Enforce all questions answered unless time has expired
        $timeLimit = $exam->duration_minutes * 60;
        $elapsed = now()->diffInSeconds($attempt->started_at);
        $isTimeExpired = ($exam->end_at && now()->gt($exam->end_at)) || ($elapsed >= $timeLimit);

        if ($unanswered > 0 && !$isTimeExpired && !$request->boolean('force_timeout')) {
            return redirect()->route('student.exams.take', $exam)->with('error', "Không thể nộp bài! Bạn còn {$unanswered} câu hỏi chưa làm. Vui lòng hoàn thành 100% câu hỏi trước khi nộp.");
        }

        $hasEssay = $exam->questions->contains('type', 'essay');

        $attempt->update([
            'status' => 'submitted',
            'grading_status' => $hasEssay ? 'pending_essay' : 'graded',
            'graded_at' => $hasEssay ? null : now(),
            'submitted_at' => now(),
            'score_value' => $totalScore,
            'correct_answers' => $correct,
            'wrong_answers' => $wrong,
            'unanswered' => $unanswered,
        ]);

        $msg = $hasEssay
            ? 'Nộp bài thi thành công! Phần tự luận đang chờ giảng viên chấm điểm.'
            : 'Nộp bài thi thành công!';

        return redirect()->route('student.dashboard')->with('success', $msg);
    }

    public function cheat(Request $request, $attemptId)
    {
        $attempt = ExamAttempt::where('id', $attemptId)
            ->where('student_id', auth()->id())
            ->first();
            
        if ($attempt) {
            $eventType = $request->input('event_type', 'tab_switch');
            $duration = (int) $request->input('duration_seconds', $request->input('out_time', 0));
            $eventData = $request->input('event_data', null);

            // Valid event types from database schema
            $validEvents = [
                'tab_switch', 'window_blur', 'window_focus',
                'fullscreen_exit', 'fullscreen_enter',
                'copy', 'paste', 'cut', 'select_all', 'right_click',
                'page_reload', 'connection_lost', 'connection_restored',
                'face_absent', 'multiple_persons', 'face_mismatch',
                'looking_away', 'head_turned_sustained', 'too_far', 'off_center',
                'phone_detected', 'suspicious_device', 'suspicious_object', 'proctor_violation'
            ];

            $savedEventType = in_array($eventType, $validEvents) ? $eventType : 'tab_switch';

            // Increment violation warning counters
            $isViolation = in_array($eventType, [
                'fullscreen_exit', 'tab_switch', 'window_blur', 'copy', 'paste', 'cut',
                'right_click', 'page_reload', 'print_screen', 'select_all',
                'face_absent', 'multiple_persons', 'face_mismatch',
                'looking_away', 'head_turned_sustained', 'too_far', 'off_center',
                'phone_detected', 'suspicious_device', 'suspicious_object', 'proctor_violation'
            ]);
            
            if ($isViolation) {
                $attempt->increment('cheat_warnings');
            }
            
            if ($duration > 0) {
                $attempt->increment('out_of_screen_time', $duration);
            }

            // Save snapshot evidence if sent from client (e.g. sustained head turn)
            $snapshotPath = null;
            if ($request->filled('snapshot')) {
                try {
                    $snapData = $request->input('snapshot');
                    if (str_contains($snapData, ',')) {
                        $snapData = explode(',', $snapData)[1];
                    }
                    $binary = base64_decode($snapData);
                    if ($binary) {
                        $folder = "proctor/{$attempt->id}";
                        $fileName = "{$folder}/snap_turn_" . time() . "_" . \Illuminate\Support\Str::random(5) . ".enc";
                        \App\Services\SecureMediaService::storeEncrypted($fileName, $binary, 'local');
                        $snapshotPath = $fileName;

                        // Đồng bộ lưu vào ExamProctorSnapshot để hiển thị ngay trong Bộ sưu tập ảnh AI của Giảng viên
                        try {
                            \App\Models\ExamProctorSnapshot::create([
                                'attempt_id' => $attempt->id,
                                'student_id' => auth()->id(),
                                'image_path' => $snapshotPath,
                                'status' => 'violation',
                                'violations' => [
                                    [
                                        'type' => $savedEventType,
                                        'severity' => in_array($savedEventType, ['multiple_persons', 'face_absent']) ? 'high' : 'medium',
                                        'message' => is_array($eventData) && !empty($eventData['message']) ? $eventData['message'] : 'Phát hiện hành vi bất thường qua camera',
                                    ]
                                ],
                                'detections' => [],
                                'face_similarity' => null,
                                'details' => is_array($eventData) && !empty($eventData['message']) ? $eventData['message'] : 'Hệ thống tự động chụp ảnh bất thường gửi giảng viên',
                                'captured_at' => now(),
                            ]);
                        } catch (\Exception $ex) {
                            \Log::warning('Failed creating ExamProctorSnapshot from logCheat: ' . $ex->getMessage());
                        }
                    }
                } catch (\Exception $e) {
                    \Log::warning('Failed saving anti-cheat turn snapshot: ' . $e->getMessage());
                }
            }

            // Create anti cheat log
            AntiCheatLog::create([
                'attempt_id' => $attempt->id,
                'student_id' => auth()->id(),
                'event_type' => $savedEventType,
                'event_data' => $eventData ?: ($eventType !== $savedEventType ? ['raw_event' => $eventType] : null),
                'snapshot_path' => $snapshotPath,
                'duration_seconds' => $duration > 0 ? $duration : null,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'occurred_at' => now(),
            ]);
        }
        
        return response()->json(['success' => true]);
    }

    public function review(Exam $exam)
    {
        if (!$exam->allow_review) {
            return redirect()->route('student.exams.index')->with('error', 'Kỳ thi này không cho phép xem lại bài.');
        }

        $allAttempts = ExamAttempt::with('answers')->where('exam_id', $exam->id)
            ->where('student_id', auth()->id())
            ->where('status', 'submitted')
            ->orderBy('id', 'asc')
            ->get();

        if ($allAttempts->isEmpty()) {
            return redirect()->route('student.exams.index')->with('error', 'Không tìm thấy bài thi đã nộp.');
        }

        $attemptId = request('attempt_id');
        $attempt = $attemptId ? $allAttempts->firstWhere('id', $attemptId) : null;
        if (!$attempt) {
            $attempt = $allAttempts->last();
        }

        $exam->load(['questions.answers']);
        $studentAnswers = $attempt->answers->keyBy('question_id');

        return view('student.exams.review', compact('exam', 'attempt', 'allAttempts', 'studentAnswers'));
    }

    public function captureProctorSnapshot(Request $request, $attemptId)
    {
        $attempt = ExamAttempt::with(['exam', 'student'])->where('id', $attemptId)
            ->where('student_id', auth()->id())
            ->where('status', 'in_progress')
            ->first();

        if (!$attempt) {
            return response()->json(['error' => 'Phiên thi không hợp lệ.'], 404);
        }

        $imageB64 = $request->input('image');
        if (empty($imageB64)) {
            return response()->json(['error' => 'Không có dữ liệu ảnh.'], 400);
        }

        $triggerSource = $request->input('trigger_source', 'periodic_timer');
        $anomalyType = $request->input('anomaly_type');
        $anomalyDetails = $request->input('details');
        $faceCount = $request->input('face_count') !== null ? intval($request->input('face_count')) : null;
        $durationSeconds = $request->input('duration_seconds');

        $student = $attempt->student;
        $enrolledEmbedding = $student && !empty($student->face_embedding)
            ? (is_string($student->face_embedding) ? json_decode($student->face_embedding, true) : $student->face_embedding)
            : null;

        // Also retrieve entry verification photo taken when student passed Face ID to enter this exam
        $verificationImageBase64 = null;
        if (!empty($attempt->verification_image)) {
            $decryptedVer = \App\Services\SecureMediaService::getDecrypted($attempt->verification_image);
            if ($decryptedVer) {
                $verificationImageBase64 = 'data:image/jpeg;base64,' . base64_encode($decryptedVer);
            }
        }

        // Call AI Service with dual reference comparison (enrolled profile + entry verification photo)
        $aiService = app(\App\Services\AiProctorService::class);
        $clientDetections = $request->input('detections', []);
        $result = [];
        try {
            $result = $aiService->analyzeProctorSnapshot($imageB64, $enrolledEmbedding, 55.0, $verificationImageBase64, [
                'detections' => $clientDetections,
                'face_count' => $faceCount,
                'anomaly_type' => $anomalyType,
            ]);
        } catch (\Exception $e) {
            \Log::warning('AI Proctor analysis error: ' . $e->getMessage());
        }

        // Save encrypted image to private storage: storage/app/private/proctor/{attempt_id}/
        $folder = "proctor/{$attempt->id}";
        $data = $imageB64;
        if (str_contains($data, ',')) {
            $data = explode(',', $data)[1];
        }
        $binary = base64_decode($data);
        $fileName = "{$folder}/snap_" . time() . "_" . \Illuminate\Support\Str::random(5) . ".enc";
        \App\Services\SecureMediaService::storeEncrypted($fileName, $binary, 'local');

        $status = $result['status'] ?? 'normal';
        $violations = $result['violations'] ?? [];
        $detections = !empty($clientDetections) ? $clientDetections : ($result['detections'] ?? []);
        $faceSimilarity = $result['face_similarity'] ?? null;
        $summary = $result['summary'] ?? '';
        $personCount = $result['person_count'] ?? ($faceCount !== null ? $faceCount : 1);

        // =========================================================
        // XỬ LÝ VI PHẠM TỪ BROWSER REALTIME (MediaPipe + YOLOv8 Client)
        // =========================================================
        if (!empty($anomalyType)) {
            $status = 'violation';

            if ($anomalyType === 'face_absent') {
                $personCount = 0;
                $summary = $anomalyDetails ?: 'Camera không phát hiện thấy thí sinh trước màn hình (Vắng mặt)';
                $hasAbsent = false;
                foreach ($violations as $v) {
                    if (($v['type'] ?? '') === 'face_absent') { $hasAbsent = true; break; }
                }
                if (!$hasAbsent) {
                    $violations[] = [
                        'type' => 'face_absent',
                        'severity' => 'high',
                        'message' => $summary,
                    ];
                }
            } elseif ($anomalyType === 'multiple_persons') {
                $personCount = $faceCount !== null ? max(2, $faceCount) : 2;
                $summary = $anomalyDetails ?: "Phát hiện {$personCount} người cùng xuất hiện trước camera (Nghi vấn có người trợ giúp)";
                $hasMulti = false;
                foreach ($violations as $v) {
                    if (($v['type'] ?? '') === 'multiple_persons') { $hasMulti = true; break; }
                }
                if (!$hasMulti) {
                    $violations[] = [
                        'type' => 'multiple_persons',
                        'severity' => 'critical',
                        'message' => $summary,
                    ];
                }
            } elseif ($anomalyType === 'looking_away') {
                $summary = $anomalyDetails ?: 'Thí sinh quay đầu không nhìn trực diện màn hình liên tục quá 10s';
                $hasTurn = false;
                foreach ($violations as $v) {
                    if (($v['type'] ?? '') === 'looking_away') { $hasTurn = true; break; }
                }
                if (!$hasTurn) {
                    $violations[] = [
                        'type' => 'looking_away',
                        'severity' => 'medium',
                        'message' => $summary,
                    ];
                }
            } elseif ($anomalyType === 'phone_detected') {
                $summary = $anomalyDetails ?: 'Phát hiện điện thoại di động trong khung hình camera';
                $hasPhone = false;
                foreach ($violations as $v) {
                    if (($v['type'] ?? '') === 'phone_detected') { $hasPhone = true; break; }
                }
                if (!$hasPhone) {
                    $violations[] = [
                        'type' => 'phone_detected',
                        'severity' => 'critical',
                        'message' => $summary,
                    ];
                }
            } elseif ($anomalyType === 'suspicious_object') {
                $summary = $anomalyDetails ?: 'Phát hiện sách hoặc tài liệu trong khung hình';
                $hasObj = false;
                foreach ($violations as $v) {
                    if (($v['type'] ?? '') === 'suspicious_object') { $hasObj = true; break; }
                }
                if (!$hasObj) {
                    $violations[] = [
                        'type' => 'suspicious_object',
                        'severity' => 'medium',
                        'message' => $summary,
                    ];
                }
            } elseif ($anomalyType === 'suspicious_device') {
                $summary = $anomalyDetails ?: 'Phát hiện thiết bị máy tính thứ hai trong khung hình';
                $hasDev = false;
                foreach ($violations as $v) {
                    if (($v['type'] ?? '') === 'suspicious_device') { $hasDev = true; break; }
                }
                if (!$hasDev) {
                    $violations[] = [
                        'type' => 'suspicious_device',
                        'severity' => 'high',
                        'message' => $summary,
                    ];
                }
            }
        }

        // Guaranteed log if 2 or more persons are detected
        if ($personCount > 1) {
            $hasMultiple = false;
            foreach ($violations as $v) {
                if (($v['type'] ?? '') === 'multiple_persons') {
                    $hasMultiple = true;
                    break;
                }
            }
            if (!$hasMultiple) {
                $violations[] = [
                    'type' => 'multiple_persons',
                    'severity' => 'high',
                    'message' => "Phát hiện {$personCount} người trong khung hình camera (Có người trợ giúp)",
                ];
                $status = 'violation';
            }
        }

        // Save ExamProctorSnapshot record
        $snapshot = \App\Models\ExamProctorSnapshot::create([
            'attempt_id' => $attempt->id,
            'student_id' => $student->id,
            'image_path' => $fileName,
            'status' => $status,
            'violations' => $violations,
            'detections' => $detections,
            'face_similarity' => $faceSimilarity,
            'details' => $summary,
            'captured_at' => now(),
        ]);

        // If violations detected, record in AntiCheatLog and increment warning counters
        if ($status === 'violation' || !empty($violations)) {
            $count = count($violations) > 0 ? count($violations) : 1;
            $attempt->increment('cheat_warnings', $count);

            foreach ($violations as $v) {
                $rawType = $v['type'] ?? 'proctor_violation';
                AntiCheatLog::create([
                    'attempt_id' => $attempt->id,
                    'student_id' => $student->id,
                    'event_type' => $rawType,
                    'event_data' => [
                        'violation_type' => $rawType,
                        'message' => $v['message'] ?? $summary,
                        'summary' => $v['message'] ?? $summary,
                        'detections' => $detections,
                        'similarity' => $faceSimilarity,
                        'person_count' => $personCount,
                        'snapshot_id' => $snapshot->id,
                        'snapshot_url' => route('secure.media.snapshot', $snapshot->id),
                        'trigger_source' => $triggerSource,
                    ],
                    'snapshot_path' => $fileName,
                    'duration_seconds' => $durationSeconds > 0 ? $durationSeconds : null,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'occurred_at' => now(),
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'status' => $status,
            'violations' => $violations,
            'summary' => $summary,
            'cheat_warnings' => $attempt->cheat_warnings,
            'captured_at' => now()->format('H:i:s'),
        ]);
    }
}
