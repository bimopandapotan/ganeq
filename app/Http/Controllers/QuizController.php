<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

/**
 * GaneQ: adaptive STEM practice for ITB students.
 *
 * Flow:  index -> (saveProfile) -> generate -> submit -> generate -> ...
 *
 * State lives in two places only:
 *   - the session: who is practising ("ganeq.profile" or a guest id) and the
 *     one active question ("ganeq.active"), including its answer key, which
 *     therefore never reaches the browser before the student answers;
 *   - the quiz_attempts table: every graded answer. Mastery Quest, the
 *     practice log and the adaptive level are all derived from it.
 */
class QuizController extends Controller
{
    /** TPB course catalogue. Two topics per course are covered by the offline bank in python/engine.py. */
    private const COURSES = [
        'MA1101' => [
            'name' => 'Kalkulus IA',
            'tagline' => 'Limit, turunan, integral. Fondasi semua jurusan.',
            'topics' => ['Limit & Kekontinuan', 'Turunan & Aturan Rantai', 'Aplikasi Turunan', 'Integral Tentu & TDK', 'Volume Benda Putar', 'Fungsi Transenden'],
            'review' => 'Buka lagi contoh soal Purcell untuk topik ini, lalu kerjakan 2-3 soal dasar sebelum naik level.',
        ],
        'FI1101' => [
            'name' => 'Fisika Dasar IA',
            'tagline' => 'Mekanika, dari kinematika sampai rotasi.',
            'topics' => ['Kinematika', 'Dinamika & Hukum Newton', 'Usaha & Energi', 'Momentum & Tumbukan', 'Dinamika Rotasi', 'Osilasi & Fluida'],
            'review' => 'Gambar diagram gaya atau diagram energinya dulu sebelum menulis persamaan. Separuh soal Fisika Dasar selesai di situ.',
        ],
        'KI1101' => [
            'name' => 'Kimia Dasar IA',
            'tagline' => 'Stoikiometri, termokimia, struktur atom.',
            'topics' => ['Stoikiometri & Pereaksi Pembatas', 'Konsentrasi Larutan', 'Struktur Atom', 'Gas Ideal', 'Termokimia & Hukum Hess', 'Ikatan Kimia'],
            'review' => 'Tulis reaksi setara dan ubah semua data ke mol dulu. Satuan yang rapi mencegah sebagian besar salah hitung.',
        ],
        'KU1102' => [
            'name' => 'Pengenalan Komputasi',
            'tagline' => 'Berpikir komputasional dan tracing program.',
            'topics' => ['Percabangan (If-Else)', 'Perulangan (Loop)', 'Loop Bersarang', 'Fungsi & Rekursi', 'Array & List', 'Bilangan Biner'],
            'review' => 'Telusuri program di kertas: buat tabel nilai variabel per iterasi, jangan ditebak di kepala.',
        ],
    ];

    private const FACULTIES = ['FTI', 'STEI-K', 'STEI-R', 'FMIPA', 'FTSL', 'FITB', 'SITH', 'FTTM', 'FTMD', 'SAPPK', 'SBM', 'FSRD'];

    private const LEVELS = ['easy', 'medium', 'hard'];

    private const LEVEL_LABELS = ['easy' => 'Easy', 'medium' => 'Medium', 'hard' => 'Hard'];

    /** Mastery Quest economy: XP for a correct answer, minus a small price per hint. */
    private const XP_BASE = ['easy' => 10, 'medium' => 20, 'hard' => 35];

    private const XP_HINT_COST = 2;

    private const QUEST_TARGET_XP = 150;

    private const QUEST_TIERS = [0 => 'Belum mulai', 1 => 'Pemanasan', 40 => 'Pejuang Kuis', 90 => 'Siap UTS', 150 => 'Siap UAS'];

    /** Adaptive rule: this many clean correct answers in a row at the working level move the student up. */
    private const STREAK_TO_LEVEL_UP = 2;

    /** A correct answer counts as "clean" when at most this many hints were opened. */
    private const CLEAN_HINTS = 1;

    private const HINT_TIERS = [
        ['title' => 'Konsep Utama', 'blurb' => 'Teorema atau prinsip di balik soal, tanpa rumus.'],
        ['title' => 'Rumus & Strategi', 'blurb' => 'Persamaan yang relevan dan cara menyerangnya.'],
        ['title' => 'Langkah Awal', 'blurb' => 'Manipulasi pertama. Sisanya kamu yang lanjutkan.'],
    ];

    // ------------------------------------------------------------------
    //  Dashboard
    // ------------------------------------------------------------------

    public function index(Request $request): View
    {
        [$me, $engine] = $this->context($request);
        $nim = $me['nim'];

        $xpSql = sprintf(
            "CASE WHEN is_correct = 1 THEN (CASE difficulty WHEN 'easy' THEN %d WHEN 'medium' THEN %d ELSE %d END) - %d * hints_used ELSE 0 END",
            self::XP_BASE['easy'],
            self::XP_BASE['medium'],
            self::XP_BASE['hard'],
            self::XP_HINT_COST
        );

        $totals = DB::table('quiz_attempts')
            ->where('student_nim', $nim)
            ->groupBy('course_code')
            ->selectRaw(
                'course_code, COUNT(*) AS attempts, SUM(is_correct) AS correct, SUM(hints_used) AS hints, '
                ."SUM(CASE WHEN hints_used = 0 THEN 1 ELSE 0 END) AS unaided, SUM({$xpSql}) AS xp"
            )
            ->get()
            ->keyBy('course_code');

        $offlineTopics = collect($engine['bank'])->groupBy('course')->map(fn (Collection $rows) => $rows->pluck('topic')->all());

        $courses = [];
        foreach (self::COURSES as $code => $course) {
            $row = $totals->get($code);
            $attempts = (int) ($row->attempts ?? 0);
            $xp = (int) ($row->xp ?? 0);
            $recent = $this->recentAttempts($nim, $code);
            $plan = $this->adaptivePlan($recent);

            $courses[$code] = $course + [
                'code' => $code,
                'attempts' => $attempts,
                'correct' => (int) ($row->correct ?? 0),
                'accuracy' => $attempts ? (int) round(100 * $row->correct / $attempts) : null,
                'avg_hints' => $attempts ? round($row->hints / $attempts, 1) : null,
                'unaided' => $attempts ? (int) round(100 * $row->unaided / $attempts) : null,
                'xp' => $xp,
                'progress' => min(100, (int) round(100 * $xp / self::QUEST_TARGET_XP)),
                'quest' => $this->questTier($xp),
                'level' => $plan['next'],
                'streak' => $plan['streak'],
                'last_topic' => $recent->first()->topic ?? null,
                'offline_topics' => $offlineTopics->get($code, []),
            ];
        }

        $attemptsAll = array_sum(array_column($courses, 'attempts'));
        $correctAll = array_sum(array_column($courses, 'correct'));
        $overall = [
            'attempts' => $attemptsAll,
            'accuracy' => $attemptsAll ? (int) round(100 * $correctAll / $attemptsAll) : null,
            'xp' => array_sum(array_column($courses, 'xp')),
            'unaided' => $attemptsAll ? (int) round(100 * $totals->sum('unaided') / $attemptsAll) : null,
        ];

        $log = DB::table('quiz_attempts')
            ->where('student_nim', $nim)
            ->orderByDesc('id')
            ->limit(8)
            ->get(['course_code', 'topic', 'difficulty', 'hints_used', 'is_correct', 'created_at'])
            ->map(fn ($row) => [
                'course' => $row->course_code,
                'topic' => $row->topic,
                'difficulty' => $row->difficulty,
                'hints_used' => (int) $row->hints_used,
                'is_correct' => (bool) $row->is_correct,
                'xp' => $this->xpFor($row->difficulty, (int) $row->hints_used, (bool) $row->is_correct),
                'when' => Carbon::parse($row->created_at)->locale('id')->diffForHumans(),
            ]);

        // Pre-select what the student was doing last, so "one more question" is two taps.
        $course = old('course', $log->first()['course'] ?? 'MA1101');
        $course = isset($courses[$course]) ? $course : 'MA1101';
        $lastTopic = $courses[$course]['last_topic'];
        $topic = in_array($lastTopic, $courses[$course]['topics'], true) ? $lastTopic : $courses[$course]['topics'][0];

        $active = $request->session()->get('ganeq.active');

        return view('quiz.index', [
            'courses' => $courses,
            'faculties' => self::FACULTIES,
            'overall' => $overall,
            'log' => $log,
            'questTarget' => self::QUEST_TARGET_XP,
            'xpBase' => self::XP_BASE,
            'hintCost' => self::XP_HINT_COST,
            'streakNeeded' => self::STREAK_TO_LEVEL_UP,
            'resume' => is_array($active) && ! $active['answered']
                ? ['course' => $active['course'], 'topic' => $active['topic'], 'difficulty' => $active['difficulty']]
                : null,
            'boot' => [
                'course' => $course,
                'topic' => $topic,
                'difficulty' => $courses[$course]['level'],
                'recommended' => array_map(fn (array $c) => $c['level'], $courses),
                'topics' => array_map(fn (array $c) => $c['topics'], $courses),
            ],
        ]);
    }

    // ------------------------------------------------------------------
    //  Profile (optional, session only)
    // ------------------------------------------------------------------

    public function saveProfile(Request $request): RedirectResponse
    {
        if ($request->boolean('reset')) {
            $request->session()->forget(['ganeq.profile', 'ganeq.active']);

            return redirect()->route('quiz.index')->with('info', 'Kamu keluar dari profil. Sekarang latihan sebagai tamu.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'nim' => ['required', 'regex:/^\d{8}$/'],
            'faculty' => ['required', Rule::in(self::FACULTIES)],
        ], [
            'name.required' => 'Nama panggilanmu siapa?',
            'name.min' => 'Namanya minimal 2 huruf, ya.',
            'name.max' => 'Namanya kepanjangan. Maksimal 60 karakter.',
            'nim.required' => 'NIM belum diisi.',
            'nim.regex' => 'NIM ITB itu 8 digit angka, contoh 16726447.',
            'faculty.required' => 'Pilih fakultas atau sekolahmu dulu.',
            'faculty.in' => 'Fakultas itu belum ada di daftar.',
        ]);

        $profile = [
            'name' => Str::squish(strip_tags($data['name'])),
            'nim' => $data['nim'],
            'faculty' => $data['faculty'],
        ];

        // Whatever was answered as a guest in this session now belongs to the NIM.
        if ($guestId = $request->session()->get('ganeq.guest_id')) {
            DB::table('quiz_attempts')->where('student_nim', $guestId)->update([
                'student_name' => $profile['name'],
                'student_nim' => $profile['nim'],
                'faculty' => $profile['faculty'],
            ]);
        }

        $request->session()->put('ganeq.profile', $profile);

        $first = Str::before($profile['name'], ' ');

        return redirect()->route('quiz.index')->with(
            'status',
            "Profil tersimpan. Halo, {$first}! Progress latihanmu sekarang nempel di NIM {$profile['nim']}."
        );
    }

    // ------------------------------------------------------------------
    //  Generate: python/engine.py -> session -> quiz arena
    // ------------------------------------------------------------------

    public function generate(Request $request): View|RedirectResponse
    {
        if ($request->isMethod('get')) {
            $active = $request->session()->get('ganeq.active');
            if (! is_array($active)) {
                return redirect()->route('quiz.index')->with('info', 'Belum ada soal aktif. Pilih topik dulu, ya.');
            }

            return $active['answered'] ? redirect()->route('quiz.submit') : $this->arena($request, $active);
        }

        $data = $request->validate([
            'course' => ['required', Rule::in(array_keys(self::COURSES))],
            'topic' => ['nullable', 'string', 'max:120'],
            'difficulty' => ['required', Rule::in(self::LEVELS)],
        ], [
            'course.*' => 'Pilih salah satu mata kuliah TPB dulu.',
            'topic.max' => 'Nama topiknya kepanjangan.',
            'difficulty.*' => 'Level soal tidak dikenal.',
        ]);

        $course = $data['course'];
        $topic = $this->cleanTopic($data['topic'] ?? '') ?: self::COURSES[$course]['topics'][0];
        $difficulty = $data['difficulty'];

        [, $engine] = $this->context($request);
        if ($engine['python'] === null) {
            return redirect()->route('quiz.index')->withInput()->with(
                'error',
                'Engine Python belum bisa dijalankan. Pasang Python 3.10+ lalu jalankan "pip install google-genai sympy". '
                .'Kalau Python-mu ada di lokasi khusus, isi GANEQ_PYTHON di file .env.'
            );
        }

        // Gemini plus up to three corrective retries can take a while on a slow connection.
        if (function_exists('set_time_limit')) {
            @set_time_limit(180);
        }

        $payload = $this->askEngine(
            $engine['python'],
            $course,
            $topic,
            $difficulty,
            $request->session()->get("ganeq.last_bank.{$course}")
        );

        if ($payload === null) {
            $request->session()->forget('ganeq.health');

            return redirect()->route('quiz.index')->withInput()->with(
                'error',
                'Engine soal tidak merespons. Coba jalankan "python python/engine.py --selftest" di terminal untuk melihat penyebabnya.'
            );
        }

        // Keep a trace of every Gemini attempt the verifier (or the API) turned down.
        $turnedDown = array_values(array_filter(
            $payload['attempts'] ?? [],
            fn ($attempt) => in_array($attempt['status'] ?? '', ['error', 'rejected'], true)
        ));
        if ($turnedDown) {
            Log::info('GaneQ: Gemini attempts that did not pass.', ['course' => $course, 'topic' => $topic, 'attempts' => $turnedDown]);
        }

        if ($payload['source'] === 'fallback') {
            // Remember the last bank question per course so the next request gets the other one.
            $request->session()->put("ganeq.last_bank.{$course}", $payload['id']);
        }

        $request->session()->put('ganeq.active', [
            'token' => (string) Str::uuid(),
            'course' => $course,
            'topic' => $payload['topic'] ?? $topic,
            'difficulty' => in_array($payload['difficulty'] ?? null, self::LEVELS, true) ? $payload['difficulty'] : $difficulty,
            'requested_topic' => $topic,
            'requested_difficulty' => $difficulty,
            'question' => $payload,
            'answered' => false,
            'result' => null,
        ]);

        return redirect()->route('quiz.generate');
    }

    // ------------------------------------------------------------------
    //  Submit: grade -> SQLite -> adaptive next level -> feedback
    // ------------------------------------------------------------------

    public function submit(Request $request): View|RedirectResponse
    {
        $active = $request->session()->get('ganeq.active');

        if (! is_array($active)) {
            return redirect()->route('quiz.index')->with('info', 'Sesi soalnya sudah berakhir. Yuk mulai soal baru.');
        }

        if ($request->isMethod('get')) {
            return $active['answered'] ? $this->arena($request, $active) : redirect()->route('quiz.generate');
        }

        if ($active['answered']) {
            return redirect()->route('quiz.submit');
        }

        $data = $request->validate([
            'token' => ['required', 'string'],
            'answer' => ['required', 'integer', 'between:0,3'],
            'hints_used' => ['nullable', 'integer', 'between:0,3'],
        ], [
            'answer.*' => 'Pilih satu jawaban dulu sebelum dicek.',
        ]);

        if (! hash_equals($active['token'], $data['token'])) {
            return redirect()->route('quiz.generate')->with('info', 'Soal di tab tadi sudah diganti. Ini soal aktifmu yang sekarang.');
        }

        [$me] = $this->context($request);
        $question = $active['question'];
        $answer = (int) $data['answer'];
        $hintsUsed = (int) ($data['hints_used'] ?? 0);
        $isCorrect = $answer === (int) $question['correct_index'];

        $attemptId = DB::table('quiz_attempts')->insertGetId([
            'student_name' => $me['guest'] ? null : $me['name'],
            'student_nim' => $me['nim'],
            'faculty' => $me['faculty'],
            'course_code' => $active['course'],
            'topic' => $active['topic'],
            'difficulty' => $active['difficulty'],
            'question_json' => json_encode($question, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'hints_used' => $hintsUsed,
            'user_answer' => $answer,
            'is_correct' => $isCorrect,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // The plan is derived from the attempt history, which now includes this answer.
        $plan = $this->adaptivePlan($this->recentAttempts($me['nim'], $active['course']));

        $active['answered'] = true;
        $active['result'] = [
            'attempt_id' => $attemptId,
            'answer' => $answer,
            'is_correct' => $isCorrect,
            'hints_used' => $hintsUsed,
            'xp' => $this->xpFor($active['difficulty'], $hintsUsed, $isCorrect),
            'plan' => $plan,
            'advice' => $isCorrect ? [] : $this->reviewAdvice($active, $hintsUsed),
        ];
        $request->session()->put('ganeq.active', $active);

        return redirect()->route('quiz.submit');
    }

    // ------------------------------------------------------------------
    //  Quiz arena view model (question state and feedback state)
    // ------------------------------------------------------------------

    private function arena(Request $request, array $active): View
    {
        $this->context($request);

        $question = $active['question'];
        $answered = (bool) $active['answered'];
        $result = $active['result'];
        $key = (int) $question['correct_index'];

        $options = [];
        foreach ($question['options_latex'] as $i => $text) {
            $options[] = [
                'index' => $i,
                'letter' => chr(65 + $i),
                'html' => $this->rich($text),
                // The key is only attached to the view model after the answer is in.
                'is_key' => $answered && $i === $key,
                'is_chosen' => $answered && $i === (int) $result['answer'],
            ];
        }

        $hints = [];
        foreach (self::HINT_TIERS as $i => $tier) {
            $hints[] = $tier + ['tier' => $i + 1, 'html' => $this->rich($question['hints_latex'][$i] ?? '')];
        }

        $view = [
            'course' => ['code' => $active['course'], 'name' => self::COURSES[$active['course']]['name']],
            'meta' => [
                'token' => $active['token'],
                'topic' => $active['topic'],
                'difficulty' => $active['difficulty'],
                'requested_topic' => $active['requested_topic'],
                'requested_difficulty' => $active['requested_difficulty'],
                'source' => $question['source'] ?? 'fallback',
                'model' => $question['model'] ?? null,
                'notice' => $question['notice'] ?? null,
                'topic_matched' => (bool) ($question['topic_matched'] ?? true),
                'verified' => (bool) ($question['verified'] ?? false),
            ],
            'questionHtml' => $this->rich($question['question_latex']),
            'options' => $options,
            'hints' => $hints,
            'answered' => $answered,
            'result' => $result,
            'steps' => [],
            'proof' => null,
            'keyLetter' => null,
            'hintCost' => self::XP_HINT_COST,
            'xpBase' => self::XP_BASE[$active['difficulty']] ?? self::XP_BASE['easy'],
            'levels' => self::LEVELS,
        ];

        if ($answered) {
            $verification = $question['verification'] ?? [];
            $view['keyLetter'] = chr(65 + $key);
            $view['steps'] = $this->explanationSteps($question['explanation_latex']);
            $view['proof'] = [
                'expr' => $question['sympy_expr'],
                'expected' => $question['expected_sympy_result'],
                'evaluated' => $verification['evaluated'] ?? null,
                'evaluated_latex' => $verification['evaluated_latex'] ?? null,
                'decimal' => isset($verification['evaluated_decimal']) ? str_replace('.', ',', $verification['evaluated_decimal']) : null,
                'engine' => $verification['engine'] ?? 'SymPy',
                'elapsed_ms' => $verification['elapsed_ms'] ?? null,
                'key_match' => $verification['key_match'] ?? null,
                'key_repaired' => (bool) ($verification['key_repaired'] ?? false),
                'gemini_tries' => count(array_filter($question['attempts'] ?? [], fn ($a) => ($a['source'] ?? '') === 'gemini')),
            ];
        }

        return view('quiz.play', $view);
    }

    // ------------------------------------------------------------------
    //  Adaptive difficulty
    // ------------------------------------------------------------------

    /**
     * Decide the next level by replaying the recent attempt history of one course
     * (newest first on input) through a small state machine:
     *
     *   clean correct (0-1 hints) at or above the working level -> streak +1;
     *                               a streak of 2 moves one level up (easy -> medium -> hard)
     *   correct with 2-3 hints   -> stay, streak resets: right answer, not yet independent
     *   wrong                    -> one level down, streak resets (submit attaches review advice)
     *
     * "Working level" is the level the student is being asked at. It can differ from the
     * level of the question that was actually served when the offline bank had to substitute
     * the nearest question, which is why the history is replayed instead of only looking at
     * the last row. With Gemini, served level and working level are always the same.
     */
    private function adaptivePlan(Collection $recent): array
    {
        $needed = self::STREAK_TO_LEVEL_UP;
        $top = count(self::LEVELS) - 1;
        $rank = fn ($row): int => (int) array_search($row->difficulty, self::LEVELS, true);
        $label = fn (int $r): string => self::LEVEL_LABELS[self::LEVELS[$r]];

        if ($recent->isEmpty()) {
            return [
                'current' => null, 'next' => 'easy', 'direction' => 'start', 'streak' => 0, 'needed' => $needed,
                'headline' => 'Mulai dari Easy',
                'reason' => 'Belum ada riwayat di mata kuliah ini, jadi pemanasan dulu.',
            ];
        }

        $history = $recent->reverse()->values();
        $level = $rank($history->first());
        $streak = 0;
        $event = 'start';
        $before = $level;

        foreach ($history as $row) {
            $served = $rank($row);
            $before = $level;

            if (! $row->is_correct) {
                $streak = 0;
                if ($served > $level) {
                    $event = 'above';
                } elseif ($level === 0) {
                    $event = 'floor';
                } else {
                    $level--;
                    $event = 'down';
                }
            } elseif ($row->hints_used > self::CLEAN_HINTS) {
                $streak = 0;
                $event = 'assisted';
            } elseif ($served < $level) {
                $event = 'below';
            } else {
                $streak++;
                $event = 'clean';
                if ($streak >= $needed) {
                    if ($level < $top) {
                        $level++;
                        $streak = 0;
                        $event = 'up';
                    } else {
                        $streak = $needed;
                        $event = 'max';
                    }
                }
            }
        }

        $latest = $recent->first();
        $here = $label($level);
        $left = $needed - $streak;
        $goal = $level === $top ? 'mengunci level Hard' : 'naik ke '.$label(min($top, $level + 1));
        $cleanRule = 'maksimal '.self::CLEAN_HINTS.' hint';

        [$direction, $headline, $reason] = match ($event) {
            'up' => ['up', "Naik level ke {$here}", "{$needed} jawaban benar beruntun dengan {$cleanRule}. Kamu siap untuk soal yang lebih menantang."],
            'max' => ['max', 'Bertahan di Hard', 'Kamu konsisten di level tertinggi. Pertahankan ritmenya.'],
            'clean' => ['stay', ($left === 1 ? 'Satu' : $left)." lagi di {$here}", "Streak {$streak}/{$needed}. ".($left === 1 ? 'Satu jawaban benar lagi' : "{$left} jawaban benar lagi")." ({$cleanRule}) untuk {$goal}."],
            'below' => ['stay', "Tetap di {$here}", "Benar. Soal tadi berada di bawah level kerjamu ({$here}), jadi belum dihitung ke streak naik level."],
            'assisted' => ['stay', "Tetap di {$here}", "Benar, tapi dengan {$latest->hints_used} hint. Coba satu soal lagi di level ini dengan hint lebih sedikit supaya streak-mu jalan."],
            'down' => ['down', "Turun dulu ke {$here}", "Jawaban di level {$label($before)} belum tepat. Kita mantapkan konsepnya di {$here}, baru naik lagi."],
            'above' => ['stay', "Tetap di {$here}", "Belum tepat, tapi soal tadi memang di atas level kerjamu. Kita lanjut di {$here} dulu."],
            default => ['floor', 'Tetap di Easy dulu', 'Belum tepat, dan ini sudah level dasar. Pelan-pelan saja: pahami konsepnya, lalu coba satu soal lagi.'],
        };

        return [
            'current' => $latest->difficulty,
            'next' => self::LEVELS[$level],
            'direction' => $direction,
            'streak' => $streak,
            'needed' => $needed,
            'headline' => $headline,
            'reason' => $reason,
        ];
    }

    /** Targeted concept-review advice shown when the answer was wrong. */
    private function reviewAdvice(array $active, int $hintsUsed): array
    {
        return [
            "Ulangi konsep inti topik \"{$active['topic']}\": baca lagi Hint 1 (Konsep Utama), lalu cocokkan dengan Langkah 1 di pembahasan.",
            match (true) {
                $hintsUsed === 0 => 'Kamu menjawab tanpa membuka hint. Kalau ragu di soal berikutnya, buka Hint 1 dulu: harganya cuma '.self::XP_HINT_COST.' XP, jauh lebih murah daripada salah.',
                $hintsUsed >= 3 => 'Semua hint sudah terbuka tapi hasilnya masih meleset, jadi masalahnya di eksekusi hitungan. Bandingkan coretanmu dengan pembahasan dan cari di langkah mana kamu berbelok.',
                default => 'Hint yang kamu buka sudah mengarah ke jalur yang benar. Cek di langkah mana hitunganmu mulai berbeda dari pembahasan.',
            },
            self::COURSES[$active['course']]['review'],
        ];
    }

    private function xpFor(string $difficulty, int $hintsUsed, bool $isCorrect): int
    {
        return $isCorrect ? (self::XP_BASE[$difficulty] ?? self::XP_BASE['easy']) - self::XP_HINT_COST * $hintsUsed : 0;
    }

    private function questTier(int $xp): array
    {
        $name = 'Belum mulai';
        $next = null;
        foreach (self::QUEST_TIERS as $threshold => $tier) {
            if ($xp >= $threshold) {
                $name = $tier;
            } elseif ($next === null) {
                $next = ['name' => $tier, 'xp_left' => $threshold - $xp];
            }
        }

        return ['name' => $name, 'next' => $next];
    }

    private function recentAttempts(string $nim, string $course, int $limit = 8): Collection
    {
        return DB::table('quiz_attempts')
            ->where('student_nim', $nim)
            ->where('course_code', $course)
            ->orderByDesc('id')
            ->limit($limit)
            ->get(['topic', 'difficulty', 'hints_used', 'is_correct']);
    }

    // ------------------------------------------------------------------
    //  Identity and engine plumbing
    // ------------------------------------------------------------------

    /** Shared by every page: the student identity and the engine status for the navbar. */
    private function context(Request $request): array
    {
        $me = $this->identity($request);
        $engine = $this->engineHealth($request);

        view()->share(['me' => $me, 'engine' => $engine, 'levelLabels' => self::LEVEL_LABELS]);

        return [$me, $engine];
    }

    /** The saved profile, or a guest identity that lives as long as the session. */
    private function identity(Request $request): array
    {
        $profile = $request->session()->get('ganeq.profile');
        if (is_array($profile) && ! empty($profile['nim'])) {
            return $profile + ['guest' => false];
        }

        $guestId = $request->session()->get('ganeq.guest_id');
        if (! $guestId) {
            $guestId = 'TAMU-'.Str::upper(Str::random(8));
            $request->session()->put('ganeq.guest_id', $guestId);
        }

        return ['name' => 'Pejuang TPB', 'nim' => $guestId, 'faculty' => null, 'guest' => true];
    }

    /**
     * Probe python/engine.py --health (about 0.1 s) and cache the answer in the session for a minute.
     * It also finds a working Python binary, so the app runs unchanged on Linux, macOS and Windows.
     */
    private function engineHealth(Request $request): array
    {
        $cached = $request->session()->get('ganeq.health');
        if (is_array($cached) && ($cached['checked_at'] ?? 0) > time() - 60) {
            return $cached;
        }

        $python = null;
        $probe = [];
        $candidates = array_unique(array_filter([env('GANEQ_PYTHON'), PHP_OS_FAMILY === 'Windows' ? 'python' : 'python3', 'python', 'python3', 'py']));

        foreach ($candidates as $binary) {
            try {
                $result = Process::path(base_path())->timeout(15)->env($this->engineEnv())
                    ->run([$binary, base_path('python/engine.py'), '--health']);
            } catch (Throwable) {
                continue;
            }
            $decoded = $result->successful() ? $this->decodeEngineOutput($result->output()) : null;
            if (is_array($decoded) && ($decoded['ok'] ?? false)) {
                $python = $binary;
                $probe = $decoded;
                break;
            }
        }

        $health = [
            'checked_at' => time(),
            'python' => $python,
            'python_version' => $probe['python'] ?? null,
            'sympy' => $probe['sympy'] ?? null,
            'genai' => $probe['genai'] ?? null,
            'api_key' => (bool) ($probe['api_key'] ?? false),
            'gemini_ready' => (bool) ($probe['gemini_ready'] ?? false),
            'model' => $probe['model'] ?? 'gemini-2.5-flash',
            'bank' => $probe['bank'] ?? [],
            // ready: SymPy can verify | degraded: Python runs but SymPy is missing | down: no Python
            'state' => $python === null ? 'down' : (empty($probe['sympy']) ? 'degraded' : 'ready'),
        ];

        $request->session()->put('ganeq.health', $health);

        return $health;
    }

    /**
     * Run the engine through the Process facade. If the Gemini run fails for any reason
     * (timeout, crash, garbled output) the bank-only run is tried once, so the demo keeps working.
     */
    private function askEngine(string $python, string $course, string $topic, string $difficulty, ?string $lastBankId): ?array
    {
        $command = [
            $python,
            base_path('python/engine.py'),
            "--course={$course}",
            "--topic={$topic}",
            "--difficulty={$difficulty}",
            '--exclude='.($lastBankId ?? ''),
        ];

        foreach ([[], ['--offline']] as $extra) {
            try {
                $result = Process::path(base_path())
                    ->timeout($extra ? 30 : 90)
                    ->env($this->engineEnv())
                    ->run(array_merge($command, $extra));

                $payload = $this->decodeEngineOutput($result->output());
                if ($this->isUsableQuestion($payload)) {
                    return $payload;
                }

                Log::warning('GaneQ engine returned an unusable payload.', [
                    'exit_code' => $result->exitCode(),
                    'stderr' => Str::limit($result->errorOutput(), 1500),
                ]);
            } catch (Throwable $e) {
                Log::warning('GaneQ engine run failed: '.$e->getMessage());
            }
        }

        return null;
    }

    /**
     * Environment for the Python process. Anything in .env already reaches the child process;
     * the explicit keys just make the important ones obvious. (env() is fine for this local
     * prototype; move these to config/services.php before using `php artisan config:cache`.)
     */
    private function engineEnv(): array
    {
        return array_filter([
            'PYTHONIOENCODING' => 'utf-8',
            'PYTHONUTF8' => '1',
            'GEMINI_API_KEY' => env('GEMINI_API_KEY') ?: env('GOOGLE_API_KEY'),
            'GANEQ_GEMINI_MODEL' => env('GANEQ_GEMINI_MODEL'),
        ], fn ($value) => is_string($value) && $value !== '');
    }

    /** The engine prints exactly one JSON document on its last stdout line. */
    private function decodeEngineOutput(string $stdout): ?array
    {
        $stdout = trim($stdout);
        if ($stdout === '') {
            return null;
        }

        $lines = preg_split('/\R/', $stdout) ?: [];
        $data = json_decode(trim((string) end($lines)), true);

        if (! is_array($data) && ($start = strpos($stdout, '{')) !== false && ($end = strrpos($stdout, '}')) !== false) {
            $data = json_decode(substr($stdout, $start, $end - $start + 1), true);
        }

        return is_array($data) ? $data : null;
    }

    /** Never trust a subprocess blindly: check the shape before it goes into the session. */
    private function isUsableQuestion(?array $payload): bool
    {
        if (! $payload || ! ($payload['ok'] ?? false)) {
            return false;
        }

        foreach (['question_latex', 'explanation_latex', 'sympy_expr', 'expected_sympy_result', 'source', 'id'] as $key) {
            if (! is_string($payload[$key] ?? null) || $payload[$key] === '') {
                return false;
            }
        }

        $options = $payload['options_latex'] ?? null;
        $hints = $payload['hints_latex'] ?? null;
        $index = $payload['correct_index'] ?? null;

        return is_array($options) && count($options) === 4
            && is_array($hints) && count($hints) === 3
            && is_int($index) && $index >= 0 && $index <= 3;
    }

    private function cleanTopic(string $topic): string
    {
        $topic = preg_replace('/[^\p{L}\p{N}\s&,.:()\-+\/\']/u', ' ', $topic) ?? '';

        return Str::limit(Str::squish($topic), 80, '');
    }

    // ------------------------------------------------------------------
    //  Text rendering: LaTeX-aware, escaped by default
    // ------------------------------------------------------------------

    /**
     * Turn engine text into safe HTML for KaTeX auto-render.
     *
     * Everything is escaped. The only markup produced here is: fenced ```code``` blocks,
     * `inline code`, **bold** and line breaks. Math segments are kept intact (a <br> inside
     * $...$ would split the text node and KaTeX would never see the formula).
     */
    private function rich(?string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", trim((string) $text));

        $vault = [];
        $stash = function (string $html, bool $block = false) use (&$vault): string {
            $key = ($block ? "\u{E002}" : "\u{E000}").count($vault)."\u{E001}";
            $vault[$key] = $html;

            return $key;
        };
        $math = fn (array $m): string => e(preg_replace('/\s*\n\s*/', ' ', $m[0]));

        // 1. Code first, so "$" or "**" inside code is never read as math or bold.
        $text = preg_replace_callback('/```[ \t]*[\w+-]*[ \t]*\n(.*?)\n?```/s', fn ($m) => $stash('<pre class="ganeq-code no-math"><code>'.e($m[1]).'</code></pre>', true), $text);
        $text = preg_replace_callback('/`([^`\n]+)`/', fn ($m) => $stash('<code class="ganeq-inline-code no-math">'.e($m[1]).'</code>'), $text);

        // 2. Math: display first, then inline.
        $text = preg_replace_callback('/\$\$.+?\$\$|\\\\\[.+?\\\\\]/s', fn ($m) => $stash($math($m), true), $text);
        $text = preg_replace_callback('/\\\\\(.+?\\\\\)|(?<!\\\\)\$(?:\\\\.|[^$\\\\])+?\$/s', fn ($m) => $stash($math($m)), $text);

        // 3. Everything left is plain text.
        $text = e($text);
        $text = preg_replace('/\*\*(?=\S)(.+?)(?<=\S)\*\*/su', '<strong>$1</strong>', $text);

        // 4. Line breaks. Block placeholders (code, display math) bring their own spacing.
        $text = preg_replace('/[ \t]*\n*[ \t]*(\x{E002}\d+\x{E001})[ \t]*\n*[ \t]*/u', '$1', $text);
        $text = preg_replace('/\n{2,}/', '<span class="ganeq-gap"></span>', $text);
        $text = str_replace("\n", '<br>', $text);

        return strtr($text, $vault);
    }

    /**
     * Split explanation_latex into numbered steps for the step-by-step breakdown.
     * Understands "**Langkah 1 - Judul.** isi", "Langkah 1: isi", "1. isi" and "Kesimpulan: isi".
     */
    private function explanationSteps(string $text): array
    {
        $text = str_replace(["\r\n", "\r"], "\n", trim($text));
        // Keep display math on one line so the text can be split on real line breaks.
        $text = preg_replace_callback('/\$\$.+?\$\$/s', fn ($m) => preg_replace('/\s*\n\s*/', ' ', $m[0]), $text);

        $blocks = [];
        foreach (preg_split('/\n+/', $text) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            $lead = null;
            $body = $line;
            if (preg_match('/^\*\*\s*(.+?)\s*\*\*[\s:.]*(.*)$/su', $line, $m)) {
                [$lead, $body] = [$m[1], $m[2]];
            } elseif (preg_match('/^((?:Langkah|Step)\s*\d+|Kesimpulan|Catatan)\s*[:.\-–—]\s*(.*)$/isu', $line, $m)) {
                [$lead, $body] = [$m[1], $m[2]];
            } elseif (preg_match('/^(\d{1,2})[.)]\s+(.*)$/su', $line, $m)) {
                [$lead, $body] = ['Langkah '.$m[1], $m[2]];
            }

            if ($lead === null && $blocks) {
                $blocks[count($blocks) - 1]['body'] .= "\n".$line;
            } else {
                $blocks[] = ['lead' => $lead, 'body' => $body];
            }
        }

        $steps = [];
        $number = 0;
        foreach ($blocks as $block) {
            $lead = trim((string) $block['lead']);
            $title = $lead;
            if (preg_match('/^(?:Langkah|Step)\s*\d+\s*[:.\-–—]*\s*(.*)$/isu', $lead, $m)) {
                $title = $m[1];
            }
            $title = rtrim(trim($title), '.:');
            $isConclusion = (bool) preg_match('/^(Kesimpulan|Jadi)\b/iu', $lead);

            $steps[] = [
                'kind' => $isConclusion ? 'conclusion' : 'step',
                'number' => $isConclusion ? null : ++$number,
                'title_html' => $isConclusion || $title === '' ? '' : $this->rich($title),
                'html' => $this->rich($block['body']),
            ];
        }

        return $steps;
    }
}
