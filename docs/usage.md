# Usage

[Documentation](../README.md#documentation) · Before: [Connect a client](connecting-clients.md) · [Tool reference](reference.md)

Ask in plain language. Name the page and the exact change. The sections below show what to ask, what happens, and which tools the client uses. [Examples](examples.md) has ten whole jobs with every call.

- [Work safely](#work-safely)
- [Read and edit a page](#read-and-edit-a-page)
- [Change a published page through a copy](#change-a-published-page-through-a-copy)
- [Build a new page](#build-a-new-page)
- [Replace text and images](#replace-text-and-images)
- [Change or remove a setting everywhere on a page](#change-or-remove-a-setting-everywhere-on-a-page)
- [Reuse designs from the Divi Library](#reuse-designs-from-the-divi-library)
- [Move a layout to another site](#move-a-layout-to-another-site)
- [Colors and presets](#colors-and-presets)
- [Icons](#icons)
- [Links within a page](#links-within-a-page)
- [Dynamic content](#dynamic-content)
- [Show something only to some visitors](#show-something-only-to-some-visitors)
- [Headers, footers and templates](#headers-footers-and-templates)
- [Fonts, logo and other settings of the site](#fonts-logo-and-other-settings-of-the-site)
- [Custom CSS of a page](#custom-css-of-a-page)
- [Undo](#undo)
- [Remove unused colors and presets](#remove-unused-colors-and-presets)

## Work safely

1. Close the page in the Divi builder. For colors, presets and templates, close every Divi builder on the site and wait about 3 minutes.
2. Change a published page [through a copy](#change-a-published-page-through-a-copy), or ask for a dry run first. Also ask for one before a change that reaches many pages.
3. After saving, look at the page on desktop and phone. The tools report what was stored, not how it looks.

[Permissions and safety](safety.md) explains what is checked.

## Read and edit a page

- "Read page 42 and list its sections and modules."
- "On page 42, change the heading to 'Our team'. Show me a dry run first."
- "Which Divi modules does this site have for galleries?"
- "Duplicate the second section of page 42 and change its text to …"
- "Add a section with two columns below the second section of page 42."

| Step | Tool |
|---|---|
| Find modules and their fields, third-party modules included | `wp_list_layout_elements` with `builder: "divi4"`. Fields on the Design tab need `tab: "design"` |
| Read the page and its `version` | `wp_get_page_layout` |
| Add empty sections or rows | [`add-section`](reference.md#divi4-mcpadd-section), [`add-row`](reference.md#divi4-mcpadd-row) |
| Add, edit, move, duplicate or remove modules | `wp_update_page_layout` |

This call of `wp_update_page_layout` adds a text module to a column and fills it:

```json
{
  "post_id": 42,
  "version": "<version from wp_get_page_layout>",
  "dry_run": true,
  "ops": [
    { "op": "insert", "element_type": "et_pb_text", "parent": "0.0.0" },
    { "op": "set_text", "element": "$op1", "value": "<p>Hello</p>" }
  ]
}
```

`0.0.0` is the [address](reference.md#addresses) of the first column of the first row in the first section. `$op1` is the module that the first operation adds.

## Change a published page through a copy

- "Change the phone number on page 42. Work on a copy and give me a preview link."
- "Looks good, put it live."

| Step | Tool of Easy MCP AI |
|---|---|
| Copy the page as a draft | `wp_duplicate_post` |
| Edit the copy | The tools on this page |
| Give you a link to look at it without signing in | `wp_create_preview_link` |
| Put the copy in place of the page, after you agree | `wp_republish_post`. It counts as **Destructive**, so [turn it on](installation.md#turn-the-tools-on) first |

The page keeps its address, and the copy goes to the trash.

- **Do not edit the page while the copy waits.** The copy replaces it, and nobody is warned. With the [skill](skills.md) `divi4`, the client is told to check for this first.
- **Keep the title of the copy.** It becomes the title of the page.
- **The preview link** works for an hour unless you ask for more, up to 24 hours. Anyone who has it can see the copy.
- **Global Library items, colors, presets and templates are shared.** Changing one is live at once, also while you work on a copy.

## Build a new page

- "Create a draft page 'About us' with a large header, three columns with our values and a contact button."
- "Build a landing page for our spring course. Use the colors and presets of the home page, and placeholders for prices."

The client creates the page with its sections and rows, then adds the modules. The page is saved as a draft. Give the text you want, or ask for placeholders. Check prices, names and contact details before you publish.

Tools: [`create-page`](reference.md#divi4-mcpcreate-page), then `wp_update_page_layout`.

## Replace text and images

- "Change the phone number 0900 123 456 to 0911 000 111 everywhere on page 42. Show me the places first."
- "Replace the old logo (image 310) with image 415 on page 42 and in the footer."

One call changes one page, Library item or template layout. The reply lists each place with the text before and after, and names the places it left alone, such as a link that still dials the old number or a global element. Ask for those separately.

Tool: [`replace-in-layout`](reference.md#divi4-mcpreplace-in-layout). To find the pages that hold a text, the client can use `wp_find_in_site`.

## Change or remove a setting everywhere on a page

- "On page 42, change the heading color #1a2b3c to our global green wherever it is set."
- "Remove the background images of all buttons on page 42, so they follow their preset."
- "Lock the header section of page 42."

A setting on an element wins over its preset. Removing it lets the element follow the preset again. The reply lists each change with the value before, and what it left alone.

A lock guards against mistakes in the Divi Builder. It does not keep out accounts that may unlock elements.

Tools: [`change-attributes`](reference.md#divi4-mcpchange-attributes), [`lock-elements`](reference.md#divi4-mcplock-elements).

## Reuse designs from the Divi Library

- "List the sections in the Divi Library."
- "Save the price table of page 42 to the Library as 'Price table'."
- "Add the Library section 'Price table' to the end of page 57."
- "Put all pricing sections of the Library into the category 'Pricing'."
- "Rename the Library item 'Price table' to 'Price table 2027'."
- "Move the Library item 'Old banner' to the Trash."
- "Make the contact section of page 42 global, and add it to pages 57 and 58."
- "Give page 57 its own copy of the contact section."

A normal item is copied into the page and is independent from then on. A **global** item stays linked: a later change of the item shows on every page that uses it. `mode: "replace"` puts the item in place of everything on the page.

A global item that is still in use does not go to the Trash. The message says where it is used.

Tools: [`list-library-items`](reference.md#divi4-mcplist-library-items), [`create-library-item`](reference.md#divi4-mcpcreate-library-item), [`apply-library-item`](reference.md#divi4-mcpapply-library-item), [`update-library-item`](reference.md#divi4-mcpupdate-library-item), [`change-global-element`](reference.md#divi4-mcpchange-global-element).

## Move a layout to another site

- "Export page 42 of the first site and import it on the second one. Show me first what it would add there."

The client needs a connection to both sites. The layout arrives as a Library item, and no page changes. Colors and presets that the second site has with other values get new IDs, so nothing changes there.

- **Images are not copied.** They keep loading from the first site until you upload them and change the addresses.
- **Fonts, menus, settings of the site and the custom CSS of the page** are not part of a layout.
- For a very large page, use Import & Export in the Divi Builder. The files fit both ways.

Tools: [`export-layout`](reference.md#divi4-mcpexport-layout), [`import-layout`](reference.md#divi4-mcpimport-layout), then [`apply-library-item`](reference.md#divi4-mcpapply-library-item).

## Colors and presets

- "List the global colors and presets of this site."
- "Make a global color for our green #1f7a4d and use it for all buttons on page 42."
- "Where is the green #1f7a4d used? I want to change it."
- "Make a preset 'Button / main' with this green, white text and rounded corners. Do not make it the default."

Every page that uses a color or preset changes with it. A preset that becomes the **default** changes all elements of that module that have no preset of their own, on the whole site. Ask first where it is used: [`inspect-styles`](reference.md#divi4-mcpinspect-styles) lists the pages, Library items and templates, with the number of elements in each.

### Turn a look that repeats into a preset

- "Which buttons on page 42 look the same without a preset?"
- "Make a preset 'Main button' from the first one and give it to all of them."

The page looks the same afterwards, but one preset now changes them all. An element that would look different is left alone and named.

Fonts, spacing, widths and custom CSS are set in presets. The skill [`divi4-ui-styling`](skills.md) has a set to start from.

Tools: [`update-global-colors`](reference.md#divi4-mcpupdate-global-colors), [`update-presets`](reference.md#divi4-mcpupdate-presets), [`style-elements`](reference.md#divi4-mcpstyle-elements), [`promote-styles`](reference.md#divi4-mcppromote-styles).

## Icons

- "Give the three blurbs on page 42 fitting icons."

Tools: [`find-icons`](reference.md#divi4-mcpfind-icons), then [`style-elements`](reference.md#divi4-mcpstyle-elements).

## Links within a page

- "Make the button in the first section of page 42 lead to the contact section."

The client gives the section an ID, such as `contact`, and links the button to `#contact`.

Tool: [`style-elements`](reference.md#divi4-mcpstyle-elements) with `css_id`.

## Dynamic content

- "Make a template for blog posts: title, date, featured image, then the text. Leave it off."
- "On page 42, show the title of the page in the first heading."

A bound field takes its value from the post each time the page is shown. Custom fields can be bound too. **Every visitor sees the value of a bound field**, so do not bind one that holds something private.

Tools: [`list-dynamic-content`](reference.md#divi4-mcplist-dynamic-content), [`set-dynamic-content`](reference.md#divi4-mcpset-dynamic-content).

## Show something only to some visitors

- "Show the second section of page 42 only until 15 March 2027."
- "Show this button only to visitors who are not signed in."

A condition hides an element. It is **not a protection**: the text can still be found in other ways, such as search. With a page cache or CDN, leave the page out of the cache, or visitors may see the wrong version.

Tool: [`set-display-conditions`](reference.md#divi4-mcpset-display-conditions).

## Headers, footers and templates

- "Create a template for the search page with its own footer. Leave it off."
- "Which pages does the template 'Landing pages' change? Turn it on."

A new template is turned off, so no page changes until you turn it on. An area you do not mention uses the layout of the **default template**, and editing that layout changes the whole site. Ask for "its own footer" when the footer is for these pages only.

### Try a new header before visitors see it

"Copy the template 'Shop', give the copy a new header and show it on draft page 88 only."

1. The AI copies the template. The copy is turned off and has its own layouts, so editing them changes no page. An area that uses the layout of the default template keeps sharing it, and the AI warns you: editing that layout changes the whole site.
2. It changes the header of the copy, sets the copy to be used on page 88 only, and turns it on. Open that page to look at it.
3. When you agree, the AI gives the template 'Shop' the header of the copy in one step, and moves the copy to the Trash. "Undo that" brings the old header back.

Tools: [`list-template-conditions`](reference.md#divi4-mcplist-template-conditions), [`create-template`](reference.md#divi4-mcpcreate-template), [`update-template`](reference.md#divi4-mcpupdate-template).

## Fonts, logo and other settings of the site

- "Which fonts and colors does this site use?"
- "Use Lora for all headings. Show me first what changes."
- "Page 42 still shows the old design. Clear its CSS."
- "Add our font from https://example.com/fonts/BrandSans-Regular.ttf and use it for headings."

A change here reaches every page at once, except modules and presets with a font of their own. Close the Theme Options and the Customizer first: they save all their settings, and the plugin does not notice when they are open.

The logo, navigation bar and social links show only where the theme's own header or footer is used. For a header made in the Theme Builder, change the template instead.

Tools: [`get-site-design`](reference.md#divi4-mcpget-site-design), [`update-site-design`](reference.md#divi4-mcpupdate-site-design), [`add-font`](reference.md#divi4-mcpadd-font), [`clear-css-cache`](reference.md#divi4-mcpclear-css-cache).

## Custom CSS of a page

- "Add CSS to page 42 that keeps the lines of the main heading balanced."

Use it for what modules and presets cannot do. WordPress keeps no revisions of this CSS. The reply holds the CSS from before, so ask for it back in the same conversation.

Tool: [`update-page-css`](reference.md#divi4-mcpupdate-page-css).

## Undo

| Change | How to undo it |
|---|---|
| Page, Library item or layout | Ask "Undo the last change on page 42", which uses `wp_list_revisions` and `wp_restore_revision`. Or use **Easy MCP AI → Change history** |
| Page that was replaced by a copy | The same. The title comes back too |
| Custom CSS of a page | Ask for the CSS from before in the same conversation. There are no revisions |
| Global color, preset, template, site setting, or name and categories of a Library item | Ask "Undo the last color change" or "Which changes did you make to presets this week?" |

Tools for the last row: [`list-site-changes`](reference.md#divi4-mcplist-site-changes) and [`undo-site-change`](reference.md#divi4-mcpundo-site-change). They reach back 30 days, or 50 changes, and cover what tools of this plugin changed. For a change made in Divi itself, use the history in Divi. The change history of Easy MCP AI lists changes of colors, presets and templates too, but cannot put them back. Library items and templates that went to the Trash can also be restored from there, as long as WordPress keeps them.

When the same color, preset or template was changed again later, undo the later change first.

## Remove unused colors and presets

- "Which global colors are not used anywhere? Remove them."

The AI removes one at a time, and only when no page, Library item, template or preset uses it, the Trash included. A removal can be undone for 30 days.

Tool: [`remove-unused-styles`](reference.md#divi4-mcpremove-unused-styles).
