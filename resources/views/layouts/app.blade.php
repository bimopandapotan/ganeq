<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#F0F9FF">
    <meta name="description" content="GaneQ: latihan STEM adaptif untuk mahasiswa ITB. Soal TPB dengan hint bertingkat, pembahasan langkah demi langkah, dan kunci jawaban yang diverifikasi SymPy.">
    <title>@yield('title', 'Dashboard') · GaneQ</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo.jpeg') }}">
    {{-- Typography: Plus Jakarta Sans, friendly and very readable for long study sessions --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">

    {{-- Tailwind CSS CDN (browser build, no Node toolchain needed) --}}
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4.3.5/dist/index.global.js"></script>
    <style type="text/tailwindcss">
        @@theme {
            --font-sans: "Plus Jakarta Sans", ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            --font-mono: ui-monospace, "SFMono-Regular", Menlo, Consolas, "Liberation Mono", monospace;
        }
    </style>

    {{-- KaTeX + auto-render (+ mhchem, so \ce{...} from the AI also renders) --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/katex@0.19.1/dist/katex.min.css" crossorigin="anonymous">
    <script defer src="https://cdn.jsdelivr.net/npm/katex@0.19.1/dist/katex.min.js" crossorigin="anonymous"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/katex@0.19.1/dist/contrib/mhchem.min.js" crossorigin="anonymous"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/katex@0.19.1/dist/contrib/auto-render.min.js" crossorigin="anonymous"></script>

    {{-- Alpine.js --}}
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.17.5/dist/cdn.min.js"></script>

    <style>
        [x-cloak] { display: none !important; }
        html { -webkit-tap-highlight-color: transparent; -webkit-text-size-adjust: 100%; }
        @layer base { body { background-color: #F0F9FF; } }  /* first paint, before Tailwind boots */

        /* Geometric accents: a soft dot grid over a wider line grid, fading out down the page. */
        .ganeq-grid {
            position: fixed; inset: 0; z-index: -1; pointer-events: none;
            background-image:
                radial-gradient(circle at 1px 1px, rgba(14, 165, 233, .20) 1px, transparent 0),
                linear-gradient(to right, rgba(56, 189, 248, .08) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(56, 189, 248, .08) 1px, transparent 1px);
            background-size: 24px 24px, 96px 96px, 96px 96px;
            -webkit-mask-image: linear-gradient(to bottom, #000 0%, rgba(0, 0, 0, .5) 50%, transparent 100%);
            mask-image: linear-gradient(to bottom, #000 0%, rgba(0, 0, 0, .5) 50%, transparent 100%);
        }

        /* Math: slightly larger than body text; wide display equations scroll instead of overflowing. */
        .katex { font-size: 1.08em; }
        .katex-display { margin: .7em 0; padding: .2em 0; overflow-x: auto; overflow-y: hidden; }
        .katex-display > .katex { white-space: nowrap; }
        @media (max-width: 480px) {
            .katex-display > .katex { font-size: 1em; }
        }

        /* Engine text (question, options, hints, explanation). */
        .ganeq-rich { overflow-wrap: break-word; }
        .ganeq-rich strong { font-weight: 700; color: #0f172a; }
        .ganeq-rich .ganeq-gap { display: block; height: .55em; }
        .ganeq-inline-code {
            font-family: ui-monospace, "SFMono-Regular", Menlo, Consolas, monospace; font-size: .88em;
            background: #E0F2FE; color: #0C4A6E; padding: .1em .4em; border-radius: .4em; white-space: nowrap;
        }
        .ganeq-code {
            font-family: ui-monospace, "SFMono-Regular", Menlo, Consolas, monospace; font-size: .86rem; line-height: 1.65;
            background: #F8FAFC; color: #1E293B; border: 1px solid #E0F2FE; border-radius: .9rem;
            padding: .85rem 1rem; margin: .75rem 0; overflow-x: auto; tab-size: 4;
        }

        /* The hint drawer is a bottom sheet on phones (hidden until Alpine is ready)
           and a docked side panel on desktop (visible immediately, no layout jump). */
        [data-hint-drawer][x-cloak] { display: none !important; }
        @media (min-width: 1024px) {
            [data-hint-drawer][x-cloak] { display: block !important; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation-duration: .01ms !important; transition-duration: .01ms !important; }
        }
    </style>
</head>
<body class="min-h-screen bg-sky-50/70 font-sans text-slate-800 antialiased">
    <div class="ganeq-grid" aria-hidden="true"></div>

    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-[70] focus:rounded-xl focus:bg-sky-600 focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white">Langsung ke konten</a>

    {{-- ============================ Navbar ============================ --}}
    <header class="sticky top-0 z-40 border-b border-sky-100 bg-white/85 backdrop-blur-md">
        <div class="mx-auto flex h-14 max-w-6xl items-center justify-between gap-2 px-4">
           <a href="{{ route('quiz.index') }}" class="flex items-center gap-2 rounded-xl focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-400" aria-label="GaneQ, kembali ke dashboard">
                <img src="{{ asset('images/logo.jpeg') }}" alt="Logo GaneQ" class="h-10 w-auto rounded-lg object-contain">
            </a>

            <div class="flex items-center gap-1.5 sm:gap-2">
                {{-- "SymPy Deterministic Engine" status: a live probe of python/engine.py, not a decoration --}}
                @php
                    $dot = ['ready' => 'bg-emerald-500', 'degraded' => 'bg-amber-500', 'down' => 'bg-rose-500'][$engine['state']];
                    $halo = ['ready' => 'bg-emerald-400', 'degraded' => 'bg-amber-400', 'down' => 'bg-rose-400'][$engine['state']];
                @endphp
                <div class="relative" x-data="{ open: false }" @keydown.escape.window="open = false">
                    <button type="button" @click="open = !open" :aria-expanded="open" aria-controls="engine-panel"
                            class="flex cursor-pointer items-center gap-1.5 rounded-full border border-sky-100 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-slate-600 transition hover:border-sky-300 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-400">
                        <span class="relative flex size-2">
                            @if ($engine['state'] === 'ready')
                                <span class="absolute inline-flex size-full animate-ping rounded-full {{ $halo }} opacity-60"></span>
                            @endif
                            <span class="relative inline-flex size-2 rounded-full {{ $dot }}"></span>
                        </span>
                        <span class="sm:hidden">SymPy Engine</span>
                        <span class="hidden sm:inline">SymPy Deterministic Engine</span>
                    </button>

                    <div id="engine-panel" x-cloak x-show="open" x-transition.opacity.duration.150ms @click.outside="open = false"
                         class="absolute right-0 top-full mt-2 w-72 rounded-2xl border border-sky-100 bg-white p-4 text-xs text-slate-600 shadow-lg shadow-sky-900/10">
                        <p class="text-sm font-bold text-slate-800">
                            @if ($engine['state'] === 'ready') Engine aktif
                            @elseif ($engine['state'] === 'degraded') Engine jalan, verifikator belum siap
                            @else Engine belum bisa dijalankan
                            @endif
                        </p>
                        <dl class="mt-3 space-y-2">
                            <div class="flex items-center justify-between gap-3">
                                <dt>Verifikator</dt>
                                <dd class="font-semibold {{ $engine['sympy'] ? 'text-emerald-700' : 'text-amber-700' }}">{{ $engine['state'] === 'down' ? 'belum terdeteksi' : ($engine['sympy'] ? 'SymPy '.$engine['sympy'] : 'SymPy belum terpasang') }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <dt>Generator soal</dt>
                                <dd class="font-semibold {{ $engine['gemini_ready'] ? 'text-emerald-700' : 'text-sky-700' }}">{{ $engine['state'] === 'down' ? 'belum terdeteksi' : ($engine['gemini_ready'] ? 'Gemini 2.5 Flash' : 'Bank terkurasi ('.count($engine['bank']).' soal)') }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <dt>Python</dt>
                                <dd class="font-semibold text-slate-700">{{ $engine['python_version'] ?? 'tidak ditemukan' }}</dd>
                            </div>
                        </dl>
                        <p class="mt-3 border-t border-sky-50 pt-3 leading-relaxed">
                            @if ($engine['state'] === 'down')
                                Pasang Python 3.10+ lalu jalankan <code class="ganeq-inline-code">pip install google-genai sympy</code>.
                            @elseif ($engine['state'] === 'degraded')
                                Jalankan <code class="ganeq-inline-code">pip install sympy</code> supaya kunci jawaban bisa diverifikasi.
                            @elseif (! $engine['gemini_ready'])
                                Kunci tiap soal dihitung ulang SymPy sebelum tampil. {{ $engine['api_key'] ? 'Pasang paket google-genai' : 'Isi GEMINI_API_KEY di .env' }} untuk soal baru tanpa batas.
                            @else
                                Setiap soal dari Gemini dihitung ulang SymPy. Yang tidak lolos, tidak pernah tampil.
                            @endif
                        </p>
                    </div>
                </div>

                {{-- Student pill: faculty + NIM, or guest mode --}}
                @if ($me['guest'])
                    <a href="{{ route('quiz.index') }}#profil" class="rounded-full bg-sky-100 px-2.5 py-1.5 text-[11px] font-semibold text-sky-700 transition hover:bg-sky-200">Mode Tamu</a>
                @else
                    <a href="{{ route('quiz.index') }}#profil" title="{{ $me['name'] }}" class="no-math flex items-center gap-1.5 rounded-full bg-sky-100 py-1 pl-1 pr-2.5 text-[11px] font-semibold text-sky-700 transition hover:bg-sky-200">
                        <span class="rounded-full bg-sky-600 px-1.5 py-0.5 text-[10px] font-bold text-white">{{ $me['faculty'] }}</span>
                        <span class="tabular-nums">{{ $me['nim'] }}</span>
                    </a>
                @endif
            </div>
        </div>
    </header>

    {{-- ============================ Content ============================ --}}
    <main id="konten" class="mx-auto max-w-6xl overflow-x-clip px-4 py-5 sm:py-7">
        @foreach ([
            'status' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
            'info' => 'border-sky-200 bg-sky-50 text-sky-800',
            'error' => 'border-rose-200 bg-rose-50 text-rose-800',
        ] as $flash => $tone)
            @if (session($flash))
                <div x-data="{ show: true }" x-show="show" x-transition.opacity role="status"
                     class="no-math mb-4 flex items-start gap-3 rounded-2xl border px-4 py-3 text-sm font-medium {{ $tone }}">
                    <p class="flex-1">{{ session($flash) }}</p>
                    <button type="button" @click="show = false" class="-mr-1 cursor-pointer rounded-lg px-1.5 text-lg leading-none opacity-60 hover:opacity-100" aria-label="Tutup pesan">&times;</button>
                </div>
            @endif
        @endforeach

        {{-- Launcher validation (only reachable with a tampered form, but it should still say why) --}}
        @if ($errors->hasAny(['course', 'difficulty', 'topic']))
            <div role="alert" class="no-math mb-4 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">
                {{ $errors->first('course') ?: ($errors->first('difficulty') ?: $errors->first('topic')) }}
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="mx-auto max-w-6xl px-4 pb-36 pt-2 text-center text-xs text-slate-400 lg:pb-8">
        GaneQ · prototipe latihan adaptif untuk mahasiswa ITB. Bukan layanan resmi ITB.
    </footer>

    {{-- ============ Loading overlay while python/engine.py works ============ --}}
    <div x-data x-cloak x-show="$store.loader.on" x-transition.opacity role="status" aria-live="polite"
         class="fixed inset-0 z-[60] grid place-items-center bg-sky-50/90 px-6">
        <div class="w-full max-w-sm rounded-3xl border border-sky-100 bg-white p-7 text-center shadow-xl shadow-sky-900/10">
            <div class="mx-auto size-12 animate-spin rounded-full border-4 border-sky-100 border-t-sky-600"></div>
            <p class="mt-5 text-base font-bold text-slate-800" x-text="$store.loader.message"></p>
            <p class="mt-1.5 text-xs leading-relaxed text-slate-500">Setiap kunci jawaban dihitung ulang SymPy sebelum soal tampil.</p>
        </div>
    </div>

    <script>
        // KaTeX auto-render for $$...$$, $...$, \(...\) and \[...\]. Elements with .no-math are skipped.
        window.ganeqRenderMath = function (root) {
            if (!window.renderMathInElement) { return; }
            window.renderMathInElement(root || document.body, {
                delimiters: [
                    { left: '$$', right: '$$', display: true },
                    { left: '\\[', right: '\\]', display: true },
                    { left: '\\(', right: '\\)', display: false },
                    { left: '$', right: '$', display: false },
                ],
                ignoredClasses: ['no-math'],
                throwOnError: false,
                strict: 'ignore',
            });
        };
        document.addEventListener('DOMContentLoaded', function () { window.ganeqRenderMath(); });

        // Global loader: any <form data-engine-form> shows the overlay while the engine runs.
        document.addEventListener('alpine:init', function () {
            Alpine.store('loader', {
                on: false,
                message: '',
                timer: null,
                lines: [
                    'Meracik soal ala ujian TPB...',
                    'SymPy lagi ngecek kunci jawabannya...',
                    'Menyusun hint bertingkat...',
                    'Hampir siap. Tarik napas dulu...',
                ],
                show() {
                    let i = 0;
                    this.message = this.lines[0];
                    this.on = true;
                    clearInterval(this.timer);
                    this.timer = setInterval(() => { i = (i + 1) % this.lines.length; this.message = this.lines[i]; }, 2400);
                },
                hide() { this.on = false; clearInterval(this.timer); },
            });
        });
        document.addEventListener('submit', function (event) {
            if (event.target instanceof HTMLFormElement && event.target.hasAttribute('data-engine-form') && window.Alpine) {
                Alpine.store('loader').show();
            }
        });
        // Coming back with the browser's Back button must not leave the overlay on.
        window.addEventListener('pageshow', function (event) {
            if (event.persisted && window.Alpine) { Alpine.store('loader').hide(); }
        });
    </script>

    @stack('scripts')
</body>
</html>
