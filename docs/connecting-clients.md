# Connect a client

[Documentation](../README.md#documentation) · Before: [Installation](installation.md) · Next: [Usage](usage.md)

Easy MCP AI handles the connection. Its dashboard shows the steps for each client it supports, and the Divi 4 tools should work in all of them. We tested Claude Code 2.1.351 with an API token on a local site, on 30 December 2026.

## Create a user for the AI

Create a separate WordPress user and give it only the rights the job needs. Every tool runs with the permissions of this user and with the settings of its role in the Divi Role Editor.

| Job | Role |
|---|---|
| Pages and Library | Editor |
| Colors, presets and templates too | Administrator |

Do not use your own account. `wp_update_page_layout`, the tool for editing modules, is refused while *another* user has the page open in the builder, but not while the same user has it open. The next save in that builder would then overwrite the edit.

## Site with HTTPS: sign in through the browser

1. Open **Easy MCP AI → Connections → Connect an AI client** and choose your app.
2. Follow the steps shown. For Claude Code, run the command shown, then enter `/mcp` in Claude Code to sign in.
3. Sign in as the user for the AI, choose the permissions and click **Approve**.

We have not tested this way ourselves; the steps follow the plugin's own readme.

## Local site without HTTPS: API token

1. Open **Easy MCP AI → Connections → API tokens → Create token**.
2. Enter a name and choose the user for the AI.
3. Choose **Read-only** to look around, or **Custom** to edit. A custom token holds only the tools you pick, so add the Divi 4 tools to it. **Full access** also covers tools that are added later.
4. Choose when it expires, click **Create token** and copy it. It is shown only once.

For Claude Code, put the token in an environment variable. This command waits for you to paste it and shows nothing:

```bash
read -rs WP_MCP_TOKEN && export WP_MCP_TOKEN
```

Add the server with the **MCP URL** from the Easy MCP AI dashboard. Keep the single quotes, so the configuration stores the name of the variable and not the token:

```bash
claude mcp add --transport http my-divi-site http://example.localhost/wp-json/easy-mcp-ai/v1/mcp --header 'Authorization: Bearer ${WP_MCP_TOKEN}'
```

The variable must be set in every terminal that starts Claude Code. Never commit a token or paste it into a chat.

## Check the connection

```bash
claude mcp list
```

The line of your site should end with `Connected`. Then ask: "Which Divi tools do you have for this site?" The names of the Divi 4 tools start with `wp_ability_divi4_mcp_`. If some are missing, see [Troubleshooting](troubleshooting.md#a-tool-is-missing).

Next, add the [skills](skills.md). Without them a client often guesses field names and needs more attempts.

## Stop access

- **Easy MCP AI → Dashboard → Pause AI access** stops all clients.
- **Easy MCP AI → Connections → API tokens → Revoke** stops one token.
