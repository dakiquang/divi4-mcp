# Tool reference

[Documentation](../README.md#documentation) · [Usage](usage.md) · [Permissions and safety](safety.md)

The abilities that Divi 4 MCP adds. The tools of Easy MCP AI, such as `wp_get_page_layout` and `wp_update_page_layout`, are described by that plugin.

**Names.** Easy MCP AI offers the ability `divi4-mcp/create-page` as the tool `wp_ability_divi4_mcp_create_page`, and the others in the same way. [How an AI client finds them](ai-clients.md)

| Ability | Writes | Destructive |
|---|---|---|
| [`divi4-mcp/create-page`](#divi4-mcpcreate-page) | Yes | No |
| [`divi4-mcp/add-section`](#divi4-mcpadd-section) | Yes | No |
| [`divi4-mcp/add-row`](#divi4-mcpadd-row) | Yes | No |
| [`divi4-mcp/replace-in-layout`](#divi4-mcpreplace-in-layout) | Yes | No |
| [`divi4-mcp/change-attributes`](#divi4-mcpchange-attributes) | Yes | No |
| [`divi4-mcp/lock-elements`](#divi4-mcplock-elements) | Yes | No |
| [`divi4-mcp/list-library-items`](#divi4-mcplist-library-items) | No | No |
| [`divi4-mcp/apply-library-item`](#divi4-mcpapply-library-item) | Yes | Yes |
| [`divi4-mcp/create-library-item`](#divi4-mcpcreate-library-item) | Yes | No |
| [`divi4-mcp/update-library-item`](#divi4-mcpupdate-library-item) | Yes | Yes |
| [`divi4-mcp/change-global-element`](#divi4-mcpchange-global-element) | Yes | Yes |
| [`divi4-mcp/export-layout`](#divi4-mcpexport-layout) | No | No |
| [`divi4-mcp/import-layout`](#divi4-mcpimport-layout) | Yes | Yes |
| [`divi4-mcp/list-global-colors`](#divi4-mcplist-global-colors) | No | No |
| [`divi4-mcp/update-global-colors`](#divi4-mcpupdate-global-colors) | Yes | Yes |
| [`divi4-mcp/list-presets`](#divi4-mcplist-presets) | No | No |
| [`divi4-mcp/update-presets`](#divi4-mcpupdate-presets) | Yes | Yes |
| [`divi4-mcp/inspect-styles`](#divi4-mcpinspect-styles) | No | No |
| [`divi4-mcp/style-elements`](#divi4-mcpstyle-elements) | Yes | No |
| [`divi4-mcp/promote-styles`](#divi4-mcppromote-styles) | Yes | Yes |
| [`divi4-mcp/list-template-conditions`](#divi4-mcplist-template-conditions) | No | No |
| [`divi4-mcp/create-template`](#divi4-mcpcreate-template) | Yes | No |
| [`divi4-mcp/update-template`](#divi4-mcpupdate-template) | Yes | Yes |
| [`divi4-mcp/get-site-design`](#divi4-mcpget-site-design) | No | No |
| [`divi4-mcp/update-site-design`](#divi4-mcpupdate-site-design) | Yes | Yes |
| [`divi4-mcp/update-page-css`](#divi4-mcpupdate-page-css) | Yes | Yes |
| [`divi4-mcp/add-font`](#divi4-mcpadd-font) | Yes | Yes |
| [`divi4-mcp/clear-css-cache`](#divi4-mcpclear-css-cache) | Yes | No |
| [`divi4-mcp/list-dynamic-content`](#divi4-mcplist-dynamic-content) | No | No |
| [`divi4-mcp/set-dynamic-content`](#divi4-mcpset-dynamic-content) | Yes | No |
| [`divi4-mcp/set-display-conditions`](#divi4-mcpset-display-conditions) | Yes | No |
| [`divi4-mcp/find-icons`](#divi4-mcpfind-icons) | No | No |
| [`divi4-mcp/list-site-changes`](#divi4-mcplist-site-changes) | No | No |
| [`divi4-mcp/undo-site-change`](#divi4-mcpundo-site-change) | Yes | Yes |
| [`divi4-mcp/remove-unused-styles`](#divi4-mcpremove-unused-styles) | Yes | Yes |

## Conventions

### Addresses

An address counts from 0: `1.0.2.3` is section 1, row 0, column 2, module 3. Modules of a fullwidth section sit directly in the section: `0.0`. Addresses change when something before them is added, moved or removed, so take them from the last read or reply.

### Versions

Each change needs the `version` of what it changes, from the last read or the last reply. The call is refused when something changed since.

### Dry runs

Each tool that writes takes `dry_run`. With `true` the call is checked and returns the planned result without saving; `saved` is then `false`.

### Column structures

A row is written as the widths of its columns:

| Columns | Structures |
|---|---|
| 1 | `4_4` |
| 2 | `1_2,1_2` · `2_5,3_5` · `3_5,2_5` · `1_3,2_3` · `2_3,1_3` · `1_4,3_4` · `3_4,1_4` |
| 3 | `1_3,1_3,1_3` · `1_4,1_2,1_4` · `1_5,3_5,1_5` · `1_4,1_4,1_2` · `1_2,1_4,1_4` · `1_5,1_5,3_5` · `3_5,1_5,1_5` |
| 4 | `1_4,1_4,1_4,1_4` · `1_6,1_6,1_6,1_2` · `1_2,1_6,1_6,1_6` |
| 5 | `1_5,1_5,1_5,1_5,1_5` |
| 6 | `1_6,1_6,1_6,1_6,1_6,1_6` |

## Pages

### `divi4-mcp/create-page`

Creates a draft page from sections and rows.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `title` | string | Yes | Title of the page |
| `sections` | array | Yes | Sections in order. Each has `type` (`regular` or `fullwidth`; without it `regular`) and, for a regular section, `rows`: a list of [column structures](#column-structures) |
| `post_type` | string | No | A post type the Divi Builder is on for. Default `page` |
| `dry_run` | boolean | No | Default `false` |

```json
{ "title": "About us", "sections": [{ "type": "fullwidth" }, { "rows": ["4_4", "1_3,1_3,1_3"] }] }
```

**Returns** `saved`, `post_id`, `version` and `added`, the addresses of the new elements. Add modules with `wp_update_page_layout`.

**Permission:** create posts of that type.

### `divi4-mcp/add-section`

Adds empty sections to a page, also to an empty one.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `post_id` | integer | Yes | The page, Library item or Theme Builder layout |
| `version` | string | Yes | From `wp_get_page_layout` or the previous edit |
| `sections` | array | Yes | As in `create-page` |
| `position` | integer | No | Position among the sections, from 0. Without it: the end |
| `dry_run` | boolean | No | Default `false` |

```json
{ "post_id": 42, "version": "<version>", "position": 2, "sections": [{ "rows": ["1_2,1_2"] }] }
```

**Returns** `saved`, `version`, `added` and `restore_revision_id`, the revision to restore for undo.

**Permission:** edit the page.

### `divi4-mcp/add-row`

Adds empty rows to a regular section.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `post_id` | integer | Yes | The page, Library item or Theme Builder layout |
| `version` | string | Yes | From `wp_get_page_layout` or the previous edit |
| `section` | string | Yes | Address of the section |
| `rows` | array | Yes | A list of [column structures](#column-structures) |
| `position` | integer | No | Position among the rows, from 0. Without it: the end |
| `dry_run` | boolean | No | Default `false` |

```json
{ "post_id": 42, "version": "<version>", "section": "1", "rows": ["1_3,1_3,1_3"] }
```

**Returns** `saved`, `version`, `added` and `restore_revision_id`.

**Permission:** edit the page.

### `divi4-mcp/replace-in-layout`

Replaces texts, or one image with another, everywhere in one page, Library item or Theme Builder layout.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `post_id` | integer | Yes | The page, Library item or layout |
| `version` | string | Yes | From `wp_get_page_layout` or the previous edit |
| `texts` | array | No | Texts to replace, all at once. See below |
| `image` | object | No | The image to replace. See below |
| `element` | string | No | [Address](#addresses) of an element. Only it and what it holds are changed |
| `dry_run` | boolean | No | Default `false` |

Send `texts`, `image` or both. Each text has:

| Key | Description |
|---|---|
| `find` | Required. The text as a visitor reads it, without HTML. It must match exactly, case included |
| `replace` | Required. The new text, without HTML. `""` removes the old one |
| `expected_count` | How many times it should be found. The call is refused when it differs |

The image has:

| Key | Description |
|---|---|
| `from_id` | The image to replace, in every size WordPress made of it |
| `from_url` | Its address instead, for example when it is not in the Media Library |
| `to_id` | Required. The new image in the Media Library |
| `expected_count` | As for a text. A gallery counts once |

```json
{
  "post_id": 42,
  "version": "<version>",
  "texts": [{ "find": "Opening hours 2025", "replace": "Opening hours 2026", "expected_count": 2 }],
  "image": { "from_id": 310, "to_id": 415 },
  "dry_run": true
}
```

**Returns** `saved`, `version`, `restore_revision_id` and:

- `replaced`: how many places changed
- `found`: how many times each text was found
- `changes`: each field that changed, with `address`, `field`, `before` and `after`
- `skipped`: each field that holds the old text or image and was left alone, with the `reason`

**What is changed.** Texts in modules and in their fields, also those of other plugins, with their values for tablets, phones and hover. This includes alternative texts and titles of images that are fields of a module. Images in image fields, backgrounds, galleries and `<img>` tags.

**What stays.** Links, classes, IDs, CSS, Code modules, dynamic content, the alternative text of a replaced image, and global elements. Locked elements stay when the Divi Role Editor does not give this account **Lock Item**. A text is not found across a bold word, a link or a line break.

A call that finds nothing is refused and says what was left alone.

**Permission:** edit the page.

### `divi4-mcp/change-attributes`

Removes settings from elements, so they follow their preset or Divi's default again, or replaces one value with another across a page.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `post_id` | integer | Yes | The page, Library item or layout |
| `version` | string | Yes | From `wp_get_page_layout` or the previous edit |
| `settings` | array | Yes | The settings. See below |
| `modules` | array | No | Only elements of these types, such as `et_pb_button` |
| `elements` | array | No | Only these elements, by [address](#addresses). What they hold is left alone |
| `dry_run` | boolean | No | Default `false` |

Each setting has:

| Key | Description |
|---|---|
| `name` | Required. Such as `background_image` or `header_font_size_phone` |
| `from` | Only where the setting has exactly this value. Required with `to` |
| `to` | The new value. Left out, the setting is removed |
| `all_states` | `true` includes its values for tablet, phone, hover and sticky. Default `false` |
| `expected_count` | How many values should change. The call is refused when it differs |

```json
{
  "post_id": 42,
  "version": "<version>",
  "settings": [
    { "name": "background_image" },
    { "name": "header_text_color", "from": "#1a2b3c", "to": "gcid-primary-color", "all_states": true }
  ],
  "elements": ["0.0.1", "0.0.2.0"],
  "dry_run": true
}
```

**Returns** `saved`, `version`, `restore_revision_id`, `changes` (each with `address`, `module`, `name`, `before` and `after`) and `skipped` (each with the `reason`).

**What stays.** Global elements, dynamic content, and settings that Divi does not know. Locked elements stay when the Divi Role Editor does not give this account **Lock Item**. Divi's own attributes, such as `_builder_version`, are refused. New texts and images go through [`replace-in-layout`](#divi4-mcpreplace-in-layout).

**Permission:** edit the page, and what the Divi Role Editor asks for each setting.

### `divi4-mcp/lock-elements`

Locks sections, rows or modules, or unlocks them. In the Divi Builder nobody changes a locked element, or what it holds, before unlocking it.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `post_id` | integer | Yes | The page, Library item or layout |
| `version` | string | Yes | From `wp_get_page_layout` or the previous edit |
| `elements` | array | Yes | [Addresses](#addresses). A column cannot be locked on its own |
| `locked` | boolean | Yes | `true` locks, `false` unlocks |
| `dry_run` | boolean | No | Default `false` |

```json
{ "post_id": 42, "version": "<version>", "elements": ["0", "2.1"], "locked": true }
```

**Returns** `saved`, `version`, `restore_revision_id`, `changes` and `skipped`, the elements that were in that state already.

A lock guards against mistakes. Accounts with **Lock Item** can still change a locked element with the tools.

**Permission:** edit the page, and **Lock Item** in the Divi Role Editor.

## Divi Library

### `divi4-mcp/list-library-items`

Lists saved layouts, sections, rows and modules. Read the content of one with `wp_get_page_layout`.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `type` | string | No | `layout`, `section`, `row` or `module` |
| `global` | boolean | No | `true` for global items only, `false` for the others only |
| `category` | string | No | Name or slug of a Library category |
| `search` | string | No | Text to search for |
| `trashed` | boolean | No | `true` lists the items in the Trash instead. Default `false` |
| `page` | integer | No | Default `1` |
| `per_page` | integer | No | Default `50` |

```json
{ "type": "section", "search": "price" }
```

**Returns** `total` and `items`.

**Permission:** `edit_posts`.

### `divi4-mcp/apply-library-item`

Adds a Library item to a page, or replaces the page with it. A global item stays linked to the Library.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `item_id` | integer | Yes | From `list-library-items` |
| `post_id` | integer | Yes | The page |
| `version` | string | Yes | From `wp_get_page_layout` or the previous edit |
| `mode` | string | No | `add` or `replace`. `replace` takes a layout or section and removes everything else on the page. Default `add` |
| `parent` | string | No | Address of the section for a row, or of the column or fullwidth section for a module. Leave out for layouts and sections |
| `position` | integer | No | Position among the elements of the parent, from 0. Without it: the end |
| `dry_run` | boolean | No | Default `false` |

```json
{ "item_id": 87, "post_id": 42, "version": "<version>", "position": 1 }
```

**Returns** `saved`, `version`, `added` and `restore_revision_id`.

**Permission:** edit the page.

### `divi4-mcp/create-library-item`

Saves a page, or one section, row or module of it, as a new item. The item is a copy: the page does not change and is not linked to it.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `post_id` | integer | Yes | The page to copy from |
| `version` | string | Yes | From `wp_get_page_layout` or the previous edit |
| `name` | string | Yes | Name of the item |
| `address` | string | No | Element to save. Leave out to save the whole layout |
| `categories` | array | No | Names of Library categories. Missing ones are created |
| `tags` | array | No | Names of Library tags. Missing ones are created |
| `dry_run` | boolean | No | Default `false` |

```json
{ "post_id": 42, "version": "<version>", "address": "3", "name": "Price table", "categories": ["Prices"] }
```

**Returns** `saved`, `item_id` and `type`.

**Permission:** edit the page and create Library items.

### `divi4-mcp/update-library-item`

Changes the name, categories or tags of a Library item, makes it global or local, or moves it to the Trash and back. Change its content with `wp_update_page_layout` or `replace-in-layout`, passing its ID as `post_id`.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `item_id` | integer | Yes | From `list-library-items` |
| `version` | string | Yes | From `list-library-items` |
| `name` | string | No | New name |
| `categories` | array | No | Replaces all categories. Missing ones are created |
| `tags` | array | No | Replaces all tags. Missing ones are created |
| `global` | boolean | No | `true` makes a section, row or module global: pages it is added to from then on follow it. `false` makes it local again |
| `trashed` | boolean | No | `true` moves the item to the Trash and goes alone. `false` restores it |
| `dry_run` | boolean | No | Default `false` |

```json
{ "item_id": 87, "version": "<version>", "name": "Price table", "categories": ["Pricing"] }
```

A global item that a page, layout or other item still shows cannot become local or go to the Trash. The message names where it is used; detach it there with [`change-global-element`](#divi4-mcpchange-global-element) first. Pages that have a copy of an item do not start to follow it when it becomes global.

**Returns** `saved`, `item` with its new `version`, the previous state, and `change_id` for [`undo-site-change`](#divi4-mcpundo-site-change).

**Permission:** edit the item, and delete it for the Trash. New categories and tags need the right to create them. `global` needs **Edit Global Items** in the Divi Role Editor.

### `divi4-mcp/change-global-element`

Makes an element of a page global, or gives a page its own copy of a global element.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `post_id` | integer | Yes | The page or Theme Builder layout |
| `version` | string | Yes | From `wp_get_page_layout` or the previous edit |
| `address` | string | Yes | Address of a section, row or module |
| `action` | string | Yes | `make_global` or `detach` |
| `name` | string | No | Name of the new Library item. Needed for `make_global` |
| `dry_run` | boolean | No | Default `false` |

```json
{ "post_id": 42, "version": "<version>", "address": "3", "action": "make_global", "name": "Contact band" }
```

- `make_global` saves the element as a global Library item and links the element to it. Divi keeps no global element inside another, so an element that holds one is refused.
- `detach` puts a copy of what the element shows now in its place. Settings that the item leaves to each page stay as they are, and the copy is hidden wherever the element was hidden. A section or row is refused when the page and the item have different display conditions, because Divi asks for both. Other pages stay linked, and the item stays in the Library.
- A global module keeps the preset that each page names. Divi does not use the preset of the item there, so give the preset to the element on each page. Sections and rows get the preset of the item.

**Returns** `saved`, `version`, `item_id` and `restore_revision_id`. Restoring that revision links the element again after `detach`; after `make_global` the new item stays in the Library.

**Permission:** edit the page, and **Divi Library** and **Edit Global Items** in the Divi Role Editor. `make_global` also needs **Save To Library**.

### `divi4-mcp/export-layout`

Gives a page, Library item or Theme Builder layout as the JSON of Divi's Import & Export, with the presets and global colors it uses. Nothing is changed.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `post_id` | integer | Yes | A page, Library item or Theme Builder layout |

```json
{ "post_id": 42 }
```

**Returns** `name`, `layout` and `images`. Save `layout` as a `.json` file to import it in the Visual Builder of another site, or pass it to `import-layout` there.

Global elements come along as copies of what they show. As with `detach`, a page is refused when a global section or row and its Library item have different display conditions. The custom CSS of the page is not part of the layout; `warnings` says when there is some. Bindings to custom fields come along with the name of the field, also for an account that `list-dynamic-content` does not show it to. The images are not in the file: it keeps their addresses on this site, listed in `images`. An export by Divi itself has the images in it.

**Permission:** edit the page, and **Portability** in the Divi Role Editor.

### `divi4-mcp/import-layout`

Stores a layout from [`export-layout`](#divi4-mcpexport-layout) or from Divi's own export as a new Library item. It never changes a page; use [`apply-library-item`](#divi4-mcpapply-library-item) after it.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `layout` | object | Yes | The whole JSON with `context`, `data`, `presets` and `global_colors`, 2 MB at most and one layout in it |
| `name` | string | Yes | Name of the new Library item |
| `dry_run` | boolean | No | Default `false` |

```json
{ "layout": { "context": "et_builder", "data": { "42": "[et_pb_section ...]" }, "presets": "", "global_colors": "" }, "name": "Landing page from the other site", "dry_run": true }
```

**Returns** `saved`, `item_id`, `type`, the new `presets` and `colors`, `images` and `change_ids`.

- Presets and global colors of this site keep their values. A preset or color that is the same here is used; another one is added, under a new ID when the ID is taken.
- An element without a preset of its own gets the default preset it had on the other site as a named preset. When it had none, it follows the default preset of this site.
- Images are not copied. `images` lists the ones on other sites; upload them to the Media Library and change their addresses with [`replace-in-layout`](#divi4-mcpreplace-in-layout).
- `warnings` name modules this site does not have, code in the layout or its presets, and settings that point to IDs of the other site, such as menus, galleries and display conditions.
- Dynamic content and display conditions that use a custom field starting with `_` are refused, also in presets, and so are custom fields and display conditions that this account could not set on a page itself. Dynamic content and conditions in another form than the one Divi 4.27 writes are refused, too: open and save the layout in the Visual Builder of the other site, and export it again. That includes a script in a Code module that has JSON with a key named `dynamic`.
- Import files only from people you trust. A layout can hold scripts, which `warnings` names, and text made to show a hidden custom field in the excerpts of a published post is not always found.

To take an import back, delete the item in the Divi Library for good and undo the `change_ids` with [`undo-site-change`](#divi4-mcpundo-site-change), the last one first.

**Permission:** create Library items, and **Portability**, **Divi Library** and **Save To Library** in the Divi Role Editor. New presets and colors need `switch_themes` (Administrator).

## Colors and presets

### `divi4-mcp/list-global-colors`

Lists the global colors. The four from the Customizer are read-only: `gcid-primary-color`, `gcid-secondary-color`, `gcid-heading-color` and `gcid-body-color`. This ability has no parameters.

**Returns** `version` and `colors`.

**Permission:** `edit_posts`.

### `divi4-mcp/update-global-colors`

Adds global colors or changes existing ones, on every page that uses them. Global colors have no names.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `version` | string | Yes | From `list-global-colors` |
| `colors` | array | Yes | Each has `color` (required), such as `#1a2b3c` or `rgba(26,43,60,0.5)`, and `id` to change an existing color. Without `id` a color is added |
| `dry_run` | boolean | No | Default `false` |

```json
{ "version": "<version>", "colors": [{ "color": "#1f7a4d" }] }
```

**Returns** `saved`, `version`, `changes` with the IDs and the previous values, and `change_id` for [`undo-site-change`](#divi4-mcpundo-site-change).

**Permission:** `edit_theme_options`.

### `divi4-mcp/list-presets`

Lists the presets of every module, or of one module with all their settings.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `module` | string | No | Module such as `et_pb_button`. Leave out for a list without settings |

```json
{ "module": "et_pb_button" }
```

**Returns** `version` and `modules`.

**Permission:** `edit_posts`.

### `divi4-mcp/update-presets`

Adds presets, changes their settings or makes one the default of its module. This changes every page that uses the preset.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `version` | string | Yes | From `list-presets` |
| `changes` | array | Yes | The changes, all in one call. See below |
| `dry_run` | boolean | No | Default `false` |

Each change has:

| Key | Description |
|---|---|
| `module` | Required. Variants have presets of their own: `et_pb_section_fullwidth`, `et_pb_section_specialty`, `et_pb_slide_fullwidth`, `et_pb_column_specialty` |
| `preset_id` | From `list-presets`. Leave out to add a preset |
| `name` | Required for a new preset |
| `settings` | Style settings to set. `null` removes one; the others stay as they are |
| `make_default` | `true` makes it the default for all elements of the module without a preset |

```json
{
  "version": "<version>",
  "changes": [
    {
      "module": "et_pb_button",
      "name": "Button / main",
      "settings": { "custom_button": "on", "button_bg_color": "#1f7a4d", "button_text_color": "#ffffff", "button_border_radius": "6px" }
    }
  ]
}
```

Custom CSS goes into `custom_css_main_element` as declarations, without selectors. The skill [`divi4-ui-styling`](../skills/divi4-ui-styling/SKILL.md) explains how fonts, spacing and values for phones are written.

**Returns** `saved`, `version`, `changes` with the preset IDs in the order you sent them and the previous values, and `change_id` for [`undo-site-change`](#divi4-mcpundo-site-change).

**Permission:** `switch_themes`.

### `divi4-mcp/inspect-styles`

Shows what a change of a global color or preset reaches: the pages, Library items and Theme Builder layouts that use it, and how many elements in each. Without a color or preset it counts the uses of all of them. With `repeated` it lists elements that have the same Design settings.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `color_id` | string | No | ID from `list-global-colors`. Send it alone |
| `module` | string | No | Module such as `et_pb_button`, together with `preset_id` |
| `preset_id` | string | No | ID from `list-presets` |
| `repeated` | boolean | No | List Design settings that more than one element of the same type has. Send it without a color or preset. Default `false` |
| `post_id` | integer | No | With `repeated`: look at this page only |
| `cursor` | string | No | The `next_cursor` of the previous part |

```json
{ "module": "et_pb_button", "preset_id": "_initial" }
```

**Returns** `done`, `next_cursor`, `layouts_checked` and `layouts_unread`. One call stops after 500 layouts, 100 listed places or 8 seconds. When `done` is `false`, call again with `next_cursor` and add the parts up. `done` says only that the end was reached: `layouts_unread` counts the layouts that could not be read, and `unread_ids` names those this account may edit.

A color or preset is unused only when the last part has `done` set to `true`, `layouts_unread` is 0 in every part, neither `places` nor `hidden` has a use, and for a color `presets` is empty.

For one color or preset, `places` lists each layout with its post ID, title, type and status, and for a Theme Builder layout the `templates` that show it:

| Key | Elements it counts |
|---|---|
| `elements` | All that use the color or preset |
| `through_presets` | For a color: those that get it from a preset. `presets` lists the presets that hold it |
| `by_default` | For a preset: those without a preset of their own. They follow the default of their module |
| `through_global_items` | Those that a page shows from a global Library item |
| `page_settings` | For a color: not elements, but the two background colors in Divi's page settings, for the content area and for sections |

Posts this account may not edit are only counted, in `hidden`. Without a color or preset, the reply has `colors` and `presets` with the totals. A color whose `color` is `null` no longer exists, but layouts still name it.

With `repeated`, `groups` lists each style with its `style_id`, `module`, present `preset_id`, `settings`, number of `elements`, and `places` with the `addresses` in each layout. The styles that say most come first; `more_groups` counts those left out. Elements are in one group only when all their settings from the Design tab are the same. Backgrounds are on Divi's Content tab and do not count. A style is found within one part, so when a site needs more than one part, elements in different parts are in separate groups with the same `style_id`, and a style with one element in each part is not listed. Global elements are listed in their Library item, not on the pages, and layouts this account may not edit are left out. [`promote-styles`](#divi4-mcppromote-styles) turns a group into a preset.

**How it counts.** As Divi does: a setting of the element itself wins over its preset, and an element whose preset is gone follows the default. Hidden and switched-off elements count too.

**What it does not look at:** the trash, revisions, widgets, Theme Options, code, and the content a post had before Divi's builder was turned on. `remove-unused-styles` also checks the trash and that earlier content before it removes anything.

**Permission:** `edit_posts`.

### `divi4-mcp/style-elements`

Gives elements of a page a preset, a global color, an icon or an ID for links.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `post_id` | integer | Yes | The page |
| `version` | string | Yes | From `wp_get_page_layout` or the previous edit |
| `elements` | array | Yes | The elements. See below |
| `dry_run` | boolean | No | Default `false` |

Each element has:

| Key | Description |
|---|---|
| `address` | Required |
| `preset_id` | From `list-presets`, or `default` |
| `global_colors` | Color field to global color ID |
| `icons` | Icon field, such as `font_icon` or `button_icon`, to a value from [`find-icons`](#divi4-mcpfind-icons). An empty text removes the icon. A blurb shows its icon only with `use_icon` on, a button with `custom_button` on; set those with `wp_update_page_layout` |
| `css_id` | ID for links, without `#`. Starts with a letter, then letters, digits, `-` and `_`, 64 characters at most. Used once on a page. An empty text removes it |

```json
{
  "post_id": 42,
  "version": "<version>",
  "elements": [
    { "address": "0", "global_colors": { "background_color": "gcid-primary-color" } },
    { "address": "4", "css_id": "contact" }
  ]
}
```

**Returns** `saved`, `version` and `restore_revision_id`.

**Permission:** edit the page.

### `divi4-mcp/promote-styles`

Makes a preset from the Design settings of one element, gives it to the elements you name, and takes what they share with it off them. The page looks the same as before.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `post_id` | integer | Yes | The page, Library item or layout |
| `version` | string | Yes | From `wp_get_page_layout` or the previous edit |
| `elements` | array | Yes | [Addresses](#addresses) of the elements to give the preset |
| `from` | string | No | Address of the element whose look becomes a new preset. It gets the preset too. Goes with `name` |
| `name` | string | No | Name of the new preset |
| `preset_id` | string | No | A preset from `list-presets`, instead of `from` and `name`. Use it for the next page with the same style |
| `dry_run` | boolean | No | Default `false` |

```json
{ "post_id": 42, "version": "<version>", "from": "0.0.0.1", "name": "Main button", "elements": ["2.0.1.0", "3.0.0.2"] }
```

**Returns** `saved`, `version`, `restore_revision_id`, `preset` with its `module`, `preset_id`, `name` and `settings`, `changes` with the `previous_preset` and the settings `removed` from each element, `skipped` with the `reason`, and `change_id` for a new preset.

**What goes into the preset.** The settings of the Design tab with their values for tablet, phone, hover and sticky, and those of the preset the element has now. Texts, links, images and backgrounds stay on the element.

**Which elements get it.** Those that look the same with it. A setting that the preset does not have, or has with another value, stays on the element. An element that would look different is left alone and listed in `skipped`. So is a global module in its Library item, because each page names the preset of its own copy.

**When something fails.** The preset is stored first. If the page cannot be saved after that, the preset is removed again and the reply says so. To go back later, restore the revision of the page, then undo `change_id` with [`undo-site-change`](#divi4-mcpundo-site-change): a preset in use is not removed.

**Permission:** edit the page, what the Divi Role Editor asks for each setting, and for a new preset `switch_themes`.

## Theme Builder

### `divi4-mcp/list-template-conditions`

Lists the places a template can be used on, and every template with its conditions, layouts and version.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `parent` | string | No | A condition with children, such as `singular:post_type:page:id:`. Returns those, 30 per page |
| `search` | string | No | Only children whose name contains this |
| `page` | integer | No | Default `1` |
| `trashed` | boolean | No | `true` lists the last 50 templates in the Trash instead of the live ones. Default `false` |

```json
{ "parent": "singular:post_type:page:id:", "search": "Contact" }
```

**Returns** `conditions` and `templates`.

**Permission:** `edit_others_posts` and `edit_theme_options`.

### `divi4-mcp/create-template`

Creates a template that is turned off, so no page changes.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `name` | string | Yes | Name of the template |
| `copy_of` | integer | No | A `template_id` to copy, with copies of its own layouts. The conditions are not copied |
| `use_on` | array | No | Conditions it is used on, from `list-template-conditions` |
| `exclude_from` | array | No | Conditions it is not used on, although `use_on` covers them |
| `header` | object | No | See below |
| `body` | object | No | See below |
| `footer` | object | No | See below |
| `dry_run` | boolean | No | Default `false` |

`header`, `body` and `footer` take at most one of the first four keys. An area you leave out uses the layout of the default template.

| Key | Description |
|---|---|
| `library_item_id` | Starts a new layout as a copy of this Library layout or section |
| `layout_id` | Uses an existing Theme Builder layout of the same area. Templates that share a layout change together |
| `empty` | `true` starts a new empty layout |
| `theme` | `true` uses the header or footer of the theme, or for `body` the page itself |
| `visible` | `false` hides the area |

```json
{ "name": "Search page", "use_on": ["search"], "footer": { "empty": true } }
```

With `copy_of`, an area that the original shares with the default template stays shared, and the reply says so. Send that area too, for example with `library_item_id`, to give the copy its own.

**Returns** `saved`, `template` and `change_id`. Edit a layout of it with its `layout_id` as `post_id`, in `add-section` and `wp_update_page_layout`.

**Permission:** `edit_others_posts` and `edit_theme_options`.

### `divi4-mcp/update-template`

Changes the name, conditions or areas of a template, turns it on or off, or moves it to the Trash and back. This changes every page the template is used on. What you leave out stays as it is. The default template cannot be changed.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `template_id` | integer | Yes | From `list-template-conditions` |
| `version` | string | Yes | From `list-template-conditions` |
| `name` | string | No | New name |
| `enabled` | boolean | No | Turns the template on or off |
| `trashed` | boolean | No | `true` moves a template that is turned off to the Trash and goes alone. `false` restores one, turned off |
| `use_on` | array | No | Replaces the whole list |
| `exclude_from` | array | No | Replaces the whole list |
| `header` | object | No | As in `create-template` |
| `body` | object | No | As in `create-template` |
| `footer` | object | No | As in `create-template` |
| `dry_run` | boolean | No | Default `false` |

```json
{ "template_id": 120, "version": "<version>", "enabled": true }
```

**Returns** `saved`, `template`, the previous state, and `change_id` for [`undo-site-change`](#divi4-mcpundo-site-change).

**Permission:** `edit_others_posts` and `edit_theme_options`.

## Site design

### `divi4-mcp/get-site-design`

Reads the design settings of the whole site: fonts, text sizes, Customizer colors, logo, navigation, social links and the default color palette.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `post_id` | integer | No | Also returns `page`: the design settings of this page, its `custom_css`, and the `css_version` for [`update-page-css`](#divi4-mcpupdate-page-css) |
| `with_code` | boolean | No | Also returns the custom CSS of the site and the integration code. Default `false` |

```json
{ "post_id": 42 }
```

**Returns** `settings`, which `update-site-design` can change, with their `version`, and for reading only:

- `typography`, `layout` and `colors` from the Customizer
- `integration`: for each place of Divi's integration code, whether it is on and holds code
- `custom_css_bytes`, the size of the custom CSS

API keys and account names are never returned. The integration code itself goes only to accounts with `manage_options` and `unfiltered_html`. On a multisite network only network administrators have both.

**Permission:** `edit_posts`, and for `post_id` edit the page.

### `divi4-mcp/update-site-design`

Changes design settings of the whole site. This changes every page at once. What you leave out stays as it is.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `version` | string | Yes | From `get-site-design` |
| `heading_font` | string | No | Name of a font in Divi, such as `Lora`. `none` uses Divi's default |
| `body_font` | string | No | The same for the other text |
| `logo_id` | integer | No | ID of an image in the Media Library. `0` uses Divi's own logo |
| `fixed_nav` | boolean | No | Whether the navigation bar stays at the top while scrolling |
| `back_to_top` | boolean | No | Shows the back-to-top button |
| `social` | object | No | `facebook`, `x`, `instagram` and `rss`, each with `show` and `url` |
| `color_palette` | array | No | The eight colors that Divi's color picker offers. Changes no page |
| `dry_run` | boolean | No | Default `false` |

```json
{ "version": "<version>", "heading_font": "Lora", "social": { "instagram": { "show": true, "url": "https://example.com/profile" } } }
```

Modules and presets with a font of their own keep it. The logo, navigation bar and social links show only where the theme's own header or footer is used, not in one made in the Theme Builder.

Close the Theme Options and the Customizer first. Both save all their settings, and this plugin does not notice when they are open.

**Returns** `saved`, `settings`, the previous settings, the new `version`, and `change_id` for [`undo-site-change`](#divi4-mcpundo-site-change).

**Permission:** `edit_theme_options`. In Divi's Role Editor, fonts also need the Theme Customizer and the other settings the Theme Options.

### `divi4-mcp/update-page-css`

Replaces the custom CSS in the page settings of one page, Library item or Theme Builder layout. Divi loads it only where that layout is shown.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `post_id` | integer | Yes | The page, Library item or layout |
| `version` | string | Yes | The `css_version` of the page, from `get-site-design` with `post_id` |
| `css` | string | Yes | All custom CSS of the page, 100 KB at most. An empty text removes it |
| `dry_run` | boolean | No | Default `false` |

```json
{ "post_id": 42, "version": "<css_version>", "css": "#hero h1 { text-wrap: balance; }" }
```

**Returns** `saved`, `version`, `css` and `previous_css`. WordPress keeps no revisions of this CSS: to go back, send `previous_css`.

**What it refuses:** `<`, `@import` from another site, or in CSS with comments, backslashes or control characters, braces, quotes or comments that are not closed, and codes such as `%20`, which Divi takes out while saving.

**Permission:** edit the page, and **Page Options** in the Divi Role Editor.

### `divi4-mcp/add-font`

Adds a TTF or OTF font that Divi does not have. After that it can be used in `update-site-design`, in presets and in the Divi Builder.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `name` | string | Yes | Name for the font in Divi: letters without accents, digits, spaces, `_` and `-` |
| `url` | string | No | Public `https` address of the font file. WordPress downloads it once. Addresses inside the network of the server are refused, and so is every address of another site when the server downloads through a proxy or without cURL |
| `content` | string | No | The font file in Base64, instead of `url` |
| `weights` | array | No | Weights in the file, such as `["400"]`. All nine for a variable font. Without it `400` |
| `type` | string | No | `serif`, `sans-serif` or `cursive`: what browsers show until the font is loaded. Default `sans-serif` |
| `dry_run` | boolean | No | Default `false`. An address is downloaded for the check, but nothing is stored |

```json
{ "name": "Brand Sans", "url": "https://example.com/fonts/BrandSans-Regular.ttf", "weights": ["400"] }
```

**Returns** `saved`, `name`, `format`, `bytes` and `next`.

One file is one font in Divi. For another weight in a file of its own, add a second font, such as "Brand Sans Bold". A file can have 3 MB at most, and Divi takes no WOFF files. The file is public, so the site needs a license to use the font on the web. To remove a font, use the font list of the Divi Builder.

**Permission:** `upload_files`, and **Upload/Remove Fonts** in the Divi Role Editor.

### `divi4-mcp/clear-css-cache`

Deletes the CSS files that Divi generated. Divi writes them again when a page is opened. Edits with these tools already clear the CSS they affect, so use this only when a page still shows an old design.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `post_id` | integer | No | One page. Leave out for the whole site |
| `dry_run` | boolean | No | Default `false` |

```json
{ "post_id": 42 }
```

Clearing the whole site also clears the page cache of many cache plugins, so it works once in five minutes.

**Returns** `saved` and `cleared`, which is `page` or `site`.

**Permission:** edit the page, or `edit_theme_options` for the whole site.

## Dynamic content, conditions and icons

### `divi4-mcp/list-dynamic-content`

Lists where a field can take its value from, and which fields of a page do so now.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `post_id` | integer | Yes | The page, Library item or layout |
| `address` | string | No | [Address](#addresses) of an element, to list its fields that can be bound |

```json
{ "post_id": 42, "address": "0.0.0.1" }
```

**Returns** `version`, and:

- `sources`: each with `source`, `label`, `type` (`text`, `url`, `image` or `any`) and its `settings` with their options
- `bound`: each bound field with `address`, `module`, `field`, `source` and `settings`
- `fields`: with `address`, each field of the element and the type it takes

The Divi Role Editor hides custom fields from accounts without **Dynamic Content Custom Fields**. Such an account sees that a field is bound to a custom field, but not to which.

**Permission:** edit the page.

### `divi4-mcp/set-dynamic-content`

Fills fields from the post itself, such as its title, featured image, date or a custom field. Divi puts in the present value each time it shows the page.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `post_id` | integer | Yes | The page, Library item or layout |
| `version` | string | Yes | From `list-dynamic-content`, `wp_get_page_layout` or the previous edit |
| `fields` | array | Yes | The fields. See below |
| `dry_run` | boolean | No | Default `false` |

Each field has:

| Key | Description |
|---|---|
| `address` | Required |
| `field` | Required. Such as `title`, `src` or `background_image`. The text of a module is `content` |
| `source` | Required. From `list-dynamic-content`. An empty text removes the binding and leaves the field empty |
| `settings` | Settings of the source, such as `before`, `after` or `date_format` |

```json
{
  "post_id": 42,
  "version": "<version>",
  "fields": [
    { "address": "0.0.0.0", "field": "title", "source": "post_title" },
    { "address": "0.0.0.1", "field": "src", "source": "post_featured_image" },
    { "address": "0.0.0.2", "field": "content", "source": "post_date", "settings": { "before": "Updated on " } }
  ]
}
```

**Returns** `saved`, `version`, `restore_revision_id` and `changes`: each field with `address`, `module`, `field`, `source` and the `previous` value or binding.

A bound custom field shows its value to every visitor of the page. Fields that WordPress keeps hidden, whose names start with `_`, are refused.

**Permission:** edit the page. HTML in `before` and `after`, and `enable_html`, need the right to post unfiltered HTML.

### `divi4-mcp/set-display-conditions`

Decides when an element is shown.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `post_id` | integer | Yes | The page, Library item or layout |
| `version` | string | Yes | From `wp_get_page_layout` or the previous edit |
| `address` | string | Yes | [Address](#addresses) of the element |
| `match` | string | No | `any` or `all` of the conditions must be true. Left out, it stays as it is; a new list has `any` |
| `conditions` | array | No | The whole new list. See below. `[]` removes all |
| `dry_run` | boolean | No | Default `false`. Without `conditions` it returns the present ones |

Each condition has:

| Key | Description |
|---|---|
| `id` | ID of a present condition. Alone it keeps that condition as it is; with `type` it replaces its settings |
| `type` | Required for a new condition. See the next table |
| `rule` | Required, except for `numberOfViews` |
| `values` | List of names or IDs |
| `user_ids` | Single users, for `userRole` |
| `name` | Name of the custom field, cookie or URL parameter |
| `value` | What it is compared with |
| `date` | Such as `2027-01-31`, in the time zone of the site |
| `time` | For `isAfter` and `isBefore`. Default `00:00` |
| `from_time` | With `until_time`: only during these hours |
| `until_time` | Such as `17:30` |
| `repeat` | `monthly` or `annually`, for `isOnSpecificDate` |
| `repeat_until` | Last date of the repetition |
| `repeat_times` | Or how often it repeats, 1 to 10 |
| `views` | For `numberOfViews`: how often a visitor sees the element |
| `again_after` | For `numberOfViews`: start again after so many `again_unit` |
| `again_unit` | `days`, `hours` or `minutes` |
| `label` | Shown in the builder |
| `enabled` | `false` keeps the condition without using it |

The types and what they use:

| Type | Rules | Uses |
|---|---|---|
| `loggedInStatus` | `loggedIn`, `loggedOut` | |
| `userRole` | `is`, `isNot` | Roles in `values`, `user_ids` |
| `dateTime` | `isAfter`, `isBefore` | `date`, `time` |
| | `isOnSpecificDate`, `isNotOnSpecificDate` | `date`, `from_time`, `until_time`; the first also `repeat` |
| | `isOnSpecificDays` | Days such as `monday` in `values`, `from_time`, `until_time` |
| | `isFirstDayOfMonth`, `isLastDayOfMonth` | `from_time`, `until_time` |
| `postType` | `is`, `isNot` | Post types in `values` |
| `page`, `post` or another post type | `is`, `isNot` | IDs in `values` |
| `author` | `is`, `isNot` | User IDs in `values` |
| `categories`, `tags` | `is`, `isNot` | Term IDs in `values`, or `all_category`, `all_post_tag`. For a post that has them |
| `categoryPage`, `tagPage` | `is`, `isNot` | The same, for the archive page |
| `dateArchive` | `isAfter`, `isBefore` | `date` |
| `searchResults` | `specificSearchQueries`, `excludedSearchQueries` | Search texts in `values` |
| `customField` | `is`, `isNot`, `contains`, `doesNotContain`, `isAnyValue`, `hasNoValue`, `isGreaterThan`, `isLessThan` | `name`, `value`. A post without the field never shows the element |
| `pageVisit`, `postVisit` | `hasVisitedSpecificPage`, `hasNotVisitedSpecificPage` | IDs in `values` |
| `numberOfViews` | | `views`, `again_after`, `again_unit` |
| `urlParameter` | `equals`, `doesNotEqual`, `contains`, `doesNotContain`, `exist`, `doesNotExist` | `name`, `value`. Without `name` every parameter counts |
| `cookie` | `cookieExists`, `cookieDoesNotExist`, `cookieValueEquals`, `cookieValueDoesNotEqual` | `name`, `value` |
| `browser`, `operatingSystem` | `is`, `isNot` | Names in `values`, such as `safari` or `iphone` |
| `productPurchase` | `hasBoughtProduct`, `hasNotBoughtProduct`, `hasBoughtSpecificProduct`, `hasNotBoughtSpecificProduct` | Product IDs in `values` for the last two. Needs WooCommerce, as do the next two |
| `cartContents` | `hasProducts`, `isEmpty`, `hasSpecificProduct`, `doesNotHaveSpecificProduct` | Product IDs in `values` for the last two |
| `productStock` | `isInStock`, `isOutOfStock` | Product IDs in `values` |

```json
{
  "post_id": 42,
  "version": "<version>",
  "address": "3",
  "match": "all",
  "conditions": [
    { "type": "loggedInStatus", "rule": "loggedOut" },
    { "type": "dateTime", "rule": "isBefore", "date": "2027-03-01" }
  ],
  "dry_run": true
}
```

**Returns** `saved`, `version`, `restore_revision_id`, `match`, `conditions` and `previous`, the list from before. A condition of an add-on or an old Divi version is returned with `divi_settings`; keep it by sending its `id`. One of an add-on can be removed or changed only in the Divi Builder.

**Not a protection.** A condition hides an element from the page. It does not keep its content secret, for example from search or the REST API.

**Page caches.** Conditions about the visitor or the time do not work on a page that a cache plugin, the host or a CDN stores. Leave such a page out of the cache. The reply reminds of it.

With `match` `any`, Divi uses only one condition of most types, so two of the same type are refused.

**Permission:** edit the page, and **Advanced Settings** in the Divi Role Editor. `customField` also needs **Dynamic Content Custom Fields**.

### `divi4-mcp/find-icons`

Finds icons of Divi and Font Awesome. Put the `value` into an icon field with [`style-elements`](#divi4-mcpstyle-elements).

| Parameter | Type | Required | Description |
|---|---|---|---|
| `search` | string | Yes | English words, such as `phone` or `arrow right`. Every word must match |
| `style` | string | No | `divi`, `fa`, `line` or `solid` |
| `limit` | integer | No | 1 to 100. Default `20` |

```json
{ "search": "phone", "style": "solid", "limit": 5 }
```

**Returns** `found`, the number of matches, and `icons`: each with `name`, `value` and `styles`.

**Permission:** edit posts.

## Undo and clean up

`update-global-colors`, `update-presets`, `create-template`, `update-template`, `update-library-item`, `update-site-design`, `promote-styles`, `import-layout` (its colors and presets) and the two tools below that write are remembered: the last 50 changes of the last 30 days, or fewer when they are large. Changes made in Divi itself are not.

### `divi4-mcp/list-site-changes`

Lists the remembered changes, the newest first.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `change_id` | string | No | One change, with the values before and after. Leave out for the whole list |

```json
{ "change_id": "3f9a1c07be52" }
```

**Returns** `changes`. Each has its `change_id`, time, user, tool and items, and:

- `in_place`: whether everything still has the value this change gave it. Only then can it be undone.
- `undoes`: the change that this one undid, if any.

**Permission:** the right to make at least one kind of these changes. The list holds only changes this account could have made.

### `divi4-mcp/undo-site-change`

Puts back what one change replaced, on every page it reaches. Later changes of other colors, presets or templates stay.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `change_id` | string | Yes | From `list-site-changes` or the reply of the change |
| `dry_run` | boolean | No | Default `false` |

```json
{ "change_id": "3f9a1c07be52", "dry_run": true }
```

Undoing a change that added or restored something takes it away again: a color is marked as removed, a preset is removed, and a template or Library item goes to the Trash. If a restore changed other values too, such as the name, those are put back first.

It is refused when:

- something the change set was changed again since. The message names it
- a color, preset or global Library item it would remove is still used
- another template now has the place of the one it would bring back
- a layout of a template was deleted for good
- a page or other place it would give back to a template is gone

**Returns** `saved`, `undone`, `items` with the values before and after, and a new `change_id`, because an undo can be undone too.

**Permission:** the same as for a change of that kind. To bring back a removed preset, `switch_themes` is enough.

### `divi4-mcp/remove-unused-styles`

Removes one global color or one preset that nothing uses. Otherwise it is refused and says where it is used.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `version` | string | Yes | From `list-global-colors` for a color, or `list-presets` for a preset |
| `color_id` | string | No | ID from `list-global-colors`. Send it alone |
| `module` | string | No | Module such as `et_pb_button`, together with `preset_id` |
| `preset_id` | string | No | ID from `list-presets` |
| `dry_run` | boolean | No | Default `false` |

```json
{ "version": "<version>", "color_id": "gcid-3e0c1b52-8a55-4c0e-9f4e-0d6f1f2f7a10" }
```

It looks at all posts of the site, including those in the Trash and the content a post had before Divi's builder was turned on, and for a color also at the presets and Divi's page settings. The default preset of a module and the colors of the Customizer stay.

It does not look at revisions. A removed color keeps showing in an old revision that you restore. An element that had a removed preset follows the default preset of its module instead.

**Returns** `saved`, `version`, `items` and `change_id`.

**Permission:** `edit_theme_options` for a color, and also `switch_themes` for a preset.
