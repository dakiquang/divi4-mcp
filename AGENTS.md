# For AI agents

Divi 4 MCP is a WordPress plugin. It adds Divi 4 tools to the MCP server of the plugin Easy MCP AI. Find your task:

| You were asked to | Read |
|---|---|
| Work on a Divi 4 site that is connected to you | [skills/divi4/SKILL.md](skills/divi4/SKILL.md), then a [complete example](docs/examples.md) that fits |
| Find the right tool, or a tool that is missing | [docs/ai-clients.md](docs/ai-clients.md) |
| Look up a parameter or a reply | The section of that tool in [docs/reference.md](docs/reference.md). The file is long: search for `` ### `divi4-mcp/<name>` `` |
| Do a larger job, such as a redesign, a form or a blog template | [skills/divi4-workflows/SKILL.md](skills/divi4-workflows/SKILL.md) |
| Install the plugin or connect a client | [docs/installation.md](docs/installation.md), [docs/connecting-clients.md](docs/connecting-clients.md) |
| Understand a message | [docs/troubleshooting.md](docs/troubleshooting.md) |
| Change this repository | [CONTRIBUTING.md](CONTRIBUTING.md) and the rules below |

## On a website

- The ability `divi4-mcp/create-page` is the tool `wp_ability_divi4_mcp_create_page`. The others follow the same pattern.
- Modules are read and edited with tools of Easy MCP AI: `wp_get_page_layout`, `wp_list_layout_elements`, `wp_update_page_layout`.
- Never write `post_content` directly, and never work around a refusal. Read the message and tell the person.
- Ask before anything goes live. Global colors, presets, templates and global Library items have no draft.

## In this repository

- Do not add code or files of Divi or of other commercial products.
- The tests create and delete content. Run them on a disposable site only, never in production.
- A new or changed parameter needs its place in `docs/reference.md`; the `docs` tests compare it with the code.
- The description of a tool is what a client searches. Its first sentence says everything the tool does, in the words people use. Leave out words for tasks that belong to another tool, and name that tool instead.
- Add a line to `CHANGELOG.md`.
