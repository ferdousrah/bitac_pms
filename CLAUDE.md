# BITAC PMS — Project Context for Claude

> **For Claude**: This file captures the architecture, conventions, and feature inventory. Read this first before making changes. Last major update: 2026-06-16 (Official letters, RFQ Letters module, email system, quotation VAT/Tax model).

---

## 🏭 What This Is

**BITAC PMS** = Production Management System for **Bangladesh Industrial Technical Assistance Centre (BITAC)** — an autonomous body under the Ministry of Industries, Government of Bangladesh.

BITAC is a real organization (since 1962) with 6 regional centres (Dhaka HQ, Chittagong, Chandpur, Khulna, Bogra, TTI). It does industrial training, import-substitute manufacturing, testing, and R&D for government and private sector clients (Railway, BPDB, BWDB, sugar mills, etc.).

This system manages the full workflow: **IED → PCD → Shops → QC → Delivery → Invoicing**.

## 🛠 Tech Stack

- **Backend**: Laravel 11, PHP 8.2+, MySQL
- **Frontend**: Inertia.js + React 18 + TypeScript + TailwindCSS
- **Animation**: Motion (formerly Framer Motion), Lucide React icons
- **AI**: Google Gemini 2.5 Flash (function calling, multimodal)
- **Real-time**: Polling-based (no WebSockets configured yet — `BROADCAST_CONNECTION=null`)
- **WebRTC**: For peer-to-peer voice calls in meetings (no server-side media)
- **Exports**: PhpOffice/PhpPresentation (PPTX), DomPDF, PhpSpreadsheet (Excel)
- **Permissions**: Spatie Permission package
- **Auth**: Laravel Breeze + separate `customer` guard for Customer Portal

## 📂 Project Structure Conventions

```
app/
├── Http/Controllers/
│   ├── Admin/              # Master data CRUD (customers, users, machines, etc.)
│   ├── Customer/           # Customer portal (dashboard, orders, invoices)
│   ├── Auth/               # Login/register (inc. CustomerLoginController)
│   └── [Resource]Controller — one per module (RfqController, QuotationController, etc.)
├── Models/                 # One per entity, singular names (Rfq, Quotation)
├── Services/
│   ├── AiAgent/            # GeminiChatService, ToolRegistry, ReportGenerator
│   ├── MeetingIntelligenceService.php
│   ├── PptxParser.php
│   ├── SettingService.php
│   └── RfqAutomationService.php
├── Http/Middleware/
│   ├── HandleInertiaRequests.php  # Shares auth/branding/chatbot to frontend
│   └── SetActiveCenter.php        # Multi-center scoping
└── Scopes/
    └── CenterScope.php            # Auto-filters by center_id

resources/js/
├── Pages/                  # Inertia pages — mirror routes
│   ├── Admin/{Resource}/(Index|CreateEdit|Show).tsx
│   ├── Customer/           # Customer portal pages
│   ├── Meetings/           # Meeting Room + Summary + Analytics
│   └── ...one folder per module
├── Components/
│   ├── AiChat/             # ChatPanel.tsx (floating Oli), PresentationViewer.tsx
│   ├── SortableHeader.tsx
│   └── ...
├── Layouts/
│   └── AppLayout.tsx       # Main shell with sidebar + ChatPanel
├── lib/
│   ├── navigation.ts       # Sidebar nav config — add new pages here
│   └── WebRTCManager.ts    # Meeting voice call manager
└── app.tsx                 # Inertia bootstrap

routes/web.php              # All routes here, grouped by module
database/
├── migrations/             # Timestamped — use latest +1 for new ones
└── seeders/                # Default password: 'password' for all seeded users
```

## 🟣 The theme is violet, and the server paints it (2026-10-20)

> BITAC asked for purple instead of the yellow. The brand colour is now
> **`#5b2d90` — the violet on BITAC's own letterhead** (`BitacLetterhead::TITLE_INK`),
> so the application, the public website and the printed page are one identity.
> Sidebar `#1b1233`, sidebar accent `#2b1d4d`.

- The whole ramp is generated from that one hex: **`brand-500` = `#763abb`**,
  600 `#62319b`, 700 `#4f277c`, 950 `#1d0d30`, 50 `#f7f4fb`.
- Nothing is hardcoded violet in a component. It is still
  `primary_color` in `settings`, still changeable at **Admin → Branding**, and
  the ramp still follows whatever is picked there.

### ⚠️ `App\Support\BrandPalette` (PHP) and `resources/js/lib/theme.ts` are ONE ramp in two places
- The **PHP** copy is what renders: `app.blade.php` writes a `:root{…}` block
  with all 11 `--brand-*` vars plus the sidebar.
- The **JS** copy exists only so Admin → Branding can preview a colour live
  without a round trip.
- They must agree exactly, and the check runs the **real exported
  `themeToCSS`** (transpiled with esbuild) against `BrandPalette::generate()`
  over eight hexes, shade by shade. ⚠️ The first attempt stripped the
  TypeScript types with a regex instead and mangled
  `function hexToHsl(hex: string): [number, number, number]` into a syntax
  error — which looks exactly like the palette being broken.

### ⚠️ The blade claimed to inject the theme server-side and did not
`applyTheme` runs in **`AppLayout` and the auth pages only**. So every page
flashed the Tailwind fallback before JS ran, and the **public website was never
themed at all** — which is how `/portfolio` came to be orange while the app was
amber. The blade now emits the variables before `@vite`, so:
- the public site, the login screens and anything else get the real colour,
- there is no flash, and
- ⚠️ **the Tailwind fallbacks in `tailwind.config.js` must equal the generated
  ramp for the configured hex**, or the page shifts colour the moment the
  variable lands. The test asserts all 11.
- `BrandPalette::cssVars()` **ignores a non-hex value** rather than printing it
  — the colour comes out of a settings row, and a row reachable by hand must
  not be able to write arbitrary CSS into every page.

### ⚠️ `bg-brand-50` used to be grey, whatever colour you picked
`generatePalette` cut saturation to **30%** for the 50/100 shades; at 97%
lightness that is indistinguishable from grey, so every tinted card, chip and
band in the system read as a grey box. The light end now keeps most of the hue
(`0.85` / `0.90` / `0.95`, capped), which is why `brand-50` is a visible lilac.
The test asserts the tint is actually tinted.

### Other things that were pinned to orange
- ⚠️ **`shadow-glow` was a literal `rgb(255 122 15 / 0.2)`** — a faint amber
  halo under every primary button, whatever the brand colour. It reads
  `var(--brand-500)` now.
- Defaults were `#ff7a0f` in **nine** places (`SettingService`, the blade,
  `HandleInertiaRequests`, `ChatbotSettingsController`, `ChatPanel`,
  `Admin/Branding` (default + the reset button + the preset list),
  `Admin/ChatbotSettings`, `app.css`, the settings migration). All violet now;
  the test greps each file.
- ⚠️ **Superseded the same day — see "Colour balance" below.** The public
  site's dark bands briefly moved onto `brand-950`; with every dark surface in
  saturated plum the site read as wall-to-wall purple, and they are on the
  neutral **`ink`** scale now.

### ⚠️ Migration `..._000066` changes stored data, and is guarded
The colour is a settings row, so changing the code defaults alone would have
left this database on `#f59e0b` and the screen still yellow. The migration
rewrites it — but **only if the value is still one of the shipped
oranges/ambers**. A colour somebody picked deliberately is left alone
(`chatbot.primary_color` was on rose `#f43f5e` and still is, which the test
asserts). It also **forgets the `app_settings` cache**, which `SettingService`
holds forever, or the old colour survives the deploy.

## 🎨 UI / Styling Conventions

- ⚠️ **It is "Inspection", never "QC Inspection"** (BITAC, 2026-10-24: *"sob jaigai QC Inspection
  likhata change hoye sudu Inspection hobe"*) — menu, page headings, buttons, flashes, empty states,
  the live dashboard ("Awaiting inspection"), the Roles screen's permission group. Only the
  **wording** changed: the `/qc` URLs, `qc_inspections` table, `QcInspection` model and the
  `create qc-inspections` permission name are keys and stay (Admin → Roles shows that permission as
  "Inspections → Create inspections" via `RoleController::DISPLAY`). Oli's navigator still answers
  to "qc inspections" as an alias.

- Use existing classes: `btn-primary`, `btn-outline`, `btn-ghost`, `card`, `card-header`, `card-body`, `form-input`, `form-textarea`, `form-label`, `form-group`, `form-error`, `alert alert-info`
- Surface colors: `bg-surface-50/100/200`, `text-surface-400/500/800/900`
- Brand color: `text-brand-500`, `bg-brand-50`, etc. — a **violet** ramp generated from `settings.primary_color` (see the theme section above); never hardcode the hex
- Animations: `animate-fade-in` for page loads
- Icons: use Lucide React for most icons; Flaticon classes (`fi fi-rr-*`) are also used in legacy code
- Currency: `৳` for BDT, numbers formatted `toLocaleString('en-IN', { minimumFractionDigits: 2 })`
- A person on a list: **`Components/UserAvatar`** (`name`, `src` = the user's `avatar_url`) — the
  profile photo, the initial when there is none or the file fails to load. Used by Admin → Users and
  the RFQ list's **Prepared By**. Don't hand-roll another initial badge.
- ⚠️ **A number input in a table needs a `min-w`** (2026-12-20). `form-input` pads 16px a side and the browser's
  spinner takes more, so in a `w-20` column a gate pass Qty of 13 or 100 showed only **"1"** — reported as
  "two digits cannot be entered". Use `min-w-[6.5rem] !px-3` on the input (a `<th>` width alone is not a floor).
- ⚠️ **Readability rules of the app-wide polish (2026-12-26).** It was done in the shared layer
  (`tailwind.config.js`, `app.css`, `AppLayout`) — no page logic or route changed. Keep to it:
  - **Nothing smaller than 11px.** `text-2xs` (11) · `text-caption` (12) · `text-xs` (13) · `text-sm`.
    Never write `text-[9px]` / `text-[10px]` again (~1,900 of them were replaced).
  - **Muted text is a CSS variable.** `text-surface-300/400/500` read `--tx-*` (app.css): dark enough on
    white, and light again inside a dark surface (`.on-dark`, `bg-ink-*`, `bg-surface-800/900` …). A new
    dark panel built any other way needs **`on-dark`**, or its muted text is dark on dark.
  - Inside `.premium-table`, `text-right` on a `<th>` now works; put it on both the `th` and the `td` of a
    figure column. Don't set a text colour on the `td` rule — it beats the cell's own muted class.
  - `font-mono` is Inter now (no dotted zeros). `Head` titles: `AppLayout` sets the tab title from a string
    `header`; the app name is appended once.
  - Page title in the top bar truncates on a phone; it used to sit under the buttons.
  - A repeated row action is an outline button (Users → Deactivate is red **text**, not a red block).
  - The RFQ page's Jobs table leaves out Product Type / Notes when no job has one.
- **The RFQ list carries the next step** (2026-12-26): a pending row offers **Estimate** while any job is uncosted
  (one job → its estimate page; several → a dialog asking which) and **Quote** until it has a quotation, then
  **Quotation** opens the latest. `RfqController::costingRow()` picks each job's page — the same doors as the RFQ
  page — and only looks at whether estimates exist, never at money. Buttons follow `can` (`view cost-estimates` /
  `view quotations`, the routes' own gates). The customer's Ref No. sits under the client, not in its own column,
  so the actions fit at 1440px.
- Lists stay **calm** (BITAC, 2026-12-03, on the RFQ list: *"khub ginji lagtese"*): plain text over
  chips and boxes, one coloured pill (status) per row, secondary facts as grey text under the main one.

## 🤖 Oli (AI Assistant) — The Showpiece Feature

Oli is powered by **Gemini 2.5 Flash** with 20+ tools. Key files:

- **`app/Services/AiAgent/GeminiChatService.php`** — API calls, history sanitization, system prompt (which includes BITAC knowledge + industrial production expertise)
- **`app/Services/AiAgent/ToolRegistry.php`** — all tool declarations + implementations (1200+ lines)
- **`resources/js/Components/AiChat/ChatPanel.tsx`** — Oli's chat UI (1400+ lines). ⚠️ **No longer mounted** — the floating button is the section chat now (see "Section chat")
- **`resources/js/Components/AiChat/PresentationViewer.tsx`** — fullscreen live presenter

### Key Tools
`production_monitor`, `work_order_tracker`, `machine_health_agent`, `finance_analyst`, `qc_inspector`, `quality_analyst`, `sales_pipeline_agent`, `downtime_analyst`, `excel_report_builder`, `pdf_report_builder`, `chart_generator`, `presentation_builder`, `live_presentation`, `oli_introduction`, `navigator`, `customer_creator`, `rfq_creator`, `rfq_auto_estimate`, `rfq_auto_quotation`, `rfq_analytics`, `cost_estimate_advisor`

### System Prompt Notes
- Supports English + Bangla (বাংলা), auto-detects language
- Has BITAC knowledge built-in (history, departments, pricing groups A/B/C)
- Has industrial production expertise (machining, welding, heat treatment, materials, tolerances)
- Has graceful fallback for questions it can't answer
- `oli_introduction` tool has pre-built 10-slide demo deck in EN + BN

## 🤝 Meeting Room (4-Phase Feature)

**Routes**: `/meetings`, `/meetings/{id}`, `/meetings/{id}/summary`, `/meeting-analytics`

### Phase 1 — Text Chat + Shared Presentation
- Multi-user meetings with unique codes (e.g. `ABCD-EFGH`)
- 2.5s polling for sync (no WebSockets yet)
- Oli joins every meeting as AI participant — triggered by `@oli` or "Oli" prefix
- Full presentations load on shared screen

### Phase 2 — Voice Input (Speech-to-Text)
- Web Speech API
- English / Bangla toggle (`en-US` / `bn-BD`)
- Push-to-talk OR continuous listening modes
- Real-time speaking indicators across participants

### Phase 3 — WebRTC Voice Call
- Real peer-to-peer audio (mesh topology, 2-4 participants)
- `resources/js/lib/WebRTCManager.ts`
- Signaling via cache-based polling
- STUN servers: `stun.l.google.com:19302`
- **Requires HTTPS** in production (localhost exempt)
- Volume-level visualization per peer

### Phase 4 — Meeting Intelligence
- Auto-extracts action items + decisions every 5 messages (via Gemini)
- Smart assignee matching (fuzzy name → user)
- Due date parsing ("next Friday" → YYYY-MM-DD)
- Polished meeting minutes auto-generated at meeting end
- Post-meeting summary + analytics dashboard

### Shared Screen Supports
- Oli-generated slides (charts, KPIs, tables, bullets)
- User-uploaded images (shown as slides with "Shared by X")
- User-uploaded **PPTX files** — parsed via PhpPresentation, all slides pushed to shared screen
- PDFs (download card in chat)

## 🔑 Several centres under BITAC Head Office (2026-10-26)

> BITAC: *"BITAC DHAKA diye live hobe … BITAC Dhaka, BITAC Chottogram, BITAC Khulna sob center BITAC
> Head Office er under, BITAC Head Office sob koita center er report dekhte parbe, monitor korte
> parbe"*, and *"prottek center er ekjon admin thakbe"*. Dhaka (centre #1, code `DHK`) is live; the
> others are added from Admin → Centres when they are ready. BITAC's choices: **one shared shop list**,
> **one client list**, **the centre code inside every document number**.

### Who sees what — `SetActiveCenter` decides `current_center_id`
- **Staff with `view all centres`** (the **Head Office** role; the super admin via `Gate::before`):
  the centre picked in the top bar (`session('active_center_id')`), or **null = every centre**. Only
  they get the switcher (`canSwitchCenter`, "All centres" option) and `/switch-center` 403s anyone
  else. ⚠️ It used to ask `hasRole('super_admin')` — a role nobody has — and fell back to "no
  centre" for anyone without a `center_id`, which on production was **all 43 users**: harmless with
  one centre, a total leak with two.
- **Everyone else: their own `users.center_id`** (else the default centre), fixed.
- **A client (customer guard): null** — clients are national (below); their portal reads by `customer_id`.
- `CenterScope` (via `HasCenter`) filters by it; nothing filters when it is null.
- ⚠️ **`SetActiveCenter` must run BEFORE `HandleInertiaRequests`** (`bootstrap/app.php`). Inertia
  shares its props before the request goes on, so with the old order `currentCenter` was always
  null: picking **BITAC Dhaka** in the switcher saved the session and filtered the data, yet the
  header kept reading "All centres" (reported from production). A test that keeps one app instance
  across requests cannot see this — the previous request's binding is still there; give every
  request a fresh application.

### What is national and what is per centre
- ⚠️ **Clients are ONE list** (`Customer` no longer uses `HasCenter`) — Railway works with Dhaka and
  Chattogram alike, with one portal login, and `customers.email` is unique so a per-centre copy
  could not exist anyway. `customers.center_id` stays as the **home** centre (set on create). Each
  JOB still belongs to its centre. IED's Stakeholder report, filtered to a centre, lists clients
  registered there **or** with work there.
- ⚠️ **Shops are ONE list** (sections stay national), so a shop's queue and its people must be
  narrowed through the JOB:
  - **`App\Scopes\WorkOrderCenterScope`** on `WorkOrderSection`, `ProductionLog` (via
    `work_order_id`) and `OperationStep` (via `operation_sheet_id` → `work_order_id`) — rows with no
    centre of their own. Without it Chattogram's CNC queue listed Dhaka's jobs and
    `/production/wos/{id}` opened another centre's job by URL. The sidebar badges read through it too.
  - **`ShopAssignment`**: `staff()` / `xenIds()` / `assistants()` / `workforce()` / `gateActive()` /
    `canOversee()` / `setupHint()` take an optional `$centerId` (default: the active centre), and
    everything holding a job passes **`ShopAssignment::jobCentre($wos)`** — so Chattogram's CNC
    in-charge is not the XEN of Dhaka's CNC jobs and is not told about them (`watchersFor`).
    `NoteWorkflow::departmentHeadIds()` passes its centre too.
- **Material requisitions** had no `center_id` at all — added (migration `..._000088`), `HasCenter`,
  backfilled from the job.
- `material_demands`, chat, notes, approval chains, gate-pass approvers were already per centre.

### ⚠️ `HasCenter` takes the PARENT's centre first
A new row with a `work_order_id`, `rfq_id` or `quotation_id` takes **that** record's centre, then
the active centre → the signed-in staff member's → **the signed-in client's home centre** → the
default. Head Office raising something for a Chattogram job, or a client writing in from the portal
(whose session has no centre), must not land it in Dhaka.

### Document numbers carry the centre — `App\Support\DocNumber`
- `DocNumber::next($table, $column, 'WO', $centerId)` → **`WO-DHK-2026-0001`**, counted per centre
  per year, continuing the old `WO-2026-NNNN` count so Dhaka's series does not restart. Used for WO,
  GIN/GOUT, challan, INV, NCR, MRN, MD. `DocNumber::code()` = `centers.code` (uppercased).
- ⚠️ The centre is the **document's** (the job's / quotation's), passed by the caller — never the
  session's.
- The code is set when the centre is added and only the super admin can change it (Admin → Centres
  says so): a new code starts new numbers under it.

### Roles (migration `..._000088`, `ROLES` const)
- **`Head Office`** — `view all centres` + **read-only** monitoring: dashboards, reports, jobs, bills,
  payments/receivables, deliveries, completion certificates, notes. ⚠️ **No department permission**
  (`view rfqs`, `view pcd-inbox`, …): those would put Head Office on every centre's notification
  fan-out and hand it actions. IED Reports' route is `view rfqs|view all centres` so it can read
  Target vs Achievement etc. Its own sidebar group, **Head Office**. Accounts have **no centre**.
  **`HeadOfficeUserSeeder`** makes three placeholder accounts (`ho.dg@`, `ho.director@`,
  `ho.monitor@bitac.gov.bd`, password `password`) — BITAC renames them; idempotent by email, never
  overwrites.
- **`Centre Admin`** — `manage users`, `manage customers`, `view audit-log`, … for ONE centre:
  - Admin → Users shows **only their centre's people**; a new account goes into their centre whatever
    is posted; they cannot open, edit, deactivate or manage signatures of anyone at another centre or
    anyone holding an admin role. **`User::canAdminister($target)`** is the rule (UserController,
    UserSignatureController).
  - ⚠️ They cannot grant an **admin role** — `User::privilegedRoles()` = super-admin + any role holding
    one of `User::PRIVILEGED_PERMISSIONS` (`manage users`, `manage roles`, `manage permissions`,
    `view all centres`). Whoever can hand those out, or reset an admin's password, can become anything.
  - Admin → Centres: only their own centre, letterhead editable, code / active not. Adding a centre
    (`POST admin/centers`) is `role:super-admin`.
  - ⚠️ **Admin → Roles, Branding and Chatbot settings are now `role:super-admin`** as well as their
    permission — branding is BITAC-wide, and whoever edits roles can give their own role anything.
  - ⚠️ **A role name may carry brackets** (`RoleController::NAME_PATTERN`, 2026-12-03). The rule
    allowed only letters/digits/`-`/`_`/space, so **every designation role — "Executive Engineer
    (IED)", "Assistant Engineer (Shop)" … — refused to save** (reported from production: granting
    `manage users` to Executive Engineer (IED) "did not save"). The error printed under the name at the
    top while Update had been clicked at the bottom; the form now scrolls up on a refusal.
- The user form has a **Centre** field: the super admin picks it (required, except for a role holding
  `view all centres` / super-admin, which may have none); a centre admin's is fixed. The list shows and
  filters by centre (super admin only).
- Migration 000088 gives **every centre-less staff account the default centre, except super-admins**
  (production: 42 → Dhaka, the super admin stays centre-less).

### People pickers are per centre — `User::atCentre($centreId = active)`
`users` has no CenterScope (a login must find its account). `atCentre()` = that centre's people +
anyone with no centre (Head Office, super admin). Used by the signatory pickers (bill letter, মূসক
৬.৩, RFQ letters), complaint/consultancy assignees, quotation forward-to, the approval-chain and
gate-pass-approver pickers (whose **store/update also validate** the person is at that centre — the
approval-chain screen now names the centre it is configuring).

### Notifications carry the centre
Every `NotifyService::toPermission()` now passes `centerId:` (the job's / document's). Users with no
centre still receive everything — Head Office and the super admin.

### Caches
`LiveDashboardService` caches **per centre** (`live_dashboard.{id}` / `live_dashboard.all`) — one key
showed whichever centre asked first to the next.

### ⚠️ Found on production while preparing this
- **Nobody on production holds `assign shop-jobs`** — the live `shop-incharge` role carries only view
  production / maintenance / notes, so no shop runs the XEN → AE chain there today. Every shop behaves
  the old way. Granting it (Admin → Roles → shop-incharge) turns the chain on.
- Rehearsed on a copy of the production database: second centre added, a centre admin's every
  escalation path refused, Head Office sees and switches both, Dhaka/CTG jobs at the shared CNC shop
  invisible to each other, numbers `WO-DHK-2026-0001` / `WO-CTG-2026-0001`; and every
  parameter-free page opened without a 500 for super admin (all / Dhaka), Head Office (all / Dhaka),
  finance and the IED XEN.

## 👥 Auth Setup

- **Staff** login: `/login` → redirects to `/dashboard`
- **Customer portal** login: `/customer/login` → redirects to `/customer/dashboard`
- Two guards: `web` (staff, has Spatie roles) and `customer` (no roles)
- **Default password** for all seeded users/customers: `password`
- **Example staff**: `admin@bitac.gov.bd` / `password`
- **Example customer**: `shoeb@acimotors.com.bd` / `password`

### The customer sign-in is the "Stakeholder Portal" (2026-10-20)
- `/customer/login` (`Auth/CustomerLogin.tsx`) is reached from the public
  site's **Stakeholder Login**, so it wears the website's identity rather than
  the app's: an **ink brand panel** (BITAC emblem + Bangla name + ministry
  line, "Your work with BITAC, in one place.", three things the portal does,
  BITAC's phone and email) beside a clean form (icon inputs, show-password,
  keep-me-signed-in, forgot password, violet Sign in). On a phone the panel is
  hidden and the emblem + name sit above the form, with the contacts under it.
- `CustomerLoginController@showLoginForm` passes **`bitac`** — the default
  centre's letterhead (`name_bn`, `ministry_bn`, `government_bn`, `phone_bn`,
  `email`, `logo_left`). The form still posts `email` / `password` /
  `remember` to `/customer/login`; nothing about authentication changed.
- Links: **Back to website** (`/portfolio`) and **BITAC staff? Sign in here**
  (`/login`).

### The staff sign-in (2026-10-20)
- `/login` (`Auth/Login.tsx`) is **deliberately not** the stakeholder page's
  split layout: one white card floating on the dark BITAC backdrop (blueprint
  grid, violet glow, two slowly turning gears), the emblem + Bangla name +
  ministry above it, "Staff sign in · BITAC PMS — Production Management
  System" on it. (A strip of department chips under the card was tried and
  removed — BITAC did not want it.) Someone who opened the wrong door sees at once
  that this is the office's own system; the header links to the website and
  to the stakeholder sign-in.
- `AuthenticatedSessionController@create` passes **`bitac`** (`name_bn`,
  `ministry_bn`, `logo_left`) alongside `canResetPassword` / `status`. The
  form still posts `email` / `password` / `remember` to `route('login')`.

### Sign-in pages share two shells (2026-10-20)
- **`Components/Auth/StaffAuthShell`** (dark backdrop + one white card) wraps
  `Auth/Login` and `Auth/ForgotPassword`; **`Components/Auth/StakeholderAuthShell`**
  (ink brand panel + form) wraps `Auth/CustomerLogin` and
  `Auth/CustomerForgotPassword`. `Components/Auth/AuthField` holds the field,
  `authInputClass(invalid, filled)`, the green `AuthStatus` and `telHref`.
  A sign-in page is its form only — don't re-inline a backdrop.
- **`App\Support\AuthBranding::bitac()`** is the one place the BITAC identity
  for these pages is read (default centre's letterhead); all four controllers
  pass it as `bitac`.
- The forgot-password pages state how long the link lasts from
  **`config('auth.passwords.{users|customers}.expire')`** (`expireMinutes`),
  not a typed number. After a send the button reads "Send the link again".
- ⚠️ **Not restyled yet:** `ResetPassword` / `CustomerResetPassword` (the page
  the emailed link opens), `CustomerForcePassword`, `ConfirmPassword`,
  `VerifyEmail`, `Register`.

### ⚠️ Important: Customer model does NOT use Spatie
Customer extends Authenticatable but does NOT have `hasRole()`. In middleware, use:
```php
method_exists($user, 'hasRole') && $user->hasRole(...)
```
Don't call `hasRole()` blindly on auth users — check guard first with `auth('web')->check()`.

### ⚠️ Password Hashing
Both `User` and `Customer` models have `protected $casts = ['password' => 'hashed']`. **Do NOT call `Hash::make()` manually** when setting passwords — the cast auto-hashes. Double-hashing = broken login.

## 🐛 Common Gotchas (Learned the Hard Way)

### 1. Inertia form PUT/PATCH
```tsx
// ❌ WRONG — method option is ignored
post(url, { method: 'put' } as any);

// ✅ RIGHT — use dedicated method
const { put } = useForm({...});
put(url);

// ✅ RIGHT for file uploads + PUT (Laravel method spoofing)
transform(d => ({ ...d, _method: 'put' }));
post(url, { forceFormData: true });
```

### 2. Guest Middleware Redirect
Laravel 11's default `guest` middleware redirects authenticated users to `/`. We configured smart routing in `bootstrap/app.php`:
- Customer logged in → `/customer/dashboard`
- Staff logged in → `/dashboard`
- Unauth customer area access → `/customer/login`

### 3. Inline SVG Charts
Don't use `motion.rect` with animated `height` attribute — it gets stuck. Use plain `<rect>` with CSS `@keyframes` + `transform: scaleY()`.

### 4. Text Inside SVG
Tailwind font-size classes (`text-[9px]`) don't work in SVG text. Use `fontSize="9"` attribute instead.

### 5. PPTX Files
Upload uses PhpPresentation (server-side). Max 20MB. Slides are text-only — embedded images in PPTX aren't extracted (future: use LibreOffice headless to render as PNG).

### 6. PCD Job Detail (`Pages/Pcd/JobDetail.tsx`) — redesigned layout
Top→bottom: header band → **Production Routing hero** (live shop stepper: "X is running it now", overall %, stage N of M — from `job.sections` statuses) → **4 stat tiles** (Quantity / Due Date w/ "in N days" / Job Items / Customer PO) → two-column grid.
- **Job Items** (full-width, collapsible, ABOVE the hero): per-item card list — description, qty badge, IED note, and inline **drawings & sample thumbnails/chips** (`rfq_items[].drawings/samples`, `is_image` flag from controller). Drawings/samples live HERE.
- **PCD Workflow Progress** is a COMPACT 3-row gates list (MR/WO/OS w/ status badges + "Work Order PDF" button) — NOT the old big-circle stepper.
- Left column: Workflow gates, Work Order (PDF + Edit), consolidated **Operation Sheet(s)** (per-item `job.item_operation_sheets`, View + PDF each; else legacy single `job.operation_sheet`), Gate Passes. Main-card headers are clean (no bg tint / no icon — just title + subtitle).
- Right sidebar (each card header = a coloured dot bullet, not an icon): Job Details (amber dot, label/right-value rows), **Material Requisitions** (brand dot, optional gate), **Documents** (green dot — Customer RFQ Letter / Approved Quotation / Customer Work Order → PDF-popup buttons). "Quick Actions" + old "Attached Documents"/"Source Documents"/"Job Reference" sections were removed.
- Production Routing hero + stat tiles are currently HIDDEN behind `{false && …}` (flip back to restore).
- `openPdf(baseUrl, title, subtitle?)` helper: fetch `?preview=base64` → popup (new-tab fallback); reused for WO + op-sheet PDFs.

### 7. PCD Work Order section-assign (`Pages/Pcd/SectionAssign.tsx`)
BITAC paper-form layout for routing a job through shops. Editable by PCD: **the work order's Date** (`work_orders.pcd_wo_date`, migration `..._000096`, back-datable, not in the future; blank = the day the job reached PCD — `WorkOrder::pcdWorkOrderDate()` is what the routing PDF prints), **Delivery date** (`due_date`), per-item **Quantity** + **Part No.** (`work_order_items.part_no`, added 2026-06) + description + PCD note, the section routing (drag-to-reorder), job number, department. The "Save Work Order" action card is `sticky bottom-4`. The routing card heading is just "Section". `WorkOrderSectionController@update` persists due_date + per-item qty/part_no; `@pdf` shows `part_no` (positional `n/total` fallback).

### 8. IED inbox is `ied_pending`-only — never `abort()` on a stale state (2026-08)
`IedWorkOrderInboxController@show/accept/reject` all guard `status === 'ied_pending'`. They used to `abort_unless(..., 422)`, which threw a raw Symfony exception page ("Only IED-pending work orders can be forwarded to PCD.") whenever someone re-submitted from a stale tab / back button / double-click, or opened an already-forwarded WO by URL — the action had actually succeeded the first time, but it *looked* like a crash. All three now `redirect()->route('ied.work-orders.index')->with('error', …)` naming the current `status_label`, so a duplicate submit reads as a normal flash toast (AppLayout renders shared `flash.error`). **Rule for any single-shot state transition: guard with a redirect + flash, not `abort()`.** The Show page renders only for `ied_pending` now, so no status gating is needed in `Ied/WorkOrders/Show.tsx` (it's the sole render site of that component).

## 📦 RFQ Parts & Drafts (2026-08)

- **RFQ Letter Date** (`rfqs.customer_ref_date`, migration `..._000096`, 2026-10-31): the date on the customer's own RFQ letter, beside Customer Ref., back-datable. It prefills the customer-reference date of the RFQ's **quotation** (which used to take the RFQ's entry date) and of an **RFQ letter** against it.

### Job item → Parts (positional part numbers)
- A job item can be broken into the **parts** it covers. Table `rfq_item_parts` (`rfq_item_id`, `name`, `sort_order`), model `RfqItemPart`, relation `RfqItem::parts()`.
- **Only the name is stored.** The **Part No. is positional** — `1/3`, `2/3`, `3/3` — derived from the row's index + sibling count, never typed and never persisted, so removing a part renumbers the rest with no gaps. Same `n/total` convention as `work_order_items.part_no`. Helper: `RfqItemPart::formatNo($index, $total)` (PHP) / `partNo(i, total)` (Create.tsx).
- UI: a repeater directly under **Part / Job Description** in `Rfq/Create.tsx` (Add Part / remove, auto-numbered chip + name input). Rendered on `Rfq/Show.tsx` via the `PartsList` component (desktop table + mobile card). `edit()` ships `parts[].name`; `show()` ships `parts[].{id,name,part_no}`.
- Persisted by `RfqController::syncItemParts()` — **updated in place**, in order, **dropping blank names**. Called from `store()`, `update()` and `autosave()`.

### ⚠️ Editing an RFQ must not cut its cost estimates loose (2026-11-03)
> Reported from production (RFQ #44): *"edit e click korle ager cost estimate er sob kisu 0 hoye jasse."*

- `update()` used to **delete every job (`rfq_items`) and part and create them again**. A cost
  estimate points at both (`rfq_item_id` / `rfq_item_part_id`, **SET NULL** on delete), so every
  save left the estimates existing but **attached to nothing** — the RFQ read ৳0 and a quotation
  made then would have been priced from nothing. (`work_order_items.rfq_item_id` has no FK and was
  left dangling.)
- Now jobs and parts are **edited in place, matched by id**: `edit()` ships `items[].id` and
  `parts[].id`, the form (`RFQ/Create.tsx`) sends them back, `formRules` validates `items.*.id` /
  `items.*.parts.*.id`, and **`matchRows($existing, $submitted, byId)`** pairs each row with the one
  it edits (no id / a foreign id = new; an existing row nobody sent = removed). A kept job's file
  rows are rewritten from what the form re-sends (the old cleanup is unchanged). `autosave()` still
  matches **by position** — it never learns the ids it creates — and its parts no longer wipe either.
- **`removalBlocker()`**: removing a job or part that has a cost estimate, or a job on a work order,
  is **refused** (`errors.items`, shown under the jobs) before anything is touched — rename it
  instead. An **old cached bundle (PWA) that sends no ids** therefore reads as "remove everything,
  add new" and is refused on a costed RFQ rather than repeating the damage.
- Migration **`..._000105_reattach_estimates_cut_loose_by_rfq_edit`** repairs what was already cut
  loose: the job from the estimate's **revision snapshot** (`rfq_item_id`; old ids in order = jobs in
  order), the part from its positional **`part_no`** (`3/11`, which must match the job's part count
  now). An RFQ whose old ids don't line up one-for-one with its jobs is **left alone and logged**
  (`[reattach estimates]` in the log and the deploy output). Snapshots now carry
  `rfq_item_part_id` too (`RevisionTracker`).
- Verified on a copy, 26 checks: unchanged save, rename / quantity / add part / add job, removing a
  costed part or job refused, removing uncosted ones works, an id-less payload refused, the old
  damage reproduced then repaired (each estimate back on its own job and part, totals restored), a
  mismatch left alone.

### RFQ drafts + autosave
- `rfqs.status` widened **enum → varchar(20)** and gained **`draft`**. A draft is an RFQ that has NOT entered the pipeline: no `RfqCreated` event (so no auto-estimate/duplicate detection), no PCD notification. Those side effects live in `RfqController::announceNewRfq()`, fired on real create **and** when a draft is later submitted.
- **`POST /rfqs/autosave`** (`rfqs.autosave`, declared BEFORE the resource so `rfqs/{rfq}` can't shadow it) — debounced 2.5s from the form, posted with `window.axios` (XSRF cookie handled automatically), returns JSON `{ok, rfq_id, saved_at}`.
  - It **only ever writes drafts**. Passing an `rfq_id` whose RFQ has left draft returns **409 `not_draft`** and the client permanently stops autosaving.
  - It **never touches files** — attachments only travel on an explicit save.
  - Items are synced **by position** (update row i in place, create/delete the tail), NOT wiped and recreated like `update()` does, so a draft's already-attached drawings survive every autosave.
  - Autosave starts only once `customer_id` is picked, so half-typed forms don't litter the DB with junk drafts.
- **Form behaviour** (`Rfq/Create.tsx`): autosave runs when creating new OR editing a draft — never when editing a submitted RFQ. Once autosave has created a draft, `targetId = rfq?.id ?? draftId` so pressing **Create RFQ** PUTs into that same draft instead of creating a second RFQ. Buttons: **Save as Draft** (`save_as_draft=1`, full save incl. files, redirects back to the edit page) and **Create RFQ / Submit RFQ / Update RFQ** depending on state. A "Draft saved at HH:MM:SS" indicator sits next to them.
- `formRules($isDraft, $forUpdate)` is the single rule set for create/edit — **drafts relax** `items` (nullable) and `items.*.quantity` (`nullable|min:0` vs `required|min:0.01`), and skip the "description or product required" check. Blank quantity stores `0`.
- Index/Show carry a slate **Draft** badge, a `status=draft` filter, and a **Continue** action on draft rows.
- **Job cards collapse/expand** on the RFQ form (chevron top-right, or click the card header). A folded card shows its first description line, qty/unit and part count. **Collapse all / Expand all** appears once there are 2+ jobs. State is a `Set` of indices (`collapsed`), remapped in `removeItem` so it stays on the same card; any card with a validation error (`items.N.*`) is re-opened automatically and badged "needs attention", so an error can never hide inside a folded card.
- **Deleting**: `destroy()` gained a guard + cleanup. It **refuses** (redirect + flash, never `abort()`) once a **quotation, cost estimate or work order** exists against the RFQ — critical because `quotations.rfq_id` is `ON DELETE CASCADE`, so an unguarded delete would silently take the quotation with it. Otherwise it unlinks the RFQ's physical files (skipping gallery picks, which are shared `user_files`) and deletes; `rfq_items` → `rfq_item_files`/`rfq_item_parts` all cascade at the FK level. UI: a **Delete** action on draft rows in the RFQ list and a **Delete Draft** button on the draft form (both `confirm()` first, per the Admin index convention).
- `rfq_item_parts` is transactional → added to `SystemResetController::TABLES_TO_WIPE` + `Admin/System/Reset.tsx`.
- ⚠️ Items arrays can arrive without a `product_id` key now that drafts are lenient — always read it as `($item['product_id'] ?? null) ?: null`.

## 🔁 Quotation Revisions — changing an approved quotation (2026-08)

> An approved quotation is never edited in place. It is superseded by a new version.

- **The real-world flow:** BITAC approves a quotation → sends it → the customer asks for a lower price → a new version goes out at the new price. `edit()`/`update()` deliberately only accept `draft` (or `pending_approval` for an approver making a small correction), so a price change after approval MUST go through a revision.
- **`createRevision()`** makes a new **v(n+1) draft**, marks the parent `superseded`, and links them via `parent_quotation_id` (the revision chain UI reads this).
- **`REVISABLE_STATUSES`** = `approved`, `sent_to_customer`, `revision_requested`, `customer_rejected`. It used to be `revision_requested` ONLY, which meant a price could not be reworked unless a customer response had been formally recorded first. `canCreateRevision` in `show()` reads the same constant — keep them in step. Not revisable: `draft`/`pending_approval` (just edit it), `customer_accepted`, `superseded`.
- ⚠️ **The revision must copy EVERYTHING.** It originally copied only header/total columns and **not the line items**, so a revision opened with zero items — and since `update()` requires `items|min:1`, the whole quotation had to be retyped. It now carries items, `terms`, forwarding letter + subject, `recipient_block`, `memo_no`, customer ref, `discount`/`discount_type`, `job_category_id`, and the **tax config** (`tax_rate`, `tax_amount`, `show_tax_breakdown`) — dropping the tax config silently changes what the printed price means. If you add a column to `quotations`, decide whether a revision should carry it.
- `memo_date` is deliberately **left NULL** on a revision so the re-quotation prints its own date; `memo_no` is copied verbatim because the PDF appends the revision number from `version` (`…028.51(2)`), per the official-letter convention.
- Refusal is a redirect + flash naming the current status, not an `abort()`.
- The revision then goes through approval again from scratch, and `sendToCustomer` requires `approved`, so a re-quotation cannot reach the customer un-approved.

### ⚠️ Reports count a re-quotation's price, once (2026-10-20)
> BITAC: *"কোটেশন দেওয়ার পর রি-কোটেশন দিলে রিপোর্ট এ রি-কোটেশনের মূল্য হিসাবে ধরে সকল হিসাব বা রিপোর্ট জেনারেট হবে।"*

- **`Quotation::applyStanding($query, $alias, $approvedCounts = true)`** is the one
  rule: per RFQ (versions are numbered per RFQ, so the RFQ is the chain), count
  the **newest version that was given out** — `GIVEN_STATUSES` (approved, sent,
  revision requested, accepted, rejected, converted) **or `superseded` with a
  `sent_to_customer_at`**. Works on Eloquent and `DB::table()` builders.
  `Quotation::quotedDateSql()` is the matching date (sent → memo date → entry).
- What that gives, verified stage by stage (v1 ৳100,000 → re-quotation v2 ৳85,000):
  v1 sent → **v1** · re-quotation started (draft / awaiting approval) → **still v1**,
  never v1 + v2 · v2 approved/sent → **v2 only** · work order on v2 → Target vs
  Achievement, Stakeholder and Sector Wise Job read **v2**, and the job leaves Jobs in Pipeline. A version
  superseded by "request changes" during approval was never sent and never counts.
- ⚠️ **The window that used to be wrong:** starting a revision marks the parent
  `superseded` at once, so the old "exclude superseded" filter dropped the job from
  Quotation Value and from the pipeline's Quoted stage until the re-quotation went
  out — while the customer was still holding v1's price.
- **Where it is applied:** IED Reports → Quotation Value (screen + print), Jobs in
  Pipeline (`approvedCounts: false` — an approved re-quotation not yet sent has not
  replaced what the customer holds; such a row's state is `superseded` and reads
  "Re-quotation in preparation"), the **live dashboard's "Quoted this month"** and
  **Oli's `finance_analyst`** (both used to sum EVERY row created in the period —
  v1 + v2 + drafts), and the **Quotations list PDF's Total Value** (the list still
  shows every version; the total adds each job once).
- Work-order figures (Target vs Achievement, Stakeholder, Sector Wise Job) need no rule: `work_orders.quotation_id` is the version the order was
  issued against, and a `converted` quotation cannot be revised.
- ⚠️ `LiveDashboardService::getData()` caches for **8 s**, per centre and per money visibility
  (`live_dashboard.{id}` / `live_dashboard.all`, `.nomoney`) — a test that changes data and re-reads it must forget that key.

### Deleting a draft quotation (`QuotationController@destroy`)
- **Only `draft`** can be deleted (anything submitted/approved/sent is revised, never deleted); refusal is a redirect + flash. Allowed for the creator, a super admin, or anyone with `edit quotations`. UI: trash icon on draft rows in the Quotation list, **Delete** in the Draft card on Show, **Delete Draft** on the edit form — all `confirm()` first.
- Items, file rows, approvals and customer responses cascade; physical attachments are removed from the `public` disk.
- ⚠️ **Deleting a revision (v2+) hands the chain back to its parent.** Creating the revision set the parent `superseded`, and superseded can't be revised — so without this the quotation would be stuck with nothing live. The prior status isn't stored, so `statusBeforeSupersede()` derives it from the parent's own record: newest customer response (rejected → `customer_rejected`, revision_requested → `revision_requested`, accepted → `customer_accepted`), else `sent_to_customer_at` → `sent_to_customer`, else a fully approved chain → `approved`, else `draft` (the request-changes path wipes the chain mid-approval). Logged as a `revision_discarded` revision event.
- A draft started as a **direct quotation** also removes its auto-created RFQ (`source = direct_quotation`), but only if nothing else hangs off it — no other quotation, cost estimate, work order or gate pass.

## 📄 Direct Quotation & Copying a Quotation (2026-08)

### Work that starts at the quotation, not an RFQ
- `quotations.rfq_id` stays **NOT NULL** — everything downstream (part-wise costing, work orders, gate passes, RFQ letters, the customer portal) is anchored to an RFQ, and cost estimates specifically hang off `rfq_item` / `rfq_item_part`. So a quotation ALWAYS has an RFQ.
- What changed is who types it: `QuotationController@store` now takes `rfq_id` as **nullable** plus a `customer_id` (`required_without:rfq_id`). With no RFQ it calls **`createBackingRfq()`**, which creates the RFQ and mirrors the quotation's lines into `rfq_items` (description → `job_description`, qty, unit). The job can then be split into parts and costed exactly like any other.
- Those RFQs carry **`rfqs.source = 'direct_quotation'`** (the column was widened enum → varchar(30)) and show a teal **Direct** badge in the RFQ list, so it's clear nobody keyed them in.
- The quotation form shows a **customer picker** instead of the RFQ banner when there's no RFQ, and Line Items gained **Add Item** / per-row remove so lines can be typed from scratch.

### Copying a quotation onto another customer
- The same job often comes back from a different company. **`POST quotations/{quotation}/duplicate`** (`duplicateForCustomer`, button on Quotation Show) clones the whole chain for a new customer: a fresh RFQ → its job items → their **parts** → the **cost estimate behind each part** (via `copyEstimate()`) → a new **v1 draft** quotation. The source is never touched.
- **Pricing group is the switch, and it decides everything:**
  - **Left as-is → an exact copy.** Line rates are copied verbatim, `grand_total_override` is carried over, and the quotation's unit prices are copied straight across. Totals match the original to the paisa.
  - **A different group → re-priced.** Operation lines take that group's `rate_group_*`, material lines take the current catalogue `rate_per_kg`, the override is dropped (it rounded a number that no longer applies), estimates are recalculated, and each quotation line's `unit_price` is re-derived as `jobCostBreakdown()['total'] / quantity`.
- ⚠️ **Customers have no pricing-group column**, so the group cannot be inferred from the target customer — the preparer picks it in the copy dialog. Don't add auto-detection without adding that field first.
- The copy gets its own `recipient_block` built from the new customer; memo no / customer ref are deliberately left blank for the new letter. Copied estimates land as `draft` / `not_submitted` so they go through approval on their own merits.
- **Not copied:** RFQ file attachments (drawings, sample photos). Uploaded files would need physical duplication; add it deliberately if wanted.

## 💰 Part-wise Cost Estimating (2026-08) — READ BEFORE TOUCHING PRICING

> The money path. Get this wrong and quotations go out under-priced.

- **A job is costed PART BY PART.** Each `rfq_item_parts` row gets its own cost estimate (`cost_estimates.rfq_item_part_id`, nullable). NULL = a whole-job estimate — what jobs without parts use, and what every pre-2026-08 estimate is.
- ⚠️ **Part quantity is for ONE unit of the job** (BITAC, 2026-11-03 — it was "absolute, the whole order" until then): one steam coil takes 28 pipes, 7 U-bends … (`rfq_item_parts.quantity` + `unit`, entered on the RFQ form, which says so). So **Σ of the part estimates = the price of one job unit** (`unit`), and **job total = `unit` × the job quantity** (`RfqItem::jobQuantity()`, never below 1). RFQ #44 was the first part-costed job on production and nothing had been quoted from it, so no issued figure moved.
- **`RfqItem::jobCostBreakdown()` is the single source of truth.** Returns `mode` (`parts` | `item` | `none`), `unit`, `quantity`, `total`, per-part rows, `costed`, `missing`. Rules:
  - parts exist AND ≥1 is costed → `parts`, unit = Σ of each part's **newest non-draft** estimate (`RfqItemPart::effectiveEstimate()`; falls back to newest draft). A re-estimate of one part replaces it — never double counts.
  - otherwise → `item`, the newest item-level estimate — its `grand_total` already covers the whole quantity, so total = grand total, unit = total ÷ quantity (`RfqItem::itemLevelEstimates()`, which filters `whereNull('rfq_item_part_id')` so part estimates can't be picked up as job ones).
  - nothing costed → `none`, total 0.
- **Quotation is JOB-wise only — parts never reach the customer.** `QuotationController@create` builds one line per RFQ item with `unit_price = jobCostBreakdown()['unit']` (parts) or `total / quantity` (item), so `qty × unit_price` equals the job total. The copy-to-customer re-pricing does the same. The RFQ page shows the job total with "৳X per nos × 4" under it; Job Costing (page + PDF) adds a **Per {unit} (sum of parts)** row above **Job total (× qty)**, and the job editor's live total is × the quantity too. ⚠️ It used to take the **single latest** estimate per item; with parts that silently quoted one part of a multi-part job. Never reintroduce a `->first()` over an item's estimates here.
- **Under-quote guard:** a `parts`-mode job with `missing > 0` is collected into the `uncostedJobs` prop and the quotation form shows an amber warning naming each job and how many parts are uncosted. The price shown genuinely is short until they're costed.
- **Entry point:** RFQ Show lists each part with its qty and either its estimate amount (link) or a **+ Estimate** button → `/cost-estimates/create?rfq_item_part_id=N`. The estimate form derives `rfq_item_id` from the part, prefills `job_quantity` from the part's quantity, and stamps the positional `part_no` (`3/3`). The Cost Estimate column shows the job roll-up ("sum of N parts") plus the not-costed warning.
- `grand_total_override` still applies **per part**, and flows into the sum.
### Material requisitions — no IMS, status moved by hand (2026-10-23)
> BITAC: *"jehetu ata IMS er sathe integrate hobena tai ekhane material requisition create hoar por just status update hobe… material selection IED er cost estimate e jemon… ekhaneo Metal Weight Calculator lagbe."*

- ⚠️ **Nothing pushes to IMS any more.** `submit()` used to call `IMSService::submitMaterialRequisition`;
  every MR now just moves through **Draft → Awaiting check → Awaiting approval → Approved → (Partially) Issued → Received** (the check/approve chain: next section), or
  **Cancelled**. The `ims_*` columns are a read-only legacy snapshot; `sent_to_ims` rows were migrated
  to `pending_approval` (labelled **Submitted**). `IMSService` itself stays — MRP still reads stock from it.
- **`MaterialRequisition` holds the rules**: `STATUSES` (key → label), `EDITABLE` (draft, submitted),
  `RAISED` (what counts for PCD's optional MR gate — `WorkOrder::has_material_requisition` reads it),
  `TRANSITIONS` (`submit` / `revert` / `approve` / `receive` / `cancel`: from → to), `ISSUABLE`, and
  `availableActions()`, which is what the page's **Next step** panel renders. A step from the wrong status
  is a redirect + flash, never `abort()`. Approve / issue / receive stamp `*_by` / `*_at`; cancel appends
  `[Cancelled · name, date] reason` to the notes. Only a **draft** deletes; only draft/submitted edit.
- ⚠️ **Recording an issue carries quantities** (`POST …/issue`, the **Record issue** dialog): the running
  **total** issued per line (not an increment — a typo is fixed by typing the right number), with the date.
  **The status follows the figures**: every line covered → Issued, anything less → Partially Issued,
  nothing → back to Approved. A line id of another requisition is ignored. **`issue_qty` is what a job's
  actual material cost will be worked out from** (× `materials.purchase_rate_per_kg`).
- `status` was an ENUM — now **`varchar(30)`** (migration `..._000079`), like every other status column.
- **The MRN number is IMS's number** (BITAC, 2026-10-23): the form has an **MRN No. (from IMS)** box. Typed
  → stored as given (trimmed, `max:30`, **unique** — a clash is refused with a message); **blank → numbered
  here** (`MRN-YYYY-NNNN`, shown as the box's hint via `next_mrn`). Saving the form with the box cleared
  **keeps** the existing number. ⚠️ IMS often issues its number only once the paper reaches the store —
  after the lines are locked — so **`PATCH …/{mr}/number`** (`setNumber`, the pencil beside the number on the
  requisition page) changes it **at any stage**, separately from editing the lines.
- **The form** (`Pcd/MaterialRequisition/Form.tsx`): materials from the master through `SearchableSelect`
  (category as sublabel), and the **Metal Weight Calculator** (`Components/Widgets/WeightCalculator`, the
  cost estimate's) on every line. ⚠️ The calculator's `onApply` gained a third argument — the **size in
  words** ("Round Bar Ø50 × 200 mm, 10 pcs") — which the MR writes into the line's spec; the estimate
  editor ignores it. It also takes `initialMaterialId` to open on the row's material. No status dropdown:
  **Save draft** or **Save & submit to store**. Stock/issue columns are gone from the form (no IMS).
- ⚠️ **Bugs fixed on the way:**
  - `saveItems()` **skipped any line with no description** — because `material_requisition_items.description`
    was `NOT NULL varchar(255)`. A picked material with the spec left blank silently vanished. The line is
    the **material**; the column is `TEXT NULL` now (and 1000 chars no longer overflows it).
  - The prefill took the **single latest estimate on the RFQ** and scaled its per-unit quantity by
    `wo.quantity / job_quantity` — for a part-costed job that requisitioned one part's material, and for a
    whole-job estimate only one piece's worth. It now walks each RFQ item's **`jobCostBreakdown()`**: every
    part's effective (newest non-draft) estimate, else the item-level one, else the legacy RFQ/quotation
    lookup, and asks for **`line quantity × estimate job_quantity`** (× the job quantity too for a part estimate — parts are costed for one job unit); typed-only lines (no material) are
    skipped; each row's remark names the estimate and part (`From CE-0012 (part 2/3)`).
  - "Save & Approve" called `setData('status')` and posted in the same tick, so the status never went.
- Statuses read from **`resources/js/lib/mrStatus.ts`** (list, page, PCD job card — which used to print the
  raw key). The list's search box now actually searches (MRN, WO, job number, customer).
- ⚠️ Testing it: `RfqItem` and `RfqItemPart` are **centre-scoped** — fixtures inserted with `DB::table`
  need a `center_id`, or the request's scope hides them and the prefill reads as broken.

### A requisition is Checked by the AE (PCD) and Approved by the XEN (PCD) (2026-11-01)
> BITAC: *"PCD er Material Requisition jei toiri koruk, Checked by AE, approved by XEN PCD."*

- **`App\Services\RequisitionApproval` holds the rules.** Status `pending_approval` (label **Awaiting
  check**) → new **`checked`** (**Awaiting approval**) → `approved`. Columns (migration `..._000100`):
  `prepared_signature_path` (the preparer's default, stamped at submit), `checked_by/_at`,
  `checked_signature_path`, `approved_signature_path` — PATHS, per the signature convention.
- **Checker pool** = active **`Assistant Engineer (PCD)`** role holders at the MR's centre (or
  centre-less), **minus the preparer** — an AE never checks his own. **Approver pool** =
  `PcdReleaseService::xenIdsAt()` (the XEN who releases jobs and signs challans). Pools are worked
  out at that step's turn. Super admin may take any step.
- ⚠️ **Nobody to check** (no AE, or the only AE prepared it) → submit goes straight to `checked`
  with `checked_at` set and `checked_by` NULL — that pair **is** "check skipped", shown on the page
  and the PDF. **No XEN at the centre** → anyone with `view pcd-inbox` approves, as before the chain.
- Each signed step uses `SignaturePicker` (own blocks / drawn / default; `signatures/requisitions`,
  in the reset's wipe list). **Send back** (`revert`, from Awaiting check / approval → draft):
  the preparer withdraws freely; the AE / XEN whose turn it is must give a reason (appended to the
  notes). Every signature comes off and the chain starts afresh on resubmit. Notified: AEs on
  submit (`mr_to_check`), XENs on check (`mr_to_approve`), preparer + checker on approval, preparer
  on send-back — all linking to `/pcd/material-requisitions/{id}`.
- ⚠️ **The XEN holds `review pcd-inbox`, not `view pcd-inbox`**, so `show` / `pdf` / `check` /
  `approve` / `revert` moved out of the resource into a group behind `view pcd-inbox|review
  pcd-inbox`, **registered after** the resource (or `/create` binds as a requisition). The page gets
  `desk` and per-viewer `actions` — the XEN sees only Approve / Send back, no edit, number, issue.
  He finds them on his **PCD Inbox** (*Material requisitions to approve*, counted in
  `navBadges.pcd_review`); the AE on the list's **Waiting for my signature** tab
  (`navBadges.mr_waiting` on the menu item). `RequisitionApproval::waitingFor()` is both.
- Lines stay editable while Awaiting check, locked from Awaiting approval. `checked` is in
  `RAISED` (PCD's optional MR gate). PDF: **Prepared By · Checked By · Approved By · Issued By
  (Stores)**, rules as table-cell borders in their own row. Verified on a copy, 26 checks + the
  migration both ways.

### Material demand — the shop asks PCD (2026-10-23)
> BITAC: *"Material Demand from every shop to PCD, ata lagbe."*

- `material_demands` + `material_demand_items` (migration `..._000080`), `MaterialDemand` (HasCenter,
  `MD-YYYY-NNNN`), `MaterialDemandController`, `Pages/MaterialDemand/{Index,Form,Show}.tsx`. One URL set,
  `/material-demands`, behind **`permission:view production|view pcd-inbox`**; the controller decides who
  does what:
  - **The shop raises** — `view production`, for the shop they are **posted** to (a bench counts as its
    shop); someone posted nowhere, or a super admin, picks the shop. ⚠️ The **job must be routed through
    that shop** with its leg not completed (`jobsFor()`), checked server-side — not any job id.
  - **PCD answers** — `view pcd-inbox`. **Raise MR from this** opens the MR form with `?demand_id=`: the
    demand's job and lines (remark `From MD-…`), a sky banner with the shop's note, and saving calls
    **`MaterialDemandController::linkRequisition()`** — the demand becomes `accepted` and points at the MR.
    It refuses a demand already answered or an MR for another job. **Reject** needs a reason.
  - A shop sees **its own shop's** demands (and any it raised); PCD and the super admin see all at the centre.
- **Statuses:** `submitted` (Waiting for PCD) → `accepted` (MR raised) | `rejected` | `cancelled` (the shop
  withdrew it). Only the requester (or a super admin) edits or withdraws, and only while `submitted`.
- ⚠️ **After that, the demand's progress IS the requisition's** — Show reads the linked MR's status and
  issued total live; **nothing is copied back**, so the two can never disagree.
- Notifications: a new demand → `view pcd-inbox` at the centre; accepted / rejected → the requester.
- Menu: **Production → Material Demand** (`view production`) and **PCD → Material Demands**
  (`view pcd-inbox`, amber count `navBadges.material_demands_open`). The shop's job page
  (`Production/Show`) has **Request Material** in its Actions card, opening the form on that job and shop.
- Transactional → `TABLES_TO_WIPE` + `Reset.tsx`. Status colours live in `lib/mrStatus.ts` (`DEMAND_BADGE`).
- **The job is optional — on a demand AND on a requisition** (BITAC, 2026-10-23: *"job sarao jate
  requisition dite pare"* — consumables, tools, a shop's upkeep). Migration `..._000081` makes both
  `work_order_id` columns nullable and gives `material_requisitions` a **`section_id`** — the shop it is
  for. ⚠️ An MR with no job **must** name the shop (`section_id` is `required_without:work_order_id`); with a
  job it is optional. A demand always has its shop. A no-job demand answers only a no-job MR (`null` on both
  sides is the same job in `linkRequisition`, which also copies the demand's shop onto the MR). Everything
  that reads `$mr->workOrder` guards it — `tryRelease()` is only called when there is a job — and the list,
  page and PDF say **"No job — {shop}"**. Material spent with no job is shop overhead, not a job's cost.
- **A line can be ANY item, not only a master material** (BITAC, 2026-10-23: *"material sarao je kono
  item"* — gloves, oil, bolts, a cutting disc). Migration `..._000082` adds **`item_name`** to both
  `material_requisition_items` and `material_demand_items` (and makes the demand line's `material_id`
  nullable). A line names a master `material_id` **or** a typed `item_name` (`required_without`); picking
  a material drops any typed name. The forms keep the master picker and show **"Or type any item"** under it
  when nothing is picked. **`->name`** on both item models is the one display name (material, else the
  typed item) — the pages, the issue dialog and the PDF read it. The estimate prefill now carries a line
  costed as a typed item across **by name** instead of dropping it. A typed item has no purchase rate, so
  it will not price into a job's material cost.
- **Unit is a dropdown** (`Components/UnitSelect`, list in `lib/units.ts`, grouped weight / count / length
  / sheet / volume), on both forms. ⚠️ It was a text box with a `<datalist>`, which only suggests entries
  matching what is already typed — a box holding "kg" offered nothing but "kg" (reported: *"unit e sudu
  kg show kortese keno?"*). A unit not in the list (e.g. from the materials master) is kept as its own
  option, so an old line never changes unit when opened.

### The shop's "material received or not" step for a job (2026-10-23)
> BITAC: *"Add a Step Material received or not in shop section against a job."*

- Recorded on the job's leg at the shop — **`work_order_sections.material_status`** (`null` = not confirmed,
  `received`, `partially_received`, `not_received`) + `material_note`, `material_marked_by`,
  `material_marked_at` (migration `..._000083`; ⚠️ all four are in `$fillable`, or the save is silently
  dropped).
- **`POST production/wos/{wos}/material`** (`ProductionController@markMaterial`, behind the same
  `authorizeAccess` as the rest of the job page): **Received**, **Partly received** or **Not received** —
  the last two need a note on what is missing (`required_unless:status,received`). Any answer can be changed
  later; Received clears an old note.
  - ⚠️ **Partly received leaves the MRs open** — something is still to come — and tells PCD like Not
    received does. The MRs close when the shop finally says Received. (Per-line received quantities were
    considered and deliberately not built: they would duplicate the store's issued figures.)
  - **Received also closes the MRs** the store issued to this shop for the job: Partially Issued / Issued →
    **Received**, stamped with the shop's person. Drafts and other shops' MRs are untouched.
  - **Not received tells PCD** (`view pcd-inbox` at the job's centre) **and whoever raised those MRs**, linking
    to the PCD job page — a missing delivery gets chased instead of discovered at the machine.
- **`WorkOrderSection::incomingRequisitions()`** is "the MRs bringing material to THIS shop for the job":
  the job's own, addressed to this shop **or to no shop**, not cancelled. (A plain query method, deliberately
  not named like a relation.)
- **`Components/Production/MaterialReceipt`** on the shop's job page (top of the right column, above
  Actions): the status, who/when/why, those MRs with "X of Y issued", the shop's still-open demands, and the
  three buttons. Read-only once the leg is completed. The shop's **queue rows** show **Material in** /
  **Material partly in** / **Material not received** (`material_status` on `serializeWosForQueue`). Nothing is blocked by it — it is a
  recorded step, not a gate.

### Selling rate vs purchase rate on a material (2026-10-23)
- ⚠️ **`materials.rate_per_kg` is the SELLING rate** — what a cost estimate charges the
  client (labelled "Selling rate" on Admin → Materials). **`materials.purchase_rate_per_kg`**
  (migration `..._000078`) is what BITAC itself pays, entered alongside it, for working out a
  job's **actual** material cost (BITAC: *"ekta job e ki poriman material babod khoroch
  hoilo"*).
- It is **nullable and blank means "not entered"**, shown as such in the list — never read it
  as ৳0, or every job's material cost looks free. All existing materials start blank.
- Nothing computes a job's material cost from it yet. The natural source is what the store
  **issued** against the work order (`material_requisition_items.issue_qty` × purchase rate),
  not the estimate's planned weights.

### Job Costing — the consolidated view (`JobCostingController`)
- **`GET cost-estimates/job/{rfqItem}`** (`cost-estimates.job`, page `CostEstimate/JobCosting.tsx`) + **`/pdf`** (letterhead, `?preview=base64`). Brings every part estimate of a job back into ONE sheet: part rows (estimate no, approval status, group), Material / Machining / Surface / Other / Overhead / VAT+Tax / Adjust. / Unit cost / Total, a Job-total footer, Job total + Per-unit + Net production cost tiles, uncosted-parts warning, click a row to see its cost lines, and **Submit Whole Job** when >1 is submittable. Jobs costed as a whole show a single row.
- **Read-only and stores nothing** — derived from the estimates, and `job_total` comes from `jobCostBreakdown()`, so it is always the number the quotation uses.
- ⚠️ **The maths:** an estimate's `material_cost`/`machining_cost`/… and `overhead_amount`/`vat_amount`/`tax_amount` are **per unit**; `total` already includes `times_multiplier`; `grand_total = total × job_quantity` unless overridden. So each breakdown figure is **extended by `times_multiplier × job_quantity`** before summing, and `adjustment = grand_total − total × job_quantity` surfaces any manual rounding — that's what makes every column add up to the job total. Summing the raw per-unit columns across parts is WRONG.
- Entry points: RFQ Show's Cost Estimate cell ("Job costing" link, parts mode) and a "Job costing →" strip on a part estimate's Show page.

### Editing a whole job's costing on one page (`JobCostingController@edit/@update`)
- **`GET cost-estimates/job/{rfqItem}/edit`** (page `CostEstimate/JobCostingEdit.tsx`, entry = "Edit all parts" on Job Costing) + **`PUT cost-estimates/job/{rfqItem}`**. Every part gets the **full estimate editor** in a collapsible block (catalogue pickers, weight/HT calculators, AI rates, copy-from-existing, cost summary). Parts with no estimate show "Start estimate for this part" and default to their siblings' pricing group / overhead / VAT / tax. Live per-part and job totals, a sticky **Save All** bar, and a beforeunload guard for unsaved edits.
- **The editor is shared:** `resources/js/Components/CostEstimate/EstimateEditor.tsx` is the editing surface lifted out of `CostEstimate/Form.tsx` (which is now a thin page: `useForm` + banners + submit). It's **controlled** — `data` + an Inertia-style `setData(key, value | object)`. Any custom setter MUST apply **functional** updates, because the editor calls it several times in a row (e.g. pricing group, then re-priced lines). `hideCustomer` hides the customer row; `footer` renders the page's buttons under Notes.
- **One write path:** `app/Services/CostEstimateWriter.php` holds the rules (`rules()`), `create()` and `update()`; both `CostEstimateController@store/update` and the job editor call it. Don't re-inline estimate persistence in a controller.
- **Approval rule (both pages):** a pending or approved estimate CAN be edited, but if the edit actually changes it, its approval rows are deleted and it drops to `not_submitted` / `draft` (approval_batch cleared) — an approval only vouches for the figures it saw. `update()` compares a **normalised fingerprint** of fields + lines first and returns `false` without writing when nothing changed, so an unchanged save never resets an approval. The job page only sends parts whose data differs from what was loaded (plus newly started ones) and confirms before saving over an approval.
- **Costing a new job all at once:** on RFQ Show, **Create Estimate** for a job that HAS parts (and no estimates yet) goes to `cost-estimates/job/{rfqItem}/edit?start=all` instead of a single whole-job estimate. `startAll` starts every uncosted part and opens the first; new parts open with one blank row per section. A started part is only saved once it has at least one cost line (description, material or operation) — so parts left untouched stay "not costed" rather than becoming ৳0 estimates, and are badged "empty — not saved yet". Jobs without parts keep the old single-estimate Create Estimate.
- `update` is all-or-nothing in one transaction; it rejects any estimate whose `rfq_item_id` isn't this job, and never moves an estimate's part link. Validation errors come back as `estimates.N.field` (N = position in the SENT array) and the page maps them to the right part and opens it.

### Deleting a draft cost estimate (`CostEstimateController@destroy`)
- `destroy()` used to delete ANY estimate unconditionally. It now refuses (redirect + flash) unless `deleteBlocker()` returns null: `status` must be `draft`, `approval_status` must not be `pending_approval`/`approved` (a draft that was rejected is deletable), and it must not be linked to a quotation (`quotation_id`). Allowed for the creator, a super admin, or anyone with `edit cost-estimates`.
- Lines and approval rows cascade; an estimate copied from it keeps existing with `source_estimate_id` set NULL.
- UI: trash icon on deletable rows in the Cost Estimates list (`can_delete` per row) and a **Delete** button on the estimate Show page (`canDelete`), both behind `confirm()`. Deleting a part estimate simply leaves that part uncosted in the job roll-up.
- Note: `generateEstimateNo()` takes the max existing number, so deleting the newest estimate lets its number be issued again.

### "Used as Quotation" — the estimate → quotation link (2026-09)
- ⚠️ **An estimate is marked `used` when a quotation is actually created from it, NOT when the button is clicked.** `useAsQuotation()` only opens the quotation form (carrying the kickoff note). It used to set `status = 'used'` right there, so anyone who opened the form and closed the tab left the estimate stranded — history said "Used as Quotation", no quotation existed, and the Show page hid the button on that exact status, with no way back. **Never mark an estimate used from a route that just navigates somewhere.**
- **`cost_estimates.quotation_id` is now actually written**, by `QuotationController::linkSourceEstimate()` at the end of `store()`. The column had existed all along and `deleteBlocker()` + the material-requisition lookup already read it, but **nothing ever set it** — so those checks never fired and "a quotation was made from this" was indistinguishable from "someone clicked once". The form carries it as `source_estimate_id` (`Quotation/Create.tsx` ← the `sourceEstimateId` prop, which used to be passed and then dropped).
- The link **refuses** an estimate that is already tied to another quotation, or whose `rfq_id` isn't the quotation's — so a second quotation can't steal it and nothing cross-links between RFQs. ⚠️ **A standalone estimate (`rfq_id` NULL — costed with no RFQ) is the exception: it ADOPTS the quotation's RFQ**, including the backing RFQ a direct quotation makes for itself. Without that the NULL never matched, so an RFQ-less estimate stayed unlinked and kept offering "Use as Quotation" after a quotation had been made from it.
- **Costing with no RFQ already works** — "New Estimate" on the Cost Estimates list opens the form with no RFQ, and `cost_estimates.rfq_id` / `rfq_item_id` / `customer_id` are all nullable (`company_name` carries a walk-in party). Verified end to end: the form opens, it saves, Show renders, the PDF renders, and Use as Quotation carries it into a direct quotation.
- **The Show page gates the button on `quotation_id`, not on the status string** — it shows **View Quotation** when linked, **Use as Quotation** otherwise. Gating on `status !== 'used'` is what made the dead end unrecoverable.
- Migration `..._000039_repair_cost_estimates_stuck_as_used` fixes rows already stranded: if a quotation exists on the same RFQ it links it (and it stays `used`), otherwise it restores the status from the revision snapshot taken **just before** the `used_as_quotation` event. ⚠️ It restores rather than guessing because `status` decides whether an estimate is the **effective** one for its part (`effectiveEstimate()` = newest non-draft), and that feeds the job total a quotation is priced from.

### Copying a costing (don't re-key the same job type)
- **"Copy from Existing"** button on the estimate form opens a searchable picker of past estimates (`GET api/cost-estimates/copy-search?q=`, matches estimate_no / job_name / company_name / part_no / customer, and only returns estimates that HAVE lines). Selecting one calls `GET api/cost-estimates/{costEstimate}/copy-source` and pulls in the cost structure + all lines.
- **What is copied:** `overhead_pct`, `vat_pct`, `tax_pct`, `times_multiplier`, `extra_cost`, all cost lines, and the sizes *only if this estimate has none yet*.
- **What is NOT copied** (it belongs to the job being costed): job_name, customer, job_quantity, part_no, grand_total_override, and every RFQ/part link.
- **Rates are refreshed, never copied blindly** — `repriceLines(lines, group)` re-reads each material's current `rate_per_kg` and each operation's rate for the CURRENTLY selected pricing group. An old estimate's rates are historical. This helper is shared with the existing AI "Fill from Similar Job" flow, which used to inline the same logic.
- This is distinct from the AI auto-suggest (`find-similar`), which guesses a match from the typed job name; the copy picker is the explicit "I know which one I want" path.
- ⚠️ There is **no duplicate-estimate action**, deliberately: the form has no UI to change an estimate's `rfq_item_id`/`rfq_item_part_id`, so a duplicated row would be stuck on the source's part. Copying INTO a new estimate (whose target is already correct) sidesteps that.

### Approval: per-estimate OR job-wise (the preparer chooses)
- Both routes exist and neither replaces the other:
  - `POST cost-estimates/{costEstimate}/submit-approval` — just this estimate, `approval_batch` stays NULL.
  - `POST cost-estimates/job/{rfqItem}/submit-approval` (`submitJobForApproval`) — every part estimate of the job goes in together under one shared `cost_estimates.approval_batch` uuid.
- Job-wise submit only takes each part's **effective (newest)** estimate, so superseded revisions are never sent, and it **skips** estimates already in approval rather than duplicating their chain (it says how many it skipped).
- **A decision applies to the whole batch.** `approveEstimate` / `rejectEstimate` / `requestChangesEstimate` all loop over `CostEstimate::approvalBatchMembers()` (just `[$this]` when `approval_batch` is NULL), so one click decides every part estimate submitted with it. Siblings the approver already actioned are skipped, not failed. Request-changes also clears `approval_batch` — resubmitting is a fresh decision.
- Each estimate still keeps its own `cost_estimate_approvals` rows, so the PDF signatory grid and `ApprovalChainLabels` are untouched.
- The chain builder was extracted to `CostEstimateController::buildApprovalChain()` — both submit paths use it; don't inline it again.
- UI: the estimate Show page offers **Submit** and (for a part estimate whose job has >1 submittable estimate) **Submit Whole Job (N)**, warning in the confirm if some parts are uncosted. When `batchSize > 1` an indigo note tells the approver their decision covers all N.
- ⚠️ **`approval_status` was missing from `CostEstimate::$fillable`** — every `update(['approval_status' => …])` was silently dropped by mass-assignment protection, so estimates never left `not_submitted` (Submit stayed clickable and could stack duplicate chains). Fixed; keep it in `$fillable`.


### A whole RFQ's estimates go for approval together (2026-12-26)
> BITAC: *"ekta rfq er under 3ta item ase, ami 3ta item er cost estimate ready kore rfq dhore 3ta cost estimate ek sathe pathai dilam, approver ra dekhbe rfq#... er cost estimate asse, vitore duke 3ta estimate pabe."* Their choices: **one decision for all** (request changes sends all back), and **no forced per-estimate review**.

- **RFQ page → Jobs card** has a bar: *N cost estimates · K not sent yet (৳…) · awaiting · approved*, **Send all for approval (K)** and, while they are in approval, **Review together**. `RfqController@show` ships it as `estimateApproval`.
- **`POST cost-estimates/rfq/{rfq}/submit-approval`** (`submitRfqForApproval`) — the same `approval_batch` mechanism as the job-wise submit. **`CostEstimateController::rfqCandidates($rfq)`** picks what goes: per job, every part's `effectiveEstimate()` when the job is costed part by part, else the newest whole-job estimate (`itemLevelEstimates`) — the same choice `jobCostBreakdown()` makes, so what is approved is what the quotation is priced from. Only `not_submitted` ones go; uncosted jobs / parts are named in the confirm and the flash.
- **`sendBatchForApproval()`** is the one batch writer (job-wise submit uses it too): chain on each, shared uuid, ONE notice to level 1, revision per estimate.
- **`GET cost-estimates/batch/{uuid}`** (`batch`, page `CostEstimate/BatchReview.tsx`): header (RFQ / job, client, prepared by, total of all), each estimate as a collapsed card (Expand all) with its lines, the cost build-up, Open estimate and PDF; the chain and **Approve all N / Request changes / Reject** in a sticky side card. `decideOn` = a member where the viewer's row is on turn — posting to it decides the batch (approve / reject / request-changes already loop `approvalBatchMembers()`).
- **`CostEstimateController::batchUrl($e)`** = the batch page when the estimate has company, else the estimate. Every notice in the flow links there: submission, the next level after an approval, and the preparer's approved / rejected notice — **one per preparer per batch**, not one per estimate. A batch **sent back** has no page any more (the batch is cleared), so it redirects to — and the notice links to — the **RFQ**.
- **My Approvals** shows a batch as **one row** ("RFQ #45 · 3 estimates", summed amount, built from the whole batch even when the search matched one member) linking to the batch page; its Approve decides all. **`PendingApprovalsController::estimateDecisions($query)`** counts decisions (a batch once) for the tab counts and the dashboard's *Cost estimates to approve*.
- Estimate page: the batch note reads "Sent for approval together … all N" with **Review all N together →**.
- Verified inside a rolled-back transaction on RFQ #45 (3 jobs, chain of 2), 27 checks + the job-wise submit.

## ✍️ Signatures — multiple per user, picked when signing (2026-09)

> A signature image is the WHOLE block. Read this before touching any signature.

- **What is uploaded is a scan of the entire block** — the pen stroke *with* the name (Bangla), designation, centre, email and phone printed under it. So **documents print the image and nothing else**. Typing those lines under it as well printed everything twice.
- ⚠️ **The image is sized by WIDTH only, never height.** It is a whole block — pen stroke plus four or five lines of name/designation/contacts — so pinning a height squashed all of that into ~17mm and the writing came out unreadable (and only ~23mm wide). `imageMaxWidthPt` is the width it prints at; the height follows the scan's own proportions. ~180pt / 63mm on a quotation, which matches the printed original. `blankHeightPt` only sizes the empty space when there is NO image.
- **`App\Support\SignatureBlock::html()` is the one renderer.** Image present → image alone. **No image → the typed lines**, so an unsigned document still names who it is for. **Role labels** (`Prepared By` / `Checked By` / `Approved By` / `Issued By` / `Inspector`) are the office speaking, not signatory details, and always print. Don't hand-roll a signature block again.
- ⚠️ **A drawn signature is only a squiggle** — the pad at approval/issue time captures no name or designation, so a document signed that way names nobody. The picker says so. If that becomes a problem, the fix is a per-signature "details are in the image" flag, not un-picking image-only.


### Where they live
- **`user_signatures`** (`user_id`, `label`, `path`, `is_default`) replaces the single `users.signature_path`. The migration copies every existing signature across as that user's default. The old column is **read-only fallback** — nothing writes it.
- **`User::signatureAbsolutePath()` kept its name and meaning** and resolves the **default** signature, so all eight PDF sites that already called it work unchanged. `User::signatures()` / `defaultSignature()` / `signature_url` all go through the new table.
- **`UserSignatureController`** is behind both the profile routes (`profile.signatures.*`, your own) and the admin ones (`admin.users.signatures.*`, anyone, needs `manage users`). Invariants live there: exactly one default per user, the **first upload becomes the default**, deleting the default **promotes a survivor**, max 6.
- ⚠️ **Deleting a signature does NOT delete its file while a document points at it.** `UserSignature::deleteWithFile()` checks `quotation_approvals` / `cost_estimate_approvals` / `gate_passes` (both columns) / `rfq_letters` / `users` first — a blind unlink would blank a document that was already signed.
- UI is `Components/SignatureManager.tsx` on **Profile → Signatures** and **Admin → Users → edit**. The admin *create* form keeps one optional upload (the manager needs a user id). `ProfileController@updateSignature` + `POST /profile/signature` were **removed** — they were the single-signature path.

### Picking one when you sign
- `Components/SignaturePicker.tsx` shows the signer's blocks (default preselected) plus "draw one now". Used in **four** places: **quotation approve**, **cost estimate approve**, **gate pass issue + approve**, **RFQ letter issue**.
- The request carries **`user_signature_id`** (a saved block) or **`signature`** (a drawn data URL) — never both. **`App\Support\SignatureResolver::resolve()`** turns either into a path.
- ⚠️ **Documents store the PATH, not the id**, so renaming or deleting a signature later can never change a document that already went out.
- **It refuses an id that isn't the signer's**, so nobody can stamp another officer's signature by guessing a number. On an **RFQ letter the owner is the chosen signatory, not the person filling the form** — letters are routinely prepared by one person and signed by another, so `formProps` ships each signatory's own blocks with them rather than reading `auth.user.signatures`. ⚠️ The check **casts before comparing**: a signatory id from a form arrives as a string and a strict `===` silently refused every legitimate signature.
- `auth.user.signatures` is shared globally in `HandleInertiaRequests`, so no page ships its own copy (the letter form is the one exception, above).
- A **batch cost-estimate decision resolves its signature once**, before the loop — one decision, one image, not N identical copies.

## 📝 Official Letters, Quotation Pricing & Email (2026-06)

> Conventions hammered out over many iterations — read before touching these areas.

### PDF letterhead (`app/Services/BitacLetterhead.php`)
- Renders the header/footer of **every** PDF in the system (quotation, cost estimate, gate pass, op sheet, challan, invoice, QC, work order, RFQ letter). mPDF, not DomPDF — DomPDF can't shape Bangla যুক্তাক্ষর.
- The header reproduces the **printed BITAC stationery** and must stay that way: national emblem left, BITAC gear right, and five centred lines — centre name (19pt, **violet `#5b2d90`**), শিল্প মন্ত্রণালয় (11pt, **red `#c00000`**), গণপ্রজাতন্ত্রী বাংলাদেশ সরকার, the address, then `ফোন: … , ওয়েবসাইট : …`. A **rule closes the block** across the full width (1pt, the centre's `letterhead_color`) — the printed stationery has it. **No English caption line.** The three text inks are consts (`TITLE_INK` / `MINISTRY_INK` / `BODY_INK`) — features of the stationery, not per-centre branding.
- ⚠️ **Address + contacts belong in the HEADER**, matching the real letterhead. The footer is page numbers only — don't put them back in both. **The top margin is measured, not guessed**: `setAutoTopMargin => 'stretch'` + `autoMarginPadding => 3` make mPDF grow `margin_top` to `margin_header` + the rendered header's real height + 3mm, so the body always starts a fixed **3mm under the letterhead rule** however many lines the centre's address/contacts take. `margin_top` (28) is only a floor. It was a hand-set 44mm, which left ~12mm of dead space between the rule and the first line — don't go back to a fixed number.
- **No watermark.** A faded BITAC gear used to sit behind every page to suggest a preprinted pad; even at 4% opacity it read as a smudge under the text and the real stationery has nothing there. Removed — don't reintroduce it without being asked.
- The website is Latin inside a Bangla line, so it's wrapped in a `tinos` span (`contactLine()`) or mPDF substitutes glyphs.

#### The English letterhead (2026-10-20)
> BITAC: *"চিঠির লেটার হেড বা কোটেশন লেটার হেড বাংলায় যা আছে তাই থাকবে সাথে প্রদত্ত লেটার হেড অনুযায়ী ইংলিশ লেটার হেড সংযুক্ত করতে হবে।"*

- **The Bangla letterhead is unchanged.** Documents in English print an **English letterhead**
  transcribed from BITAC's own English pad (the Biman "Training Details" sheet, 20.09.2026):
  emblem left, gear right, **Bangladesh Industrial Technical Assistance Center (BITAC)** in the
  violet (14pt bold — at 15pt+ "(BITAC)" wraps onto a second line between the logos; measured),
  **Ministry of Industries** in red, then in italic: *Government of the People's Republic of
  Bangladesh* · *116 (kha), Tejgaon Industrial Area, Dhaka-1208.* · *Telephone: … Fax: …
  Website: …* (space-separated groups, as the paper), closed by the same rule.
- **Per-centre `*_en` columns** (migration `..._000075`): `name_en`, `ministry_en`,
  `government_en`, `address_en`, `phone_en`, `fax_en`, edited in a new **PDF Letterhead —
  English** card on Admin → Centres. Dhaka is filled with the sample's exact text; every centre
  gets the standard name/ministry/government lines; only blanks are filled.
- ⚠️ **The title is `name_en`, never `name`.** `name` is the app's short label ("BITAC Dhaka" in
  the centre switcher) — printing it was what the old English header did. Every English line
  falls back to BITAC's standard wording (or `address` / `phone`), so an unfilled centre still
  prints a proper header.
- **Who prints it:** everything that already rendered `'en'` — RFQ letters, the quotation
  forwarding letter and the bill's forwarding letter in English, the work order routing sheet,
  the job QC certificate, operation sheets — plus **the quotation PDF itself**, which gained a
  **বাংলা / English** letterhead choice on Quotation Show (`/quotations/{id}/pdf?lang=en`; the
  body is already bilingual দরপত্র / QUOTATION; the file name gets `-EN`). **Email to customer**
  now sends the quotation on the same letterhead as the forwarding letter ("Letterhead
  language" toggle, shown even when there is no forwarding letter).
- Verified: the rendered English header matches the sample line for line, and the PDF embeds
  only Tinos (all four styles are registered — the italic/bold-italic lines need them) + Nikosh.

#### Every PDF: বাংলা or English pad (2026-10-20)
> BITAC: *"protita pdf er sathei bangla ebong english pad er option thakbe."*

- **`?pad=bn|en` on ANY request that renders through `BitacLetterhead::render()`** chooses the
  letterhead. It is read inside `render()`, once, so no PDF can be left without the choice and
  none has to remember the parameter. It changes the **pad only** — a letter's `lang` still
  decides its wording, and `pad` overrides `lang` for the letterhead.
- `render()` records what it used in the container (`BitacLetterhead::PAD_USED`), and
  **`App\Http\Middleware\AnnouncePdfPad`** (web, appended) puts it on the response as
  **`X-Pdf-Pad`** (used) and **`X-Pdf-Pad-Default`** (the document's own). It clears the record
  at the start of every request. ⚠️ `renderPlain()` records nothing — **notes, envelopes and
  মূসক ৬.৩ are plain paper and must not offer a pad**; the absence of the header is how the
  popup knows.
- **`PdfPopupModal`** reads the header and shows a **বাংলা প্যাড / English pad** switch (in the
  header bar; its own strip on a phone) that re-requests the same URL with `pad=`. A new
  document starts on its own pad. Verified on quotation, cost estimate, work order sheet, gate
  pass, IED report and receivables (each prints the other letterhead with `pad=`), and that
  office notes and envelopes carry no header.
- ⚠️ **Fixed while there: the popup's Open and Download linked to the request URL**, which
  usually carries `preview=base64` and answers with JSON — Download saved a data file, not the
  PDF. Both now use the loaded blob, with the server's filename (`-EN-pad` / `-BN-pad` appended
  when the pad is not the document's own).
- To get the switch a PDF must open in the popup. Moved into it: the bill's top **View PDF**,
  the **QC inspection certificate**, and the PCD job page's `openPdf` (it fetched the PDF itself
  and handed the popup a blob, which cannot be re-asked for the other pad). The RFQ PDF button
  is still switched off (`false &&`); the Quotation / Cost-estimate **list exports** are
  DomPDF tables with no letterhead.

#### PDF fonts — Tinos (English) + Nikosh (Bangla), 2026-09
- **Every BITAC PDF sets English in `tinos` and Bangla in `nikosh`.** Both are registered in `BitacLetterhead::buildMpdf()` and live in `public/fonts/`. `default_font` is `tinos`.
- **`tinos` IS Times New Roman.** Monotype's own metric-compatible libre clone — advance widths verified identical to `C:\Windows\Fonts	imes.ttf` glyph for glyph. It is used *instead of* the real `times.ttf` because Times New Roman is a licensed Windows/Office font that may not be redistributed in the repo or embedded in generated PDFs; Tinos is Apache-2.0 and sets the same. Don't "fix" this by dropping in times.ttf.
- **`nikosh`** is the Bangladesh government's standard Bangla face (BCC). Its fontdata entry carries **`'useOTL' => 0xFF`** — that flag is what actually shapes Bangla. Without it mPDF lays codepoints out in order and যুক্তাক্ষর / matra placement come out wrong. **Any Bangla font added here needs `useOTL`.**
- ⚠️ **`autoLangToFont` is `false` and must stay false.** mPDF's language table maps Bangla → `freeserif` and applied that *over* the requested `font-family`, so PDFs silently carried a third face and Bangla set inconsistently. Off, our `font-family` wins; Bangla with no `font-family` falls through `useSubstitutions` to `backupSubsFont` (`nikosh`, which brings its own `useOTL`). Verified: a rendered quotation / cost estimate / RFQ / forwarding letter now embeds **only** Tinos + Nikosh.
- `siyamrupali` stays registered as an **alias pointing at Nikosh.ttf**, so stored rich-text (terms, letter bodies) written before the switch still reprints in the current face. `dejavusans`/`dejavusansmono` no longer appear in any PDF — a document is set in one face, including the memo/job/part number columns that used to be mono.
- ⚠️ **Bangla is picked up by CSS class, not by substitution.** `stylesheetCss()` carries **`.bn, .lang_bn { font-family: nikosh; }`**. `.bn` is ours; **`.lang_bn` is mPDF's** — `autoScriptToLang` wraps every run of Bengali script it finds in `<span lang="bn" class="lang_bn">`, so Bangla typed into an otherwise English field (a job description, a customer name) lands in Nikosh too. **This rule is load-bearing:** `backupSubsFont` substitution does **not** apply OpenType, so without it such text printed *unshaped* — যুক্তাক্ষর broken — even though the right font was picked. Proven by rendering the same string three ways (explicit `.bn`, bare `<div>`, table cell): only the explicit one shaped until `.lang_bn` was added; all three match now.
- On screen, `resources/css/app.css` declares a `Nikosh` `@font-face` and **Admin → Centers** previews the letterhead fields in it, so what the admin types looks like what prints.
- **Quotation PDF title** is **দরপত্র** centred over **(QUOTATION)** — the Bangla line then the English in brackets. **No box or rule around it** (one was tried and removed; don't add it back). A revision reads **পুনঃদরপত্র / (RE-QUOTATION)**; the revision number still rides at the end of the Ref No. (`…028.51(2)`), never in the title.
- **The numbered terms (দরপত্রের শর্ত সমূহ) are numbered in Bangla digits** — ১. ২. ৩. — via `App\Support\BanglaDigits::from()`, the one place that knows the 0-9 ↔ ০-৯ mapping (`OfficialLetterRenderer` uses it too; it used to hold a private closure). ⚠️ Bangla digits are Bengali codepoints, so **whatever prints them needs the Bangla face** — that number cell carries `font-family: nikosh` explicitly. Tinos has no ০-৯.
- The **Ref No.** label (was "Memo No.") is the top-left of every official letter — `OfficialLetterRenderer` (`$L['memo']`) and the quotation PDF's own memo block. The UI labels on Quotation Create/Show and RFQ Letter Create were renamed to match. The Bangla label stays `নং-`.
- Everything else is **per-centre data** on `centers` (`name_bn`, `ministry_bn`, `government_bn`, `address_bn`, `phone_bn`, `website`, `logo_left_path` = emblem, `logo_right_path` = gear), editable under **Admin → Centers**. `letterhead_color` drives the rule under the block; `caption_en` now only feeds the public portfolio site.

### Official letter format (one renderer for all letters)
- **`app/Services/OfficialLetterRenderer.php`** `buildHtml($d, $lang)` is the SINGLE source of the BITAC letterhead letter body (Bangla + English). Used by the quotation **forwarding letter** and the standalone **RFQ letters** — never re-implement the HTML.
- Layout: Ref No (top-left) / Date (top-right) → Subject → customer Ref → body (justified, no indent, salutation lives in the body) → recipient bottom-left + signatory bottom-right.
- ⚠️ **A signed letter prints the signature image ALONE** — no "Yours faithfully / আপনার বিশ্বস্ত" above it and no **"পক্ষে / For — পরিচালক (কেন্দ্র প্রধান) / Director (Centre Head)"** under it (BITAC, 2026-09-30): the uploaded block already says it. Only an **unsigned** letter prints those two lines around the typed name. Applies to every letter through `OfficialLetterRenderer` — quotation forwarding letter, RFQ letters, the bill's forwarding letter.
- **Signatory ink colour = `#a349a4`** (purple) everywhere (cost estimate, quotation PDF, letters). Labels stay black.
- Bangla = `font-family: siyamrupali` + Bangla digits; English = default font.
- Re-quotation: title is just "RE-QUOTATION" (no `(n)`); revision number appended to the END of the Ref No → `…028.51.(2)`.

### Stakeholder forms go to CLIENTS (2026-09)

- ⚠️ **There is no stakeholder directory.** BITAC's stakeholders *are* their customers, so the separate `stakeholders` table, its model, controller, routes and pages are **gone**. Invitations and responses carry `customer_id`; `StakeholderFormController::distribute` lists **active customers that have an email** (there is nowhere to send the link otherwise), showing the contact person as the name and the company as the organisation.
- The old six categories (Government/Ministry, Academic Partner, Industry Body, Internal…) are replaced by the customer's own **type** (`government` / `private` / unspecified). Anyone who was in the directory but is NOT a customer — a ministry official, an academic partner — no longer has a record to be invited from; that was BITAC's call.
- ⚠️ **Old answers were not orphaned.** The migration matched invitations and responses to customers **by email**, and for anything unmatched copied the person's name and organisation into the `anonymous_*` columns that already existed for public submissions — so every past answer still shows an author. `StakeholderFormResponse::display_name` reads client → invitation's client → `anonymous_name` → "Anonymous".
- ⚠️ That migration is a good example of the **index/foreign-key ordering trap** (the third time in this codebase): the old `(form_id, stakeholder_id)` unique backed the `form_id` foreign key, so the replacement `(form_id, customer_id)` had to be created first; then the stakeholder FK; then the old unique; and only then the column — MySQL will not drop a column an index is still built on. It is idempotent, because a half-applied run cannot be rolled back.

### RFQ Letters module (IED → "Letters")
- Table `rfq_letters`, `RfqLetterController`, `Pages/RfqLetter/{Index,Create}.tsx`. Issue an official letter against an RFQ (RFQ optional — selecting it auto-fills customer ref + recipient). **Direct issue, no approval. Signatory is selectable.** PDF in BN & EN. Entry: "Issue Letter" button on RFQ show + Letters index.
- **Duplicate** (`POST rfq-letters/{rfqLetter}/duplicate`, copy icon on the Letters list) copies a letter into a fresh draft and opens it — the same letter goes out repeatedly with a different recipient or a line changed. It carries the subject, body, recipient block, customer ref, signatory and customer. ⚠️ It deliberately does **not** carry the letter's identity: `letter_no` is left blank (every letter takes its own number from the register — reusing one would put two letters on the same reference), the date is today, status is `draft`, `issued_at`/`emailed_at` are null, and **`signature_path` is null** — carrying the snapshot across would put the signatory's signature on a letter they have not seen. The source is never touched.

### Production-letter registers — আগত / প্রেরিত চিঠির রেকর্ড (2026-10-31)
> BITAC: *"IED ও PCD বিভাগে উৎপাদন সংক্রান্ত চিঠির জন্য বিভাগে দুটি নতুন ট্যাব এড করতে হবে। ১. আগত চিঠির
> রেকর্ড ২. প্রেরিত চিঠির রেকর্ড।"* — ক্রমিক নং · প্রেরক · প্রাপক · স্মারক নম্বর · তারিখ · মন্তব্য, and for
> the sent register ক্রমিক নং · প্রাপক · প্রেরক · স্মারক নম্বর · তারিখ · মন্তব্য.

- A **register kept by hand** — not generated from the RFQ letters (those are BITAC's own issued
  letters, a different thing). **One table, `letter_registers`** (`desk` ied|pcd, `direction`
  in|out, `sender`, `recipient`, `memo_no`, `letter_date`, `remarks`, optional scanned letter
  `file_path`/`file_name`, `created_by`; `HasCenter`; migration `..._000093`), `LetterRegister`,
  **one controller** `LetterRegisterController`, page `LetterRegister/Index.tsx`.
- Routes **`/{ied|pcd}/letters/{incoming|outgoing}`** (+ store / update / destroy / `{entry}/file`):
  the desk is a **route default**, each desk's pair behind its own permission — IED `view rfqs`,
  PCD `view pcd-inbox|review pcd-inbox`. ⚠️ An entry is reached only through its **own** desk and
  register (`own()` → 404), so neither desk can read or change the other's by id.
- **Column order follows BITAC** — the received register leads with প্রেরক, the sent one with প্রাপক
  (table, phone cards and the form all read `cols`). The **Sl is the row's place in the list**
  (paginator `from`), not stored. Search (sender / recipient / memo / remarks), date range, 20 a page
  with page links, and an আগত | প্রেরিত switch on the page. **One menu entry per desk, "Documents
  Register"** (BITAC, 2026-11-01 — it replaced the separate Incoming / Outgoing Letters items; IED
  beside Letters, PCD before Notes): it points at **`/{ied|pcd}/letters`**, a redirect to the আগত
  register behind the desk's own permission, so the entry lights for either register (the sidebar
  matches by "URL starts with"). The page's header and eyebrow read "{desk} · Documents Register".
- The scan goes on the **private `local` disk** (`letter-registers/{id}`), served only through the
  desk's own `file` route with `nosniff`. Anyone at the desk records or edits; **only whoever recorded
  a letter (or the super admin) deletes it**.
- Transactional → `TABLES_TO_WIPE` + `Reset.tsx`, and `letter-registers` in
  `PRIVATE_STORAGE_DIRS_TO_WIPE`. Verified on a copy, 17 checks.
- **A letter issued from IED → Letters enters IED's প্রেরিত register by itself** (BITAC,
  2026-10-31). `letter_registers.rfq_letter_id` (unique, **cascade** — deleting the letter
  removes its entry; migration `..._000094`, which also enters every letter already issued).
  An `RfqLetter` **`saved`** hook calls `LetterRegister::syncFromRfqLetter()` whenever the
  letter is not a draft, so issuing (create, update, email) and every later edit follow; a
  draft is not entered. Mapping: memo = `letter_no`, date = `letter_date` (else `issued_at`),
  recipient = `recipient_block` on one line (else the customer), sender = signatory + designation
  (else "IED, BITAC"), remarks = subject, `created_by` = the letter's.
  - ⚠️ **Such a row is the letter's, not the register's**: `update` / `destroy` refuse it
    (redirect + flash, even for the super admin); the list badges it **From Letters**, its clip
    opens the letter PDF (`/rfq-letters/{id}/pdf?preview=1`) and the pencil becomes a link to the
    letter. Hand-kept rows are unaffected. Verified on a copy, 19 checks + the migration both ways.

### Notes — every department, signed in order (2026-09, reworked 2026-10-20)
> An **internal** note on plain legal paper. BITAC (2026-10-20): every department writes them,
> each is signed by its chain, the centre head passes it, and it comes back to print.

- Table `office_notes` (+ `office_note_approvals`), `OfficeNote`, `OfficeNoteController`,
  **`App\Services\NoteWorkflow`** (all the rules), `Pages/OfficeNote/{Index,Create,Show}.tsx`.
  Routes gated **`permission:use notes`** (migration `..._000076` + both role seeders) — held by
  every department's roles. **Menu:** Notes + Envelope are the **last two IED items** (BITAC's
  order); Notes is also the last item of **PCD**, **Production** and **Quality**, each gated on
  *belonging* to that department (never on `use notes`, which would put a one-item group in
  everyone's sidebar). A super admin sees it in each group.
  - ⚠️ **The centre head belongs to no department**, so every one of those links was invisible
    to them — reported straight back: they logged in and could not find the notes they had to
    sign. A **Centre Head** group (first in the sidebar, gated `head notes`) carries **Notes to
    sign** (`/office-notes?tab=awaiting`) and **All notes**.
  - **Sidebar badges now work.** `badgeKey` had been declared on items for months and nothing
    rendered it. `HandleInertiaRequests` shares a lazy **`navBadges`** prop
    (`notes_awaiting` = `count(NoteWorkflow::awaitingIds($user))`) and `SidebarSubItem` shows an
    amber count beside any item whose key has a number. Every Notes link carries
    `notes_awaiting`. Other declared keys (`pending_ied_work_orders`, …) still have no number
    shared, so they show nothing — add them to `navBadges` to light them up.
- **A note belongs to a department** (`section_id`); `department_name` prints after
  "বিভাগঃ" — defaults to `NoteWorkflow::departmentLabel()` (IED → আই.ই.ডি, PCD → পি.সি.ডি,
  CNC → সিএনসি, CASTING → ফাউন্ড্রি, …), editable. A person may only write for **their own
  department** (`departmentsOf()`: where they are posted — a bench counts as its shop — plus
  IED by `view rfqs` and PCD by `view pcd-inbox` / `review pcd-inbox`, since most staff have no
  `section_id`); the server refuses another. Whoever sees every note may pick any.
- **The chain** (`stepsFor()`):
  - **IED / PCD:** প্রস্তুতকারী → নির্বাহী প্রকৌশলী → কেন্দ্র প্রধান
  - **everyone else** (shops, Stores, QC): প্রস্তুতকারী → নির্বাহী প্রকৌশলী → নির্বাহী প্রকৌশলী (পি.সি.ডি) → কেন্দ্র প্রধান —
    i.e. every note except IED's and PCD's own reaches the centre head **through PCD**.
- **Who signs a step is a POOL worked out when it is that step's turn, not stored** (`pool()`),
  so giving someone a role takes effect on notes already waiting: IED / PCD XEN = the
  `Executive Engineer (IED|PCD)` role; a shop's XEN = `ShopAssignment::xenIds()` (`assign
  shop-jobs`); PCD step = `Executive Engineer (PCD)`; centre head = **`head notes`**, held by the
  new **`Centre Head`** role. ⚠️ **Nobody held a centre-head role before this** — until somebody
  is given `Centre Head`, **`management` signs for the centre head** (`headIsStandIn()`, and the
  note page says so). Pools are limited to the note's centre (or no centre).
- ⚠️ **A step with nobody to sign is SKIPPED, with the reason shown** (e.g. Stores has no XEN; no
  Executive Engineer (PCD) assigned yet) — the PCD-release rule: a gate with nobody behind it must
  not hold the work up. A step whose signer **is** the preparer is skipped too (they signed as
  preparer). Skipped steps print nothing. ⚠️ Set a skipped row's status by **assignment** —
  `$row += [...]` kept the existing `'status' => 'pending'` and the note waited for ever on a step
  nobody could sign (caught by the test).
- **Flow:** draft → **submit** (the preparer's **default signature goes on automatically**,
  `preparer_signature_path`) → each step **signs** (SignaturePicker, their own blocks; remarks
  optional) or **sends back** (reason required) → `returned` → the preparer edits and submits again,
  and **everyone signs afresh** (the chain is rebuilt). When the centre head passes it →
  `approved`, the preparer is notified that it is back and can be printed. Each turn notifies that
  step's pool. Only the preparer edits, and only a draft or a returned note; only a draft deletes —
  a submitted note stays on the register.
- **Who sees a note** (`scopeVisible()` / `canSee()`): the centre head, management and super admin
  see all; others see their department's, their own, any they signed, and any waiting on them. The
  list has an **All notes / Waiting for my signature** switch with a count, plus status and
  department filters.
- **The PDF** (`renderPlain`, legal paper, **no letterhead**): top, centred — the centre's
  `name_bn` (or `name_en`), its `address_bn` (or `address_en`), **বিভাগঃ {department}**; then
  নং / তারিখ, প্রতি, বিষয়, body; then the **signatures left to right in chain order** (image,
  rule, label, name, date) and the **centre head's comment** under them. The old "অফিস নোট"
  title is gone. ⚠️ The rule under each signature is a **table-cell border in its own row**, with
  narrow empty gap columns — a border on a `<div>` in a cell is drawn the width of its text, and
  mPDF ignored `cellspacing`, joining the rules into one line.
- The body is **sanitised on save** now (`LetterHtml::sanitize`) — the note page renders it.
- **Duplicate** copies department, subject, body and recipient into a fresh draft; no number, no
  signatures. `office_notes` / `office_note_approvals` are transactional (Reset).

### Envelope printing (IED → Envelope, 2026-09)
- **Nothing is stored — there is no envelopes table.** An envelope is not a document; it is the same two addresses on a different piece of paper, and the letter or note it travels with is already on record. `EnvelopeController@index` renders the form, `@pdf` renders the envelope straight from the query string. Don't "improve" this by persisting envelopes.
- **Sizes live in `config/envelopes.php`** — key → `label`, `size` (mm), `to_pt`, `from_pt`. ⚠️ The four entries are **provisional** (9″×4″, 10″×4.5″, 10″×12″, 12″×16″); BITAC will confirm what they actually buy. Correcting that file is the whole change — the picker, the size swatch and the PDF all read it. A big document envelope needs bigger type than a letter envelope, which is why the point sizes are per size and not global.
- Uses `BitacLetterhead::renderPlain()` with the chosen `format`, so Bangla shaping comes along for free. From top-left (small, optional national emblem from the centre's `logo_left_path`), To in the lower-right half (large, bold) with an optional **Reference** line under it so a returned envelope can be traced back. BN + EN; switching language swaps the prefilled sender block unless it has been overtyped.
- **Two entry points, both asked for:** the standalone page, and an envelope icon on each row of **Letters** and **Notes** (`/envelopes?rfq_letter=N` / `?office_note=N`) which prefills the recipient and the Ref No. A letter with an empty `recipient_block` falls back to the customer's name and address — the same thing the letter itself prints.
- ⚠️ **Decoding a PDF to check its text: mPDF writes letter-spaced runs as a `TJ` array, not `Tj`.** A `Tj`-only reader loses them silently and it reads as "the text is missing" when it is on the page — that is exactly what happened to the To/From labels here. The scratchpad decoder handles both.

### The bill's forwarding letter, and the three that travel together (2026-09)
- **Billing & Accounts → a bill → Forwarding Letter** (`invoices/{invoice}/letter`, page `Invoice/Letter.tsx`, PDF at `/letter/pdf?lang=bn|en`). Same columns and same meanings as a quotation's, so **`OfficialLetterRenderer` renders both without knowing which it has**: `memo_no`, `forwarding_letter_subject`, `forwarding_letter`, `recipient_block`, `customer_ref_no`/`_date`, `signatory_user_id`, `signature_path`, `letter_issued_at`.
- The Bill page shows a **Documents that travel together** card — forwarding letter · bill · মূসক ৬.৩ — each with its PDF, and **Send to customer** attaches all three (`POST invoices/{invoice}/email`, `DocumentMail`). The **bill always goes**; the letter and the challan go when they exist and the sender asked — a bill with no challan raised yet must still be sendable.
- ⚠️ **`letter_issued_at` is stamped once and never re-dated**, and a save that picks no signature block **keeps the existing `signature_path`** — fixing a typo must not un-sign or re-date a letter that has gone out.
- ⚠️ **The letter endpoint is a full save, not a patch.** The form posts every field, so an omitted field genuinely means "cleared". Don't PUT a subset.
- `InvoiceController@downloadPdf` gained `?preview=base64`, so `PdfPopupModal` can show the bill and `email()` can reuse the generator instead of a second copy of it.

### The Accounts Officer signs the bill (2026-10-04)
> BITAC: once a bill is generated the accounts desk signs it, and that signature prints on the bill itself.

- **Sign Document** on the bill page (`POST invoices/{invoice}/sign`, `DELETE` to take it off) opens `SignaturePicker` with the signer's own saved blocks, default preselected. Gated by **`permission:create invoices`** — the desk that raises a bill is the desk that signs it, so no new permission. `canSign` is a prop on `Invoice/Show`.
- ⚠️ **It does NOT reuse `signature_path` / `signatory_user_id`.** Those are the **forwarding letter's** (migration 000049), signed by whoever sends the bill out — often a different officer on a different day. The bill carries its own **`accounts_signature_path` / `accounts_signed_by` / `accounts_signed_at`** (migration 000056), or saving the letter would silently re-sign the bill.
- The **PATH is stored, not the `user_signatures` id**, per the signature convention — deleting a block later cannot blank a bill that has gone out. `SignatureResolver::resolve()` does the work, so **picking another officer's block is refused** and falls back to the signer's own default; signing with nothing picked uses the default too.
- The PDF prints it through **`SignatureBlock::html(..., 150pt, 'left')`** in place of the blank space above the **Accounts Officer** rule — image alone, width-sized only, the role label under the rule still prints. Unsigned bills keep the blank so the layout doesn't shift. Verified by counting the pictures in the rendered PDF: 2 (emblem + gear) unsigned → 3 signed → 2 again after removing.
- **Removing is allowed** (`unsign`, behind `confirm()`), because signing the wrong bill or with the wrong block must not be a dead end — the figure is unchanged and it can be signed again. Refusals are redirect + flash.
- ⚠️ Found while here: `Invoice::$fillable` lists **`due_date`, `issued_date`, `payment_terms`** but the `invoices` table has **no such columns** — so the bill page's "Due date" was always blank and any `create()` passing them throws. The due date is **derived** now (see the payment ledger below); the stray `$fillable` entries remain.

## 💵 The payment ledger — advance, part payments, deductions, security (2026-10-04)

> ⚠️ **READ BEFORE TOUCHING ANYTHING ABOUT WHAT A CLIENT OWES.** A bill used to be settled all-or-nothing by `invoices.paid_amount` + a "Mark as Paid" button. BITAC's clients pay an advance before the job, then the due in instalments, and **cut security and tax out of the payment itself**.

### `App\Services\PaymentLedger` is the ONLY place these figures are derived
Three rules, each with a way of being got wrong:

1. **A recoverable deduction does NOT settle the bill.** Security withheld is BITAC's money in the client's hands — it stays in the dues until a release brings it back. **Tax deducted at source DOES settle**, because it reached the treasury on BITAC's behalf against a challan. Get this backwards and either no bill is ever payable, or every retention vanishes from the dues.
2. **An applied advance is not cash.** The `advance` row was the cash; the `advance_applied` row that spends it only moves the pool. Summing both counts the same taka twice.
3. **`invoices.status` is derived, never typed** — kept as a column so lists stay fast, rewritten by `syncInvoiceStatus()` after every change. New status **`partially_paid`** (`status` is already `varchar(30)`).

```
bill settled  = Σ over its payments of (gross − recoverable deductions)
bill due      = total_amount − settled
security held = Σ recoverable deductions − Σ released
cash received = Σ net over kinds ≠ advance_applied
```

### `payments.kind` is what keeps it honest — every row moves cash OR the pool, never both
| kind | cash in | settles a bill | pool |
|---|---|---|---|
| `advance` | ✅ | ❌ | + |
| `against_bill` | ✅ | ✅ | |
| `advance_applied` | ❌ | ✅ | − |
| `security_release` | ✅ | ✅ | |

⚠️ **This is why there is no allocation table.** An advance is taken against the **job** (`work_order_id`, `invoice_id` NULL), and because partial delivery means one job raises **several** bills, applying it writes an `advance_applied` row per bill. `advanceFor($wo)` = Σ`advance` − Σ`advance_applied`, and `applyAdvance` refuses more than is available or more than is due.

### Tables (migration `..._000057`)
- **`payments`** — `customer_id` (required, **`restrictOnDelete`**), `work_order_id`, `invoice_id`, `payment_no` (auto via `Payment::suggestNo()`, **editable + unique**, the gate-pass convention), `kind`, `paid_on`, `gross_amount`, `method`, `bank_branch`, `reference`, `notes`, `recorded_by`.
- **`payment_deductions`** — `deduction_type_id`, `amount`, `note`, **`released_by_payment_id`** (the release is itself a payment, so "security still held" is a plain subtraction).
- **`payment_files`** — bank slip / cheque scan / treasury challan, multiple, each with a label. Optional.
- **`payment_deduction_types`** — master, admin-managed at **Admin → Master Data → Deduction Types**, seeded with BITAC's real list (Security, Performance Security, AIT, উৎসে মূসক, Revenue stamp, Bank charge, LD, Rounding). ⚠️ **NATIONAL, no `HasCenter`** — deliberately like `sectors` and unlike `job_categories`, because "security held across BITAC" has to be one comparable figure. A type in use is **deactivated, not deleted**, and flipping `is_recoverable` on a used type **moves the dues on every bill that used it** — the update flash says so.

### ⚠️ The backfill is the risky part (migration `..._000058`)
Every bill already marked paid would have read **unpaid** on deploy, because the due is now derived and the ledger would be empty. The migration writes **one `against_bill` row per already-paid bill** from `paid_amount`/`paid_at`/`payment_method`/`payment_reference`/`payment_notes`/`marked_paid_by` (a bill flipped to paid with no amount = settled in full), then sets `paid` or `partially_paid`. **Idempotent** (skips bills that already have a payment), numbered `RCV-LEGACY-nnnn`, and it writes with raw `DB` so **no "bill paid" notification storm fires on deploy**. Verified by rolling it back and forward over legacy-shaped rows.
- `invoices.paid_amount` / `paid_at` / `payment_method` / `payment_reference` / `payment_notes` / `marked_paid_by` are now a **read-only legacy snapshot** (the `users.signature_path` shape). `syncInvoiceStatus` keeps `paid_amount`/`paid_at` roughly in step so anything still reading them is not lying, but nothing else writes them.
- ⚠️ **"Mark as Paid" is GONE.** The route survives so old links land on a flash, not a 404. Don't reintroduce a one-shot settle button: the status would be undone by the next recalculation, and it cannot express an advance, a part payment or a deduction. `CustomerNotifyService::invoicePaid` moved **into `syncInvoiceStatus`**, firing only on the transition to `paid` — the one place that knows it happened.

### Guards (all redirect + flash, never `abort()`)
- Deductions > the payment → refused (negative cash).
- Settling **more than is due** → refused, naming the due: "record the excess as an advance on the job". A bill that reads overpaid can never balance.
- Deleting an **advance that has been applied** → refused; undo the applications first, or the pool goes negative while the bills stay settled.
- Releasing a retention **twice** → refused. Releasing is **one line at a time**, because the release settles the bill that line was cut from and a payment row points at one bill.
- Deleting a `security_release` un-stamps its deduction automatically (`nullOnDelete`), so the retention goes back to being held.
- **`Admin\CustomerManagementController@destroy` now refuses a client who has payments** — `payments.customer_id` is `restrictOnDelete` on purpose, and without the guard MySQL would throw a raw constraint error instead of saying why.

### Screens
- **Billing & Accounts → Payments** (`/payments`, `PaymentController`) — every receipt, filters (client / kind / method / date range), totals over the **cash kinds only**. Records the one thing with no bill yet: an **advance** against a job. Payments against a bill are recorded from the bill, where the due is.
- **Billing & Accounts → Receivables** (`/receivables`, `ReceivablesController`) — client-wise **Billed / Settled / Due / Overdue / Security held / Advance in hand / Net receivable** + **ageing** (not due, 1–30, 31–60, 61–90, 90+), drill-down per client to every bill and receipt. ⚠️ Deliberately **not** financial-year scoped — what is outstanding is outstanding, the same reasoning as IED's "Jobs in Pipeline"; the buckets are the time dimension.
- ⚠️ **Receivables is centre-scoped on BOTH the list and the drill-down**, and the drill-down's totals are summed from the same bills it lists — calling `PaymentLedger::forCustomer()` there would answer for every centre and the drill-down would exceed its own row. The **customer portal is the opposite case and uses `forCustomer`**: a client sees their whole account wherever the work was done. ⚠️ The portal **dashboard** also reads it (2026-11-02) — its Outstanding Dues summed the full total of `issued`/`acknowledged` bills, and its order tiles counted statuses from an older workflow (`approved`, `in_production` only), so a job at IED, PCD or released to the shops read as no active order.
- **Bill page** — a Payments card (Billed / Settled / Security held / Due tiles, the ledger, Record Payment, inline **Apply advance** when the job has one, **Release** per held retention).
- **Customer Portal** — their own payment history with the deductions, and a true outstanding figure. ⚠️ The portal's totals were SQL that counted a whole unpaid bill as outstanding; with instalments that overstates the debt, so it reads the ledger now.
- Shared frontend: `Components/Payment/RecordPaymentModal.tsx` (live **gross − deductions = cash** / **settles on the bill** sum as you type, default-% prefill per type, attachments with labels) and `Components/Payment/PaymentRows.tsx`.

### The printed report (`/receivables/pdf`, 2026-10-04)
- **`App\Services\ReceivablesReportRenderer`** on the BITAC pad, opened from a **Print / PDF** button through `PdfPopupModal` (`?preview=base64`), `?download=1` to save. The print carries the **same filters** as the screen.
- ⚠️ **`ReceivablesController::build()` is now the one place the figures are worked out** — `index()` and `pdf()` both call it. A printed total that disagrees with the screen is the one failure nobody can explain away, and two copies of that loop is exactly how it happens. Verified by comparing the decoded PDF against the screen's own `totals` prop.
- ⚠️ **Landscape (A4-L).** Seven money columns plus a client name do not fit A4 portrait without wrapping, and a receivables figure that wraps cannot be read down a column. `BitacLetterhead::render()` gained an **`$overrides`** parameter for this (`['format' => 'A4-L']`); the letterhead block is laid out in percentages so it follows the wider page. Verified: `/MediaBox` is 842 × 595pt and no text crosses the 18mm margins.
- **Two tables**, because they answer two questions: *Outstanding by client* (Billed / Settled / Due / Overdue / Security held / Advance in hand / Net receivable) and *Ageing of the dues* per client across the buckets. Clients with nothing outstanding are left out of the ageing table.
- ⚠️ **The ageing totals are computed from the rows that survived the filters.** They used to be summed over every bill before filtering, so searching for one client still printed everybody's ageing — a summary contradicting the table under it. Fixed on the screen too.
- ⚠️ **No ৳ sign inside the figure columns.** The symbol is Bangla script, so `autoScriptToLang` wraps any number carrying it in `.lang_bn` and sets it in Nikosh — that column then sits at a different weight and width from its neighbours. The unit is stated once in the subtitle instead.
- A footnote spells out that **Security held is part of the Due, not additional to it**, that **Advance in hand is the client's money**, and that tax deducted at source is not a due. Without it the columns read as separate debts. Three signature rules: Prepared By · Accounts Officer · Director (Centre Head).
- ⚠️ `receivables/pdf` is declared **BEFORE** `receivables/{customer}` — Laravel matches in registration order, so the other way round `pdf` binds as the customer and 404s. (Third time in this codebase; see the PCD release routes.)

### Delivered vs Received (`/delivered-vs-received`, 2026-10-24)
> BITAC: *"Billing & Accounts এ delivered amount vs payment received এর রিপোর্ট lagbe."*

- `DeliveryCollectionController` (`index` + `pdf`, both through one `build()`), page
  `Payment/DeliveryCollection.tsx`, print `App\Services\Reports\DeliveryCollectionSheet`
  (landscape, on the shared `ReportSheetRenderer`). Menu: **Billing & Accounts → Delivered vs
  Received**, behind `view payments`. Centre-scoped like Receivables.
- Per job, and folded per client: **Delivered value** = quotation `total_amount` × delivered qty ÷
  ordered qty (only `delivered` delivery orders) · **Billed** · **Received** = cash kinds' net
  (`Payment::CASH_KINDS` — bill payments net of deductions, security released, advances; an
  applied advance is NOT cash) · **At source** = non-recoverable deductions (AIT, VAT at source —
  count as paid) · **Security held** = recoverable deductions not yet released · **Gap** =
  delivered value − received − at source (includes held security; negative = advance).
  "Not yet billed" = delivered value − billed, when positive.
- ⚠️ **Delivered value is deliberately not the billed figure** — bills are raised when accounts get
  to them, and that drift is half of what the report shows.
- **Dates filter EVENTS, each by its own date**: deliveries by `delivered_at`, bills by
  `issued_at`, receipts by `paid_on`. No dates = every job to date. A job with nothing in the
  range is left out.
- ⚠️ **A job billed beyond its delivered value is flagged "Billed more than delivered".** Bills
  raised before 2026-11-02 did exactly that — the full quotation on every partial delivery. Bills are
  now priced per delivered line (JobBilling); an **advance bill** still reads as billed beyond delivery.

### Money Receipt (2026-11-01)
> BITAC: *"Billing & Accounts এ Money Receipt নামে একটি ট্যাব রাখতে হবে যাতে কোন প্রতিষ্ঠান নগদটাকা বা চেক দিলে
> তার বিপরিতে মানি রিসিট দেওয়া যায় … প্রতিষ্ঠানের নাম ড্রপ ডাউন মেনু থেকে"* — laid out like their printed
> receipt book (sample: receipt no. 84646, a training fee, ৩০ জন × ২৬০).

- ⚠️ **A receipt book of its own — it does NOT touch the payment ledger** (BITAC's choice): no
  `payments` row, no bill's dues move. Linking a bill (`invoice_id`, must be that client's) is a
  reference only; the form says to record the payment on the bill. Much of what it covers (training,
  testing fees) has no bill at all.
- `money_receipts` (migration `..._000101`), `MoneyReceipt` (`HasCenter`, `METHODS` cash | cheque),
  `MoneyReceiptController`, `App\Services\MoneyReceiptRenderer`, page `MoneyReceipt/Index.tsx`
  (list + form modal + print). Routes **`/billing/money-receipts`** (+ store / `{receipt}` update /
  `{receipt}/cancel` / `{receipt}/pdf`): reading and printing **`view payments`**, issuing, correcting
  and cancelling **`record payments`**.
- **Organisation** from the client dropdown — `payer_name` is a snapshot of its name — or, via "Not
  on the list?", typed. **Receipt No.**: blank → `RCT-DHK-2026-0001` (`DocNumber`, per centre per
  year); a number from the paper book may be typed (**unique**). Purpose (বাবদ), cash or cheque (a
  cheque needs its number; date and bank optional), মারফত, amount, a free **details** line (printed).
- ⚠️ **A receipt is CANCELLED, never deleted** (reason required) — a gap in a receipt book is what an
  audit asks about. It stays listed, struck through, prints with **বাতিল (CANCELLED)**, cannot be
  edited, and drops out of the totals (received / cash / cheque).
- **The print** (`renderPlain`, A4 portrait, no pad): two copies — **প্রাপকের কপি** and **অফিস কপি** —
  with a cut line. Each: রশিদ নং, আলাপনী (centre's `phone_bn`), the centre's `name_bn` + `address_bn`,
  মানি রশিদ, তারিখ, then the book's own words ("… এর নিকট হইতে / অত্র কেন্দ্রের … বাবদ নগদ | চেক নং …
  তারিখ … / মারফত … টাকা … পয়সা কথায় … প্রাপ্তি স্বীকার করিয়া এই রশিদ দেওয়া গেল।"), and blank ruled
  spaces for **কোষাধ্যক্ষ** and **আয়ন ও ব্যয়ন কর্মকর্তা** to sign by hand. Filled-in values print in blue.
- **`App\Support\BanglaWords::taka()`** is the amount in words — "সাত হাজার আটশত টাকা মাত্র", হাজার /
  লক্ষ / কোটি, পয়সা when there are any. The 1–99 words are a table (Bangla has no rule for them).
- ⚠️ Latin inside the Bangla lines (an English client name, a cheque number) is wrapped in Tinos a
  size down, or it towers over the Nikosh around it; the wrapper skips HTML entities (`&amp;`).
  ⚠️ An **em dash in a Nikosh span pulled in core Helvetica** — the cut line's label has none now;
  the sheet embeds only Tinos + Nikosh.
- Transactional → `TABLES_TO_WIPE` + `Reset.tsx` (Payments group). Verified on a copy, 24 checks +
  the migration both ways, and the print looked at.

### AIT Records / VAT Records (2026-11-01)
> BITAC: *"New submenu in Billing & Accounts — AIT records (with upload file), VAT records (with upload file)."*

- What a client **deducted at source** from BITAC's bills: AIT (with the tax deduction certificate)
  and VAT (with the মূসক ৬.৬ certificate / treasury challan). ⚠️ **A register KEPT BY HAND, not
  derived from the payment ledger's deductions** — BITAC's choice; the two can differ.
- **One table, `tax_records`** (`kind` ait | vat, `customer_id`, optional `invoice_id` — must be that
  client's bill — else a typed `bill_ref`, `record_date`, `certificate_no`, `amount`, `remarks`,
  `file_path`/`file_name`, `created_by`; `HasCenter`; migration `..._000099`), `TaxRecord` (`KINDS`
  holds each register's title / certificate label), **one controller** `TaxRecordController`, page
  `TaxRecord/Index.tsx`.
- Routes **`/billing/{ait|vat}-records`** (+ store / update / destroy / `{record}/file`), the kind a
  **route default**; ⚠️ an entry is reached only through its own register (`own()` → 404). Reading
  is **`view payments`** (the menu's gate too), adding / editing **`record payments`**; only whoever
  recorded an entry (or the super admin) deletes it. The list: Sl · Date · Client · Bill No. ·
  certificate · Amount · Remarks, the filtered **total**, search, client and date filters, 20 a page.
- The file goes on the **private `local` disk** (`tax-records/{id}`), served only through the
  register's own `file` route with `nosniff`. Transactional → `TABLES_TO_WIPE` + `Reset.tsx`
  (Payments group), `tax-records` in `PRIVATE_STORAGE_DIRS_TO_WIPE`. Verified on a copy, 17 checks.

### Dates, rounding, access
- ⚠️ **`invoices` has no `due_date` column** (`$fillable` lists one; the column never existed). Ageing and the displayed due date come from `PaymentLedger::dueDateFor()` = issue date + **`CREDIT_DAYS` (30)**. Change that constant, not the call sites.
- `TOLERANCE` is 0.01 — rounding noise, not a debt. A real residue is closed with the seeded **Rounding Adjustment** deduction type, explicitly, rather than a silent threshold.
- Permissions **`view payments` / `record payments` / `delete payments`**, granted in the seeder *and* in migration 000058 (finance-officer gets all three, management gets `view`). ⚠️ **super-admin is deliberately not granted** — `Gate::before` already opens every screen, so the grant would only add notification noise. Deduction types sit behind `manage materials-master`, like sectors.
- `payments` / `payment_deductions` / `payment_files` are transactional → in `SystemResetController::TABLES_TO_WIPE` + `Reset.tsx`, with `payments` in `STORAGE_DIRS_TO_WIPE`. **`payment_deduction_types` is master data and is preserved.**
- ⚠️ Hit again while building: **a `nullable` field that was not sent is ABSENT from the validated array, not null** — `$data['payment_no']` threw a 500 until it became `($data['payment_no'] ?? null) ?:`. Same trap as `DeliveryController@complete`'s `notes`.

### Rich text: tables, and the allow-list that has to match (2026-09)
> ⚠️ **`RichTextEditor` and `App\Support\LetterHtml::ALLOWED` are two halves of one thing.** A tag the toolbar can insert but the allow-list drops is stripped on save and **vanishes from the printed PDF silently**. Change them together.

- The editor gained Word-like controls: paragraph styles and headings, text size, strikethrough, super/subscript, indent/outdent, text colours, links, horizontal rules, undo/redo, and **tables** (insert with or without a header row, add/remove row or column, delete table). Still `contentEditable` + `execCommand`, still no dependency.
- **Table borders are written INLINE by the editor**, not left to a stylesheet, because **mPDF never sees the editor's CSS**. `stylesheetCss()` carries a `.letter-body` fallback so a table pasted in from elsewhere still prints as a table; `OfficialLetterRenderer` and the office-note body both wear that class.
- **One sanitiser for every letter.** `LetterHtml::sanitize()` / `toPrintable()` replaced three copies: `QuotationController::sanitizeLetterHtml`, `RfqLetterController::sanitizeBody` (which had a **narrower** tag list, so a table typed into an RFQ letter was silently stripped while the same table survived in a quotation), and **office notes, which sanitised nothing at all** — a comment claimed the body was "already sanitised on save", which was never true, so a pasted `<script>` went straight into the PDF. Fixed and verified.
- `strip_tags` keeps the attributes of tags it keeps, so the inline `style` on a cell survives; `javascript:` URLs and `on*` handlers are stripped before that.
- ⚠️ **Checking borders in a rendered PDF: mPDF draws them as line strokes (`l` … `S`), not rectangles.** Counting strokes alone proves nothing — the letterhead rule is a stroke too — so compare against the same letter with the table removed (20 vs 3, here).

### Email system (PDF attachments)
- Both RFQ letters and quotations email via a compose modal: **From** (defaults to logged-in user; sets From+Reply-To), **To**, **CC** (comma-sep), **Subject**, **Message** (RichTextEditor → sanitised HTML), attachment language toggle, animated sending overlay.
- Quotation email (`quotations.email` → `emailToCustomer`) attaches **Quotation PDF + Forwarding Letter PDF together** (reuses `pdf()`/`exportForwardingLetterPdf()` via a synthetic `preview=base64` request). Mailables: `RfqLetterMail` (single), `DocumentMail` (multi-attachment).
- **Needs SMTP** — set `MAIL_*` env (in Coolify for prod) or it flashes an error. RichTextEditor now has a Justify button.

### A quotation line carries the whole job description (2026-12-15)
> Reported from production, RFQ #64: *"create & submit for approval button e click korle submit hossena."*

- ⚠️ **The job description had no room**: `rfq_items.job_description` VARCHAR(500),
  `quotation_items.description` and `work_order_items.description` VARCHAR(255). The quotation
  form prefilled the 352-character description, `store()` refused it (`max:255`) and the form
  printed **`items.0.description` nowhere**, so the button looked dead. Had it got through,
  issuing the work order would have failed copying it into `work_order_items` (and IED's
  "convert a quote request to an RFQ" could already overflow the RFQ column).
- **All three are TEXT** (migration `..._000106`) — no practical limit (BITAC: *"Text kore dea
  jaina, tahole kono limit thaklona"*). The rules (RFQ, customer portal RFQ, quotation, Oli's
  description assist) say **`max:20000`** only so a submission stays inside what TEXT holds
  (65,535 bytes ≈ 21,800 Bangla characters) instead of hitting a database error.
- The quotation line description is a **textarea** (line breaks kept — the PDF prints them with
  `nl2br`), each line shows its own error, any other `items.N.*` error is listed under the table,
  and a refused submit **scrolls to the first error** (the buttons are at the foot of a long form).
- Verified on a copy: a 3,250-character description through RFQ item → quotation (to approval) →
  work order line, the quotation PDF renders (3 pages), and the migration rolls back.

### Quotation VAT/Tax model (IMPORTANT — don't add tax "on top")
- Quotation **unit prices are VAT & Tax INCLUSIVE** (mirrors the cost estimate). **Grand Total = Σ line amounts**; VAT/Tax are EMBEDDED and extracted for display only: `base = gross/(1+(vat%+tax%)/100)`. VAT/Tax rates are inherited from the source cost estimate (no manual rate inputs).
- `quotations.show_tax_breakdown` toggle ("Show VAT & Tax to customer"): **ON** → standard tax invoice with **ex-tax line items** + `Subtotal + VAT + Tax = Grand Total`; **OFF** → inclusive line items, Grand Total reads "(incl. VAT & Tax)". Keep 3 calc sites in sync: `store()`, `update()`, `Quotation/Create.tsx`.
- Cost-estimate **`grand_total_override` flows through**: quotation prefills `unit_price = estimate grand_total / job_quantity` so the rounded override is honoured.

### Transactional-data wipe
- `Admin/SystemResetController` (super-admin, "DELETE ALL"). When adding any new transactional table, ALSO add it to `TABLES_TO_WIPE` + the `Reset.tsx` GROUPS display, and any upload dir to `STORAGE_DIRS_TO_WIPE`. Master/config (incl. `qc_checkpoints`, stakeholder form templates) is preserved.
- ⚠️ **The wipe runs with `FOREIGN_KEY_CHECKS=0`, which also switches OFF `ON DELETE CASCADE`.** A child
  table that is not in the list is NOT cleared with its parent — it is left pointing at nothing.
  Audited before BITAC's live reset (2026-10-26) and **two were missing**: **`production_logs`** (every
  output logged would have survived its job and kept feeding the production reports) and
  **`work_order_approvals`**. Both added. Also added at BITAC's request: **meetings** (6 tables),
  **Oli's chats** (`ai_conversations`, `ai_messages`), **`audit_logs`**, **`machine_maintenance_logs`**,
  **`ims_integration_logs`**. Kept on purpose: **`ai_usage_logs`** (real API spending),
  **`center_targets`**, approval chains, gate-pass approvers, `user_files`, `user_signatures`.
- **Machines are put right after the wipe**: any left `running` → `idle`; a machine held in
  `maintenance` by an **in-progress** request being wiped → its `machine_state_before` (read before the
  delete). Breakdown / offline / setup set by hand stay.
- **Files**: the drawn signatures on documents live in **sub-folders** (`signatures/approvals`,
  `estimate-approvals`, `gate-passes`, `work-orders`, `letters`, `notes`, `invoices`,
  `invoice-letters`, `musak`) and are cleared; ⚠️ **people's saved signature blocks live directly in
  `signatures/` and must never be** — so never add `signatures` itself to the list. Also cleared:
  `pod/` (delivery receivers' signatures), `meeting-uploads/`, `ai-reports/`.
- **How it was verified**: the real controller run against a **copy** of the database
  (`mysqldump bitac_pms | mysql bitac_reset_test`) with **faked disks** — every listed table empty,
  every kept table's count unchanged, **no row anywhere pointing at a deleted row** (checked over
  every foreign key in `information_schema`), the machine states, which files survive, and 14 pages
  answering 200 on the empty data. Do it that way again; never on the real database.

### Deployment (Coolify)
- Dockerfile-based; `docker/entrypoint.sh` auto-runs `migrate --force` + `storage:link` + caches on boot, and Dockerfile builds Vite assets. `git push` → Coolify rebuilds/redeploys (migrations apply automatically). App is a **PWA** — hard-refresh (Ctrl+Shift+R) after deploy to bust the cached bundle. See `docs/DEPLOYMENT.md`.

## 🏭 Production Module Extension (multi-phase — IN PROGRESS, 2026-06)

> Big initiative: move production from all-or-nothing section status → **quantity-based WIP flow** with sub-sections, daily logs, and partial forwarding. Approved design decisions: extend operation-steps as the "leg" (add sub_section_id + qty), **sequential** sub-sections, **per-item weightage sums to 100**, **section-level partial forward**. UI must stay clean/organized (many features landing on the Production section).

> **Sub-section ownership rule (IMPORTANT):** PCD only routes a job to the **top-level shop** (Section). The **shop in-charge** decides which **sub-section** does each step *after* the job arrives — NOT PCD. So: op-sheet Builder has NO sub-section field; the assignment lives on **Production Show** (per step). Sub-sections now HAVE their own queues (see Phase 6) — they nest under the parent shop in the sidebar, they never flatten.

### Phase 6 — Sub-section queues (own supervisor per sub-section) (done)
- Model: **shop oversees, sub-section logs.** A shop in-charge sees the whole shop (assigns sub-sections, transfers/handoffs); each sub-section supervisor sees ONLY their assigned steps and logs output on them.
- **Sidebar** (`productionSections`, `navigation.ts`): shops with their sub-sections **nested/indented** ("↳ name"). Super-admin sees all; a shop supervisor sees their shop + subs; a **sub-section supervisor** (user.section_id = a child section) sees just their sub-section. Badge counts: shop = items with any open step there; sub-section = items with an open step **assigned** to it.
- **Queue** (`ProductionController@queue`): if the selected section has a `parent_id` it's a sub-section → **step-based queue** (`expandWosForSubSection`) drawn from the PARENT shop's active WOS, filtered to steps with that `sub_section_id`. Top-level shop → normal WOS queue. Switcher (`available_sections`) lists shops + subs nested. Upcoming Jobs only for top-level shops. Queue rows carry `sub_section_id` so "Open" links append `?sub_section=`.
- **Production Show** (`?sub_section=X`, or auto for a sub-section supervisor via `viewerSubSectionFor`): op_items steps filtered to that sub-section; header shows a sub-section badge; the **Actions card hides shop-level buttons** (Transfer / Send Back / Flag Bottleneck → "handled by the shop in-charge") and the per-step **Assign sub-section** select is hidden. `authorizeAccess` now also allows a sub-section supervisor onto their parent shop's WOS.
- **Delivery challan qty:** `DeliveryChallanService` shows the **delivered** qty (`delivery.quantity_delivered`) for a single-item job, not the full ordered qty (was a bug — challan printed 10 for a 5-pc delivery). Multi-item per-line partial delivery is still future.
- **QC → Delivery gate (clarity):** QC's "Type" column is the inspection **Stage** (Incoming / In-Process / **Final**) — renamed from "Type"; Final is the strong green badge. A WO only becomes `qc_passed` (→ shows in Delivery Order create, which filters `qc_passed`/`ready_for_delivery`) after a **passing Final** inspection on every sheet — an In-Process pass does NOT release it. Delivery create shows an amber hint when no jobs are ready. (Partial QC/partial delivery per the partial-quantity principle is a FUTURE phase — currently QC/delivery act on the whole WO.)
- **Transfer to QC / non-production stops:** `transfer()` no longer SKIPS a non-production next section (old bug: QC got `skipped` and the pieces vanished). The immediate next routing section — shop OR QC — receives the qty (`received_qty += qty`, pending/skipped → `ready`); if it's a QC/non-production section the WO is set to `qc_hold` so the /qc module engages (partial QC = future). Badge counts are **actionable-only**: an item counts for a shop/sub-section only if it has an open step with input still available (`min(target, received/prev-op-completed) − completed > 0`) — a shop that finished everything it received drops off the badge until more is transferred in.
- **Intra-shop sequential flow (implicit):** operations within a shop run in order — a step can only work up to its **input cap** = the PREVIOUS operation's completed qty (first op = the shop's `received_qty`; null = ungated). So sub-sections flow Welding→Grinding→Fitting automatically, partially, with NO manual sub-section→sub-section transfer (that only happens cross-shop, by the shop in-charge). `packStep` ships `input_cap` per step (`capForSheet` maps it from the ordered shop steps); `logProduction` enforces it (`inputCap = prev step completed_qty ?? shop received`), erroring "Waiting on the previous operation (…)" when the previous op is behind. Production Show step display (`effTarget = min(target, input_cap)`, "N left", Log-Output max/disable) uses `input_cap`. This realises the **partial-everything principle** one level down; the shop's output (min completed across its ops = last op) still feeds the cross-shop Transfer.

**Phases:** 1) Sub-section foundation ✅ · 2) Quantity model + daily log + qty-based progress ✅ · 2.5) Section-level weightage ✅ · 3) Partial forward (section qty ledger, explicit transfer, no auto-forward) ✅ · 3.5) Upcoming Jobs ✅ · 4) Production-cycle page + machine-running state + progress/PDF sync ✅ · 5) Reroute + bottleneck flag ✅ · 6) Sub-section queues (own supervisor per sub-section) ✅ · 7) Partial QC + partial Delivery ✅ · 8) Shop chain of command (XEN → AE forward/receive) ✅.

### Phase 8 — the shop's own chain of command: XEN → AE (2026-10-04)

> BITAC's shops run a **নির্বাহী প্রকৌশলী** over assistant engineers. A job reaching a shop is his; he reads it and hands it to one of his AEs — or straight to a sub-section — and the AE **receives** it before doing anything with it.

- Work arriving at a shop used to be everybody's at once: anyone whose `users.section_id` was the shop saw all of it and could do all of it. There was no person layer *inside* a shop at all, only shop vs sub-section.
- **`work_order_sections`** gained `assigned_to` / `assigned_by` / `assigned_at` / `received_at` / `assign_note` (migration `..._000060`). The unit of assignment is **the job at that shop** — one AE owns it there, and he assigns the sub-sections per step as before.
- ⚠️ **Who is the XEN is decided by the permission `assign shop-jobs`**, not by a column. Whoever holds it at a shop is the XEN; everyone else posted to the shop is an AE. A shop can have two XENs, and nothing has to be kept in step with a `supervisor_id` that someone forgets to update when a person moves. Granted to **`shop-incharge`**; **not** to `super-admin` (`Gate::before` already lets them past, and holding it would make them the XEN of every shop).
- ⚠️ **A shop with NO XEN behaves exactly as it always did.** `ShopAssignment::gateActive()` is false and every rule lets everyone through, so a shop whose staff were never given the role cannot wake up to an empty queue, and in-flight jobs (which carry `assigned_to = null`) keep working. Same deliberate shape as an empty quotation approval chain.

**`App\Services\ShopAssignment` is the one place that knows the rules.** `workBlocker()` returns three *different* answers, and they are different facts: the job has not been handed to anyone, the job is somebody else's, or it has been handed over but not taken in hand. `canOversee()` answers the shop-level acts, `scopedToOwnWork()` narrows a queue.

- **`POST production/wos/{wos}/forward`** — `mode=engineer` (sets `assigned_to`, clears `received_at`, notifies the AE) or `mode=sub_section` (puts every open step of this job on that bench). ⚠️ It refuses a person **not posted to this shop** and a sub-section **belonging to another shop** — otherwise a job could be pushed onto someone else's bench by guessing an id.
- **`POST .../receive`** — the AE takes it in hand; the XEN is told. ⚠️ **Logging output and assigning a sub-section are blocked until he does**, because handed over and taken in hand are different facts and the shop needs both. Only for *assigned* jobs — an unassigned or legacy job is untouched.
- **`POST .../hand-back`** — a **reason is required**; a job coming back with no explanation is one that gets lost (same rule as a work order sent back from PCD). It returns to the XEN, who is notified.
- **Transfer / Complete-rework / Send back / Flag bottleneck stay the shop's own acts** — `canOversee()`, not the AE holding one job.
- **Queue**: an AE sees only what was forwarded to him ("Your Jobs") and is offered no Forward and no Upcoming list; the XEN sees everything plus "*N waiting with you to forward*". Each row badges who holds it and whether they have received it.
- **Production Show** carries `Components/Production/ShopHandover.tsx` — the band saying who holds it, with Forward / Receive / Hand back, and the blocker spelled out in plain words. ⚠️ It renders **nothing** when the shop does not work this way, and is hidden in a sub-section view (the bench works to its steps; the handover is not about it).
- ⚠️ Found while building: the stylesheet defines only `badge-amber|blue|green|purple|red|slate`. `badge-indigo` and `badge-emerald` render as unstyled spans — grep the built CSS after adding one.

#### The shop is told when work reaches it (2026-10-27)
> Reported from production: *"PCD theke jokhon shop er xen er kase job jai tokhon kono notification jassena xen er account e."*

- ⚠️ **The release notice went to the permission `view shop-inbox`** — every holder at the centre,
  whichever shop the job was for — and **production's `shop-incharge` does not hold it**, so the
  XEN whose shop the job had reached was never told. And **a transfer to the next shop told
  nobody at all.**
- **`ShopAssignment::announceArrival($wos, $title, $body)`** is the one notice, called by
  `PcdReleaseService::approveRelease()` (the first routing section) and `ProductionController@transfer`
  (the next section, "Job #… — 4 pcs from CNC"). It goes to **that shop's XEN(s) at the job's
  centre**; a shop with no XEN → **everyone posted to it at that centre**. Never the sender. Not for
  a QC / non-production stop. Links to **`/production/wos/{id}`** (`production.show`).
- `ShopAssignment::staff()` now counts **active accounts only** — a deactivated XEN kept the gate
  live with nobody behind it, and deactivated people were offered in the Forward dialog.
- Verified on a copy: the Dhaka CNC XEN is told on release; another centre's CNC XEN, a deactivated
  XEN and the AE are not; the transfer tells Casting's people (no XEN there) at Dhaka only.

#### AE and SAE are the same thing to the system (2026-10-06)
> BITAC: *"AE r SAE eder alada kono layer nai"* — a job reaches the in-charge, who sends it to an AE for sub-section assignment **or assigns the sub-section himself**; the AE assigns the sub-section and logs the output, **or passes it to his SAE** to do either.

- ⚠️ **There is no third layer, deliberately.** `Assistant Engineer (Shop)` and **`Sub-Assistant Engineer (Shop)`** (migration `..._000062`) carry **identical permissions**; the two roles exist only so the admin can assign by the designation a person actually holds, the way `Executive Engineer (PCD)` / `Assistant Engineer (PCD)` read on the Users screen. Both are "posted to the shop and not the XEN", so `ShopAssignment::assistants()` picks them up with no special case. Neither holds `assign shop-jobs`.
- **The rule is "whoever holds a job may pass it on"** — `ShopAssignment::canForward()` = the XEN, **or the current assignee**. One rule instead of a hierarchy to keep in step. Receiving first is **not** required to forward: forwarding is not working on the job.
- ⚠️ **Sending the WHOLE job to a sub-section stays the XEN's call** (`can_send_to_sub`) because it moves every open step at once. An AE assigns a sub-section **per operation** on the job page, which is the normal path — and that assignment **survives being passed on**, so "AE assigns the bench, SAE logs the output" works exactly as described.
- ⚠️ **A hand-back goes to whoever forwarded it** (`ShopAssignment::handBackTarget()`) — an SAE returns the job to his AE, not over the AE's head to the নির্বাহী প্রকৌশলী. It lands with the XEN only when the forwarder *was* the XEN, or has left the shop.
- ⚠️ **An engineer's queue also shows what he passed on** (`assigned_by = me`), badged with who holds it now. An AE who gave a job to his SAE still answers for it, so it must not vanish off his list.

##### ⚠️ A job handed to one engineer is not everybody's to open (2026-10-08)
> BITAC: *"job xen jake assign korbe sei jade access pai."*

- The narrowing only ever existed **on the queue**. `authorizeAccess` let in **anyone posted to the shop**, so a direct `/production/wos/{id}` URL walked straight past it and any engineer could read — and act on — another's job. **`ShopAssignment::canOpen()`** is the guard now, and the page 403s naming who holds it.
- Still in: a shop with **no XEN** (works exactly as it always did), a super admin, the **XEN**, the shop's **bench staff** (they are scoped to their own steps, and a step only reaches a bench once somebody is named on it), and anyone the job **is** theirs.
- **`ShopAssignment::isTheirs()`** is the one answer to "is this job theirs", and it has **three** legs, all real: forwarded **to** them, forwarded **by** them, **or named on an operation of it**.
- ⚠️ **That third leg is what the per-operation assignment created.** The XEN can hand out a single operation without handing over the job, and the queue filter was job-level only — so work someone had been told to do never appeared on their list, and the page would have refused them. The filter now also passes a row with **`my_steps > 0`**. Taking the operation back closes both again.
- An **unheld** job is still the shop's to read — `workBlocker` already says "not handed to anyone yet", and refusing to open it would leave the XEN's own staff unable to see what is waiting.

### What a shop engineer may see on a Job (2026-10-06)
> He holds `view work-orders` so he can read the job he is working on. That must not hand him the money on it, nor actions belonging to PCD or procurement.

- ⚠️ **The whole `work-orders` resource sat behind `view work-orders` alone** — a permission nearly every role holds — so a shop engineer, a QC inspector or a sales officer could **create, edit or delete a work order**. The narrower permissions already existed (`create work-orders` / `edit work-orders`, both super-admin) and were simply not used. The resource is split across all three now.
- ⚠️ **`create`/`store` must be registered BEFORE `index`/`show`.** Laravel matches in registration order, so with `work-orders/{work_order}` first, `/work-orders/create` binds "create" as the work order and 404s — **for everyone, super admin included**. Caught by the test, which expected a 403 and got a 404. (Fourth time in this codebase; see the receivables PDF and the PCD release routes.)
- ⚠️ **The customer's price is withheld from the PAYLOAD, not hidden in the UI.** `workOrder.quotation` is only serialised when the viewer holds `view quotations`. Hiding the card still ships the figure in the page source, where anyone can read it — the test asserts the amount does not appear in the Inertia JSON at all.
- The Actions card gates each button on **the permission its own route demands**, so a button is never offered to someone the server would turn away: **Production Cycle** `view production` (the shop's own view), **Reroute Sections** `view pcd-inbox`, **Run MRP** `view mrp`. **New Job** on the list is gated on `create work-orders`.
- ⚠️ **The status-transition buttons were removed: they posted to `/work-orders/{id}/transition`, a route that does not exist**, so every one of them 404'd. A job's status is moved by the act that moves it — PCD releasing it, the shop transferring, QC passing it, a delivery being confirmed — not by typing a status on this page. **Approve WO** has a real route and stays.

### What came with the job — Documents on the shop's job page (2026-10-06)
- The job page carries a **Documents** card: **the work order PCD issued** (its routing sheet PDF) and **what the client sent in** — drawings and sample photos off the RFQ item, per job item, as thumbnails for images and labelled tiles for anything else. The shop should not have to go looking for either.
- ⚠️ **`work-orders/{workOrder}/sheet-pdf` is a deliberate SECOND door onto the work order PDF.** PCD's own `pcd.work-orders.pdf` is gated by `view pcd-inbox`, which **nobody on the shop floor holds** — linking straight at it hands them a document they cannot open. Same controller, same generator, gated by `view work-orders`: whoever may read the job may print its work order. Verified: PCD's door still 403s for the shop, the new one returns 200, and **both render byte-identical PDFs**. (The production op-sheet PDF has exactly this shape — don't "tidy" either away.)
- Drawings are `rfq_items.drawings` (`type = drawing`) and samples `samplePhotos` (`type = sample_photo`); a file is treated as an image by extension, so a **PDF drawing gets a labelled tile, not a broken `<img>`**. Items with no file are dropped, so the card never shows empty rows.
- ⚠️ A local database may have **no `rfq_items` and no `work_order_items` at all**, so this packing is not exercised by whatever happens to be lying around — the test builds the RFQ item, the job item and both files itself, and tears them down.

### The shop's own job page: the work order, and who holds the job (2026-10-07)
> Reported from the live system, on `/production/wos/37`: *"Documents card e jate PCD theke issue kora Work order tao show kore, r … responsible person ke select korar option na thake kivabe Assistant Engineer or Sub Assistant Engineer ei job ta tader account e pabe?"*

- ⚠️ **The Documents card on `Production/Show` had only the operation sheet.** The work order was added to `WorkOrder/Show` (the Jobs page) and not to the page the shop floor actually works from. It is there now, at the **top** of the card — the op sheet is one item's steps, the work order is the whole job's routing — and the card no longer hides itself when there is no op sheet (`docItems.length > 0` was the only gate; the work order is always there).
- ⚠️ **`production/work-orders/{workOrder}/sheet-pdf` is a THIRD door onto that same PDF**, gated by `view production`. `pcd.work-orders.pdf` needs `view pcd-inbox` and `work-orders.sheet-pdf` needs `view work-orders`, and **`section_supervisor` holds neither** — a bench supervisor standing on this page would be handed a document he cannot open. Verified: production's door lets him through, the other two refuse him, all three render the same PDF. (Same shape as the production op-sheet door and `pcd.deliveries.challan` — don't "tidy" any of them away.)

#### ⚠️ No shop in-charge → no way to give the job to anyone, and nothing said so
- The handover band (`ShopHandover`) renders **nothing** when no one posted to that shop holds `assign shop-jobs`. That is deliberate — a shop with no XEN works exactly as it always did — but the page then shows **no Forward and no person to assign**, with no explanation, so it reads as a missing feature rather than an unconfigured one. **This is the same failure shape as the PCD release gate with no Executive Engineer (PCD).**
- **`ShopAssignment::setupHint(?int $shopId)`** is the one sentence that explains it, and it distinguishes the two real cases: **nobody is posted to the shop at all**, or **people are posted but none is the in-charge**. It names the shop, the role (**Shop In-charge** = the XEN), and where to do it (**Admin → Users**). Returns null when the gate is live.
- ⚠️ **It is in two parts, with different audiences.** `fact` goes to **whoever is on the page** — they are the one who wonders where Forward went, and gating the whole thing behind `manage users` meant the person who hit the problem saw nothing at all (reported straight back: *"Forward dialog ashtesena"*). `fix` is the admin step and is sent only to someone holding `manage users`. The controller gates the field, not just the UI.
#### Each operation also names a PERSON (2026-10-07, migration `..._000063`)
> BITAC, twice: *"kon sub-section kaj ta korbe r responsible person ke seta select korar option"*, then *"ekhono user assign ashtesena sub-section select korar por"*. The bench was per-step; the person was recorded nowhere.

- **`operation_steps.assigned_to` / `assigned_by` / `assigned_at`.** ⚠️ **This is NOT `work_order_sections.assigned_to`** (migration 000060, the XEN → AE handover). That is who holds the **whole job at the shop**; this is **one operation on one item**. A job held by one AE can carry three different names across its operations, and both facts have to survive — the test asserts the job stays unheld while two operations have two different people on them.
- **`POST production/op-steps/{step}/assign-user`** sits beside `assign-sub-section`: the first select says **where** the work goes, the second says **who**. Both post on change, both flash, neither opens a dialog.
- ⚠️ **`ShopAssignment::workforce()` is wider than `assistants()`, and answers a different question.** `assistants()` is "who can the whole job be handed to" — the XEN's own engineers, him excluded. `workforce()` is "whose name can go on this operation": the shop's people **and the supervisors of its benches**, because a step routed to Heavy Section is done by someone posted to Heavy Section, who is not in `assistants()` at all.
- It **refuses a person not posted to this shop or one of its benches** (redirect + flash), so an operation cannot be pinned on anyone by guessing an id, and **clearing is allowed** — naming the wrong person must not be a dead end.
- ⚠️ **You are never offered your own name** (BITAC) — you are the one handing the operation out. `workforce()` takes an optional `$excludeUserId` and the page passes the viewer. The **write guard stays membership-only**, so a name recorded before this rule can still be cleared; self-exclusion is about the offered list.
  - The select therefore renders an **extra option for the current assignee** when they are not in the list — otherwise someone already named there would vanish from the dropdown while the step still carried them.
- ⚠️ **Each option says which shop or bench the person is posted to.** The list looked wrong on the live system — names appeared that the Users screen (filtered to Machine Shop) did not show — but they were the people on its **benches**, which is exactly what the rule allows. Verified with two shops and a bench each: another shop's people, another shop's bench, someone posted nowhere and a deactivated account are all excluded. The label is what makes a correct list *look* correct.
- The assignee is **notified**, but only when it actually changes hands: re-picking the same name on a second save does not notify twice.
- **This is how an AE/SAE finds the work.** Queue rows (shop and sub-section alike) carry **`my_steps`** — open operations here named on the viewer — badged "*N operations yours*". Assigning without that would have been a label nobody ever sees.
- ⚠️ A queue row nests the job as **`work_order.wo_number`**, not `wo_number`; a flat lookup finds nothing and reads as "the job is not on his queue".

##### The queue says where the work went, and carries the paperwork (2026-10-08)
> *"sub-section + user assign korsi but production page theke bujar upai nai, abar page er vitore jeye dekhte hosse, r … work order and Op Sheet o vitore jeye passe"*

- **`packAssignmentSummary()`** puts it on the row: the **benches** in play, the **people** named, how many open operations **still need a person**, and how many have **no bench**. The in-charge had to open each job to learn any of it.
- ⚠️ **Only OPEN operations are counted.** A finished step's bench and person are history — counting them makes a half-done job read as half unassigned, which is the opposite of the truth.
- The row also carries **Work Order** and **Op Sheet** PDF buttons, through `PdfPopupModal`, so the two papers the floor needs are not behind a page visit. The work order goes through **production's own door** (`production.work-order.pdf`), never PCD's.
- ⚠️ **`workOrder.operationSheets.steps.subSection` and `.assignedTo` had to be eager-loaded** — the summary reads both per operation, so without them the queue costs a query per operation on every row. The test asserts the whole queue stays under 40 queries.

##### ⚠️ A bench with nobody named on it has NOT been handed the work
> BITAC: *"person assign na hoa porjonto sub-section e jabena."*

- Picking the bench says **where** the work goes; it does not hand it over. **`OperationStep::reachesSubSection()`** (`sub_section_id` AND `assigned_to`) is the one rule, read by **both** `expandWosForSubSection()` (the bench's queue) and the **sidebar badge** in `HandleInertiaRequests` — two copies is exactly how a bench comes to show a count with an empty queue under it.
- Clearing the person **takes the step back off the bench**, and the bench stays recorded — so it is a reversible handover, not a one-way door.
- The step row says so in amber: *"Not with Milling Section yet — assign a person"*. Without it, picking a sub-section looks like it did nothing, which is the exact loop this came out of.
- ⚠️ **This changes what the XEN's "send the whole job to a sub-section" does** (`forward` with `mode=sub_section`): it still stamps the bench on every open step, but those steps do not reach that bench until each has a person. The per-step amber note is what makes that visible.

- ⚠️ **The per-operation "Assign sub-section…" select is NOT the Forward dialog** and never opens one — it posts on change and flashes "Sub-section updated." It needs no in-charge, so it keeps working on a shop with no chain of command, and the `fact` says so explicitly rather than leaving someone to wonder whether their pick saved.
- **Nothing about the authorisation model changed.** Without a XEN everyone posted to the shop still works on the job directly; the hint only says why the chain of command is absent.
- **The order it actually takes:** post people to the shop (`users.section_id`), give one of them **`shop-incharge`** → he becomes the XEN, and **`Assistant Engineer (Shop)`** / **`Sub-Assistant Engineer (Shop)`** for the engineers under him. The Forward dialog then lists everyone posted to the shop who is *not* a XEN — verified, including that a `section_supervisor` posted to the shop is offered and the XEN is not on his own list.
- ⚠️ Testing this: `ProductionController` takes a service in its constructor, so `new ProductionController()` throws — resolve it with `app()`. And a closure that captures the `WorkOrderSection` by value keeps the row as it was when the closure was *defined*, so a later forward is invisible to it and the AE's own page reads as unassigned.

### A department menu must mean department membership (2026-10-06)
> Twice now a shop engineer's sidebar grew a **PCD** group with one item under it, because a permission he legitimately held was the gate on an item that lived in PCD's menu. The menu was telling him — and anyone looking over his shoulder — that he had PCD access.

- **Maintenance Requests** was gated on `submit maintenance-requests` inside the PCD group → now its own **Maintenance** group.
- **Jobs** (`/work-orders`) was gated on **`view work-orders`**, which nearly every role holds — the shop engineers, QC, sales, procurement. They all got a one-item PCD menu. PCD's entry is now gated on **PCD membership** (`permissionAny: view pcd-inbox | review pcd-inbox | create material-requisitions`), which still covers `pcd-officer`, both PCD engineers and `management`.
- The shop reaches the same screen through **its own menu**: a static **Jobs** item in the **Production** group gated on **`view production`** — held by `shop-incharge`, the AE/SAE shop roles and `section_supervisor`, and by nobody in PCD. (`flatGroups()` PREPENDS the dynamic section queues to that group's own items, so a static entry survives.)
- ⚠️ **Nobody lost a permission**, only a menu entry they should not have had: QC, sales and procurement still hold `view work-orders`, so every in-app link to a job still works for them. A super admin holds both gates and so sees Jobs twice — that is the whole cost, and it affects nobody else.
- **The rule:** gate a nav item on *being in that department*, not on *being able to open the screen*. The two are different, and only the first belongs in a menu heading.

### Maintenance is its own module, not part of PCD (2026-10-06)
- ⚠️ **Maintenance Requests used to sit in the PCD sidebar group.** The moment `shop-incharge` was given `submit maintenance-requests`, a **PCD** menu appeared in the shop in-charge's sidebar with a single item under it — which reads as "the in-charge has been handed PCD access". He had not been; the menu was lying about him.
- It is now its own group, **Maintenance**, placed after Production: a request comes from the shop floor, management approves it (`approve maintenance-requests`) and maintenance performs it (`perform maintenance`). It was never PCD's.
- ⚠️ **The list and a request's page had NO permission middleware at all** — any signed-in user could open them. They are gated now on the maintenance vocabulary that already existed, as an OR: `submit maintenance-requests|approve maintenance-requests|perform maintenance|view maintenance-requests`. Each action inside keeps its own tighter gate. Verified: the shop in-charge and management open it, a QC inspector no longer does, and the in-charge still gets 403 on both PCD screens — the sidebar now says the same thing the gates do.

### Electrical and Mechanical maintenance (2026-10-24)
> BITAC: *"Maintenance এ Electrical Maintenance, Mechanical Maintenance নামে দুটি Category-তে Maintenance
> request করা যাবে … 2ta sub menu hobe."*

- **`maintenance_requests.category`** (`electrical` | `mechanical`, migration `..._000086`, default
  `mechanical` for rows raised before), `MaintenanceRequest::CATEGORIES` (key → label) +
  `category_label`. **Required** on the form (two cards at the top), validated `in:` the keys.
- The **Maintenance** menu is now **Electrical Maintenance** (`/maintenance/electrical`) and
  **Mechanical Maintenance** (`/maintenance/mechanical`) — the same `index()` narrowed to one
  category, with its own counts, title and colour (electrical sky + bolt, mechanical amber + gears,
  `lib/maintenance.ts`). ⚠️ **Each has its own PATH, not `?category=`**, because the sidebar lights
  an entry by "URL starts with" and the filters would reorder a query string. `/maintenance-requests`
  still lists both. **New Request** from either opens the form on that category.
- Menu entries are gated on the same OR set as the route (submit / approve / perform / view), and
  carry **`navBadges.maintenance_electrical` / `maintenance_mechanical`** — pending counts, shown to
  approvers. The approver's notification says which kind ("New electrical maintenance request").
- ⚠️ **`tailwind.config.js` now scans `resources/js/**/*.ts` as well as `.tsx`.** It scanned only
  `.tsx`, so the category colours written in `lib/maintenance.ts` were silently left out of the CSS
  (the header tile rendered white). Any class name in a `.ts` helper was exposed to the same trap.

### The section picker says which is a shop and which is a bench (2026-10-06)
- ⚠️ **A flat list of sections is unreadable once sub-sections exist.** Nothing on the row said whether "Milling Section" was a shop or a bench inside one — and posting a person to the wrong level changes what they can do entirely: **shop** = the in-charge and his AE/SAE (the whole shop, forward/receive), **sub-section** = that bench's steps only.
- **`Section::hierarchicalOptions()`** is the one list: active shops each immediately followed by its own sub-sections, carrying `parent_id` + **`parent_name`** so a flat `<select>` can say so. `Admin\UserController` (create + edit) and `Admin\MachineController` both call it — the ordering logic used to live only in the machine controller, so the user form never had it.
- ⚠️ **An `<optgroup>` is wrong here**: the parent must stay **selectable**, because a shop's XEN and his engineers are posted to the shop itself. Sub-sections are indented with **real non-breaking spaces** (a plain space collapses inside `<option>`) and read `↳ Name (CODE) — under Parent`, the same convention the machine form already used.
- The hint under the field spells out the choice, because the field itself cannot: post to the **shop** for the in-charge and his AE / SAE, to an indented **↳ sub-section** only for whoever runs that bench.
- A sub-section whose parent is inactive is still appended rather than dropped, so it cannot silently vanish from the picker.

### The user list could not reach everyone on it (2026-10-06)
- ⚠️ **`Admin\UserController@index` paginated 15 and `Admin/Users/Index.tsx` rendered no pagination links at all** — so with 16 staff the sixteenth account was **unreachable through the UI**, and the header read "15 users registered" because it printed `rows.length` (this page) and called it the total. It now prints **`users.total`** and says which page of how many. A paginated list with no links is worse than no pagination: it looks complete.
- **One search box covers name, email, designation, section name, section code and role name** (`orWhereHas` on `section` and `roles`). Typing "CNC" or "Assistant Engineer" and getting nothing is what makes a search box feel broken, and a list of staff is exactly what people search by job rather than by name.
- ⚠️ **Filtering a shop deliberately does NOT sweep in its benches.** Posting is per section — a shop's XEN and his AE/SAE are on the shop itself, a bench's supervisor is on the bench — so picking the shop answers "who is posted to the shop", and the bench is its own choice. The test asserts it.
- `section_id=none` is a real option (**— Not assigned —**): all 16 live users currently have `section_id` NULL, so "who has nowhere to work" is the first question this screen has to answer.
- The **Section column** shows the posting and, for a bench, `↳ under <shop>`; the picker reuses **`Section::hierarchicalOptions()`**, so the list and the create form read identically. ⚠️ That helper is **`shops()`-only** (pre-existing) — the four `functional` sections are not offerable, which matches what can actually be assigned.
- Status is **Active & inactive / Active only / Inactive only**, and an unrecognised value is ignored rather than treated as `false` — `where('is_active', $v === 'active')` on a typo would have hidden every active user.
- `paginate(20)->withQueryString()` so the links carry the filters; the empty state says when it is the filters' doing rather than always offering "create the first user account".

#### Which roles a shop's people need (migration `..._000061`)
⚠️ **Every `/production/*` route is behind `permission:view production`** — the queue, a job's page, forward, receive, transfer, logging output, all of it. `shop-incharge` did **not** hold it, so migration 000060 made the নির্বাহী প্রকৌশলী the XEN of his shop while leaving him unable to open the screen where that means anything. Only `super-admin` and `section_supervisor` held it, and `section_supervisor` was meant for a *sub-section's* supervisor.

| Role | Holds | Is |
|---|---|---|
| **`shop-incharge`** | the old shop set **+ `view production` + `submit maintenance-requests` + `assign shop-jobs`** | the **XEN** |
| **`Assistant Engineer (Shop)`** (new) | `view dashboard`, `view production`, `view work-orders`, `submit maintenance-requests` | an **AE** |

- ⚠️ **`Assistant Engineer (Shop)` deliberately does NOT hold `assign shop-jobs`** — that permission *is* the definition of who the XEN is, so granting it would make every assistant a XEN and the forward/receive flow would quietly do nothing.
- **Both are posted to the SHOP** by `users.section_id` (not to a sub-section). A sub-section's own supervisor keeps `section_supervisor` + `section_id` = the bench, and is untouched by any of this.
- **AE1 / AE2 / AE3 are people, not roles.** The Forward dialog lists whoever is posted to the shop and is not a XEN, so a shop with five assistants needs no change.
- The migration uses `givePermissionTo`, not `syncPermissions`, so a re-run cannot strip something an admin added by hand. Its `down()` **refuses to delete the assistant role while anyone is on it** — rolling back must not quietly unassign real people from their job. Verified both ways.
- ⚠️ The test suite now assigns the **real roles** rather than hand-granting permissions, which is the only thing that proves the roles are usable. It would have caught this gap on the day.

### Phase 7 — Partial QC + Partial Delivery (done)
- **Principle:** QC and Delivery are now quantity-tracked, not whole-WO. A 5-of-10 QC pass releases only 5; a 5-of-10 delivery leaves the job **Partially Delivered**, not Delivered.
- **WO qty ledger (`WorkOrder`):** `qcPassedQty()` (Σ `qc_inspections.qty_passed` for pass/conditional; fully-QC'd statuses = full order for legacy), `deliveredQty()` (Σ delivered DOs' `quantity_delivered`), `committedDeliveryQty()` (scheduled+delivered), `deliverableQty()` = qcPassed − committed. New WO status **`partially_delivered`** (amber; label/color + frontend badge maps in WorkOrder Index/Show).
- **QC:** the New Inspection form now has a **Quantity Passed** field (`qty_passed`, defaults to the item qty). `QcController::reconcileWorkOrderStatus` is qty-based — WO → `qc_passed` only when `qcPassedQty ≥ ordered`; a partial pass leaves the status (still deliverable via the ledger).
- **Delivery:** `DeliveryController::create` lists any WO with `deliverableQty > 0` (incl. `qc_hold`/`partially_delivered`), each showing "X of Y ready"; `store` caps `quantity_delivered ≤ deliverableQty`; `complete` sets WO **`delivered` only when `deliveredQty ≥ ordered`, else `partially_delivered`**. Create form defaults/caps qty to the WO's deliverable + shows availability. Each delivery still makes its own (partial) invoice + challan (challan already shows `quantity_delivered`).
- **Progress:** `production_progress` does NOT force 100 for `partially_delivered` (falls through to section-weighted, ~qty fraction), so the Jobs list shows real progress, not a false 100%.
- **Note:** WOs delivered under the OLD whole-WO logic keep status `delivered`; test partial with a fresh WO.

### Phase 5 — Rerouting + shop bottleneck flag (done)
- **Problem:** a job arrives at a section whose machines/manpower are busy → job sits idle. Fix = let the shop flag it and PCD reroute so a free section works first (only when operations aren't dependent — a human decides).
- **Shop bottleneck flag:** `work_order_sections.bottleneck_at/bottleneck_reason/bottleneck_by`. Production Show has a **"Flag Bottleneck"** button (reason modal) → `ProductionController@flagBottleneck` (route `production.wos.bottleneck`); a banner shows on the WOS with a **Clear flag** (`@clearBottleneck`, DELETE same name `.clear`).
- **PCD reroute:** `WorkOrderSectionController@rerouteForm`/`@reroute` (routes `pcd.reroute.form` GET / `pcd.reroute` PUT), page `resources/js/Pages/Pcd/Reroute.tsx` (up/down reorder). Only **pristine** sections reorder — `WorkOrderSection::isReorderable()` = pending/ready AND nothing received/forwarded/produced; completed/in-progress/fed sections are LOCKED (kept at front). After resequencing it recomputes pristine statuses (entry / fed-by-completed → `ready`, rest → `pending`) and clears bottleneck flags. Unlike `@update` (initial setup) it does NOT wipe — it preserves in-flight ledger.
- **Entry points:** WorkOrder detail shows a **bottleneck banner** (`bottlenecks` prop) + "Reroute" button, and an always-available "Reroute Sections" action. Received-gating (`effectiveReceivedQty`, `isFirstInRouting`) auto-adapts to the new order — the new entry section becomes ungated (raw material), downstream stays gated until fed.
- **Not built (deferred):** parallel/DAG routing (multiple sections active at once) — sequential model kept.

### Phase 4 — Production Cycle page + machine state + PDF sync (done)
- **Production Cycle page** (`resources/js/Pages/Production/Cycle.tsx`, route `production.cycle` = `/production/work-orders/{wo}/cycle`, `ProductionController@cycle`): a read-only holistic timeline of a WO — overall section-weighted progress bar + one card per routing section (weight %, status, qty ledger Received/Completed/Forwarded, progress bar, per-operation rows with item label + machine + operator + qty + daily logs, forward handoffs with qty) + a **Machine Usage** table (qty & hours per machine from `production_logs`). Entry links: Production Show header ("Full cycle") + WorkOrder Show actions ("Production Cycle").
- **Machine running-state auto-wired:** `Machine.current_state` already existed; `ProductionController::syncMachineStates()` now reconciles it after log/delete/transfer — a machine is `running` while it has any in-progress operation step, else `idle`. **Manual states (maintenance/breakdown/offline/setup) are never overwritten.** Admin Machines list shows the live state badge + "Job# …" it's running (`running_jobs` from in-progress steps).
- **Progress sync:** every surface (Dashboard, WO list, WO detail per-item, Customer portal, IED jobs, AI ToolRegistry) delegates to `WorkOrder::production_progress` (section-weighted) — single source. **No PDF shows a progress %**, but the **Work Order routing PDF now has a Weightage column** (`WorkOrderSectionController@pdf`) so the printed form matches PCD's assigned section weights.

### The section queue is three tabs (2026-10-08)
> BITAC's suggestion: *"Active Jobs / Upcoming Jobs / Completed Jobs … 3tai specific oi section centric hobe."* Right call — three lists of the same shape, only one wanted at a time, and stacking them made the thing you came for never the thing on screen.

- **`completed` is a new prop**, and **`Completed` means something different for a shop and for a bench**, which is the point of "section centric":
  - **Shop** — `work_order_sections.status = 'completed'`, i.e. it has forwarded everything it was given. Built by **`expandWosForCompleted()`**. ⚠️ Deliberately NOT `expandWosForQueue`, which only emits an item with an **open** step or something still to forward — exactly what a finished section has none of, so it would have returned nothing at all.
  - **Bench** — its own steps that are `completed`/`skipped`.
  - Both capped at 60, newest first: a record, not a worklist.
- **`expandWosForSubSection($wos, $subId, $bucket)`** now serves all three readings of a bench. ⚠️ **Active narrowed**: it used to return every open step on the bench; it now returns only the ones with input available, and the rest become **Upcoming**. That finally matches the sidebar badge, which was already actionable-only.
- **A bench's "Upcoming" is its own steps waiting on the operation before them** — the honest analogue of a shop's "routed here, still upstream". ⚠️ **Two different row shapes:** a shop's upcoming row is a WOS heading this way (`UpcomingCard`), a bench's is a queue row (`JobCard`). The page branches on `section.is_sub`; rendering one with the other's card reads an id that is not there.
- **`inputCapsFor()` + `stepIsActionable()`** are now methods, not a closure inside `show()`. The job page gates "Log Output" with the same walk the queue splits Active from Upcoming with — two walks that disagree would put a job in a tab it cannot be worked from. (`HandleInertiaRequests`'s badge still has its own copy; it walks the shop's steps for a different purpose.)
- The handover rule holds across all three: a bench step with **nobody named** appears in **no tab**.
- An engineer narrowed to his own work gets a **Completed** narrowed the same way.
- **Row polish (2026-10-09):** the three actions were **full-width buttons stacked vertically**, which made every row ~110px tall and put the heaviest thing on the page in its least important column. They are one line now — the two PDFs as quiet icon buttons (label hidden below `xl`), **Open** the only real button. On a **Completed** row the status and priority chips are dropped (the tab says it is done, and how urgent it *was* helps nobody — seven chips on one line is what made the row unreadable), "Step N of routing · Sheet 01" collapses to one muted span, and the row is tinted and the customer name dimmed so finished work reads as finished.
- The tabs are a **segmented control** (one trough, one raised white pill) rather than three loose buttons with a saturated block on the active one.
- **Search (2026-10-09):** one box beside the tabs, filtering whatever tab is open — client-side, because all three lists are already on the page (Completed is capped at 60). It matches job number, WO number, customer, product, item description, sheet number, the assignee / forwarder, the benches and people on the open operations, the upcoming row's current location, and a bench row's waiting operations.
  - **The tab counts follow the filter**, so typing a job number says which tab the job is in instead of making you hunt through three.
  - A search that finds nothing gets its own empty state (`NoMatch`) with a Clear button — "All clear" over a failed search reads as though the section has no work.
  - ⚠️ **Two row shapes again:** a queue row nests the job under `work_order`, a shop's **upcoming** row is flat (plus `current`). `haystack()` reads both; reading only the queue shape makes the Upcoming tab match nothing, silently.
  - The filter is tested by **dumping the controller's real props to JSON and running the page's own `haystack`/`sift` over them in node** — shapes I invent would prove nothing about the ones the page receives.
- **Sl + pagination (2026-10-09):** there was **no pagination of any kind**, and Completed was **silently truncated at 60** — a list that lies about itself. Each tab now pages client-side at 15, with a **Sl** that runs on across pages (restarting at 1 on page 2 makes the number useless for pointing at a row), and the Completed cap is **stated** via a new `completed_capped` prop rather than hidden. The page resets to 1 when the tab or the query changes, or you land on a page that no longer exists.

#### The XEN hears what his engineers are doing (2026-10-09)
> BITAC: *"Xen tu job assign kore dilo, ekhon tar niche jake assign kortese she ki kortese tar jeno notification ashe."*

- **`ShopAssignment::watchersFor($wos, $actorId, $step = null)`** is the one answer to "who should hear this": the shop's **XEN(s)**, whoever **forwarded the job**, and — for an act on one operation — whoever **named them on that operation**. Unique, and **never the actor** (a XEN who forwarded the job himself must not get two copies, nor one about his own work).
- Fired from **logging output** (the update he actually wants — who, how much, and where the operation now stands), **setting a sub-section** and **naming a person**. `ProductionController::tellWatchers()` is the one call site shape.
- ⚠️ **It is one notification per act.** Logging output happens daily, so a busy shop will generate real volume; if that becomes noise the fix is a digest, not dropping the signal.
- ⚠️ **Every existing forward / receive / hand-back notification linked to `/production/work-orders/{id}`, which is NOT a route** — the job page is **`/production/wos/{id}`**. Each one 404'd on click, since this module landed. Fixed, and the test asserts the link against the route table rather than a string I typed.

##### ⚠️ Being named on an operation is permission to DO that operation
- `workBlocker()` only knew about the job, so a person named on a step could **open** the job (`canOpen` lets them) and then **not log a single piece**, because the job itself was with somebody else. Naming someone was an empty gesture — the exact flow BITAC described (*"AE sub-section assign kore SAE ke forward kore dilo log output entry korar jonne"*) did not work.
- `workBlocker($wos, $user, $step = null)` now returns null for the **step's own assignee**, and the three step-scoped call sites (log output, set sub-section, name a person) pass the step. Job-level acts — transfer, send back, flag bottleneck — still go through `canOversee()` and are unchanged.
- ⚠️ Grepping the built CSS for these: a Tailwind class with `/`, `.` or `:` is written **escaped** in the stylesheet (`.bg-surface-50\/70`, `.py-3\.5`, `.hover\:bg-amber-100`). A shell `grep` for the unescaped name reports MISS on classes that are present — check with a plain substring search for the escaped form.

### Phase 3.5 — Upcoming Jobs (done)
- `ProductionController@queue` now also returns **`upcoming`** — WOS at this section still `pending` while an EARLIER section is active (`in_progress`/`rework`/`ready`), i.e. jobs heading this way but not yet transferred here. Each row: current location (nearest active upstream section), `stops_away`, qty, due, overall `production_progress`. Sorted by `stops_away`.
- **Production Queue page** renders an **"Upcoming Jobs"** card under Active Jobs (distance chip "N stops away", "Now at <section>", View → WO detail). Lets a supervisor plan machines/material ahead.

### Items move between shops ONE BY ONE (2026-10-31) — READ WITH PHASE 3
> BITAC's 2026-10-10 run-through: *"আংশিক জব ট্রান্সফার টু নেক্সট করা যাবে"*. A multi-item job's finished item could not move on while another item was unfinished: the section's output was the **MIN `completed_qty` across every step of every item**, so one slow item held all the others.

- **An item = its operation sheet** (one per job item); its **lane** at a section = that sheet's steps there (`WorkOrderSection::lanes()`). **`work_order_sections.item_ledger`** (JSON, migration `..._000098`) = `{sheet_id: {r: received, f: forwarded}}`.
- Per item: `itemOutputQty` (min completed over ITS steps here), `itemTargetQty`, `itemForwardedQty`, `itemForwardableQty`, **`itemReceivedQty`** — ⚠️ **null = ungated when no EARLIER section in the routing has work on that item** (`hasWorkUpstream`), so an item that skips the first shops starts where its work starts. The job-level `sectionOutputQty` / `sectionTargetQty` / `forwardableQty` / `forwardedQtyTotal` / `effectiveReceivedQty` are now the **sum of the lanes** — for a one-item job exactly what they always were.
- **`transfer()` takes `items` = {sheet_id: qty}**, each capped at that item's forwardable (`items.N` error); a plain `qty` still works on a one-item job and is refused on a multi-item one. Each item goes to **the next stop that has work on it, or the next non-shop stop (QC)**; a shop records the item's arrival in its ledger, QC only the job-level `received_qty` (sum). One handoff per destination, its note naming each item and quantity. The section **completes only when every item is forwarded in full** (`allItemsForwarded()`). `received_qty` / `forwarded_qty` columns are still bumped by the sums (reroute's "touched" checks read them).
- **Every input cap is per item**: logging output (the first operation's cap is `itemReceivedQty`), the job page's `inputCapsFor`, the bench queue, the shop queue's "Ready to transfer" + received figure per item row, and the **sidebar badge** (`HandleInertiaRequests`, which now eager-loads `workOrder.sections`).
- **Release** (`PcdReleaseService::approveRelease`) opens the first section **and any later section where an item starts** (an ungated lane), and tells each.
- Job page: the **Transfer dialog has a quantity per item** (`wos.transfer_lanes`); each item block says what of it was received and what is ready to transfer.
- ⚠️ **Jobs already moving keep their place**: the old figures meant N of EVERY item, so migration 000098 gives each item with work at a section that section's `received_qty` / `forwarded_qty`. `itemReceivedQty` also falls back to `received_qty` on a row with no ledger at all. Verified on a copy, 20 checks (three items, one skipping CNC; partial transfers; caps; completion; QC; a one-item job; a pre-ledger row) + the backfill both ways.

### Phase 3 — Partial forward + NO auto-forward (done) — IMPORTANT
- **Logging output NEVER advances the job anymore.** `logProduction`/`deleteProductionLog` no longer call `syncWoSectionStatuses` — they only record completion at the current section. (`syncWoSectionStatuses` still exists for the legacy no-target Start/Complete `markStep` path.)
- **Section qty ledger** on `work_order_sections`: `received_qty` (nullable — how much arrived from upstream; **null = ungated**, i.e. the first/raw-material section) + `forwarded_qty` (how much already sent on). `section_handoffs.qty` records each partial transfer.
- **Explicit transfer** = the ONLY way a job advances: `ProductionController@transfer` (route `production.transfer`). Forwardable = `WorkOrderSection::forwardableQty()` = section output (min completed_qty across the section's steps) − forwarded_qty. Transfer bumps this section's `forwarded_qty`, sets the next production section's `received_qty += qty` and status pending→ready, writes a forward handoff with qty. Section auto-**completes** only when `forwarded_qty ≥ sectionTargetQty()`; last section fully forwarded → WO `qc_hold`.
- **Downstream gating:** `logProduction` caps qty by `effectiveReceivedQty()` (null=ungated first section; downstream with nothing received = 0 → blocked with a "not received enough" message). Model helpers: `sectionSteps/sectionOutputQty/sectionTargetQty/forwardableQty/isFirstInRouting/effectiveReceivedQty`.
- **Don't lose done-but-unforwarded jobs:** the shop queue (`expandWosForQueue`) keeps showing a WOS while it has **`forwardableQty() > 0`** even after every op is `completed` (else the in-charge can't find it to Transfer). Such rows carry `ready_to_transfer` → the Queue shows a "Ready to transfer" badge. (Sub-section queues don't — transfer is the shop's job, so a sub-section's completed step correctly leaves its queue.)
- **Queue visibility** (`expandWosForQueue`) now shows an item at a section when the WOS is active AND the item has any **open step there** — no longer gated on the single "current step", so an item can be at two sections at once (partial flow). Availability is gated upstream by the transfer that sets the WOS `ready` + `received_qty`. The **sidebar badge count** (`HandleInertiaRequests`) uses the SAME open-step rule so counts match the queue.
- **Received-cap display:** a downstream section shows quantities capped by what it RECEIVED, not the full item qty. Production Show step rows use `effTarget = min(target_qty, received_qty)` for the progress bar / "N left" / Log-Output max (with "(of X total)" hint); the Log Output button disables when all received pieces are done ("waiting for transfer"). Queue rows + the op-item block header show "Received 5 / 10" when gated. `serializeWosForQueue` ships `received_qty`; Production Show ships it on `wos`.
- **Production Show layout (2-column):** full-width header (job info + flow ledger, no action buttons) + banners, then a `lg:grid-cols-3` grid — **left (col-span-2):** Routing, Operations, Queries, Handoff History; **right sidebar:** an **Actions** card (Transfer/Complete-Rework, Send Back, Flag Bottleneck, Request Maintenance, Full Cycle, Back to Queue — all `w-full`) + a **Documents** card (per-item **View Operation Sheet** yellow button + **Reference — drawings & samples** chips; `docItems` = op_items with a sheet or references).
- **Production Show:** header has a **flow ledger** (Received / Completed here / Transferred / Ready to transfer) + a **Transfer** button (partial qty modal, default = forwardable; "Transfer & Send to QC" on the last section). Rework still uses the old Complete-Rework path. Log form: "Produced"→**Completed**, machine/operator marked **optional**. Handoff history shows the transferred **N pcs** badge. Each item block header has a **yellow "View Operation Sheet"** button → opens the op-sheet PDF in `PdfPopupModal` (via `production.op-sheet.pdf?preview=base64`; route delegates to `OperationSheetController@pdf` but gated by `view production` so the shop floor can open it without op-sheet view rights). Below the header, a **Reference — drawings & samples** strip shows the RFQ item's `drawings`/`samplePhotos` (loaded via `items.rfqItem.drawings/samplePhotos`, packed as `op_items[].references[]` with `is_image`/`kind`) as thumbnails/chips with **View + Download**. The live "running" timer is hidden for qty-mode steps (only legacy Start/Complete steps show it).
- **PCD assigns section weight** on the routing page (Phase 2.5); operations are qty-only.

### Phase 2.5 — Section-level weightage (done) — IMPORTANT, replaced per-operation weight
- **Weightage now lives on the SECTION, not the operation.** `work_order_sections.weight_pct` (decimal, sums to 100 across a WO's routing). The old confusing per-operation `operation_steps.weight_pct` is no longer used/displayed (column kept for back-compat; defaults 0).
- **PCD assigns it on the Work Order routing page** (`Pcd/SectionAssign.tsx`): each routing row has a **Weightage %** column + an **Auto-balance** button + a running **Σ total** badge (green at 100). `WorkOrderSectionController@update` validates `sections.*.weight_pct` and persists; `@edit` ships current weights.
- **Operations are tracked by QUANTITY only** (Phase 2 Target Qty). Op-sheet Builder's per-step weight field + "Equal Split" summary were **removed**.
- **Progress rollup (single source = `WorkOrder::getProductionProgressAttribute`):** section completion = `WorkOrderSection::progressFraction()` (qty-average of that section's operation steps, status fallback for stepless sections e.g. QC). Job progress = `Σ(section_weight × section_fraction) / Σ(section_weight)` (equal-weight when no weights set). `WorkOrder::sectionProgressBreakdown()` returns per-section rows. **DashboardController, WorkOrderController (list), ToolRegistry now all delegate to `$wo->production_progress`** (don't re-implement). `WorkOrderController::packSheetForShow` per-item pct = avg(progressFraction).
- **Production Show:** the confusing per-operation "33.3% of progress" stamp is **gone**; the header shows one **"X% of job · Y% done"** violet badge (section weight + section completion) from `wos.weight_pct` / `wos.section_progress`. Operations show only the qty bar.

### Phase 2 — Quantity model + daily log (done)
- `operation_steps` IS the production "leg": added `sub_section_id` (FK sections), `target_qty` (defaults to item qty at op-sheet create/update), `completed_qty` (denormalised, kept in sync). `OperationStep::progressFraction()` = completed_qty/target_qty (status fallback when no target). `remaining_qty` accessor.
- New `production_logs` table + `ProductionLog` model — daily, item-wise output (qty, machine, operator, date, hours, remarks). Drives completed_qty.
- **Op-sheet Builder (PCD):** per step has a **Target Qty** input (defaults to item qty). **No sub-section field** — PCD routes to the shop only (see ownership rule above). Machines scope to the section.
- **Production Show (shop):** each step has an inline **"Assign sub-section…" select** (shown when the shop has sub-sections and the WOS is active) → `ProductionController@assignSubSection` (route `production.op-steps.assign-sub`), validates the chosen sub-section is a child of the step's shop, sets `operation_steps.sub_section_id`. This is where the in-charge decides the sub-shop after arrival.
- **Production Show:** each step shows a **qty progress bar** (produced/target/left) + **"Log Output"** form (qty ≤ remaining, machine, operator, date, remarks) + **log history** (delete rolls back). `ProductionController@logProduction` / `@deleteProductionLog` (routes `production.op-steps.log`, `production.logs.destroy`) bump completed_qty, set step status (in_progress / completed when target met), re-run `syncWoSectionStatuses` so finished work advances. Qty-mode steps (target>0) replace the old Start/Complete buttons; legacy/no-target steps keep them.
- **Progress is now quantity-aware** everywhere (per-step `progressFraction()`); the overall WO rollup was later changed to section-weighted — see Phase 2.5.

### Phase 1 — Sub-sections (done)
- `sections.parent_id` (self-FK, **one level deep**). `Section`: `parent()`/`children()`, scopes `topLevel()`/`subSections()`, `isSubSection()`. A sub-section is always `type=production_shop`.
- `Admin/SectionController` shows sections as a one-level tree (parent then its sub-sections), validates parent must be a top-level production shop, blocks deleting a parent that has sub-sections. Create/Edit form has a "Parent Section" select (locks type to production_shop; disabled if the section already has children).
- Machines attach to the **leaf** (sub-section if the shop has them): `MachineController::sectionOptions()` returns shops + sub-sections ordered hierarchically; the machine form's Section dropdown indents sub-sections ("↳ … under <parent>").

## 🧾 মূসক ৬.৩ — কর চালানপত্র (2026-09)

> **Billing & Accounts → মূসক ৬.৩.** The NBR VAT challan, transcribed from an original BITAC issued (challan no. 45), so nothing about the layout is guessed.

- `musak_challans` + `musak_challan_items`, `MusakChallan(Item)`, `MusakChallanController`, `App\Services\MusakChallanRenderer`, `Pages/MusakChallan/{Index,Create}.tsx`. Draft → issue in one form, edit, delete (draft only), and the PDF in **প্রথম / দ্বিতীয় / তৃতীয় কপি** (`?copy=1|2|3`).
- ⚠️ **It is an NBR form, not BITAC stationery** — its own masthead (গণপ্রজাতন্ত্রী বাংলাদেশ সরকার / জাতীয় রাজস্ব বোর্ড) and the boxed মূসক-৬.৩ label top-right. It goes through **`BitacLetterhead::renderPlain()`**, which brings the Tinos/Nikosh setup and Bangla shaping without the pad. Never render it with `render()`.
- ⚠️ **Every figure is STORED, never derived at print time.** A tax challan is a legal document: what it printed must not change because the customer's address, the centre's BIN or a quotation rate was edited afterwards. All header fields are typed (prefilled), and buyer/supplier name, BIN and address are snapshots on the row — verified by renaming the customer after issue and reprinting.
- ⚠️ **Nothing raises a tax challan automatically** — see the decoupling note below. The bill offers it: an invoice with no challan shows **+ মূসক ৬.৩** (→ `musak-challans/create?invoice=N`, prefilled), one with a challan links straight to it.
- **The arithmetic lives on the server** — `MusakChallanService::computeLine()` is the one rule, used by the typed form (`syncItems`) and the auto-raised challan alike, so the two cannot disagree. The browser recomputes it only so the preparer can watch. Per line: `value = qty × unit_price` (col ৬, incl. the line's tax, ex VAT), `base = value / (1 + tax_rate%)`, `sd = base × sd_rate%` (col ৮), **`vat = (base + sd) × vat_rate%`** (col ১০ — সম্পূরক শুল্ক is part of the taxable base, not a parallel charge), `col ১১ = ৬ + ৮ + ১০`. সর্বমোট totals ৬, ৮, ১০ and ১১ only, as on the form.
- ⚠️ **Money is WHOLE TAKA**, as on the printed original: 290,909 + 10% = **29,091** → a round **320,000**. Rounding happens when the figure is *stored*, not at print time, so the saved numbers and the paper are identical and সর্বমোট always equals the sum of its column. **The unit price (col ৫) is the exception and keeps its paisa** — it is a per-piece price, not a total, and rounding it would move `1000 × ৳12.50` to ৳13,000.
- ⚠️ **The unit price carries the tax (AIT); VAT is its own column** (BITAC, 2026-10-31, replacing the 2026-09-29 "VAT only" rule that dropped the AIT). `musak_challan_items.tax_rate` (migration `..._000095`) = how much of the unit price is tax. A bill's line is priced `gross × (1 + tax/100) / (1 + (vat+tax)/100)` = `base × (1 + tax/100)`; `computeLine(…, $taxRate)` works SD and VAT out on the price **without** the tax (`value / (1 + tax/100)`), so col ১১ = unit price + tax + VAT = **the bill's figure** (verified: ৳120,000 bill → 10 × 10,500 + VAT 15,000 = 120,000). The form has a **কর %** column per line and warns when the challan does not come to the bill. ⚠️ So col ১০ is VAT on the price without tax — it is **not** col ৬ × rate when a line has tax. The PDF footnote reads *একক মূল্য আয়কর (AIT) সহ, মূসক ব্যতীত* when any line has tax, else the form's own *সকল প্রকার কর ব্যতীত মূল্য*. Lines with `tax_rate = 0` (every challan before this) compute and print exactly as before.
- ⚠️ **The VAT rate comes from the document, never a constant** — the sample challan is at **10%**, not the 15% the quotation form defaults to.
- New columns: **`centers.bin_number`** (নিবন্ধিত ব্যক্তির বিআইএন, on Admin → Centers) and **`customers.bin_number`** (ক্রেতার বিআইএন, on the customer form). `InvoiceService` had been reading `customers.bin_number` all along — **the column simply never existed**, so the tax invoice has always printed a blank there. It works now.
- An **issued** challan cannot be deleted (redirect + flash) — it records something that left the premises. Only a draft goes.
- **Sign Document, as on the bill** (BITAC, 2026-10-27): **Sign** / **Unsign** on each row of the
  মূসক ৬.৩ list (it has no page of its own), `POST|DELETE musak-challans/{id}/sign`, gated
  **`create invoices`** (the bill's rule). The officer signs with **his own** saved blocks (default
  preselected) or a drawn one — another officer's block is refused by `SignatureResolver` — and
  **becomes the দায়িত্বপ্রাপ্ত ব্যক্তি** whose name and designation print beside it. `signed_by` /
  `signed_at` (migration `..._000092`); the list says *Signed · name* / *Not signed*.
- ⚠️ **The PDF used to print the named signatory's DEFAULT signature whenever none was stored** —
  naming someone on the form signed for them. That fallback is gone: only a signature someone put on
  it prints. Migration 000092 **fixed the signature an issued challan was printing onto it**, so a
  reprint is unchanged (drafts left unsigned).
- ⚠️ **Saving the form no longer un-signs it**: no block picked + same signatory keeps the signature;
  a **different** signatory clears it (his to sign).
- ⚠️ **Asserting on decoded PDF text: never match a Bangla fragment containing a conjunct.** Shaping turns যুক্তাক্ষর into private-use ligatures, so `মূসক-৬.৩` can never appear in the decoded stream — it comes out as `{lig}সক-৬.৩`. Match on conjunct-free fragments. (Related: mPDF writes letter-spaced runs as `TJ`, not `Tj`.)

## 🧾💰 Delivery → Bill → মূসক ৬.৩ are three separate acts (2026-09-29)

> BITAC's rule: **the delivery challan belongs to the delivery; the bill and the tax challan do not.** They are raised whenever accounts get to them.

- **Delivery challan** — unchanged. It exists from the moment the delivery order does (`DeliveryChallanService`), printable from the Delivery list and from the PCD job detail.
- **The challan PDF is BITAC's printed challan, transcribed** (2026-09-30): DELIVERY CHALLAN title, No. / Date, Name, Address, Purchase Order No. + date (`customer_po_no` / `customer_wo_date`), Job No., a ruled **Part No. | Description | Quantity** table padded to 20 lines, and two hand-signed blocks — *Signature of receiver / Name / Designation / Phone Number* and *Signature / Executive Engineer / Production Control Division / Phone Number*. Lines come from `work_order_items` (PCD's copy), falling back to the quotation's. No vehicle/driver/notes/POD on it — the paper has none. ⚠️ Signature rules are **table-cell borders**: a border on a `<div>` inside a cell is drawn by mPDF the width of the text, or under every `<br>` line. The challan number on the Delivery list and a **Challan PDF** button on the delivery page both open it.
- ⚠️ **Confirming a delivery no longer raises the bill.** `DeliveryController@complete` used to call `InvoiceService::createFromDelivery()` inline, so an invoice was issued as a side effect of someone signing for goods. Billing is now **`InvoiceController@raise`** (`POST invoices/raise`, `permission:create invoices`, rules in `JobBilling` — see below), reached by a **Raise bill** button on delivered rows of the Delivery list. `CustomerNotifyService::invoiceIssued` moved with it — the customer hears about a bill when there is one.
- It **refuses with a redirect + flash, never `abort()`**: an unconfirmed delivery has nothing to bill, and a second click lands on the existing bill saying so.
- ⚠️ **And nothing raises the মূসক ৬.৩ automatically either.** It was briefly wired to fire with the invoice; BITAC did not want that coupling. A tax challan is issued deliberately, from the bill, through the form — so a person has checked the destination, the vehicle and the signatory before a legal document goes out. `MusakChallanService` keeps only `computeLine()` (the arithmetic) and `linesFor()` (pricing a bill's lines for the form).
- The chain still reads end to end in the UI: **Delivery → Raise bill → + মূসক ৬.৩**, each step a click, each one reversible only in the ways its own rules allow.
- Fixed while working here: **`DeliveryController@complete` 500'd whenever no note was typed** — `notes` is `nullable`, so it is simply absent from `$validated`, and reading it straight threw. The form always sends an empty string, which is why it never showed in the UI; anything posting without the key (the API, a test) hit it.

### Bills: advance, partial, full — `App\Services\JobBilling` (BITAC, 2026-11-02)
> BITAC: *"Partial eo bill need hoy, Full eo, abr Advance bill o hoy."* (A one-bill-after-full-delivery
> rule was tried the same day and withdrawn — never pushed.)

- **Delivery bill** (`invoices.kind = delivery`): **one or more delivered, signed challans of the job not
  billed yet** (`JobBilling::unbilled()`), ticked on **`GET invoices/raise?delivery=|work_order_id=`**
  (`Invoice/Raise.tsx`, `create invoices`; entry = **Raise bill** on the Delivery list and on Billing →
  Delivery Challans' "Not billed yet"). One challan = a partial bill; every challan = the full bill.
  - Priced **per delivered line × the quotation's unit price** (`work_order_items.quotation_item_id`
    → `quotation_items.unit_price`, VAT incl.; no link → the job's average per piece; a challan from
    before delivery lines → its total × the average). The lines are stored in **`invoice_items`**.
  - ⚠️ **`delivery_orders.invoice_id`** = the bill a challan went on — one bill per challan, many
    challans per bill. `raise` ignores any posted id that is not this job's unbilled challan, so a
    challan can never be billed twice. `DeliveryOrder::bill()` (belongsTo) is what every list reads;
    the old `invoice()` hasOne on `invoices.delivery_order_id` stays for legacy rows (migration 000104
    backfills `invoice_id` from it). `invoices.delivery_order_id` = the last challan on the bill.
  - The last bill of a fully delivered job takes the quotation's remainder exactly (a < ৳1 paisa
    drift goes on its last line). A job whose older bills already took the whole quotation (the
    pre-2026-11-02 bill-the-quotation-per-delivery behaviour) is refused ("already billed in full").
- **Advance bill** (`kind = advance`): before delivery, **`GET/POST invoices/advance`** (`Invoice/Advance.tsx`,
  "Advance bill" on Bills / Invoices): an amount, or a % of the quotation, plus a note — one line
  "Advance against Job … — 40% of the quotation. {note}". Capped at **`advance_room`** = quotation −
  goods billed − advance not yet recovered.
- **Recovery:** a delivery bill deducts the job's unrecovered advance from its goods value until it
  is used up — `goods_value`, `advance_adjusted`, `total_amount = goods − adjusted`. A bill wholly
  covered is stamped `paid`. So **Σ a job's bills = what was delivered, never past the quotation**.
- ⚠️ **Advance BILL ≠ advance PAYMENT.** `payments.kind = advance` (Payments → Record advance, then
  "Apply advance" on a bill) is cash received with no bill; an advance bill is a bill, paid like any
  other through `against_bill`. They are independent.
- **VAT / tax:** a bill's stored `subtotal/vat_amount/tax_amount` are of its own total
  (`JobBilling::taxSplit`, the quotation's proportions), so they add up across a job's bills. The bill
  page and PDF print the **goods** split (lines net of VAT in the same proportion), then *Value of goods*,
  *Less: advance billed*, *TOTAL DUE*. The PDF's VAT label now reads the bill's own `vat_rate` (it printed
  the config 15% whatever the quotation said). An advance bill prints **ADVANCE INVOICE**.
- `Invoice::challanDeliveries()` = the bill's challans (bill page Documents card `delivery_challans`,
  email / View & print all attach each, PDF *Challan No*, customer portal). মূসক ৬.৩ prefill
  (`MusakChallanService::linesFor`) takes the bill's own lines; its "challan ≠ bill" warning compares
  with the goods value.
- `invoice_items` is transactional → `TABLES_TO_WIPE` + `Reset.tsx`.
- ⚠️ Delivered vs Received will flag an advance-billed job "Billed more than delivered" until the goods
  catch up — that is the advance, not an error.
- Verified on a copy: advance ৳30,000 → partial (challan 1, ৳42,000 − ৳30,000 = ৳12,000) → full
  (two challans on one bill, ৳33,000) = ৳75,000, the quotation; double billing refused, over-quotation
  advance refused; PDFs, the bill page, the delivery lists; migration both ways.

## 📦 Full or partial delivery — the Partial Challan (2026-10-24)
> BITAC: *"PCD te একত্রে সকল মালামাল ডেলিভারি অথবা আংশিক ডেলিভারি (Partial Challan) দেখানো যাবে।"*

- **A delivery now records its lines**: `delivery_order_items` (per job item — `work_order_item_id`,
  description, part no, unit, quantity; migration `..._000087`). `delivery_orders.quantity_delivered`
  stays the **total** (Σ lines), so every ledger that reads it — `deliveredQty`, `deliverableQty`,
  billing, Delivered vs Received — is unchanged. It was an **unsigned INT** while job items are
  decimal; widened to decimal(12,2).
- **`App\Services\DeliveryLines::forWorkOrder($wo, $beforeDeliveryId = null)`** is the one answer per
  item: ordered · earlier (on committed deliveries) · remaining. The form, the save and the challan
  all read it. ⚠️ A delivery from before lines existed carries only a total: on a single-item job it
  counts against that item; on a multi-item job it cannot be split and stays unallocated (the
  job-wide QC cap still holds).
- **`DeliveryOrder::COMMITTED`** = scheduled / dispatched / delivered — the one list, read by
  `WorkOrder::committedDeliveryQty()` too (which used to leave out `dispatched`).
- **The form** (`Delivery/Create.tsx`): **Full delivery — all goods at once** (every item's remaining
  quantity, read-only; offered only when all of it has passed QC; after earlier deliveries it reads
  "Everything that is left") or **Partial delivery (Partial Challan)** (a quantity per item). ⚠️ The
  server **recomputes every line** — never trusts the form — refusing more of an item than is left
  (`lines.N.quantity`), nothing at all, or more than has passed QC; an item of another job is ignored.
- ⚠️ **`delivery_type` is recorded from the FIGURES, not the button**: `full` only when this one
  challan carries the whole order (nothing earlier, every item complete). "Everything that is left"
  after earlier deliveries is recorded **partial** — the last part of a partial delivery. Older
  deliveries (`delivery_type` NULL) read full/partial from their quantity (`DeliveryOrder::type`).
- **The challan** (`DeliveryChallanService`, restructured around one `render()`): a FULL delivery keeps
  BITAC's paper (Part No. | Description | Quantity, this challan's quantities); a PARTIAL one is
  titled **PARTIAL DELIVERY CHALLAN** (no "(আংশিক)" — BITAC, 2026-11-02) and lists **every** job item with Ordered · Delivered
  earlier · This challan · Balance, closing with "the balance is still to be delivered" or "the whole
  order has been delivered". Older deliveries keep the old layout (titled partial when they were).
- **PCD sees it**: a Full / Partial badge (`Components/Delivery/DeliveryTypeBadge`) and the lines on the
  Delivery list, the PCD job page's Deliveries card (`PcdDeliveryController::pack()` gained `type` +
  `lines`) and Billing → Delivery Challans.
- Fixed on the way: **`delivery_orders.scheduled_date` is NOT NULL but the form calls it optional** —
  leaving it blank 500'd the save (it did before this change too). Blank now means today.
- **Billing a job delivered in parts:** partial, full or advance bills — see `JobBilling` above.

## ✍️ The delivery challan is signed by PCD's নির্বাহী প্রকৌশলী (2026-10-27)
> BITAC: *"Delivery Challan create/initiate hoar por ata PCD'r XEN er kase jabe signature or approve er
> jonne, xen ata approve korle sign boshe jabe, approve korar por billing and accounts e visible hobe."*
> And: the delivery **cannot be confirmed** before he signs — the signed paper goes with the goods.

- **`App\Services\ChallanApproval`** holds the rules; `delivery_orders.challan_status` = `pending` ·
  `approved` · `rejected`, plus `challan_approved_by/_at`, **`challan_signature_path`**,
  `challan_rejected_by/_at`, `challan_rejection_reason` and **`created_by`** (nothing recorded who
  raised a delivery before) — migration `..._000090`. `DeliveryOrder::isChallanSigned()` /
  `scopeChallanSigned()` (null counts as signed).
- **Raised** (`DeliveryController@store`) → `pending`, and PCD's XEN at the job's centre is told
  (`challan_awaiting_signature` → `/pcd/inbox#challans`). The XEN pool is **`PcdReleaseService::xenIdsAt()`**
  — the same officer who releases jobs (`review pcd-inbox`, active, at the centre or centre-less); it
  replaced `reviewerIds`'s private query. ⚠️ **No XEN at the centre → approved on the spot, unsigned**
  (a gate with nobody behind it must not hold the goods).
- **He signs from his PCD Inbox** — a **Delivery challans to sign** card (`Components/Pcd/ChallansToSign`,
  `Pcd\ChallanSignController`): the challan PDF (`/pcd/inbox/challans/{id}/pdf` — his own door, since
  the PCD challan route needs `view pcd-inbox`, which he does not hold), **Sign** (SignaturePicker:
  his blocks, else drawn, else his default; stored as a PATH under `signatures/challans`, which is in
  the reset's wipe list) or **Reject** (reason required). Routes declared before `/inbox/{workOrder}`.
  The PCD Inbox menu's `navBadges.pcd_review` is finally shared: work orders to review + jobs to
  release + challans to sign.
- **Signed** → his block on the challan is **his signature image ALONE** — no rule, no typed
  "Signature / Executive Engineer / Production Control Division / Phone Number" (BITAC: *"signature
  image er moddhei name, designation, dept info thakbe"* — the scan carries them, so the typed lines
  printed everything twice). `SignatureBlock::html(…, 170pt)`, width only. An **unsigned** challan
  keeps the ruled, labelled space for a pen. The raiser is told.
- ⚠️ **Rejected → the delivery is CANCELLED** — a delivery cannot be edited, so there is nothing to
  send back to; cancelling frees its quantities (`COMMITTED` leaves it out) and PCD raises a corrected
  one. A job that had gone `ready_for_delivery` on that delivery's quantity is put back
  (partially delivered / QC passed / QC hold). ⚠️ **`delivery_orders.status` was an ENUM without
  `cancelled`** — MySQL refused the write; it is `varchar(30)` now.
- **Gated on the signature:** `complete()` refuses (redirect + flash) and the list offers **Complete**
  only for a signed, still-scheduled delivery; **Billing → Delivery Challans** lists and opens signed
  ones only; the **customer portal** shows / opens signed ones only. The bill's own challan is
  necessarily signed (bills come from delivered deliveries). The Delivery list, the Complete page and
  the PCD job page's Deliveries card all say where the challan stands.
- ⚠️ **Every challan from before is `approved`** (unsigned) — already on the road or delivered.
- Verified on a copy, 24 checks: the whole raise → wait → sign → confirm → bill path, a planner refused,
  a second click is a flash, the PDF gains exactly one image when signed, reject frees the quantity,
  no XEN goes straight through; and the migration both ways.

## 🖊 The receiver signs for the goods — on his phone, or on paper (2026-10-27)
> BITAC: the client sends a man to collect the goods; *"signature pad … ekta public link create hobe,
> oita j receiver asse tar sathe share korbe, she tar mobile e open kore sign kore dite parbe? …
> bitac atr jonne ekta tablet nite parbe."* Two ways, on the **Confirm Delivery** page:

1. **Sign on phone / tablet** — **Create signing link** shows a **QR code** (+ Copy, **Send on
   WhatsApp**, Open on this device). The receiver scans it, and on **`/receive/{token}`**
   (`DeliveryReceiptController`, `Pages/Public/ReceiveDelivery.tsx`, **no login**) types his
   **name, designation, mobile**, signs with his finger (`Components/SignaturePad`, touch) and ticks
   "I have received the goods listed above". PCD's page polls every 4 s and shows his signature;
   PCD then **Confirm Delivery**. A BITAC tablet simply opens the same link.
2. **Photo of signed challan** — he signs the printed challan with a pen; PCD types his name /
   designation / mobile and uploads a photo or scan (`pod/photos`).

- **`App\Services\DeliveryReceipt`** holds the rules. ⚠️ The link is a **bearer token on a public
  page**: 48 random characters (`delivery_orders.receipt_token`, unique), **24 hours**, **used once**
  (signing expires it; the page then only says "thank you"), and it only opens a challan the XEN has
  signed that is not yet delivered (`blocker()`). It shows **the challan, job, vehicle and the items
  with quantities — no prices, no contacts**. Routes throttled (60/min view, 10/min sign).
- ⚠️ **Anyone holding the link can POST**, so the "signature" must decode to a **real PNG** of sane
  dimensions before anything is written (`SignatureResolver::storeDrawn()` would save any bytes as
  `.png`).
- **New link** (e.g. the wrong person signed) **discards a signature PCD has not confirmed**, file
  included, and kills the old link. Choosing the photo way does the same.
- Stored on **`proof_of_deliveries`**: `proof_type` (`signature` | `photo`), `proof_path`,
  `received_by`, **`receiver_designation`**, **`receiver_phone`**, `delivered_at` (= when he signed /
  received), **`notes`**, **`signed_ip`** (migration `..._000091`). The creator of the delivery is
  told when he signs.
- ⚠️ **Fixed on the way: the old pad's signature never survived.** `complete()` wrote
  `signature_path`, `received_at` and `notes` — not columns and not fillable — so the drawn image was
  saved to disk and its path silently dropped; and the pad listened to **mouse events only**, so it
  never worked by touch.
- **The challan prints him** in "Signature of receiver": his drawn signature above the rule (a squiggle
  names nobody, so his **Name / Designation / Phone** are typed into the lines — unlike the XEN's
  uploaded block). A photo-signed delivery prints the typed lines; the photo is on file.
- Verified on a copy, 28 checks, and the public page looked at on a 390 px phone width.

## 🚚 Delivery Orders belong to PCD (2026-09)

- The menu **Delivery & Billing** is now **Billing & Accounts** and holds the money only — **Bills / Invoices** and **মূসক ৬.৩**. **Delivery Orders moved into the PCD group** (BITAC's instruction): the department that planned and routed the job also ships it. The module itself is unchanged and still lives at `/delivery`.
- ⚠️ **Reading the deliveries and acting on them are separate permissions** (2026-10-31): `delivery.create`/`.store` need **`create delivery`**, `delivery.complete`/`.receipt-link` need **`complete delivery`** — they used to ride on `view delivery` alone, so `management` (view only) could raise and confirm deliveries. The list's **New Delivery** / **Complete** follow the `can` prop; a viewer who cannot confirm sees the Complete page read-only, saying the planning desk confirms it.
- **PCD's Executive Engineer reads the Delivery Orders** (`view delivery`, migration `..._000097` + seeder) — he signs every challan and had no way to the list (BITAC's 2026-10-10 run-through).
- `pcd-officer` gained **`view delivery` / `create delivery` / `complete delivery`**, in the seeder *and* in migration `..._000047_give_pcd_the_delivery_orders` — a seeder edit alone only helps a fresh install, so on a live database the menu would have appeared for nobody.
- **PCD Job Detail carries the deliveries** raised against that job — a sky-dot **Deliveries** card listing each challan with its quantity, date, vehicle, status and a **challan PDF** button, plus "N of M delivered" in the header. Props come from `PcdInboxController@show` (`deliveries`, `delivered_qty`); each row is packed by `Pcd\PcdDeliveryController::pack()` and is handed the work order it already has, rather than refetching it per row.
- ⚠️ **`pcd.deliveries.challan` is a deliberate second door onto the same PDF.** `delivery.pdf` is gated by `view delivery`; the PCD job detail is open to anyone with `view pcd-inbox`, who need not hold it. Same service (`DeliveryChallanService`), same bytes — verified byte-length identical through both routes. The production op-sheet PDF has exactly this shape; don't "tidy" it by pointing the card at `delivery.pdf`.

## 📊 IED commercial reports (2026-09)

> `IED → Reports`. The four existing reports (Production, OEE, Rejection, Lead Time) look at
> the shop floor; these look at **who the work is for and what it is worth**.

One page, seven views (Target vs Achievement and the two factory-visit registers among them), sharing a financial-year and centre filter — `Ied\IedReportController`
+ `App\Services\IedReportService`. Only the view being looked at is queried.

> ⚠️ **BITAC renamed two tabs and redefined a third (2026-10-20).** The URL keys did NOT
> change (`view=clients|sector|pipeline`), so old links still open the right tab.

- **Stakeholder** (was *Client List*, key `clients`) — every stakeholder (= client; BITAC has no
  separate stakeholder directory) with their type, sector, job count and value for the year,
  biggest first. Print title **STAKEHOLDERS / স্টেকহোল্ডার তালিকা**.
- **Sector Wise Job** (was *By Type & Sector*, key `sector`) — jobs folded into Government /
  Private, then sector. **Unclassified customers are shown, not hidden**, so a gap in the data
  is never mistaken for a gap in the work. Print title **SECTOR WISE JOB / খাতভিত্তিক কাজ**.
- **Quotation Value** — what was quoted in the year, how much turned into work, and a
  month-by-month bar. One figure per job at the price that stands — see "Reports count a
  re-quotation's price, once" above.
- **Jobs in Pipeline** — ⚠️ **means "a quotation has been given and no order has come in"**
  (BITAC, 2026-10-20). **Nothing past the order** — it used to run six stages from Quoted to
  Ready to Deliver over the work orders; that was not what BITAC means by the pipeline, and
  `PIPELINE_STAGES` / `stageFor()` / `CLOSED_STATUSES` / `workOrderRows()` are gone with it.
  Deliberately **not** year-scoped — what is waiting is waiting; ageing is the time dimension.
  - In: the standing version per RFQ (`applyStanding(..., approvedCounts: false)`) whose status
    is `sent_to_customer` (*Awaiting the client's reply*), `revision_requested` (*Client asked
    for a revision*), `customer_accepted` (*Accepted — order not received*) or `superseded`
    (*Re-quotation in preparation* — the client still holds that price). Out: drafts,
    `approved` (approved internally, never sent), `customer_rejected`, `converted`.
  - ⚠️ **"No order" is checked on the RFQ**, not the quotation: any non-cancelled work order on
    the RFQ means the order came in; cancelling it puts the job back.
  - Each row: quotation (`Q-00142 v2`, memo no), stakeholder, the job (first RFQ item's first
    line, "+N more"), quoted on, **days waiting**, status, quoted value. **Longest waiting
    first** — it is a follow-up list. Summaries **by status** and **by age** (0–30, 31–60, 61–90,
    over 90 days); both sum to the total, and the print's total equals the screen's.
- **Factory Visited (পরিদর্শিত কারখানা)** and **Factory to be Visited (পরিদর্শিতব্য কারখানা)**
  (keys `visited`, `tovisit`; BITAC, 2026-10-20) — two tabs that are **entered as well as
  read** here. Columns as BITAC listed them: Sl · Name of Factory (dropdown) · Visitors Name ·
  Visited Work · Date · Remarks, and Sl · Name of Factory to be Visited · Visitors Name · Date ·
  Remarks. Each shows **every month of the financial year** (empty months too; 2027-28 has
  nine) with visits and factories, then the list grouped by month; both print.
  - ⚠️ **ONE table, `factory_visits`, not two.** A planned visit that happens is the same visit:
    **Mark as visited** (`POST ied/factory-visits/{id}/visited`) fills `visited_on` +
    `visit_work` (+ who actually went) on the planned row, so it leaves *to be visited* and lands
    in *visited* without being typed again. A visit nobody planned is added as visited directly
    (`planned_date` NULL). `status` = `planned` | `visited`; *to be visited* is dated by
    `planned_date`, *visited* by `visited_on`. A plan whose date has passed is flagged.
  - The factory dropdown is the **stakeholders** (`customers`), with **"Other factory"** to type
    one that is not a client. `factory_name` is **always stored** — a snapshot, so renaming the
    customer later does not rewrite a past visit.
  - The year's **Factories** total counts each factory once (case-folded), so it can be less
    than the sum of the months — the print says so.
  - **`manage factory-visits`** (new; migration `..._000074` + `BitacDepartmentRolesSeeder`,
    which now also creates the certificate + visit permissions before syncing) is held by
    **ied-officer** and **Executive Engineer (IED)**. Anyone who opens IED Reports can read;
    `canManageVisits` / `stakeholders` are only sent to someone who may enter.
  - `Ied\FactoryVisitController` (store / update / markVisited / destroy) redirects back to the
    tab and year it came from. UI: `Components/Reports/FactoryVisitsPanel.tsx`.
  - ⚠️ **`FinancialYear::range()` returns `CarbonImmutable`.** A month loop written
    `for (...; $m->addMonth())` never advances and runs out of memory — assign the step
    (`$m = $m->addMonth()`).
  - `factory_visits` is transactional → in `TABLES_TO_WIPE` + `Reset.tsx`.
- Work-order money comes from the linked quotation and work-order dates use
  `COALESCE(customer_wo_date, DATE(created_at))` — the same expressions as
  `TargetAchievementService`, so the two reports can never disagree. Cancelled work orders are
  excluded everywhere.

## 🖨 Every report prints (2026-10-04)

> All nine — IED's five (Stakeholder, Sector Wise Job, Quotation Value, Jobs in Pipeline, Target vs Achievement) and the four shop-floor ones (Production, OEE, Lead Time, Rejection Rate) — plus Receivables, which already did.

- **`App\Services\ReportSheetRenderer` is the one renderer.** A report is a title, a line saying what was asked for, some headline figures, one or more tables and a note; nine of them differ only in those contents. Each describes a **sheet** (`title_bn`, `title_en`, `subtitle`, `landscape`, `tiles[]`, `sections[]`, `notes`, `signatories[]`) and this lays it out. Nine bespoke renderers would be nine copies of the same table CSS drifting apart.
- The sheets live in **`App\Services\Reports\IedReportSheets`** and **`ProductionReportSheets`**. ⚠️ **They compute nothing** — they format figures the report already worked out. A second copy of the arithmetic is how a printed total comes to disagree with the screen.
- ⚠️ **`ReceivablesReportRenderer` was moved onto the shared renderer too.** It had its own copy of the table CSS, which is how one sheet quietly stops looking like the rest. Its 22-assertion test passed unchanged before and after, which is what made the refactor safe to do at all.

### How the print gets the screen's figures
- **Production reports: same method, same URL** — `?pdf=1` (or the `?preview=base64` that `PdfPopupModal` fetches with) makes `ReportController::respond()` return a sheet instead of an Inertia page. A separate pdf action would have to re-run the queries, and re-running is how two answers appear.
- **IED reports: `GET ied/reports/pdf`** taking the **same query string** as the page (`view`, `year`, `center_id`, `search`), both going through `IedReportController::resolve()` so the screen and the print cannot ask different questions. An unknown `view` falls back to the client list rather than failing.
- `?download=1` forces a save; otherwise it opens inline. Frontend: **`Components/Reports/ReportPdfButton.tsx`** (button + popup) on every report page.

### Things that bite when printing
- ⚠️ **No ৳ inside a figure column.** The symbol is Bengali script, so mPDF's `autoScriptToLang` wraps any number carrying it in `.lang_bn` and sets it in Nikosh — that column then sits at a different weight and width from its neighbours. `ReportSheetRenderer::money()` deliberately adds no sign; the unit is stated once in the subtitle.
- ⚠️ **No warning glyph (⚠️) in PRINTED text.** It is in neither Tinos nor Nikosh, so mPDF substitutes **DejaVuSansCondensed** and the sheet carries a third face. The OEE note did exactly this and was caught by asserting on the embedded fonts. Warnings belong in the code, not on BITAC paper.
- ⚠️ **Landscape is not cosmetic.** Past about six columns a figure wraps, and a wrapped figure cannot be read down a column. Production, OEE, Lead Time, Jobs in Pipeline and Receivables are `landscape`; the rest are portrait.
- ⚠️ **A report hands over Eloquent Collections as often as arrays** (`by_month`, `work_orders`, …). `array_map`/`array_column` die on a Collection, and they die at *print* time, not on the screen — so the sheet builders normalise through `self::rows()`.
- ⚠️ When testing page size: **`round()` returns a float**, so `=== 595` against an int is always false and every page reads as the wrong size. Cast it.
- Verified for all nine: the route answers, the bytes are a PDF, the page is A4 the right way round, nothing crosses the 18mm margin, the title and signatories are on it, **only Tinos and Nikosh are embedded**, `preview=base64` works, and the printed pipeline total equals the screen's own prop.

## 🎯 Target vs Achievement (2026-09)

> Taka, per centre, per financial year. `Reports → Target vs Achievement`.

- **Target**: `center_targets` (center_id, financial_year, target_amount, note, set_by), **one figure per centre per year** (unique). A centre admin sets their own; a super admin sets any and sees every centre side by side.
- **Achievement**: the value of work orders received. A work order carries **no money of its own**, so the figure comes from the quotation it was issued against (`work_orders.quotation_id` → `quotations.total_amount`). A revised quotation is fine — the WO points at the version actually accepted, so that is what counts.
- ⚠️ **Which year a work order falls in is `work_orders.customer_wo_date`** — the date on the CUSTOMER's own work order, entered on the Issue Work Order form — **not** when it was keyed in. A January work order entered in July belongs to January. Rows from before the column existed fall back to `created_at`, and the breakdown badges those rows "entered" so the figure stays honest.
- **Cancelled work orders are excluded** — IED rejecting one at the inbox sets exactly that status.
- Every figure is traceable: clicking a centre lists the work orders behind it with their quotation and version. A total nobody can trace is a total nobody trusts.

### It lives in IED → Reports now (2026-10-04)
- BITAC set the yearly figure from IED, so the report **and the form that sets it** moved onto the same desk: **IED → Reports → Target vs Achievement** (`?view=target`, a fifth tab beside Stakeholder / Sector Wise Job / Quotation Value / Jobs in Pipeline). The standalone entry under the production Reports group is gone and **`/reports/target-achievement` redirects** there carrying the year, because notifications and bookmarks written before the move point at it.
- Setting it needs the new permission **`set targets`** (migration `..._000059`, plus both seeders), held by **Executive Engineer (IED)**, **ied-officer** and **management**. ⚠️ `super-admin` is deliberately not granted — `Gate::before` already lets them past, so the grant would add nothing.
- ⚠️ **The target routes had to move OUT of `permission:view reports`.** An IED officer does not hold it, so left in that group the save and the breakdown would 403 for exactly the people whose job this now is. Store is `permission:set targets`; the breakdown is `permission:view rfqs|view reports` (Spatie's `|` is OR) so both desks can trace a figure.
- `canSetFor` arrives **empty** for a viewer without `set targets`, so the form is simply not rendered — and `TargetController@store` refuses the write as well. The screen only stays honest about what the person can do.
- The panel is `resources/js/Components/Reports/TargetAchievementPanel.tsx`; `Pages/Reports/TargetAchievement.tsx` is deleted. It owns **no figures and no year picker** — the IED page supplies both, and the numbers still come from `TargetAchievementService`, so there is one implementation and nothing can disagree. A year with no target set says so instead of showing an empty bar.

### ⚠️ `hasRole('super_admin')` is a role that does not exist
- The role is **`super-admin`, with a hyphen** — that is what the seeder creates and what every live account carries. **`User::isSuperAdmin()`** is now the one place that knows it (it accepts both spellings).
- This was not cosmetic here: `TargetController` and `Ied\IedReportController` both asked for `super_admin`, so the check was **always false** and a super admin was quietly scoped to a single centre — on Target vs Achievement that is the entire point of the report (seeing all six centres side by side). Both now call `User::isSuperAdmin()`.
- ⚠️ **About a dozen other call sites still spell it `super_admin`** — `CostEstimateController` (delete/edit rights), `QuotationController` (delete/edit rights), `EntityCommentController`, and others. They are all failing closed, so nobody is over-privileged, but a super admin is being refused things they should be allowed. Changing them alters who can delete documents, so it was left for BITAC to approve rather than swept in silently.

### ⚠️ The financial year is not fixed — `App\Support\FinancialYear`

| Financial year | Period |
|---|---|
| up to 2026–27 | 1 July – 30 June |
| **2027–28** | **nine months** — 1 July 2027 – 31 March 2028 |
| 2028–29 onward | 1 April – 31 March |

Bangladesh is moving the cycle to April–March from FY 2028–29, which makes 2027–28 a
nine-month transitional year. **Never hardcode a July–June pair — ask `FinancialYear`.** The
three windows meet exactly, with no gap or overlap (verified day by day across five years). The
2028 change is a cabinet decision, not law yet, so `LAST_JULY_START_YEAR` and
`FIRST_APRIL_START_YEAR` are the only two things to move if it shifts again.

## 📥 PCD Inbox → Job Planning — the boss reads it first (2026-09-30)

> BITAC's flow: IED forwards → **নির্বাহী প্রকৌশলী** sees a work order has arrived, reads it, and passes it on → only then is the job number, MR, routing and op sheet prepared.

- ⚠️ **The screen that used to be called "PCD Inbox" was never an inbox** — work did not arrive there, it was *done* there. It is **Job Planning** now (`/pcd/job-planning`, `PcdJobPlanningController`, `Pages/Pcd/JobPlanning.tsx`, routes `pcd.job-planning.*`), and the name **PCD Inbox** moved to the new first stop where work actually lands.
- **New status `pcd_review`, in FRONT of `pcd_pending`.** `pcd_pending` keeps its old meaning — "on the planning desk" — so **every work order already in flight stayed exactly where it was** and nothing had to be re-forwarded by hand. `status` is `varchar(30)`, so no enum widening.
- **`Pcd\PcdReviewController`** (`/pcd/inbox`, `Pages/Pcd/{Inbox,Review}.tsx`): list, read, **Forward to Job Planning** (optional note) or **Send back to IED** (reason **required** — a work order coming back with no explanation is one that got lost). Sending back sets `ied_pending` and clears `pcd_handoff_at/by`, so it reappears in the IED Work Order Inbox; IED is notified.
- ⚠️ **An engineer role name MUST carry its department.** BITAC has an Executive Engineer in **IED** *and* one in **PCD**, so a bare `Executive Engineer` role says nothing about what it should be able to do — and an earlier migration granted `review pcd-inbox` to exactly that role on the assumption it meant PCD's. It was IED's. The three roles are:
  - **`Executive Engineer (IED)`** — RFQs, quotations, cost estimates, approvals. **No PCD permissions.**
  - **`Executive Engineer (PCD)`** — holds **`review pcd-inbox`** → PCD Inbox.
  - **`Assistant Engineer (PCD)`** — holds the `pcd-officer` set incl. **`view pcd-inbox`** → Job Planning.
  ⚠️ **No role holds another's** — giving the planner `review pcd-inbox` collapses the two-step back into one. Verified: each can open only their own screen, and the bare titles no longer exist.
- Migration `..._000053_name_engineer_roles_by_department` **renames** the live `Executive Engineer` to `(IED)` rather than replacing it, so the officer on it keeps everything he had, and takes `review pcd-inbox` off it. `..._000052` mirrors the planning set from `pcd-officer`, which stays as the generic, canonical definition of the job; BITAC's staff are assigned the **designation** roles. All three are in `BitacDepartmentRolesSeeder` now.
### Two colours on the PCD job page (2026-10-03)
- **Indigo band = PCD's own work**: the **Work Order** (shop routing) and the **Operation Sheet** cards both wear a light indigo header (`bg-indigo-50`, dark indigo text — a solid saturated band was tried first and shouted over the content), so walking onto a long page says at a glance where the work is. Their count / "N of M done" sits in the band as a white pill, and the PDF + Edit buttons moved into it.
- **Amber band = what was ordered**: the **Job Details** card. Quantity and due date are tiles rather than rows, and **the due-date tile is coloured by how long is left** — rose past due (with "N days overdue"), amber within three days, emerald beyond. Priority is a badge (urgent rose / high amber / normal slate / low sky).
- **Emerald band = reference**: the **Documents** card (same light treatment), with a colour per kind of paper inside it — sky (RFQ letter), emerald (quotation), violet (cost estimate), teal (**Gate Pass In**) and amber (**Gate Pass Out**), opposite colours because one says what is on the floor and the other what has gone back.
- ⚠️ **Tone classes are written out in full, never built from a variable.** Tailwind only ships classes it can see in the source, so `bg-${tone}-100` silently produces no CSS. After changing them, grep the built stylesheet.

### Releasing a job to the shops needs the নির্বাহী প্রকৌশলী (2026-10-03)
- ⚠️ **Finishing the planning checklist no longer reaches the shop floor.** `PcdReleaseService::tryRelease()` used to flip `pcd_pending → released_to_shops` the instant the last gate went green. It now stops at **`pcd_release_pending`** and tells the **Executive Engineer (PCD)**; **`approveRelease()`** is what actually opens the floor — marks the first routing section `ready` and notifies its shop.
- `released_to_shops_at` / `released_by` keep their meaning: the moment work really reaches the floor, which is now the approval. The new **`release_requested_at`** records the earlier moment, when planning finished.
- **`/pcd/inbox/release/{workOrder}`** shows the নির্বাহী প্রকৌশলী what he is approving — the routing in sequence with weights, every item's operation sheet step by step, and the Documents card — then **Approve & release** or **Send back to planning** (reason required, job returns to `pcd_pending`, planner notified). Jobs awaiting release are listed on the PCD Inbox beside those awaiting review: same officer, same screen.
- ⚠️ **The release routes must be declared BEFORE `/inbox/{workOrder}`.** Laravel matches in registration order and takes the first hit, so with the parameter route first, `/pcd/inbox/release/5` binds `release` as the work order and 404s on the model.
- `tryRelease()` is **idempotent** — it leaves a job that is already waiting, or already released, alone. Five screens call it (MR approve/issue, routing save, op sheet save), so without that it would re-notify on every one.
- `pcd_release_pending` was added to the Job Planning list and the material-requisition lookups, so the planner keeps seeing the job while it waits.
- ⚠️ The two release gates are **routing + operation sheet**; the material requisition is optional (`WorkOrder::getPcdProgressAttribute`). A test that forgets the op sheet never exercises the gate at all.

#### The planner has to be told their job went up (2026-10-07)
> Reported from the live system: *"PCD planning theke ekta job er work order, op sheet create korlam… but ata e approval er jonne XEN er kase gese ei information ta dibena?"*

- ⚠️ **The নির্বাহী প্রকৌশলী was notified from day one; the PLANNER was told nothing.** They saved the op sheet, read "Operation sheet created." and saw a green **Ready** badge — the *same* badge a released job shows — with no hint the job had just gone up for someone else's approval. **An approval step nobody is told about reads as a job that has stalled.**
- **`PcdReleaseService::SENT_FOR_APPROVAL`** is the one sentence, appended by all five `tryRelease()` call sites (op sheet save, routing save, MR create/update/push-to-IMS). ⚠️ **`tryRelease()` now returns true ONLY when that call is what sent the job up** — it used to return true for "planning is complete", so a second save would have re-announced something that happened yesterday.
- **`checklistFor()` gained `awaiting_release` + `release_requested_at`** — a **third** state. `all_done` was already true while the job sat with the XEN, which is exactly why the green badge was wrong. The job page now carries a purple band naming the officer, how long it has been waiting, and that *nothing reaches the shop floor until he releases it*; the folded card badge reads "With the নির্বাহী প্রকৌশলী".
- Job Planning gained an **Awaiting Release** tile and tab. ⚠️ **`pcd_release_pending` was missing from `STATUS_BADGE`**, so the badge rendered unstyled and the label read a bare "pcd release pending". (`StatTile` has the same shape of trap: an unknown colour falls back to blue silently — `purple` had to be added to its map.)

#### ⚠️ No Executive Engineer (PCD) → the job was STRANDED
- **Nobody holds `review pcd-inbox` until BITAC assigns someone the `Executive Engineer (PCD)` role** — on this database that role has **zero users**. `NotifyService::toPermission` silently skips an empty fan-out, so finishing the planning parked the job at `pcd_release_pending` with **nobody told and nobody able to release it**. It stopped dead, looking planned and complete. That is the real reason the user's job appeared to go nowhere.
- **`tryRelease()` now releases straight to the shops when there is no reviewer at that centre** — the same deliberate shape as `ShopAssignment::gateActive()` (a shop with no XEN works as it always did) and an empty quotation approval chain. **A gate with nobody behind it must not hold the work up.**
- **`PcdReleaseService::reviewerIds()` is the one lookup** — it both decides whether the gate is live and *is* the recipient list (`NotifyService::send`, not `toPermission`). ⚠️ Two copies of that rule and a job could be held up for an officer who was never told about it. It carries `toPermission`'s centre rule verbatim: the job's centre **plus anyone with no centre set**.
- A missing permission row logs and releases, rather than stranding the job on a deploy without the seeder.
- ⚠️ **Turning the gate on is an admin act, not a deploy:** assign `Executive Engineer (PCD)` to someone. Until then jobs release as they did before 2026-10-03, which the test asserts in both directions.
- ⚠️ This local database has **no `work_order_sections`, `work_order_items` or `operation_sheets` at all** and **no user on the reviewer role**, so neither the gates nor the gate's absence is exercised by what happens to be lying around — the test builds the routing, the item, the op sheet + step, the XEN and (where there is only one centre) a second centre, and tears all of it down.

### The paperwork travels with the job (2026-10-03)
- BITAC's rule: when IED forwards a job, **everything belonging to that work goes with it** — the customer's RFQ letter, the approved quotation, **every Gate Pass In** raised against it, the **cost estimate(s)** it was priced from, and the work order's own attachments. PCD should not have to go looking.
- **`App\Services\PcdJobDocuments` is the one packer**, and **both** PCD screens render it through **`Components/Pcd/JobDocuments.tsx`** — the inbox (where the নির্বাহী প্রকৌশলী decides) and Job Planning. ⚠️ Two copies of this is how one screen quietly ends up showing less than the other; the boss and the planner must read the same papers.
- **Both directions.** The **In** pass says what physically arrived, the **Out** says what has gone back — PCD needs both to know what is actually on the floor. Each row carries its `direction` and the card groups them under BITAC's own labels, **Gate Pass In** / **Gate Pass Out**.
- ⚠️ **Every `pdf_url` points at a PCD door**, never at IED's own route. The gate pass PDF is gated by `view pcd` and the cost estimate PDF by `view cost-estimates`, and **no PCD role holds either** — linking straight at them hands the department a document it cannot open. `Pcd\PcdDocumentController` delegates to the same generators under `permission:view pcd-inbox|review pcd-inbox` (Spatie's `|` is OR). Verified: both PCD roles open them, and IED's own routes still refuse PCD.
- ⚠️ **The route carries the WORK ORDER and the document must belong to it** (`/pcd/job/{workOrder}/…`). A door keyed only on the document id would let anyone with `view pcd-inbox` pull *any* gate pass or estimate by guessing a number; each method proves the link to the job's RFQ and 404s otherwise. Verified with a pass from another RFQ.
- ⚠️ **Draft cost estimates are excluded** (BITAC, 2026-10-03) — a draft is costing still being worked on; it was never forwarded, and a shelf of them buried the figure that counts. Same line the money path already draws: `RfqItemPart::effectiveEstimate()` takes the newest **non-draft** estimate. A job whose costing is all still draft shows no cost estimate here, which is the honest answer.

- `pcd_handoff_at/by` still records **IED's** act (when it reached PCD at all); the boss's forward has its own **`pcd_forwarded_at`/`pcd_forwarded_by`/`pcd_review_note`**. The IED handoff note and the review note are both appended to `notes`, tagged `[IED → PCD · name, date]` / `[PCD Review · name, date]`.
- **IED now notifies `review pcd-inbox`, not `view pcd-inbox`** — nothing is plannable until review is done. The boss's forward then notifies the planners.
- ⚠️ **A stale `/pcd/inbox/{id}` link redirects to the planning desk** rather than refusing: notifications written before this step existed point there, and an old link must land somewhere useful. Deciding on a work order that has already moved on is a redirect + flash naming its current status, never an `abort()`.
- ⚠️ **Who gets the notification is decided by who holds the permission**, so granting one to a role puts that role on the fan-out. `review pcd-inbox` is therefore **NOT** granted to `super-admin`: `Gate::before` in `AuthServiceProvider` already lets them open any screen, so the grant would have added no access — only a notification for every work order in the system. **Access and being told about it are different things.**
- ⚠️ **`User` has no `CenterScope`**, so `NotifyService::toPermission()` reached permission-holders at *every* centre. It now takes an optional **`centerId:`** and the PCD flow passes the work order's. **Users with no centre set are always included** — not notifying someone at all is a worse failure than a little cross-centre noise, and unset centres are real here (the live Executive Engineer has none). Verified: a second centre's Executive Engineer is not told about a Dhaka work order, the Dhaka one and the centre-less one are.
- ⚠️ **`pcd_forwarded_at/by` and `pcd_review_note` had to go into `WorkOrder::$fillable`** — mass assignment drops anything missing from it *silently*, so the forward worked while the stamp was never written. (Same trap as `CostEstimate::approval_status`.)

## 📷 PCD completes a delivered job with production photos (2026-10-24)
> BITAC: *"Production photo (multiple) mandatory to complete a job, PCD have to submit to complete
> the job."* Their choices: completion comes **after delivery**, **shop + PCD** add photos, **≥ 2**.

- ⚠️ **Completion is a STAMP, not a status.** `work_orders.completed_at` / `completed_by` /
  `completion_note` (migration `..._000084`); the status stays **`delivered`**. ~46 references in
  24 files treat `delivered` as the end of a job (overdue, progress = 100, the portal, billing) —
  a new `completed` status would have had to be added to every one of them. `status_label` reads
  **Completed** for a delivered job with the stamp.
- **Photos are `work_order_files` rows of kind `production_photo`** (`WorkOrderFile::PRODUCTION_PHOTO`,
  `WorkOrder::productionPhotos()`), on the public disk under `work-orders/{id}/photos`, with an
  optional caption in `title`. JPG / PNG / WebP, ≤ 10 MB, up to 10 per upload. They are kept OUT of
  the plain attachment lists (`PcdJobDocuments`, the JobDetail `attachments` prop).
- **`JobCompletionController` holds the rules**: `pack()` (what both pages render),
  `completionBlocker()` (fully delivered? already completed? photos ≥ `WorkOrder::MIN_COMPLETION_PHOTOS`
  = 2), `savePhotos()`, `destroy()`, `complete()`. Two doors to add photos, same as the PDF doors:
  **`POST production/wos/{wos}/photos`** (`ProductionController@uploadPhotos`, behind the shop's own
  `authorizeAccess`) and **`POST pcd/job-planning/{wo}/photos`**. **`DELETE production-photos/{file}`**
  (`view production|view pcd-inbox`): whoever added it, or PCD.
- **`POST pcd/job-planning/{wo}/complete`** — refused (redirect + flash) unless fully delivered
  (`partially_delivered` is not), not completed already, with ≥ 2 photos. Optional note. IED
  (`view rfqs`, the job's centre) is told, linking to `/ied/jobs/{id}`, where the completion
  certificate is collected. ⚠️ **Once completed, the photos are locked** — nothing added or removed.
- UI: `Components/Production/ProductionPhotos.tsx` — the shop's job page (right column, under
  Material) and PCD's job page as **Job Completion** (`completeUrl` adds the note + **Complete Job**,
  or the blocker in plain words). Picked photos are staged with a caption each, then uploaded.
- **Job Planning now lists delivered jobs too**: a **To Complete** tile, **To Complete / Completed**
  tabs, and a photo count ("1 of 2 photos") in place of the planning steps. The planning-gap counts
  (WO / Op Sheet pending) ignore delivered jobs. The "Close" button there is still **cancel**, and is
  not offered on a delivered job.
- ⚠️ **The migration stamps every job ALREADY delivered as completed** (as of its `updated_at`, by
  nobody, note "Delivered before production photos were required — completed automatically."). They
  have no photos and the goods are gone, so they could never be completed and would sit in To
  Complete for ever. The rule applies from now on. Raw DB, no notifications on deploy.

## 📎 Issue Work Order: other documents beside the customer's WO copy (2026-10-24)
> BITAC: *"While adding work order, beside work order doc add others doc upload (multiple) option."*

- The **Issue Work Order** card on Quotation Show now has **Customer PO / Work Order Copy** and
  **Other Documents** side by side. Other documents: up to **10**, each ≤ 10 MB, PDF / image /
  Word / Excel / **DWG / DXF**, each with a **required title** ("Drawing GA-12") — BITAC: *"title
  soho lagbe, nahole tu buja jabena kota kiser file"*. A file with a blank title is refused per
  row (`other_titles.N`, after the main `validate()`, before anything is created); the box is also
  `required` in the browser.
- `QuotationController@convertToWorkOrder` takes **`other_files[]` + `other_titles[]`** (index-aligned)
  and stores each as a `work_order_files` row with **`kind = 'other'`** (the kind the table always
  allowed), `title` = the typed title, trimmed. ⚠️ Validated with **`extensions:`**, not `mimes:` —
  `mimes` guesses from the file's content and a DWG has no recognisable MIME type, so it would be
  refused.
- No new column, no new route: everything downstream already reads `$workOrder->files`. The **IED
  review page** (`Ied/WorkOrders/Show`) now shows a **Documents** card with every file — the WO copy
  first — instead of the PO copy alone, and **PCD's Documents card** (`PcdJobDocuments`) shows the
  title when there is one, subtitled "other document".

## 📝 Work order acceptance goes through an approval chain (2026-09)

- A work order issued from an approved quotation lands `ied_pending` in the IED inbox. Accepting it was guarded by **`permission:view rfqs` alone**, with no check on who created it — so whoever issued the WO could immediately wave it through to PCD.
- Acceptance is now a **chain, the same shape as quotations**: levels decided in order, each with remarks and a signature. `work_order_approvals` mirrors `quotation_approvals`; `App\Services\WorkOrderApprovalService` builds it (from `QuotationController` when the WO is issued) and answers `blockerFor($wo, $userId)`.
- **It is a SEPARATE chain from quotations.** `quotation_approval_settings.document_type` is `quotation` (quotations + cost estimates, as before) or **`work_order`**. Admin → Approval Chain has a switcher. The quotation already passed its approvers; putting the same people on the work order is the same signature twice.
- ⚠️ **No chain configured → no approval rows, and acceptance behaves exactly as it always did.** Deliberate: shipping this with an empty chain must not freeze every work order in the inbox. BITAC turns the gate on by adding approvers.
- Only the approver whose level is pending may accept **or reject**. The handoff to PCD (notes, `pcd_pending`, the PCD + customer notifications) runs **only when the last level approves**. A rejection stamps that step, deletes the pending levels below it, cancels the WO and reopens the quotation — as before.
- ⚠️ The unique on the settings table is now **`(center_id, document_type, level)`** (`qas_center_doc_level_unique`) — without the type, a work-order level 1 would collide with a quotation level 1 at the same centre. `center_id` stays leftmost so it still backs the centre foreign key. `ApprovalChainController::destroy` re-sequences **within one document type**, or deleting a quotation step would renumber the work-order chain.
- The inbox Show page renders the chain with each step's state, badges the viewer's own row, and disables Accept/Reject with the reason when it is not their turn.
- ⚠️ **Who is told follows the chain too** (2026-12-03): issuing a WO used to notify everyone with `view rfqs`, and
  the dashboard's *Work orders to accept* counted every `ied_pending` job for all of IED — so a job only
  Anisuzzaman could accept sat on Rakib's "Waiting for you" as well. Now, **with a chain**, only the
  lowest pending level is notified and counted, and the next level is notified when the one before
  accepts; **with no chain**, IED is told and counts it, as before.

## 🕵 The Audit Log records every change (2026-11-19)
> Reported from production: *"audit log e kono data ashtesena"* — System → Audit Log showed three
> `qc_passed` rows and nothing else.

- ⚠️ **It was not a display bug — almost nothing wrote to it.** `AuditService::log()` had six callers
  (QC pass / hold / NCR closed, the legacy shop-floor start / stop / downtime), and the page's own
  filter offered Created / Updated / Deleted / Status Changed events that nothing ever wrote.
- **`App\Traits\Audited`** on the records that matter — Rfq, Quotation, CostEstimate, WorkOrder,
  DeliveryOrder, Invoice, Payment, GatePass, MaterialRequisition, MusakChallan, MoneyReceipt,
  RfqLetter, OfficeNote, TaxRecord, QuotationApprovalSetting, GatePassApprover, User, Customer,
  Center. Each create / real change / delete is a row: `created` · `updated` · `status_changed`
  (any change touching `status`) · `deleted`, with the changed fields old → new in
  `old_values` / `new_values` and a readable `new_values.message` ("Quotation #32 v1: status
  approved → sent_to_customer"). The record's own number names it (`auditReference()`), the
  record's own `center_id` is the row's centre.
  - ⚠️ **Passwords and remember tokens are never recorded** — a password change reads `••••` →
    `(changed)`. Timestamps alone are not a change (a `touch()` writes nothing).
  - ⚠️ **Not written from the console** (migrations, seeders, tinker — a deploy must not write
    thousands of rows as somebody) unless `AuditService::$recordInConsole` is set (tests), and **not
    from the RFQ form's autosave** (`rfqs.autosave`, every 2.5 s).
  - ⚠️ A query-builder `->where()->update()` fires no model event, so it is not audited — the
    migrations' raw backfills, `syncInvoiceStatus`-style bulk writes. Use the model when it matters.
  - A failed write is logged and swallowed: the audit trail must never break the act it records.
- **`App\Listeners\RecordAuthEvent`** — `login`, `logout`, `login_failed`, staff and client portal.
  ⚠️ A failed sign-in carries the account TRIED as the record (`model_id`), never as the person
  (`user_id` NULL) — otherwise the log reads as though the officer did it.
- **The page** (`AuditLogController`, `Admin/AuditLog/Index.tsx`): event and record filters built from
  what is actually in the log, search over the description too (`CAST(new_values AS CHAR) LIKE`, for
  MySQL's JSON and MariaDB's longtext alike), page links (50 a page — it had none), the description
  wraps. ⚠️ **A client-portal row's `user_id` is a `customers` id** — reading `->user` named whichever
  staff member has that id; it reads the client now ("… (client)").
- ⚠️ **The IP was always Coolify's proxy (`10.0.1.x`).** `bootstrap/app.php` now `trustProxies` —
  **private-network hops only**, so a request straight from the internet cannot pick its own IP.
- ⚠️ **Found on the way: every listener in `app/Listeners` ran TWICE.** Laravel 11 discovers them
  from the `handle()` type-hint, and `AppServiceProvider` registered them by hand as well — so each
  new RFQ ran the auto-estimate and duplicate check twice and **sent every "New RFQ / Manual estimate
  needed" notification twice** (visible on production: paired `rfq_automation_logs`, paired
  notifications). The manual `Event::listen` lines are gone; `php artisan event:list` shows each once.
  **Don't register a listener in app/Listeners by hand.**
- Verified, 19 checks inside a rolled-back transaction: console silent, status change, ordinary
  update, touch, password, create / delete, sign-in / out / failed, the real IP through a private
  proxy and a forged one refused, the page's filters, client naming and search.

## 📊 Both dashboards read the current workflow (2026-11-19)
> BITAC: *"Dashboard r live dashboard 2tai software development er surute kora, er moddhe tu software e
> onek changes asse."* Both still counted the first version's statuses and tables.

- **`App\Services\DashboardMetrics` is the one source for `/dashboard` and `/dashboard/live`.** ⚠️ It
  computes no money of its own: receivables come from **`ReceivablesController::totals()`** (the page's
  own `build()`), the pipeline from **`IedReportService::pipeline()`**, the year's target from
  **`TargetAchievementService::forYear()`** — the dashboards are windows onto those reports.
- **`STAGES`** — where an open job is: IED acceptance (`ied_pending`, legacy draft/approved) · PCD planning
  (`pcd_review` / `pcd_pending` / `pcd_release_pending`) · In the shops · Inspection (`qc_hold`) ·
  Ready / part sent (`qc_passed` / `ready_for_delivery` / `partially_delivered`), then **Delivered, not
  billed** (signed challans with no `invoice_id`) and **To complete** (delivered, no `completed_at`).
- What was wrong before: **Active jobs** left out `partially_delivered` and everything at IED/PCD (it is
  now *Jobs in Hand* = not delivered / cancelled); **Outstanding** summed whole `issued` bills, ignoring
  part payments and advances (production read ৳4.07 L with ৳4.03 L of it held as an advance — it is
  **Net receivable** now, due − advance); **Conversion** divided this month's orders by this month's
  quotes (replaced by **Target vs Achievement** for the FY and **Orders this month**); **Pipeline** counted
  internally approved quotations (now IED's *awaiting order*); **Machines running** read op steps' machine
  ids (now `machines.current_state`); **Work centres** read the retired `work_centres` table (now the
  **shops**, a bench's machines counted for its shop); **Downtime** and the **alert feed** read the retired
  shop-floor log (now open **maintenance requests** and the **audit trail**); the pipeline donut printed raw
  status keys (now stages).
- ⚠️ **Machines are NOT centre-filtered by CenterScope here**: every machine on production has
  `center_id` NULL and the scope hides NULL rows once a centre is picked, so a Dhaka user saw none.
  `DashboardMetrics::machines()` = the centre's machines **plus** the unassigned ones. (Admin → Machines
  for a centre-fixed user has the same blind spot — not changed.)
- `/dashboard` adds **Waiting for you** (`waitingFor()`: approvals, IED inbox, PCD Inbox, jobs to plan,
  demands, MRs, notes, maintenance, challans to bill — each only for whose job it is), the **Job Flow**
  strip and a **Business** card. ⚠️ **Money only for `view payments` / `view reports` / `view all
  centres`** — a shop engineer's dashboard carries none, and the live page leaves Financial out for him.
- ⚠️ **`/dashboard/live` needed no sign-in at all** while showing the receivables, quotations and client
  names. It is `auth` + **`view live dashboard`** now (super-admin, management, shop-incharge, IED Staff,
  Head Office hold it; **Executive Engineer (PCD) does not** — grant in Admin → Roles if wanted). Its
  buttons in the layout sit in `LiveDashboardGate`. An office TV signs in once with "remember me".
- `LiveDashboardService` caches 8 s **per centre AND per money visibility** (`live_dashboard.{id}` /
  `.all`, plus `.nomoney`) — one key would show the first viewer's figures to the next.
- Verified on a copy of production: 13 checks (stages, money gated, Dhaka sees 64 machines, guest → sign
  in, shop engineer 403, management 200) and both pages looked at in a browser.
- **Target vs Achievement card** (2026-12-03, `Components/Dashboard/TargetAchievementCard.tsx`, above
  Business). ⚠️ **Wider than the money** (BITAC: IED, PCD and the centre head all see it): its own
  `target` prop from `DashboardMetrics::target()`, for money viewers **or** `view rfqs` / `view pcd-inbox` /
  `review pcd-inbox` / `head notes`. "Full report →" only for `view rfqs` / `view all centres` (who can
  open IED Reports) — PCD and the centre head get the card without the link. It shows a % ring, Achieved / Target / Remaining, **Expected by end of {month}**
  and **Ahead of / Behind plan**, and a **running-total line chart** — the target climbing evenly
  to the year's figure (dashed) and what was achieved up to this month (solid, ends at the current month;
  bars were tried first and the tiny achieved figure vanished beside twelve tall target bars), its last point labelled with the figure and %, and an **Against target / Achieved only** switch —
  against a ৳10 crore target a few lakh lies flat on the axis, so the second view puts the achievement on
  its own scale (each month's orders as bars + the running total), plus one bar per centre when the viewer sees several. Figures from
  **`TargetAchievementService::monthly()`** — the same work orders and dates as `forYear()`; the year's
  target is spread evenly over the FY's months (12, or 9 in 2027-28), the last month taking the rounding,
  so the months sum to the year exactly. "Full report →" opens IED Reports' target tab.

## ☠️ Nobody deletes a staff account that has worked (2026-10-06)

> Reported from the live system: a shop engineer's **Profile Settings** offered **Delete Account** — "permanently delete your account and all of its data".

- ⚠️ **It would have done far more than delete an account.** `quotations.created_by` and `work_orders.created_by` are **ON DELETE CASCADE**, and a work order carries down with it: `work_order_items`, `work_order_sections`, `operation_sheets` → `operation_steps` → `production_logs` / `operator_assignments`, `material_requisitions`, `qc_inspections` → `ncrs` → `rework_orders`, `section_handoffs`, `delivery_orders` → `proof_of_deliveries`, **`invoices` → `payments` → `payment_deductions` / `payment_files`**, and `completion_certificates`. One person, their own password, two clicks — and the quotations and work orders they had ever raised, with the whole money ledger hanging off them, were gone. 22 foreign keys into `users` are CASCADE; the other 62 are `SET NULL`.
- **The self-delete is gone root and branch**: the `profile.destroy` route, `ProfileController@destroy`, and `Profile/Partials/DeleteUserForm.tsx`. A note sits where the method was so nobody restores Breeze's default. `DELETE /profile` now answers 405.
- **Retiring someone is Deactivate**, which already existed and already works: `users.is_active` / `deactivated_at` / `deactivation_reason` on **Admin → Users**, and `LoginRequest` refuses an inactive staff login (verified: the account cannot sign in afterwards). The account stops working and **everything they did stays on the record with their name on it** — which is what a government system needs, not a hole where the work used to be.
- **`Admin\UserController@destroy` was an unguarded `$user->delete()`** — the same cascade, one click from the user list. It now refuses with a redirect + flash **naming what would have been destroyed** ("would also destroy 1 work orders") and pointing at Deactivate, and it refuses deleting your own account. An account that has genuinely done nothing — a mistyped one created an hour ago — still deletes cleanly.
- **`User::destructiveFootprint()`** is what decides: counts over every CASCADE path (quotations, work orders, QC inspections, rework orders, the three approval tables, stakeholder forms, service demand logs), returning only what is non-empty. `canBeHardDeleted()` is `=== []`.

### Only a super admin may delete, and only an account that has done nothing (2026-10-06)
- ⚠️ **The user list offered no Delete at all** — the guarded `destroy()` existed with no way to reach it. It is on the list now, as a trash icon, **only for a super admin**.
- ⚠️ **`admin.users.destroy` is gated on a ROLE, not a permission** — `role:super-admin|super_admin`, declared out of the resource (which keeps `permission:manage users` for everything else). `manage users` is held by **`it-admin`** too, and the cascade behind this route takes a person's quotations and work orders, with the whole payment ledger hanging off them. `destroy()` repeats the check itself, so a route file someone widens by accident does not cost an account.
- **`User::CASCADE_PATHS`** is now the one list of `label => [table, column]`, and both `destructiveFootprint()` (per user, for the refusal message) and **`User::hardDeletableIds(array $ids)`** (per page, for the button) read it. ⚠️ Two copies is how a row gets offered as deletable that the guard then refuses.
  - `hardDeletableIds()` exists because asking each row is **nine queries per user — 180 on a page of twenty**. It finds the ids that appear anywhere and takes the complement: **nine queries for the whole page**, asserted by the test.
  - Raw `DB::table`, so no `CenterScope` can hide work the database would still cascade away.
- **`can_delete` is per row and server-decided** (super admin **and** nothing against the account **and** not yourself), so the button is never offered where the server would refuse. An ordinary `it-admin` gets `false` on every row.
- An account that **has** worked still shows no Delete; reaching `destroy()` anyway refuses with a flash naming what would have gone ("would also destroy 1 work orders") and points at **Deactivate**.
- ⚠️ Testing a `role:` middleware: **Spatie's `RoleMiddleware` reads `Auth::guard()->user()`, not the request's user resolver.** Without an `Auth::login()` every call throws `notLoggedIn` — which looks exactly like the gate working, so the test tells the two refusals apart by message.
- ⚠️ The test **proves the cascade from `information_schema`** rather than assuming it, so if someone later changes a foreign key to `SET NULL` the guard's reason is re-checked rather than quietly outliving its cause.

## 🔁 A post changes hands — Hand over, never rename (2026-11-01)
> BITAC: accounts are made on the POST's email (xen.ied@…). *"Mr. Mir Md. Anisuzzaman j kaj gulu kore
> gese, ja approve kore gese, j sign kore gese sob e tar name, tar sign onujayi record thakbe. notun j
> asse she ja krbe sudu tai tar name record thakbe."*

- ⚠️ **Renaming the account is the wrong tool.** Every record points at an account id and shows that
  account's CURRENT name, and ~15 PDFs print the account's CURRENT default signature
  (`signatureAbsolutePath()` — cost estimate, gate pass, op sheet, QC, WO sheet, MR prepared-by, …).
  Renamed, every past approval reads the new name and old papers reprint with the new signature.
- **Admin → Users → edit → Hand over** (`POST admin/users/{user}/hand-over`, `manage users`,
  `UserController@handOver`, rules in **`App\Services\PostHandover`**):
  - the outgoing account is **retired** — name, signatures, history untouched; `is_active` false,
    `deactivation_reason` "Post handed over to …", email moved to `local.handed-over-YYYYMMDD-His@domain`,
    `users.handed_over_to_id` / `handed_over_at` (migration `..._000103`);
  - a **new account takes the post's email** — the new person's name, password (set by the admin),
    phone, designation (defaults to the old one), the same **roles, centre and section**; no signature
    (they upload their own);
  - **only what was waiting moves** — `PostHandover::TRANSFERS`: approval-chain places, gate pass and
    complaint decision-maker places, pending quotation / cost estimate / work order approvals (incl.
    forwarded), shop jobs held (`work_order_sections.assigned_to`, not completed), open operations,
    draft RFQ letters / মূসক ৬.৩ / unissued bill letters naming them as signatory, their draft or returned
    notes, open consultancy requests. Raw DB, no centre scope. The dialog previews the counts
    (`handover` prop) and the flash lists what moved. **Add a transfer there when a new "waiting on a
    person" column appears.**
- Refused (flash): your own account, an already handed-over or deactivated one, the same name. A
  retired account **cannot be re-activated** (Activate, or the form's toggle) — its record stays theirs.
  The edit pages link the two ("Retired account — handed over to …" / "Took over from …"); the list
  badges it **Handed over** "to X". Renaming an account with history shows an amber warning
  (`has_history`) pointing at Hand over — renaming is for spelling.
- ⚠️ **`SignOutInactiveStaff`** (web middleware, first) signs a deactivated staff account out on its
  next request. Before, `LoginRequest` only refused a NEW sign-in, so an open session kept working —
  after a hand over the outgoing officer could still have approved as the post. Applies to every
  deactivation, not just hand overs.
- Verified on a copy, 23 checks + the migration both ways.

## 📜 IED uploads a job's completion certificate (2026-10-20)
> BITAC: *"IED te job er কমপ্লেশন সার্টিফিকেট আপলোডের ব্যবস্থা থাকতে হবে, atar ekta submenu hobe Completion Certificates."*

- A certificate used to come **only from the client**, in the customer portal
  (uploaded or e-signed, after delivery). In practice the client hands BITAC a
  signed paper certificate, so **IED → Completion Certificates** gained an
  **Upload certificate** form: pick the job (searchable), signed by +
  designation, the certificate date (not in the future), the **client's own
  ref. no.**, the scan (PDF/JPG/PNG ≤ 10 MB), remarks.
- ⚠️ **The menu entry existed but nobody in IED could see it** — it was gated by
  `view completion-certificates`, which only super-admin held. Migration
  `..._000073` grants `view` + `manage completion-certificates` to **ied-officer**
  and **Executive Engineer (IED)**, `view` to **management** (and both seeders),
  so the submenu now appears for IED. `manage` (which already existed, unused)
  gates upload / replace / delete; **management can read but not upload, and is
  sent no job list.**
- New columns: **`source`** (`customer` = client portal · `ied` = uploaded by IED;
  every existing row is `customer`), **`uploaded_by`**, **`client_ref_no`**.
  `WorkOrder::completionCertificate()` (hasOne) is new.
- **One certificate per job.** A second upload for the same job is refused
  (redirect + flash naming the one there). **Only an IED upload can be replaced
  or deleted by staff** (`isIedUpload()`); a certificate the client issued is
  theirs — no edit/delete, refused server-side too. Replacing the file removes
  the old one; saving without a file keeps it. If the client later re-issues from
  the portal, the record becomes theirs (`source = customer`).
- **Which jobs can take one:** any job not **cancelled** without a certificate yet
  — delivered ones listed first, others flagged "not delivered yet", because a
  certificate for older work can arrive for a job whose status here never reached
  delivered. (The customer portal still only issues after delivery.)
- **IED → Jobs → a job** has a **Completion Certificate** card: the certificate
  (number, signed by, date, client ref, source, View) or an **Upload certificate**
  button → `/ied/completion-certificates?upload=<wo>&return=/ied/jobs/<wo>`, which
  opens the form on that job and comes back to the job page after saving
  (`return_to` is only honoured for `/ied/jobs/…`).
- The page's tiles: Total · From client · Uploaded by IED · **Delivered, no
  certificate** (what is still to be collected) · Avg rating. The client sees an
  IED-uploaded certificate on their own job in the portal (same `customer_id`).

## ⚠️ A row must never be written with NO centre (2026-09-29)

> Reported from the live system: the approval chain screen listed **Md Rakib Hassan → Mir Md. Anisuzzaman**, yet Quotation #18 sat pending with the **Director General**, who is not in the chain at all.

- **The cause was `HasCenter`.** It only filled `center_id` when a centre was active, and `current_center_id` is deliberately **null for a super admin who has not picked a centre** (that is what makes `CenterScope` show them everything). A row written in that state belonged to **no centre**.
- That is quietly fatal for per-centre configuration: the admin screen's query does not filter when no centre is active, so the chain **looked** correctly set up, while `forCenter($doc->center_id)` matched none of it — and every quotation and cost estimate fell through to the **management-role fallback**, i.e. the Director General. **Seeing all centres and writing into none are two different things.**
- **`HasCenter` now never writes NULL**: active centre → the signed-in user's own → **`Center::defaultId()`** (the lowest id, Dhaka — the same fallback the centre migration used). Reading is unchanged, so a super admin still sees every centre.
- **`QuotationApprovalSetting::resolveFor($centerId, $docType)` is what every chain builder calls now** (quotation, cost estimate, work order). A document with **no centre at all** — only possible for rows written before this fix — falls back to the default centre's chain. ⚠️ A **real** centre with no chain of its own does **not** borrow another's: chains are separate per centre (BITAC's decision), so that case keeps the management fallback. Verified both ways.
- **Admin → Approval Chain now reads and writes one centre explicitly** (`withoutGlobalScopes()->where('center_id', …)`), instead of relying on the scope. It also sets `center_id` on create rather than leaving it to the trait, and computes the next level within that centre.
- Migration `..._000050_repair_centreless_approval_chains` gives the orphaned configuration the default centre and **rebuilds the chain of quotations still awaiting their first decision**. ⚠️ It only touches a quotation when **every** approval row is still `pending` — rebuilding a chain someone has already signed would erase a decision that was really made.

## 🏢 Approval chains are PER CENTRE (2026-09)

- **`quotation_approval_settings` drives BOTH quotations and cost estimates** — `QuotationService::createApprovalChain()` and `CostEstimateController::buildApprovalChain()` read the same rows. The table name is historical; don't assume it is quotation-only.
- It and `gate_pass_approvers` now carry **`center_id`**, and both models use `HasCenter`. Chains are **separate per centre** — no shared head-office steps (BITAC's decision).
- ⚠️ **Building a chain follows the DOCUMENT's centre, never the session's.** Use **`QuotationApprovalSetting::forCenter($doc->center_id)`**, which deliberately bypasses the global scope — a super admin with another centre selected (or none) must still get the chain the document belongs to. `HasCenter`'s scope is for the *admin screen*, where the active centre is the right answer.
- The empty-chain fallback (`User::role('management')->take(2)`) is centre-filtered too, or a centre with no chain would pull another centre's managers.
- **`GatePassApprover::isApprover($userId, $centerId)`** takes the **pass's** centre. Passing null asks "an approver anywhere", which is only right for deciding whether a *list* shows an action column before any pass is in hand; `approve()`/`reject()` always pass the real centre.
- ⚠️ **The old UNIQUE indexes were global and had to go composite**: `UNIQUE(level)` meant Dhaka's level 1 blocked Chittagong's, and `UNIQUE(user_id)` meant one officer couldn't approve at two centres. Now `UNIQUE(center_id, level)` and `UNIQUE(user_id, center_id)` — **`user_id` stays leftmost** on the latter so it still backs `gate_pass_approvers_user_id_foreign` (MySQL refuses to drop the last index a foreign key sits on; the first attempt at that migration died exactly there).
- Verified with a second centre: each centre's quotation and cost estimate build only their own approvers, both centres can hold the same level, a Dhaka approver is refused on a Chittagong pass, and one person can now be an approver at both.

## 🏭 Customer Type + Sector (2026-09)

> The basis of IED's sector-wise reporting.

- Every client is a **Government Entity** or a **Private Organization** (`customers.customer_type`, `Customer::TYPES`) and sits in a **sector** (`customers.sector_id`). Both are **nullable** — the 15 pre-existing customers read as **"Unspecified"** (`customer_type_label`) until someone classifies them.
- **Sectors are master data the admin creates — nothing hardcoded.** Admin → Master Data → **Client Sectors** (`Admin\SectorController`, `Admin/Sectors/Index.tsx`, inline add/edit).
- `sectors.applies_to` is `government` / `private` / **`both`** — one list, each row tagged. The customer form narrows the sector dropdown to the chosen type, and **clears a sector that no longer fits** when the type changes.
- ⚠️ **Sectors are NATIONAL — no `HasCenter`, deliberately unlike `job_categories` and the rest of master data.** Per-centre rows would give Dhaka and Chittagong each their own "Power" with a different id, and "jobs by sector across BITAC" could then only group by name — which breaks the first time someone types it differently. One list keeps the figures comparable. The flip side: editing it changes what every centre sees, so it belongs to a super admin.
- A sector **already attached to customers is deactivated, not deleted** — deleting would blank their classification and skew past reports. An unused one deletes outright.
- The reporting shape this exists for: `customers` LEFT JOIN `sectors`, grouped by `COALESCE(customer_type,'unspecified')` and sector name.

## ⏭ An approval chain is decided IN ORDER (2026-12-03)
> Reported from production, Quotation #42: Checked By (Md Rakib Hassan) had not approved, yet it sat on
> **both** his and the Approved By officer's Approvals list.

- ⚠️ **Nothing enforced the order on quotations or cost estimates.** Submission notified **every**
  approver; My Approvals listed every pending row; the quotation / estimate page gave Approve to anyone
  with a pending row; and approve / reject / request changes / forward looked up "a pending row of
  mine" — so the Approved By officer could pass a document nobody had checked. (Work orders already had
  the rule — `WorkOrderApprovalService::blockerFor`.)
- **`App\Support\ApprovalTurn::apply($query, $table)`** is the one rule: a row is on turn when its
  `level` is the **lowest still pending** on its document. Scopes **`QuotationApproval::onTurn()`** /
  **`CostEstimateApproval::onTurn()`**; works on `DB::table()` too (the dashboard).
- Applied to: both show pages' `canApprove`, every approve / reject / request-changes / forward lookup,
  the submit notification (**only level 1 is told**), My Approvals' Pending tab + count, and the
  dashboard's *Waiting for you*. **After a level approves, the next level is notified** ("… was
  approved by X and now needs your approval") — that is the only time they hear of it.
- ⚠️ **My Approvals' own Approve / Reject wrote the row directly** — no turn, no signature, no next-level
  notice, no revision history. `PendingApprovalsController` now hands the decision to
  `QuotationController@approve|reject` / `CostEstimateController@approveEstimate|rejectEstimate`, so a
  decision from the list is the same act as one on the page.
- Verified on a copy of production (Q42, rolled back), 13 checks.

## ✅ Approval Cycle Labels — Cost Estimate & Quotation (2026-07)

- **Work cycle:** the doc is **Prepared By** its creator (NOT an approver), then the chain runs — **first approver = "Checked By"**, **last approver = "Approved By"**, any in-between = "Reviewer N". Single approver = just "Approved By".
- Central helper **`App\Support\ApprovalChainLabels`** (`forCount(total)` / `forIndex(index,total)`) is the one source. Cost estimate `submitForApproval` stores these labels on `cost_estimate_approvals.label` (old code wrongly made the first of 3 "Prepared By" — fixed). Quotation approvals have no label column → the label is **derived by position** in `QuotationController@show` (`approvals[].label`) and shown on Quotation Show. A custom label set on `QuotationApprovalSetting` still overrides the default for cost estimates.
- **Cost estimate PDF** (`exportSinglePdf`) now renders a **3-column signatory grid — Prepared By · Checked By · Approved By** (`$sigCell` helper): Prepared = creator (saved signature); Checked = the `Checked By` approval row (first approver); Approved = the `Approved By`/final row. Each shows the assigned person always + their signature/date once that step is approved (else "(Pending)"). Single-approver chains drop the Checked column.
- **Quotation PDF/forwarding letter** still shows the **final approver** as the single signatory (formal customer-facing letter convention) — NOT the 3-grid.

## 📎 The bill travels with its delivery challan and Gate Pass Out (2026-10-24)
> BITAC: *"ekta client ke job er invoice er sathe delivery challan, musak, gate pass o dite hoi, tai
> challan tao ekhane niye ashte hobe, mainly chalaner copy in pdf e."*

- **Bill page → Documents that travel together** now has five: forwarding letter · bill · মূসক ৬.৩ ·
  **delivery challan** (the bill's own `invoices.delivery_order_id`) · **Gate Pass Out** (every one
  of the job's). Each opens as its PDF; **Send to customer** attaches them too (`include_challan`,
  `gate_pass_ids[]`, all ticked by default), in that order after the letter and the bill.
- **View & print all together** (2026-10-31, BITAC's run-through): `GET invoices/{invoice}/documents/pdf` (`?preview=base64`, `&lang=en` for the English letter) — the documents as ONE PDF, in BITAC's order **forwarding letter · bill · Gate Pass Out · delivery challan · মূসক ৬.৩**, whatever exists. `InvoiceController::travellingDocuments()` is the one list behind it AND the email (so the email attaches in that order too); each document is its own generator's file, merged page for page by **`App\Support\PdfMerge`** (mPDF's FPDI import — each page keeps its size and orientation). Verified: the merged pages match the five documents on their own, page for page.
- ⚠️ **`BillingGatePassController::forWorkOrder()` is the one answer to "the job's Gate Pass Out"**:
  `origin = pcd`, `direction = out`, the job's RFQ, status issued / partially returned / completed —
  NOT one still awaiting approval, rejected or cancelled (goods have not left on it). The email takes
  the posted ids only **within that set**, so another job's or IED's pass cannot be attached by id.
  Gate passes link to the job only through the RFQ, so a job's every pass is offered, not one per
  delivery.
- **Billing & Accounts → Delivery Challans** (`/billing/delivery-challans`,
  `BillingDeliveryChallanController`, `Billing/DeliveryChallans.tsx`, `view invoices`): every
  delivery with a challan number — search, dates, client, status, and **Billed / Not billed yet**,
  each row linking to its bill. ⚠️ **`/billing/delivery-challans/{id}/pdf` is a fourth door onto the
  challan PDF** (`delivery.pdf` needs `view delivery`, `pcd.deliveries.challan` `view pcd-inbox`,
  the customer portal its own); same generator (`PcdDeliveryController::challan`), same bytes.

## 🚪 Billing & Accounts → Gate Pass Out (2026-10-24)
> BITAC: *"Billing & Accounts এ Gate Pass Out অপশন থাকবে — PCD theke j gate out pass gulu ase show
> korbe, pdf print kora jabe."*

- ⚠️ **`gate_passes.origin`** (`ied` | `pcd`, migration `..._000085`) — IED and PCD share the table
  and **nothing recorded which desk raised a pass**. `GatePassController@store` / `@storeOut` set it
  from `isPcdContext()`; the complaint's auto Gate Pass In stays `ied` (the column default). Old
  rows were worked out from the one difference: a PCD pass goes through approval (`pending_approval`
  / `rejected` / `approved_by` set). Any new place that creates a pass must set `origin`.
- `BillingGatePassController` (`/billing/gate-pass-out`, page `Billing/GatePassOut.tsx`) lists
  **`origin = pcd`, `direction = out`** only — read-only, with status chips (counts), search (pass
  no., client, item, vehicle, rep), date range, client, real paging, and each pass's items inline.
  Behind **`view invoices`** (the Bills menu's gate), not `view payments`.
- ⚠️ **`/billing/gate-pass-out/{id}/pdf` is a deliberate second door** onto the gate pass PDF
  (whose own routes need `view pcd` / `manage gate-passes`, which accounts do not hold). It **404s
  for any pass that is not a PCD Gate Pass Out**, so it cannot open an IED pass or a Gate Pass In by
  guessing an id. Same generator, through `PdfPopupModal` (pad switch included).
- Fixed on the way: the gate pass **PDF printed "Customer: —"** for any pass that names its client
  directly (`gate_passes.customer_id`) rather than through an RFQ — it read only `rfq.customer`. The
  list always read both; now the print does too.
- ⚠️ Found, not fixed: **`Ied/GatePass/Index.tsx` (IED + PCD's own list) paginates 20 and renders no
  page links**, so a pass past the first 20 cannot be reached from it — the same shape as the user
  list had.

## 🚪 Gate Pass Out raised against a Gate Pass In (2026-09)

> What comes in to IED goes back out, and that exit needs its own paper.

- **`GET/POST {ied|pcd}/gate-passes/{gatePass}/out`** → `createOut` / `storeOut`. The form is the normal Gate Pass form with `directionLocked`, pre-filled from the In pass's **outstanding** lines and posting to its own endpoint.
- **Partial**: one In can raise several Outs. Each line is capped at `outstandingQty()` **server-side too** — whatever is posted, more can never go back than came in.
- **Three links** so the chain reads both ways: `gate_passes.source_gate_pass_id`, `gate_pass_items.source_gate_pass_item_id`, `gate_pass_returns.out_gate_pass_id`. All `nullOnDelete` — deleting the In pass must not take an issued, signed Out with it.
- ⚠️ **The Out pass IS the return.** `bookReturnsFor()` writes ordinary `gate_pass_returns` rows rather than touching `returned_qty` directly, so it is indistinguishable from a hand-recorded return: same totals, same `partially_returned` / `completed` transitions, same history. One physical event, one record — don't add a second path that also moves `returned_qty`.
- ⚠️ **The return is booked when the Out is ISSUED, not created.** IED issues on the spot; a PCD Out sits at `pending_approval` and `approve()` books it — until then the goods have not left. `bookReturnsFor()` is **idempotent** (it returns early if rows already exist for that Out), so the two call sites cannot double-count.
- `outBlocker()` is the single guard: direction must be `in`, the status must be returnable, and something must still be outstanding. It refuses with a redirect + flash, never `abort()`.
- ⚠️ **`completed` is a RETURNABLE status.** On a Gate Pass In, "Completed" means the goods **arrived** — the inward movement finished. What came in still goes back out later, which is a separate event. Excluding it left arrived-and-closed passes with items permanently stranded: neither Record Return nor Gate Pass Out would touch them. `GatePass::RETURNABLE_STATUSES` = `issued` / `partially_returned` / `completed`, and **`GatePass::canAcceptReturns()`** (status is returnable AND `outstandingQty() > 0`) is the one rule the return form, the Out pass and the UI all read — the Show page takes it as the `can_return` prop rather than re-deriving it from the status string. `recordReturn` also lands a pass on `completed` once everything is back, which is harmless: nothing is outstanding by then, so both actions close themselves.
- The Show page carries **Gate Pass Out** (primary) next to **Record Return** (now secondary — that path is for noting a return without producing paper), plus a card linking In ↔ Out both ways.
- **In → Out only.** Raising an In against an Out is not supported — BITAC did not want it yet.
- **From PCD's job page** (2026-10-31): each **Gate Pass In** in the Documents card (`PcdJobDocuments` → `out_url`) carries a **Gate Pass Out** button while anything on it is outstanding (`canAcceptReturns()`) and the viewer holds `view pcd`, opening `/pcd/gate-passes/{id}/out` — clear it before the delivery, or record it later. ⚠️ **PCD's planners could not open PCD's Gate Passes at all** — the screen is `view pcd`, held only by the super admin and the Executive Engineer (PCD); migration `..._000097` gives it to `pcd-officer` and `Assistant Engineer (PCD)`.

## 🚪 Gate Pass Returns, Manual Numbers & Filters (2026-08)

- **Returns are itemwise and partial.** Whatever comes in on a pass goes back out again (and the reverse), often a few pieces at a time. New table **`gate_pass_returns`** (`gate_pass_id`, `gate_pass_item_id`, `quantity`, `returned_on`, `note`, `recorded_by`) — an item can have many, each with its own note. `gate_pass_items.returned_qty` is the denormalised running total, kept in step by `GatePassItem::syncReturnedQty()`.
- **`POST {ied|pcd}/gate-passes/{gatePass}/return`** → `GatePassController@recordReturn`. It **caps each quantity at `outstandingQty()`** so more can never come back than went out, ignores zero rows, and refuses (redirect + flash) if the pass is not `issued`/`partially_returned` or if nothing was entered.
- **Status follows the returns:** `GatePass::returnState()` gives `none` | `partial` | `full`. Partial → new status **`partially_returned`** (status widened enum → varchar(30)); full → the pass auto-**`completed`** with `completed_at`/`completed_by` stamped. Model helpers: `GatePassItem::outstandingQty()` / `isFullyReturned()`.
- **Pass number is auto but editable.** `create()` ships `suggestedPassNo` (from `GatePass::generatePassNo()`), the form pre-fills it, and `store()` takes `pass_no` as `nullable|…|unique:gate_passes,pass_no`, falling back to the generated one when blank. So BITAC can carry a number from their own register.
- **Index filters:** search + direction + status as before, plus **date range** (`date_from`/`date_to` over `pass_date`) and **company** (`customer_id`, matching the pass's own `customer_id` OR its RFQ's customer, since a pass can get its customer either way). Pagination uses `withQueryString()` so filters survive paging.
- **Labels are "Gate Pass In" / "Gate Pass Out" everywhere** — the IED/PCD gate pass screens, the customer portal (documents, work orders, complaints), the RFQ Show shortcuts, the `CustomerNotifyService` notification title, and the complaint rework flash. `Gate-In`/`Gate-Out` no longer appears anywhere in `app/` or `resources/js`, comments included; keep it that way.

## 🚪 Each desk approves its own gate passes (2026-10-27)
> BITAC: *"Gate Pass approver IED and PCD'r jonne alada hobe, practically IED theke j pass gulu issue
> hoi ogulu approve koren IED er XEN, r PCD theke j pass gulu issue hoi ta approve koren PCD er XEN."*

- **`gate_pass_approvers.desk`** (`ied` | `pcd`, migration `..._000089`) — one pool per desk per
  centre, matched against the pass's **`origin`**. Every approver from before was approving PCD
  passes, so they all became **`pcd`**; moving one to IED is an admin act. The unique is now
  `(user_id, center_id, desk)` — one person may sit on both — with `user_id` leftmost so it still
  carries the user foreign key (created before the old one is dropped).
- ⚠️ **IED passes now wait for approval too — but only when IED's pool has someone in it.** A desk
  with an empty pool **issues directly**, as IED always did (a gate with nobody behind it must not
  hold the goods at the gate). The same now holds for PCD: an empty PCD pool used to leave every
  PCD pass stuck at `pending_approval` for ever.
- **`GatePassApprover::approverIds($centreId, $desk)`** (active accounts only) decides both whether
  a pass waits and who is told. **They are told now** (`gate_pass_approval`, linking to the pass on
  the desk's own page) — before, a pass sat pending and nobody knew.
- **Approving follows the PASS, not the page**: `mayApprove()` = an approver of the pass's own desk
  at the pass's own centre. Both desks' lists show every pass, so each list row carries its own
  `can_approve`; a PCD XEN posting to an IED pass gets 403 whichever URL he uses. IED gained
  `ied.gate-passes.approve` / `.reject`.
- **Admin → Gate Pass Approvers** is two cards, **IED** and **PCD**, each with its own picker. ⚠️ An
  approver who **cannot open** that desk's gate pass pages (IED: `manage gate-passes`, PCD:
  `view pcd`) is flagged in amber on the card — he would be notified and then refused at the door.
  For that reason migration 000089 (and `BitacDepartmentRolesSeeder`) give **`view pcd`** to
  **Executive Engineer (PCD)**; `Executive Engineer (IED)` already held `manage gate-passes`.
- Verified on a copy, 19 checks: each desk's XEN is told about and can approve only his desk's
  passes, from either URL; an empty pool issues directly; the migration carries an old approver
  across as PCD and rolls back to the old index.

## 🚪 PCD Gate Passes + Approval (2026-07)

- **Gate passes** (`GatePass`, `Ied\GatePassController` — shared by IED & PCD via `isPcdContext()` = route `pcd.gate-passes.*`) support **both directions** (`in`/`out`; GIN-/GOUT- pass no). PCD is no longer out-only.
- **PCD passes need approval; IED passes issue directly.** PCD `store` → status **`pending_approval`**; **any ONE** configured approver **approves** (→ `issued`, captures approver signature via `SignaturePad`) or **rejects** (reason). Routes `pcd.gate-passes.approve`/`.reject`. Status enum grew: `pending_approval`, `rejected` (+ existing draft/issued/completed/cancelled). New `gate_passes` cols: `approved_by/approved_at/approver_signature_path`, `rejected_by/rejected_at/rejection_reason`.
- **Approver pool** = `gate_pass_approvers` table (any-one-approves model, no levels). Managed under **Users & Access → Gate Pass Approvers** (`Admin\GatePassApproverController`, `Admin/GatePassApprovers/Index.tsx`). `GatePassApprover::isApprover($userId)` gates the Approve/Reject buttons (controller passes `canApprove` to Index + Show).
- Gate Pass Index/Show show status label/badges + Approve/Reject (signature modal / reason modal) for approvers on pending passes. Customer "gate pass issued" notification now fires on **approve** (not create) for PCD. `gate_pass_approvers` is **config → NOT in the SystemReset wipe list**.
- **Signature defaults to the user's default block** (`User::signatureAbsolutePath()`): both issuer AND approver — if they pick nothing, the default is used at render. Both the issue form and the approve modals now show the **SignaturePicker** (their saved blocks, default preselected, or draw one) — see the Signatures section above. The gate-pass PDF now has an **Approved By** signature column (middle) alongside Issued By + Customer Representative.

## 🚀 Quick Commands

```bash
# Setup
composer install
npm install                   # (or npm install --legacy-peer-deps if peer conflicts)
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link

# Dev
npm run dev                   # Vite dev server
php artisan serve             # Laravel on :8000

# Build
npm run build                 # Production build
php artisan optimize

# Common debug
php artisan route:list --path=<prefix>
php artisan tinker
tail -f storage/logs/laravel.log
```

## 📋 Important Files to Know

| Purpose | File |
|---|---|
| Sidebar nav | `resources/js/lib/navigation.ts` |
| Inertia shared props | `app/Http/Middleware/HandleInertiaRequests.php` |
| AI tools + brain | `app/Services/AiAgent/ToolRegistry.php` + `GeminiChatService.php` |
| Meeting controller | `app/Http/Controllers/MeetingController.php` (900+ lines) |
| Chat UI | `resources/js/Components/AiChat/ChatPanel.tsx` |
| Live presenter | `resources/js/Components/AiChat/PresentationViewer.tsx` |
| Meeting room UI | `resources/js/Pages/Meetings/Room.tsx` |
| WebRTC | `resources/js/lib/WebRTCManager.ts` |
| Settings service | `app/Services/SettingService.php` |
| Chatbot customization | `resources/js/Pages/Admin/ChatbotSettings.tsx` |
| Official letter renderer (BN/EN) | `app/Services/OfficialLetterRenderer.php` |
| RFQ Letters module | `app/Http/Controllers/RfqLetterController.php` + `resources/js/Pages/RfqLetter/*` |
| Email Mailables | `app/Mail/DocumentMail.php` (multi-attach), `app/Mail/RfqLetterMail.php` |
| What a client owes (the one source) | `app/Services/PaymentLedger.php` + `PaymentController` / `ReceivablesController` |
| Public website (pages) | `app/Http/Controllers/Portfolio/PortfolioPublicController.php` + `resources/js/Pages/Portfolio/Public/*` |
| Public website (admin) | `app/Http/Controllers/Admin/WebsiteController.php` + `resources/js/Pages/Admin/Website/*` |
| Transactional data wipe | `app/Http/Controllers/Admin/SystemResetController.php` |
| Deployment guide | `docs/DEPLOYMENT.md` (Coolify + Dockerfile) |
| Client's own workflow + the Excel costing model it replaced | `docs/DOMAIN_NOTES.md` (paper forms in `client resource/`) |
| Task list, BITAC's decisions, what's outstanding | `docs/IED_BACKLOG.md` |

## 🌐 The public corporate website (2026-10-20)

> `/portfolio` was one page listing portfolio projects. It is now BITAC's
> corporate site: about, manufactured products, clients, news & events, photo
> and video galleries, important links, contact and the customer login.

### The site root IS the website (2026-10-23)
> BITAC: *"ami chassi website ta main page hok, erpor website theke staff login, stakeholder login e click kore gelo"* — the domain used to open on the staff sign-in.

- **`/` renders `PortfolioPublicController@index`** and carries the route name
  **`portfolio.public.index`**; **`/portfolio` 301-redirects to `/`**, so old links and
  bookmarks still land. Every sub-page keeps its address (`/portfolio/about`, `/contact`, …).
- **Everyone gets the website at `/`, signed in or not.** Staff reach the app from the site's
  **Organization Login** link (the staff sign-in, renamed from "Staff" at BITAC's request, 2026-11-01) (or `/dashboard`); a signed-in user who opens `/login` or `/customer/login` is
  still sent to their own dashboard by the guest middleware. Logging out lands on the website.
- The PWA is unaffected: `manifest.json` starts at **`/dashboard`**, and the service worker is
  network-first for navigation, so a cached `/` cannot stick.
- Every "Home" / "Back to website" link now points at `/` (PublicLayout's `NAV` + logo, both
  sign-in shells, the customer portal, the request form, a product page's breadcrumb, the
  consultancy pages, Admin → Website / Portfolio). `isActive('/')` is an **exact** match —
  `startsWith('/')` would light Home on every page.

### ⚠️ One field per thing — there is NO Bangla/English pair
BITAC's instruction: *"alada kore bangla english thakbena, banglai dile bangla,
english e dile english."* So `news_posts.title`, `gallery_items.caption`,
`site_links.label` and the `site_*` settings are each a **single** column
holding whatever language it was typed in. **Don't add `*_bn` columns here** —
that is the letterhead's convention (`centers.name_bn`), where the *same* text
genuinely has to print in both, and it does not apply to editorial copy.
- Nothing forces `font-bangla` either. The Tailwind `sans` stack is
  `Inter, Figtree, SiyamRupali, …`, and the browser falls through **per glyph**
  — so one field sets English in Inter and Bangla in SiyamRupali on its own.
  Forcing `font-bangla` (which was the first attempt) set the English in a
  Bangla face too.

### Most of the site is read from records the office already keeps
Products come from `portfolio_projects`, clients from `customers`, the address,
phone and logos from the **centre's own letterhead** (`centers`), and the
"years" figure from 1962. So the website cannot drift away from what the office
actually does, and none of it is retyped. What was genuinely missing is the
three new tables (migration `..._000064`):
- **`news_posts`** — news | event | notice | tender, with `excerpt`, `body`,
  cover image, `event_date`, `location`, `published_at`, `is_published`.
- **`gallery_items`** — **one table for photos AND videos** (`kind`), because
  they differ only in where the media lives (`image_path` vs `video_url`); two
  tables would be the same admin screen written twice.
- **`site_links`** — the footer's important / ministry / service links, seeded
  with BITAC's real five.

### Things that bite
- ⚠️ **`Str::slug()` strips Bangla entirely**, so a Bangla-only title comes back
  as an empty slug and the *second* one collides on the unique index.
  `NewsPost::slugFor()` falls back to `post-<Ymd-His>` and then de-duplicates.
- ⚠️ **A published post's slug is frozen.** `newsUpdate()` only re-slugs a
  **draft** — once a post is live its URL is in emails and bookmarks, and
  renaming the title must not break them. A draft's URL does still follow.
- ⚠️ **A YouTube `watch?v=` or `youtu.be/` link renders NOTHING in an iframe** —
  the page would show a black box for every video. `GalleryItem::embed_url`
  normalises YouTube (watch / youtu.be / shorts / embed) and Vimeo to their
  embed form, and `thumb_url` falls back to `img.youtube.com/vi/{id}/hqdefault.jpg`.
  Whoever pastes a link should not have to know this.
- ⚠️ **The video iframe is mounted only when someone clicks play.** A dozen
  autoloaded players is a page that takes seconds to settle and phones home for
  every visitor.
- ⚠️ **A news body is rendered as TEXT, never `dangerouslySetInnerHTML`**, and
  the map is used only as an **iframe `src`**. Nothing on this page is
  sanitised on the way in and it is served to the public — this is BITAC's own
  website, so a stored `<script>` would be the worst possible place for one.
  (The letter bodies go through `LetterHtml::sanitize()` because they need
  rich text; these do not.)
- ⚠️ **The client wall is names, type and logo ONLY** — no contact details, no job
  figures. A client list that leaks what each one spent is a different document
  entirely. The test asserts no customer email appears in the payload.
- **Client logos** (BITAC, 2026-11-01: a logo looks better than the first letter):
  `customers.logo_path` (migration `..._000102`, `Customer::logo_url`), uploaded on
  **Admin → Customers → edit / new** (PNG / JPG / WebP ≤ 2 MB, preview, Remove; public
  disk `customer-logos/`, the old file deleted on replace). ⚠️ **No SVG** — it is served
  to the public and an SVG can carry script. The customer form now posts multipart
  (`_method: put` + `forceFormData`). `ClientMark` in `parts.tsx` renders the logo
  (`object-contain` in a white box, wider than tall so a wide logo is not shrunk to a
  dot) or the initial, on the Clients page and the home marquee. Of two records of one
  organisation, `clientNames()` keeps the one **with** a logo. Logos are master data —
  not in the reset's wipe list.
- ⚠️ **Every LITERAL section is registered BEFORE `/portfolio/{slug}`**, or
  `/portfolio/about` binds "about" as a project slug and 404s. (Fifth time in
  this codebase; see the receivables PDF, the PCD release routes and
  `work-orders/create`. `admin/website/news/create` before `news/{post}` is the
  sixth.)

### The top menu is BITAC's, exactly (2026-10-20)
> **Home · About Us · Services · Products · Clients · Gallery (Photo Gallery, Video Gallery) · Contact Us**

- **`NAV` in `PublicLayout.tsx` is the one list** and it is now a tree:
  `Gallery` carries `children`, so it renders as a dropdown on desktop and as a
  labelled pair in the mobile drawer (a nested accordion on a drawer is one
  more thing to get wrong when there is room to just list both).
- ⚠️ **`FOOTER_NAV` exists on purpose, flattened and with News & Events added
  back.** BITAC's menu does not list News & Events, but the pages are alive and
  linked from the home page — flattening `NAV` alone would have left
  `/portfolio/news` reachable from nowhere but the home page.
- A group is lit when **any child** is the current page (`groupActive`), not
  only when its own `href` matches.
- ⚠️ The dropdown panel is positioned with **`top-full pt-1`, no gap** — a few
  pixels of nothing between the button and the panel is enough for the pointer
  to leave and the menu to shut while someone is reaching for it. It also
  closes on an outside `mousedown` and on Escape, because hover alone leaves it
  hanging open on a touch screen.
- The menu is **tested against the route table**, not against a string: a node
  script lifts the real `NAV`/`FOOTER_NAV` out of the layout and checks every
  `href` against `route:list`, so a menu entry pointing at a URL that does not
  exist fails in the test rather than 404ing for a visitor. (The nav is
  client-side React and is **not** in the server's HTML, so asserting on the
  rendered page would prove nothing.)
- **How the menu looks** (2026-10-20, BITAC: *"main menuta niye kaj koro"*):
  each top-level link is the full height of the bar and the current page is
  marked by a **3px violet underline on the header's bottom edge**, which also
  slides in on hover (`navLinkClass()` — no pale pill). Gallery opens a panel
  with an icon and a one-line note per entry (`children[].icon/.note`). On
  scroll the masthead tightens 80 → 64px and the caption line folds away.
  The phone drawer: plain rows, Gallery as two tiles, then **Stakeholder
  Login** + Organization Login at the foot. On a phone the BITAC name
  wraps to two lines instead of being cut to "…".
  - ⚠️ **Nothing extra goes in the menu bar.** A button put beside the seven
    links pushed the BITAC name into "…" and wrapped "About Us" / "Contact Us"
    onto two lines even at 1440px.
  - **The top strip's pill is "Stakeholder Login"** → `/customer/login`
    (BITAC, 2026-10-20). It briefly said "Request a Quotation"; BITAC renamed
    it and **removed the separate "Customer Login" link** — it is the same
    door, BITAC just calls its clients stakeholders. The quotation form is
    still reached from Contact, the home hero and Services. The footer's
    button says **Stakeholder Login** too. Links are
    `whitespace-nowrap`, and between 1024 and 1279px they and the name step
    down a size so the bar fits at 1024.
  - Checking it headless: `html` has `scroll-behavior: smooth`, so a probe's
    `scrollTo(0, y)` is still animating when it measures — pass
    `{ behavior: 'instant' }`.
- Renamings that came with it: **Products & Services → Products** (services are
  their own page now) and **About BITAC → About Us**, **Contact → Contact Us**.

### Services — `site_services` (2026-10-20)
- **`/portfolio/services`**, `SiteService`, admin tab **Services**. Seeded by
  migration `..._000065` with BITAC's four real lines (import-substitute
  manufacturing, industrial training, testing & calibration, R&D &
  consultancy), so the page is not empty the day it goes up. Idempotent.
- ⚠️ **These are NOT `job_categories` or `operations`.** Those are the internal
  vocabulary the costing and routing are built on; this is the public wording,
  and the two must be free to differ.
- ⚠️ **The icon is PICKED, never typed.** `SiteService::ICONS` is a fixed
  `key => flaticon-class` map; the admin shows it as a 12-swatch grid and the
  server validates `in:` the same keys. A mistyped Flaticon class renders
  **nothing at all** — no icon, no error, no clue — and an unknown stored value
  falls back to `fi-rr-settings` rather than leaving a blank square.
- ⚠️ **`is_active` means different things on create and on edit**: absent on
  create is "nothing has been said yet" → live; absent on edit is "the editor
  unticked it" → hidden. Treating them the same makes every new service arrive
  hidden. `serviceAttributes()` keys off whether a `$service` was passed.
- ⚠️ **The home page's four service bullets used to be hardcoded JSX**, so
  renaming a service in Admin → Website changed the Services page and left the
  home page saying the old thing. Both now read the same `services` prop.

### The home page hero is a slide show (2026-10-20)
`hero_slides` + `HeroSlide` + **`Components/Public/HeroSlider.tsx`**, managed
on the **Hero slider** tab. A slide is an **image**, an uploaded **video file**
or a **YouTube** video, and carries its own headline, sub-headline and button —
blank falls back to the Site text headline.

- ⚠️ **Not `gallery_items`.** A gallery photo records an event; a hero slide is
  the front page, chosen and ordered for that job. Hang the hero off the
  gallery and every photo someone uploads becomes a full-screen banner.
- ⚠️ **No slides → the drawn hero renders instead** (`EngineeringHero`), so the
  front page is never a blank black band. Same deliberate shape as a shop with
  no XEN.
- ⚠️ **BITAC expected to SEE a slider** (*"hero section e tu image/video slider
  hobe bolsilam"*). With no slides it silently showed the drawn hero, which
  read as "the slider was never built". **`HeroSampleSeeder`** now fills it:
  a CNC-lathe video and three photos (lathe drilling, cutting sparks, a
  training workshop), each with its own headline and button.
  - ⚠️ **They are NOT BITAC's photographs** — none exist in the project
    (`client resource/` holds only scanned forms). They are freely licensed
    Wikimedia Commons media, to be replaced with BITAC's own.
  - ⚠️ **Most free licences (CC BY, CC BY-SA) are granted on condition the
    credit is shown where the work appears.** So `hero_slides` gained
    **`credit` / `credit_url`** (migration `..._000070`), the slider shows the
    current slide's credit top-right linked to the source, and the admin form
    has the fields. Dropping the credit is using the photo without permission.
  - ⚠️ **The credit is FETCHED from the Commons API at seed time, never typed**
    — author and licence come back with the file. A hand-typed credit is the
    one that ends up wrong.
  - Media are **downloaded into storage at seed time, not committed** (≈4 MB).
    The seeder needs the internet; without it each slide is skipped with a
    warning, and a slide whose second file fails takes its first file back
    with it, so nothing half-made is left.
  - Chosen deliberately: no faces or foreign uniforms dominating (a US
    military lathe photo was rejected for that), no watermarks, landscape and
    ≥2000px wide. The video is 2 MB / 10 s — a 67 MB clip was rejected.
  - Wikimedia serves only fixed thumbnail widths (500, 1280, 1920 …); an
    arbitrary width answers **HTTP 400**. Ask for 1920 for the hero.
- ⚠️ **A video slide can no longer stall the slider.** It advances on `ended`,
  and `ended` never fires when autoplay is refused, the format will not play
  (WebM on an older Safari) or the file never loads — the first version sat on
  slide one for ever. Now a failed `play()` or an `error` makes the slide hold
  like a still, and **`VIDEO_CAP_MS` (60 s)** caps even a playing video.
  Verified headless, where video time does not advance: slide 3 by 75 s.
- ⚠️ **A slide with no media is refused twice** — on save, and filtered again in
  `heroSlides()` on the way to the page. `HeroSlide::hasMedia()` is the one
  rule both use. One of these is a full-screen black rectangle at the top of
  BITAC's website, so it is worth catching twice.
- Cinematic means three specific things: **crossfade, not slide** (a photo of a
  workshop has no reading direction, and sliding draws the eye to the motion);
  a slow **1.0 → 1.12 Ken Burns push on the image only** (never on type —
  moving text is unreadable); and an uploaded **video holds until it ends**
  rather than being cut off at a fixed interval.
- It respects **`prefers-reduced-motion`**: no push, no auto-advance. Also
  pauses on hover and when the tab is hidden, and preloads the next picture so
  the crossfade never reveals a half-loaded photograph.

#### YouTube slides, and the truth about the logo
- ⚠️ **No parameter removes YouTube's branding.** `modestbranding` has been
  ignored since 2023; the watermark and the title bar are theirs. What works is
  **over-sizing the iframe and cropping it** (`177.78vh × 56.25vw`, `min 132%`,
  inside `overflow-hidden`) so the chrome falls outside the frame, with
  `pointer-events-none` over the whole layer so nothing of theirs can be
  hovered or clicked. The admin form says this in as many words — **an uploaded
  .mp4 is the only way to be certain**.
- `HeroSlide::youtube_embed` builds the address and every parameter earns its
  place: `mute=1` (a browser will not autoplay sound), **`loop=1` needs
  `playlist=<the same id>`** or it plays exactly once, `controls=0` /
  `disablekb` / `fs=0` because this is scenery, `iv_load_policy=3` for the
  annotation cards. The host is **`youtube-nocookie.com`** so YouTube sets
  nothing on a government site before anyone has asked to watch.
- `youtube_id` accepts every shape anyone will paste — `watch?v=`, `youtu.be`,
  `/embed/`, `/shorts/`, `m.youtube.com`, a bare id — because a `watch?v=`
  address **renders nothing at all** in an iframe. (Same normalising as
  `GalleryItem`.)
- ⚠️ **A YouTube slide cannot say when it has ended** without the IFrame Player
  API — a script and a state machine for one number. So the slide carries
  **`hold_seconds`** (blank = 30s for YouTube, 8s otherwise), which an image
  slide uses too.
- ⚠️ `video_url` holds **a direct .mp4 for a `video` slide and the page address
  for a `youtube` one**, so it cannot be a plain `url` rule any more (a bare id
  is valid). A `video` slide is checked on its own terms by a closure — what
  goes into a `<video src>` has to be a real address.
- ⚠️ **The edit modal seeds the link box with what is stored.** The save writes
  `video_url` whenever the key is present, and the form posts every field, so a
  box that opened blank would wipe the link on the first save.

### The home page was redesigned after looking at it (2026-10-20)
> BITAC: *"home page design ta khub beshi simple hye gese."* Judged from a real
> screenshot, not from the code: the largest things on the page were six empty
> grey product boxes, the hero was a flat gradient, every section was white
> cards on white, the clients were grey pills, and the events column was an
> empty box.

- **Rhythm: dark, light, dark, light.** Hero (violet, drafting grid) → About
  (white, with a dark mission card for contrast) → **Services as a dark band**
  (glass cards, numbered, gradient icons) → **How we work** (a 5-step process
  timeline) → Products (tint) → News → **Clients as a two-row marquee** →
  Partners → Gallery → a dark CTA with the phone and email.
- ⚠️ **Every section past the hero renders ONLY when it has content.** An
  "Empty" box is honest in the admin; on the public front page it reads as a
  site that was never finished. The events column is dropped when there are no
  events, rather than shown empty.
- **The no-slides hero is drawn, not photographed** (`EngineeringHero`): two
  meshing SVG gears on a drafting grid, in the brand variables, built by
  `gearPath()` so they cost nothing to download. ⚠️ A stock photograph of
  somebody else's factory on a government site is worse than none.
- ⚠️ **The hero's floating cards name the SERVICES, not the figures** — the
  stats strip is directly under them, and the first version showed 64+ / 18+ / 1
  twice on one screen. With fewer than three services the figures stand in.
- ⚠️ **The gears rotate with `transform-box: fill-box; transform-origin:
  center` in CSS, and must NOT carry an inline px `transformOrigin`** — under
  fill-box a px origin is measured from the gear's own box and swings it
  round a point off to one side.
- **A product with no photo is a drafting sheet**, not a grey box: tinted,
  gridded, the capability's own icon (`categoryIcon()`, matched loosely on the
  hand-typed category, gear as fallback). The category is not repeated on it —
  the badge below already says it.
- **`SectionHead`** is larger, has an accent rule on the eyebrow, and takes
  `dark` and `center`. Its two colour sets are written out in full — Tailwind
  does not ship a class built from a variable.
- Marquee, gears and floats all stop under `prefers-reduced-motion`; the
  marquee pauses on hover. CSS lives in `app.css` under "Public website".
- **News & Events closes the page** (BITAC, 2026-10-20) — it replaced the
  "Have a job for us?" call to action. ⚠️ **It is LIGHT, not dark.** The first
  version was a dark band like the CTA had been, and with the footer dark too
  the bottom of the page became one undivided purple block — the section had
  no edge (BITAC: *"designta valo lagtesena"*). Now: a feature story with a
  cover, two stories stacked beside it (`flex-1`, so the column ends level),
  and the **diary as one contained dark panel** — the contrast lives there.
  ⚠️ It is the ONE section that does not vanish when empty: as the last thing
  before the footer, hiding it would end the page abruptly, so it says "no
  announcements right now" and offers the contact page instead.
  - **`PostCover`** (`parts.tsx`) is a post's cover when it has no
    photograph — which is all of them on day one. ⚠️ **Each kind has its own
    gradient and icon** (news violet / notice amber→rose / event fuchsia /
    tender emerald) so a row of stories reads as different things, not the
    same purple box four times. The gradients are written out in full —
    Tailwind does not ship a class built from a variable. `NewsCard` uses it
    too, so `/portfolio/news` has the same covers.
  - ⚠️ The home page's `news` query **excludes events**, which have their own
    column beside it — left in, an upcoming event showed twice in one section.
  - **`NewsSampleSeeder`**: three stories that are true about this system (the
    website, the customer portal, end-to-end tracking) and two events. ⚠️ **The
    events are the only invented content** (a CNC course and an open day, dated
    a few weeks out) — the seeder warns to edit or delete them first.
    ⚠️ **No sample tender notices**: a tender is a legal invitation, and a
    made-up one left live could have real suppliers bidding for nothing.
    Seeder, not migration; keyed on the title.
- ⚠️ **The public client list is deduped on the case-folded name, BEFORE the
  limit.** Customers are records, not organisations — "ACI Motors" was in the
  table twice and read twice on the page. The home page takes 40 for the
  marquee.
- ⚠️ This local database's client wall shows **"RPT Govt Co / RPT Private Co /
  RPT Unclassified Co"** — fixtures an earlier report test left behind
  (`@rpt.local` emails), carrying 4 RFQs, 4 quotations and 6 work orders. They
  were left alone: deleting them cascades well outside a design change. They
  are local-only.

#### The footer (`SiteFooter` in `PublicLayout.tsx`, 2026-10-20)
> BITAC: *"footer ta sundor kora dorkar, ata redesign koro, shape dao."*

- **The shape is two SVG waves** (a violet back layer over the dark front),
  drawn **above** the footer with `bottom-full` so it overlaps the last
  section's bottom padding. ⚠️ That placement is what lets the wave's
  transparent part show *that section's own* background — white on one page,
  tinted on another. In normal flow it would show the layout's white and leave
  a white strip under every tinted section. It is 40/80px tall because every
  section has at least that much bottom padding to sit in; the first version
  at 64px with a gentle curve read as a thin lavender smear, not a shape.
- ⚠️ **The wave used nearly all of the last section's padding**, so content
  ran into it (BITAC: *"footer er upore gap barbe"*). `<main>` now gives its
  **last child** extra bottom padding (`[&>*:last-child]:pb-12
  sm:pb-20`) — on the section itself, so its own background continues and no
  strip of another colour appears. Don't fix this with a margin on the footer.
- ⚠️ **`overflow-hidden` is on the INNER block, never the `<footer>`** — on the
  footer it would clip the wave, which deliberately sits outside it.
- **The head office's address, phones and email sit in the brand column**,
  under the name, each with a small icon (BITAC, 2026-10-20) — replacing the
  about line. The three big **Call us / Email us / Visit us tiles above the
  columns were removed** at BITAC's request; don't bring them back. Phones are
  split on `,`/`;` with an ASCII `tel:` each (`telHref`), and the address links
  to the Contact page.
- Columns: brand (logo, Customer login + Organization Login), **Explore**, **What we do**
  (fed from `footer_services`, which `chrome()` now ships on every public page
  — titles only), **Important links**. Bottom bar: copyright with the ministry
  line, the website, and a **back to top** button.
- A large faded gear turns behind the columns — the hero's motif carried down.
  ⚠️ **`gearPath()` lives in `Components/Public/Gear.tsx`**, shared by the hero
  and the footer; it used to be private to `Home.tsx`.
- Link arrows are `w-0` until hover, not merely transparent: an invisible arrow
  that keeps its width indents every link under its heading, and a phone has
  no hover to ever reveal it.
- The bottom bar's right side is **"Developed by Technocrats"** (→
  technocratsbd.com) and the back-to-top button. It replaced the
  www.bitac.gov.bd link (BITAC, 2026-10-20) — and `siteHref()` went with it.
- **Dark surfaces are `ink`** (`tailwind.config.js`: 700 `#2b2838` → 950
  `#0e0c14`) — near-black with a whisper of violet so it still harmonises.
  ⚠️ **Fixed hex, NOT theme-driven**: a different brand colour must not repaint
  the night behind it. Hero / topbar / footer / page heads are `ink-950`; the
  services band, mission card and events panel are `ink-900`, so adjacent dark
  blocks differ.
- **Violet is the accent**: buttons, icon tiles, the gears, links, and the
  footer's back wave (the one brand stripe). Glows behind dark sections are
  violet at 15–20%, not 30%.
- **Gold (`amber`) is the second accent, in small doses**: eyebrows and rules
  on dark sections (`SectionHead dark`, `PageHead`), the hero's highlighted
  words (gold → violet gradient), the stat icons, the footer column bars and
  contact labels. ⚠️ Not on buttons and not on links — once it is everywhere it
  is just a second thing dominating.
- **Light areas go neutral**: the no-photo product tile is a slate drafting
  sheet (`.bg-blueprint-light` lines are slate now, not violet), process icons
  sit in neutral rims. The icon is the only violet on it.
- ⚠️ **The hero slider's scrim is ink, not violet** — a violet scrim tints every
  photograph violet; neutral darkens it for the type and leaves its colours.
- **Event covers are blue**, not fuchsia: news covers are already violet, and
  two purple covers side by side put half the newsroom back in the brand
  colour.

#### Contact: every office, its map and its people (2026-10-20)
> BITAC: *"bitac er onno center er contact details o thakbe, address phone,
> multiple contact person and his mobile, email, contact page e center e click
> korle map e location dekhabe."*

- **`site_offices` + `site_office_contacts`** (migration `..._000071`),
  `SiteOffice` / `SiteOfficeContact`, admin tab **Offices**. The Contact page
  lists the offices on the left; clicking one shows its **map**, its address /
  phones / fax / email and its **contact persons** on the right. The view is
  kept in the URL hash, so `/portfolio/contact#khulna` opens on Khulna — and
  each About-page centre card links there.
- ⚠️ **Deliberately NOT `centers`.** That is the PMS's operational tenancy —
  jobs, users and approval chains are scoped to it — and only Dhaka exists in
  it. Creating Chattogram there just to publish an address would add an empty
  branch to the PMS, the centre switcher and every centre-scoped query. An
  office MAY link to a centre (`center_id`) and then **takes any blank field
  from that centre's letterhead** (`shown_address` / `shown_phone` /
  `shown_email`), so Dhaka's address is kept in one place.
- ⚠️ **"Centres nationwide" counts the offices now**, not the PMS centres —
  the public site said "1". Falls back to the centre count before any office
  exists. The About page's centre list reads the offices too.
- ⚠️ **A contact's name is optional, its designation is not.** A government
  office publishes many contacts by post alone with the post's own email —
  the person changes, the address does not. A post is listed as a row, not a
  card (below).
- ⚠️ **`tel:` links are ASCII.** Phones are stored as published, in Bangla
  digits and often several to a field; `telHref()` converts each to an ASCII
  `tel:` and `splitNumbers()` gives each its own link. A Bangla-digit `tel:`
  dials nothing.

**Layout** (refined 2026-10-20 — BITAC: *"designta kemon khapsara lagtese"*)
- The office list is a **sticky** panel (`lg:sticky lg:top-24`) with a "not
  sure which centre?" card under it pointing at the head office. Before, the
  list scrolled away and left ~370px of empty page beside the details.
- **The map and everything needed to reach the office are ONE card.** Address
  on its own line; phone / email / fax then **share one row equally, however
  many exist** (`OfficeInfo`, `COLS[n]`). A fixed two-column grid left the odd
  one alone in half a row — fax at Bogura, phone at Khulna.
- ⚠️ **Contacts are shown two ways.** A NAMED person (the centre head, with a
  mobile) gets a featured card with tap-to-call buttons; a POST with only its
  official email is a row in a list. As cards, the posts were big boxes with a
  grey placeholder icon and one line, which made the section look ragged.
- ⚠️ **The Contact page is FLAT — no shadows, no gradients, no glows, no
  initial badges** (BITAC: *"kono shadow effect or text effect jate na
  thake"*). Text is `surface-900`/`-700`, not the paler 400–600 greys. The
  effects only made the Bangla type softer to read. Keep it that way on this
  page even though the rest of the site uses shadows.
- **Who to contact is ONE directory list, every row the same shape** — name +
  designation left, then **mobile(s)** (bold, `brand-700`), phone(s) and e-mail
  as plain lines right. Named people first, then posts that are only a
  mailbox. ⚠️ It used to feature each named person as a card with every
  number as a button; once every person had a mobile, Dhaka's seven cards
  wrapped their buttons onto two and three lines. Don't bring the cards back.
  A `mobile` field may hold several numbers separated by `,` or `;`
  (`splitNumbers`), and `telHref` turns Bangla digits into ASCII — a `tel:`
  link with ০-৯ in it does not dial.
- ⚠️ **`grid grid-cols-1 lg:grid-cols-…`, never a bare `grid lg:grid-cols-…`.**
  With no template, the single mobile column sizes itself to its widest
  unbreakable child — a `truncate`d office name — and pushed the Contact page
  past 390px. Fixed there and on the six other public sections with the same
  latent pattern (About, Home ×2, News, NewsShow, Services).
- Seen in a rendered map: the **Khulna pin lands on "Bangladesh Industrial
  Technical Assistance…" on Cable Ghat Road**, confirming the pin.

**Maps**
- The keyless `maps.google.com/maps?q=…&output=embed` form — no API key to
  provision. **An exact pin (latitude/longitude, both or neither) wins over the
  search text**; otherwise `map_query`, else "BITAC name, address". English
  geocodes far more reliably than a Bangla address.
- ⚠️ **Each pin is the point Google resolves for that office** (looked up
  2026-10-20): Dhaka (Tejgaon I/A), Chattogram (Pahartali), Khulna (Shiromoni),
  Chandpur. **Bogura does not resolve** — one search lands in the Bay of
  Bengal, another on BITAC Dhaka — so it has no pin and maps the Nishindara
  neighbourhood its address names. The admin form explains how to copy an
  exact pin from Google Maps.
- ⚠️ **Headless Chrome draws Google Maps iframes only intermittently** (blank
  even on a bare page on some runs, fine on others). The URL is a valid embed
  — Google refuses it only outside an iframe — and BITAC confirmed the maps in
  a real browser.
- The single site-wide "Map embed URL" setting is **retired** — removed from
  Site text, ignored if posted. A field that changes nothing invites edits.

**The data — `SiteOfficeSeeder`**
- ⚠️ **Copied from BITAC's own site, bitac.gov.bd, on 2026-10-20** — each
  centre's যোগাযোগ and কেন্দ্র প্রধান pages and the official e-mail list. Nothing
  is invented. **It goes stale**: the centre-head pages were last updated
  2020–2024 and officers are transferred, so verify names and mobiles before
  going live. A seeder, not a migration, for exactly that reason.
- Choices made while copying: the post's official **@bitac.gov.bd** address is
  used where a head's page gives a personal yahoo.com one; the Chattogram
  head's "office phone" carries **Chandpur's 0841 area code** on bitac.gov.bd
  (a slip on that page) and is left out; the **Tool & Technology Institute** has
  no published address, so no office.
- **Names and mobiles come from bitac.gov.bd's officers directory**
  (`/pages/officers`, 86 officers). Only the people a client would ring are
  listed — the DG, the directors, each centre's head and its নির্বাহী
  প্রকৌশলী — not every assistant. Left out on purpose: an officer marked
  শিক্ষা ছুটি, personal gmail/yahoo mailboxes, and numbers that are plainly
  wrong on the source (a Chandpur 0841 code on a Dhaka or Chattogram line, a
  Khulna number one digit short).
- ⚠️ **`addhaka@` is shared by two officers** in the directory, so matching
  on e-mail is not enough — the seeder matches a contact by **name**
  (`bareName()` drops জনাব/জনাবা), then by **designation**.
- ⚠️ **The seeder fills BLANKS and never overwrites.** A mobile corrected in
  admin survives a re-run; a re-run adds no duplicate rows. Verified both.
- **Chandpur's head is অতিরিক্ত পরিচালক (কেন্দ্র প্রধান)** — মোঃ ওমর ফারুক,
  `ch_chandpur@`. The directory corrected the older centre page that called the
  post নির্বাহী প্রকৌশলী, and the separate "অতিরিক্ত পরিচালক / adchandpur@" row
  was the same post twice; it was removed from the live data.
- bitac.gov.bd's certificate chain is broken; reading it needed
  `curl -k` / an unverified SSL context.

#### ⚠️ Checking the site visually: headless Chrome will not go below 500px
`chrome --headless=new --window-size=390,…` lays the page out at **500px** and
then crops the screenshot to 390 — so a perfectly responsive page looks cut
off on the right. Proven with a page that prints `innerWidth`: it said 500.
For a true phone width, screenshot a **same-origin** wrapper with an
`<iframe style="width:390px">` (a `file://` wrapper loads the HTML but not the
app's scripts, and renders blank). The desktop check is a plain
`--window-size=1440,6400 --screenshot`, cropped into sections with GD to read
the detail.

### Collaborators & partners — the logo wall (2026-10-20)
`partners` + `Partner` + **`PartnerWall`** in `parts.tsx`, managed on the
**Partners** tab. It renders on the **home page** and on the **Clients page**,
from the one component — two walls that drift apart is how one page quietly
stops listing somebody.

- ⚠️ **Not `customers`.** A client placed an order and is already on the site's
  client list by name; a partner is an institution BITAC works *with* — a
  ministry, a university, a donor programme — and most have no customer record
  at all, nor should they. `kind` is `partner` | `collaborator`; both share one
  wall, since a visitor reads them as the same thing.
- ⚠️ **A row with no logo is refused on save AND filtered on the way to the
  page.** On a wall of logos it would be a name floating in an empty box.
  `Partner::hasLogo()` is the one rule both use.
- ⚠️ **The section does not render at all when there are none**, so neither
  public page ever shows an empty band. Same shape as the hero with no slides.
- ⚠️ **`object-contain`, never `object-cover`** — logos arrive in every shape
  and aspect ratio there is, and cover crops somebody's emblem. Each gets a
  fixed box, set in **grey at 70% and lifting to full colour on hover**: the
  only treatment under which a dozen unrelated marks read as one row rather
  than a jumble.
- A `url` makes the logo a link (`target="_blank"`, `rel="noopener"`); without
  one it is a plain tile, not a dead anchor.
- **`PartnerSampleSeeder`** fills the wall with ten of BITAC's real
  counterparts (ministry, Railway, BPDB, BWDB, Petrobangla, BSFIC, BSTI,
  BSCIC, BUET, NSDA). ⚠️ **The logos are DRAWN placeholders** — a coloured
  disc with initials beside the abbreviation, transparent PNG via GD —
  **not anybody's real emblem**, which would be the wrong thing to ship.
  Idempotent and keyed on the name, so a re-run cannot overwrite real
  artwork someone has since uploaded. It is a **seeder, not a migration**,
  because this is demo content somebody will delete; the service lines are
  seeded in their migration because those are BITAC's own wording.

### A product's own page (`/portfolio/{slug}`, 2026-10-20)
- `Portfolio/Public/Show.tsx` was the last page on the old design. It now
  matches the site: an **ink head** with breadcrumb (Home › Products ›
  category), the gold category eyebrow, title, summary and Client / Completed
  chips, the **cover beside the title** (or, with no photo, a drafting sheet
  with the capability's icon — `categoryIcon()` is exported from `parts.tsx`
  for this); then **About this work** (`Prose`) and **Photographs** (first one
  large, lightbox with Esc / ← / →), with a **sticky sidebar**: the technical
  specs and a dark "Need something like this made?" card →
  `/portfolio/request-quotation` + BITAC's phone. **More of our work** at the
  foot uses `ProjectCard`, so it is identical to the Products page.
- `PortfolioPublicController::projectRow()` is the one card shape (Products,
  the home page and this page all use it). **`relatedProjects()`** takes the
  same category first and **fills up to three from other work**, so a
  category with one entry does not leave the section half empty.
- The "Back to Portfolio" link to `/portfolio` is gone — `/portfolio` is the
  home page now, and the breadcrumb goes to Products.

### Stored copy is set as paragraphs (2026-10-20)
- **`Prose`** and **`splitParagraphs()`** in `Portfolio/Public/parts.tsx` are
  the one way the site renders a block of stored text. ⚠️ **The separator can
  be `\r\n\r\n`** — the copy comes from a settings row or a PHP heredoc in a
  CRLF repo — and `/\n{2,}/` never matches that, so the whole thing renders as
  one slab. Caught exactly that way the first time.
- `PortfolioPublicController::ABOUT_BODY` is a **default**, not fixed copy:
  three paragraphs so the page reads as a finished site on day one, replaced
  the moment anything is typed at Admin → Website → Site text. The About page's
  own hardcoded fallback was removed — a second copy could only disagree with
  it.
- The home page's About **"Read more" moved out of the heading and under the
  text, as a button** (gradient, arrow in a chip, with a quieter "Talk to us"
  beside it). A link tucked beside the title sits *above* the thing it carries
  on from, so it reads as a label rather than the next step.

### ⚠️ A blank setting is not a missing setting
`SettingService::get($key, $default)` returns the **empty string** when the row
exists and holds `''` — the default only fires on a missing key. Clearing a
field in Admin → Website therefore left the home page with **no headline and no
sub-headline at all**, which is what the live site was showing.
`PortfolioPublicController::text()` now treats blank as absent. Any new
settings-backed copy must go through it.

### Admin → Website (`WebsiteController`, `Admin/Website/Index.tsx`)
One screen, nine tabs — **Hero slider · Site text · Services · Partners · Offices · News & Events · Photos · Videos · Links**
— behind the existing **`manage portfolio`** permission (no new permission; it
is the same job). Five sidebar entries for five short lists would have buried
the rest of the menu. Products, clients and the address are deliberately *not*
here: they are maintained in Portfolio, Customers and Centres.
- The editable copy (`site_hero_title`, `site_hero_subtitle`, `site_about_lead`,
  `site_about_body`, `site_mission`, `site_map_embed`) lives in the existing
  `settings` store via `SettingService` — strings, not a table.
- A **photo needs a file and a video needs a link**; neither is optional for
  its own kind, or the row renders as an empty tile. Refusal is redirect +
  flash, never `abort()`.
- Editing a photo **cannot write `video_url`** and vice versa, so an edit of
  one kind can't leave the other kind's media field set.
- Hiding (`is_active`) takes an item off the public page and keeps the record;
  deleting removes the uploaded file from the `public` disk too.
- ⚠️ `news_posts` / `gallery_items` / `site_links` / `site_services` / `hero_slides` / `partners` / `site_offices` / `site_office_contacts` are **content, not
  transactional data** — they are NOT in `SystemResetController::TABLES_TO_WIPE`,
  for the same reason `qc_checkpoints` isn't. A data wipe must not blank the
  public website.

### Request a quotation — the one public form that writes (2026-10-20)
> BITAC: *"Want a quotation? atar ekta form submission er bebostha koro."*

- **`/portfolio/request-quotation`** (`PortfolioPublicController@requestQuote`,
  page `Portfolio/Public/RequestQuote.tsx`) → **`POST`** to
  `Portfolio\QuotationRequestController@store`. Reached from Contact → *Want a
  quotation?* (which passes the office in view as `#slug`, so the form opens on
  that centre), the home hero's **Request a quotation**, Services' **Send an
  enquiry** and the sample hero slide.
- Four steps: **which centre** · **about you** (name, organisation, designation,
  phone, email, address) · **the job** (what, description, quantity + unit,
  needed by) · **files** (≤5, 10 MB each: PDF, images, DWG/DXF, Word, Excel).
  On success the same page shows the **reference** (`QR-2026-0001`, per year).
  Flat, like Contact.
- ⚠️ **It is NOT an RFQ.** An RFQ belongs to a customer record and fires the
  pipeline; a stranger has neither. It lands in **`quotation_requests`**
  (+ `quotation_request_files`, migration `..._000072`) and IED converts it.
- ⚠️ **Spam is handled without a captcha, three ways**: a hidden **honeypot**
  (`website`), a **time trap** (an encrypted "drawn at" stamp; back in under
  3 s = a script) and **5 per hour per IP** (`RateLimiter`, counted only once
  validation passes, plus `throttle:20,1` on the route). A tripped honeypot or
  time trap gets a normal-looking thank-you and stores nothing.
- ⚠️ **Uploads go on the PRIVATE `local` disk** (`storage/app/private/
  quotation-requests/{id}`), never `public` — they are from anyone, and are
  served only through the signed-in `ied.quotation-requests.file` route with
  `nosniff`; only images/PDFs open inline, the rest download.
- IED is told (`toPermission('view rfqs', …, centerId)`), and the visitor gets
  a confirmation e-mail (`QuotationRequestReceived`) — **needs SMTP**; a failed
  send is logged, never loses the request.
- The centre is the office's own `center_id`, else `Center::defaultId()`.

**IED → Quote Requests** (`/ied/quotation-requests`, `QuotationRequestController`)
- List with status / centre / search; **opening a `new` one moves it to
  `in_review`** (only for someone with `edit rfqs` — a read-only viewer does
  not claim it). Show: the job, the files, the sender (tap-to-call), a note
  and status, delete.
- **Convert → a DRAFT RFQ** for an existing customer (`create rfqs`): job =
  subject + description, quantity, unit, needed-by → `required_by`, and every
  file **copied** onto the item as a drawing (the request keeps its own).
  `rfqs.source = 'website'` → a sky **Website** badge on the RFQ list. A draft
  fires nothing, so it goes nowhere until someone submits it. It opens the
  RFQ's edit page.
  - The customer is **suggested** by email, then phone digits (Bangla digits
    folded), then organisation name. There is **no "create customer" here** —
    a portal account is not something to mint from an anonymous form; the
    page links to Admin → Customers.
  - Refused (redirect + flash): converting twice, converting spam, deleting a
    converted request (it is the RFQ's record of where it came from), and
    setting `converted` by hand. A converted request's note can still change.
- Statuses: `new` · `in_review` · `converted` · `closed` · `spam`.
- ⚠️ `quotation_requests` / `quotation_request_files` are **transactional** —
  in `TABLES_TO_WIPE` + `Reset.tsx`, and `SystemResetController` gained
  **`PRIVATE_STORAGE_DIRS_TO_WIPE`** for the private-disk folder.
- Still no general "contact us" message form — only this one, which BITAC asked for.

## 💬 Section chat + the common chat (2026-10-21)
> BITAC: *"প্রতিটি সেকশনে নির্দেশনা ও উক্ত সেকশন এর মধ্যে যোগাযোগের জন্য প্রতিটি সেকশনের জন্য একটি ইন্টার্নাল চ্যাট বক্স (শুধু ওই সেকশনের যারা তারা দেখতে ও রিপলাই দিতে পারবে) ও সকলের জন্য একটি কমন চ্যাট বক্স।"*

- **Collaboration → Chat** (`/chat`, `ChatController`, `Pages/Chat/Index.tsx`), with an amber
  unread count in the sidebar (`navBadges.chat_unread`).
- **The floating button bottom-right is the chat now** (`Components/Chat/ChatDock.tsx`, mounted
  in `AppLayout`). ⚠️ **It replaced Oli's floating panel** (BITAC, 2026-10-21: *"AI floating
  chatbot ta lagbena, ekhane chat er optionta niye asho"*) — `<ChatPanel />` is no longer
  mounted anywhere; the component, the AI backend and Admin → Chatbot settings still exist
  (Oli still joins meetings). The dock opens a 400px window on the chat list (straight into
  Common if that is the only chat), has expand → `/chat?c=…` and close, stays open across page
  changes for the session (`sessionStorage`, try/catch), hides itself on `/chat`, and while
  closed refreshes its badge from `GET /chat/unread` every 30 s.
- ⚠️ **The page and the dock render ONE component, `Components/Chat/ChatWindow.tsx`**
  (`compact` = one pane at a time). Switching chats loads **`GET /chat/state?c=`** — the same
  array `index()` renders, from `ChatController::state()` — and the view under it is keyed on
  the chat, so message and composer state start fresh. Two chat UIs is how one quietly stops
  getting the fixes the other gets. Every staff member is in **Common**;
  each section's chat is open **only to that section's people**. **`App\Services\SectionChat`
  holds every rule** — the controller only checks them.
- **Who is in a section** (`sectionIdsOf()`): where they are **posted** (`users.section_id`, a
  bench counts as its shop) **or** the role that *is* that desk (`ROLE_SECTIONS`: IED =
  ied-officer / Executive Engineer (IED) / Estimator / sales-officer; PCD = pcd-officer /
  Executive Engineer (PCD) / Assistant Engineer (PCD); QC = qc-inspector / qc-officer; STORES =
  stores-officer / procurement-officer). ⚠️ **Roles, not permissions** — `view rfqs` /
  `view qc` are also held by management, and management is not a member of IED's chat. Shops
  are joined by posting only. Someone posted nowhere sees just Common, and the page says how to
  fix it.
- ⚠️ **Outsiders are told nothing**: a section chat they are not in is not listed, `/chat?c=`
  falls back to Common, and every endpoint answers **404** (not 403). The **super admin** can
  open every chat — the one exception, stated in the member list.
- ⚠️ **The chat's own wording is English only** (BITAC, 2026-10-21: *"chat box theke bangla
  likha gulu remove kore dao"*) — "Instruction", "Common", no Bangla section name beside the
  title, and the bell notification reads "Instruction · CNC". What people TYPE is untouched; this
  is the interface's text. Don't reintroduce Bangla labels here.
- **Instruction (নির্দেশনা)**: a message flagged `is_instruction` is **pinned** at the top of
  the chat (latest first, up to 10) and **notifies every member** (`chat_instruction`, bell
  link `/chat?c=…`). In a section it is posted / pinned / unpinned by the section's নির্বাহী
  প্রকৌশলী — **`NoteWorkflow::departmentHeadIds()`**, now the one answer for both notes and
  chat (IED/PCD by their Executive Engineer role, a shop by `assign shop-jobs`). ⚠️ **A section
  with nobody in that seat (QC, Stores today) lets any member post one** — a gate with nobody
  behind it must not silence the section. In Common: the centre head (`head notes`),
  management or the super admin.
- **Per centre**: sections are national, so `chat_messages.center_id` tells Dhaka's CNC chat
  from Chattogram's. `centreFor()` = the active centre → the user's own → `Center::defaultId()`.
- **Polling, no WebSockets** (`BROADCAST_CONNECTION=null`, same as the meeting room): the page
  polls `GET chat/{channel}/poll?after=&since=` every 4 s while the tab is visible — new
  messages, older ones **changed** since (removed / pinned), the pinned strip and every chat's
  unread count. `older?before=` pages back 50 at a time. Reading a chat stamps `chat_reads`
  (`channel` is `'common'` or the section id, because a NULL cannot take part in a UNIQUE).
- **Replies** quote a message — ⚠️ only one **in the same chat**; an id from another chat is
  dropped, or it would quote that chat's text into this one. **Files**: up to 5 × 10 MB
  (images, PDF, Office, DWG/DXF), on the **private `local` disk** (`storage/app/private/chat/…`),
  served only through `chat.file` after the same membership check. Bodies render as **text**
  (links made clickable), never HTML.
- **Emoji** (2026-10-21): a 😊 button in the composer opens `Components/Chat/EmojiPicker.tsx` —
  a fixed set in five groups (smileys, hands, work tools / paperwork, symbols, weather & food)
  plus **Recent** (localStorage, try/catch), no dependency; the emoji goes in **at the cursor**.
  ⚠️ **Nothing from Emoji 13+** (🪛 🪚 🫡 🫶 🫵 …): Windows 10's emoji font lacks them and draws
  an empty box — seen in a screenshot, so check one before adding any. A message that is only
  **1–3 emoji** (`isJumboEmoji`, counted as graphemes so 👨‍🔧 and 🇧🇩 are one) shows large with no
  bubble; digits alone don't count, though they are `Emoji_Component`.
- **Removing**: the author or the super admin; it stays as "This message was removed", its
  files are deleted from disk and it is unpinned. No editing.
- `chat_messages.user_id` is **`nullOnDelete`** — deleting an account must not take the
  conversation with it. `chat_messages` / `chat_message_files` / `chat_reads` are
  transactional (Reset), with `chat` in `PRIVATE_STORAGE_DIRS_TO_WIPE`.

## 📦 What's Been Built (Feature Inventory)

- 13 core modules (IED, PCD, Shops, QC, Delivery, Invoicing, Reports, etc.)
- Public corporate website at `/portfolio` (about, products, clients, news & events, photo + video galleries, links, contact) + Admin → Website
- Full RFQ → Cost Estimate → Quotation → Work Order → Delivery → Invoice pipeline
- Dynamic multi-level approval chains for quotations + cost estimates
- Visual Gantt progress tracking on work orders
- Live NOC dashboard with day/night mood theme
- PWA installable app
- Role-based access control with Spatie
- Customer Portal (separate guard)
- Multi-center architecture
- AI chatbot Oli with 20+ tools (English + Bangla)
- Document scanning (image + PDF via Gemini multimodal)
- Live Presenter (fullscreen interactive presentations with voice)
- 4-phase Meeting Room (chat + voice input + WebRTC calls + intelligence)
- Dynamic slide injection during Q&A
- Pre-built 10-slide Oli self-introduction (EN + বাংলা)
- Report generation (Excel, PDF, PPTX, SVG charts)
- Auto meeting minutes + action item extraction
- PPTX file upload + shared screen rendering

## 🎯 Feedback Preferences

- User prefers **terse responses** — no trailing summaries, no obvious recaps
- User values **professional quality** for customer-facing features (this is a government demo system)
- User likes **bilingual** features when appropriate (English + Bangla)
- User cares about **visual polish** — use animations, gradients, proper contrast
- **Don't over-engineer** — build what's asked, no speculative abstractions
- **Test the build** (`npm run build`) after significant changes

## 📞 Current Working Directory

On Windows: `f:\xampp\htdocs\bitac_pms`
Uses XAMPP for local dev (MySQL + Apache). `php artisan serve` on port 8000 is typical.
