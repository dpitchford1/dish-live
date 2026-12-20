# Recipes Planning & Implementation History

Historical implementation planning for the Dish Recipes plugin. The initial build described below is established; use new planning documents for future recipe work.

---

## Mini-Project 04 — Recipe System (`dish-recipes`)

**Status:** Ready to build — no external dependencies or discovery blockers  
**Priority:** High (content win; no 3rd-party data required; standalone plugin)  
**Estimated effort:** ~3–5 days for the full feature set

---

### Overview

Dish currently publishes recipes as downloadable PDFs only — no on-page content, no SEO value, no cross-linking to classes. This project replaces that with a fully structured recipe CPT: rich on-page content, Recipe schema markup, dietary flags, ingredient/method structured fields, and bidirectional relationships to class templates.

Recipes are a distinct content domain from bookings. They live in their own plugin (`dish-recipes`), follow the same architectural patterns as `dish-events`, and integrate with `dish-events` loosely via hooks — neither plugin depends on the other.

---

### Architecture: Standalone Plugin (`dish-recipes`)

**Not the theme. Not inside `dish-events`.** See the decision rationale:

- Content CPTs must not live in a theme — data survives theme changes
- `dish-events` is scoped to bookings/classes; recipes are a separate domain
- Same pattern as `dish-giftcards` — a companion plugin that integrates at defined hook points
- Can be activated/deactivated independently
- `Dish\Recipes\` PSR-4 namespace; same autoloader pattern as `dish-events`

**Cross-plugin relationship — single source of truth on the recipe:**
- `dish-recipes` stores `dish_recipe_template_ids` (JSON int array) on each recipe — this is the **only** place the relationship is recorded
- `dish-events` does **not** store a reciprocal meta field; it has no knowledge of recipes at all
- When rendering a class template page, `dish-recipes` hooks into `dish_after_class_template_content`, queries for any recipes that reference the current template ID, and renders them — always in sync, zero duplicate entry
- `RecipeRepository::get_by_template_id( int $template_id )` is the query that powers this lookup
- If `dish-recipes` is not active, the action fires with no listeners and nothing renders

---

### Data Model

#### CPT: `dish_recipe`

| Property | Value |
|---|---|
| Public | `true` |
| Has archive | `true` (at `/recipes/`) |
| Supports | `title`, `editor`, `excerpt`, `thumbnail` |
| Rewrite slug | `recipes` |
| Registered in | `CPT\RecipePost` |

URL structure is driven by the `dish_recipe_category` taxonomy rewrite. Final URL pattern:
```
/recipes/                              ← CPT archive (all recipes)
/recipes/mains/                        ← taxonomy term archive
/recipes/appetizers/
/recipes/mains/lemongrass-chicken/     ← single recipe
```

The CPT rewrite slug is `recipes`; `dish_recipe_category` is registered with `rewrite => ['slug' => 'recipes']` so term archives nest under it. Flush on plugin activation.

**Post meta:**

| Key | Type | Description |
|---|---|---|
| `dish_recipe_yield` | `string` | e.g. "Serves 4", "Makes 24 pieces" |
| `dish_recipe_prep_time` | `int` | Minutes |
| `dish_recipe_cook_time` | `int` | Minutes |
| `dish_recipe_total_time` | `int` | Minutes (auto-derived or manual override) |
| `dish_recipe_difficulty` | `string` | `easy`, `medium`, `advanced` |
| `dish_recipe_ingredients` | `JSON array` | Sectioned ingredient list — array of sections, each with a heading and item rows (see below) |
| `dish_recipe_method` | `JSON array` | Sectioned method — array of sections, each with a heading and ordered step rows (see below) |
| `dish_recipe_notes` | `string` | Free-text tips, variations, wine pairing etc. |
| `dish_recipe_dietary_flags` | `JSON string[]` | Reuses `dish-events` dietary flag keys (gluten-free, vegan, etc.) |
| `dish_recipe_cuisine` | `string` | e.g. "Italian", "Japanese" |
| `dish_recipe_course` | `string` | e.g. "Main", "Dessert", "Starter" |
| `dish_recipe_template_ids` | `JSON int[]` | Related `dish_class_template` post IDs — **single source of truth** for the recipe↔class relationship |
| `dish_recipe_pdf_id` | `int` | Attachment ID of legacy PDF (kept for download link; optional) |

**Ingredient section structure:**
```json
[
  {
    "heading": "For the sauce",
    "items": [
      { "qty": "200", "unit": "ml", "item": "fish stock", "note": "warm" },
      { "qty": "2",   "unit": "tbsp", "item": "unsalted butter", "note": "" }
    ]
  },
  {
    "heading": "For the capers",
    "items": [
      { "qty": "50", "unit": "g", "item": "baby capers", "note": "drained and rinsed" }
    ]
  }
]
```

`unit` is always a value from the pre-defined unit list below — stored as the short key (`tbsp`, `g`, `ml` etc.), rendered as the label in templates. A blank `unit` value is valid for items that have no unit (e.g. "3 eggs", "1 vanilla bean").

**Unit dropdown values** — defined as a constant array in `RecipeMetaBox` and reused in `RecipeRepository` for validation:

| Group | Key | Label |
|---|---|---|
| Weight | `g` | g |
| | `kg` | kg |
| | `oz` | oz |
| | `lb` | lb |
| Volume | `ml` | ml |
| | `l` | L |
| | `tsp` | tsp |
| | `tbsp` | tbsp |
| | `cup` | cup |
| | `fl_oz` | fl oz |
| Length | `cm` | cm |
| | `mm` | mm |
| | `inch` | inch |
| Temperature | `c` | °C |
| | `f` | °F |
| Count / other | `` | (none) |
| | `pinch` | pinch |
| | `handful` | handful |
| | `bunch` | bunch |
| | `slice` | slice |
| | `sheet` | sheet |
| | `sprig` | sprig |
| | `clove` | clove |

The `(none)` option (empty string key) is the default for whole items with no unit. Grouped `<optgroup>` elements in the select keep the list scannable. — `heading` is an empty string and content teams leave it blank. The template omits the heading element when empty, so simple recipes render identically to before.

**Method section structure:**
```json
[
  {
    "heading": "For the sauce",
    "steps": [
      { "step": 1, "text": "Melt the butter in a small saucepan over medium heat." },
      { "step": 2, "text": "Add the warm stock and whisk until combined." }
    ]
  },
  {
    "heading": "For the capers",
    "steps": [
      { "step": 1, "text": "Heat a dry frypan over high heat. Add capers and fry until crisp, about 2 minutes." }
    ]
  }
]
```

Step numbers are scoped per section (each section resets to 1), not global across the whole recipe. This matches how printed cookbooks number method steps and how Google's `HowToSection` schema model works.

Keeping ingredients and method as structured JSON (rather than free text) is what enables clean schema output, accurate section headings in the print view, and correct `HowToSection` grouping in Google rich results.

#### Taxonomy: `dish_recipe_category`

Hierarchical (like categories). Examples: Pasta, Seafood, Baking, Sauces, Desserts. Allows recipe archive filtering.

#### Taxonomy: `dish_recipe_tag` (optional)

Flat tags. Examples: "quick", "vegetarian", "Christmas", "Date Night". Low priority — add if useful, skip if not.

---

### Schema Output (SEO)

Recipes are one of the richest schema types Google supports — eligible for Recipe rich results in search (image, rating stars, cook time, ingredients shown directly in SERP).

Every `dish_recipe` single page outputs a `Recipe` JSON-LD block in `<head>`:

```json
{
  "@context": "https://schema.org",
  "@type": "Recipe",
  "name": "Pan-Fried Sole with Brown Butter Sauce",
  "image": ["https://..."],
  "description": "Post excerpt",
  "author": { "@type": "Organization", "name": "Dish Cooking Studio" },
  "datePublished": "2024-03-01",
  "prepTime": "PT20M",
  "cookTime": "PT25M",
  "totalTime": "PT45M",
  "recipeYield": "Serves 4",
  "recipeCategory": "Seafood",
  "recipeCuisine": "French",
  "keywords": "sole, brown butter, pan-fried",
  "recipeIngredient": [
    "200ml fish stock, warm",
    "2 tbsp unsalted butter",
    "50g baby capers, drained and rinsed"
  ],
  "recipeInstructions": [
    {
      "@type": "HowToSection",
      "name": "For the sauce",
      "itemListElement": [
        { "@type": "HowToStep", "position": 1, "text": "Melt the butter in a small saucepan over medium heat." },
        { "@type": "HowToStep", "position": 2, "text": "Add the warm stock and whisk until combined." }
      ]
    },
    {
      "@type": "HowToSection",
      "name": "For the capers",
      "itemListElement": [
        { "@type": "HowToStep", "position": 1, "text": "Heat a dry frypan over high heat. Add capers and fry until crisp, about 2 minutes." }
      ]
    }
  ],
  "suitableForDiet": "https://schema.org/GlutenFreeDiet"
}
```

**`recipeIngredient`** is a flat string array in the schema spec — Google does not support sectioned ingredient schema. Flatten all items across all sections into the array, formatted as `"{qty}{unit} {item}, {note}"`. Section headings are rendered on-page only.

**`recipeInstructions`** fully supports `HowToSection` → `HowToStep` nesting. When a recipe has only one section (no heading), output a flat array of `HowToStep` objects rather than wrapping in a single unnamed `HowToSection`. `RecipeSchema` checks section count to decide which format to emit.

This is the primary SEO win. The structured ingredient/method storage exists specifically to make this output accurate and automatic — no editorial effort once the recipe is entered.

---

### Admin UI

ACF was used in a previous version — **not here**. Custom meta box built natively, following the same pattern as `dish-events` meta boxes (no jQuery UI, no ACF dependency).

**Meta box layout:**

- **Overview tab:** Yield, prep time, cook time, difficulty, cuisine, course
- **Ingredients tab:** Sectioned repeater — add/remove/reorder *sections* (each with an optional heading), and within each section add/remove/reorder *rows*. Each row: qty (text input, narrow) / unit (pre-filled `<select>` with `<optgroup>` groups — Weight, Volume, Length, Temperature, Count/Other) / ingredient name (text input) / note (text input, optional). The `(none)` unit option is the default for whole items (eggs, vanilla beans etc.). Single-section recipes leave the heading blank.
- **Method tab:** Sectioned step list — same nested structure: sections with an optional heading, each containing ordered steps. Steps auto-number within their section. Add/remove/reorder both sections and individual steps.
- **Dietary & Flags tab:** Checkbox grid reusing the same flag keys as `dish-events` (`MenuMetaBox::DIETARY_FLAGS`)
- **Related Classes tab:** Multi-select or token input of `dish_class_template` titles — stores IDs
- **Legacy PDF tab:** Media upload for the original PDF (optional, kept for download link)

---

### Frontend Templates

All theme-overridable at `{theme}/dish-recipes/`.

| Template | URL | Notes |
|---|---|---|
| `single.php` | `/recipes/{slug}/` | Full recipe: header, image, meta row, ingredients, method, notes, related classes |
| `archive.php` | `/recipes/` | Card grid with category filter |
| `card.php` | (partial) | Used in archive and on class template pages for related recipes |

**Single recipe page sections:**
1. Hero: featured image, title, excerpt
2. Meta strip: prep time / cook time / difficulty / yield / cuisine
3. Dietary flags (icon badges)
4. Ingredients list (structured, print-friendly)
5. Method (numbered steps)
6. Notes / Tips
7. Related Classes block (if `dish-events` active and IDs set)
8. Download PDF link (if legacy PDF attached)

**Print view:** `@media print` CSS collapses nav/footer, renders ingredients + method cleanly on one or two pages. No JS required.

---

### Cross-Plugin Integration

**Recipe → Class Template (on recipe single page):**
- `dish-recipes` reads `dish_recipe_template_ids`, loops them, renders class cards using a `dish-recipes`-owned template partial
- Gracefully skips if `dish-events` is not active or a referenced template no longer exists

**Class Template → Recipe (on class template single page):**
- `dish-events` does **not** store recipe IDs and requires no changes to its admin UI
- `dish-recipes` hooks into `dish_after_class_template_content`, calls `RecipeRepository::get_by_template_id( get_the_ID() )`, and renders related recipes from the recipe side
- If `dish-recipes` is not active, the action fires with no listeners and nothing renders

**Shared dietary flags:**
- `dish-recipes` references `Dish\Events\Admin\MenuMetaBox::DIETARY_FLAGS` for the flag key/label map if `dish-events` is active, otherwise maintains its own copy of the array
- Keeps flag labels consistent across menus and recipes without hard-coupling

---

### Shortcodes

| Shortcode | Purpose |
|---|---|
| `[dish_recipes]` | Recipe archive grid with optional category filter bar. Place on the `/recipes/` page. |
| `[dish_recipe id="123"]` | Embed a single recipe inline on any page (for featured recipes on the homepage etc.) |

---

### Implementation Order

```
1. Plugin scaffold
   – dish-recipes.php entry file, constants, PSR-4 autoloader
   – CPT and taxonomy registration (RecipePost, RecipeCategoryTaxonomy)
   – Activation: flush rewrite rules

2. Data layer
   – RecipeRepository — get(), get_related_templates(), get_by_category()
   – No custom DB table — all post meta

3. Admin meta box
   – RecipeMetaBox — tabbed UI, all fields
   – Ingredients repeater JS (vanilla, IIFE pattern)
   – Method steps JS (vanilla, drag-to-reorder optional in v1)
   – Related classes multi-select

4. Schema output
   – RecipeSchema — builds and outputs JSON-LD on single recipe pages
   – Hook: wp_head on is_singular('dish_recipe')

5. Frontend templates
   – single.php, archive.php, card.php
   – CSS in dish-recipes.css (follows dish-events.css patterns)
   – Print styles

6. Shortcodes
   – [dish_recipes] archive shortcode
   – [dish_recipe id=""] inline embed

7. Cross-plugin integration
   – Add dish_after_class_template_content action to dish-events single template
   – dish-recipes hooks in, queries get_by_template_id(), renders related recipes
   – No changes needed to dish-events admin — relationship is recipe-owned

8. Legacy PDF migration
   – Optional: bulk-attach existing PDFs to new recipe posts
   – Keep download link on single recipe page
```

---

### Gotchas and Edge Cases

| Scenario | Handling |
|---|---|
| `dish-events` not active | `dish-recipes` degrades gracefully — no related classes shown, dietary flag constants use internal copy |
| Referenced class template deleted | `RecipeRepository::get_related_templates()` filters out any IDs that no longer resolve to a valid post |
| Recipe has no featured image | Single template shows a placeholder or omits the hero image block; schema omits the `image` property |
| Ingredients entered as free text (migration) | First-pass import wraps content in a single section: `[{"heading":"","items":[{"qty":"","unit":"","item":"full free-text line","note":""}]}]`. Content team refines into proper sections and structured rows post-import. |
| Schema total time vs prep+cook | Auto-derive `totalTime` as prep+cook; expose a manual override field for recipes with resting/marinating time |
| Print CSS on complex recipes | Test with a long ingredients list — page-break rules needed between ingredients and method |
| Dietary flag labels drift between plugins | Document that `dish-recipes` defers to `dish-events` flag map when available — keep one source of truth |

---

### Testing Checklist

**Data and admin:**
- [ ] Recipe saves and retrieves all meta fields correctly
- [ ] Ingredient repeater: add, edit, remove, order preserved on save
- [ ] Method steps: add, edit, remove, order preserved on save
- [ ] Related class templates: save and display correctly
- [ ] Dietary flags: save and display correctly
- [ ] Legacy PDF upload and download link works

**Schema:**
- [ ] JSON-LD present in `<head>` on single recipe pages
- [ ] Validate with Google Rich Results Test — no errors
- [ ] `prepTime`, `cookTime`, `totalTime` in ISO 8601 duration format (PT20M)
- [ ] `recipeIngredient` array populated correctly
- [ ] `recipeInstructions` HowToStep array populated correctly
- [ ] Schema absent on archive and non-recipe pages

**Frontend:**
- [ ] Single recipe renders all sections correctly
- [ ] Archive grid renders, category filter works
- [ ] `[dish_recipes]` shortcode renders on a standard page
- [ ] Related classes block renders when `dish-events` active and IDs set
- [ ] Related classes block absent when `dish-events` not active
- [ ] Print view: ingredients and method readable, nav/footer collapsed

**Cross-plugin:**
- [ ] Related recipes block renders on class template page when `dish-recipes` active
- [ ] Related recipes block absent when `dish-recipes` not active
- [ ] No PHP errors when either plugin is deactivated independently

---

### Files to Create

```
dish-recipes/
├── dish-recipes.php                     ← Entry file: constants, autoloader, bootstrap
├── includes/
│   ├── Core/
│   │   ├── class-plugin.php               ← Singleton bootstrap, wire_hooks()
│   │   ├── class-loader.php               ← Same pattern as dish-events Loader
│   │   └── class-activator.php            ← flush_rewrite_rules() on activation
│   ├── CPT/
│   │   └── class-recipe-post.php          ← CPT + taxonomy registration
│   ├── Admin/
│   │   ├── class-recipe-meta-box.php      ← Tabbed meta box: overview, ingredients, method, dietary, related, PDF
│   │   └── class-recipe-columns.php       ← List table columns: thumbnail, category, difficulty, class count
│   ├── Data/
│   │   └── class-recipe-repository.php    ← get(), get_related_templates(), get_by_category(), get_recent()
│   ├── Frontend/
│   │   ├── class-shortcodes.php           ← [dish_recipes], [dish_recipe]
│   │   ├── class-assets.php               ← Enqueue dish-recipes.css on recipe pages
│   │   └── class-template-loader.php      ← Theme-overridable template resolution
│   └── SEO/
│       └── class-recipe-schema.php        ← JSON-LD Recipe output on single pages
├── templates/
│   ├── single.php
│   ├── archive.php
│   └── card.php
├── assets/
│   ├── css/
│   │   └── dish-recipes.css
│   └── js/
│       └── dish-recipes-admin.js          ← Ingredient repeater + method step UI
└── docs/
    └── recipes.md
```

**Files touched in `dish-events`:**
- `templates/class-templates/single.php` — add `do_action('dish_after_class_template_content')` hook only
- No admin changes required in `dish-events`

**Image sizes:**
No custom image sizes registered in the plugin. Templates use `'large'` (hero) and `'medium'` (card) as working defaults. When templates are copied into the theme for customisation, swap these for the appropriate theme-registered size names via `add_image_size()` in the theme and update the `get_the_post_thumbnail()` calls in the templates.

---

### Out of Scope (v1)

- User ratings or reviews on recipes
- Nutritional information (calories, macros)
- Recipe scaling ("multiply for 8 people")
- Video embed per recipe (can add later)
- Recipe collections / cookbooks grouping feature
- Import from existing PDF content (manual data entry in v1)
- [x] Tidy `functions.php` load order — group into logical sections with clear comments
- [x] Confirm `Basecamp_Schema::init()` is called — verify `class-basecamp-schema.php` is initialised
- [x] Review `inc/rest/basecamp-rest-endpoints.php` — remove debug `error_log` calls; decide on example endpoint vs documented-only
- [x] Audit `inc/admin/class-basecamp-admin.php` for any remaining project-specific hardcoding
- [x] Fix `get_basecamp_directory_uri()` → `get_template_directory_uri()` in admin class (login_css / admin_css)
- [x] Remove project-specific sector/services dead code from `class-basecamp-schema.php`; clean hardcoded org defaults
- [-] Clean `header.php` — handled manually by project owner
- [x] Clean `footer.php` — legacy commented-out blocks removed

### Documentation

- [x] Rewrite `Docs/developer/01-architecture.md` — fix directory structure, module order, REST namespace, remove service worker section
- [x] Update `Docs/developer/00-setup.md` — remove project-specific plugin list (Media Library Folders, CF7), make generic
- [x] Update `Docs/developer/06-seo.md` — remove project-specific title extensions, sector archive filters, Service Schema section, clean schema output table
- [x] Update `Docs/developer/02-code-style.md` — generic naming examples, updated Future Roadmap
- [x] Update `Docs/developer/05-images-media.md` — remove Media Library Folders section, fix image size table, fix function name
- [x] `Docs/developer/03-metaboxes.md` — reviewed, no changes needed
- [x] `Docs/developer/04-scss-system.md` — reviewed, structure already accurate

### Deferred

- [-] PHP namespace strategy — design decision required before any action. See `00-overview.md`.

---

## Phase 2 — Features

- [x] Custom Post Type scaffold — example CPT in `inc/theme-functions/`, commented, not active by default
- [x] Search template improvements — `search.php` and `searchform.php` accessibility and usability
- [x] Pagination — confirm `Basecamp_Frontend::page_navi()` works; document usage
- [x] Image helper patterns — document responsive + WebP-aware image output
- [x] `wp-config-sample.php` — add security constants, debug flags, environment detection
- [x] Scheduled events — add at least one documented example to the stub

### Deferred

- [-] Navigation patterns — defer; will address when building out a real project on this base
- [-] Comments template — defer; likely not needed for modern builds
- [-] Review `robots.txt` — defer to Phase 3 / distribution prep

---

## Phase 3 — Polish & Distribution

- [x] README.md at theme root — install, extend, conventions
- [x] DocBlock audit — all classes and public methods
- [x] `style.css` theme header — version, description, tags
- [-] Update `screenshot.png` — manual; no code change needed
- [x] WooCommerce scaffold review and activation docs
- [x] SCSS system documentation — `04-scss-system.md` reviewed; accurate, no changes needed
- [-] Performance audit on clean WP install — manual; run against clean WP before distributing
- [x] PHP namespace migration — `Basecamp\*` hierarchy implemented across all `inc/` classes; back-compat aliases in `functions.php`; docs and copilot-instructions updated
- [x] Full Docs review pass before distribution — all seven developer docs reviewed and updated
- [x] Theme Settings page — `Basecamp_Settings` class, Appearance → Theme Settings; GA4 ID, cookie compliance toggle, GSC verification, schema toggle, WebP toggle; `07-theme-settings.md` added

---

## Completed

### Phase 1 — Foundation

- [x] Strip `Basecamp_Title_Sector` / `Basecamp_Title_Work` from title functions
- [x] Replace hardcoded `body_classes()` page checks with `basecamp_body_page_classes` filter
- [x] Tidy `functions.php` load order with labeled sections
- [x] Confirm `Basecamp_Schema::init()` is called
- [x] Clean REST endpoints — verified `basecamp/v1`, no debug calls
- [x] Fix `get_basecamp_directory_uri()` → `get_template_directory_uri()` in admin class
- [x] Fix `'text_domain'` → `'basecamp'` in admin class `replace_howdy()`
- [x] Remove sector/services dead code from schema class; clean hardcoded org defaults
- [x] Clean `footer.php`
- [x] Rewrite `01-architecture.md`
- [x] Update `00-setup.md`
- [x] Update `06-seo.md`
- [x] Update `02-code-style.md`
- [x] Update `05-images-media.md`
