# CBSE Class 10 Maths Practice App — Design

Date: 2026-11-30
Status: Draft for review

## 1. Purpose

A website where CBSE Class 10 students practise maths chapter by chapter, upload a photo of their
handwritten answer, and get AI marking with CBSE-style step marks and feedback. One tutor (the owner)
sees how every student is performing and can correct the AI's marks.

**Users:** one tutor, up to ~50 students, all created by the tutor. No public sign-up.

## 2. Decisions

| Topic | Decision |
|---|---|
| Audience | Tutor's own students; tutor creates accounts |
| Content | NCERT-style questions with stored solutions, entered by the tutor. AI can suggest more; each needs tutor approval |
| Answer format | Photo of handwritten working (phone camera or file) |
| Platform | Phone-friendly website (no app store) |
| Stack | Plain PHP 8 + MySQL on the tutor's existing cPanel shared hosting. No framework, no build step |
| AI marking | Pluggable: Claude (Anthropic), OpenAI, Google Gemini, DeepSeek. Provider, model and key set in Settings |
| Maintenance | Tutor runs it without coding; install = upload zip + run installer once |

## 3. Screens

### Student
1. **Login**
2. **Chapters** — the 14 chapters, each with progress (attempted / total, average %)
3. **Sub-modules** of a chapter, with progress
4. **Questions** in a sub-module, with status: not tried / marked (score) / needs retry
5. **Question page** — question text, "Take photo / Upload" button, then the result: step-by-step marks,
   mistake explanation, hint, and "Try again". If the tutor overrode the marks, the tutor's marks and note are shown
6. **My history** — all submissions, newest first

### Tutor
1. **Dashboard** — active this week, inactive 7+ days, group average per chapter, AI spend this month
2. **Student page** — per-chapter and per-sub-module scores; weakest sub-modules highlighted (lowest average, min 2 attempts)
3. **Submission review** — photo beside AI result; change marks per step, add note; filter "not yet reviewed"
4. **Students** — add, reset password, deactivate
5. **Questions** — add/edit question, solution, step marks; "AI: suggest questions" for a sub-module, which
   creates drafts that stay hidden from students until approved
6. **Settings** — AI provider, model, API key per provider, "Test connection", daily submission limit per student,
   "Download backup" (SQL dump + uploads zip)

Not in v1: notifications/email, timed tests, parent logins, leaderboards, multiple tutors.

## 4. Data model (MySQL)

- **users** — id, name, username (unique), password_hash, role (`student`|`tutor`), active, created_at
- **chapters** — id, number, title
- **submodules** — id, chapter_id, title, sort_order
- **questions** — id, submodule_id, question_text, solution_text, steps (JSON: `[{"step": "...", "marks": 1}, ...]`),
  max_marks, source (`ncert`|`ai`|`tutor`), approved (bool), sort_order
- **submissions** — id, student_id, question_id, photo_path, status (`marking`|`marked`|`unreadable`|`failed`),
  ai_provider, ai_model, ai_result (JSON, §5), ai_score, tutor_score (nullable), tutor_steps (JSON, nullable),
  tutor_note, reviewed_at, created_at
- **settings** — key, value (provider, model per provider, API keys, daily limit)

**Score used everywhere:** `tutor_score` if set, else `ai_score`. Defined in one PHP function.

The installer seeds the 14 chapters and their sub-modules. It does not seed NCERT question text. The tutor
enters questions. A handful of original sample questions are included so the app can be tested on day one.

## 5. AI marking

### Flow
1. Browser resizes the photo (long edge ≤ 1600px, JPEG) before upload.
2. Server checks the daily limit, saves the photo outside the web root, creates a submission with status `marking`.
3. Server calls the configured provider with the question, solution, step list and photo. Student names are never sent.
4. The reply is parsed and validated against the schema below. Valid → `marked`. Model says photo unreadable → `unreadable`
   (student asked to retake, no marks). Error/timeout/invalid reply → `failed` with a retry button.

### Marking result (same for every provider)
```json
{
  "readable": true,
  "steps": [{"step": "Factorise the quadratic", "awarded": 1, "max": 1, "comment": "Correct"}],
  "total": 3,
  "max_total": 4,
  "mistake_type": "calculation | concept | formula | sign | incomplete | none",
  "weak_topic": "short phrase",
  "feedback": "2-4 sentences for the student",
  "hint": "one nudge, not the answer"
}
```
The server recomputes `total` from `steps` and caps each step at its `max`. The model's own total is not trusted.

### Providers
- One PHP file per provider (`ai/claude.php`, `ai/openai.php`, `ai/gemini.php`, `ai/deepseek.php`), each exposing
  `mark(array $question, string $photoPath, string $model, string $apiKey): array`.
- Claude uses Anthropic's official PHP SDK (bundled `vendor/` in the zip). OpenAI and Gemini use their HTTP APIs via cURL. DeepSeek reuses the OpenAI-compatible call (`ai_openai`) at `api.deepseek.com`; only its `deepseek-flash` model accepts images.
- Each asks for JSON-only output in its provider's structured-output mode where available.
- The prompt text is shared, in one place.
- The model is a free-text setting. Defaults: `claude-opus-5-5` for Claude; the tutor sets the OpenAI, Gemini and DeepSeek models (DeepSeek must be `deepseek-flash`).
- Every submission stores provider + model. The dashboard shows the override rate per model.
- `set_time_limit(120)` around the call. If the host enforces a lower limit, marking fails cleanly to `failed`.

### Cost guard
- Daily per-student submission limit (default 10).
- Dashboard shows submission count this month per provider/model.

## 6. Security and privacy
- `password_hash` / `password_verify`; session cookie HttpOnly + SameSite=Lax (+ Secure on HTTPS); session ID regenerated at login.
- PDO prepared statements only.
- CSRF token on every POST form.
- Photos stored outside `public_html`, served by `photo.php` after checking the viewer is the owner or the tutor.
  Upload accepts JPEG/PNG only, ≤ 5 MB, re-encoded server-side.
- API keys stored server-side only and never echoed back in full (Settings shows last 4 characters).
- Every page checks login and role; students can only read their own submissions.
- `install.php` refuses to run once a tutor account exists.

## 7. File layout
```
public_html/            # web root
  index.php             # router: ?page=...
  photo.php
  install.php
  assets/app.css, app.js  # app.js: photo resize + upload progress
app/                    # outside web root if host allows; else protected by .htaccess
  db.php auth.php csrf.php scores.php views/*.php
  ai/prompt.php ai/claude.php ai/openai.php ai/gemini.php ai/deepseek.php ai/mark.php
  schema.sql seed.sql
uploads/                # outside web root
vendor/                 # Anthropic PHP SDK
tests/check.php         # one runnable check script
```

## 8. Testing
- `tests/check.php` (plain PHP asserts, run from the command line): score precedence (tutor over AI), step capping and
  total recompute, chapter/sub-module averages, weakest sub-module selection, daily limit, marking JSON validation
  (rejects malformed replies).
- "Test connection" in Settings marks a bundled sample photo with the selected provider/model.
- Manual walkthrough of every screen on a local PHP server before delivery.

## 9. Deployment
1. Create MySQL database + user in cPanel.
2. Upload and extract the zip.
3. Visit `/install.php`: enter DB details, then tutor username/password. Tables and chapters are created.
4. Settings → paste API key(s) → Test connection.
5. Check the host takes daily backups. If not, use Settings → "Download backup" (SQL dump + uploads zip).

## 10. Later (not v1)
Parent view, notifications, timed tests, PWA install, multiple tutors.
