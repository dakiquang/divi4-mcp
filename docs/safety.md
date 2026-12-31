# Permissions and safety

[Documentation](../README.md#documentation)

An AI client can make mistakes. This page says what the plugin checks, and what it cannot protect.

## Three locks

A tool runs only when all three allow it:

1. **Easy MCP AI:** the tool is on under **Tools**, and the token or sign-in includes it.
2. **WordPress:** the user of the AI has the permission in the table below, and may edit the page in question.
3. **Divi Role Editor:** the role of that user has the matching right.

| Ability | WordPress permission |
|---|---|
| `create-page` | Create posts of that type |
| `add-section`, `add-row`, `replace-in-layout`, `change-attributes`, `lock-elements`, `apply-library-item`, `style-elements`, `list-dynamic-content`, `set-dynamic-content`, `set-display-conditions`, `update-page-css`, `export-layout` | Edit the page |
| `promote-styles` | Edit the page, and `switch_themes` for a new preset |
| `change-global-element` | Edit the page, and create Library items for `make_global` |
| `import-layout` | Create Library items, and `switch_themes` when the layout brings new colors or presets |
| `find-icons` | `edit_posts` |
| `add-font` | `upload_files` |
| `create-library-item` | Edit the page, create Library items |
| `update-library-item` | Edit the Library item, and delete it for the Trash |
| `list-library-items`, `list-global-colors`, `list-presets`, `inspect-styles` | `edit_posts`. `inspect-styles` names only posts this account may edit and counts the others |
| `get-site-design` | `edit_posts`. Integration code only with `manage_options` and `unfiltered_html` |
| `clear-css-cache` | Edit the page, or `edit_theme_options` for the whole site |
| `update-global-colors`, `update-site-design` | `edit_theme_options` |
| `update-presets` | `switch_themes` |
| `list-template-conditions`, `create-template`, `update-template` | `edit_others_posts` and `edit_theme_options` |
| `list-site-changes`, `undo-site-change` | What a change of that kind needs. For a preset that is `switch_themes`, also when it was removed |
| `remove-unused-styles` | `edit_theme_options`, and `switch_themes` for a preset |

With WordPress's standard roles, editors can work on pages and the Library but cannot change colors, presets or templates.

## What every write does

- **Dry run.** With `dry_run: true` the call is checked and returns the planned result without saving. An open builder shows up as a warning.
- **Version check.** A change of something that exists needs the `version` of the last read. It is refused when something changed since, so it does not overwrite a change the AI has not seen. Tools that only add something, such as `import-layout` and `add-font`, take no version and replace nothing.
- **All or nothing.** A refused call changes no layout.
- **Nothing else is touched.** Shortcodes outside the change stay the same, byte for byte. WordPress itself may rewrite characters such as `&` for an account without `unfiltered_html`; the reply then warns that the stored layout differs.
- **A way back.** Edits of pages can be undone from revisions. Changes of colors, presets, templates, site settings and the names and categories of Library items are remembered for 30 days, and nothing is changed when the present values cannot be saved first. Two things have no such memory: the custom CSS of a page, which the reply returns as it was, and a font, which you remove in the Divi Builder. See [Undo](usage.md#undo).

New pages are saved as drafts and new templates are turned off.

## Ask a person first

With approvals turned on in Easy MCP AI, a call waits until a person approves it, and nothing is saved before that. The site-wide setting covers the tools marked as destructive in the [tool reference](reference.md). To be asked for another tool as well, such as `replace-in-layout`, choose **Require approval** for it under **Easy MCP AI → Tools**.

## Open builders

A Divi builder holds its own copy of the page, and of all colors and presets, and saves it over newer ones. Divi does not tell WordPress that a page is open in a builder. This plugin does, so that:

- an edit with a tool of this plugin is refused while anyone has the page open
- an edit with `wp_update_page_layout` of Easy MCP AI is refused while another user has it open, and so is putting a copy in its place with `wp_republish_post`
- a change of colors or presets is refused while any Divi page or the Theme Builder is open
- a change of templates is refused while anyone has the Theme Builder open

After a builder is closed, wait about 3 minutes.

It does not notice:

- a builder that nobody has touched for an hour. Reload that tab before you save there
- for `wp_update_page_layout` and `wp_republish_post`, a page that is open under the AI's own user. This is why the AI needs [its own user](connecting-clients.md#create-a-user-for-the-ai)
- an open Theme Builder on a site where the Theme Builder was never saved. Close it before the AI creates the first template
- open Theme Options or an open Customizer. Close them before the AI changes fonts, the logo or other settings of the site, or they save their old values over the new ones

## What is not protected

- **Published pages.** An edit goes live at once. Let the AI [work on a copy](usage.md#change-a-published-page-through-a-copy), or ask for a dry run first.
- **A page that is edited while its copy waits.** `wp_republish_post` puts the copy in its place and does not warn about the newer edit. A revision keeps it.
- **Changes that reach many pages.** A global color, a preset, a global Library item or a template changes every page that uses it. For colors and presets, [`inspect-styles`](reference.md#divi4-mcpinspect-styles) lists them.
- **Caches.** The plugin clears Divi's own cache only, and WordPress tells other plugins as for any saved page. A cache plugin or CDN may keep showing the old page.
- **Display conditions.** They hide an element, but its text stays on the site and can be found, for example by search. A page cache or CDN may show the version made for somebody else.
- **Dynamic content.** Everybody who sees a page sees the custom fields bound on it. Fields whose names start with `_` are refused.
- **Imported layouts.** They can hold code, and images that load from the other site. The reply warns of both. Import only files you trust.
- **What the AI reads.** Text on a page, such as a comment or a form entry, can contain instructions meant for the AI. Turn on only the tools a job needs, and check changes before you publish.
- **Other tools.** Easy MCP AI has many tools beyond Divi. See [Limit its tools](installation.md#limit-its-tools).

### Personal data

WordPress plugins often keep orders and form entries as posts, and some reading tools of Easy MCP AI reach every kind of post. In our tests on a local site, with an administrator account:

- `wp_find_in_site` found text in WooCommerce orders and in entries of a contact form plugin
- `wp_get_cpt_item` opened a form entry. The reply had no title or text, but its slug came from the subject
- `wp_get_page_layout` returned the title of a form entry when it was given the ID

The first two can be switched off without losing anything for Divi work. `wp_get_page_layout` is needed to read pages. Before you connect a client to a site with personal data, try the tools with a made-up entry.

All calls are listed in the audit log of Easy MCP AI while it is on.
