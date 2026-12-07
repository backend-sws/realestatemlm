# Real Estate Business System & Associate Commission Plan

**Antigravity Coding Brief | Business Logic + Software Requirements**

A practical specification for Plot Inventory, Associate Network, Sales Tracking, Commission Distribution and Payout Management.

- **Version:** 1.0 • Draft for Owner Approval • 04 December 2026
- **Source:** Converted from `Real_Estate_Business_System_Specification (1).pdf`

> **Important:** This is a proposed model for the user's own company. It is not a verified copy of RSC Bhumi Developers' internal payout formula.

---

## 1. इस Document का उद्देश्य

यह document आपकी Real Estate Company के लिए एक complete business model और software requirement specification है। इसे Antigravity Agent को देकर अलग Real Estate Associate Management System बनवाया जा सकता है।

**मुख्य business:** Company के अपने / authorized projects में plots की marketing और sale; Associates customers और buyers लाएँ; sale complete होने पर company को brokerage मिले; उसी cleared brokerage में से direct seller और eligible upline को approved commission दिया जाए।

> **सबसे जरूरी सीमा**
>
> Commission केवल वास्तविक, verified और completed plot sale / company को प्राप्त brokerage के आधार पर बनेगा। केवल किसी व्यक्ति को recruit/join कराने, ID बनाने या joining fee लेने पर कोई income, bonus या commission नहीं दिया जाएगा।

### इस specification में तीन प्रकार की जानकारी

| Label | Meaning |
| --- | --- |
| `SOURCE FACT` | User के दिए RSC Business Plan PDF या screenshots में स्पष्ट रूप से दिखाई देने वाली बात। |
| `PROPOSED RULE` | आपकी कंपनी के लिए सुझाया गया business rule; RSC का proven internal formula नहीं। |
| `OWNER CONFIGURATION` | जिसे owner/admin को launch से पहले final करना होगा; source में स्पष्ट नहीं है। |

### System का high-level objective

- Company projects और plot inventory centrally manage करे।
- हर Associate का unique ID, sponsor/upline और downline team record हो।
- Lead, site visit, booking, payment, registry, और sale verification का traceable workflow हो।
- Direct Commission और eligible Upline Differential Commission automatically calculate हों।
- Finance team payout statement, deduction, approval, और payment status manage करे।
- Ranks, Self Business, Group Business और rewards transparent reports में दिखाई दें।

> **Existing project safety**
>
> User का वर्तमान Flutter workspace `cab_booking_app` एक अलग Cab Booking project है। इस Real Estate system को उसी project में overwrite या mix न करें। Antigravity से पहले separate folder/repository बनवाएँ या नया workspace खोलें।

---

## 2. Reference Material से क्या मिला

- **A. RSC Business Plan PDF (1 page)** में Business slab, commission %, Self Business condition और reward list दी गई है। नीचे वही values reference के रूप में रखी गई हैं। यह data RSC के PDF से लिया गया है; इसका मतलब यह नहीं कि आपकी कंपनी पर यह स्वतः लागू है।
- **B. Genealogy screenshots** में members के नाम/IDs के साथ 5%, 7%, 9%, 13%, 14%, 15%, 16%, 17%, 19% और 20% जैसी rates दिखीं। एक tooltip में Total Self Business और Total Group Business दिखाई दिया।
- **C. Payout screenshot** में Direct Income, Team Income, Back Forward, Total Income, TDS, Process Charge, Loan Deduction, Payable Amount, Carry Forward, Paid Status, Payment Date, Remarks और Details columns दिखाई दिए। उस sample account में Direct Income total 0 और Team Income अलग से दिखाई गई थी। यह screenshot payout format दिखाता है, exact commission formula नहीं।

> **Source mismatch**
>
> RSC Business Plan PDF में अधिकतम 18% है, जबकि Genealogy screenshot में 19% और 20% भी दिखे। V1 में 18% maximum रखेंगे। 19%/20% को लिखित policy confirmation मिलने तक enable नहीं करना है।

### RSC PDF से copied slab / reward reference

| Rank | Business Slab | Rate | T&C Self Business | Reward | Reward Value |
| --- | --- | --- | --- | --- | --- |
| 1 | ₹0–6 लाख | 5% | ₹6 लाख | Mobile Phone | ₹5,000 |
| 2 | ₹6–30 लाख | 7% | ₹10 लाख | Refrigerator | ₹21,000 |
| 3 | ₹30–60 लाख | 9% | ₹20 लाख | Scooty | ₹41,000 |
| 4 | ₹60 लाख–₹1.20 करोड़ | 11% | ₹35 लाख | i10 | ₹2,00,000 |
| 5 | ₹1.20–6 करोड़ | 13% | ₹75 लाख | XUV300 | ₹4,00,000 |
| 6 | ₹6–12 करोड़ | 14% | ₹1.50 करोड़ | Nexon | ₹6,00,000 |
| 7 | ₹12–26 करोड़ | 15% | ₹2.50 करोड़ | XUV700 | ₹12,00,000 |
| 8 | ₹26–51 करोड़ | 16% | ₹3.50 करोड़ | Fortuner | ₹25,00,000 |
| 9 | ₹51–101 करोड़ | 17% | ₹7.50 करोड़ | BMW | ₹40,00,000 |
| 10 | ₹101–501 करोड़ | 18% | ₹15 करोड़ | Defender | ₹75,00,000 |

*Interpretation proposal: Business Slab ko Associate ke downline Group Business ke roop mein track karna; Self Business ko alag track karna. Source document qualification period define nahi karta. Isliye period owner setting hoga.*

---

## 3. Recommended Business Model

### 3.1 Parties / roles

| Role | Main responsibility |
| --- | --- |
| Company / Super Admin | Projects, rates, policy, approval, user roles, audit, master data. |
| Sales Admin | Leads, site visits, bookings, customer ownership, sale verification. |
| Project Manager | Project details, plot inventory, price, availability, documents, holds. |
| Finance Admin | Brokerage receipt, commission ledger, tax deduction setup, payout approval, payment. |
| Associate / Team Leader | Authorized sales activity, leads, customer follow-up, site visits, team support. |
| Customer | Buyer; lead/contact, plot enquiry, site visit, booking and payment. |

### 3.2 Associate hierarchy

- हर approved Associate को unique Associate ID और referral/sponsor code मिलेगा।
- Registration form में sponsor code लिया जाएगा; sponsor active और eligible होना चाहिए।
- एक Associate का एक primary sponsor होगा। Sponsor-tree में circular relation allowed नहीं।
- Sponsor/upline history audit के साथ store होगी। पहली verified sale के बाद sponsor बदलना केवल Super Admin approval और audit note से।
- Commission केवल उस seller के actual sponsor/upline chain में eligible members तक जाएगा; unrelated branch को नहीं।

### 3.3 Income categories

| Income Type | Meaning | V1 treatment |
| --- | --- | --- |
| Direct Income | Associate की अपनी verified sale से उसका direct commission. | Enabled after sale eligibility. |
| Team Income | Downline seller की sale पर sponsor chain में differential share. | Only actual sale; no recruitment payout. |
| Leadership / Override | Separate extra bonus. | V1 में disabled; future written policy needed. |
| Joining / Referral Bonus | Only joining/recruitment based income. | Not allowed; system must not create it. |
| Reward | Rank / self target performance reward. | Manual eligibility verification + Admin approval. |

### 3.4 Revenue model

Company plot sale / brokerage agreement ke according brokerage earn karegi. Commission calculation brokerage collected by company par hoga, plot ke full sale price par directly nahi. Plot value rank/business volume measure karne ke kaam aayegi; brokerage commission payout base ke kaam aayegi.

> **Recommended commission base**
>
> `Commissionable Brokerage` = company ko transaction se actually received and cleared brokerage, excluding GST/indirect tax component, refunds/chargebacks and any clearly identified external broker share payable. Final treatment CA/contract review ke baad settings mein lock hoga.

---

## 4. End-to-End Plot Sale Workflow

| Step | Business rule / data captured |
| --- | --- |
| 1. Lead Created | Associate / Sales Admin buyer name, mobile, project interest, source, preferred plot, consent and next follow-up add kare. |
| 2. Lead Ownership Check | Duplicate mobile/email check. Existing active lead ho to Admin conflict resolve kare; first-touch timestamp and audit record store ho. |
| 3. Site Visit | Visit date/time, project, plot options, assigned Associate, visit result and notes record hon. |
| 4. Plot Hold | Available plot ko time-limited hold; hold expiry and release automatically track ho. |
| 5. Booking | Booking form, customer KYC, plot price, discount approval, token/booking receipt, payment proof and terms. |
| 6. Payment Collection | Installment schedule, due/paid amount, payment mode, bank reference and receipt. |
| 7. Legal / Registry Verification | Project documents, buyer docs, agreement/registry status and required RERA compliance check. |
| 8. Brokerage Receipt | Company brokerage invoice/receivable; received amount and cleared date finance confirms. |
| 9. Sale Becomes Commission-Eligible | All configured conditions satisfied: sale verified, payment condition met, registry condition met if required, brokerage received. |
| 10. Commission Calculation | Rank snapshot, direct seller, upline chain, differential rates and amount generated. |
| 11. Finance Approval | Finance/Admin reviews ledger and any exceptions, approves or rejects with reason. |
| 12. Payout | Payout statement, tax deduction as applicable, bank transfer reference, paid date and receipt/status. |

### 4.1 Plot lifecycle status

| Status | Meaning |
| --- | --- |
| `AVAILABLE` | Plot can be offered. |
| `HELD` | Temporarily reserved; has hold expiry. |
| `BOOKED` | Booking accepted; payment/terms pending. |
| `PARTIALLY_PAID` | Some instalment amount received. |
| `FULLY_PAID` | Configured sale amount paid. |
| `REGISTRY_PENDING` | Documents/registry completion pending. |
| `SOLD / REGISTERED` | Final verified sale. |
| `CANCELLED` | Sale cancelled; inventory and commission reversal rules apply. |
| `REFUNDED` | Full/partial refund recorded. |
| `BLOCKED` | Admin/legal/operational hold; cannot book. |

> **Commission release rule**
>
> Recommended default: Do not mark commission payable on lead, site visit or booking alone. First verify the configured sale milestone and company brokerage receipt. Keep statuses `Pending -> Eligible -> Approved -> Paid`. Owner may configure whether registry is mandatory before payout.

---

## 5. Rank, Business Volume and Slab Rules

### 5.1 Business metrics

| Metric | Recommended definition |
| --- | --- |
| Self Business | Associate ke khud closed/credited verified plot sales ka total plot value, selected qualification period mein. |
| Group Business | Associate ke all downline descendants ki verified plot sales ka total plot value; recommended definition mein own sales exclude hongi, taaki Self aur Group separate rahein. |
| Sale Business Value | Plot sale amount credited once; instalments ko duplicate business na gina jaye. Admin policy define kare ki business value booking, full payment ya registry par count hoga. |
| Commissionable Brokerage | Company ko us sale se actually received/cleared brokerage; payout percentage isi base par. |

### 5.2 Rank qualification

**Recommended configurable rule:** Rank slab determine karne ke liye Group Business range aur Self Business target dono check hon. Self Business ko rank gate, reward gate, ya dono mein se kya banana hai yeh Admin Setting hoga. Source PDF is interaction ko fully explain nahi karta.

*Recommended first implementation setting: active, KYC-approved and agreement-accepted Associate receives entry rate 5% for sales they personally close; higher slabs 7%–18% require matching Group Business band and Self Business condition. This is a PROPOSED rule and must be confirmed by owner before live payout.*

### 5.3 Qualification period - mandatory owner setting

- Available options: `lifetime cumulative`, `financial year`, `calendar year`, or `rolling 12 months`.
- Reference RSC PDF qualification period nahi batata. Isliye system setting se select hoga; default live setting empty / `NEEDS_APPROVAL`.
- Har Associate ke Self Business aur Group Business ke values selected period ke mutabik calculate hon.
- Cancelled/refunded sale business totals se reverse hoga; partial refund proportionate business reversal rule Admin set kare.

### 5.4 Boundary handling

Software slab boundaries ko overlap-free banaye. Recommended mathematical ranges: lower bound inclusive, upper bound exclusive. Example: `₹6,00,000` next slab mein count hoga, previous slab mein nahi. Maximum slab upper boundary `₹501 करोड़` tak. Admin ko slab edit/version karne ka control ho.

### 5.5 Rank snapshot

When a sale becomes commission-eligible, system should save the rank rate used for the seller and each upline in an immutable transaction snapshot. If rank later changes, past approved commissions must not silently recalculate. Owner must choose whether sale that causes promotion uses pre-sale or post-sale rank; recommended setting: recalculate business, then snapshot post-qualification rank for that sale.

---

## 6. Commission Distribution Engine

### 6.1 Definitions

| Term | Definition |
| --- | --- |
| Seller | Associate credited as primary closing Associate on this plot sale. |
| Upline | Seller ka Sponsor, Sponsor ka Sponsor, and so on, up to company/root. |
| Rank Rate | Associate ka currently qualified commission rate (5% to 18%). |
| Allocated Rate Below | Is sale par seller aur seller se neeche / already processed chain ko pehle se allocated maximum cumulative rate. |
| Differential Rate | Current Upline Rank Rate minus Allocated Rate Below; negative/zero result = zero. |
| Commission Base | Commissionable Brokerage for this specific sale. |

### 6.2 Formula

**Direct Seller Commission:**
`Direct Seller Commission = Commission Base × Seller Rank Rate`

**Each Upline Differential:**
`Upline Differential = Commission Base × max(0, Upline Rank Rate − Allocated Rate Below)`

Each step ke baad `Allocated Rate Below` ko `max(current allocated rate, current Upline Rank Rate)` se update karein. Isse same sale par duplicate cumulative percentage pay nahi hota.

### 6.3 Worked example

Example assumptions (illustrative only): Plot value ₹20,00,000; brokerage received by company at 2% = ₹40,000; commissionable base = ₹40,000; top eligible rate = 18%. The 2% brokerage is only a sample, not a rate taken from the RSC document.

| Person / chain order | Rank rate | Earlier allocated rate | Differential rate | Amount |
| --- | --- | --- | --- | --- |
| Direct Seller | 5% | 0% | 5% | ₹2,000 |
| Upline 1 | 13% | 5% | 8% | ₹3,200 |
| Upline 2 | 13% | 13% | 0% | ₹0 |
| Upline 3 | 14% | 13% | 1% | ₹400 |
| Upline 4 | 15% | 14% | 1% | ₹400 |
| Upline 5 | 16% | 15% | 1% | ₹400 |
| Upline 6 | 17% | 16% | 1% | ₹400 |
| Upline 7 | 18% | 17% | 1% | ₹400 |
| **TOTAL** | **18%** | **-** | **18%** | **₹7,200** |

In this example, total payout = `₹40,000 × 18% = ₹7,200`. Company remaining brokerage before operating costs / other liabilities = `₹32,800`. If highest eligible rank is only 16%, total chain payout is `16% = ₹6,400`; unused 2% remains with company. It is not automatically paid to unrelated branches.

### 6.4 Engine steps / pseudocode

```text
INPUT: sale_id, seller_id, commissionable_brokerage, eligible_sale_date
1. Validate sale is eligible and brokerage is received/cleared.
2. Load seller and immutable sponsor/upline chain.
3. Resolve each member rank snapshot (0% if inactive / not eligible).
4. Set allocated_rate = 0.
5. For seller, then each upline nearest-to-farthest:
   a. current_rate = min(member_rank_rate, configured_max_rate)
   b. differential = max(0, current_rate - allocated_rate)
   c. amount = commissionable_brokerage * differential / 100
   d. Create ledger row only if amount > 0 (or retain zero row for audit).
   e. allocated_rate = max(allocated_rate, current_rate)
   f. Stop when allocated_rate >= configured_max_rate.
6. Verify total commission <= commissionable_brokerage * max_rate / 100.
7. Save immutable sale/rank/upline/commission snapshot and audit log.
8. Require Finance approval before payout.
```

### 6.5 Important guardrails

- Only seller and that seller's actual upline chain participate. Other branches get ₹0 for this transaction.
- No payout for recruitment, joining fee, sponsor creation, or downline count.
- Do not pay more than configured maximum (18% in V1) of the commissionable brokerage.
- If upline rank is equal/lower than already allocated rate, payout is zero.
- One sale must not create duplicate commission rows. Use unique idempotency key `sale_id + associate_id + income_type`.
- A sale must have one primary closing Associate in V1. Multi-associate split feature should be added only after a separate approved split policy.

---

## 7. Payout, Ledger, Tax and Reversal Rules

### 7.1 Associate income statement

| Field | What it means |
| --- | --- |
| Period | Payout cycle start/end or month. |
| Direct Income | Total direct commission for own sales. |
| Team Income | Total eligible upline differential from downline sales. |
| Back Forward | Approved previous-period amount carried into current statement. |
| Total Income | Direct + Team + approved Back Forward. |
| TDS | Tax withholding, only as applicable under current law and CA configuration. |
| Processing Charge | Optional; disabled by default until lawful basis, disclosure and agreement approved. |
| Loan Deduction | Only approved contractual deduction, with consent and documentation. |
| Payable Amount | Total Income minus approved deductions and adjustments. |
| Carry Forward | Unpaid balance carried to next period. |
| Paid Status / Payment Date | Pending, Approved, Paid, Failed, Reversed and payment date/reference. |
| Details / Remarks | Transaction-level drill-down and Admin/Finance notes. |

### 7.2 Recommended payout statuses

| Status | Meaning |
| --- | --- |
| `PENDING` | Sale not yet commission-eligible / missing condition. |
| `ELIGIBLE` | Sale conditions and brokerage receipt verified; calculation prepared. |
| `APPROVED` | Finance approved payout amount. |
| `PAYABLE` | Included in payout batch. |
| `PAID` | Bank/payment reference recorded. |
| `FAILED` | Payment failed; retry or investigate. |
| `ON_HOLD` | Dispute, KYC, legal, bank or refund hold. |
| `REVERSED` | Commission reversed through a separate adjustment entry. |

### 7.3 Tax / deductions

- Never hardcode a fixed TDS percentage from a screenshot. Finance/Admin must configure statutory deduction rules after CA review.
- Show gross commission, each deduction, net payable, deduction reason, tax period and reference.
- Do not apply a "Process Charge" by default. If company later uses one, require written legal/contract basis, pre-disclosure and owner approval.
- Loan/advance deductions must have recorded approval/consent and a traceable ledger entry.

### 7.4 Cancellation / refund

- If booking or sale is cancelled before commission eligibility, no commission is created.
- If sale is cancelled/refunded after commission approval or payment, create a reversal/adjustment ledger entry; never delete original records.
- For partial refund, apply the approved proportional reversal rule.
- The system must retain original sale, original commission, refund amount, reversal amount, approval and reason.
- If the associate has insufficient future payable balance, carry forward negative adjustment only according to signed agreement and legal review.

### 7.5 Payout cycle

Recommended: monthly payout batch, generated after period close. Finance reviews pending KYC, bank verification, sales eligibility, deduction setup and exceptions; Super Admin authorizes final release. Payout cycle day and minimum payout threshold are owner settings.

---

## 8. Genealogy, Rank Display and Reward Rules

### 8.1 Genealogy Tree

- Show Sponsor ID, member name, Associate ID, join date, active status, rank rate, Self Business, Group Business, direct team count and total team count.
- Expand/collapse tree; search by ID/name/mobile; filter by rank/status/project/date.
- Click member to open profile, direct downline list, sales summary and commission summary.
- Do not infer green/red text meaning from reference screenshots; define explicit statuses such as Active, Pending KYC, Suspended, Inactive.
- Tree sponsor relationship is separate from lead ownership and sale closer attribution.

### 8.2 Rank progression

Rank screen should show: current rank, next rank, current Group Business, required Group Business, current Self Business, required Self Business, progress bar, qualification period and pending verification. Rank changes require system calculation plus audit log; Admin can override only with reason and approval.

### 8.3 Rewards

Seed the reward names and values from the RSC reference table as configurable reward catalog. Do not auto-promise or auto-dispatch. Reward eligibility should require: rank target achieved, configured Self Business target achieved, sale verification, no unresolved refund/dispute, KYC and Finance/Admin approval.

Reward catalogue from source: Mobile Phone ₹5,000; Refrigerator ₹21,000; Scooty ₹41,000; i10 ₹2,00,000; XUV300 ₹4,00,000; Nexon ₹6,00,000; XUV700 ₹12,00,000; Fortuner ₹25,00,000; BMW ₹40,00,000; Defender ₹75,00,000. Values and descriptions must be editable by Admin and clearly marked as proposed until approved.

### 8.4 Reward claim statuses

| Status | Meaning |
| --- | --- |
| `LOCKED` | Target not achieved. |
| `ELIGIBLE` | Calculated target achieved; awaiting verification. |
| `APPROVED` | Approved by Admin/Finance. |
| `ORDERED` | Reward ordered / cash equivalent approved if policy allows. |
| `DELIVERED` | Delivery proof recorded. |
| `REJECTED / ON_HOLD` | Reason documented; appeal/support path available. |

---

## 9. Software Modules and Screen Requirements

### 9.1 Super Admin Dashboard

- Total projects, active plots, available/held/booked/sold plots.
- Total Associates, active/inactive, KYC pending, new registrations.
- Lead count, site visits, bookings, registry, sale cancellations.
- Total plot sales value, brokerage billed, brokerage received.
- Commission accrued, approved, paid, pending, reversed.
- Rank distribution, reward claims, payout exceptions and compliance alerts.

### 9.2 Associate Dashboard

- My Associate ID, sponsor/upline, rank and KYC/agreement status.
- My Self Business, Group Business, current rate and next rank requirement.
- My leads, site visits, bookings, sales and customers (role-limited privacy).
- Direct Income, Team Income, pending/approved/paid payout, statement download.
- My Genealogy Tree and downline member status.
- Reward progress, announcements, support ticket.

### 9.3 Projects & Plot Inventory

- Project name/code, promoter/owner, address/location, map pin, project documents and applicable RERA number/status.
- Plot number, size/unit, facing, price, premium/discount, availability and status.
- Price change history, hold expiry, booking details, customer and assigned associate.
- Prevent simultaneous booking of same plot; use transaction lock/unique constraints.
- Only Admin/Project Manager can mark plot sold, blocked or available after proper validation.

### 9.4 Leads / CRM / Booking

- Lead source, customer consent, name, mobile, email, city, budget, interested project/plot, preferred follow-up.
- Associate attribution and sponsor attribution are separate fields.
- Duplicate lead detection by normalized mobile/email; admin dispute resolution.
- Activity timeline, calls, WhatsApp follow-up notes, site visit appointment.
- Booking form includes plot, agreed price, discount approval, token, installment plan, receipt and terms.
- Customer identity and financial documents have restricted access.

### 9.5 Finance & Commission

- Brokerage invoice and received-payment reconciliation per sale.
- Commission calculation preview before approval, showing every member/rate/differential/base/amount.
- Manual adjustment only with reason, evidence and approver; no direct database edits.
- Payout batch, beneficiary bank verification, payment mode/reference, export to CSV/PDF.
- Period statement and transaction-level Details drill-down.
- Separate Direct Income and Team Income while ensuring same sale is not paid twice.

### 9.6 Reports

| Report | Filters / output |
| --- | --- |
| Sales Report | Date, project, plot, associate, customer, status, sale value, amount collected. |
| Self & Group Business | Associate, team, qualification period, sale status, verified business value. |
| Genealogy Report | Upline/downline, rank, status, member count, search. |
| Commission Detail | Sale, seller, upline, rate snapshot, differential, amount, eligibility/status. |
| Payout Report | Period, direct, team, deductions, net payable, paid date, reference. |
| Reward Report | Member, rank, target, eligibility, approval, delivery. |
| Audit / Compliance | Role actions, overrides, policy versions, KYC/RERA expiries, project docs. |

---

## 10. Core Data / Database Entities

> Antigravity should inspect existing technology first. These are business entities and relationships, not a mandatory database/ORM choice.

| Entity | Important fields / relationships |
| --- | --- |
| `CompanySettings` | company name, currency, timezone, commission cap, qualification period, sale eligibility rule, payout cycle, policy version. |
| `User` | login, role, status, password hash/auth provider, last login. |
| `Associate` | `associate_id`, `sponsor_id`, `referral_code`, KYC status, contract status, bank status, join date, active date. |
| `AssociateBusinessLedger` | `associate_id`, `sale_id`, `self_business_delta`, `group_business_delta`, period, reversal link. |
| `RankSlab` | rank code, group min/max, rate, self target, reward id/value, effective dates, enabled. |
| `Project` | project code, promoter, location, documents, RERA status/number, status. |
| `Plot` | `project_id`, plot number, area, unit, price, status, hold expiry. |
| `Customer / Lead` | customer info, consent, source, owner associate, lead status, duplicate resolution. |
| `SiteVisit` | `lead_id`, `project_id`, plot options, scheduled date, outcome, assigned staff. |
| `Booking / Sale` | `customer_id`, `plot_id`, `seller_associate_id`, sale value, payments, registry, status, eligible date. |
| `BrokerageReceipt` | `sale_id`, invoice, gross brokerage, tax component, external share, cleared received amount/date. |
| `CommissionLedger` | `sale_id`, `associate_id`, income type, rank snapshot, base, previous rate, diff rate, amount, status. |
| `PayoutBatch / PayoutLine` | period, associate, gross, deductions, net, bank reference, payment status/date. |
| `RewardClaim` | `associate_id`, reward slab, target snapshot, verification, approval, delivery proof. |
| `AuditLog` | actor, action, entity, before/after, reason, timestamp, IP/device as appropriate. |

---

## 11. Admin Settings, Security and Audit

### 11.1 Owner-configurable settings

- Company name/logo/contact and timezone.
- Business Slab data (Group Business min/max), commission rate, Self Business requirement and reward details.
- Qualification period: lifetime / financial year / calendar year / rolling 12 months. Must be selected before production.
- Self target mode: rank-upgrade gate / reward-only gate / both. Must be selected before production.
- Entry rank behavior: recommended 5% for active approved Associates; owner must approve.
- Commission base definition and max payout rate (18% default).
- Rank snapshot timing: pre-sale or post-sale qualification; recommended post-credit only after owner sign-off.
- Sale eligibility trigger: payment threshold, registry condition, brokerage receipt condition.
- Payout cycle and minimum payout threshold.
- Statutory deductions, optional fees and loan/advance deductions; do not hardcode.
- Refund/cancellation reversal method.
- Reward fulfilment rules and expiry.

### 11.2 Roles / permissions

| Role | Allowed actions |
| --- | --- |
| Super Admin | All settings, roles, overrides, policy versioning, final approvals. |
| Sales Admin | Leads, site visits, customer attribution, booking review; no payout release. |
| Project Manager | Projects/plots/inventory; no commission rule changes. |
| Finance Admin | Brokerage receipts, commission review, payout batch and payment record; cannot change sponsor tree. |
| Associate | Own profile, leads, site visits, own team tree, own income statement; no other member private KYC/bank data. |
| Auditor / Read-only | Read approved reports and audit trail; no edits. |

### 11.3 Security

- Role-based access control on every API and page.
- Secure password hashing or trusted auth provider; OTP for sensitive actions if selected.
- KYC, bank, PAN and customer documents private; masked by default and access logged.
- Money movement, rank override, sponsor changes and manual commission adjustment require reason and audit log.
- No delete of paid commission rows; use reversal/adjustment ledger.
- Daily database backup, restore test, environment secrets outside source code.
- Validate all server-side amounts; do not trust client-calculated commission.

---

## 12. Acceptance Criteria / Test Cases

| ID | Test | Expected result |
| --- | --- | --- |
| A01 | Associate registration | Create Associate with valid sponsor code; unique ID/referral code created; no joining income generated. |
| A02 | Invalid sponsor | Unknown/inactive sponsor rejected or sent for Admin review. |
| A03 | Genealogy safety | Self-sponsorship, circular hierarchy and duplicate sponsor relation blocked. |
| A04 | Lead duplicate | Same normalized customer mobile detected; Admin resolves attribution. |
| A05 | Plot double booking | Two users cannot book the same plot concurrently. |
| A06 | Ineligible sale | Lead/visit/booking only; commission remains pending/zero until eligibility conditions met. |
| A07 | Brokerage base | Commission calculated on cleared commissionable brokerage, not plot price. |
| A08 | Differential sample | ₹40,000 base; seller 5%, upline rates 13,13,14,15,16,17,18 => payouts ₹2,000, ₹3,200, ₹0, ₹400 x5; total ₹7,200. |
| A09 | Equal rank | Seller 13%, upline 13% => upline differential zero. |
| A10 | Lower upline rank | Seller allocated 13%, next upline 11% => zero; next 16% => 3% differential. |
| A11 | Max cap | Total commission never exceeds base × configured 18%. |
| A12 | No unrelated branch | Member outside actual sponsor/upline path gets no commission for that sale. |
| A13 | Duplicate calculation | Re-running same sale calculation does not create duplicate ledger rows. |
| A14 | Cancellation | Cancelled/refunded sale creates auditable reversal and adjusts business volume. |
| A15 | Payout statement | Direct, team, total, deductions, payable, carry forward, paid status and details reconcile. |
| A16 | Permissions | Associate cannot view another member's KYC, bank information or private payout. |
| A17 | Policy version | Changing rank slabs affects only future calculations unless an explicit, audited migration is approved. |

---

## 13. Implementation Phases (From Specification)

| Phase | Build scope | Deliverable / exit condition |
| --- | --- | --- |
| Phase 0 - Discovery | Inspect current workspace, choose separate Real Estate project/repo, confirm stack, database, hosting and owner policy decisions. | Architecture plan + data model; no existing `cab_booking_app` files overwritten. |
| Phase 1 - Core Admin | Auth, roles, company settings, Associate CRUD/KYC, sponsor tree, projects, plots. | Admin can create Associates, Projects, Plots and view genealogy. |
| Phase 2 - CRM & Booking | Leads, duplicate checks, site visits, plot hold, booking, instalments, registry and brokerage receipts. | End-to-end test sale recorded and verified. |
| Phase 3 - Rank & Commission | Business ledger, rank engine, differential commission, immutable ledger and tests. | All commission test cases pass; owner-approved settings configured. |
| Phase 4 - Finance & Reports | Payout batches, deductions, statements, export, reversal and audit. | Sample payout reconciles to ledger. |
| Phase 5 - Associate Portal | Mobile responsive dashboard, team tree, leads, sales, income statement and rewards. | Associate sees only authorized own/team data. |
| Phase 6 - UAT & Launch | Security checks, RERA/legal review, CA review, backup/restore, user training. | Written approvals and UAT sign-off before live payouts. |

---

## 14. Decisions Required Before Live Commission

| Decision | Owner must confirm |
| --- | --- |
| Qualification period | Lifetime / FY / calendar year / rolling 12 months. Not in source PDF. |
| Group Business definition | Recommended: sum of all descendant sale values, excluding the Associate's own sales. |
| Self Business target mode | Rank gate / reward gate / both. Not sufficiently explained by source. |
| Entry 5% rule | Recommended: active KYC-approved Associate starts at 5%; no joining payout. Owner approval required. |
| Commissionable brokerage | Confirm taxes, external broker split and when brokerage is treated as cleared. |
| Sale eligibility | Decide full payment, registry and brokerage receipt conditions. |
| Rank snapshot date | Pre-sale or after sale is credited; recommended post-credit snapshot. |
| Payout cycle | Monthly / manual / other; minimum payout if any. |
| Deductions | TDS as law requires; processing charge disabled by default; loan recovery only with lawful written consent. |
| 19%/20% ranks | Not in RSC PDF; do not enable until signed source policy confirms. |
| Reward rules | Time limit, self target, reward delivery/tax, cash alternative (if any), expiry. |
| Legal entity & agency role | Company/promoter/agent contracts, RERA registration applicability and direct-selling law applicability to be reviewed. |

---

## 15. Legal and compliance guardrails

This document is a business/software draft, not legal or tax advice. Before launch, obtain Indian real-estate/RERA, direct-selling, consumer-protection and tax review for the company's exact structure, project type and compensation method.

- **RERA Act, 2016:** Section 9 addresses registration of real-estate agents facilitating sale/purchase in qualifying registered projects; Section 10 lists functions/obligations including not facilitating sale in unregistered projects. Check the current Bihar RERA rules and project status for each project.
- **Consumer Protection (Direct Selling) Rules, 2021 and the 2023 amendment** should be reviewed if the company structure is a direct-selling/network-of-sellers model. The 2023 amendment defines a network of sellers for selling goods/services for consideration solely from such sale. The 2021 rules prohibit pyramid schemes and money-circulation schemes disguised as direct selling. Applicability to the particular real-estate brokerage structure requires legal counsel.
- No income promise, guaranteed returns, appreciation promise or guaranteed sales statement in associate marketing. Use approved brochures and project disclosures only.
- Maintain written Associate Agreement, commission policy, consumer complaint/grievance process, privacy policy, data retention policy, refund/cancellation policy and project document register.

### Official reference links

1. Consumer Protection (Direct Selling) Rules, 2021 - Ministry / Government-hosted PDF:  
   https://thc.nic.in/Central%20Governmental%20Rules/Consumer%20Protection%20%28Direct%20selling%29%20Rules%2C%202021.pdf
2. Consumer Protection (Direct Selling) Amendment Rules, 2023 - Department of Consumer Affairs:  
   https://consumeraffairs.gov.in/public/upload/admin/cmsfiles/whatsnews/The_Consumer_Protection_Direct_Selling_Amendment_Rules%2C_2023_whatsnews.pdf
3. Real Estate (Regulation and Development) Act, 2016 - India Code; see Sections 9 and 10:  
   https://upload.indiacode.nic.in/showfile?actid=AC_CEN_17_19_00033_201616_1517807328405&filename=a2016-16.pdf&type=actfile

---

## 16. Master Prompt for Antigravity Agent

> **How to use:** Open a NEW folder/workspace for the Real Estate system. Do not give this prompt inside the existing `cab_booking_app` project unless the owner intentionally wants a separate repository and has backed up the existing app.

You are the senior product engineer and full-stack architect for a Real Estate Associate Sales Network Management System. Read the attached document 'Real Estate Business System Specification' completely before coding. This is a NEW Real Estate project, not the existing Cab Booking app. Do not overwrite, rename, delete or mix files from `cab_booking_app`.

FIRST RESPONSE: inspect the current workspace and report its framework, folder structure, package/dependency versions, existing backend/database (if any), and whether it is suitable for this Real Estate system. Propose an architecture, database schema, API/module plan and implementation phases. Do not start destructive changes. Ask for owner approval only for the policy decisions marked OWNER CONFIGURATION; otherwise proceed with safe defaults in a separate branch/new project.

BUSINESS NON-NEGOTIABLES: commission is paid only on verified real plot sales and brokerage actually received by the company. Never pay for joining, recruitment, sponsor creation, downline count or joining fees. The V1 commission cap is 18% of commissionable brokerage. Use only the actual seller and their sponsor/upline chain; no unrelated branch payouts. The RSC reference sheet lists 5%, 7%, 9%, 11%, 13%, 14%, 15%, 16%, 17%, 18% and the associated business/self thresholds and rewards. Genealogy screenshots show 19%/20%, but those are not in the supplied PDF; do not activate rates above 18%.

COMMISSION ENGINE: direct seller receives their approved rank rate × commissionable brokerage. Traverse seller's uplines nearest-to-farthest. For each upline, `differential rate = max(0, current upline rate − maximum rate already allocated below for this sale)`. `Payout = brokerage base × differential rate / 100`. Update allocated rate to `max(previous allocated rate, current upline rate)`. Stop at 18%. Use immutable rank snapshots and idempotent commission ledger entries. For the reference example, base ₹40,000 and rates seller 5%, then uplines 13%, 13%, 14%, 15%, 16%, 17%, 18% should pay ₹2,000, ₹3,200, ₹0, ₹400, ₹400, ₹400, ₹400, ₹400; total ₹7,200. Add automated tests.

SALES WORKFLOW: lead → duplicate/ownership check → site visit → plot hold → booking → payment tracking → agreement/registry verification → company brokerage receipt → commission eligibility → calculation → finance approval → payout. Do not pay commission on lead or booking alone. Use configurable sale eligibility conditions. Maintain reversals for cancellation/partial refund; never delete financial records.

CORE MODULES: role-based login; Super Admin; Sales Admin; Finance; Project Manager; Associate portal; Associate/KYC/agreement; sponsor genealogy; projects; plots; CRM leads; site visits; booking/payment/registry; brokerage receipts; self/group business ledger; configurable rank slabs; differential commission; payout batch/statement; reward catalogue/claims; reports; audit log; notification/support.

CONFIGURATION REQUIRED BEFORE LIVE PAYOUT: qualification period; Group Business definition and period; Self Business target mode; entry 5% rule; commissionable brokerage definition; sale eligibility milestone; rank snapshot date; payout cycle; statutory deductions; reward eligibility; and whether any rate above 18% is ever authorized. Until a required setting is approved, mark live payout as disabled / `NEEDS_CONFIGURATION`. Do not guess.

DEVELOPMENT APPROACH: implement incrementally. Start with data model/migrations and authentication/roles; then Associates/Genealogy; then projects/plots/CRM/booking; then business volume and rank engine; then commission ledger and unit tests; then finance payout; then reports/rewards; then responsive associate UI. Keep business logic server-side. Validate permissions server-side. Use transactions/locking to prevent double-booking and duplicate payouts. Store audit trail for all changes to sponsor tree, rank rates, sale, commission and payout.

Before implementing each phase, summarize files to be changed and risks. Do not hardcode money rates or deduction percentages; store configurable effective-dated policy records. Provide seed data from the supplied slab table but mark it DRAFT until owner approval. Do not claim RERA/legal compliance; add configurable compliance fields and require legal review. At each phase run tests, static analysis and a build, then report exact result and next steps.
