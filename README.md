# divi4-mcp

A WordPress plugin that extends [Easy MCP AI](https://wordpress.org/plugins/easy-mcp-ai/) with the Divi 4 operations it does not have yet, registered through the WordPress Abilities API.

**Status:** scope only. There is no code to install yet. [Installation and usage](docs/getting-started.md) ([Tiếng Việt](docs/getting-started.vi.md)) covers what already works with Easy MCP AI alone.

## How it fits together

```
Claude Code / Codex  ->  Easy MCP AI (unmodified)  ->  divi4-mcp (abilities)  ->  Divi 4
```

- Easy MCP AI handles connections, sign-in and permissions, and edits modules on Divi 4 pages.
- This plugin builds on Easy MCP AI and requires it. It reuses that plugin's connection, sign-in, permissions and module editing, and registers abilities for what is missing.
- It extends Easy MCP AI from the outside instead of forking it, so Easy MCP AI keeps receiving its own updates. Any GPL code reused from it will be credited in the source.
- Easy MCP AI decides which abilities an AI client sees. By default, new abilities that write start switched off.

## Scope

Compared with Easy MCP AI 2.9.1 by reading its source. Reading, editing and the missing section and row inserts were also confirmed on a running site.

| Task on Divi 4 | Easy MCP AI | divi4-mcp |
|---|---|---|
| Read the page tree and module fields | Yes | - |
| Edit, add, remove, move and duplicate modules | Yes | - |
| Start a new page, insert new sections and rows | No | Planned |
| Apply a Divi Library item to a page, save a page as an item | No | Planned |
| Create and assign Theme Builder templates | No (lists templates, edits layouts) | Planned |
| Global colors and presets | No (Divi 5 only) | Planned |
| Skills that teach an AI client to work with Divi 4 | No | Planned |

Out of scope: Canvas, Loop Builder, Interactions, Components and Design Variables, which exist only in Divi 5, and converting Divi 4 content to Divi 5.

## Planned requirements

- WordPress 6.9 or later (Abilities API)
- Divi 4.27.9
- PHP 7.4 or later
- Easy MCP AI

## Checks done before writing code

Run on 30 December 2026 on a local multisite: WordPress 7.2, PHP 8.2, Divi 4.27.9, Easy MCP AI 2.9.1.

- [x] `wp_list_layout_elements` with builder `divi4` also returns modules from third-party plugins.
- [x] Easy MCP AI lists and runs a sample ability registered by another plugin.
- [x] Editing one field of a third-party module leaves the rest of the page byte-for-byte the same, and a revision restores the original.
- [x] An edit based on an outdated read is refused, and a token from one site is rejected on another.

## Rules for writes

- Every write supports a dry run and checks both WordPress capabilities and the Divi Role Editor.
- A write is refused when the layout changed since it was read. Earlier versions can be restored from revisions.
- Shortcodes outside the change stay byte-for-byte the same.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).

This is an independent project. It is not affiliated with or endorsed by Elegant Themes, Themeisle or Easy MCP AI. Divi is a trademark of Elegant Themes.
