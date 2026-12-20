# Events Planning Roadmap

Detailed implementation plans live in `01-todo.md`.

---

## Active / Discovery

| Feature | Status | Notes |
|---|---|---|
| QR Code Check-in System | Planning | Reuse existing booking token and confirmation flow |
| Historical Booking Data Import | Discovery | Requires source-data review and mapping before implementation |
| Gift Card System (`dish-giftcards`) | Discovery | Covers legacy imports, checkout redemption, and online sales |

---

## Backlog

| Feature | Notes |
|---|---|
| Booking reminder emails | Cron-based dispatch using the existing notification system |
| Waitlist | Not currently built |
| Bulk class management | Copy, archive, or reschedule multiple class instances |
| Booking-history improvements | Pagination and filtering as booking volume grows |
| Reporting improvements | Revenue and export reporting by format, chef, and period |

---

## Completed / Established

- Dish Events plugin architecture, CPT model, booking flow, admin UI, and calendar
- Class confirmation and WooCommerce payment integration
- Ticketing and class add-on products
- Admin documentation viewer
