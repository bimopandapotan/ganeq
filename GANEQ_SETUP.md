# GaneQ: 5-minute local setup

GaneQ is seven files on top of a stock Laravel 11 app. Nothing else in the
Laravel skeleton is changed: no config edits, no `.env` edits, no Node build.

**Requirements:** PHP 8.2+ (with `pdo_sqlite`), Composer 2, Python 3.10+.

## 1. Create the Laravel 11 app

```bash
composer create-project laravel/laravel ganeq "^11.0"
```

```bash
cd ganeq
```

Laravel 11 defaults to SQLite. `create-project` already creates
`database/database.sqlite` and the sessions table, so there is no database to configure.

## 2. Add the seven GaneQ files

Unzip `ganeq-files.zip` over the project root (it overwrites `routes/web.php`):

```bash
unzip -o ../ganeq-files.zip
```

On Windows PowerShell:

```powershell
Expand-Archive -Force ..\ganeq-files.zip .
```

| File | Role |
| --- | --- |
| `python/engine.py` | Gemini structured output, SymPy verification loop, 8-question fallback bank |
| `database/migrations/2026_01_01_000001_create_quiz_attempts_table.php` | `quiz_attempts` table |
| `app/Http/Controllers/QuizController.php` | `index`, `saveProfile`, `generate`, `submit` |
| `routes/web.php` | the four routes |
| `resources/views/layouts/app.blade.php` | sky-blue layout, navbar, KaTeX, Alpine, Tailwind |
| `resources/views/quiz/index.blade.php` | dashboard |
| `resources/views/quiz/play.blade.php` | quiz arena, hint drawer, feedback |

## 3. Install the Python engine dependencies

```bash
pip install google-genai sympy
```

If pip answers `externally-managed-environment` (Homebrew Python, Ubuntu 23.04+),
use a virtual environment and tell GaneQ where it is:

```bash
python3 -m venv .venv && .venv/bin/pip install google-genai sympy && echo 'GANEQ_PYTHON=.venv/bin/python' >> .env
```

Windows equivalent: `py -m venv .venv`, then `.venv\Scripts\pip install google-genai sympy`,
then add `GANEQ_PYTHON=.venv\Scripts\python.exe` to `.env`.

Check the engine before starting the web app (use `python` instead of `python3` on Windows):

```bash
python3 python/engine.py --selftest
```

Expected last line: `Bank: 8/8 terverifikasi | Sandbox: 13/13 serangan diblokir`.

## 4. Create the table

```bash
php artisan migrate
```

## 5. Run

```bash
php artisan serve
```

Open <http://127.0.0.1:8000>. The app works immediately in bank mode: 8 curated
ITB TPB questions, each re-proved by SymPy every time it is served.

## 6. Optional: turn on Gemini

Add your key to `.env`. The dev server restarts itself when `.env` changes.

```bash
echo 'GEMINI_API_KEY=your-key-here' >> .env
```

The navbar indicator then shows "Gemini 2.5 Flash" as the generator. Every
generated question still has to pass the SymPy gates; if Gemini is unreachable,
rejects the key, or fails verification after 3 retries, the bank question is served instead.

## Optional settings (`.env`)

| Variable | Purpose |
| --- | --- |
| `GEMINI_API_KEY` | enables the Gemini generator (`GOOGLE_API_KEY` also works) |
| `GANEQ_PYTHON` | path to the Python binary, if it is not `python3` / `python` on PATH |
| `GANEQ_GEMINI_MODEL` | defaults to `gemini-2.5-flash` |
| `GANEQ_GEMINI_API_VERSION` | force an API version such as `v1beta` (the engine already retries on `v1beta` by itself if the SDK default rejects the request) |
| `GANEQ_THINKING_BUDGET` | thinking budget in tokens for the model, e.g. `0` for fastest replies |

## Using the engine on its own

```bash
python3 python/engine.py --course MA1101 --topic "Limit & Kekontinuan" --difficulty easy --pretty
```

```bash
python3 python/engine.py --health
```

Courses: `MA1101`, `FI1101`, `KI1101`, `KU1102`. Difficulty: `easy`, `medium`, `hard`.
stdout is always one JSON document; diagnostics go to stderr.

## Troubleshooting

- **Navbar dot is red, "Engine belum bisa dijalankan":** PHP cannot start Python. Set `GANEQ_PYTHON` in `.env`.
- **Navbar dot is amber:** Python runs but SymPy is missing. Repeat step 3.
- **Gemini key is set but questions still come from the bank:** open any question; the note under the title bar says why (rejected key, quota, or failed verification). `storage/logs/laravel.log` records every Gemini attempt that was turned down, with the reason.
- **Page looks unstyled:** Tailwind, Alpine and KaTeX load from `cdn.jsdelivr.net`, so the browser needs internet access.
