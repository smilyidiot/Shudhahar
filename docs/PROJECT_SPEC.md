# ShudhAhar — Project Specification & Development Reference

*"Shudh ahar" = pure food (Marathi/Hindi), with a deliberate echo of "sudhaar" (reform/improvement). Inspired by Maharashtra-style strict civic enforcement (Tukaram Munde-style accountability); built in Mumbai.*

This is the detailed, living reference for building ShudhAhar — keep it updated as decisions change during development. The one-pager (`ShudhAhar — One-Pager.docx`) is the simplified version for non-technical stakeholders; this file is for the build.

---

## 1. Problem & Vision

A diner has no way to verify a restaurant's food-safety claims (clean kitchen, genuine FSSAI license, authentic ingredients), and government inspection records aren't public. ShudhAhar makes restaurant compliance verifiable and transparent: owners submit proof, officers verify it with a signed audit trail, and the public sees the verified result before deciding where to eat.

**Long-term goal:** pitch to FSSAI / local government as an official or semi-official verification layer. This means credibility, auditability, and anti-fraud design matter in the data model from day one, not as a later retrofit.

**Current phase:** MVP — core 3-role workflow only. Everything else in this document's backlog (§7) is intentionally deferred, not dropped.

---

## 2. Roles & Permissions (detailed)

### Restaurant Owner
- Register business profile: name, address, geolocation, FSSAI license number, cuisine/category
- Upload documents per category (not one pile of files — see §4 `documents.category`):
  cleanliness of premises, kitchen hygiene, food authenticity/sourcing proof, pest control certificate,
  staff health/medical fitness, water source/quality certificate, fire safety NOC, waste disposal proof
- View per-document status + officer notes
- Resubmit rejected documents (creates a new document version, keeps history — see §3)
- View and respond to public complaints on their own restaurant
- Cannot: see other restaurants' documents, see audit logs, self-approve

### Food Inspection Officer
- Jurisdiction-scoped queue (by pincode/region) of restaurants/documents pending review
- Approve / reject each document individually; rejection requires a note (enforced at the application layer, not just UI)
- Approve or reject the restaurant overall once required documents are reviewed
- Assign a compliance rating on approval
- View and resolve complaints routed to their jurisdiction
- Every action is logged to `audit_logs` (actor, action, entity, timestamp) — **non-negotiable even in MVP**; this is the accountability story for a future government pitch
- Cannot: review restaurants outside their jurisdiction (enforce via policy/middleware, not just UI hiding)

### Public (no account — anonymous guest, as of 2026-12-05)
- Browse/search restaurants (location, name, cuisine), reachable directly via a QR code printed at the premises
- View a restaurant's public profile: verified badge, rating, which document categories are verified + their validity (valid/expiring/expired), last verification date
- View the daily hygiene activity log and its timestamped photos (see §4's `hygiene_activity_logs`/`hygiene_activity_photos` — distinct from compliance documents, and deliberately public-facing)
- File a hygiene concern, with no account needed
- Cannot: see raw uploaded compliance documents/files (only officer-attested status + validity) — avoids leaking an owner's private certificates. This does **not** apply to hygiene activity photos, which are a different, intentionally public evidence type.

There is no longer a separate "Public User" account/role — self-registration is owner-only. A logged-out visitor already had every capability above; keeping a "public" account type implied an account was the way in, which was backwards from the goal of zero-login access. See §11 Change Log (2026-12-05).

### Admin (not MVP, but reserve the role now so `users.role` enum doesn't need a migration later)
- Manage officer jurisdictions, cross-officer analytics — build later (§7)

---

## 3. Core Workflow — States & Transitions

**Restaurant status** (`restaurants.status`):
```
DRAFT -> PENDING_REVIEW -> VERIFIED
                        -> REJECTED -> (owner resubmits) -> PENDING_REVIEW
```

**Document status** (`documents.status`), per document, independent of the others:
```
PENDING -> APPROVED
        -> REJECTED -> (owner resubmits, new row, old kept for history) -> PENDING
```

**Overall approval rule (open decision, flag for team):** does `restaurants.status` flip to `VERIFIED` only when *all* required document categories are `APPROVED`, or a minimum required subset? Recommend: all required categories for MVP (simpler rule, stronger credibility claim); revisit if it's too strict in practice.

**Complaint status** (`complaints.status`):
```
OPEN -> INVESTIGATING -> RESOLVED
```

---

## 4. Data Model (schema-level detail)

```
users
  id, name, email, password_hash, role enum(OWNER, OFFICER, ADMIN),
  jurisdiction (nullable, pincode/region — officers only), created_at, updated_at
  -- PUBLIC removed 2026-12-05: a guest already had every public capability with
  -- no account at all, so a "public" account type only undercut the no-login goal

restaurants
  id, owner_id (FK users), public_token (ULID, unique, indexed — opaque, stable
    public route key for the QR-code URL; not the sequentially-guessable id),
  name, address, lat, lng, fssai_license_no,
  category/cuisine, status enum(DRAFT, PENDING_REVIEW, VERIFIED, REJECTED),
  assigned_officer_id (FK users, nullable), rating (nullable, int),
  created_at, updated_at

documents
  id, restaurant_id (FK restaurants), category enum(CLEANLINESS, KITCHEN_HYGIENE,
    FOOD_AUTHENTICITY, PEST_CONTROL, STAFF_HEALTH, WATER_QUALITY, FIRE_SAFETY, WASTE_DISPOSAL),
  file_path, status enum(PENDING, APPROVED, REJECTED),
  reviewed_by (FK users, nullable), reviewed_at (nullable), notes (text, nullable),
  expiry_date (nullable, date — e.g. a certificate's validity date; drives the "expired" flag in §5/§10),
  created_at, updated_at
  -- resubmission = new row, same restaurant_id + category; keep old rows for audit history

hygiene_activity_logs
  id, restaurant_id (FK restaurants), activity_type (string — App\Enums\HygieneActivityType,
    a fixed, non-owner-editable list, not a separate lookup table), performed_by (FK users),
  performed_at (datetime), notes (text, nullable), created_at, updated_at
  -- one row per type per day enforced in app code, not a DB constraint

hygiene_activity_photos
  id, hygiene_activity_log_id (FK hygiene_activity_logs), file_path,
  taken_at (datetime, read from the file's own EXIF), latitude, longitude (decimal),
  created_at, updated_at
  -- a photo is rejected at upload (PhotoHasGpsAndTimestamp) unless it carries both GPS and a
  -- timestamp in its own EXIF data; these columns are read back from the file, not user input

complaints
  id, restaurant_id (FK restaurants), user_id (FK users), text,
  status enum(OPEN, INVESTIGATING, RESOLVED),
  assigned_officer_id (FK users, nullable), resolution_notes (nullable),
  created_at, updated_at

audit_logs
  id, actor_id (FK users), action (string), entity_type (string), entity_id,
  metadata (json, nullable), created_at
  -- append-only; never updated or deleted, even by admins, in application logic
```

**Indexes to add from the first migration** (not an afterthought): `restaurants.status`, a jurisdiction/pincode column used for officer queue filtering, `documents.status`, `complaints.status`.

---

## 5. MVP Scope — User Stories

**Owner**
- As an owner, I can register my restaurant with its FSSAI license number and address.
- As an owner, I can upload a document for each required category.
- As an owner, I can see each document's status and the officer's note if rejected.
- As an owner, I can resubmit a rejected document.
- As an owner, I can see and reply to complaints on my restaurant.

**Officer**
- As an officer, I only see restaurants/documents in my own jurisdiction.
- As an officer, I can approve or reject a document; rejecting requires a note.
- As an officer, I can approve or reject the restaurant overall once required documents are reviewed, and assign a rating on approval.
- As an officer, I can see complaints routed to my jurisdiction and mark them resolved.
- As an officer, I can see whether an approved document has passed its expiry date (flagged, not auto-hidden).
- Every approve/reject action is recorded in `audit_logs` automatically — not an optional step.

**Public**
- As a public user, I can search restaurants by name/location/cuisine.
- As a public user, I can view a restaurant's verified status, rating, and which categories are verified.
- As a public user, I can file a complaint.
- As a public user, I cannot see raw uploaded files.

---

## 6. Tech Stack & Architecture

**Stack:** PHP, via **Laravel + Livewire + Tailwind CSS**.

- **Laravel**: routing, Eloquent ORM/migrations (maps directly to §4's schema), auth scaffolding (Breeze), file storage abstraction (local in dev, S3-compatible in production), queued jobs for notifications
- **Role/permission handling**: `spatie/laravel-permission` package rather than hand-rolled role checks
- **Livewire**: reactive UI (live search, instant approve/reject, officer queue updates) without a separate JS build or REST API layer just for the frontend
- **Tailwind CSS**: consistent design system, fast to build a polished UI
- **Image handling**: `intervention/image` for resizing/compressing uploaded photos on the way in

**Performance checklist (build in from the start):**
- OPcache enabled in production; `artisan config:cache` / `route:cache`
- Redis for cache, sessions, and queues
- Indexes per §4
- Eager-load Eloquent relationships (avoid N+1 on restaurant listing pages)
- Paginate every list (never render an unbounded restaurant/document list)
- CDN for static assets and uploaded images in production

**Deployment requirements to confirm with ops/senior's servers:** PHP 8.1+, Composer available, web server document root pointed at Laravel's `public/` folder.

**Alternative considered:** Laravel + Inertia.js + Vue/React for a truer SPA feel — more capable UI, more complexity (separate JS frontend to maintain). Can migrate to this later without rewriting the backend if Livewire's reactivity turns out to be limiting (e.g., a highly interactive map-based explorer).

**Suggested build order (phases):**
1. Auth + roles scaffold (Breeze + spatie/laravel-permission), base Tailwind/Livewire layout
2. Owner side: restaurant registration, document upload per category
3. Officer side: jurisdiction-scoped queue, approve/reject, audit logging
4. Public side: search, restaurant profile, complaints
5. Polish: caching, image optimization, pagination, basic notifications

---

## 7. Full Feature Backlog (post-MVP — tracked, not dropped)

**Trust & anti-fraud** (high priority post-MVP — the credibility story for a government pitch)
- Geo-tagged + timestamped inspection photos
- Random/surprise inspection scheduling
- Officer accountability tooling (spot-check audits, flag unusual approval-rate patterns)
- "Verified visit" proof for public reviews (e.g. bill/receipt upload)
- FSSAI license validation against the real government database, if/when available
- Optional immutable/append-only audit ledger (credibility talking point for a govt pitch)

**Workflow depth**
- In-person inspection scheduling + officer calendar
- Appeal process (owner escalates a rejection to a senior officer)
- Complaint auto-escalation after N days unresolved
- Document/license renewal + expiry reminders
- Super Admin / Regional Head role: manage jurisdictions, cross-officer analytics

**Public-facing**
- ~~QR code per verified restaurant (printed at premises, links to live profile)~~ — **built 2026-12-05**, owner-downloadable SVG from the restaurant dashboard (see §11)
- Hygiene star-rating badge system
- Follow a restaurant / notification on rating change
- Public health alert broadcast (outbreak linked to a restaurant)
- Multi-language support

**UI/performance-driven**
- Auto-generated digital verification certificate (PDF + embedded QR)
- Real-time status updates (Laravel Echo/websockets)
- Fast, typo-tolerant search (MySQL full-text → Meilisearch/Algolia if volume grows)
- Map-based "verified restaurants near me" discovery
- SEO-friendly public restaurant pages
- In-app owner↔officer messaging on a specific document
- Exportable reports (PDF/Excel) for admins/officers
- Rate-limiting/anti-spam on public complaints
- Aadhaar-based e-KYC for owner identity verification

**Ops & scale**
- Officer field app, offline-first capture
- AI-assisted document pre-screening (flag blurry/duplicate/fake uploads before an officer sees them)
- SMS notifications
- Regulator-facing analytics dashboard (region-wise compliance heatmaps, officer performance)
- Data privacy hardening (encrypted document storage, DPDP Act alignment)
- Monetization path (subscription for owners, or government partnership funding)
- Integration with food delivery platforms (Zomato/Swiggy-style) to surface the badge

---

## 8. Open Decisions (resolve before/while building, not blocking the start)

1. Jurisdiction assignment for officers: manual (admin assigns) vs. automatic (by pincode)?
2. "Approved overall" rule: all document categories required, or a minimum subset? (recommendation in §3)
3. Where does the FSSAI license number get validated, if at all, for MVP — manual officer check only, or any automated format check?

---

## 10. Senior Sign-off: Scope Commitments, Acceptance Criteria & Timeline (2026-12-01)

Responding to senior feedback on the one-pager. The simplified version of this section lives in the ShudhAhar doc (scope/acceptance table + roadmap diagram); this is the engineering-level detail behind each commitment.

### 10.1 UI/UX
- Mobile-first Tailwind layout (test at 375px before desktop), built around Livewire components so officer/owner/public views share a consistent design language
- **Acceptance:** every MVP screen usable on a 375px viewport with no horizontal scroll; manual pass on the 3 core flows (owner upload, officer review, public search) on an actual phone before each milestone demo

### 10.2 Security
- `spatie/laravel-permission` for role-based access, enforced in policies/middleware (never just hidden in the UI)
- Uploaded files: validated by MIME type + size limit, stored outside the public web root, served via a signed/controlled route rather than a direct public URL
- Passwords hashed via Laravel's default (bcrypt/argon2); HTTPS enforced in production; Laravel's built-in CSRF + XSS escaping relied on by default (no raw `{!! !!}` output of user input)
- **Acceptance:** an automated test suite asserts an officer cannot query another jurisdiction's restaurants, and a public user cannot hit a raw document file URL directly; both fail closed (403), not silently empty

### 10.3 Accountability
- `audit_logs` write on every approve/reject/resubmit/complaint-status-change — triggered by a model observer or service layer, not left to individual controllers to remember
- `documents.expiry_date` (added to schema, §4) flagged in the officer queue when passed; rejection requires a non-empty `notes` field, enforced by validation, not just a UI hint
- **Acceptance:** for any restaurant, a full timeline of status changes (who, what, when) can be generated with zero gaps; a rejection record with an empty reason is impossible to create

### 10.4 Architecture
- Layered structure: controllers stay thin, business rules live in service classes, Eloquent models stay close to the schema in §4
- Shared Livewire/Blade components for repeated UI (status badges, document category cards, officer queue rows) rather than copy-pasted markup
- **Acceptance:** adding a new document category or jurisdiction is a data/config change (enum + seed), not a new code path

### 10.5 Quality
- Pest or PHPUnit test suite covering: auth + role boundaries, document upload/approve/reject, restaurant status transitions, search, complaint lifecycle
- Documented edge cases to explicitly test: duplicate FSSAI license numbers, a rejected document resubmitted repeatedly, two officers acting on the same restaurant concurrently, an expired-but-still-approved document
- Laravel's exception handler configured for friendly error pages (no raw stack traces in production)
- **Acceptance:** the test suite passes in CI before each milestone is marked done; each edge case above has at least one test

### 10.6 Deployment
- Target: the senior's existing PHP hosting — requirements to confirm ahead of Milestone 5 (Go live): PHP 8.1+, Composer available, document root pointable at Laravel's `public/` folder
- `.env`-based config per environment; a documented deploy checklist (migrate, cache clear/rebuild, queue restart)
- **Acceptance:** the live site is reachable over HTTPS and the 3 core flows work end-to-end on the actual hosting, not just locally

### 10.7 Handover
- GitHub repository (full commit history, not a single squashed dump)
- Schema: an ERD generated from the migrations (matches §4) plus the migrations themselves
- Technical documentation: this file, kept current, plus a short README (setup, running locally, running tests)
- Deployment instructions: the checklist from §10.6, written so another developer can follow it without asking questions
- **Acceptance:** a developer unfamiliar with the project could clone the repo and get it running locally using only the README

### 10.8 Delivery milestones & timeline

Five phases, ~10 weeks total (estimate assumes timely hosting access and prompt review turnaround). Each phase ends in a working, demoable milestone — nothing is "done" only in code with nothing to show.

| Phase | Weeks | Delivers | Milestone demo |
| --- | --- | --- | --- |
| 1. Foundation | 1-2 | Auth, roles (`spatie/laravel-permission`), base Tailwind/Livewire layout, owner registration | Can register as an owner and log in with the right role |
| 2. Core workflow | 3-5 | Document upload per category, officer jurisdiction queue, approve/reject with notes, `audit_logs` wired in | An officer can review and approve/reject a real submitted document, logged |
| 3. Public launch | 6 | Search, public restaurant profile, complaint submission | A public user can find a verified restaurant and file a complaint |
| 4. Hardening | 7-8 | Security test suite, edge-case tests, mobile-first UI pass, performance basics (caching, pagination, image optimization) | Test suite green; full flow demoed on a phone |
| 5. Go live | 9-10 | Deploy to the senior's hosting, GitHub handover, schema/docs/README finalized | Live URL reachable on the senior's infrastructure, repo handed over |

### 10.9 Approach note

This plan is built and will be executed with AI-assisted development tools (Claude Code) to move faster on scaffolding, tests, and documentation, while every architectural decision, security control, and acceptance criterion above is owned and reviewed, not auto-generated and left unchecked.

## 11. Change Log

- Initial spec drafted alongside the ShudhAhar one-pager, core 3-role MVP scope, PHP/Laravel stack decided.
- 2026-12-01: added §10 (senior sign-off: scope commitments, acceptance criteria, 5-phase/10-week timeline) and `documents.expiry_date` to the schema, in response to senior feedback on the one-pager.
- 2026-12-05: closing the gap to the senior's full requirement list (Public/Customer, Owner, Officer items), built as a 4-phase roadmap. **Phase 1 (this change) shipped:**
  - Removed the vestigial "public" account role — self-registration is owner-only now; a logged-out guest already had every capability a "public" account offered, so the role only undercut the no-login goal (see §2).
  - Public restaurant profile now shows each approved category's validity (valid/expiring soon/expired), not just approved/not — reuses `Document::expiry_status`, still never exposes the raw file.
  - QR codes: added `restaurants.public_token` (ULID) as the stable public route key, `simplesoftwareio/simple-qrcode` for generation, and an owner-side "Download QR Code" panel. Serves **SVG**, not PNG as originally sketched — PNG generation needs the Imagick extension, which isn't guaranteed to be present, and SVG is vector (prints crisp at any size, which matters for something laminated at the premises).
  - **Still ahead (Phases 3-4, not yet built):** officer-side inspections + violations tracking (`inspections`/`violations`), and anonymous hygiene-concern reporting (`hygiene_concerns`, deliberately no `user_id` — a deviation from this doc's original account-tied complaint design in §4, made consistent with the no-login direction).
- 2026-12-05: **Phase 2 shipped** — daily hygiene activity log with photo evidence (items 1.3/1.4/1.6/2.3/2.4 of the senior's list):
  - New `hygiene_activity_logs`/`hygiene_activity_photos` tables. Activity types are a fixed PHP enum (`App\Enums\HygieneActivityType`), not a seeded `hygiene_activity_types` table as originally sketched — simpler for a closed, non-owner-editable list, with no behavior difference.
  - Every uploaded photo must carry real EXIF GPS coordinates and a timestamp (`App\Rules\PhotoHasGpsAndTimestamp`, reading `exif_read_data()` via a newly-enabled `ext-exif`); a photo missing either is rejected with an explanatory error rather than silently accepted. Validated photos are served through a dedicated controller using the same verified-OR-officer-OR-owner visibility rule as the rest of the public-facing evidence (not the compliance-document policy, which stays private per §2).
  - Owner-side checklist UI at `/restaurant/activity-log` (one card per activity type, done/pending-today status, photo + optional notes); public profile shows the same checklist with "last performed" and thumbnails.
  - Demo data reduced from 10 seeded restaurants (across two seeder files, now consolidated into one) to 3 — Trishna Seafood House and Modakam (verified, to showcase the new public features) and Utsav Restaurant (kept pending-review so the officer-review flow stays demoable) — each with real, non-placeholder hygiene-log photos sourced from Pexels (free-use license) and stamped with genuine on-file EXIF data via a hand-rolled JPEG/EXIF writer (`App\Support\JpegExifWriter`), round-tripped through the same validation path a real upload takes.
