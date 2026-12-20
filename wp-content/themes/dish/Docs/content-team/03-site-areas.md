# Site Areas & Responsibilities

Use this guide to decide where a piece of Dish website content belongs. Detailed step-by-step instructions for Events and Recipes are maintained with those plugins; this page provides the site-wide map.

---

## Pages

Use **Pages** for general content that does not belong to a class, recipe, chef, or product record.

Typical examples include:

- Home
- About or Our Story
- Contact
- Cart and Checkout
- Gallery
- Calendar
- Policy or information pages

Many important pages use a specific page template. The template controls the page's layout and may provide custom fields, a hero, or a sidebar. Do not change a page template unless you know why the page currently needs that layout.

---

## Dish Events

Use **Dish Events** for:

- Class formats
- Public class templates
- Dated class instances
- Chefs
- Ticket types and pricing
- Bookings
- Checkout fields and class-specific settings
- Reports and event settings

A class that appears publicly on the website is usually connected to more than one Events record. If a public class title, date, chef, availability, or price does not match, check the connected class template and class instance before editing duplicate content.

Refer to **Dish Events → Documentation** for the complete class, ticketing, booking, and reporting workflow.

---

## Recipes

Use **Recipes** for:

- Recipe title and description
- Featured image
- Ingredients
- Method and preparation notes
- Recipe categories and tags
- Associated class or menu content where available

Recipes publish at their own public URLs and are organised by recipe category. A recipe should be created as a recipe record rather than as a normal WordPress page.

Refer to the Dish Recipes plugin documentation for its full editing guide and shortcode reference.

---

## Products and Orders

Use **Products** for physical or otherwise purchaseable WooCommerce items. Products have their own inventory, pricing, images, tax, and publication controls.

Some products are selected as class add-ons. Those products remain normal WooCommerce products and continue through the standard cart and checkout flow.

Use **WooCommerce → Orders** to view completed purchases, payment state, customer details, order items, pickup information, and refund-related activity.

> **Important:** The hidden “Dish Events booking” product is a system product used for class checkout. Do not rename, delete, or use it as a normal shop product.

---

## Media

Use **Media → Media Library** for images and downloadable files. The folder system is shared across all of the areas above.

See [Managing Media & Folders](02-media.md) before uploading, moving, renaming, or deleting files.

---

## Menus and Navigation

Use **Appearance → Menus** to change which links visitors see in the site navigation.

Publishing a page, format, recipe, or other item does not automatically add it to a menu. Add the item separately when it should be visible in navigation.

Menu changes affect all visitors immediately after the menu is saved. Check mobile and desktop navigation when changing a main menu.

---

## Theme Settings

Use **Appearance → Theme Settings** only for site-wide configuration such as analytics, compliance, structured data, and image optimisation settings.

Theme Settings is not the correct location for class availability, pricing, recipes, products, or ordinary page copy. Changes there can affect the entire website, so contact a developer if the purpose of a setting is unclear.

---

## Choosing the Right Content Type

| Need | Use |
|---|---|
| General information page | **Pages** |
| A dated cooking class | **Dish Events** |
| A chef profile | **Dish Events → Chefs** |
| A cooking recipe | **Recipes** |
| An item sold through the shop | **Products** |
| A file or image used by content | **Media → Media Library** |
| A link in the main navigation | **Appearance → Menus** |
| Analytics or site-wide theme behaviour | **Appearance → Theme Settings** |
