# Maths 10 — practice app for CBSE Class 10

Students photograph their handwritten answers. AI marks them step by step. You review and correct the marks.

## Install on cPanel (about 15 minutes)

1. **Database:** cPanel → MySQL® Databases → create a database and a user, and add the user to the database with ALL PRIVILEGES. Note the names and password.
2. **Upload:** cPanel → File Manager → open your home folder (the one that contains `public_html`) → Upload `cbse-maths.zip` → right-click → Extract. You should now see `app`, `uploads`, `vendor` next to `public_html`.
   - If the site should live at the main domain, the files in the zip's `public_html` go into your `public_html`. Extracting in the home folder does this.
3. **Install:** visit `https://your-site/install.php`. All checks must say OK. Enter the database details, your time zone (India `+05:30`), and choose your tutor username and password.
4. **AI key:** log in → Settings → choose a provider, paste its API key → Save → **Test connection**.
   - Claude: create a key at console.anthropic.com. Default model `claude-opus-5-5`.
   - OpenAI / Gemini: create a key in their console and enter a model that accepts images.
   - DeepSeek: create a key at platform.deepseek.com and use the model `deepseek-flash` (DeepSeek's other models can't read photos).
5. **Students:** Students → add each student with a username and password, and share them privately.
6. **Questions:** Questions → pick a topic → add questions with a worked solution and marking steps (`1 | Factorise` per line). Or use "AI: suggest" and approve the drafts you like.

## Backups
Settings → Download backup gives you one zip with the database and all photos. Keep it private (it contains your API keys). Check with your host that daily backups are on as well.

## Costs
Each marking is one AI request. The dashboard shows how many each model did this month. Lower "Answers per student per day" in Settings to cap spend.
Marking uses the provider's API and is billed by them per request.

## Updating
Upload the new zip and extract it over the old files. `app/config.php` and `uploads/` are kept.
