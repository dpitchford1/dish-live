# Managing Media & Folders

The site uses **Media Library Folders** to organise uploaded files. The folder tree you see in the WordPress admin represents real folders on the server, so it is important to upload, move, and manage files through the WordPress interface rather than by directly editing the server folders.

The current folder system and upload workflow remain the standard for the Dish website. Uploaded images continue to be used by pages, classes, recipes, chefs, products, and WooCommerce content throughout the site.

---

## Finding the Media Library

Go to **Media → Media Library** in the left admin menu. You will see a two-panel layout:

- **Left panel** — folder tree. Click any folder to browse its contents.
- **Right panel** — thumbnails of files in the selected folder.

Do not use **Media → Add New** for routine uploads — that bypasses the folder system and dumps files into the root uploads directory.

---

## Uploading Images

1. Navigate to the folder you want to upload into (click it in the left panel).
2. Click **Add Files** (or drag and drop directly onto the right panel).
3. The files are uploaded into that folder — they appear immediately as thumbnails.

**Before uploading, check:**
- Is the image at least **1400px wide** for full-width use?
- Is it a JPEG or PNG? (The site converts to WebP automatically on upload — you don't need to prepare a WebP file yourself.)
- Is the filename descriptive? Avoid generic names like `IMG_4521.jpg`. Use a useful name such as `holiday-pasta-class-hero.jpg` or `chef-name-profile.jpg` — descriptive filenames make files easier to find and help with image identification.

---

## Creating Folders

1. Click the parent folder you want to create a subfolder inside.
2. Click **Add Folder** (appears in the toolbar above the file panel).
3. Type a name and confirm.

Suggested folder structure to keep things organised:

```
uploads/
├── classes/
├── chefs/
├── recipes/
├── products/
├── pages/
│   ├── home/
│   └── about/
└── branding/
```

Use the existing folder when one already fits. There is no enforced structure, but a consistent location and naming convention make files much easier to find later.

---

## Moving Files

1. Select one or more files (checkbox on each thumbnail).
2. Click **Move** in the toolbar.
3. Choose the destination folder from the popup tree.
4. Confirm.

> **Important:** Moving a file through the Media Library Folders UI is safe — it updates WordPress's attachment records so existing page/post references still work. Do **not** move files via FTP or file manager; that breaks the database links.

---

## Renaming & Deleting

- **Rename:** Click a file to open its details, then edit the filename field. Save.
- **Delete:** Select the file(s) and click **Delete**. This permanently removes the file from the server and from WordPress — make sure it is not used by a page, class, recipe, chef, or product before deleting.

---

## Using Images in Content

Once uploaded, images can be inserted into the appropriate content record using its image, gallery, or featured-image field.

1. Open the page, class, recipe, chef, or product you are editing.
2. Click the relevant **Add image**, gallery, or **Featured image** control.
3. Browse the folders or use search to locate the file.
4. Select it and complete the control's confirmation step.

Some records use a classic editor while others use purpose-built panels. Follow the labels beside the field rather than assuming every screen uses the same media control.

---

## Searching for Images

Use the **Search** field at the top of the right panel to find files by name within the currently selected folder. To search across all folders, click the root folder in the left panel first.
