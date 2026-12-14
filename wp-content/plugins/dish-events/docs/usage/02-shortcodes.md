# Shortcodes Reference

All active plugin shortcodes are prefixed `dish_`. They can be placed on any WordPress page or post. Each shortcode handles its own output — no wrapper markup is needed.

| Shortcode | Purpose |
|---|---|
| `[dish_classes]` | Upcoming dated class instances, or the calendar |
| `[dish_chefs]` | Teaching-chef card grid |
| `[dish_formats]` | Public class-format card grid |
| `[dish_class_types]` | Class-template cards belonging to a format |
| `[dish_upcoming_menus]` | Next public occurrence of each upcoming class type |
| `[dish_menus]` | Full class-template menu catalogue |
| `[dish_login]` | Customer sign-in form |
| `[dish_register]` | Customer registration form |
| `[dish_profile]` | Customer booking history |
| `[dish_reviews]` | Cached Google reviews |

> **Formats vs. class types vs. classes:** A format is the parent category, a class type is a published `dish_class_template`, and a class is a dated `dish_class` instance. Use `[dish_class_types]` when you want all menu/class types under a format without limiting the output to scheduled dates.

---

## `[dish_classes]`

Renders the classes listing. Default output is a card grid of upcoming class instances, sorted by date (soonest first).

**Attributes:**

| Attribute | Default | Options | Description |
|---|---|---|---|
| `limit` | `12` | any integer | Max number of classes to show |
| `format_id` | *(all formats)* | post ID of a `dish_format` | Filter the grid to a single format |
| `view` | `grid` | `grid`, `calendar` | Switch to FullCalendar view |

**Examples:**

```
[dish_classes]
```

```
[dish_classes limit="6"]
```

```
[dish_classes view="calendar"]
```

```
[dish_classes format_id="42" limit="8"]
```

> `format_id` and `limit` currently apply to grid view. Calendar view loads the published formats into its filter bar and retrieves dated events through the calendar REST feed.

> This shortcode should be placed on the page assigned as **Classes listing page** in Settings → Pages. That assignment is what makes "Book Now" buttons redirect here correctly.

---

## `[dish_chefs]`

Renders a card grid of published chefs. Team members are automatically excluded — only teaching chefs appear.

**Attributes:**

| Attribute | Default | Description |
|---|---|---|
| `limit` | `12` | Max number of chefs to show |

**Examples:**

```
[dish_chefs]
```

```
[dish_chefs limit="6"]
```

> This shortcode should be placed on the page assigned as **Chefs listing page** in Settings → Pages.

---

## `[dish_formats]`

Renders a card grid of published public class formats (e.g. Hands On, Workshop, Demonstration). Formats marked **Private** are excluded. Useful for a homepage or "Browse by format" section.

**Attributes:**

| Attribute | Default | Options | Description |
|---|---|---|---|
| `limit` | `-1` (all) | any integer | Max number of formats to show |
| `order` | `ASC` | `ASC`, `DESC` | Sort order (by menu order) |

**Examples:**

```
[dish_formats]
```

```
[dish_formats limit="4"]
```

> Private formats are intentionally omitted. To list the class types belonging to a private format, use `[dish_class_types private_only="1"]`.

---

## `[dish_class_types]`

Renders cards for published `dish_class_template` posts belonging to one format. These are the format's reusable class types, regardless of whether a future dated instance exists.

**Attributes:**

| Attribute | Default | Options | Description |
|---|---|---|---|
| `format_id` | `0` | a `dish_format` post ID | Exact format to list |
| `private_only` | *(off)* | `1` | Auto-select the first published private format |
| `limit` | `-1` (all) | any integer | Maximum class types to show |
| `order` | `ASC` | `ASC`, `DESC` | Title sort direction |
| `columns` | `3` | `2`, `3`, `4` | Grid column count |

**Examples:**

```
[dish_class_types format_id="42" columns="4"]
```

```
[dish_class_types private_only="1" order="ASC"]
```

> For a specific Private Events listing, `format_id` is preferred because `private_only="1"` selects the first published private format. This shortcode follows the format relationship stored in `dish_format_id`; the class types are not WordPress parent/child posts.

---

## `[dish_upcoming_menus]`

Renders upcoming public class types, sorted by their next date. Repeated instances are deduplicated so each class type appears once. Each entry shows the class date, title, format, chef, and any menu, dietary, and friendly-for metadata that has been entered.

**Attributes:**

| Attribute | Default | Description |
|---|---|---|
| `limit` | `50` | Max number of classes to include |

**Examples:**

```
[dish_upcoming_menus]
```

```
[dish_upcoming_menus limit="20"]
```

> Private classes and private formats are excluded. A class can still appear if its Menu Items field is empty; in that case, the available date and metadata are shown without a menu list.

---

## `[dish_menus]`

Renders a catalogue of published class-template menus. Unlike `[dish_upcoming_menus]`, it is not restricted to future dated instances and includes templates from all public formats by default. When a template has a future instance, its next date is displayed as read-only metadata; there are no booking buttons.

**Attributes:**

| Attribute | Default | Options | Description |
|---|---|---|---|
| `limit` | `200` | any integer | Maximum templates to show |
| `orderby` | `title` | a WordPress `orderby` key | Initial template sort field |
| `exclude_format` | *(none)* | comma-separated format slugs | Exclude one or more formats |
| `format` | *(all public formats)* | format slug | Restrict output to one format; this may include a private format |
| `private_only` | `0` | `0`, `1` | Restrict output to private formats |

**Examples:**

```
[dish_menus]
```

```
[dish_menus format="private-events"]
```

```
[dish_menus private_only="1" orderby="menu_order"]
```

```
[dish_menus exclude_format="private-events,kids"]
```

> The `format` filter takes precedence over `private_only` and bypasses the default private-format exclusion. `exclude_format` is applied afterwards, even when `format` or `private_only` is used.

---

## `[dish_login]`

Renders a login form. If the visitor is already logged in, shows a "you are already logged in" message with a link to their account page.

No configurable attributes.

```
[dish_login]
```

> This shortcode should be placed on the page assigned as **Login page** in Settings → Pages.

---

## `[dish_register]`

Renders a registration form for creating a new customer account. If the visitor is already logged in, they are shown a notice. If WordPress registration is disabled site-wide (`Settings → General → Anyone can register` is off), the form is hidden.

No configurable attributes.

```
[dish_register]
```

> This shortcode should be placed on the page assigned as **Register page** in Settings → Pages.

---

## `[dish_profile]`

Renders the logged-in customer's booking history — a list of past and upcoming bookings with booking details. Visitors who are not logged in are shown a sign-in notice instead.

No configurable attributes.

```
[dish_profile]
```

> This shortcode should be placed on the page assigned as **My account page** in Settings → Pages. Visitors who are not logged in see a sign-in notice and link rather than booking data.

---

## `[dish_reviews]`

Renders reviews from the server-side Google Places cache. No Google JavaScript is added to the frontend.

No configurable attributes.

```
[dish_reviews]
```

> The shortcode produces no output unless the Google Reviews API key and Place ID are configured and cached reviews are available.

---

## Coming Soon

These shortcodes are defined in the plugin's roadmap and will be activated in a future release:

| Shortcode | Description |
|---|---|
| `[dish_booking]` | The full checkout flow — ticket quantity selector, customer details form, then WooCommerce secure checkout when enabled and active, otherwise the native Dish Events flow. Place on the Checkout page. |
| `[dish_booking_details]` | Booking confirmation and detail view. Shows booking summary, QR code, iCal/Google Calendar links. Place on the Booking Details page. |

---

## Tips

**Assets** — the shared Dish Events stylesheets are currently enqueued globally. FullCalendar and its initializer are additionally loaded for the configured Classes page and when the calendar shortcode renders.

**Shortcodes in templates** — all shortcodes work inside WordPress page templates and in text widgets, not just the page editor.

**Multiple shortcodes on one page** — you can combine shortcodes on a single page if needed (e.g. `[dish_formats]` followed by `[dish_classes]` on a homepage), but generally each shortcode works best on its own dedicated page.
