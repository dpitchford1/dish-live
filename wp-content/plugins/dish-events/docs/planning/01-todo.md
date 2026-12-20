# Recipes Planning & Implementation History

Historical implementation planning for the Dish Recipes plugin. The initial build described below is established; use new planning documents for future recipe work.

---

# Todo

Running task list. Active mini-projects live here as self-contained implementation plans.

Format: `[ ]` not started · `[x]` done · `[-]` deferred/blocked

---

## Mini-Project 01 — QR Code Check-in System

**Status:** Not started  
**Priority:** Medium  
**Estimated effort:** ~5–6 hours across plugin + theme

---

### Overview

Attendees receive a confirmation email after booking. That email optionally includes a QR code (the `show_qr_on_booking` setting already exists and is enabled by default, but the output side was never built). The goal is to make that QR code functional for in-person check-in at the studio door.

**The flow:**
1. Customer books a class → receives confirmation email with QR code image
2. Day of class: customer arrives, shows phone/printout to the owner
3. Owner opens phone camera, scans the QR → browser opens a private check-in page
4. Check-in page shows: customer name, class, ticket quantity, and current status
5. Owner taps **"Mark as Arrived"** → booking is flagged as checked in
6. Page updates to show a confirmed state — no double-check-in possible

---

### What Already Exists (Do Not Rebuild)

| Piece | Location | Notes |
|---|---|---|
| `dish_booking_key` token | `BookingRepository::ensure_booking_key()` | 12-char hex, lazily generated, stored as post meta. Already used for the confirmation page `?key=` param. **Reuse this — no new token needed.** |
| `BookingRepository::verify_booking_key()` | `includes/Data/class-booking-repository.php` | Constant-time `hash_equals()` comparison. Already battle-tested. |
| `show_qr_on_booking` setting | `includes/Admin/class-settings.php` line 910 | Toggle exists, defaults to `true`. |
| `dish_show_qr` per-instance override | `dish_class` post meta | Allows per-class QR suppression. |
| Confirmation page template | `templates/booking/confirmation.php` | Fully built. QR image output just needs to be added here. |
| Email token system | `NotificationService` + `EmailTemplate` | `{{booking_details_url}}` already available. A `{{qr_code_image}}` token needs adding. |
| Plugin bootstrap | `includes/Core/class-plugin.php` `wire_hooks()` | New `CheckinController` gets wired here. |
| PSR-4 autoloader | `dish-events.php` | New classes are picked up automatically — no registration needed. |

---

### New Pieces to Build

#### 1. `CheckinController` — `includes/Frontend/class-checkin-controller.php`

Handles the `/checkin/` URL, renders the check-in page, and processes the check-in POST.

**Responsibilities:**
- Register rewrite rule: `^checkin/?$` → `index.php?dish_checkin=1`
- Register query var: `dish_checkin`
- Hook into `template_redirect`: detect `dish_checkin=1`, verify the request, render the template
- Handle the POST: verify nonce, verify booking key, call `BookingRepository::mark_checked_in()`, redirect back with status

**Security:**
- Page requires `current_user_can('edit_posts')` — unauthenticated visitors with the QR URL see a login redirect, not booking data
- POST is nonce-protected (`dish_checkin_nonce`)
- Booking key verified via `BookingRepository::verify_booking_key()` before any data is shown or written

**Wire into `Plugin::wire_hooks()`:**
```php
$checkin = new Frontend\CheckinController();
$loader->add_action( 'init',              $checkin, 'register_rewrite' );
$loader->add_action( 'template_redirect', $checkin, 'handle_request' );
```

Flush rewrite rules on plugin activation — `Activator::activate()` already calls `flush_rewrite_rules()`, so this is covered automatically.

---

#### 2. `BookingRepository` — two new static methods

Add to `includes/Data/class-booking-repository.php`:

```php
// Mark a booking as checked in. Idempotent — safe to call twice.
public static function mark_checked_in( int $booking_id ): void {
    update_post_meta( $booking_id, 'dish_checked_in', true );
    update_post_meta( $booking_id, 'dish_checked_in_at', time() );
}

// Returns true if the booking has been checked in.
public static function is_checked_in( int $booking_id ): bool {
    return (bool) get_post_meta( $booking_id, 'dish_checked_in', true );
}
```

New meta keys to document in `02-data-model.md`:

| Key | Type | Description |
|---|---|---|
| `dish_checked_in` | `bool` | `true` once the attendee has been checked in at the door |
| `dish_checked_in_at` | `int` | UTC timestamp of when check-in occurred |

---

#### 3. Check-in template — `templates/checkin/checkin.php`

Theme-overridable at `{theme}/dish-events/checkin/checkin.php`.

**UI states:**

**State A — Valid booking, not yet checked in:**
```
[ Dish logo / header ]

CHECK IN
━━━━━━━━━━━━━━━━━━━━━━
👤 Jane Smith
🎟  2 tickets
🍳  German Beer Garden
📅  Saturday 18 April, 7:00pm – 9:30pm

[ ✓ Mark as Arrived ]   ← large, tappable button
```

**State B — Already checked in:**
```
✓ ALREADY CHECKED IN
━━━━━━━━━━━━━━━━━━━━━━
Jane Smith checked in at 6:48pm.

[ ← Back ]
```

**State C — Not logged in:**
```
Redirect to wp-login.php?redirect_to={current_url}
```

**State D — Invalid/expired key:**
```
[ Generic error — "This check-in link is not valid." ]
No booking data exposed.
```

The template should use `get_header()` / `get_footer()` so it sits inside the normal site chrome, making it easy to use on a phone.

---

#### 4. QR image — confirmation page + email

**The QR URL shape:**
```
https://[site]/checkin/?booking_id=123&key=abc123def456
```

**QR image generation — Google Charts API (no library, no external dependency at runtime):**
```php
$checkin_url = add_query_arg( [
    'booking_id' => $booking_id,
    'key'        => BookingRepository::ensure_booking_key( $booking_id ),
], home_url( '/checkin/' ) );

$qr_img_url = 'https://chart.googleapis.com/chart?' . http_build_query( [
    'chs' => '200x200',
    'cht' => 'qr',
    'chl' => $checkin_url,
    'choe' => 'UTF-8',
] );
```

This is a simple `<img>` tag pointing at Google's chart API. No PHP library, no server-side image generation, no caching needed. The QR image is rendered on page load.

**Where to output it:**

1. **Confirmation page** (`templates/booking/confirmation.php`) — add a `dish-confirmation__qr` block inside `.dish-confirmation__card`, gated on:
   ```php
   $show_qr = (bool) Settings::get( 'show_qr_on_booking', true );
   $per_class_override = get_post_meta( $class_id, 'dish_show_qr', true );
   if ( '' !== $per_class_override ) {
       $show_qr = (bool) $per_class_override;
   }
   ```

2. **Confirmation email** — add a `{{qr_code_image}}` token to `EmailTemplate`. Resolves to an `<img>` tag in HTML emails. Add to the token map in `NotificationService::dispatch()` or `EmailTemplate::render()`.

---

#### 5. Admin booking list column — `class-booking-columns.php`

Add a **Checked In** column to the `dish_booking` list table.

- Header: `Checked In`
- Value: `✓ [timestamp]` in green if checked in, `—` if not
- Sortable: yes — meta query on `dish_checked_in`

This gives the owner a quick attendance overview before and after each class.

---

### Implementation Order

Build in this sequence to minimise rework:

```
1. BookingRepository::mark_checked_in() + is_checked_in()
   → Small, no dependencies, self-contained. Done in ~15 min.

2. CheckinController — rewrite + template_redirect + POST handler
   → Core of the feature. Can be tested independently with a direct URL.

3. Check-in template
   → Build against the controller. Test all 4 states.

4. QR image on confirmation page
   → Adds the entry point. Test by completing a booking in a browser.

5. QR image in confirmation email
   → Requires email token system work. Test via the "Resend" button in admin if one exists, or trigger a test booking.

6. Admin booking column
   → Low-risk cosmetic addition. Build last.
```

---

### Gotchas and Edge Cases

| Scenario | Handling |
|---|---|
| Owner loses internet signal at the door | The QR image in the email was already loaded when the email was opened. The check-in page itself requires internet — no offline mode. Accept this limitation. |
| Customer forwards the email to someone else | The check-in page requires `edit_posts` — only the owner can action it. No risk. |
| Booking cancelled after QR issued | `CheckinController` should check the booking's post status. If `dish_cancelled`, show "This booking has been cancelled." instead of the check-in UI. |
| Booking checked in twice (owner scans twice) | `mark_checked_in()` is idempotent. State B ("Already checked in") displays immediately on second scan. |
| `dish_booking_key` not yet generated | `ensure_booking_key()` lazily generates it on first call. The QR URL builder should always call `ensure_booking_key()`, not `get_post_meta()` directly. |
| Per-class QR disabled (`dish_show_qr = false`) | Skip QR output on confirmation page and in email. Check-in URL is still valid — it just won't be in the email. The owner could still use a manually-created URL. |
| Google Charts API unavailable | `<img>` tag will show a broken image. Not a blocking failure — the booking confirmation still works. Could fall back to a text URL as a last resort. |
| Check-in page indexed by search engines | Add `X-Robots-Tag: noindex` header in `CheckinController::handle_request()`. |
| Rewrite rule not flushed after deploy | Already handled — `Activator::activate()` calls `flush_rewrite_rules()`. For local dev, save Permalinks once if the `/checkin/` URL returns 404. |
| `home_url('/checkin/')` vs permalink | The rewrite approach means the URL is always `/checkin/` regardless of permalink structure. This is intentional — short, scannable, predictable. |

---

### Testing Checklist

Before marking complete:

**Check-in page:**
- [ ] `/checkin/` returns 404 when not logged in → redirects to login
- [ ] `/checkin/?booking_id=X&key=WRONG` shows error state, no booking data visible
- [ ] `/checkin/?booking_id=X&key=CORRECT` shows full booking details
- [ ] "Mark as Arrived" button POSTs correctly, sets `dish_checked_in = true`
- [ ] Scanning the same QR a second time shows "Already checked in" with timestamp
- [ ] Cancelled booking shows cancelled state, not the check-in UI
- [ ] Page is not indexed (`noindex` header present)

**QR image:**
- [ ] QR image renders on confirmation page when `show_qr_on_booking` is `true`
- [ ] QR image absent when `show_qr_on_booking` is `false`
- [ ] Per-class override (`dish_show_qr`) correctly overrides the global setting
- [ ] QR image present in confirmation email HTML
- [ ] Scanning QR from printed email leads to correct check-in page

**Admin column:**
- [ ] "Checked In" column appears on `dish_booking` list table
- [ ] Timestamp shown for checked-in bookings
- [ ] Column sortable

**Regression:**
- [ ] Confirmation page (`?booking_id=X&key=Y`) still works correctly
- [ ] No new JS loaded on frontend pages
- [ ] No change to booking creation, payment, or cancellation flows

---

### Files Touched / Created

| File | Change |
|---|---|
| `includes/Frontend/class-checkin-controller.php` | **New** |
| `templates/checkin/checkin.php` | **New** |
| `includes/Data/class-booking-repository.php` | Add `mark_checked_in()`, `is_checked_in()` |
| `includes/Core/class-plugin.php` | Wire `CheckinController` in `wire_hooks()` |
| `includes/Core/class-activator.php` | No change — already flushes rewrite rules |
| `templates/booking/confirmation.php` | Add QR image block |
| `includes/Notifications/class-notification-service.php` | Add `{{qr_code_image}}` token |
| `includes/Admin/class-booking-columns.php` | Add Checked In column |
| `docs/developer/02-data-model.md` | Document new meta keys |

---

### Out of Scope (Do Not Build)

- Offline / PWA check-in — out of scope for this build
- Bulk check-in from the admin list table — nice to have, not needed for launch
- Customer self-check-in — security model requires admin login; this is intentional
- Native QR scanning in the browser (no getUserMedia) — rely on phone's native camera app
- Waitlist integration — separate feature, not part of this ticket

---

## Mini-Project 02 — Historical Booking Data Import

**Status:** Discovery — too many unknowns to plan implementation yet  
**Priority:** High (must be done at cutover time)  
**Estimated effort:** Unknown — could be 1 day, could be a week. Depends entirely on discovery answers below.

---

### Overview

The business currently runs on a third-party events management platform. When they cut over to this system, all future bookings will be created here — but years of historical booking data (customer records, class attendance, revenue) will remain locked in the old system unless explicitly imported.

This is a one-time migration job, not an ongoing sync. It needs to happen once, cleanly, and be verifiable before going live.

**Why it matters:**
- Tax and accounting records require historical booking data
- Reporting (revenue by period, popular classes, repeat customers) will be meaningless without history
- Customers may query past bookings — "did I do this class before?"
- Staff institutional knowledge lives in that data

---

### Discovery Questions

These must be answered before any implementation plan can be written. Get answers from the client before touching code.

**About the source data:**

- [ ] What platform is currently in use? (Name, version)
- [ ] Does it have a data export feature? What formats does it export — CSV, JSON, XML?
- [ ] Is there API access to the old system, or is export-only the only option?
- [ ] What is the rough volume? Hundreds of bookings? Thousands? Tens of thousands?
- [ ] How far back does the data go? 1 year? 3 years? More?
- [ ] Are historical customer accounts stored, or just booking records with name/email?
- [ ] Are class/event definitions stored (equivalent to our `dish_class_template`), or just flat booking rows?
- [ ] Is payment data stored? Is it needed for import, or just for reference?
- [ ] Are cancelled/refunded bookings in the export, or only completed ones?
- [ ] Are there any custom fields or data points in the old system that have no equivalent here?

**About the mapping:**

- [ ] Can a sample export be obtained (even 10–20 rows) before committing to build?
- [ ] Do class names in the old system match template titles in the new system, or will manual mapping be needed?
- [ ] Are chef assignments stored per booking, or per class definition?
- [ ] What does a customer record look like — name + email only, or more (phone, address)?
- [ ] Are there duplicate customer records (same person, multiple bookings) that need deduplication?

**About the business requirements:**

- [ ] Is a full import required, or would a reporting-only export (e.g. spreadsheet kept offline) satisfy the historical record need?
- [ ] Does historical data need to appear on the customer-facing profile page, or is it admin/reporting only?
- [ ] What is the cutover timeline — is there a hard deadline?
- [ ] Will the old system remain accessible (read-only) after cutover, or does it go dark?
- [ ] Who will run the import — a developer, or should it be a UI tool the owner can run themselves?

---

### What We'd Need to Build

This section is provisional — it will change once discovery answers arrive. Think of it as a framework, not a spec.

#### A. Data mapping layer

A configuration file (PHP array or JSON) that maps old-system field names to our meta keys:

```
old: "customer_firstname" + "customer_lastname"  →  new: dish_customer_name
old: "event_id"                                   →  new: dish_class_id (requires lookup)
old: "booking_date"                               →  new: post_date on dish_booking
old: "tickets"                                    →  new: dish_ticket_qty
old: "total_paid"                                 →  new: dish_ticket_total_cents (×100)
```

This map is the most labour-intensive part and cannot be written until we have a real export to examine.

#### B. Import processor

A PHP class (`includes/Admin/class-import-manager.php`) that:
- Accepts a parsed data array (from CSV/JSON reader)
- Creates `dish_booking` posts with status `dish_completed` (historical = already done)
- Sets `post_date` to the original booking date (not import date)
- Looks up or creates the matching `dish_class` and `dish_class_template` if they don't exist
- Creates WP user accounts for customers if `allow_account_creation` is on and no matching email exists
- Skips duplicates (idempotent — safe to run twice)
- Logs every created/skipped/failed record

#### C. Admin UI (optional — depends on who runs it)

If the owner needs to run it themselves, a simple admin page under the plugin:
- File upload field (CSV/JSON)
- Dry-run mode: shows what would be created without writing anything
- Run button: processes and shows a results summary (X created, Y skipped, Z failed)
- Downloadable error log

If a developer is running it, a WP-CLI command is cleaner:
```
wp dish import-bookings --file=bookings.csv --dry-run
wp dish import-bookings --file=bookings.csv
```

#### D. Verification step

After import, a verification report that shows:
- Total records in source file
- Total imported
- Total skipped (duplicates)
- Total failed (with reasons)
- Sample of imported records to manually spot-check

This is non-negotiable — you need confidence the import ran correctly before decommissioning the old system.

---

### Known Risks

| Risk | Likelihood | Impact | Mitigation |
|---|---|---|---|
| Old system export is messy / inconsistent | High | High | Request sample export early. Budget extra time for data cleaning. |
| Class names don't match — no automatic mapping possible | High | Medium | Manual mapping config file. Owner provides a lookup table. |
| Duplicate customer records across years | Medium | Low | Dedup on email address. Flag ambiguous cases in the error log. |
| Import runs on live site and corrupts data | Medium | Critical | Always dry-run first. Run on staging, verify, then production. |
| Old system goes dark before export is taken | Low | Critical | Get the export **before** cancelling the old subscription. |
| Volume is unexpectedly large (10k+ records) | Low | Medium | Batch processing with progress indicator. WP-CLI preferred for large sets. |
| Historical class definitions don't map to templates | Medium | High | May need to create placeholder templates for historical classes. |

---

### Implementation Order (provisional)

Do not start building until discovery is complete and a sample export has been reviewed.

```
1. Discovery complete — all questions answered, sample export reviewed
2. Write data mapping config for the specific export format
3. Build ImportManager — dry-run mode first, write mode second
4. Test on staging with real export data
5. Build admin UI or WP-CLI command (decide based on who runs it)
6. Verify results, spot-check records
7. Run on production, verify again
8. Keep source export file archived indefinitely
```

---

### Out of Scope

- Ongoing sync with the old system — this is one-way, one-time
- Migrating media assets (event images etc.) from the old system
- Rebuilding the old system's reporting inside this plugin
- Importing cancelled or refunded bookings (TBC — discuss with client)

---

## Mini-Project 03 — Gift Card System (`dish-giftcards`)

**Status:** Discovery — owner answers required before implementation can be scoped  
**Priority:** High (revenue-impacting; legacy cards are actively in use)  
**Estimated effort:** Unknown — likely the largest single feature on the roadmap. Could be 2–4 weeks depending on legacy data complexity and whether online sales are in scope.

---

### Overview

Dish has been selling gift cards for years across multiple systems — old paper/plastic cards, plus 2–3 different e-card providers. The goal is to consolidate all of this into a single, authoritative system and allow gift card redemption at checkout. Selling new cards online is also in scope but is secondary.

This is a **separate plugin** (`dish-giftcards`), not a feature added to `dish-events`. It integrates with `dish-events` at a defined hook point (`dish_payment_gateways` filter), keeping the core booking plugin clean and allowing gift card logic to be built, shipped, and maintained independently.

---

### Architecture Decision: Separate Plugin, Not Built-in

Gift cards are **not** being added to `dish-events` core. Reasons:

- Gift card logic is complex enough to warrant its own bootstrap, DB table, admin UI, and lifecycle
- Not every install of `dish-events` needs gift cards — keeping it separate keeps core lean
- The `GatewayInterface` already exists in `dish-events` for exactly this pattern — external payment methods register themselves via filter
- It can be activated/deactivated independently without touching the booking system

**Integration point:**
```php
// dish-giftcards registers itself as a payment method:
add_filter( 'dish_payment_gateways', function( array $gateways ): array {
    $gateways['gift_card'] = new GiftCardGateway();
    return $gateways;
} );
```

---

### Architecture Decision: Custom DB Table, Not Post Meta

Gift cards need their own table — **not** a custom post type, not post meta. Reasons:

- Cards need fast lookup by card number — a direct indexed query, not a `WP_Query` with meta joins
- Balance updates are high-frequency write operations — post meta locking under concurrent load is a risk
- Cards have a clear relational structure (number, balance, holder, transactions) that fits a table better than key/value meta
- The transaction/redemption log is naturally a second table with a FK — impossible to model cleanly in post meta

**Provisional schema:**

```sql
CREATE TABLE {prefix}dish_gift_cards (
  id                  bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  card_number         varchar(64)  NOT NULL,
  original_value_cents int(11)     NOT NULL DEFAULT 0,
  balance_cents       int(11)      NOT NULL DEFAULT 0,
  holder_name         varchar(255) DEFAULT NULL,
  holder_email        varchar(255) DEFAULT NULL,
  holder_phone        varchar(50)  DEFAULT NULL,
  source              varchar(64)  NOT NULL DEFAULT 'manual',  -- 'manual','import','online_sale','in_studio'
  expires_at          datetime     DEFAULT NULL,
  status              varchar(20)  NOT NULL DEFAULT 'active',  -- 'active','redeemed','expired','void'
  created_at          datetime     NOT NULL,
  updated_at          datetime     NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY card_number (card_number)
);

CREATE TABLE {prefix}dish_gift_card_transactions (
  id              bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  card_id         bigint(20) UNSIGNED NOT NULL,
  booking_id      bigint(20) UNSIGNED DEFAULT NULL,  -- NULL for purchases/imports
  type            varchar(20) NOT NULL,               -- 'credit','debit','void'
  amount_cents    int(11) NOT NULL,
  balance_after_cents int(11) NOT NULL,
  note            varchar(255) DEFAULT NULL,
  created_at      datetime NOT NULL,
  PRIMARY KEY (id),
  KEY card_id (card_id),
  KEY booking_id (booking_id)
);
```

The transaction log is essential — it makes balance reconstruction auditable and provides a clear paper trail if a customer disputes a balance.

---

### Three Layers

This project has three distinct layers. They can be built in sequence and each is independently shippable.

---

#### Layer 1 — Legacy Card Import

Dish has cards scattered across multiple legacy systems. Before checkout redemption can work, all valid cards need to be in `dish_gift_cards`.

**What to build:**
- CSV/spreadsheet import tool (admin UI upload or WP-CLI)
- Field mapping config: old column names → `dish_gift_cards` columns
- Deduplication: if the same card number appears in two legacy systems, flag for manual review rather than silently overwriting
- Normalisation: different balance formats ("$100", "100.00", "10000" cents) handled consistently
- Dry-run mode: preview what would be created/updated/skipped without writing
- Import log: downloadable CSV of results

**Discovery questions for Layer 1:**

> ✅ = answered · ❓ = still open

- ✅ **Paper/legacy cards** — managed in an old Excel spreadsheet. Known card numbers, known fixed values, possibly a name and/or email per card. **No partial balances** — these are small-value fixed cards, import is straightforward once the sheet is shared.
- ✅ **Partial balances on legacy cards** — not a concern. Cards are fixed-value and older; no partial redemption records exist.
- ✅ **Partial balances on 3rd-party cards** — assumed low risk. Classes are expensive; a single gift card rarely covers more than one class, leaving little residual balance. Assumption is logical but unconfirmed.
- ❓ **How many distinct systems hold card records?** Known: (1) legacy Excel sheet, (2) current 3rd-party platform. Are there any others?
- ❓ **3rd-party export** — can we get a full card export from the current platform before cutover? This is the critical unknown. Without it we can't audit outstanding balances.
- ❓ **3rd-party export format** — if an export is available, what does it look like? CSV columns, balance format, card number format?
- ❓ **Rough volume of 3rd-party cards** — order of magnitude: tens? Hundreds?
- ❓ **Expiry** — do any legacy or 3rd-party cards carry an expiry date? If so, are expired cards still being honoured as goodwill?
- ❓ **Single point of contact** — is there one person at Dish who can pull together the Excel sheet and liaise with the 3rd-party platform for the export?

**Immediate action:** Request the Excel sheet and a 3rd-party card export as early as possible — ideally well before cutover. Do not wait until migration day.

---

#### Layer 2 — Checkout Redemption

At checkout, the customer can apply a gift card code to offset (partially or fully) the booking cost.

**What to build:**
- Checkout field: "Do you have a gift card?" code entry + "Apply" button
- Real-time validation: check card exists, is active, not expired, and show current balance
- Payment split logic: if card balance ≥ total → full payment via gift card, no PayPal; if card balance < total → gift card covers its balance, remainder routes to PayPal
- On booking confirmation: debit the card balance, write a transaction record, store `dish_gift_card_number` and `dish_gift_card_amount_cents` on the booking post meta
- If booking is later cancelled/refunded: **restore** the card balance (write a credit transaction)

**Discovery questions for Layer 2:**
- [ ] **Partial payment:** if card balance is $80 and class is $120, does the customer pay the $40 difference via PayPal — or must the card cover the full amount?
- [ ] **Multiple cards:** can a customer apply two gift cards to one booking?
- [ ] **Expiry:** do cards expire? If so, what is the standard expiry period? (e.g. 3 years from purchase)
- [ ] **Running balance or single-use:** can a $150 card be used for an $80 class and retain the $70 for a future booking?
- [ ] **Redemption validation:** card number only, or card number + PIN / email match?
- [ ] **Refund policy:** if a booking paid with a gift card is cancelled, does the balance return to the card, or is it lost? What about partial refunds?
- [ ] **In-studio redemption:** are cards also redeemed in person (not via the website)? If so, how is the balance decremented in that case — manual admin edit?

---

#### Layer 3 — Online Card Sales

Customers can purchase gift cards through the website, which are then emailed to the recipient.

**This layer is optional** — the system is fully functional without it. Legacy cards can be imported and redeemed without ever selling a new card online. Confirm with the client before building.

**What to build:**
- `[dish_buy_giftcard]` shortcode — purchase form with denomination picker
- PayPal checkout for card purchase (separate flow from booking checkout)
- On successful payment: generate a unique card number, write to `dish_gift_cards`, send delivery email
- Email: card number, original value, expiry (if applicable), redemption instructions, branded template
- Buyer receives a receipt; recipient receives the card (may be the same person)

**Discovery questions for Layer 3:**
- [ ] Will new cards be **sold online**, or is this system purely for redeeming cards issued elsewhere?
- [ ] If sold online: **fixed denominations** (e.g. $50, $100, $150) or open amount?
- [ ] If sold online: is the card **emailed to the recipient** (e-card), or does the buyer receive it to gift physically?
- [ ] If sold online: same PayPal integration as booking, or a different gateway?
- [ ] Should the buyer be able to **personalise** the e-card (recipient name, personal message)?
- [ ] Do online-purchased cards carry an **expiry date**?
- [ ] Should the gift card purchase page be accessible to **non-logged-in users**, or only to registered customers?

---

### Provisional File Structure

```
dish-giftcards/
├── dish-giftcards.php              ← Plugin entry: constants, autoloader, bootstrap
├── includes/
│   ├── class-gift-card-manager.php     ← Core: validate(), redeem(), restore(), get_balance(), create()
│   ├── class-gift-card-gateway.php     ← Implements dish-events GatewayInterface — checkout integration
│   ├── class-gift-card-import.php      ← CSV import, field mapping, deduplication, dry-run
│   ├── class-gift-card-purchase.php    ← Online sales: PayPal flow, card generation, email dispatch
│   └── class-gift-card-admin.php       ← Admin list table, add/edit screen, import UI, transaction log view
├── templates/
│   ├── checkout-field.php              ← Gift card input partial injected into dish-events checkout
│   └── email-delivery.php              ← E-card email template
└── docs/
    └── gift-cards.md                   ← Usage and developer reference
```

---

### Implementation Order (provisional — do not start until discovery complete)

```
1. Discovery complete — all Layer 1 and Layer 2 questions answered, sample card data reviewed
2. Plugin scaffold — entry file, autoloader, DB table creation on activation
3. GiftCardManager — validate(), get_balance(), redeem(), restore() — no UI yet, unit-testable
4. Legacy import tool — CSV mapping, dry-run, import log
5. Checkout integration — GiftCardGateway registers via filter, checkout field, payment split
6. Admin UI — list table, add/edit, transaction log
7. Refund hook — restore balance when dish_booking cancelled
8. Layer 3 (if in scope) — online purchase shortcode, PayPal flow, e-card email
```

---

### Known Risks

| Risk | Likelihood | Impact | Mitigation |
|---|---|---|---|
| Legacy card data is inconsistent across systems | High | High | Dry-run import with conflict report before writing anything |
| Card balances are unknown (no partial redemption records) | Medium | High | Treat all legacy cards as full-value unless a balance record exists |
| Customer presents a card not in the system | Medium | Medium | Admin "add card" screen for manual entry; clear error message at checkout |
| Partial payment (gift card + PayPal) adds checkout complexity | High | Medium | Build and test this case explicitly — it is the most likely real-world scenario |
| Refund flow restores balance to wrong card | Low | High | Transaction log makes this auditable and reversible |
| Card number guessing / brute force at checkout | Medium | Medium | Rate-limit the validation endpoint; use long random card numbers (16+ chars) |
| Online sales layer adds a second PayPal integration point | Low | Medium | Reuse existing PayPal gateway pattern from dish-events where possible |

---

### Out of Scope

- Physical card printing or fulfilment
- Integration with third-party gift card networks (e.g. GiftPay)
- Loyalty points or store credit (different product — separate project if needed)
- WooCommerce — building on top of WC is explicitly not the approach here; `dish-giftcards` owns its own data and checkout integration

---

