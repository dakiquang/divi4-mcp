# Build after an example, or move a layout to another site

## A new page like another one on the same site

- **Same structure, other texts:** `wp_duplicate_post` on the example. The copy is a draft with all presets and global elements. Then replace texts and images with `wp_update_page_layout`. Read every text once more at the end: what is left of the example is the usual mistake.
- **Some sections only:** save each with `…create_library_item` and add it with `…apply_library_item`.
- **The same section on many pages, changed in one place:** make it global with `…change_global_element` and `action: "make_global"`, then add the item to the other pages with `…apply_library_item`. To give one page its own version later, `action: "detach"`.

An element in a global item changes on every page. Say so when you make one.

## From one site to another

1. On the first site, `…export_layout` with the `post_id`. On the second, `…import_layout` with the `layout` of the reply and a `name`, first with `dry_run: true`. When each site has a connection of its own, pass the JSON on unchanged.
2. Read the reply. Colors and presets that the second site has with other values are added under new IDs, so nothing there changes. `warnings` name modules that are missing and settings that point to things of the first site, such as menus or galleries.
3. The import is a Library item. Make a draft page with `…create_page` and add the item with `…apply_library_item`.
4. **Images** still load from the first site. For each address in `images`, upload the picture to the second site, then replace it on the page with `…replace_in_layout`.
5. Links to pages of the first site stay as they are. Change them.
6. Check the page. Fonts, the settings of the site and the custom CSS of the page are not part of a layout: compare `…get_site_design` of both sites, with the `post_id` of each page, and store missing CSS with `…update_page_css`.

A large page may be too long to pass on in a call. Then ask the person to save the export as a file and use Import & Export in the Divi Builder.

`…import_layout` is switched off at first, and each site has its own switches. When it is missing on the second site, ask the person to turn it on. Building the page again there by hand takes longer and loses details; do that only when they choose it.

## From a picture or another website

Use it for structure, spacing and mood. Do not copy texts, pictures, logos or code of others. Say which parts you could not build with Divi's modules instead of imitating them with custom code.
