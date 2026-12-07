# Real Estate Business System & Associate Commission Plan — Phase-Wise Implementation Plan

- **Stack:** Laravel 13 (`v13.45.0`), PHP `8.5.8`, MySQL (`realestate_mlm` / `realestate_mlm_testing`), Blade + Tailwind CSS v4 + Vite 7
- **AI / Tooling:** Laravel Boost (`v2.11.1`) + MCP (`.agents/mcp_config.json`), `modern-web-guidance`
- **Reference Spec:** [Real_Estate_Business_System_Specification.md](Real_Estate_Business_System_Specification.md)

---

## 1. Architecture & Engineering Standards

### 1.1 Layered Service-Based Architecture
```text
app/
├── Enums/                  # Domain state machines & role enums (TitleCase keys)
├── Exceptions/             # BusinessRuleException (422), UnauthorizedActionException (403)
├── Http/
│   ├── Controllers/        # Thin controllers using RespondsWithServiceResult
│   ├── Middleware/         # Role & KYC/policy gates
│   └── Requests/           # BaseFormRequest subclasses (server-side validation & trimming)
├── Models/                 # Eloquent models with strict casts & relationships
├── Policies/               # Server-side RBAC & ownership policies (every entity)
├── Services/               # BaseService subclasses encapsulating all business logic & DB locks
├── Support/                # ServiceResult DTO, money/date helpers
└── Traits/                 # Reusable cross-cutting domain behaviors
```

### 1.2 Implemented Foundation Traits & Contracts (Phase 0)
| Component | Purpose |
| --- | --- |
| `App\Services\BaseService` | Base class with `HandlesTransactions`, `Auditable`, `ok()`, `fail()` helpers |
| `App\Support\ServiceResult` | Immutable typed result DTO (`success`, `message`, `data`, `errors`, `statusCode`) |
| `App\Traits\HandlesTransactions` | `runInTransaction()` wrapper with deadlock retries (`attempts = 3`) |
| `App\Traits\Auditable` | Logs actor, action, entity, before/after JSON, reason, IP, and user agent |
| `App\Traits\HasStatusTransitions` | Enforces finite state machine transitions and throws `BusinessRuleException` |
| `App\Traits\NormalizesContact` | Canonical 10-digit Indian mobile & lowercase email normalization |
| `App\Traits\PreventsCircularHierarchy` | Blocks self-sponsorship and cycles in sponsor trees |
| `App\Traits\RespondsWithServiceResult` | Uniformly converts `ServiceResult` to Blade redirect + toast or JSON response |
| `App\Http\Requests\BaseFormRequest` | Trims scalar inputs safely (skipping password fields) before validation |
| `App\Exceptions\BusinessRuleException` | Domain rule errors globally rendered cleanly in `bootstrap/app.php` |
| `App\Exceptions\UnauthorizedActionException` | 403 RBAC errors rendered cleanly for Blade (`errors/403`) & JSON |

### 1.3 Non-Negotiable System Guardrails
1. **No Joining/Recruitment Income:** Registration or sponsor creation never generates commission or bonus rows.
2. **Cleared Brokerage Base Only:** Commission is computed strictly on `commissionable_brokerage` actually received and cleared by the company, never on plot sale price directly.
3. **18% V1 Commission Cap:** Total direct + upline differential commission on any sale must never exceed `commissionable_brokerage * configured_max_rate / 100` (18% max in V1; 19%/20% disabled until written policy confirmation).
4. **Immutable Financial Ledger:** Paid/approved commission rows are never deleted or mutated in place; cancellations/refunds create auditable `REVERSAL` / `ADJUSTMENT` ledger rows.
5. **Server-Side Authority & Concurrency Locks:** All monetary calculations, eligibility checks, and plot locks run server-side inside `DB::transaction()` with `lockForUpdate()` and database unique constraints.
6. **Live Payout Safety Switch:** Until all Owner Configuration decisions (Section 14) are approved, `CompanySettings.live_payout_enabled` stays `false` (`NEEDS_CONFIGURATION`).

---

## 2. Database Schema Blueprint (15 Core Entities)

| # | Table | Key Columns & Constraints |
| --- | --- | --- |
| 1 | `company_settings` | `id`, `company_name`, `currency` (`INR`), `timezone` (`Asia/Kolkata`), `max_commission_cap` (`18.00`), `qualification_period` (nullable until approved), `self_target_mode` (nullable), `entry_rank_enabled` (`false`), `sale_eligibility_rule` (JSON), `payout_cycle`, `min_payout_threshold`, `live_payout_enabled` (`false`), `policy_version`, `approved_by`, `approved_at` |
| 2 | `users` | `id`, `name`, `email` (unique), `mobile` (unique), `role` (`UserRole` enum), `status`, `password`, `last_login_at` |
| 3 | `associates` | `id`, `user_id` (unique FK), `associate_code` (unique), `referral_code` (unique), `sponsor_id` (nullable FK self), `kyc_status`, `pan_encrypted`, `bank_account_encrypted`, `ifsc`, `bank_verified_at`, `contract_accepted_at`, `status`, `activated_at` |
| 4 | `associate_sponsor_histories` | `id`, `associate_id`, `previous_sponsor_id`, `new_sponsor_id`, `changed_by`, `reason`, `approved_by`, `created_at` |
| 5 | `rank_slabs` | `id`, `policy_version`, `rank_level` (1..10), `rank_code`, `name`, `group_business_min` (`DECIMAL(15,2)`), `group_business_max` (`DECIMAL(15,2)`), `commission_rate` (`DECIMAL(5,2)`), `self_business_target` (`DECIMAL(15,2)`), `reward_name`, `reward_value` (`DECIMAL(15,2)`), `is_draft` (`true`), `enabled`, `effective_from`, `effective_to` |
| 6 | `projects` | `id`, `project_code` (unique), `name`, `promoter_name`, `location`, `map_pin`, `rera_number`, `rera_status`, `documents` (JSON), `status` |
| 7 | `plots` | `id`, `project_id`, `plot_number`, `area`, `unit`, `facing`, `base_price` (`DECIMAL(15,2)`), `premium_discount` (`DECIMAL(15,2)`), `status` (`PlotStatus`), `held_by_associate_id`, `hold_expires_at`, unique(`project_id`, `plot_number`) |
| 8 | `plot_price_histories` | `id`, `plot_id`, `old_price`, `new_price`, `changed_by`, `reason`, `created_at` |
| 9 | `leads` | `id`, `name`, `mobile`, `normalized_mobile` (indexed), `email`, `normalized_email` (indexed), `city`, `budget`, `source`, `consent_given`, `interested_project_id`, `interested_plot_id`, `owner_associate_id`, `status`, `duplicate_of_lead_id`, `conflict_resolved_by`, `first_touch_at` |
| 10 | `lead_activities` | `id`, `lead_id`, `actor_id`, `channel`, `notes`, `next_follow_up_at` |
| 11 | `site_visits` | `id`, `lead_id`, `project_id`, `plot_options` (JSON), `assigned_associate_id`, `scheduled_at`, `outcome`, `notes` |
| 12 | `bookings` (Sales) | `id`, `booking_number` (unique), `customer_lead_id`, `plot_id`, `seller_associate_id`, `agreed_price` (`DECIMAL(15,2)`), `discount_amount`, `discount_approved_by`, `token_amount`, `payment_terms` (JSON), `registry_status`, `registry_verified_at`, `status` (`PlotStatus`), `eligible_at`, `cancelled_at`, `refund_amount` |
| 13 | `sale_payments` | `id`, `booking_id`, `installment_no`, `due_date`, `due_amount`, `paid_amount`, `payment_mode`, `bank_reference`, `receipt_number`, `paid_at`, `verified_by` |
| 14 | `brokerage_receipts` | `id`, `booking_id`, `invoice_number`, `gross_brokerage`, `gst_tax_component`, `external_broker_share`, `commissionable_brokerage`, `cleared_amount`, `cleared_date`, `confirmed_by` |
| 15 | `associate_business_ledgers` | `id`, `associate_id`, `booking_id`, `self_business_delta`, `group_business_delta`, `period_key`, `entry_type` (`CREDIT`/`REVERSAL`), `reversal_of_id`, `created_at` |
| 16 | `commission_ledgers` | `id`, `booking_id`, `associate_id`, `income_type` (`IncomeType`), `idempotency_key` (unique: `{booking_id}:{associate_id}:{income_type}`), `rank_snapshot_rate`, `commission_base`, `allocated_rate_below`, `differential_rate`, `amount` (`DECIMAL(15,2)`), `status` (`CommissionStatus`), `policy_version`, `reversal_of_id`, `approved_by`, `approved_at` |
| 17 | `payout_batches` & `payout_lines` | Batch: `id`, `batch_code`, `period_start`, `period_end`, `status`, `authorized_by`, `authorized_at`. Line: `id`, `payout_batch_id`, `associate_id`, `direct_income`, `team_income`, `back_forward`, `total_income`, `tds_amount`, `processing_charge`, `loan_deduction`, `payable_amount`, `carry_forward`, `payment_mode`, `bank_reference`, `paid_status`, `paid_at`, `remarks` |
| 18 | `reward_claims` | `id`, `associate_id`, `rank_slab_id`, `group_business_snapshot`, `self_business_snapshot`, `status` (`RewardClaimStatus`), `verified_by`, `approved_by`, `delivery_proof`, `remarks` |
| 19 | `audit_logs` | `id`, `actor_id`, `action`, `entity_type`, `entity_id`, `before_state` (JSON), `after_state` (JSON), `reason`, `ip_address`, `user_agent`, `created_at` |
| 20 | `plot_corridors` | `id`, `name`, `slug`, `tag`, `size_range_label`, `description`, `sort_order`, `is_active` (powers Landing corridors + form dropdowns) |
| 21 | `landing_form_options` | `id`, `group_key` (`plot_dimension`, `advisory_intent`, `inquiry_type`), `label`, `value`, `sort_order`, `is_active` |
| 22 | `landing_contents` | `id`, `section_key` (unique: `hero`, `advisory`, `launch_spotlight`, `compliance`, `footer`), `eyebrow`, `title`, `subtitle`, `body`, `cta_label`, `cta_url`, `meta` (JSON), `updated_by` |
| 23 | `landing_media_items` | `id`, `type` (`gallery`, `testimonial`, `faq`), `title`, `subtitle`, `body`, `image_path`, `rating`, `sort_order`, `is_active` |
| 24 | `landing_inquiries` | `id`, `full_name`, `mobile`, `normalized_mobile`, `preferred_area`, `plot_dimension`, `inquiry_type`, `status` (`NEW`, `CONTACTED`, `CONVERTED_TO_LEAD`), `assigned_to_user_id`, `converted_lead_id`, `notes` |

---

## 3. Detailed Phase-Wise Implementation Plan

### Phase 0 — Discovery, Project Setup & Base Architecture (Completed)
- **Scope:**
  - Convert PDF specification to `docs/Real_Estate_Business_System_Specification.md`.
  - Initialize Laravel 13 (`v13.45.0`) on PHP 8.5 with MySQL (`realestate_mlm`, `realestate_mlm_testing`).
  - Install Laravel Boost (`v2.11.1`) and configure Antigravity MCP (`.agents/mcp_config.json`, `AGENTS.md`, `.agents/skills/`).
  - Scaffold Service/Trait/Enum/Exception/FormRequest architecture and accessible Blade + Tailwind v4 UI primitives (`<x-ui.table>`, `<x-ui.modal>`, `<x-ui.form-field>`, `<x-ui.toast>`).
- **Deliverables / Exit Condition:**
  - `php artisan migrate` succeeds on MySQL; `npm run build` compiles Vite assets; `php artisan boost:mcp` responds cleanly; `docs/IMPLEMENTATION_PLAN.md` saved.

---

### Phase 1 — Core Admin, Auth, RBAC, Settings, Associates & Genealogy
- **Migrations & Seeders:**
  - `company_settings`, `associates`, `associate_sponsor_histories`, `rank_slabs`, `audit_logs`, plus `role`, `mobile`, `status` columns on `users`.
  - `RankSlabSeeder` (seeds RSC 10 slabs 5%–18% marked `is_draft = true`, `19%/20%` excluded).
  - `CompanySettingsSeeder` (`live_payout_enabled = false`, policy status `NEEDS_CONFIGURATION`).
  - `SuperAdminSeeder` (initial owner login for local/dev setup).
- **Services & Policies:**
  - `AuthService` (session auth, role redirects, login audit).
  - `CompanySettingsService` (effective-dated policy updates, version increments, audit logs; A17).
  - `AssociateService` (registration with valid active sponsor validation, unique `associate_code` & `referral_code`, zero joining payout, KYC/bank masking; A01, A02, A16).
  - `GenealogyService` (uses `PreventsCircularHierarchy`; tree traversal, direct/total team counts, Super Admin-only sponsor change with mandatory reason & audit after first sale; A03).
  - `LandingCmsService` (Super Admin-managed dynamic landing page content: `plot_corridors`, `landing_form_options` for Plot Finder & Callback dropdowns, Hero/CTA text, Gallery images, Testimonials, FAQs, Footer contact details, and `landing_inquiries` inbox with audit logging).
  - Policies for `CompanySettings`, `Associate`, `RankSlab`.
- **Blade Screens:**
  - Login / Logout, Super Admin Settings & Rank Slab Manager (DRAFT banner), **Super Admin Dynamic Landing CMS & Form Dropdown Manager** (edit Plot Corridors, Plot Dimensions, Inquiry Types, Gallery, Testimonials, FAQs, Hero/Footer copy & view Callback Inquiries), Associate Directory + KYC/Bank verification modal (masked PAN/Account by default), Interactive Genealogy Tree Explorer.
- **Verification & Tests:**
  - Feature tests covering `A01`, `A02`, `A03`, `A16`, `A17` + RBAC checks across all 6 roles.

---

### Phase 2 — Projects, Plot Inventory, CRM Leads, Site Visits, Bookings & Brokerage
- **Migrations:**
  - `projects`, `plots`, `plot_price_histories`, `leads`, `lead_activities`, `site_visits`, `bookings`, `sale_payments`, `brokerage_receipts`.
- **Services & Policies:**
  - `ProjectService` (RERA number/status fields — configurable, never claiming legal compliance; project documents; `is_featured_on_landing` toggle feeding Landing Page Featured Townships dynamically).
  - `PlotInventoryService` (CRUD, price change history, time-limited `HELD` with expiry release, `lockForUpdate()` concurrency lock preventing simultaneous double-booking; dynamically powers live plot availability counts on the Landing Page; A05).
  - `LeadService` (`NormalizesContact` duplicate mobile/email detection, first-touch timestamp, Admin duplicate conflict resolution, separate `owner_associate_id` vs `sponsor_id`, plus one-click conversion from `landing_inquiries` into `leads`; A04).
  - `SiteVisitService` (schedule, outcome, assigned associate).
  - `BookingService` & `PaymentService` (booking form, discount approval, installment schedule, payment collection, `PlotStatus` transitions via `HasStatusTransitions`).
  - `RegistryVerificationService` & `BrokerageReceiptService` (Finance confirms cleared brokerage, computes `commissionable_brokerage = gross - gst - external_share`; A07).
  - `SaleEligibilityService` (checks all configured conditions: verified sale + payment milestone + registry if required + cleared brokerage; A06).
- **Blade Screens:**
  - Project & Plot Grid (status badges, hold timer, lock-safe booking form), CRM Leads list + duplicate resolution queue, Site Visit calendar/list, Booking & Installment Ledger, Finance Brokerage Receipt confirmation screen.
- **Verification & Tests:**
  - Feature tests covering `A04`, `A05` (concurrent booking test), `A06`, `A07`.

---

### Phase 3 — Business Volume Ledger, Rank Qualification & Differential Commission Engine
- **Migrations:**
  - `associate_business_ledgers`, `commission_ledgers` (with unique `idempotency_key`).
- **Services:**
  - `BusinessVolumeService`: credits `self_business_delta` to seller and `group_business_delta` to each upline (own sales excluded from Group Business), respects configured `QualificationPeriod`.
  - `RankQualificationService`: evaluates `[group_business_min, group_business_max)` overlap-free ranges + `SelfTargetMode` gate, respects pre-sale vs post-credit snapshot timing, stores immutable rate snapshot.
  - `CommissionEngineService`:
    - Validates sale eligibility, cleared `commissionable_brokerage`, and `live_payout_enabled` / preview mode.
    - Direct Seller receives `commissionable_brokerage * min(seller_rate, cap) / 100`.
    - Traverses seller's actual upline chain nearest-to-farthest: `diff = max(0, min(upline_rate, cap) - allocated_rate_below)`, `payout = brokerage * diff / 100`, updates `allocated_rate_below = max(allocated_rate_below, current_rate)`, stops at `18%`.
    - Idempotent via `sale_id + associate_id + income_type` unique key (`A13`).
    - Zero payout to unrelated branches (`A12`).
- **Blade Screens:**
  - Commission Calculation Preview (shows member, rank snapshot, earlier allocated rate, differential %, base, amount) + Finance Approval/Reject queue with mandatory reason.
- **Verification & Tests:**
  - Exhaustive unit & feature tests for `A08` (₹40,000 base => ₹2,000, ₹3,200, ₹0, ₹400×5 = ₹7,200), `A09`, `A10`, `A11`, `A12`, `A13`, `A17`.

---

### Phase 4 — Finance, Payout Batches, Deductions, Reversals & Reports
- **Migrations:**
  - `payout_batches`, `payout_lines`, `deduction_rules`, `associate_loans`.
- **Services:**
  - `DeductionService`: configurable statutory TDS rules (never hardcoded), processing charge disabled by default, contractual loan deduction with consent reference.
  - `PayoutBatchService`: guards against `live_payout_enabled = false`, checks KYC/bank verification, rolls up `Direct Income + Team Income + Back Forward - Deductions = Payable Amount`, handles `Carry Forward`, records bank reference & `PAID`/`FAILED`/`ON_HOLD` statuses, Super Admin final release (`A15`).
  - `CommissionReversalService`: creates proportional/full `REVERSAL` entries in `commission_ledgers` & `associate_business_ledgers` upon cancellation/refund without deleting original rows (`A14`).
  - `ReportService`: 7 filterable reports (Sales, Self & Group Business, Genealogy, Commission Detail, Payout, Reward, Audit/Compliance) + CSV & printable/PDF statement exports.
- **Blade Screens:**
  - Payout Batch Builder & Reconciliation table, Statement Detail drill-down, Reversal/Adjustment modal with mandatory reason & evidence, Reports Hub.
- **Verification & Tests:**
  - Feature tests for `A14`, `A15`, zero-delete immutability, and payout reconciliation math.

---

### Phase 5 — Mobile-Responsive Associate Portal, Rewards & Support
- **Migrations:**
  - `reward_claims`, `announcements`, `support_tickets`.
- **Services:**
  - `AssociatePortalService` (strictly scoped to authenticated associate & downline summary; masks private KYC/bank of downlines; `A16`).
  - `RewardService` (seeds draft reward catalog from RSC sheet; checks rank + self target + verified sales + no open disputes + KYC; manual Admin/Finance approval & delivery proof tracking).
  - `SupportTicketService` & `AnnouncementService`.
- **Blade Screens:**
  - Associate Dashboard (ID, Sponsor, Rank progress bar, Self vs Group Business, Direct/Team income summary), Mobile-friendly Genealogy Tree, My Leads/Visits/Sales, Printable Income Statement, Reward Tracker & Claims, Announcements & Support Tickets.
- **Verification & Tests:**
  - Authorization & privacy tests (`A16`), responsive layout checks across mobile/desktop.

---

### Phase 6 — Security Hardening, Legal/CA Sign-Off & UAT Launch
- **Scope:**
  - Owner Configuration Sign-Off dashboard locking all 12 Section 14 decisions before toggling `live_payout_enabled = true`.
  - Verify KYC/PAN/Bank masking & audit logging on every access.
  - RERA project document & agent registration checklist + CA TDS/brokerage sign-off checklist.
  - Database backup & restore verification script + production `.env` hardening.
  - Full automated test suite (`php artisan test`), static analysis / formatting (`vendor/bin/pint --test`), and production build (`npm run build`).

---

## 4. Owner Configuration Checklist (Section 14 — Required Before Live Payout)

| # | Policy Setting | Default Safe State | Owner Decision Needed |
| --- | --- | --- | --- |
| 1 | Qualification period | `NEEDS_CONFIGURATION` | Lifetime / FY / Calendar Year / Rolling 12 Months |
| 2 | Group Business definition | Descendants only (excl. self) | Confirm exclusion of own sales |
| 3 | Self Business target mode | `NEEDS_CONFIGURATION` | Rank-upgrade gate / Reward-only gate / Both |
| 4 | Entry 5% rule | Disabled until approved | Confirm active KYC-approved Associate starts at 5% |
| 5 | Commissionable brokerage | `gross - gst - external_share` | CA/contract confirmation on tax & cleared timing |
| 6 | Sale eligibility milestone | Full payment + cleared brokerage | Decide if registry is mandatory before payout |
| 7 | Rank snapshot date | Post-credit recommendation | Pre-sale vs post-credit rank snapshot |
| 8 | Payout cycle & threshold | Monthly, manual release | Cycle day & minimum payout threshold |
| 9 | Deductions (TDS / Process / Loan) | TDS unconfigured; Process Charge OFF | CA TDS rate; written consent for loan/process fee |
| 10 | 19% / 20% ranks | Disabled (18% hard cap) | Keep 18% cap or supply signed policy |
| 11 | Reward rules | Draft catalog only | Time limit, tax/delivery, cash alternative, expiry |
| 12 | Legal entity & agency role | Configurable RERA fields | Legal counsel sign-off (RERA Sec 9/10 & Direct Selling Rules) |

---

## 5. Acceptance Criteria Matrix (A01–A17)

| Test ID | Verification Target | Implemented In |
| --- | --- | --- |
| A01–A03 | Valid sponsor, invalid sponsor rejection, circular hierarchy block | Phase 1 (`AssociateService`, `GenealogyService`) |
| A04–A05 | Normalized duplicate lead detection, concurrent plot booking lock | Phase 2 (`LeadService`, `PlotInventoryService`) |
| A06–A07 | Ineligible sale remains pending/zero; cleared brokerage base | Phase 2 & 3 (`SaleEligibilityService`, `BrokerageReceiptService`) |
| A08–A13 | Worked ₹40k differential sample (₹7,200), equal/lower upline, 18% cap, branch isolation, idempotency | Phase 3 (`CommissionEngineService`) |
| A14–A15 | Cancellation/refund reversal + business adjustment; payout statement reconciliation | Phase 4 (`CommissionReversalService`, `PayoutBatchService`) |
| A16–A17 | Associate privacy (no cross-member KYC/bank); policy versioning affects future only | Phase 1, 3 & 5 (`Policies`, `CompanySettingsService`) |
