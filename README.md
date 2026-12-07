# LeadFlow: Freelance CRM with AI Follow-up Emails

A drag-and-drop sales pipeline for freelancers and small agencies, with **one-click AI follow-up emails** for every lead. PHP 8 JSON API + vanilla JavaScript front end, no framework or build step.

![Pipeline](screenshots/01-pipeline.png)

## Features

- **Kanban pipeline**: New → Contacted → Proposal → Won / Lost, drag cards between stages
- **Live KPIs**: open pipeline value, won revenue, win rate, total leads
- **AI follow-up drafts**: generates a stage-aware email for each lead (friendly or formal tone)
  - Works with any OpenAI-compatible API (OpenAI, OpenRouter, Groq, local Ollama)
  - Falls back to smart templates when no API key is set, so the demo always works
- **Activity log**: every stage change is recorded automatically
- **Clean REST API** with validation and proper HTTP status codes

| AI follow-up | Add lead |
|---|---|
| ![AI](screenshots/02-ai-followup.png) | ![Add](screenshots/03-add-lead.png) |

## Run it

```bash
git clone https://github.com/anu7478/leadflow.git
cd leadflow
php -S localhost:8081 -t public
```

Open http://localhost:8081. Demo leads are seeded on first run.

### Turn on real AI drafts (optional)

```bash
AI_API_KEY=your_key AI_MODEL=gpt-4o-mini php -S localhost:8081 -t public
# any OpenAI-compatible provider:
AI_BASE_URL=https://openrouter.ai/api/v1 AI_API_KEY=your_key AI_MODEL=meta-llama/llama-3.1-8b-instruct php -S localhost:8081 -t public
```

The key stays on the server; the browser never sees it.

## API

| Method | Endpoint | Body |
|---|---|---|
| GET | `api.php?r=leads` | — |
| POST | `api.php?r=leads` | `{name, company, email, source, need, value}` |
| PATCH | `api.php?r=leads&id=1` | `{stage}` |
| GET / POST | `api.php?r=notes&id=1` | `{body}` |
| POST | `api.php?r=draft&id=1` | `{tone: "friendly" \| "formal"}` |

## Tech stack

PHP 8.1+ · PDO / SQLite (MySQL-ready) · cURL · Vanilla JS (HTML5 drag & drop, `<dialog>`) · CSS Grid

## Want a CRM or AI feature in your product?

I build custom CRMs, admin dashboards and AI integrations in PHP / Laravel, and Flutter apps on top of them.
Let's talk on [LinkedIn](https://www.linkedin.com/in/annapurna-kumari-ba36a8297/).
