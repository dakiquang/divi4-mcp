# Installation and usage

[Tiếng Việt](getting-started.vi.md)

How to let an AI client read and edit Divi 4 pages with [Easy MCP AI](https://wordpress.org/plugins/easy-mcp-ai/), and how divi4-mcp will fit in.

| Part | Status |
|---|---|
| Easy MCP AI: read and edit Divi 4 pages | Works today. Sections 1 to 5 |
| divi4-mcp: new pages, sections, Library, colors, templates | **No code yet.** Section 6 |

Checked on 30 December 2026 with Easy MCP AI 2.9.1, Divi 4.27.9, WordPress 7.2 and Claude Code 2.1.351, on a local site. Browser sign-in (OAuth) was not tested because it needs HTTPS; those steps follow the plugin's own readme.

## 1. Install Easy MCP AI

Use a staging or local site first, and back up the database.

1. Go to **Plugins → Add New Plugin**, search for "Easy MCP AI", then **Install Now** and **Activate**.
2. Open **Easy MCP AI → Dashboard** and read **Diagnostics**.

On multisite, activate it on each site that needs it. Tokens and settings belong to one site; a token from another site is refused with 401.

## 2. Limit what the AI can do

Many write and delete tools are on by default. Before connecting a client:

1. Open **Easy MCP AI → Tools**.
2. In **Destructive**, click **Disable all**. Restoring a revision still works.
3. In **Unrestricted access**, click **Disable all**. These tools reach other REST routes on the site: `wp_rest_read` returned WooCommerce orders and customers in our test even with the WooCommerce tools off.
4. In **Read → WordPress Core**, switch off the user tools (`wp_list_users`, `wp_get_user`, `wp_get_user_meta`) unless the job needs them.
5. Leave **Cloud tools** off. They send data to an outside service.
6. Click **Save changes**.
7. In **Settings**, keep **Audit log** and **Change history** on, and **When plugins add tools** at **Hold Write and Destructive**.

**Draft mode** in Settings is off by default, so an edit to a published page goes live at once. **New content** makes Easy MCP AI's own create tools save drafts, but edits to published pages still go live. **Strict** is meant to stop anything going live; it was not tested with Divi 4.

## 3. Connect a client

Create a separate WordPress user for the AI, with only the rights the job needs. Every tool runs with that user's permissions and the Divi Role Editor.

### With HTTPS: sign in through the browser

1. Open **Easy MCP AI → Connections → Connect an AI client** and choose your app.
2. Follow the steps shown. For Claude Code, paste the command, then run `/mcp` in Claude Code to sign in.
3. Choose the permissions and click **Approve**.

### Local site without HTTPS: API token

1. Open **Easy MCP AI → Connections → API tokens → Create token**.
2. Enter a name and choose the WordPress user.
3. Choose **Read-only** to look around, or **Custom** to edit. **Full access** also covers tools added later.
4. Choose when it expires, click **Create token** and copy it. It is shown only once.
5. Put the token in an environment variable. This command waits for you to paste it and shows nothing:

```bash
read -rs WP_MCP_TOKEN && export WP_MCP_TOKEN
```

6. Add the server. Keep the single quotes, so the configuration stores the variable name and not the token. Replace the address with the **MCP URL** from the Dashboard:

```bash
claude mcp add --transport http my-divi-site http://example.localhost/wp-json/easy-mcp-ai/v1/mcp --header 'Authorization: Bearer ${WP_MCP_TOKEN}'
```

7. Check it. The line for your site should end with `Connected`:

```bash
claude mcp list
```

The variable must be set in every terminal that starts Claude Code. Never commit the token or paste it into a chat.

## 4. Edit a Divi 4 page

Ask in plain language and give the page and the exact change:

- "Read page 42 and list its sections and modules."
- "On page 42, change the heading to 'Our team'. Show me a dry run first."
- "Which Divi modules does this site have for galleries?"
- "Duplicate the second section of page 42 and change its text to …"
- "Undo the last change on page 42."

Close the page in the Divi builder first. An edit is refused while **another** user has it open. It is not refused when the builder is open under the AI's own user, and the next save there overwrites the AI's edit. This is why the AI needs its own user.

Behind the scenes the client uses:

| Step | Tool |
|---|---|
| Find modules and their fields, third-party modules included | `wp_list_layout_elements` with `builder: "divi4"`. Fields on the Design tab need `tab: "design"` |
| Read the page and its `version` | `wp_get_page_layout` |
| Preview | `wp_update_page_layout` with `dry_run: true` |
| Save | The same call without `dry_run` |
| Undo | `wp_list_revisions`, then `wp_restore_revision` |

Example that adds a text module to a column and fills it:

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

`0.0.0` is the address of the first column of the first row in the first section. `$op1` is the module the first operation adds.

After saving, open the page and check it on desktop and mobile. All changes are listed in **Easy MCP AI → Change history**.

### Not possible yet

| Task | Until divi4-mcp supports it |
|---|---|
| Start from an empty page | Create the page in Divi with one section and row, then let the AI fill it |
| Add an empty section or row | Duplicate one that exists |
| Apply or save Library items, create Theme Builder templates, change global colors or presets | Use Divi |

## 5. When something fails

| Message or symptom | What to do |
|---|---|
| "AI clients can't connect. The site isn't on HTTPS." | Browser sign-in needs HTTPS. On a local site, use an API token |
| 401 | The token is wrong, expired, revoked or from another site. Check that `WP_MCP_TOKEN` is set in this terminal |
| "The layout … changed since it was read" | Read the page again and repeat the edit |
| "… has post … open in the editor" | Ask that person to close the builder, then try again |
| "WordPress's save filters also change the rest of the page" | The page holds HTML this user may not post, such as an iframe. Ask a user who may post it to make the edit |
| The empty page has no builder | See "Not possible yet" |
| A tool is missing | It is switched off in **Tools**, or not included in the token |

**Stop access:** **Dashboard → Pause AI access** stops all clients. **Connections → API tokens → Revoke** stops one.

**Remove:** deactivating the plugin keeps its settings. Deleting it also removes its tokens, logs and change history, on every site of a multisite network. Pages stay as they are.

## 6. divi4-mcp

There is nothing to install yet. The [README](../README.md#scope) lists what is planned. This section will be completed with version 0.1.0.

It will need WordPress 6.9 or later, Divi 4.27.9, PHP 7.4 or later and Easy MCP AI. Its tools will appear in **Easy MCP AI → Tools** under **Plugin / Theme abilities**. With the recommended setting, tools that write start switched off until you turn them on.
