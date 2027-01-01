# Examples

[Documentation](../README.md#documentation) · [Usage](usage.md) · [Tool reference](reference.md)

Whole jobs from the request to the undo, with the calls an AI client makes. People can copy the requests. An AI client can follow the calls.

| You want to | Case |
|---|---|
| Change a phone number on a page that is live | [1](#1-change-a-phone-number-on-a-live-page) |
| Build a landing page in the style of the site | [2](#2-build-a-landing-page-in-the-style-of-the-site) |
| Change a brand color on the whole site | [3](#3-change-a-brand-color-on-the-whole-site) |
| Change a text in the footer | [4](#4-change-a-text-in-the-footer) |
| Manage buttons that look alike in one place | [5](#5-turn-buttons-that-look-alike-into-a-preset) |
| Show a banner for two weeks | [6](#6-show-a-banner-for-two-weeks) |
| Give all blog posts one layout | [7](#7-give-blog-posts-a-layout-of-their-own) |
| Move a page to another site | [8](#8-move-a-page-to-another-site) |
| Take a change back | [9](#9-take-a-change-back) |
| Do something the client has no tool for | [10](#10-the-tool-is-not-there) |

**How to read the calls.** The IDs and addresses are examples; take yours from the replies. `<version>` stands for the version of the last reply about the same thing: every edit returns a new one, and a dry run does not change it. Each case needs its tools [turned on](installation.md#turn-the-tools-on).

## 1. Change a phone number on a live page

> "Change our phone number from 0900 123 456 to 0911 000 111 on page 42. The page is live, so work on a copy and give me a preview link."

Copy the page. The copy is a draft:

`wp_duplicate_post`

```json
{ "post_id": 42 }
```

Read the copy, here 57, with `wp_get_page_layout`. Then see what would change:

`wp_ability_divi4_mcp_replace_in_layout`

```json
{
  "post_id": 57,
  "version": "<version>",
  "texts": [{ "find": "0900 123 456", "replace": "0911 000 111" }],
  "dry_run": true
}
```

`changes` lists every place. `skipped` lists what stays, such as the link `tel:0900123456` of a button. Send the call again without `dry_run`, then change the link:

`wp_update_page_layout`

```json
{
  "post_id": 57,
  "version": "<version>",
  "ops": [{ "op": "set_link", "element": "0.0.0.2", "url": "tel:0911000111" }]
}
```

Give the person a link to look at:

`wp_create_preview_link`

```json
{ "post_id": 57 }
```

Only after they agree, put the copy in place of the page:

`wp_republish_post`

```json
{ "copy_id": 57 }
```

**Check:** page 42 shows the new number and keeps its address.
**Undo:** restore the revision that the last reply names, as in [case 9](#9-take-a-change-back).

## 2. Build a landing page in the style of the site

> "Build a landing page for our spring course. Use the fonts, colors and buttons the site already has. Leave placeholders for dates and prices."

Look at the style first:

`wp_ability_divi4_mcp_get_site_design`

```json
{}
```

`wp_ability_divi4_mcp_list_presets`

```json
{ "module": "et_pb_button" }
```

Create the page with its empty rows:

`wp_ability_divi4_mcp_create_page`

```json
{ "title": "Spring course", "sections": [{ "rows": ["4_4"] }, { "rows": ["1_3,1_3,1_3"] }] }
```

The reply has the ID of the page, here 88, and the address of every column. Add the modules in one call. `$op1` stands for the module that the first operation adds:

`wp_update_page_layout`

```json
{
  "post_id": 88,
  "version": "<version>",
  "ops": [
    { "op": "insert", "element_type": "et_pb_heading", "parent": "0.0.0", "fields": { "title": "Spring course" } },
    { "op": "insert", "element_type": "et_pb_text", "parent": "0.0.0" },
    { "op": "set_text", "element": "$op2", "value": "<p>Starts on [date]. Costs [price].</p>" },
    { "op": "insert", "element_type": "et_pb_button", "parent": "0.0.0", "fields": { "button_text": "Book a place" } },
    { "op": "insert", "element_type": "et_pb_blurb", "parent": "1.0.0", "fields": { "title": "Small groups" } },
    { "op": "insert", "element_type": "et_pb_blurb", "parent": "1.0.1", "fields": { "title": "Evening classes" } },
    { "op": "insert", "element_type": "et_pb_blurb", "parent": "1.0.2", "fields": { "title": "Certificate" } }
  ]
}
```

Give the button a preset from the list:

`wp_ability_divi4_mcp_style_elements`

```json
{
  "post_id": 88,
  "version": "<version>",
  "elements": [{ "address": "0.0.0.2", "preset_id": "main-button" }]
}
```

**Check:** open a link from `wp_create_preview_link` on a wide and on a narrow screen. Tell the person which placeholders are left. The page is a draft until they publish it.
**Undo:** move the draft to the Trash.

## 3. Change a brand color on the whole site

> "Our green is now #1f7a4d. Change it everywhere, but tell me first which pages that touches."

`wp_ability_divi4_mcp_list_global_colors`

```json
{}
```

Find the ID of the old green in the reply, then see where it is used:

`wp_ability_divi4_mcp_inspect_styles`

```json
{ "color_id": "gcid-3e0c1b52-8a55-4c0e-9f4e-0d6f1f2f7a10" }
```

`places` names the pages, Library items and templates. When `done` is `false`, call again with `next_cursor`. Tell the person, wait for a yes, and change the color:

`wp_ability_divi4_mcp_update_global_colors`

```json
{
  "version": "<version>",
  "colors": [{ "id": "gcid-3e0c1b52-8a55-4c0e-9f4e-0d6f1f2f7a10", "color": "#1f7a4d" }]
}
```

Only elements that use the global color follow. A page where the old value was typed in keeps it. Replace it there with `wp_ability_divi4_mcp_change_attributes`, one page per call.

**Check:** open two or three of the pages from `places`.
**Undo:** `wp_ability_divi4_mcp_undo_site_change` with the `change_id` of the reply.

## 4. Change a text in the footer

> "The footer still says 2026. Make it 2027."

A Divi footer is usually not part of a page but of a Theme Builder template:

`wp_ability_divi4_mcp_list_template_conditions`

```json
{}
```

Find the template of the page in question and take the `layout_id` of its footer, here 130. An area without a layout of its own shows the one of the default template. Read it with `wp_get_page_layout` and `"post_id": 130`, then:

`wp_ability_divi4_mcp_replace_in_layout`

```json
{
  "post_id": 130,
  "version": "<version>",
  "texts": [{ "find": "2026", "replace": "2027", "expected_count": 1 }],
  "dry_run": true
}
```

**Tell the person** which pages this footer is on: the change is live on all of them at once. Save without `dry_run` when they agree. To try another footer on one page only, see [Headers, footers and templates](usage.md#headers-footers-and-templates).

When no template has a footer, the theme shows its own. Its text is in the Customizer, and its social links in `wp_ability_divi4_mcp_update_site_design`.

**Undo:** restore the revision of layout 130, as in [case 9](#9-take-a-change-back).

## 5. Turn buttons that look alike into a preset

> "All green buttons on page 42 were styled by hand. Let me change them in one place from now on."

Find the elements that look alike:

`wp_ability_divi4_mcp_inspect_styles`

```json
{ "repeated": true, "post_id": 42 }
```

Each group lists the addresses of its elements. Make a preset from one and give it to the others:

`wp_ability_divi4_mcp_promote_styles`

```json
{
  "post_id": 42,
  "version": "<version>",
  "from": "1.0.0.0",
  "name": "Main button",
  "elements": ["1.0.1.0", "1.0.2.0"],
  "dry_run": true
}
```

`skipped` lists elements that would look different; they are left alone. Save without `dry_run`. The page looks as before.

**Check:** `wp_ability_divi4_mcp_inspect_styles` with the `module` and `preset_id` of the reply counts three elements.
**Undo:** restore the revision of the page first, then undo the `change_id`. A preset in use is not removed.

## 6. Show a banner for two weeks

> "Show the first section of page 42 from 1 to 14 March 2027 only."

`wp_ability_divi4_mcp_set_display_conditions`

```json
{
  "post_id": 42,
  "version": "<version>",
  "address": "0",
  "match": "all",
  "conditions": [
    { "type": "dateTime", "rule": "isAfter", "date": "2027-03-01" },
    { "type": "dateTime", "rule": "isBefore", "date": "2027-03-15" }
  ],
  "dry_run": true
}
```

`all` means that both must be true. The dates use the time zone of the site, and a date without `time` means midnight. Save without `dry_run`.

**Tell the person** to leave the page out of the page cache or CDN, which would keep showing one version. A condition hides the section but does not protect what is in it.
**Undo:** the same call with `"conditions": []`, or the revision of the page.

## 7. Give blog posts a layout of their own

> "Make a template for blog posts: title, picture, then the text. Show it to me on one post first."

Create it for one post, here 61. It starts turned off:

`wp_ability_divi4_mcp_create_template`

```json
{ "name": "Blog post", "use_on": ["singular:post_type:post:id:61"], "body": { "empty": true } }
```

The reply has the `template_id`, here 120, and the `layout_id` of the body, here 140. Read it for its `version`, then add a row and the modules:

`wp_ability_divi4_mcp_add_section`

```json
{ "post_id": 140, "version": "<version>", "sections": [{ "rows": ["4_4"] }] }
```

`wp_update_page_layout`

```json
{
  "post_id": 140,
  "version": "<version>",
  "ops": [
    { "op": "insert", "element_type": "et_pb_heading", "parent": "0.0.0" },
    { "op": "insert", "element_type": "et_pb_image", "parent": "0.0.0" },
    { "op": "insert", "element_type": "et_pb_post_content", "parent": "0.0.0" }
  ]
}
```

`et_pb_post_content` shows the text of the post. Without it the posts lose their text. Fill the other two from the post:

`wp_ability_divi4_mcp_set_dynamic_content`

```json
{
  "post_id": 140,
  "version": "<version>",
  "fields": [
    { "address": "0.0.0.0", "field": "title", "source": "post_title" },
    { "address": "0.0.0.1", "field": "src", "source": "post_featured_image" }
  ]
}
```

Turn it on for that post. The `version` is that of the template, from the reply of the first call:

`wp_ability_divi4_mcp_update_template`

```json
{ "template_id": 120, "version": "<version>", "enabled": true }
```

**Check:** look at the post, also on a phone. When the person agrees, set `use_on` to `["singular:post_type:post:all"]`, with a dry run first.
**Undo:** turn the template off with `"enabled": false`.

## 8. Move a page to another site

> "Copy page 42 from the first site to the second one."

The client needs a connection to both sites. On the first:

`wp_ability_divi4_mcp_export_layout`

```json
{ "post_id": 42 }
```

On the second, pass on the `layout` of the reply unchanged:

`wp_ability_divi4_mcp_import_layout`

```json
{
  "name": "Page from the first site",
  "layout": { "context": "et_builder", "data": { "42": "[et_pb_section ...]" }, "presets": "", "global_colors": "" },
  "dry_run": true
}
```

Read `warnings`, and save without `dry_run`. Make a draft page with `wp_ability_divi4_mcp_create_page`, as in [case 2](#2-build-a-landing-page-in-the-style-of-the-site), here 90, and put the new Library item, here 87, on it:

`wp_ability_divi4_mcp_apply_library_item`

```json
{ "item_id": 87, "post_id": 90, "version": "<version>", "mode": "replace" }
```

**Then:** upload the pictures listed in `images` to the second site and change their addresses with `wp_ability_divi4_mcp_replace_in_layout`. Links still lead to the first site. Fonts, site settings and the custom CSS of the page are not part of a layout.
**Undo:** delete the draft and the Library item, then undo the `change_ids`, the last one first.

## 9. Take a change back

> "Undo the last edit of page 42." Pages, Library items and layouts of templates have revisions:

`wp_list_revisions`

```json
{ "post_id": 42 }
```

`wp_restore_revision`

```json
{ "revision_id": 1201 }
```

An edit with these tools returns the right one as `restore_revision_id`.

> "Undo yesterday's color change." Colors, presets, templates and settings of the site have no revisions, but a list of changes:

`wp_ability_divi4_mcp_list_site_changes`

```json
{}
```

`wp_ability_divi4_mcp_undo_site_change`

```json
{ "change_id": "3f9a1c07be52", "dry_run": true }
```

Tell the person what comes back, then send it without `dry_run`. [What can be undone](usage.md#undo)

## 10. The tool is not there

> "Make the phone number in the header bold on all pages." The client finds no tool for templates.

It should not say that this is impossible, and not look for a way around. The tool may be switched off:

`wp_list_disabled_tools`

```json
{ "query": "divi template header" }
```

The reply names the tool and the screen where a person turns it on. [More on how clients find tools](ai-clients.md)
