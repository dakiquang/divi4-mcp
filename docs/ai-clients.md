# How an AI client finds the tools

[Documentation](../README.md#documentation) · [Connect a client](connecting-clients.md) · [Examples](examples.md) · [Skills](skills.md)

A client that picks the wrong tool, or says that Divi cannot be edited, has usually not seen the right tool. This page explains what a client sees and what you can do. It is written for people and for AI clients.

## For an AI client: start here

1. The Divi 4 tools start with `wp_ability_divi4_mcp_`. If your client searches for tools, search for `divi4` and a word of the task, such as `divi4 template`.
2. If the site or your client offers the skill `divi4`, read it before the first edit. On the site, `wp_get_skill` lists the skills.
3. Read before you write: `wp_get_page_layout` returns the `version` that every edit needs.
4. If a tool is missing, call `wp_list_disabled_tools` with a few words of the task. Tell the person what to turn on. Do not write `post_content` instead.
5. Follow a [complete example](examples.md) when one fits.

## Names

The [reference](reference.md) and the messages of the plugin use the short name of the ability. The client sees a longer one:

| Where | Name |
|---|---|
| Reference, messages, **Easy MCP AI → Tools** | `divi4-mcp/replace-in-layout`, or only `replace-in-layout` |
| Tool of the site | `wp_ability_divi4_mcp_replace_in_layout` |
| In Claude Code, with a server called `my-divi-site` | `mcp__my-divi-site__wp_ability_divi4_mcp_replace_in_layout` |

To get the tool name, write `wp_ability_divi4_mcp_` and then the short name with `_` instead of `-`.

## What the client sees

| Client | At the start | Later |
|---|---|---|
| Claude Code | The names of the tools and the instructions of the server | It searches by name and description, and loads the tools it finds |
| A client without tool search | All names, descriptions and parameters | The same |

Claude Code [documents this](https://code.claude.com/docs/en/mcp#scale-with-mcp-tool-search) for its tool search, which is on by default. Codex [reads the instructions of the server](https://developers.openai.com/codex/mcp) too. Both pages were read on 1 January 2027.

- **The instructions come from Easy MCP AI.** In version 2.9.1 they do not mention Divi unless the site [hands out the skills](#let-the-site-hand-out-the-skills).
- **The list is long.** With everything on, the two plugins had about 170 tools on our test site. The 35 of this plugin take about 55,000 characters, which matters for a client that loads them all.

## Help the client to choose

Start with the first two. They cost the least.

### Name Divi and the page

"Change the footer" can mean many things. "Change the footer of this Divi site: 2026 becomes 2027" leads to the right search.

### Install the skills

A [skill](skills.md) tells the client when to use which tool, and in which order.

### Turn off what the job does not need

Fewer tools leave less to confuse. Turn them off for everybody under **Easy MCP AI → Tools**, or give the client a **Custom** token with the tools it needs. Codex can also limit them in `~/.codex/config.toml`:

```toml
[mcp_servers.my-divi-site]
enabled_tools = ["wp_get_page_layout", "wp_list_layout_elements", "wp_update_page_layout", "wp_list_disabled_tools", "wp_ability_divi4_mcp_replace_in_layout"]
```

Add that line to the section `codex mcp add` wrote. We have not tested this setting ourselves.

### Write it into your project

Put this into the `CLAUDE.md` (Claude Code) or `AGENTS.md` (Codex) of the folder you work in:

```markdown
## Website

- The site runs Divi 4. Edit it only through the MCP server `my-divi-site`.
- Use the skill `divi4`. Tools for Divi start with `wp_ability_divi4_mcp_`; modules are edited with `wp_update_page_layout`.
- Change a published page on a copy, and show me the preview link before it goes live.
- Do a dry run before changing colors, presets or templates, and tell me which pages change.
- If a tool is missing, call `wp_list_disabled_tools` and tell me what to turn on.
```

### Let the site hand out the skills

Then nobody has to install them, and the instructions of the server mention Divi from the start. A developer adds this to a must-use plugin, such as `wp-content/mu-plugins/divi4-skills.php`:

```php
<?php
add_filter( 'easy_mcp_ai_skills_directory', function () {
	return WP_PLUGIN_DIR . '/divi4-mcp/skills';
} );
```

With Easy MCP AI 2.9.1, `wp_get_skill` then lists `divi4`, `divi4-workflows` and `divi4-ui-styling`. They follow every update of the plugin.

- **They take the place of the skills that come with Easy MCP AI.** Leave this out if you use those.
- `divi4-ui-ux-pro-max` is left out, because it contains scripts. Install it in the client.
- To add rules of your own, use [a folder of your own](skills.md#rules-for-one-site) and copy these three into it.

## Tools that are easily mixed up

| Task on a Divi 4 page | Use | Not |
|---|---|---|
| Create a page to edit in Divi | `…create_page` | `wp_create_page`, which makes a page without a Divi layout |
| Change one module | `wp_update_page_layout` | `wp_update_page` with `content`, which replaces the whole layout |
| Replace a text everywhere on a page | `…replace_in_layout` | `wp_replace_in_post`, which refuses pages built with Divi |
| Change a header or footer | `…list_template_conditions`, then `wp_update_page_layout` with the ID of the layout | The page, which does not hold them |
| Change fonts of the whole site | `…update_site_design` | `wp_get_global_styles`, which is for block themes |
| Give a module a preset, a global color or an icon | `…style_elements` | `wp_update_page_layout`, which refuses presets and global colors |
| Change a style that many elements share | `…update_presets` | `…style_elements` on each of them |
| Take old settings off elements | `…change_attributes` | `…replace_in_layout`, which changes texts and images only |
| CSS for one page | `…update_page_css` | `wp_get_custom_css` and its counterpart, which are for the whole site |
| Undo an edit of a page | `wp_list_revisions`, `wp_restore_revision` | `…undo_site_change`, which knows colors, presets, templates and settings |

`…` stands for `wp_ability_divi4_mcp_`.

## When it still goes wrong

| What the client does | What to do |
|---|---|
| Says it cannot edit Divi | Ask: "Search your tools for divi4." If nothing comes up, see [A tool is missing](troubleshooting.md#a-tool-is-missing) |
| Calls a tool that does not exist, such as `replace-in-layout` | Point it to [Names](#names) |
| Guesses field names and is refused | Ask it to look them up with `wp_list_layout_elements` and `builder: "divi4"` |
| Writes HTML or shortcodes into the page | Stop it, restore the revision, and ask it to read the skill `divi4` first |
| Does not see a tool you have just turned on | Reconnect, or start a new conversation |
