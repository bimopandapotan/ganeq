@extends('layouts.app')

@section('title', $course['code'].' · '.$meta['topic'])

@php
    $levelTone = [
        'easy' => 'bg-emerald-100 text-emerald-700',
        'medium' => 'bg-amber-100 text-amber-700',
        'hard' => 'bg-rose-100 text-rose-700',
    ];
    $ok = $answered && $result['is_correct'];
    $plan = $answered ? $result['plan'] : null;
    $arenaBoot = ['token' => $meta['token'], 'answered' => $answered, 'xpBase' => $xpBase, 'hintCost' => $hintCost];
    $shield = '<path d="M12 3l7 2.8v5.4c0 4.3-2.9 8.2-7 9.8-4.1-1.6-7-5.5-7-9.8V5.8L12 3z"/><path d="M8.8 12.2l2.3 2.3 4.2-4.6"/>';
@endphp

@section('content')
<div x-data="ganeqArena(@js($arenaBoot))" class="mx-auto max-w-5xl">

    {{-- ===================== Context bar ===================== --}}
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <a href="{{ route('quiz.index') }}" class="inline-flex items-center gap-1 rounded-full border border-sky-100 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-sky-300 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-400">
            <span aria-hidden="true">&larr;</span> Dashboard
        </a>
        <span class="rounded-full bg-sky-100 px-2.5 py-1 text-xs font-bold tracking-wide text-sky-700">{{ $course['code'] }}</span>
        <span class="no-math min-w-0 truncate text-sm font-semibold text-slate-700">{{ $course['name'] }} · {{ $meta['topic'] }}</span>
        <span class="ml-auto rounded-full px-2.5 py-1 text-xs font-bold {{ $levelTone[$meta['difficulty']] }}">{{ $levelLabels[$meta['difficulty']] }}</span>
    </div>

    @if ($meta['source'] === 'fallback' && ! $answered)
        <p class="no-math mb-4 rounded-2xl border border-sky-100 bg-white/80 px-4 py-2.5 text-xs leading-relaxed text-slate-600">
            <span class="font-semibold text-slate-700">Mode bank soal.</span>
            {{ $meta['notice'] }}
            @unless ($meta['topic_matched'])
                Topik terdekat yang tersedia: <span class="font-semibold">{{ $meta['topic'] }}</span> (kamu minta "{{ $meta['requested_topic'] }}").
            @endunless
            @if ($meta['difficulty'] !== $meta['requested_difficulty'])
                Level terdekat yang tersedia: <span class="font-semibold">{{ $levelLabels[$meta['difficulty']] }}</span>.
            @endif
        </p>
    @endif

    <div class="grid gap-5 lg:grid-cols-12">
        <div class="min-w-0 space-y-5 lg:col-span-8">

            {{-- ===================== Instant feedback banner ===================== --}}
            @if ($answered)
                <section role="status" class="rounded-3xl border p-5 sm:p-6 {{ $ok ? 'border-emerald-200 bg-emerald-50' : 'border-rose-200 bg-rose-50' }}">
                    <div class="flex items-start gap-4">
                        <span class="grid size-12 shrink-0 place-items-center rounded-2xl text-white {{ $ok ? 'bg-emerald-500' : 'bg-rose-500' }}" aria-hidden="true">
                            <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                @if ($ok) <path d="M5 12.5l4.5 4.5L19 7.5"/> @else <path d="M6.5 6.5l11 11M17.5 6.5l-11 11"/> @endif
                            </svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <h1 class="text-xl font-extrabold tracking-tight {{ $ok ? 'text-emerald-900' : 'text-rose-900' }}">
                                {{ $ok ? 'Mantap, jawabanmu benar!' : 'Belum tepat. Santai, ini bagian dari proses.' }}
                            </h1>
                            <p class="mt-1 text-sm leading-relaxed {{ $ok ? 'text-emerald-800' : 'text-rose-800' }}">
                                @if ($ok)
                                    {{ $result['hints_used'] === 0 ? 'Tanpa hint sama sekali. Ini baru namanya paham.' : 'Kamu menyelesaikannya dengan '.$result['hints_used'].' hint.' }}
                                @else
                                    Jawaban yang benar adalah opsi <span class="font-bold">{{ $keyLetter }}</span>. Cek pembahasannya di bawah, lalu coba lagi di soal berikutnya.
                                @endif
                            </p>
                            <div class="mt-3 flex flex-wrap gap-2 text-xs font-bold">
                                <span class="rounded-full bg-white/80 px-3 py-1 {{ $ok ? 'text-emerald-700' : 'text-rose-700' }}">{{ $ok ? '+'.$result['xp'].' XP' : '+0 XP' }}</span>
                                <span class="rounded-full bg-white/80 px-3 py-1 text-slate-600">{{ $result['hints_used'] }}/3 hint dipakai</span>
                                <span class="rounded-full bg-white/80 px-3 py-1 text-slate-600">Streak {{ min($plan['streak'], $plan['needed']) }}/{{ $plan['needed'] }}</span>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- Targeted concept review, only when the answer was wrong --}}
                @unless ($ok)
                    <section class="rounded-3xl border border-amber-200 bg-amber-50 p-5 sm:p-6" aria-labelledby="saran-review">
                        <h2 id="saran-review" class="text-base font-bold text-amber-900">Saran review konsep</h2>
                        <ul class="no-math mt-3 space-y-2.5 text-sm leading-relaxed text-amber-900">
                            @foreach ($result['advice'] as $tip)
                                <li class="flex gap-2.5">
                                    <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-amber-500" aria-hidden="true"></span>
                                    <span>{{ $tip }}</span>
                                </li>
                            @endforeach
                        </ul>
                        <div class="mt-4 rounded-2xl border border-amber-200 bg-white/70 p-4">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-amber-700">Konsep kunci soal ini</p>
                            <div class="ganeq-rich mt-1.5 text-sm leading-relaxed text-slate-700">{!! $hints[0]['html'] !!}</div>
                        </div>
                    </section>
                @endunless
            @endif

            {{-- ===================== Question card ===================== --}}
            <form method="POST" action="{{ route('quiz.submit') }}" @if ($answered) onsubmit="return false" @endif>
                @csrf
                <input type="hidden" name="token" value="{{ $meta['token'] }}">
                <input type="hidden" name="hints_used" value="0" :value="hints">

                <article class="rounded-3xl border border-sky-100 bg-white p-5 shadow-sm shadow-sky-900/5 sm:p-7">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                        <p class="text-xs font-bold uppercase tracking-wider text-sky-600">Soal</p>
                        @if ($meta['verified'])
                            <span class="inline-flex items-center gap-1 rounded-full border border-emerald-100 bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700">
                                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $shield !!}</svg>
                                Kunci diverifikasi SymPy
                            </span>
                        @endif
                    </div>

                    <div class="ganeq-rich text-[17px] leading-relaxed text-slate-800">{!! $questionHtml !!}</div>

                    @error('answer')
                        <p class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-sm font-medium text-rose-700">{{ $message }}</p>
                    @enderror

                    @if (! $answered)
                        {{-- Interactive option cards --}}
                        <fieldset class="mt-6">
                            <legend class="sr-only">Pilih satu jawaban</legend>
                            <div class="grid gap-3 sm:grid-cols-2">
                                @foreach ($options as $option)
                                    <label class="group relative flex scroll-mb-32 scroll-mt-20 cursor-pointer items-center gap-3 rounded-2xl border p-3.5 transition has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-sky-300 lg:scroll-mb-4"
                                           :class="selected === {{ $option['index'] }} ? 'border-sky-500 bg-sky-50 shadow-sm shadow-sky-900/5' : 'border-sky-100 bg-white hover:border-sky-300 hover:bg-sky-50/50'">
                                        <input type="radio" name="answer" value="{{ $option['index'] }}" x-model.number="selected" required class="sr-only scroll-mb-40 scroll-mt-24">
                                        <span class="grid size-9 shrink-0 place-items-center rounded-xl text-sm font-bold transition"
                                              :class="selected === {{ $option['index'] }} ? 'bg-sky-600 text-white' : 'bg-sky-100 text-sky-700 group-hover:bg-sky-200'">{{ $option['letter'] }}</span>
                                        <span class="ganeq-rich min-w-0 flex-1 text-base text-slate-800">{!! $option['html'] !!}</span>
                                        <svg x-cloak x-show="selected === {{ $option['index'] }}" class="size-5 shrink-0 text-sky-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>

                        {{-- Action bar: fixed and thumb-friendly on phones, inline on desktop --}}
                        <div class="fixed inset-x-0 bottom-0 z-30 border-t border-sky-100 bg-white px-4 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] shadow-[0_-10px_30px_-18px_rgba(12,74,110,0.35)] lg:static lg:z-auto lg:mt-6 lg:border-0 lg:bg-transparent lg:p-0 lg:shadow-none">
                            <div class="mx-auto flex max-w-5xl items-center gap-3">
                                <button type="button" @click="drawer = true" :aria-expanded="drawer" aria-controls="hint-drawer"
                                        class="inline-flex shrink-0 cursor-pointer items-center gap-2 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm font-bold text-sky-700 transition hover:border-sky-400 lg:hidden">
                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9.5 18h5M10 21h4M12 3a6 6 0 0 0-3.6 10.8c.7.6 1.1 1.3 1.1 2.2h5c0-.9.4-1.6 1.1-2.2A6 6 0 0 0 12 3z"/></svg>
                                    Hint <span class="tabular-nums" x-text="hints + '/3'">0/3</span>
                                </button>
                                <p class="hidden flex-1 text-sm text-slate-500 lg:block">
                                    <span x-show="selected === null">Pilih satu jawaban. Butuh arah? Buka hint di panel kanan.</span>
                                    <span x-cloak x-show="selected !== null">Yakin dengan pilihanmu? Kalau benar kamu dapat <span class="font-bold text-sky-700" x-text="'+' + potentialXp + ' XP'"></span>.</span>
                                </p>
                                <button type="submit" :disabled="selected === null"
                                        class="flex-1 cursor-pointer rounded-xl bg-sky-600 px-5 py-3 text-sm font-bold text-white shadow-sm shadow-sky-900/10 transition hover:bg-sky-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-400 disabled:cursor-not-allowed disabled:bg-slate-200 disabled:text-slate-400 disabled:shadow-none lg:flex-none lg:px-8">
                                    Cek Jawaban
                                </button>
                            </div>
                        </div>
                    @else
                        {{-- Graded option cards --}}
                        <div class="mt-6 grid gap-3 sm:grid-cols-2">
                            @foreach ($options as $option)
                                @php
                                    $tone = $option['is_key']
                                        ? 'border-emerald-300 bg-emerald-50'
                                        : ($option['is_chosen'] ? 'border-rose-300 bg-rose-50' : 'border-slate-100 bg-white opacity-70');
                                    $badge = $option['is_key']
                                        ? 'bg-emerald-500 text-white'
                                        : ($option['is_chosen'] ? 'bg-rose-500 text-white' : 'bg-slate-100 text-slate-500');
                                @endphp
                                <div class="relative flex items-center gap-3 rounded-2xl border p-3.5 {{ $tone }}">
                                    <span class="grid size-9 shrink-0 place-items-center rounded-xl text-sm font-bold {{ $badge }}">{{ $option['letter'] }}</span>
                                    <span class="ganeq-rich min-w-0 flex-1 text-base text-slate-800">{!! $option['html'] !!}</span>
                                    @if ($option['is_key'])
                                        <span class="shrink-0 rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-emerald-700">{{ $option['is_chosen'] ? 'Jawabanmu, benar' : 'Jawaban benar' }}</span>
                                    @elseif ($option['is_chosen'])
                                        <span class="shrink-0 rounded-full bg-rose-100 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-rose-700">Pilihanmu</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </article>
            </form>

            {{-- ===================== Step-by-step solution + SymPy proof ===================== --}}
            @if ($answered)
                <section class="rounded-3xl border border-sky-100 bg-white p-5 shadow-sm shadow-sky-900/5 sm:p-7" aria-labelledby="pembahasan">
                    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                        <h2 id="pembahasan" class="text-lg font-bold text-slate-800">Pembahasan langkah demi langkah</h2>
                        @if ($meta['verified'])
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500 px-3 py-1.5 text-xs font-bold text-white shadow-sm shadow-emerald-900/10">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $shield !!}</svg>
                                100% Verified by SymPy
                            </span>
                        @endif
                    </div>

                    <ol class="space-y-5">
                        @foreach ($steps as $step)
                            @if ($step['kind'] === 'conclusion')
                                <li class="rounded-2xl border border-sky-200 bg-sky-50 p-4">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-sky-700">Kesimpulan</p>
                                    <div class="ganeq-rich mt-1 text-[15px] leading-relaxed text-slate-800">{!! $step['html'] !!}</div>
                                </li>
                            @else
                                {{-- Number + title on one row; the body uses the full card width on phones so equations fit --}}
                                <li class="relative">
                                    @unless ($loop->last)
                                        <span class="absolute bottom-[-1.25rem] left-4 top-9 hidden w-px bg-sky-100 sm:block" aria-hidden="true"></span>
                                    @endunless
                                    <div class="flex items-center gap-3">
                                        <span class="relative grid size-8 shrink-0 place-items-center rounded-full bg-sky-100 text-sm font-bold tabular-nums text-sky-700">{{ $step['number'] }}</span>
                                        <p class="ganeq-rich min-w-0 flex-1 text-[15px] font-bold text-slate-800">
                                            @if ($step['title_html'] !== '') {!! $step['title_html'] !!} @else Langkah {{ $step['number'] }} @endif
                                        </p>
                                    </div>
                                    <div class="ganeq-rich mt-1.5 text-[15px] leading-relaxed text-slate-700 sm:pl-11">{!! $step['html'] !!}</div>
                                </li>
                            @endif
                        @endforeach
                    </ol>

                    {{-- The proof: what SymPy actually computed for this exact question --}}
                    @if ($meta['verified'])
                        <div class="mt-6 rounded-2xl border border-emerald-200 bg-emerald-50/70 p-4">
                            <div class="flex items-start gap-3">
                                <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-emerald-500 text-white" aria-hidden="true">
                                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! $shield !!}</svg>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-bold text-emerald-900">100% Verified by SymPy</p>
                                    <p class="text-xs leading-relaxed text-emerald-800">Kunci jawaban ini tidak dipercaya begitu saja dari AI. Kuncinya dihitung ulang secara simbolik sebelum soal ditampilkan.</p>
                                </div>
                            </div>
                            <pre class="ganeq-code no-math mt-3 mb-0! border-emerald-100! bg-white! whitespace-pre-wrap break-all"><code><span class="text-emerald-600">&gt;&gt;&gt;</span> {{ $proof['expr'] }}
{{ $proof['evaluated'] }}
<span class="text-emerald-600">&gt;&gt;&gt;</span> simplify(_ - ({{ $proof['expected'] }})) == 0
True</code></pre>
                            <p class="mt-3 text-sm leading-relaxed text-emerald-900">
                                Hasil SymPy: <span class="font-semibold">${{ $proof['evaluated_latex'] }}$</span>@if ($proof['decimal']) <span class="no-math">(&asymp; {{ $proof['decimal'] }})</span>@endif.
                                Opsi {{ $keyLetter }} cocok {{ $proof['key_match'] === 'pembulatan' ? 'setelah pembulatan' : 'secara eksak' }}.
                            </p>
                            <p class="no-math mt-1 text-[11px] text-emerald-800/80">
                                {{ $proof['engine'] }}@if ($proof['elapsed_ms'] !== null) · {{ $proof['elapsed_ms'] }} ms @endif
                                · sumber: {{ $meta['source'] === 'gemini' ? ($meta['model'] ?? 'Gemini').', lolos pada percobaan ke-'.$proof['gemini_tries'] : 'bank soal terkurasi GaneQ' }}
                                @if ($proof['key_repaired']) · kunci dari AI dikoreksi oleh SymPy @endif
                            </p>
                        </div>
                    @else
                        <div class="mt-6 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                            <p class="font-bold">Kunci belum diverifikasi SymPy</p>
                            <p class="mt-1 text-xs leading-relaxed">SymPy belum terpasang di server ini, jadi soal bank ditampilkan tanpa pembuktian ulang. Jalankan <code class="ganeq-inline-code">pip install sympy</code> untuk mengaktifkan verifikasi.</p>
                        </div>
                    @endif
                </section>
            @endif
        </div>

        {{-- ===================== Right column ===================== --}}
        <div class="min-w-0 lg:col-span-4">
            @if (! $answered)
                {{-- 3-Tier Scaffolded Hint Drawer --}}
                <div x-cloak x-show="drawer && !isDesktop" x-transition.opacity @click="drawer = false" class="fixed inset-0 z-40 bg-slate-900/30 lg:hidden" aria-hidden="true"></div>

                <aside id="hint-drawer" data-hint-drawer x-cloak x-show="isDesktop || drawer" @keydown.escape.window="drawer = false"
                       x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-y-full" x-transition:enter-end="translate-y-0"
                       x-transition:leave="transition duration-200 ease-in" x-transition:leave-start="translate-y-0" x-transition:leave-end="translate-y-full"
                       role="region" aria-label="Laci hint bertingkat"
                       class="fixed inset-x-0 bottom-0 z-50 max-h-[85vh] overflow-y-auto rounded-t-3xl border border-sky-100 bg-white p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] shadow-2xl shadow-sky-900/20 lg:sticky lg:inset-x-auto lg:bottom-auto lg:top-20 lg:z-auto lg:max-h-none lg:overflow-visible lg:rounded-3xl lg:pb-5 lg:shadow-sm lg:shadow-sky-900/5">

                    <div class="mx-auto mb-4 h-1.5 w-10 rounded-full bg-sky-100 lg:hidden" aria-hidden="true"></div>

                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-sky-600">Hint bertingkat</p>
                            <h2 class="mt-0.5 text-base font-bold text-slate-800">Butuh arah? Buka seperlunya.</h2>
                        </div>
                        <button type="button" @click="drawer = false" class="-mr-1 -mt-1 grid size-9 cursor-pointer place-items-center rounded-full text-slate-400 transition hover:bg-sky-50 hover:text-slate-600 lg:hidden" aria-label="Tutup laci hint">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6.5 6.5l11 11M17.5 6.5l-11 11"/></svg>
                        </button>
                    </div>

                    {{-- Progress: 3 segments + the XP still on the table --}}
                    <div class="mt-3 flex items-center gap-3">
                        <div class="flex flex-1 gap-1.5" aria-hidden="true">
                            @foreach ($hints as $hint)
                                <span class="h-1.5 flex-1 rounded-full transition-colors" :class="hints >= {{ $hint['tier'] }} ? 'bg-sky-500' : 'bg-sky-100'"></span>
                            @endforeach
                        </div>
                        <p class="shrink-0 text-xs font-semibold text-slate-500">
                            <span class="tabular-nums" x-text="hints">0</span>/3 terbuka · potensi <span class="font-bold tabular-nums text-sky-700" x-text="potentialXp + ' XP'">{{ $xpBase }} XP</span>
                        </p>
                    </div>

                    <div class="mt-4 space-y-3">
                        @foreach ($hints as $hint)
                            <section class="rounded-2xl border p-3.5 transition-colors"
                                     :class="hints >= {{ $hint['tier'] }} ? 'border-sky-200 bg-sky-50/70' : 'border-slate-100 bg-slate-50/70'">
                                <div class="flex items-center gap-3">
                                    <span class="grid size-8 shrink-0 place-items-center rounded-full text-sm font-bold transition-colors"
                                          :class="hints >= {{ $hint['tier'] }} ? 'bg-sky-600 text-white' : 'bg-white text-slate-400 ring-1 ring-inset ring-slate-200'">{{ $hint['tier'] }}</span>
                                    <div class="min-w-0 flex-1">
                                        <h3 class="text-sm font-bold text-slate-800">Hint {{ $hint['tier'] }} · {{ $hint['title'] }}</h3>
                                        <p class="text-xs text-slate-500">{{ $hint['blurb'] }}</p>
                                    </div>
                                    <svg x-show="hints < {{ $hint['tier'] }}" class="size-4 shrink-0 text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2.5"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                                </div>

                                {{-- Hint body: collapsed with a 0fr grid row, so it animates open without measuring heights --}}
                                <div class="grid transition-[grid-template-rows] duration-300 ease-out" style="grid-template-rows: 0fr"
                                     :style="hints >= {{ $hint['tier'] }} ? 'grid-template-rows: 1fr' : 'grid-template-rows: 0fr'"
                                     :inert="hints < {{ $hint['tier'] }}">
                                    <div class="overflow-hidden">
                                        <div class="ganeq-rich pt-3 text-sm leading-relaxed text-slate-700">{!! $hint['html'] !!}</div>
                                    </div>
                                </div>

                                <button type="button" @click="unlock({{ $hint['tier'] }})" x-show="hints === {{ $hint['tier'] - 1 }}" @if ($hint['tier'] > 1) x-cloak @endif
                                        class="mt-3 flex w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-sky-600 px-4 py-2.5 text-sm font-bold text-white shadow-sm shadow-sky-900/10 transition hover:bg-sky-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-400">
                                    Buka Hint {{ $hint['tier'] }}
                                    <span class="rounded-full bg-white/20 px-2 py-0.5 text-[11px] font-semibold">&minus;{{ $hintCost }} XP</span>
                                </button>
                                @if ($hint['tier'] > 1)
                                    <p x-show="hints < {{ $hint['tier'] - 1 }}" class="mt-2 text-xs text-slate-400">Terbuka setelah Hint {{ $hint['tier'] - 1 }}.</p>
                                @endif
                            </section>
                        @endforeach
                    </div>

                    <p class="mt-4 text-[11px] leading-relaxed text-slate-500">Benar dengan maksimal 1 hint dihitung ke streak naik level. Hint tidak membocorkan jawaban akhir.</p>
                </aside>
            @else
                {{-- Adaptive next step --}}
                @php
                    $arrow = ['up' => '&uarr;', 'down' => '&darr;'][$plan['direction']] ?? '&rarr;';
                    $arrowTone = ['up' => 'bg-emerald-100 text-emerald-700', 'down' => 'bg-amber-100 text-amber-700', 'floor' => 'bg-amber-100 text-amber-700'][$plan['direction']] ?? 'bg-sky-100 text-sky-700';
                @endphp
                <div class="space-y-5 lg:sticky lg:top-20">
                    <section class="rounded-3xl border border-sky-100 bg-white p-5 shadow-sm shadow-sky-900/5" aria-labelledby="langkah-berikutnya">
                        <p class="text-xs font-bold uppercase tracking-wider text-sky-600">Level adaptif</p>
                        <div class="mt-1.5 flex items-center gap-2.5">
                            <span class="grid size-9 shrink-0 place-items-center rounded-xl text-lg font-bold {{ $arrowTone }}" aria-hidden="true">{!! $arrow !!}</span>
                            <h2 id="langkah-berikutnya" class="text-base font-bold leading-snug text-slate-800">{{ $plan['headline'] }}</h2>
                        </div>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $plan['reason'] }}</p>

                        <ol class="mt-4 flex items-stretch gap-1.5" aria-label="Tangga level">
                            @foreach ($levels as $level)
                                <li class="flex-1 rounded-xl border px-1 py-2 text-center {{ $level === $plan['next'] ? 'border-sky-600 bg-sky-600 text-white' : ($level === $meta['difficulty'] ? 'border-sky-200 bg-sky-50 text-sky-700' : 'border-slate-100 bg-white text-slate-400') }}">
                                    <span class="block text-xs font-bold">{{ $levelLabels[$level] }}</span>
                                    <span class="block text-[10px] font-medium opacity-80">{{ $level === $plan['next'] ? 'berikutnya' : ($level === $meta['difficulty'] ? 'barusan' : '') }}&nbsp;</span>
                                </li>
                            @endforeach
                        </ol>

                        {{-- CTA: inline on desktop, pinned to the bottom of the screen on phones --}}
                        <form method="POST" action="{{ route('quiz.generate') }}" data-engine-form
                              class="fixed inset-x-0 bottom-0 z-30 border-t border-sky-100 bg-white px-4 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] shadow-[0_-10px_30px_-18px_rgba(12,74,110,0.35)] lg:static lg:z-auto lg:mt-4 lg:border-0 lg:p-0 lg:shadow-none">
                            @csrf
                            <input type="hidden" name="course" value="{{ $course['code'] }}">
                            <input type="hidden" name="topic" value="{{ $meta['requested_topic'] }}">
                            <input type="hidden" name="difficulty" value="{{ $plan['next'] }}">
                            <button type="submit" class="flex w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-sky-600 px-5 py-3 text-sm font-bold text-white shadow-sm shadow-sky-900/10 transition hover:bg-sky-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-400">
                                Lanjut Soal Adaptif Berikutnya
                                <span class="rounded-full bg-white/20 px-2 py-0.5 text-[11px] font-semibold lg:hidden">{{ $levelLabels[$plan['next']] }}</span>
                                <span aria-hidden="true">&rarr;</span>
                            </button>
                        </form>

                        <a href="{{ route('quiz.index') }}" class="mt-3 block text-center text-xs font-semibold text-slate-500 transition hover:text-sky-700">Ganti topik atau mata kuliah</a>
                    </section>

                    {{-- Hint recap: everything is unlocked for review once the answer is in --}}
                    <section class="rounded-3xl border border-sky-100 bg-white p-5 shadow-sm shadow-sky-900/5" aria-labelledby="rekap-hint">
                        <h2 id="rekap-hint" class="text-sm font-bold text-slate-800">Rekap hint <span class="font-semibold text-slate-500">· {{ $result['hints_used'] }}/3 kamu buka</span></h2>
                        <div class="mt-3 space-y-2">
                            @foreach ($hints as $hint)
                                <details class="group rounded-2xl border border-sky-100 bg-sky-50/50 p-3" @if ($hint['tier'] <= $result['hints_used']) open @endif>
                                    <summary class="flex cursor-pointer list-none items-center gap-2.5 text-sm font-semibold text-slate-700 [&::-webkit-details-marker]:hidden">
                                        <span class="grid size-6 shrink-0 place-items-center rounded-full text-xs font-bold {{ $hint['tier'] <= $result['hints_used'] ? 'bg-sky-600 text-white' : 'bg-white text-slate-400 ring-1 ring-inset ring-slate-200' }}">{{ $hint['tier'] }}</span>
                                        <span class="flex-1">{{ $hint['title'] }}</span>
                                        <svg class="size-4 shrink-0 text-slate-400 transition group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                                    </summary>
                                    <div class="ganeq-rich mt-2.5 text-sm leading-relaxed text-slate-700">{!! $hint['html'] !!}</div>
                                </details>
                            @endforeach
                        </div>
                    </section>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('alpine:init', function () {
        Alpine.data('ganeqArena', function (boot) {
            return {
                token: boot.token,
                answered: boot.answered,
                xpBase: boot.xpBase,
                hintCost: boot.hintCost,
                selected: null,   // index of the chosen option
                hints: 0,         // how many hint tiers are unlocked (0-3), submitted as hints_used
                drawer: false,    // bottom sheet open? (phones only)
                isDesktop: window.matchMedia('(min-width: 1024px)').matches,

                get potentialXp() {
                    return this.xpBase - this.hintCost * this.hints;
                },

                init() {
                    const desktop = window.matchMedia('(min-width: 1024px)');
                    desktop.addEventListener('change', (event) => {
                        this.isDesktop = event.matches;
                        if (event.matches) { this.drawer = false; }
                    });

                    if (this.answered) { return; }

                    // Survive a refresh: unlocked hints and the current choice live in sessionStorage per question.
                    const saved = this.load();
                    this.hints = Math.min(3, Math.max(0, parseInt(saved.hints, 10) || 0));
                    this.selected = [0, 1, 2, 3].includes(saved.selected) ? saved.selected : null;
                    this.$watch('hints', () => this.save());
                    this.$watch('selected', () => this.save());
                    this.$watch('drawer', (open) => document.body.classList.toggle('overflow-hidden', open && !this.isDesktop));

                    // Keyboard: 1-4 or A-D choose an option, H opens the hint drawer.
                    window.addEventListener('keydown', (event) => {
                        if (event.ctrlKey || event.metaKey || event.altKey || /input|textarea|select/i.test(event.target.tagName)) { return; }
                        const index = '1234'.indexOf(event.key) >= 0 ? '1234'.indexOf(event.key) : 'abcd'.indexOf(event.key.toLowerCase());
                        if (event.key.length === 1 && index >= 0) { this.selected = index; }
                        if (event.key.toLowerCase() === 'h') { this.drawer = true; }
                    });
                },

                unlock(tier) {
                    // Strictly progressive: Hint 2 only after Hint 1, Hint 3 only after Hint 2.
                    if (this.hints === tier - 1) { this.hints = tier; }
                },

                load() {
                    try { return JSON.parse(sessionStorage.getItem('ganeq:' + this.token)) || {}; } catch (error) { return {}; }
                },

                save() {
                    try { sessionStorage.setItem('ganeq:' + this.token, JSON.stringify({ hints: this.hints, selected: this.selected })); } catch (error) { /* private mode */ }
                },
            };
        });
    });
</script>
@endpush
