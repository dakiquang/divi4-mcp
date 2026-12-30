# divi4-mcp

A WordPress plugin that extends [Easy MCP AI](https://wordpress.org/plugins/easy-mcp-ai/) with the Divi 4 operations it does not have yet, registered through the WordPress Abilities API.

**Status:** 0.1.0, tested on a local multisite and not yet on a live site. Start on a staging site.

[Installation and usage](docs/getting-started.md) ([Tiếng Việt](docs/getting-started.vi.md)) · [Changelog](CHANGELOG.md)

## How it fits together

```
Claude Code / Codex  ->  Easy MCP AI (unmodified)  ->  divi4-mcp (abilities)  ->  Divi 4
```

- Easy MCP AI handles connections, sign-in and permissions, and edits modules on Divi 4 pages.
- This plugin builds on Easy MCP AI and requires it. It reuses that plugin's connection, sign-in, permissions and module editing, and registers abilities for what is missing.
- It extends Easy MCP AI from the outside instead of forking it, so Easy MCP AI keeps receiving its own updates. If an update removes something this plugin needs, its writes stop with a message instead of guessing.
- Easy MCP AI decides which abilities an AI client sees. Abilities that write start switched off when this plugin is added after Easy MCP AI has been set up. See [Turn the tools on](docs/getting-started.md#turn-the-tools-on).

## Scope

Compared with Easy MCP AI 2.9.1.

| Task on Divi 4 | Easy MCP AI | divi4-mcp |
|---|---|---|
| Read the page tree and module fields | Yes | - |
| Edit, add, remove, move and duplicate modules | Yes | - |
| Start a new page, insert new sections and rows | No | Yes |
| Apply a Divi Library item to a page, save a page as an item | No | Yes |
| Create and assign Theme Builder templates | No (lists templates, edits layouts) | Yes |
| Global colors and presets | No (Divi 5 only) | Yes |
| Skill that teaches an AI client to work with Divi 4 | No | [Yes](skills/divi4/SKILL.md) |

Out of scope: Canvas, Loop Builder, Interactions, Components and Design Variables, which exist only in Divi 5, and converting Divi 4 content to Divi 5.

## Requirements

- WordPress 6.9 or later (Abilities API)
- Divi 4, or a child theme of it. Tested with 4.27.9
- PHP 7.4 or later. Tested on 8.2; other versions are only checked for syntax
- Easy MCP AI. Tested with 2.9.1

On a site with Divi 5 the plugin adds no tools.

## Abilities

The user the AI signs in as needs the WordPress permission below, the right to edit the page in question, and the matching rights in the Divi Role Editor.

| Ability | What it does | WordPress permission |
|---|---|---|
| `divi4-mcp/create-page` | Creates a draft page from sections and rows | Create posts of that type |
| `divi4-mcp/add-section`, `divi4-mcp/add-row` | Adds empty sections or rows, also to an empty page | Edit the page |
| `divi4-mcp/list-library-items` | Lists saved layouts, sections, rows and modules | `edit_posts` |
| `divi4-mcp/apply-library-item` | Adds a Library item to a page, or replaces the page with it | Edit the page |
| `divi4-mcp/create-library-item` | Saves a page or a part of it to the Library | Edit the page, create Library items |
| `divi4-mcp/list-global-colors`, `divi4-mcp/list-presets` | Lists global colors or presets | `edit_posts` |
| `divi4-mcp/update-global-colors` | Adds or changes global colors | `edit_theme_options` |
| `divi4-mcp/update-presets` | Adds or changes presets, or sets a default | `switch_themes` |
| `divi4-mcp/style-elements` | Gives elements of a page a preset or a global color | Edit the page |
| `divi4-mcp/list-template-conditions` | Lists templates and where they can be used | `edit_others_posts`, `edit_theme_options` |
| `divi4-mcp/create-template` | Creates a template that is turned off | Same |
| `divi4-mcp/update-template` | Changes a template, or turns it on or off | Same |

## Rules for writes

- Every write supports a dry run and checks both WordPress capabilities and the Divi Role Editor.
- A write is refused when the layout changed since it was read. Earlier versions can be restored from revisions.
- Shortcodes outside the change stay byte-for-byte the same. WordPress itself may rewrite characters such as `&` for an account without `unfiltered_html`; the reply then warns that the stored layout differs.
- Divi does not tell WordPress that a page is open in one of its builders. This plugin does, so an edit is refused while another user has the page open. Changes to colors and presets are refused while any Divi page is open, because the builder would save its own copy over them. A builder that nobody touches for an hour stops reporting itself and no longer counts as open.

## Limits

- Specialty sections cannot be created, only duplicated.
- Global colors and presets cannot be deleted. The four colors from the Customizer are read-only.
- The default template of the Theme Builder and its layouts' assignment cannot be changed. Templates cannot be deleted.
- On a site whose Theme Builder was never saved, an open Theme Builder is not noticed. Close it before the AI creates the first template.
- A cache plugin or CDN may keep showing the old page after a change. The plugin clears Divi's own cache only, and WordPress tells other plugins as for any saved page.

## Tests

The tests need Divi, which is commercial, so they do not run on GitHub. On a disposable site with Divi 4 and Easy MCP AI active:

```bash
wp eval-file wp-content/plugins/divi4-mcp/tests/run.php --url=<site>
```

Last run on 30 December 2026: WordPress 7.2, PHP 8.2, Divi 4.27.9, Easy MCP AI 2.9.1, on two sites of a multisite network.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).

This is an independent project. It is not affiliated with or endorsed by Elegant Themes, Themeisle or Easy MCP AI. Divi is a trademark of Elegant Themes.
