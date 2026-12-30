# System Rules & Design Decisions
Campus Food Surplus & Donation Tracker · D.DL.N. Dissanayaka (2022/ICTS/24)

## 1. Food-safety rules
Limits are constants in `config/db.php` (`MAX_SAFE_HOURS`, `PICKUP_BUFFER_MIN`) so the faculty/canteen can adjust them.

| ID | Rule | Enforced by |
|---|---|---|
| FS-1 | Every listing records the **preparation time** and an **eat-by (cut-off) time**. | Form + `api/listings_save.php` |
| FS-2 | Eat-by time may be at most **4 hours** after preparation. | Server validation |
| FS-3 | Pickup must **close at least 30 minutes before** the eat-by time, so food is never collected at the limit. | Server validation |
| FS-4 | Preparation time cannot be in the future. | Server validation |
| FS-5 | An **ingredients / preparation note** is mandatory. | Form + server |
| FS-6 | Vendor ticks the **9 common allergens** (peanuts, tree nuts, milk, eggs, gluten, soy, fish, shellfish, sesame). No ticks displays "No declared allergens". | Form + whitelist on server |
| FS-7 | Vendor must tick a **safety declaration** (hygienic, safe temperature, not previously served) on every create/edit. | Form + server |
| FS-8 | The board shows a status badge: **Safe to eat** (>60 min to eat-by) or **Eat soon** (<=60 min). | `api/listings.php` |
| FS-9 | When the pickup window closes the listing is **automatically hidden/expired** and open reservations become **no-shows**. | `expire_old()` |
| FS-10 | Students see an **allergen confirmation dialog** before reserving and the allergens again on My claims. | `app.js`, `my-claims.php` |

## 2. Real-time alert channel — decision: in-page only
| Option | Decision | Reason |
|---|---|---|
| Browser/mobile push | Not used | Needs HTTPS, service workers, and a push provider; out of scope for a PHP/MySQL expo build. |
| Email | Not used | Needs an SMTP service, is slow for food that expires in hours, and would flood inboxes. |
| **In-page live updates** | **Chosen** | Server-Sent Events (`api/stream.php`) push changes to the open board; polling every 30 s is the fallback. |

When a new listing appears: the board refreshes, a toast announces it ("New surplus: ..."), and if the tab is in the background the tab title shows a count, e.g. `(2) Surplus board`. Limitation (state it in the SRS): users who have the site closed are **not** notified. Browser push is listed as future work.

## 3. Claim verification (how a claimed item is verified)
1. Student/staff reserves; the system issues a **6-character one-time code**, unique among open reservations, visible only on *My claims*.
2. Student shows the code at the pickup point. No name is announced (dignity/privacy).
3. Any vendor or admin enters the code in **Dashboard → Verify a pickup**, whoever posted the listing. The system checks it is still `reserved`, then sets `collected` with a timestamp (`collected_at`).
4. A used, cancelled or expired code is rejected ("Invalid, already used or expired code").
5. If the pickup window closes first, the reservation becomes `no_show` automatically. Vendors see only the student's first name and status, never the code.

Reservation status flow: `reserved -> collected | cancelled | no_show`.
Listing status flow: `active -> claimed (sold out) | expired (window over / withdrawn)`.

## 4. Technology decision
Frontend: **plain HTML5 + CSS3 + vanilla JavaScript** (no React). Backend: PHP 8 + PDO. Database: MySQL. Design: Figma. Version control: GitHub. This replaces the proposal's Firebase option.
