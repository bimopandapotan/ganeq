@extends('layouts.app')

@section('title', 'Dashboard')

@php
    $levelTone = [
        'easy' => 'bg-emerald-100 text-emerald-700',
        'medium' => 'bg-amber-100 text-amber-700',
        'hard' => 'bg-rose-100 text-rose-700',
    ];
    $courseTone = [
        'MA1101' => 'bg-sky-100 text-sky-700',
        'FI1101' => 'bg-cyan-100 text-cyan-700',
        'KI1101' => 'bg-teal-100 text-teal-700',
        'KU1102' => 'bg-indigo-100 text-indigo-700',
    ];
    $courseIcon = [
        'MA1101' => '<path d="M16 4.25c-1.9-.2-2.9.9-3.25 3.25l-1.5 9c-.35 2.35-1.35 3.45-3.25 3.25"/>',
        'FI1101' => '<circle cx="12" cy="12" r="1.6" fill="currentColor" stroke="none"/><ellipse cx="12" cy="12" rx="9.5" ry="3.8"/><ellipse cx="12" cy="12" rx="9.5" ry="3.8" transform="rotate(60 12 12)"/><ellipse cx="12" cy="12" rx="9.5" ry="3.8" transform="rotate(120 12 12)"/>',
        'KI1101' => '<path d="M9.5 3.5h5"/><path d="M10.25 3.5v5.2L5.4 17.3a2.1 2.1 0 0 0 1.8 3.2h9.6a2.1 2.1 0 0 0 1.8-3.2l-4.85-8.6V3.5"/><path d="M8 14.5h8"/>',
        'KU1102' => '<path d="M8.5 7.5 4 12l4.5 4.5M15.5 7.5 20 12l-4.5 4.5M13.5 5l-3 14"/>',
    ];
    $firstName = $me['guest'] ? 'Pejuang TPB' : \Illuminate\Support\Str::before($me['name'], ' ');
    $profileBoot = [
        'editing' => $me['guest'] || $errors->hasAny(['name', 'nim', 'faculty']),
        'nim' => (string) old('nim', $me['guest'] ? '' : $me['nim']),
        'faculty' => (string) old('faculty', $me['faculty'] ?? ''),
    ];
    $showOfflineDots = ! $engine['gemini_ready'] && $engine['state'] !== 'down';
@endphp

@section('content')
<div x-data="ganeqDashboard(@js($boot))" class="space-y-6 sm:space-y-8">

    {{-- ===================== Hero + student profile quick-bar ===================== --}}
    <section class="relative overflow-hidden rounded-3xl border border-sky-100 bg-white shadow-sm shadow-sky-900/5">
        <div class="pointer-events-none absolute -right-20 -top-24 size-72 rounded-full bg-sky-200/50 blur-3xl" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-28 left-1/4 size-64 rounded-full bg-cyan-100/70 blur-3xl" aria-hidden="true"></div>

        <div class="relative grid gap-6 p-5 sm:p-7 lg:grid-cols-5 lg:gap-8">
            <div class="min-w-0 lg:col-span-3">
                <p class="inline-flex items-center gap-1.5 rounded-full bg-sky-100 px-3 py-1 text-xs font-semibold text-sky-700">
                    <svg class="size-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2.5l2.2 6.3 6.3 2.2-6.3 2.2-2.2 6.3-2.2-6.3-6.3-2.2 6.3-2.2z"/></svg>
                    Latihan TPB adaptif untuk anak ITB
                </p>
                <h1 class="mt-3 text-2xl font-extrabold tracking-tight text-slate-800 sm:text-3xl">
                    Halo, <span class="no-math">{{ $firstName }}</span>! <span aria-hidden="true">👋</span>
                </h1>
                <p class="mt-2 max-w-xl text-[15px] leading-relaxed text-slate-600">
                    Siap gas latihan sebelum kuis? Soal ala UTS/UAS, hint bertingkat, dan pembahasannya ada di satu tempat.
                    Nggak perlu lagi bongkar Google Drive angkatan.
                </p>

                <dl class="mt-5 grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                    @foreach ([
                        ['Soal dikerjakan', $overall['attempts'], ''],
                        ['Akurasi', $overall['accuracy'] ?? '–', $overall['accuracy'] === null ? '' : '%'],
                        ['Total XP', $overall['xp'], ''],
                        ['Tanpa hint', $overall['unaided'] ?? '–', $overall['unaided'] === null ? '' : '%'],
                    ] as [$label, $value, $unit])
                        <div class="rounded-2xl border border-sky-100 bg-sky-50/60 px-3.5 py-3">
                            <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">{{ $label }}</dt>
                            <dd class="mt-0.5 text-2xl font-extrabold tabular-nums text-slate-800">{{ $value }}<span class="text-sm font-bold text-slate-400">{{ $unit }}</span></dd>
                        </div>
                    @endforeach
                </dl>

                <div class="mt-5 hidden flex-wrap items-center gap-2 text-[13px] text-slate-500 sm:flex" aria-hidden="true">
                    <span class="inline-flex items-center rounded-full border border-sky-100 bg-white px-3 py-1">$\displaystyle\int_0^1 2x\,e^{x^2}\,dx$</span>
                    <span class="inline-flex items-center rounded-full border border-sky-100 bg-white px-3 py-1">$\sum \vec{F} = m\vec{a}$</span>
                    <span class="inline-flex items-center rounded-full border border-sky-100 bg-white px-3 py-1">$\Delta H^\circ_f$</span>
                    <span class="inline-flex items-center rounded-full border border-sky-100 bg-white px-3 py-1 font-mono text-[12px] no-math">for i in range(n):</span>
                </div>
            </div>

            {{-- Profile quick-bar: optional, 10 seconds, never blocks practice --}}
            <div id="profil" class="min-w-0 scroll-mt-20 lg:col-span-2" x-data="ganeqProfile(@js($profileBoot))">
                <div class="h-full rounded-2xl border border-sky-100 bg-sky-50/60 p-4">

                    @unless ($me['guest'])
                        <div x-show="!editing" @if ($profileBoot['editing']) x-cloak @endif class="flex h-full flex-col justify-between gap-4">
                            <div class="flex items-center gap-3">
                                <span class="no-math grid size-12 shrink-0 place-items-center rounded-2xl bg-sky-600 text-base font-extrabold uppercase text-white">{{ mb_substr($me['name'], 0, 2) }}</span>
                                <div class="min-w-0 flex-1">
                                    <p class="no-math truncate text-base font-bold text-slate-800">{{ $me['name'] }}</p>
                                    <p class="text-xs text-slate-500">NIM <span class="font-semibold tabular-nums text-slate-700">{{ $me['nim'] }}</span></p>
                                </div>
                                <span class="rounded-full bg-sky-600 px-2.5 py-1 text-xs font-bold text-white">{{ $me['faculty'] }}</span>
                            </div>
                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Level adaptif kamu</p>
                                <div class="mt-1.5 grid grid-cols-2 gap-1.5">
                                    @foreach ($courses as $code => $c)
                                        <div class="flex items-center justify-between gap-2 rounded-xl border border-sky-100 bg-white px-2.5 py-1.5">
                                            <span class="text-xs font-bold text-slate-700">{{ $code }}</span>
                                            <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $levelTone[$c['level']] }}">{{ $levelLabels[$c['level']] }}</span>
                                        </div>
                                    @endforeach
                                </div>
                                <p class="mt-2 text-xs leading-relaxed text-slate-500">Progress dan riwayat latihanmu tersimpan di NIM ini.</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" @click="editing = true" class="cursor-pointer rounded-xl border border-sky-200 bg-white px-3.5 py-2 text-xs font-semibold text-sky-700 transition hover:border-sky-400">Ubah profil</button>
                                <form method="POST" action="{{ route('quiz.saveProfile') }}">
                                    @csrf
                                    <input type="hidden" name="reset" value="1">
                                    <button type="submit" class="cursor-pointer rounded-xl px-3 py-2 text-xs font-semibold text-slate-500 transition hover:text-rose-600">Keluar</button>
                                </form>
                            </div>
                        </div>
                    @endunless

                    <form method="POST" action="{{ route('quiz.saveProfile') }}" x-show="editing" @unless ($profileBoot['editing']) x-cloak @endunless class="space-y-3">
                        @csrf
                        <div>
                            <p class="text-sm font-bold text-slate-800">{{ $me['guest'] ? 'Kenalan dulu, 10 detik aja' : 'Ubah profil' }}</p>
                            <p class="text-xs text-slate-500">Opsional. Biar progress latihanmu nempel di NIM kamu.</p>
                        </div>

                        <div class="grid grid-cols-5 gap-2">
                            <label class="col-span-3 block">
                                <span class="mb-1 block text-xs font-semibold text-slate-600">Nama panggilan</span>
                                <input type="text" name="name" value="{{ old('name', $me['guest'] ? '' : $me['name']) }}" required minlength="2" maxlength="60" autocomplete="given-name" placeholder="Aria"
                                       class="w-full rounded-xl border bg-white px-3 py-2 text-sm text-slate-800 placeholder:text-slate-400 focus:border-sky-400 focus:outline-none focus:ring-2 focus:ring-sky-200 {{ $errors->has('name') ? 'border-rose-300' : 'border-sky-100' }}">
                            </label>
                            <label class="col-span-2 block">
                                <span class="mb-1 block text-xs font-semibold text-slate-600">NIM</span>
                                <input type="text" name="nim" x-model="nim" @input="suggest()" required inputmode="numeric" pattern="[0-9]{8}" maxlength="8" autocomplete="off" placeholder="16726447" title="8 digit angka"
                                       class="w-full rounded-xl border bg-white px-3 py-2 text-sm tabular-nums text-slate-800 placeholder:text-slate-400 focus:border-sky-400 focus:outline-none focus:ring-2 focus:ring-sky-200 {{ $errors->has('nim') ? 'border-rose-300' : 'border-sky-100' }}">
                            </label>
                        </div>
                        @error('name') <p class="text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                        @error('nim') <p class="text-xs font-medium text-rose-600">{{ $message }}</p> @enderror

                        <fieldset>
                            <legend class="mb-1.5 flex items-center gap-2 text-xs font-semibold text-slate-600">
                                Fakultas / Sekolah
                                <span x-cloak x-show="detected" class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-semibold text-emerald-700">terdeteksi dari NIM</span>
                            </legend>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($faculties as $faculty)
                                    <label class="cursor-pointer">
                                        <input type="radio" name="faculty" value="{{ $faculty }}" x-model="faculty" @change="choose()" required class="peer sr-only">
                                        <span class="inline-flex rounded-full border border-sky-100 bg-white px-2.5 py-1 text-xs font-semibold text-slate-600 transition hover:border-sky-300 peer-checked:border-sky-600 peer-checked:bg-sky-600 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-sky-300">{{ $faculty }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                        @error('faculty') <p class="text-xs font-medium text-rose-600">{{ $message }}</p> @enderror

                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5 pt-0.5">
                            <button type="submit" class="cursor-pointer rounded-xl bg-sky-600 px-4 py-2 text-sm font-semibold text-white shadow-sm shadow-sky-900/10 transition hover:bg-sky-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-400">Simpan Profil</button>
                            @if ($me['guest'])
                                <span class="text-xs text-slate-500">atau langsung latihan sebagai tamu</span>
                            @else
                                <button type="button" @click="editing = false" class="cursor-pointer text-xs font-semibold text-slate-500 hover:text-slate-700">Batal</button>
                            @endif
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>

    {{-- ===================== Unfinished question ===================== --}}
    @if ($resume)
        <a href="{{ route('quiz.generate') }}" class="flex items-center gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 transition hover:border-amber-300">
            <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-amber-100 text-amber-700" aria-hidden="true">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/></svg>
            </span>
            <span class="no-math min-w-0 flex-1"><span class="font-bold">Masih ada soal yang belum kamu jawab.</span> {{ $resume['course'] }} · {{ $resume['topic'] }}</span>
            <span class="shrink-0 font-bold">Lanjutkan &rarr;</span>
        </a>
    @endif

    {{-- ===================== Courses + session launcher ===================== --}}
    <div class="grid gap-6 lg:grid-cols-3">
        <section class="min-w-0 lg:col-span-2" aria-labelledby="pilih-matkul">
            <div class="mb-3">
                <h2 id="pilih-matkul" class="text-lg font-bold text-slate-800">Pilih mata kuliah dan topik</h2>
                <p class="text-sm text-slate-500">
                    Ketuk satu topik, atur level, lalu gas.
                    @if ($showOfflineDots)
                        <span class="inline-flex items-center gap-1"><span class="inline-block size-1.5 rounded-full bg-emerald-500"></span> tersedia di bank offline.</span>
                    @endif
                </p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                @foreach ($courses as $code => $c)
                    <article class="flex flex-col rounded-2xl border bg-white p-4 shadow-sm shadow-sky-900/5 transition"
                             :class="course === '{{ $code }}' ? 'border-sky-400 ring-2 ring-sky-200' : 'border-sky-100 hover:border-sky-200'">
                        <button type="button" @click="pick('{{ $code }}', null)" class="flex w-full cursor-pointer items-start gap-3 rounded-xl text-left focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-sky-400">
                            <span class="grid size-11 shrink-0 place-items-center rounded-2xl {{ $courseTone[$code] }}" aria-hidden="true">
                                <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $courseIcon[$code] !!}</svg>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="flex flex-wrap items-center gap-1.5">
                                    <span class="rounded-full bg-sky-100 px-2 py-0.5 text-[11px] font-bold tracking-wide text-sky-700">{{ $code }}</span>
                                    <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $levelTone[$c['level']] }}">Level {{ $levelLabels[$c['level']] }}</span>
                                </span>
                                <span class="mt-1 block text-base font-bold leading-snug text-slate-800">{{ $c['name'] }}</span>
                                <span class="block text-xs text-slate-500">{{ $c['tagline'] }}</span>
                            </span>
                        </button>

                        <div class="mt-3.5 flex flex-wrap gap-1.5" role="group" aria-label="Topik {{ $c['name'] }}">
                            @foreach ($c['topics'] as $t)
                                <button type="button" @click="pick('{{ $code }}', @js($t))"
                                        :class="course === '{{ $code }}' && topic === @js($t) && !customTopic.trim() ? 'border-sky-600 bg-sky-600 text-white shadow-sm shadow-sky-900/10' : 'border-sky-100 bg-sky-50 text-sky-700 hover:border-sky-300 hover:bg-sky-100'"
                                        :aria-pressed="course === '{{ $code }}' && topic === @js($t) && !customTopic.trim()"
                                        class="no-math inline-flex cursor-pointer items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-400">
                                    @if ($showOfflineDots && in_array($t, $c['offline_topics'], true))
                                        <span class="size-1.5 rounded-full bg-emerald-400" title="Tersedia di bank offline"></span>
                                    @endif
                                    {{ $t }}
                                </button>
                            @endforeach
                        </div>

                        <div class="mt-auto pt-4">
                            <div class="flex items-center justify-between text-[11px] font-semibold">
                                <span class="text-slate-500">Mastery Quest · {{ $c['quest']['name'] }}</span>
                                <span class="tabular-nums text-sky-700">{{ $c['xp'] }}/{{ $questTarget }} XP</span>
                            </div>
                            <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-sky-100" role="progressbar" aria-label="Progress Mastery Quest {{ $code }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $c['progress'] }}">
                                <div class="h-full rounded-full bg-linear-to-r from-sky-500 to-cyan-400" style="width: {{ $c['progress'] }}%"></div>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        {{-- Launcher: a docked card on desktop, a thumb-friendly bottom bar on phones --}}
        <aside class="min-w-0" aria-label="Mulai sesi latihan">
            <form method="POST" action="{{ route('quiz.generate') }}" data-engine-form
                  class="fixed inset-x-0 bottom-0 z-30 border-t border-sky-100 bg-white px-4 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] shadow-[0_-10px_30px_-18px_rgba(12,74,110,0.35)] lg:sticky lg:inset-x-auto lg:bottom-auto lg:top-20 lg:z-auto lg:rounded-2xl lg:border lg:p-5 lg:shadow-sm lg:shadow-sky-900/5">
                @csrf
                <input type="hidden" name="course" value="{{ $boot['course'] }}" :value="course">
                <input type="hidden" name="topic" value="{{ $boot['topic'] }}" :value="chosenTopic">
                <input type="hidden" name="difficulty" value="{{ $boot['difficulty'] }}" :value="difficulty">

                <div class="hidden lg:block">
                    <p class="text-xs font-bold uppercase tracking-wider text-sky-600">Sesi latihan</p>
                    <h2 class="mt-1 text-lg font-bold text-slate-800">Siap gas?</h2>
                </div>

                <div class="flex items-center gap-2 lg:mt-3 lg:rounded-xl lg:border lg:border-sky-100 lg:bg-sky-50/60 lg:px-3 lg:py-2.5">
                    <span class="shrink-0 rounded-full bg-sky-100 px-2 py-0.5 text-[11px] font-bold tracking-wide text-sky-700" x-text="course">{{ $boot['course'] }}</span>
                    <span class="no-math min-w-0 flex-1 truncate text-sm font-semibold text-slate-800" x-text="chosenTopic">{{ $boot['topic'] }}</span>
                    <button type="button" @click="showCustom = !showCustom" class="shrink-0 cursor-pointer text-xs font-semibold text-sky-600 lg:hidden" x-text="showCustom ? 'Tutup' : 'Topik lain?'">Topik lain?</button>
                </div>

                <div class="mt-2 lg:mt-3 lg:block" :class="showCustom ? 'block' : 'hidden'">
                    <label class="block">
                        <span class="mb-1 hidden text-xs font-semibold text-slate-600 lg:block">Topik lain (opsional)</span>
                        <input type="text" x-model="customTopic" maxlength="80" placeholder="mis. Turunan Implisit" autocomplete="off"
                               class="w-full rounded-xl border border-sky-100 bg-white px-3 py-2 text-sm text-slate-800 placeholder:text-slate-400 focus:border-sky-400 focus:outline-none focus:ring-2 focus:ring-sky-200">
                    </label>
                    <p class="mt-1 hidden text-[11px] leading-relaxed text-slate-500 lg:block">
                        {{ $engine['gemini_ready'] ? 'Gemini menulis soal untuk topik apa pun di mata kuliah ini.' : 'Topik bebas aktif saat Gemini menyala. Untuk sekarang kamu dapat soal bank yang paling dekat.' }}
                    </p>
                </div>

                <div class="mt-2.5 flex items-center gap-2 lg:mt-4 lg:block">
                    <div class="flex flex-1 rounded-xl bg-sky-50 p-1 ring-1 ring-inset ring-sky-100" role="group" aria-label="Level soal">
                        @foreach ($levelLabels as $level => $label)
                            <button type="button" @click="difficulty = '{{ $level }}'" :aria-pressed="difficulty === '{{ $level }}'"
                                    :class="difficulty === '{{ $level }}' ? 'bg-white text-sky-700 shadow-sm shadow-sky-900/10 ring-1 ring-sky-200' : 'text-slate-500 hover:text-slate-700'"
                                    class="relative flex-1 cursor-pointer rounded-lg px-2 py-1.5 text-xs font-bold transition focus-visible:outline-2 focus-visible:outline-sky-400">
                                <span x-cloak x-show="recommended[course] === '{{ $level }}'" class="mr-0.5 inline-block size-1.5 rounded-full bg-sky-500 align-middle" title="Saran adaptif"></span>
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                    <button type="submit" class="shrink-0 cursor-pointer rounded-xl bg-sky-600 px-4 py-2.5 text-sm font-bold text-white shadow-sm shadow-sky-900/10 transition hover:bg-sky-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-400 lg:mt-4 lg:w-full lg:py-3">
                        Gas Latihan!
                    </button>
                </div>

                <div class="mt-4 hidden space-y-2 border-t border-sky-50 pt-4 text-xs leading-relaxed text-slate-500 lg:block">
                    <p>
                        <span class="mr-1 inline-block size-2 rounded-full bg-sky-500"></span>
                        Saran adaptif untuk <span class="font-semibold text-slate-700" x-text="course">{{ $boot['course'] }}</span>:
                        <button type="button" @click="difficulty = recommended[course]" class="cursor-pointer font-bold text-sky-600 underline decoration-sky-200 underline-offset-2 hover:decoration-sky-500" x-text="labels[recommended[course]]">{{ $levelLabels[$boot['difficulty']] }}</button>
                    </p>
                    <p>{{ $streakNeeded }} jawaban benar beruntun dengan maksimal 1 hint menaikkan level. Kalau salah, level turun satu tingkat dan kamu dapat saran review konsep.</p>
                </div>
            </form>
        </aside>
    </div>

    {{-- ===================== Mastery Quest analytics ===================== --}}
    <section aria-labelledby="mastery-quest">
        <div class="mb-3 flex flex-wrap items-end justify-between gap-2">
            <div>
                <h2 id="mastery-quest" class="text-lg font-bold text-slate-800">Mastery Quest</h2>
                <p class="text-sm text-slate-500">Kumpulkan {{ $questTarget }} XP per mata kuliah. Benar di level tinggi dengan sedikit hint berarti XP besar.</p>
            </div>
            <p class="rounded-full border border-sky-100 bg-white px-3 py-1 text-[11px] font-semibold text-slate-600">
                Easy {{ $xpBase['easy'] }} · Medium {{ $xpBase['medium'] }} · Hard {{ $xpBase['hard'] }} XP · tiap hint &minus;{{ $hintCost }} XP
            </p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($courses as $code => $c)
                <article class="rounded-2xl border border-sky-100 bg-white p-4 shadow-sm shadow-sky-900/5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="flex items-center gap-2">
                            <span class="grid size-8 place-items-center rounded-xl {{ $courseTone[$code] }}" aria-hidden="true">
                                <svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $courseIcon[$code] !!}</svg>
                            </span>
                            <span class="text-sm font-bold text-slate-800">{{ $code }}</span>
                        </span>
                        <span class="rounded-full px-2.5 py-1 text-[11px] font-bold {{ $c['xp'] > 0 ? 'bg-sky-100 text-sky-700' : 'bg-slate-100 text-slate-500' }}">{{ $c['quest']['name'] }}</span>
                    </div>

                    <p class="mt-3 flex items-baseline gap-1.5">
                        <span class="text-3xl font-extrabold tabular-nums text-slate-800">{{ $c['progress'] }}<span class="text-lg text-slate-400">%</span></span>
                        <span class="text-xs font-semibold tabular-nums text-slate-500">{{ $c['xp'] }} / {{ $questTarget }} XP</span>
                    </p>

                    <div class="relative mt-2">
                        <div class="h-2.5 overflow-hidden rounded-full bg-sky-100" role="progressbar" aria-label="Mastery {{ $c['name'] }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $c['progress'] }}">
                            <div class="h-full rounded-full bg-linear-to-r from-sky-500 to-cyan-400" style="width: {{ $c['progress'] }}%"></div>
                        </div>
                        {{-- milestone ticks: Pejuang Kuis (40 XP), Siap UTS (90 XP) --}}
                        <span class="absolute top-0 h-2.5 w-0.5 bg-white/90" style="left: {{ round(100 * 40 / $questTarget, 1) }}%" aria-hidden="true"></span>
                        <span class="absolute top-0 h-2.5 w-0.5 bg-white/90" style="left: {{ round(100 * 90 / $questTarget, 1) }}%" aria-hidden="true"></span>
                    </div>
                    <p class="mt-2 text-xs text-slate-500">
                        @if ($c['xp'] === 0)
                            Satu jawaban benar sudah cukup untuk memulai quest ini.
                        @elseif ($c['quest']['next'])
                            <span class="font-semibold tabular-nums text-slate-700">{{ $c['quest']['next']['xp_left'] }} XP</span> lagi menuju <span class="font-semibold text-slate-700">{{ $c['quest']['next']['name'] }}</span>
                        @else
                            Quest tuntas. Kamu siap UAS!
                        @endif
                    </p>

                    <dl class="mt-3 grid grid-cols-3 gap-2 text-center">
                        @foreach ([
                            ['Akurasi', $c['accuracy'] === null ? '–' : $c['accuracy'].'%'],
                            ['Soal', $c['attempts']],
                            ['Hint/soal', $c['avg_hints'] === null ? '–' : str_replace('.', ',', (string) $c['avg_hints'])],
                        ] as [$label, $value])
                            <div class="rounded-xl bg-sky-50/70 px-1.5 py-2">
                                <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">{{ $label }}</dt>
                                <dd class="text-sm font-bold tabular-nums text-slate-800">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>

                    <div class="mt-3 flex items-center gap-1" aria-label="Level adaptif saat ini: {{ $levelLabels[$c['level']] }}">
                        @foreach ($levelLabels as $level => $label)
                            <span class="flex-1 rounded-lg py-1 text-center text-[11px] font-bold {{ $level === $c['level'] ? $levelTone[$level].' ring-1 ring-inset ring-current/20' : 'bg-slate-50 text-slate-400' }}">{{ $label }}</span>
                        @endforeach
                    </div>
                    <p class="mt-1.5 text-[11px] text-slate-500">
                        Level adaptif saat ini{{ $c['attempts'] ? ' · streak '.$c['streak'].'/'.$streakNeeded : '' }}
                    </p>
                </article>
            @endforeach
        </div>
    </section>

    {{-- ===================== Recent practice log ===================== --}}
    <section aria-labelledby="riwayat">
        <h2 id="riwayat" class="mb-3 text-lg font-bold text-slate-800">Riwayat latihan terakhir</h2>

        @if ($log->isEmpty())
            <div class="rounded-2xl border border-dashed border-sky-200 bg-white/70 px-5 py-8 text-center">
                <p class="text-sm font-semibold text-slate-700">Belum ada riwayat latihan.</p>
                <p class="mt-1 text-sm text-slate-500">Mulai dari satu soal Easy dulu. Tiga menit juga cukup.</p>
            </div>
        @else
            <ul class="divide-y divide-sky-50 overflow-hidden rounded-2xl border border-sky-100 bg-white shadow-sm shadow-sky-900/5">
                @foreach ($log as $row)
                    <li class="flex items-center gap-3 px-4 py-3">
                        <span class="grid size-8 shrink-0 place-items-center rounded-full {{ $row['is_correct'] ? 'bg-emerald-100 text-emerald-600' : 'bg-rose-100 text-rose-600' }}">
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                @if ($row['is_correct']) <path d="M5 12.5l4.5 4.5L19 7.5"/> @else <path d="M6.5 6.5l11 11M17.5 6.5l-11 11"/> @endif
                            </svg>
                            <span class="sr-only">{{ $row['is_correct'] ? 'Benar' : 'Belum tepat' }}</span>
                        </span>
                        <div class="no-math min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-slate-800"><span class="text-sky-700">{{ $row['course'] }}</span> · {{ $row['topic'] }}</p>
                            <p class="text-xs text-slate-500">
                                {{ $row['when'] }} · {{ $row['hints_used'] }} hint · {{ $row['is_correct'] ? '+'.$row['xp'].' XP' : 'belum tepat' }}
                            </p>
                        </div>
                        <span class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-bold {{ $levelTone[$row['difficulty']] ?? 'bg-slate-100 text-slate-600' }}">{{ $levelLabels[$row['difficulty']] ?? $row['difficulty'] }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('alpine:init', function () {
        // Course / topic / level picker that feeds the launcher form.
        Alpine.data('ganeqDashboard', function (boot) {
            return {
                course: boot.course,
                topic: boot.topic,
                difficulty: boot.difficulty,
                customTopic: '',
                showCustom: false,
                recommended: boot.recommended,
                topics: boot.topics,
                labels: { easy: 'Easy', medium: 'Medium', hard: 'Hard' },

                get chosenTopic() {
                    return this.customTopic.trim() || this.topic;
                },

                // Choosing a chip selects course + topic. Switching course also adopts its adaptive level.
                pick(code, topic) {
                    if (code !== this.course) {
                        this.difficulty = this.recommended[code];
                    }
                    if (topic === null) {
                        topic = code === this.course ? this.topic : this.topics[code][0];
                    }
                    this.course = code;
                    this.topic = topic;
                    this.customTopic = '';
                },
            };
        });

        // Profile quick-bar: guesses the faculty from the NIM prefix, but never overrides a manual choice.
        Alpine.data('ganeqProfile', function (boot) {
            return {
                editing: boot.editing,
                nim: boot.nim,
                faculty: boot.faculty,
                detected: false,
                manual: boot.faculty !== '',
                prefixes: {
                    // TPB (first-year) codes
                    160: 'FMIPA', 161: 'SITH', 163: 'FITB', 164: 'FTTM', 165: 'STEI-R', 166: 'FTSL', 167: 'FTI',
                    168: 'FSRD', 169: 'FTMD', 190: 'SBM', 196: 'STEI-K', 198: 'SITH', 199: 'SAPPK',
                    // Study-programme codes of upper-year students
                    101: 'FMIPA', 102: 'FMIPA', 103: 'FMIPA', 105: 'FMIPA', 108: 'FMIPA',
                    130: 'FTI', 133: 'FTI', 134: 'FTI', 143: 'FTI', 144: 'FTI', 145: 'FTI',
                    135: 'STEI-K', 182: 'STEI-K', 132: 'STEI-R', 180: 'STEI-R', 181: 'STEI-R', 183: 'STEI-R',
                    131: 'FTMD', 136: 'FTMD', 137: 'FTMD', 150: 'FTSL', 153: 'FTSL', 155: 'FTSL',
                    120: 'FITB', 128: 'FITB', 129: 'FITB', 151: 'FITB', 121: 'FTTM', 122: 'FTTM', 123: 'FTTM', 125: 'FTTM',
                    152: 'SAPPK', 154: 'SAPPK', 192: 'SBM', 197: 'SBM', 170: 'FSRD', 172: 'FSRD', 173: 'FSRD', 174: 'FSRD', 175: 'FSRD',
                    104: 'SITH', 106: 'SITH', 112: 'SITH', 114: 'SITH', 115: 'SITH', 119: 'SITH',
                },

                suggest() {
                    this.nim = this.nim.replace(/\D/g, '').slice(0, 8);
                    if (this.manual) { return; }
                    const guess = this.prefixes[this.nim.slice(0, 3)];
                    this.faculty = guess || '';
                    this.detected = Boolean(guess);
                },

                choose() {
                    this.manual = true;
                    this.detected = false;
                },
            };
        });
    });
</script>
@endpush
