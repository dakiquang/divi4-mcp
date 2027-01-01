---
name: divi4
description: Edit Divi 4 sites - pages, texts, images, colors, presets, headers, footers, templates, undo. Use when a WordPress site runs Divi 4 with Easy MCP AI and divi4-mcp, and the task is to create a page, add sections, rows or modules, change module settings, replace a text or an image across a page, change a published page through a preview copy, use the Divi Library, global colors or presets, change the fonts or settings of the site, create or change Theme Builder templates, fill a layout with dynamic content, show an element only under conditions, find icons, change the custom CSS of a page, add a font, make elements global, move a layout to another site, or undo such a change.
---

# Divi 4 through MCP

Tools of Easy MCP AI edit modules. Tools whose names start with `wp_ability_divi4_mcp_` come from divi4-mcp and do what Easy MCP AI does not. In the table, `…` stands for that prefix.

| Task | Tool |
|---|---|
| Read a page, Library item or template layout | `wp_get_page_layout` |
| Find modules, their settings and options | `wp_list_layout_elements` with `builder: "divi4"` |
| Add, fill, change, move, copy or remove modules | `wp_update_page_layout` |
| New page | `…create_page` |
| New sections or rows, also on an empty page | `…add_section`, `…add_row` |
| Replace a text or an image everywhere on a page | `…replace_in_layout` |
| Take settings off elements, or change one value everywhere on a page | `…change_attributes` |
| Lock elements against mistakes | `…lock_elements` |
| Divi Library | `…list_library_items`, `…apply_library_item`, `…create_library_item`, `…update_library_item` |
| Make an element global, or give a page its own copy | `…change_global_element` |
| Move a layout to another site | `…export_layout`, `…import_layout` |
| Work on a copy of a published page | `wp_duplicate_post`, `wp_create_preview_link`, `wp_republish_post` |
| Global colors | `…list_global_colors`, `…update_global_colors` |
| Presets | `…list_presets`, `…update_presets` |
| Where a color or preset is used | `…inspect_styles` |
| Turn a look that repeats into a preset | `…inspect_styles` with `repeated`, `…promote_styles` |
| Fonts, colors and settings of the site | `…get_site_design`, `…update_site_design`, `…add_font`, `…clear_css_cache` |
| Custom CSS of one page | `…get_site_design` with `post_id`, `…update_page_css` |
| Undo site-wide changes, remove unused styles | `…list_site_changes`, `…undo_site_change`, `…remove_unused_styles` |
| Give elements of a page a preset, a global color, an icon or an ID | `…style_elements`, `…find_icons` |
| Fill fields from the post, such as its title or image | `…list_dynamic_content`, `…set_dynamic_content` |
| Show an element only to some visitors or for some time | `…set_display_conditions` |
| Theme Builder | `…list_template_conditions`, `…create_template`, `…update_template` |

**Before you create anything**, check that the tools for the whole task are in your tool list, `wp_update_page_layout` above all: without it a new page stays empty. If one is missing, `wp_list_disabled_tools` says whether it is switched off on the site. Tell the person which tools to turn on and stop there. Do not leave half a page, and do not work around it by writing `post_content` with another tool.

## Rules

1. **Never write Divi shortcodes yourself**, and never change a Divi page with `wp_update_page` or another tool that writes the whole content.
2. **Read first, then change.** Every change needs the `version` of the last read or the last reply. If it is refused because something changed, read again and check that your change still makes sense.
3. **Look up field names.** Get a module's fields from `wp_list_layout_elements` with `type` and `tab: "all"`; without `tab` only the content fields are listed. Do not guess.
4. **Edit a published page through a copy**, as described below, unless the person wants the change live at once. **Dry run first** when you do edit it directly, and for every change that reaches several pages: colors, presets, templates, global Library items.
5. **Make related changes in one call.** A refused call changes no layout.
6. **Do not invent facts** such as prices, names, reviews or contact details. Leave a clear placeholder and tell the person.
7. **Leave new pages as drafts.** Publish, or turn a template on, only when the person asked for it.

## Addresses

An address counts from 0: `1.0.2.3` is section 1, row 0, column 2, module 3. In a fullwidth section, modules sit directly in the section: `0.0`. Addresses change when something is added, moved or removed before them, so take them from the last read or reply. Within one call they mean the page as it was before the call; an element the call adds is `$op1` for the first operation, `$op2` for the second, or the name you give it with `"ref": "$form"`. A read also lists the text inside a module as a `#text` child; leave that one alone.

## Values

- In an `insert`, `value` is the main text: the body of `et_pb_text`, but the title of modules that have one, such as `et_pb_blurb`. Send the title there or in `fields`, not in both. The body of such a module needs its own operation: `set_text` with `field: "content"`. `fields.content` is always refused.
- The `kind` of a field decides its value. In `wp_update_page_layout` a `boolean` takes `true` or `false`, and a `select` takes one of its `options` as text, also when these are `on` and `off`. Presets take `"on"` and `"off"`.
- A value equal to the default may be left out when it is saved, so it can be missing when you read the page back.
- Shortcodes inside a text are stored as plain text and do not run. Use the module of that plugin instead, such as its form module.

## Build a new page

1. Plan the sections. Ask only for what you cannot leave as a placeholder.
2. Create the page with all sections and rows. The reply holds the `version` and the address of each column:

```json
{ "title": "About us", "sections": [ { "type": "fullwidth" }, { "rows": ["4_4", "1_3,1_3,1_3"] }, { "rows": ["1_2,1_2"] } ] }
```

3. Look up the fields of the modules you will use.
   A page that links to another new page needs that one first. A draft has no final address yet: use its `?page_id=` address and tell the person to check the link after publishing.
4. Add all modules in one `wp_update_page_layout` call:

```json
{
  "post_id": 42,
  "version": "<version from the reply>",
  "ops": [
    { "op": "insert", "element_type": "et_pb_text", "parent": "1.0.0" },
    { "op": "set_text", "element": "$op1", "value": "<h2>Our story</h2><p>…</p>" },
    { "op": "insert", "element_type": "et_pb_blurb", "parent": "1.1.0", "fields": { "title": "Care" } },
    { "op": "set_text", "element": "$op3", "field": "content", "value": "<p>…</p>" }
  ]
}
```

5. Read the page back with `include_settings: true` and `depth: 8`, which includes the fields of a form and the items of an accordion, and compare it with the plan. Give the person a link from `wp_create_preview_link` and list the placeholders.

A fullwidth section takes only fullwidth modules, such as `et_pb_fullwidth_header`, with the section itself as `parent` (`"0"`); columns take the others. Specialty sections cannot be created: duplicate one that exists.

## Change a page

Read it, find the element by its text, change only that, read the reply. Undo with `wp_list_revisions` and `wp_restore_revision`.

### A published page

1. Read the page and keep its `version`.
2. `wp_duplicate_post` with only the `post_id`. The copy is a draft. Do not send a `title`: the title of the copy replaces the title of the page later.
3. Read the copy, edit it, and give the person a link from `wp_create_preview_link`. It works for an hour unless you ask for longer, and anyone who has it can open it. Make a new link after another edit.
4. Wait until the person agrees.
5. Read the page again. If its `version` is not the one from step 1, someone changed it in the meantime, and `wp_republish_post` would overwrite that change without a warning. Tell the person, and make the edit again on a new copy.
6. `wp_republish_post` with the `copy_id`. Read the page again before you start on another copy. The page keeps its ID and address, and the copy goes to the trash. Never publish the copy itself: that makes a second page.
7. To undo, follow the steps in the reply: `wp_restore_revision` with its `revision_id` brings the layout back, and `wp_history_apply` the other fields.

`wp_republish_post` is often switched off. If it is not in your tool list, say so before you start. A copy does not protect what pages share: a change of a global Library item, color, preset or template is live at once.

### The same text or image in several places

Use `…replace_in_layout`, with `dry_run: true` first. Give the text as a visitor reads it, without HTML. Read `skipped` in the reply: it names links, settings and global elements that still hold the old text or image. Change those with `wp_update_page_layout` or in the Library item, or tell the person about them. A phone link such as `tel:0900123456` is one of them: change it with `set_link`.

### Global Library items

A page may use a global Library item. Its content belongs to the Library: a change there shows on every page that uses it. Tell the person before you edit one. `…update_library_item` does not move one to the Trash while something uses it; do not remove it from the pages just to get around that.

When only one page should change, give it its own copy with `…change_global_element` and `action: "detach"`. The other pages stay linked.

## Colors and presets

- `wp_update_page_layout` refuses `gcid-…` values and presets. Use `…style_elements` for them.
- To use one color in many places, add a global color and refer to its ID. To repeat a whole look, make a preset.
- `…style_elements` accepts some color fields that `wp_list_layout_elements` does not list. If a field is refused, the message lists the color fields of that module.
- The background of a button is `button_bg_color`. It shows only when the button has `custom_button` set to `true`; on other modules with a button, look for the matching `custom_…` switch.
- Global colors have no names. Tell the person the ID and value of a new one and where it is used.
- Changing a color or preset changes every page that uses it. `make_default` changes every element of that module without its own preset. Before you save, call `…inspect_styles` for it and tell the person which pages change and how many elements. When they asked for exactly this change and nothing unexpected turns up, save it; otherwise wait for a yes. When `done` is `false`, read the other parts first. Say that something is unused only when `layouts_unread` is 0 in every part, `hidden` has no use either, and for a color `presets` is empty.
- Send all color changes in one call, and all preset changes in one call. The reply has a `change_id`.
- To undo a change of colors, presets or templates, call `…undo_site_change` with its `change_id`; `…list_site_changes` finds an older one. Do a dry run first and tell the person what comes back. If it is refused because something changed again later, name the later change and ask; do not overwrite it.
- `…remove_unused_styles` removes one color or preset that nothing uses. Remove only what the person asked you to remove. When it is refused, the message says where it is used.
- These changes are refused while someone has a Divi builder open anywhere on the site, because the builder would overwrite them. Ask the person to close it; do not keep retrying. A builder left alone for an hour is no longer noticed, so ask before a larger change whether one is still open.
- Fonts, spacing (`custom_padding`, `custom_margin`), widths and custom CSS are set in presets, not with `wp_update_page_layout`. That tool does take the text sizes and colors it lists, for a single exception. A font is written as `Lora|700|||||||`.
- An element's own setting wins over its preset. When a preset seems to do nothing, read the element's settings and take the old one off with `…change_attributes`.
- The same look on several elements becomes a preset with `…promote_styles`, and the page looks as before. Find candidates with `…inspect_styles` and `repeated: true`.
- Corners, borders and shadows are set in presets too: `border_radii` as `on|8px|8px|8px|8px`, `border_width_all`, `border_color_all`, and `box_shadow_style` as `preset1` to `preset7`. `wp_update_page_layout` refuses them. The corners and border of a button are `button_border_radius` and `button_border_width`.

If the skills `divi4-ui-styling` and `divi4-ui-ux-pro-max` are installed, use the first to style a page or site and the second when the look is still open. `divi4-workflows` has the steps for larger jobs, such as a redesign, a form, a blog template or a page for phones.

## Fonts and settings of the site

- Before you design a new page, read `…get_site_design`: its fonts, colors and text sizes are what a module without its own style gets.
- `…update_site_design` changes every page at once. Do a dry run, tell the person, and ask them to close the Theme Options and the Customizer. Modules and presets with a font of their own do not follow.
- A font that Divi does not have is added with `…add_font`: a TTF or OTF file at a public address. Ask whether the person may use it on the web.
- Prefer presets to custom CSS. For what they cannot do, on one page: `…update_page_css`. It replaces all CSS of that page, so send the present CSS with your addition. There is no revision of it; keep `previous_css` from the reply until the person is content.
- Do not call `…clear_css_cache` after edits: they clear the CSS they affect. Use it for one page that still shows an old design.

## Links within a page

`…style_elements` gives a section or module an ID with `css_id: "contact"`. A button or link with the address `#contact` then leads to it. An ID is used once on a page.

## Dynamic content, conditions and icons

- A field bound with `…set_dynamic_content` shows the present value of the post. Do not write a text over it: remove the binding first, with an empty `source`. Everybody who sees the page sees a bound custom field.
- `…set_display_conditions` replaces the whole list of an element. A condition hides an element but protects nothing, and page caches can show the wrong version. Tell the person both.
- Take icon values from `…find_icons`, then set them with `…style_elements` and `icons`. A blurb also needs `use_icon` on, a button `custom_button`.

## Theme Builder

1. List the conditions and templates. Conditions for single pages are under a `parent`; use `search`. The header or footer of a page is not in the page: find the template whose `use_on` covers it, or else the default template, and read the `layout_id` of that area.
2. Create the template. It starts turned off. On a site without templates, Divi's empty default template is added with it. An area with `layout_id` 0 shows the theme's own header or footer, or the page itself for the body. An area you leave out uses the layout of the default template, and **editing that layout changes the whole site**. To change an area for this template only, start it with `empty` or `library_item_id`.
3. Build the area like a page, with its `layout_id` as `post_id`. An empty layout reads as `builder: null`; use the `version` of that read with `…add_section`. A body layout needs `et_pb_post_content` where the page's own content should appear.
4. Tell the person which pages it will change, then turn it on when they agree.
5. To change the header, body or footer of a template that is **on**, work on a copy: `…create_template` with `copy_of`, edit the layouts of the copy, set its `use_on` to one draft page and turn it on. A link from `wp_create_preview_link` for that draft shows it to the person. When they agree, call `…update_template` on the original with `header: {"layout_id": …}` of the copy, then turn the copy off and send it to the Trash. The layout stays, because the original uses it now. If the reply says that an area is the layout of the default template, do not edit that one for this template only.
6. Undo with `…undo_site_change` and the `change_id` from the reply. Undoing a new template puts it in the Trash.

## Undo

| What changed | How to undo it |
|---|---|
| A page, or the content of a Library item or template layout | `wp_list_revisions`, then `wp_restore_revision` |
| The custom CSS of a page | `…update_page_css` with the `previous_css` of the reply |
| Colors, presets, templates, site settings; name, categories, `global` or Trash of a Library item | `…undo_site_change` with the `change_id` of the reply, or from `…list_site_changes`, up to 30 days later |

`wp_history_apply` undoes neither the custom CSS of a page nor colors, presets, templates and site settings. Before you undo something you did not just do yourself, say what comes back and wait for an answer.

## Finish

Say what changed and where, which placeholders are left, what is still a draft or turned off, and what you did not check. Reading a page back does not show how it looks: ask the person to view it on desktop and mobile unless you opened it yourself.
