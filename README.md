# Divi 4 MCP

[![Latest release](https://img.shields.io/github/v/release/dakiquang/divi4-mcp)](https://github.com/dakiquang/divi4-mcp/releases/latest)
[![Check](https://github.com/dakiquang/divi4-mcp/actions/workflows/check.yml/badge.svg)](https://github.com/dakiquang/divi4-mcp/actions/workflows/check.yml)
[![License: GPL-2.0-or-later](https://img.shields.io/badge/license-GPL--2.0--or--later-blue)](LICENSE)

Let AI clients such as Claude Code build and edit Divi 4 websites: pages, sections, Library items, global colors, presets and Theme Builder templates.

Divi 4 MCP is a WordPress plugin. It extends [Easy MCP AI](https://wordpress.org/plugins/easy-mcp-ai/), a free MCP server for WordPress, with the Divi 4 operations that plugin does not have.

**[Installation](docs/installation.md)** · **[Connect a client](docs/connecting-clients.md)** · **[Usage](docs/usage.md)** · **[Examples](docs/examples.md)** · **[Tool reference](docs/reference.md)** · **[Skills](#skills)** · **[Tiếng Việt](docs/getting-started.vi.md)**

> [!IMPORTANT]
> This is an early release. The tools that write were tested on a local multisite only. On a live site, only the tools of version 0.1.1 that list or read have been run. Start on a staging site and keep a backup.

## What you can ask for

- "Create a draft page 'About us' with a large header, three columns with our values and a contact button."
- "Change our phone number everywhere on page 42. Work on a copy and give me a preview link."
- "Save the price table of page 42 to the Library and add it to page 57."
- "Make a global color for our green and use it for all buttons on page 42."
- "Create a template for the search page with its own footer. Leave it off."
- "Try a new menu in the header on a copy of the template, and show it to me on a draft page first."
- "Use Lora for all headings of the site. Show me first what changes."
- "Which global colors are not used anywhere? Remove them."
- "Undo the color change you made yesterday."

## Features

| Task on Divi 4 | Easy MCP AI alone | With Divi 4 MCP |
|---|---|---|
| Read the page tree and module fields | Yes | Yes |
| Edit, add, remove, move and duplicate modules | Yes | Yes |
| Work on a copy of a published page, preview it, put it live | Yes | Yes |
| Replace a text or an image everywhere on a page | No | Yes |
| Start a new page, add empty sections and rows | No | Yes |
| Use Divi Library items, save a page or a part of it as an item | No | Yes |
| Create, copy, assign and switch Theme Builder templates | No (lists templates, edits layouts) | Yes |
| Global colors and presets | No (Divi 5 only) | Yes |
| Find where a global color or preset is used, remove unused ones | No | Yes |
| Undo a change of colors, presets, templates or site settings | No | Yes, for 30 days |
| Change the fonts, logo and social links of the site | No | Yes |
| Dynamic content, display conditions, icons | No | Yes |
| Turn repeated styles into a preset, take settings off elements | No | Yes |
| Custom CSS of a page, own fonts | No | Yes |
| Make elements global, move a layout to another site | No | Yes |
| Skills that teach an AI client to work with Divi 4 | No | [Yes, four](#skills) |

Compared with Easy MCP AI 2.9.1.

Every tool that writes has a dry run, checks WordPress permissions and the Divi Role Editor, and refuses to save over a change it has not seen. New pages are drafts and new templates are turned off. [More on permissions and safety](docs/safety.md)

## Requirements

| | Minimum | Tested with |
|---|---|---|
| WordPress | 6.9 | 7.2, multisite. Reading only: 7.1 |
| PHP | 7.4 | 8.2. Versions 7.4 to 8.4 are checked for syntax |
| Divi | 4 (theme or child theme) | 4.27.9 |
| Easy MCP AI | - | 2.9.1 |
| AI client | - | Claude Code 2.1.351, Codex CLI 0.160.0 |

On a site with Divi 5 the plugin adds no tools.

## Quick start

1. Install and activate **Easy MCP AI**, limit its tools and click **Save changes**. Do this first: it makes the tools that write start switched off.
2. Download [`divi4-mcp.zip`](https://github.com/dakiquang/divi4-mcp/releases/latest) and upload it under **Plugins → Add New Plugin → Upload Plugin**. Activate it.
3. Open **Easy MCP AI → Tools** and turn on the Divi 4 tools you need.
4. Connect your AI client and add the [skills](#skills).
5. Ask: "Read page 42 and list its sections and modules."

The [installation guide](docs/installation.md) explains each step.

Already installed? WordPress does not announce new versions of this plugin. [How to update](docs/installation.md#update)

## How it works

```
AI client  ──MCP──▶  Easy MCP AI  ──▶  Divi 4 MCP  ──▶  Divi 4
                     connection,        abilities
                     sign-in,
                     permissions,
                     module editing
```

Easy MCP AI handles connections, sign-in and permissions, and edits modules. Divi 4 MCP registers what is missing through the WordPress [Abilities API](https://developer.wordpress.org/apis/abilities-api/), and Easy MCP AI offers those abilities to the client as tools.

It extends Easy MCP AI from the outside and is not a fork, so Easy MCP AI keeps receiving its own updates. If an update removes something this plugin needs, writes stop with a message instead of guessing.

## Tools

| Area | Abilities |
|---|---|
| Pages | [`create-page`](docs/reference.md#divi4-mcpcreate-page), [`add-section`](docs/reference.md#divi4-mcpadd-section), [`add-row`](docs/reference.md#divi4-mcpadd-row), [`replace-in-layout`](docs/reference.md#divi4-mcpreplace-in-layout), [`change-attributes`](docs/reference.md#divi4-mcpchange-attributes), [`lock-elements`](docs/reference.md#divi4-mcplock-elements), [`update-page-css`](docs/reference.md#divi4-mcpupdate-page-css) |
| Dynamic content and conditions | [`list-dynamic-content`](docs/reference.md#divi4-mcplist-dynamic-content), [`set-dynamic-content`](docs/reference.md#divi4-mcpset-dynamic-content), [`set-display-conditions`](docs/reference.md#divi4-mcpset-display-conditions), [`find-icons`](docs/reference.md#divi4-mcpfind-icons) |
| Divi Library | [`list-library-items`](docs/reference.md#divi4-mcplist-library-items), [`apply-library-item`](docs/reference.md#divi4-mcpapply-library-item), [`create-library-item`](docs/reference.md#divi4-mcpcreate-library-item), [`update-library-item`](docs/reference.md#divi4-mcpupdate-library-item), [`change-global-element`](docs/reference.md#divi4-mcpchange-global-element) |
| Between sites | [`export-layout`](docs/reference.md#divi4-mcpexport-layout), [`import-layout`](docs/reference.md#divi4-mcpimport-layout) |
| Colors and presets | [`list-global-colors`](docs/reference.md#divi4-mcplist-global-colors), [`update-global-colors`](docs/reference.md#divi4-mcpupdate-global-colors), [`list-presets`](docs/reference.md#divi4-mcplist-presets), [`inspect-styles`](docs/reference.md#divi4-mcpinspect-styles), [`update-presets`](docs/reference.md#divi4-mcpupdate-presets), [`style-elements`](docs/reference.md#divi4-mcpstyle-elements), [`promote-styles`](docs/reference.md#divi4-mcppromote-styles) |
| Theme Builder | [`list-template-conditions`](docs/reference.md#divi4-mcplist-template-conditions), [`create-template`](docs/reference.md#divi4-mcpcreate-template), [`update-template`](docs/reference.md#divi4-mcpupdate-template) |
| Site design | [`get-site-design`](docs/reference.md#divi4-mcpget-site-design), [`update-site-design`](docs/reference.md#divi4-mcpupdate-site-design), [`add-font`](docs/reference.md#divi4-mcpadd-font), [`clear-css-cache`](docs/reference.md#divi4-mcpclear-css-cache) |
| Undo and clean up | [`list-site-changes`](docs/reference.md#divi4-mcplist-site-changes), [`undo-site-change`](docs/reference.md#divi4-mcpundo-site-change), [`remove-unused-styles`](docs/reference.md#divi4-mcpremove-unused-styles) |

## Skills

A skill is a folder with instructions that the AI client reads when a task calls for it. The tools work without skills, but the client then often guesses field names and needs more attempts.

| Skill | What it teaches | Example |
|---|---|---|
| [`divi4`](skills/divi4/SKILL.md) | The tools, their order and their rules. The others build on it, so always install it | "Add a section with two columns below the second section of page 42." |
| [`divi4-workflows`](skills/divi4-workflows/SKILL.md) | The steps of larger jobs: a redesign, a contact form, a blog or product template, a page for phones, a layout on another site, checking a page | "Use divi4-workflows to make a template for our blog posts. Leave it off." |
| [`divi4-ui-styling`](skills/divi4-ui-styling/SKILL.md) | A consistent style from global colors and presets, also from a design described in Tailwind or shadcn/ui terms | "Use divi4-ui-styling to make presets for headings, text and buttons from the colors of this site." |
| [`divi4-ui-ux-pro-max`](skills/divi4-ui-ux-pro-max/SKILL.md) | Choosing colors, fonts and page structure from a searchable library, and reviewing a page | "Use divi4-ui-ux-pro-max to suggest colors and fonts for a small law firm. Do not change the site yet." |

Install them on the computer where the AI client runs, not in WordPress. Get the files:

```bash
git clone --depth 1 https://github.com/dakiquang/divi4-mcp.git
```

For Claude Code:

```bash
mkdir -p ~/.claude/skills && cp -R divi4-mcp/skills/divi4* ~/.claude/skills/
```

For Codex:

```bash
mkdir -p ~/.agents/skills && cp -R divi4-mcp/skills/divi4* ~/.agents/skills/
```

Start a new session. Both pick a skill by themselves when a task fits; name the skill to be sure. `divi4-ui-ux-pro-max` needs Python 3 for its search.

The [skills guide](docs/skills.md) covers installing for one project, updating and where the data comes from.

## Documentation

| Guide | What it covers |
|---|---|
| [Installation](docs/installation.md) | Install, turn tools on, multisite, update, remove |
| [Connect a client](docs/connecting-clients.md) | A user for the AI, browser sign-in, API tokens, Claude Code, Codex |
| [Usage](docs/usage.md) | Pages, Library, colors, presets, templates, site settings and undo, with examples |
| [Examples](docs/examples.md) | Ten whole jobs with every call, the check and the undo |
| [How an AI client finds the tools](docs/ai-clients.md) | Names, tool search, tools that are easily mixed up, and what to do when the client picks the wrong one |
| [Tool reference](docs/reference.md) | Every ability with its parameters, permission and reply |
| [Skills](docs/skills.md) | What the four skills teach and how to install them |
| [Permissions and safety](docs/safety.md) | Who may do what, what is refused and what is not protected |
| [Troubleshooting](docs/troubleshooting.md) | Messages, causes and solutions |
| [AGENTS.md](AGENTS.md) | Where an AI agent should start reading in this repository |
| [Changelog](CHANGELOG.md) | Changes in each version |
| [Hướng dẫn tiếng Việt](docs/getting-started.vi.md) | Installation and usage in Vietnamese |

## Limitations

- Specialty sections cannot be created, only duplicated.
- A global color or preset can be removed only when nothing uses it. Templates and Library items only go to the Trash, which WordPress empties after 30 days. The four colors from the Customizer are read-only.
- The default template of the Theme Builder cannot be changed.
- Text and images are replaced on one page per call.
- Values for phones and tablets, corners, borders and shadows are set in a preset, not on a single element.
- Canvas, Loop Builder, Interactions, Components and Design Variables exist only in Divi 5 and are out of scope. So is converting Divi 4 content to Divi 5.

## Support and contributing

Report bugs and suggest features in the [issues](https://github.com/dakiquang/divi4-mcp/issues). Say which versions of WordPress, Divi, Easy MCP AI and Divi 4 MCP you use, and leave out tokens and customer data. For questions about connecting or signing in, see [Easy MCP AI](https://wordpress.org/plugins/easy-mcp-ai/) first.

[CONTRIBUTING.md](CONTRIBUTING.md) explains how to run the tests and send a change.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).

`skills/divi4-ui-ux-pro-max` contains data and scripts from [ui-ux-pro-max-skill](https://github.com/nextlevelbuilder/ui-ux-pro-max-skill), Copyright (c) 2024 Next Level Builder, under the [MIT License](skills/divi4-ui-ux-pro-max/LICENSE.txt).

This is an independent project. It is not affiliated with or endorsed by Elegant Themes, Themeisle or Easy MCP AI. Divi is a trademark of Elegant Themes.
