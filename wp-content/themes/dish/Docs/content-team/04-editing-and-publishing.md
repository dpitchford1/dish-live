# Editing & Publishing

Most WordPress content follows the same safe workflow. This guide applies to Pages, Recipes, Dish Events records, and Products unless that feature's own documentation gives more specific instructions.

---

## Before Editing

1. Confirm that you are editing the correct record.
2. Check whether the item is a draft, published, scheduled, or private.
3. Read the custom fields and tabs already present before replacing them.
4. If the record is connected to another item, understand which fields belong to which record.
5. Prepare images and copy before opening the editor when possible.

For classes in particular, do not assume the public class template and a specific dated class instance are the same record.

---

## Recommended Publishing Workflow

### 1. Make changes in a draft when possible

For a new item, complete all fields before publishing. For a major change to existing content, save the current text elsewhere or confirm that WordPress revisions are available.

### 2. Complete required fields

Review the full page, including:

- Title
- Main content
- Excerpt or summary, when present
- Featured image
- Categories or formats
- Custom tabs and panels
- SEO fields or metadata, when provided
- Page template and display options

A field can look optional but still be important to a connected page or component.

### 3. Preview the result

Use **Preview** when it is available. Check the item at normal desktop width and on a phone-sized screen.

Look for:

- Correct title and headings
- Clean image crops
- Missing text or image areas
- Broken links
- Correct date, price, capacity, or product information
- Correct page template and navigation context

Previewing a single record does not test every listing, booking flow, cart, or connected page. After publishing a major change, check the relevant public listing as well.

### 4. Save or publish

- **Save Draft** keeps the content unpublished.
- **Publish** makes a new item public immediately.
- **Update** saves a published item.
- **Schedule** releases the item at the chosen future date and time.

> Always wait for the save message or button state to finish before leaving the page.

---

## Editing Connected Content

Some website features depend on relationships between records.

### Classes

A class template controls the public offering page, while a class instance controls a specific date. A change to a class instance may affect that one date only; a change to the template may affect every date using it.

Before editing, ask:

- Is this a one-off date or the whole class offering?
- Is the field on the template or the dated instance?
- Will the change affect already-created bookings?

### Recipes

A recipe can be connected to class content or categories. Changing a category can also change its public archive location and URLs.

### Products

A product can appear in the shop and as an add-on for classes. Changing its name, image, price, tax status, inventory, or publish status can affect both places.

### Pages and Menus

A page can publish successfully without appearing in a menu. Add it to **Appearance → Menus** separately when it should be available through site navigation.

---

## Safe Content Practices

- Use descriptive headings rather than formatting ordinary text to look like a heading.
- Keep one main heading for the page or record; the title field usually creates it automatically.
- Prefer links with descriptive text rather than “click here.”
- Do not paste content from email or word-processing software without clearing unwanted formatting.
- Upload media before inserting it and use the existing folder structure.
- Do not reuse the same media file as a placeholder across unrelated content.
- Check spelling, punctuation, dates, prices, names, and phone numbers before publishing.
- Do not edit HTML, shortcodes, IDs, URLs, or system-generated values unless documentation explicitly calls for it.

---

## If the Public Page Does Not Update

Work through this checklist:

1. Confirm that **Update** or **Publish** completed.
2. Confirm the record is not still a draft, private, or scheduled for later.
3. Reopen the record and verify that the field saved.
4. Check the correct public URL and hard-refresh the browser.
5. Test in a private browser window.
6. Check whether the page is using a class, recipe, product, or template value instead of the field you edited.
7. Check for a related record that supplies the displayed content.

If the issue remains, provide:

- Record type and title
- Admin edit URL
- Public URL
- Screenshot of the editor and affected page
- Time the issue occurred
- What changed immediately before the issue appeared

Do not delete and recreate connected records as a troubleshooting step.

---

## Emergency Changes

If content is incorrect and needs to stop displaying immediately:

1. Change the item to **Draft** or remove it from the relevant publication state.
2. For a class that cannot run, use the documented cancellation workflow rather than deleting the class or booking records.
3. For a product, use WooCommerce's stock or visibility controls before deleting it.
4. Note the change and notify the site owner or developer when the issue affects bookings, purchases, or payments.
