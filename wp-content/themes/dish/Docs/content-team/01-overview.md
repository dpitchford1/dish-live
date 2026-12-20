# Content Team Overview

Welcome to the Dish Cooking Studio CMS. This documentation is the starting point for the team that creates, publishes, and maintains website content.

The site combines regular WordPress pages, classes and bookings, recipes, products, and media. Detailed operational guides for the Events and Recipes features live in their own plugin documentation. This section explains how those areas fit into the overall site.

---

## Where Content Lives

| Site area | Admin location | Use it for |
|---|---|---|
| **Pages** | Pages | Home, About, Contact, and other general website pages |
| **Dish Events** | Dish Events | Class instances, formats, class templates, chefs, bookings, ticketing, menus, and event settings |
| **Recipes** | Recipes | Published recipes, categories, tags, and recipe details |
| **Products** | Products | WooCommerce merchandise, add-on products, and product information |
| **Orders** | WooCommerce → Orders | Product and class-payment orders after checkout |
| **Media** | Media → Media Library | Images, PDFs, and other uploaded files |
| **Navigation** | Appearance → Menus | Main navigation and other site menus |
| **Dish Docs** | Dish Docs → Content Team | Website-wide editing guidance |

Dish Events also provides its own **Documentation** item inside the **Dish Events** menu. Dish Recipes documentation is maintained separately with that plugin.

---

## How the Main Features Work Together

### Classes

A public class offering has several connected records:

1. A **Format** defines the broad type of class.
2. A **Class Template** provides the public class page, description, gallery, and long-term offering details.
3. A **Class instance** supplies a specific date, time, availability, chefs, and checkout options.
4. A **Booking** records the customer, tickets, custom form responses, and payment status.

For normal class work, follow the Events content-team guides rather than trying to manage every record from this general guide.

### Recipes

Recipes are managed independently from classes, but can be associated with class content where needed. Recipes include their own categories, tags, ingredients, method, images, and publication settings. Use the Recipes plugin guide for the complete editing workflow.

### Shop and Class Add-ons

WooCommerce products can be sold normally through the shop or recommended as add-ons on a specific class. When an add-on is purchased with a class, it follows the booking through WooCommerce checkout and appears in the resulting order and class confirmation.

Do not edit a class's booking payment product directly. Dish Events manages that hidden system product automatically.

### General Pages

Standard pages use page templates for their layout. Selecting the correct template can be important because it determines whether the page receives a custom hero, sidebar, calendar, cart, checkout, or general page layout.

---

## Working in the Admin

Most content work follows the same pattern:

1. Open the correct admin section and select **All Items** or an existing record.
2. Review the current title, status, featured image, and any custom fields.
3. Make the change in the relevant field or tab.
4. Use **Preview** when available.
5. Click **Publish**, **Update**, or **Save Draft** before leaving the page.

> Navigating away before saving will discard unsaved edits.

For more detail, see [Editing and Publishing](04-editing-and-publishing.md).

---

## Publishing States

- **Draft** — saved but not public
- **Publish** — makes a new item live immediately
- **Update** — saves changes to an item that is already live
- **Schedule** — publishes automatically at the selected future date and time
- **Private** — limits the content to authorised WordPress users
- **Trash** — removes an item from normal admin lists without permanently deleting it immediately

Class availability is also controlled by its date, booking window, capacity, and publish status. A published class instance is not necessarily available to book if its booking window has not opened or it is at capacity.

---

## Images and Files

Media is organised into real folders through **Media Library Folders**. The structure and workflow are documented in [Managing Media & Folders](02-media.md).

A few important rules:

- Upload through **Media → Media Library**, not the basic **Add New** screen.
- Use descriptive filenames before uploading.
- Use images large enough for their placement, especially full-width heroes.
- The site converts supported images to WebP automatically.
- Never move or rename uploaded files through FTP or a hosting file manager after WordPress has registered them.

---

## Before Asking for Technical Help

If something does not appear as expected:

1. Confirm that the item is published or scheduled.
2. Confirm that you saved the latest changes.
3. Check that the correct category, format, class template, or page template is selected.
4. Review required fields and custom tabs below or beside the main editor.
5. Hard-refresh the page or test in a private browser window.
6. Note the page URL, content title, time of the issue, and a screenshot.

Do not remove and recreate a record until the existing item has been reviewed. Classes, bookings, recipes, and WooCommerce orders are connected to other records, and recreating them can break those relationships.
