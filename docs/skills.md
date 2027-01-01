# Skills

[Documentation](../README.md#documentation)

A skill is a folder with instructions that an AI client reads when a task calls for it. The tools work without skills, but the client then has to find out the order of the steps and the form of the values by itself.

| Skill | What it teaches | When it helps |
|---|---|---|
| [`divi4`](../skills/divi4/SKILL.md) | The tools, their order and their rules | Every job on Divi 4 |
| [`divi4-workflows`](../skills/divi4-workflows/SKILL.md) | The steps of larger jobs. One file for each: redesign, phones, contact form, building after an example, blog and product templates, conditions, checking, problems | Jobs that take more than one or two edits |
| [`divi4-ui-styling`](../skills/divi4-ui-styling/SKILL.md) | A consistent style from global colors and presets: type, buttons, cards, spacing, phones, hover. Maps Tailwind and shadcn/ui terms to Divi 4 | Styling a page or a site |
| [`divi4-ui-ux-pro-max`](../skills/divi4-ui-ux-pro-max/SKILL.md) | Choosing colors, fonts, style and page structure, and reviewing a page | When the look is still open |

The others build on `divi4`, so install that one in any case.

## Install

The skills are in the folder `skills` of the repository and of the plugin ZIP. Copy the folders into the skills folder of your client.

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

To use them in one project only, copy them to `.claude/skills` (Claude Code) or `.agents/skills` (Codex) of that project instead. After an update of Divi 4 MCP, copy the folders again.

`divi4-ui-ux-pro-max` searches a local library with a script that needs Python 3 on the computer where the client runs. It uses no network.

To install nothing in the clients, [let the site hand out the skills](ai-clients.md#let-the-site-hand-out-the-skills).

## Use

Claude Code and Codex pick a skill by its description. You can also name it. In Codex, `$divi4` at the start of a request calls the skill directly.

- "Use divi4-ui-ux-pro-max to suggest colors and fonts for a small law firm. Do not change the site yet."
- "Use divi4-ui-styling to make presets for headings, text and buttons from the colors of this site."
- "Use divi4-workflows to make page 42 work on phones. Work on a copy."
- "Review page 42 with divi4-ui-ux-pro-max and list the problems by importance."

The library matches words and does not know the business. Treat its results as suggestions, and decide on colors and fonts yourself before the AI changes them on the site.

## Rules for one site

Rules of your site, such as "headings are never in capitals" or "ask before you touch the header", do not belong in these skills: they would be lost with the next copy.

- **In the project of the client:** write them into the `CLAUDE.md` (Claude Code) or `AGENTS.md` (Codex) of the folder you work in. This is enough for one person or one team with a shared folder.
- **On the site:** Easy MCP AI can hand out skills to every client that connects, through its tool `wp_get_skill`. A developer names the folder in a small plugin or must-use plugin:

```php
add_filter( 'easy_mcp_ai_skills_directory', function () {
	return WP_CONTENT_DIR . '/ai-skills';
} );
```

Each skill is a folder with a `SKILL.md`, as in this repository. In Easy MCP AI 2.9.1 this folder takes the place of the skills that come with that plugin, and only text files are allowed, so `divi4-ui-ux-pro-max` with its scripts is left out. The other three were read without problems. Copy them into this folder too if the clients should get them from the site. Check with your client that `wp_get_skill` lists them. Write nothing secret into a skill: every connected client can read it.

## Source and license

The data and scripts in `divi4-ui-ux-pro-max` are unmodified copies from [ui-ux-pro-max-skill](https://github.com/nextlevelbuilder/ui-ux-pro-max-skill) under the MIT License. [NOTICE.md](../skills/divi4-ui-ux-pro-max/NOTICE.md) names the version and what was left out. The rest is part of this project, under GPL-2.0-or-later.
