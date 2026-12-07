# RealEstate MLM — Complete System, Tree Commission & Rewards Flow Guide

This document explains how every role, workflow, tree calculation, commission payout, reversal, and milestone reward works in the application based directly on the implemented Laravel services and database rules.

---

## 1. Roles & Portals Overview

| Role (`UserRole`) | Login / Entry Route | Primary Responsibilities |
| :--- | :--- | :--- |
| **Super Admin** (`super_admin`) | `/admin/dashboard` | Full system control: Company Policy & Rank Slabs (`/admin/settings`), Users Directory & Impersonation (`/admin/users`), Website CMS (`/admin/landing-cms`), Genealogy Sponsor Override (`/admin/genealogy`), Payout Authorization (`/admin/payouts`), Activity Logs |
| **Project Manager** (`project_manager`) | `/admin/projects` | Create Projects (RERA fields), Mother Land Bank parcels, CAD Visual Plot Subdivision/Splitting, Plot Pricing & Status |
| **Sales Admin** (`sales_admin`) | `/admin/leads`, `/admin/bookings` | CRM Leads, Normalized Mobile/Email Duplicate Resolution, Site Visits, Plot Bookings, Payment Receipts, Sale Verification, Support Tickets |
| **Finance Admin** (`finance_admin`) | `/admin/brokerage`, `/admin/commissions`, `/admin/payouts` | Associate KYC Verification, Cleared Brokerage Receipts, Commission Generation & Approval, TDS/Loan Rules, Draft Payout Batches & Bank Disbursement, Reward Claim Decisions |
| **Compliance Auditor** (`auditor`) | `/admin/dashboard` | Read-only inspection across Projects, Leads, Bookings, Associates, Commissions, Payouts, and CSV Reports (`/admin/reports`) |
| **Associate** (`associate`) | `/associate/dashboard` | Rank Progress, Customer & Team Referral Links + WhatsApp/Social Share, Referral Click/Customer Tracking, Interactive Team Tree (`A16` privacy-safe), Client Leads, Printable Commission Statements, Milestone Reward Claims, Support Tickets |
| **Customer (Buyer)** (`customer`) | `/customer/dashboard` | Purchased/Booked Plot Price & Balance Tracker, Installment Receipts, Printable Booking Invoice (`/customer/bookings/{id}/invoice`), Available Plots for Sale Explorer + Callback Request |

> **Impersonation Mode (Super Admin Only):** From `/admin/users` or `/admin/users/{id}`, Super Admin can click **Impersonate Panel** to view any active Staff, Associate, or Customer workspace directly. A top sticky banner appears with **Exit Impersonation → Return to Super Admin** (`POST /impersonation/stop`), and both entry/exit are recorded in `audit_logs`.

---

## 2. End-to-End Business Flow (Plot Creation → Buyer → Commission → Payout)

```text
[1. Project & Mother Land Bank]
        │  Project Manager splits large parcel / plot into child plots
        ▼
[2. Available Plots Inventory]  ──► Visible on Landing Page & Customer Portal ("Plots for Sale")
        │
[3. Referral / Lead Capture]
        │  • Associate shares Customer link (?ref=SPON-XXXX) or registers Lead
        │  • CaptureReferralMiddleware tracks click + links Inquiry / Customer signup
        │  • Sales Admin resolves any normalized mobile/email duplicates (A04)
        ▼
[4. Plot Booking & Payments]
        │  • Concurrency lock via `active_plot_id` prevents double booking (A05)
        │  • Customer logs into /customer/dashboard to see price, paid & printable Invoice
        │  • Installment payments recorded until Net Payable Price is fully paid
        ▼
[5. Sale Verification + Cleared Brokerage]
        │  • Sales Admin marks Sale Verified
        │  • Finance records Brokerage Receipt & marks Cleared Date (`commissionable_brokerage`)
        │  • SaleEligibilityService checks all gates and sets `eligible_at` (A06–A07)
        ▼
[6. Business Volume & Differential Commission Engine]
        │  • BusinessVolumeService credits Self Business to seller, Group Business up the Tree
        │  • CommissionEngineService walks seller → sponsor chain with 18% V1 hard cap (A08–A13)
        ▼
[7. Payout Batch, Deductions & Bank Release]
        │  • Finance builds Draft Batch (TDS + Processing + Consented Loan + Min Threshold Check)
        │  • Super Admin gives final Release Authorization → Finance marks Paid/UTR (A15)
        ▼
[8. Milestone Rewards OR Cancellation Reversal]
           • Qualified associates claim Rank Rewards (Mobile → Defender) on KYC + Verified Sale
           • Cancelled bookings post non-destructive negative REVERSAL rows (A14)
```

---

## 3. Referral Links, Tracking & Genealogy Tree Flow

### A. Associate Team Onboarding (`SPON-...`)
1. Every Associate gets a unique **Associate ID** (e.g., `RE-1001`) and **Referral Code** (e.g., `SPON-ROOT`).
2. Registration at `/register` requires an active Sponsor Code (pre-filled automatically from `?ref=SPON-...`).
3. Creating an Associate account generates **₹0 joining commission** (`A01`). Commissions are earned strictly from eligible plot sales.
4. Super Admin can inspect or override sponsor placement at `/admin/genealogy`, where `PreventsCircularHierarchy` blocks self-sponsorship and any ancestor-descendant loop (`A03`).

### B. Customer & Inquiry Referral Attribution
1. From `/associate/dashboard`, an Associate can copy or share two links via **WhatsApp**, **Telegram**, **Facebook**, **X**, or native device share:
   - **Customer Plot Discovery Link:** `/?ref=SPON-XXXX` (and direct signup `/customer/register?ref=SPON-XXXX`)
   - **Associate Team Invite Link:** `/register?ref=SPON-XXXX`
2. When any visitor opens `?ref=SPON-XXXX`, `CaptureReferralMiddleware`:
   - Increments `associates.referral_clicks` once per visitor session (self-clicks by the same Associate are ignored).
   - Stores `referral_code` and `referred_by_associate_id` in session.
3. If that visitor submits a public callback inquiry on `/` (`LandingInquiry`) or creates a Customer account (`/customer/register`), they are linked via `referred_by_associate_id`.
4. Inside `/associate/dashboard?tab=leads`, the Associate sees:
   - **Customers Joined via My Referral Link** (with booking counts & total purchase value).
   - **Callback Inquiries via My Referral Link**.
   - **My Registered Client Leads** and **Closed & Active Plot Bookings**.

### C. Privacy Rules (`A16`)
- In the Associate Portal **Team Tree (`?tab=network`)**, an Associate sees their recursive multi-level downline tree (`associate_code`, `name`, `depth`, `kyc_status`, `status`, `self_business`, `group_business`), **never** downline PAN, bank account, IFSC, email, or phone numbers.
- In the Admin Panel, viewing `/admin/associates/{id}` masks PAN and bank account digits (`******234F`) and writes an `ASSOCIATE_KYC_VIEWED` entry into `audit_logs`.

---

## 4. Sale Eligibility Gate (`SaleEligibilityService`)

A booking remains **ineligible (`eligible_at = null`)** and earns **₹0 commission** (`A06`) until **all** configured rules pass:
1. Not cancelled/refunded (`cancelled_at === null`).
2. **Sale Verified** (`sale_verified_at !== null`, verified by Sales Admin / Super Admin).
3. **Full Payment Met** (`totalPaidAmount() >= agreed_price - discount_amount`).
4. **Cleared Brokerage Receipt** (`totalClearedBrokerage() > 0`, where `commissionable_brokerage = gross_brokerage - gst_amount - external_share`).
5. **Registry Verified** (optional per `CompanySettings.sale_eligibility_rule['require_registry']`).

---

## 5. How Business Volume Flows Up the Tree (`BusinessVolumeService`)

When a booking's volume is credited (`creditSaleVolume` — strictly idempotent per booking):
- Let $V = \text{agreed\_price} - \text{discount\_amount}$ (Net Payable Price).
- **Direct Seller:** receives `+$V` in `self_business_delta` and `₹0` in `group_business_delta`.
  *(Own personal sales are strictly excluded from Group Business — `A11`.)*
- **Every Upline Sponsor (Depth 1, 2, 3... up to Root):** receives `₹0` in `self_business_delta` and `+$V` in `group_business_delta`.
- Volume totals respect the active `CompanySettings.qualification_period`:
  - `Lifetime`, `FinancialYear` (Apr 1 – Mar 31), `CalendarYear`, or `Rolling12M`.

---

## 6. Rank Slabs & Qualification Rules (`RankQualificationService`)

Seeded Policy v1 Slabs (`RankSlabSeeder`, max V1 hard cap **18%**):

| Level | Rank Name | Group Business Range (`[min, max)`) | Commission Rate | Self Business Target | Milestone Reward (Value) |
| :---: | :--- | :--- | :---: | :---: | :--- |
| 1 | **Associate** | ₹0 – ₹6,00,000 | **5%** | ₹6,00,000 | Mobile Phone (₹5,000) |
| 2 | **Senior Associate** | ₹6,00,000 – ₹30,00,000 | **7%** | ₹10,00,000 | Refrigerator (₹21,000) |
| 3 | **Team Leader** | ₹30,00,000 – ₹60,00,000 | **9%** | ₹20,00,000 | Scooty (₹41,000) |
| 4 | **Assistant Manager** | ₹60,00,000 – ₹1,20,00,000 | **11%** | ₹35,00,000 | i10 (₹2,00,000) |
| 5 | **Manager** | ₹1,20,00,000 – ₹6,00,00,000 | **13%** | ₹75,00,000 | XUV300 (₹4,00,000) |
| 6 | **Senior Manager** | ₹6,00,00,000 – ₹12,00,00,000 | **14%** | ₹1,50,00,000 | Nexon (₹6,00,000) |
| 7 | **Zonal Manager** | ₹12,00,00,000 – ₹26,00,00,000 | **15%** | ₹2,50,00,000 | XUV700 (₹12,00,000) |
| 8 | **Regional Head** | ₹26,00,00,000 – ₹51,00,00,000 | **16%** | ₹3,50,00,000 | Fortuner (₹25,00,000) |
| 9 | **Director** | ₹51,00,00,000 – ₹1,01,00,00,000 | **17%** | ₹7,50,00,000 | BMW (₹40,00,000) |
| 10 | **Crown Director** | ₹1,01,00,00,000 – ₹5,01,00,00,000 | **18%** | ₹15,00,00,000 | Defender (₹75,00,000) |

- **Self Business Target Gate:** If `CompanySettings.self_target_mode` is `rank_upgrade_gate` or `both`, an associate must meet both `group_business_min` AND `self_business_target` for Rank 2+ upgrades.
- **Policy Versioning (`A17`):** Publishing a new policy version snapshots existing slabs onto the new `policy_version`; historical commission ledger rows retain their original `policy_version`.

---

## 7. Differential Commission Calculation in the Tree (`CommissionEngineService`)

### Algorithm Walkthrough
1. **Commission Base ($B$):** Sum of cleared `commissionable_brokerage` on the booking (`A07`).
2. **Rank Snapshot Timing:**
   - Default (`post_credit`): Credits booking volume first (`creditSaleVolume`), then snapshots ranks.
   - `pre_sale`: Snapshots ranks first, then credits booking volume.
3. **Direct Seller (`upline_depth = 0`, `DIRECT`):**
   - Seller earns their full qualified rate: $R_{\text{seller}} = \min(\text{rate}, \text{effectiveCap})$.
   - $\text{Amount} = B \times \frac{R_{\text{seller}}}{100}$.
   - Sets high-water mark: $\text{allocatedBelow} = R_{\text{seller}}$.
4. **Upline Chain (`upline_depth = 1, 2, ...`, `TEAM`):**
   - Walks nearest-to-farthest sponsor (`sponsor_id` up to Root, with cycle guard):
   - Computes upline's rate $R_{\text{upline}} = \min(\text{rate}, \text{effectiveCap})$.
   - Differential rate: $\Delta = \max(0, R_{\text{upline}} - \text{allocatedBelow})$.
   - $\text{Amount} = B \times \frac{\Delta}{100}$.
   - If $R_{\text{upline}} > \text{allocatedBelow}$, updates $\text{allocatedBelow} = R_{\text{upline}}$.
   - If upline is at an **equal or lower rank** ($\le \text{allocatedBelow}$), differential $\Delta = 0\%$ (`A09`), and higher-ranking uplines further up only receive the spread above the highest rank already paid below!
5. **Hard Cap & Branch Isolation:**
   - Total distributed across the entire chain never exceeds `effectiveCap` ($\le 18\%$, `A10`).
   - Sibling branches outside the seller's direct sponsor lineage receive `₹0` (`A12`).
6. **Idempotency (`A13`):**
   - Each row uses `idempotency_key = "{booking_id}:{associate_id}:{income_type}"`, so re-running never creates duplicate payouts.

### Worked Example (`A08` — Cleared Brokerage = ₹40,000)
Suppose the selling branch chain from bottom to top is:
- **Seller (`depth 0`):** Rank 1 (5%) → Direct = **5%** = **₹2,000** (`allocatedBelow` becomes `5%`)
- **Sponsor 1 (`depth 1`):** Rank 3 (9%) → Differential = $9\% - 5\% =$ **4%** = **₹1,600** (`allocatedBelow` becomes `9%`)
- **Sponsor 2 (`depth 2`):** Rank 5 (13%) → Differential = $13\% - 9\% =$ **4%** = **₹1,600** (`allocatedBelow` becomes `13%`)
- **Sponsor 3 (`depth 3`, same/lower e.g. 11%):** $\max(0, 11 - 13) =$ **0%** = **₹0** (`allocatedBelow` stays `13%`)
- **Sponsor 4 (`depth 4`):** Rank 10 (18%) → Differential = $18\% - 13\% =$ **5%** = **₹2,000** (`allocatedBelow` becomes `18%`)
- **Total Chain Payout:** $₹2,000 + ₹1,600 + ₹1,600 + ₹0 + ₹2,000 =$ **₹7,200 (18.00% of ₹40,000)**
- **Company Retained:** $₹40,000 - ₹7,200 =$ **₹32,800**.

---

## 8. Payout Cycle, Deductions & Cancellation Reversals

### A. Payout Batch Flow (`PayoutBatchService` & `DeductionService`)
1. **Owner Switch Required:** `CompanySettings.live_payout_enabled` must be `true` before Finance can approve `CommissionLedger` entries or generate a `PayoutBatch` (`A17`).
2. **Draft Batch Creation:** Collects all unbatched `APPROVED` commission rows (`Direct`, `Team`, `Reversal`, `Adjustment`) + any prior unrolled `carry_forward` lines:
   - $\text{totalIncome} = \text{Direct} + \text{Team} + \text{priorCarry} + \text{reversals/adjustments}$.
3. **KYC & Bank Gate:** Active Associate + `VERIFIED` KYC + verified bank/IFSC required; otherwise line goes `ON_HOLD` and carries forward.
4. **Deductions Order:**
   - **TDS:** Applied from active `TDS` `DeductionRule`s if $\text{totalIncome} \ge \text{min\_threshold\_amount}$ (uses `higher_rate_without_pan` when PAN is missing and `requires_pan = true`).
   - **Processing Charge:** Applied only when `CompanySettings.processing_charge_enabled = true`.
   - **Contractual Loan:** Deducted up to `installment_amount` (capped by remaining net and loan `balance_amount`) only on active loans with a documented `consent_reference`.
5. **Minimum Payout Threshold:** If $\text{netAfterDeductions} < \text{min\_payout\_threshold}$, deductions reset to `0`, status becomes `CARRY_FORWARD`, and the full balance rolls into the next batch (`rolled_into_batch_id`).
6. **Two-Step Release (`A15`):** Super Admin calls **Authorize Batch** (`APPROVED`) → Finance records bank UTR / marks each ready line **Paid** (`PAID`), updating batch totals and marking linked `CommissionLedger` entries `PAID`.

### B. Booking Cancellation & Clawback (`CommissionReversalService`, `A14`)
- Never deletes historical ledger entries (`AssociateBusinessLedger` or `CommissionLedger`).
- Posts negative `REVERSAL` deltas on `AssociateBusinessLedger` (`-self_business_delta`, `-group_business_delta`) so ranks recalculate downward automatically.
- For unpaid/unbatched commissions (full reversal): marks original entry `REVERSED` + inserts matching negative `REVERSAL` row.
- For already-paid or batched commissions (or partial reversal ratio): inserts an `APPROVED` negative `REVERSAL` row (`IncomeType::Reversal`) that automatically offsets the associate's next `PayoutBatch`.

---

## 9. Milestone Rewards Flow (`RewardService`)

1. **Eligibility Check per Rank Slab (Rank 1 to Rank 10):**
   - Associate must be `ACTIVE` with `VERIFIED` KYC.
   - Associate must have **at least 1 verified, non-cancelled personal plot sale** (`sale_verified_at !== null`).
   - Associate's `group_business >= slab.group_business_min` AND `self_business >= slab.self_business_target`.
   - One claim per `(associate_id, rank_slab_id)` (duplicate claims blocked).
2. **Claim & Fulfillment Lifecycle:**
   - Associate clicks **Claim Reward** in `/associate/dashboard?tab=rewards` → creates `RewardClaim` in status `ELIGIBLE` with volume snapshots.
   - Finance / Super Admin reviews in `/admin/engagement?tab=rewards`:
     `ELIGIBLE` → `APPROVED` (or `REJECTED_ON_HOLD`) → `ORDERED` → `DELIVERED` (with `delivery_proof` & audit remarks).
