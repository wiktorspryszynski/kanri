# Kinri front-end: design → build → review

Copy this prompt into **Cursor Agent**. Attach the files under [Context](#context) with `@`.

Work in **three phases** using the project subagents **designer**, then **front-developer**, then **code-reviewer**. Do not skip phases. After each phase, pause with a short summary before starting the next unless you say to continue in one run.

## Project constraints (non-negotiable)

- Symfony 7 + Twig only for HTML — no React/Vue, no npm build, no Tailwind.
- **Bootstrap 5.3 via CDN** in `base.html.twig` (CSS + bundle JS for dismissible alerts if needed).
- Keep **AssetMapper + Stimulus** (`importmap('app')`, `csrf-protection` on login) — do not break login CSRF.
- **No PHP/controller/entity changes** unless the reviewer flags a real blocker; Twig + `assets/styles/app.css` only.
- Learning mode: explain **why** for non-obvious Twig/Bootstrap choices in brief notes, not essays.
- Prefer **small, reviewable diffs** — implement in this order: `base.html.twig` → login → task list → task detail → task form → delete confirm.

## Screens in scope

| Screen | Template | Goal |
|--------|----------|------|
| App shell | `base.html.twig` | Nav, container, flash alerts, Bootstrap CDN |
| Login | `security/login.html.twig` | Clear form, error state, dev hint optional |
| My tasks | `task/index.html.twig` | Scannable list, done vs open, empty state, "New task" CTA |
| Task detail | `task/details.html.twig` | Read-only info, Edit / Delete / Back hierarchy |
| New/Edit task | `task/form.html.twig` | Symfony `form_row` with Bootstrap styling |
| Delete confirm | `task/task_delete_confirmation.html.twig` | Destructive action obvious; keep POST + CSRF hidden field |

Dev login for manual check: `alice@example.com` / `dev`.

---

## Context

Attach with `@`:

```
.cursor/rules/kinri.mdc
templates/base.html.twig
templates/security/login.html.twig
templates/task/index.html.twig
templates/task/details.html.twig
templates/task/form.html.twig
templates/task/task_delete_confirmation.html.twig
assets/app.js
assets/controllers/csrf_protection_controller.js
```

---

## Phase 1 — Designer subagent

**Use the `designer` subagent.**

Produce a **single design spec** for the whole app (not code yet):

1. **Brand feel** — minimal task app: name "Kinri" in nav, neutral palette, one accent for primary actions.
2. **App shell** — navbar pattern (Bootstrap `navbar`), main `container`, flash messages as `alert alert-*` with `role="alert"`.
3. **Per-screen wireframes** (words or ASCII): layout, heading, primary/secondary buttons, empty states.
4. **Bootstrap components** per screen (e.g. `list-group`, `card`, `form-floating`, `btn-outline-danger` for delete).
5. **Accessibility** — labels, focus, heading order, done tasks not color-only (e.g. `<s>` + badge/text).
6. **Copy** — button labels, empty state, delete confirmation wording.
7. **Handoff** — bullet list for front-developer: which Twig blocks to touch and which Bootstrap classes to apply where.

Output as structured markdown to approve before implementation.

---

## Phase 2 — Front-developer subagent

**Use the `front-developer` subagent** after approving Phase 1 (or continue if running one-shot).

Implement the approved spec:

1. Wire **Bootstrap 5 CDN** in `base.html.twig` (`stylesheets` / `javascripts` blocks).
2. Update all six templates above; minimal custom CSS in `assets/styles/app.css` only if Bootstrap utilities are not enough.
3. Style Symfony forms via Twig (`form_theme` or `form_row` attributes) — stay compatible with existing `TaskType` fields: title, done, assignee.
4. Preserve all existing `path()` routes, form actions, CSRF tokens, and `data-controller="csrf-protection"` on login.
5. Show **file-by-file** what changed and one sentence per file on why.

Do not run wide refactors outside `templates/**`, `assets/**`, and `assets/styles/app.css`.

---

## Phase 3 — Code-reviewer subagent

**Use the `code-reviewer` subagent** after implementation.

1. Run `git diff` on all changed files.
2. Review for: broken CSRF/login, removed Stimulus hooks, XSS-safe Twig output, semantic HTML, accessibility gaps, accidental PHP changes.
3. Use the reviewer's output format: Summary → Critical → Warnings → Suggestions → optional Learning note.
4. If Critical/Warnings exist, **fix them** with the front-developer agent in a short follow-up pass, then re-review only the fix diff.

---

## Done when

- [ ] All six screens look coherent in Bootstrap at `http://127.0.0.1:8000` (login → tasks → CRUD flow).
- [ ] Flashes visible; delete confirm clearly destructive.
- [ ] Code review has no Critical items; Warnings addressed or explained.
- [ ] Tick **Bootstrap CDN** in `.cursor/rules/kinri.mdc` Polish section if `base.html.twig` includes the CDN.

**Start with Phase 1 (designer) now.**

---

## Variants

**One-shot** — prepend:

```text
Run all three phases in one session without waiting for my approval between design and build.
```

**Build + review only** (design already decided):

```text
Use front-developer then code-reviewer: add Bootstrap 5 CDN to base.html.twig and style all templates in templates/** per .cursor/rules/kinri.mdc. No PHP changes. Then review with git diff.
```
