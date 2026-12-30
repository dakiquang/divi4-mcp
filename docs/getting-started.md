# Installation and usage

[Tiếng Việt](getting-started.vi.md)

How to let an AI client read and edit Divi 4 pages with [Easy MCP AI](https://wordpress.org/plugins/easy-mcp-ai/), and how to add new pages, the Library, colors, presets and templates with divi4-mcp.

| Part | Where |
|---|---|
| Easy MCP AI: read and edit Divi 4 pages | Sections 1 to 5 |
| divi4-mcp: new pages, sections, Library, colors, presets, templates | Section 6 |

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

Easy MCP AI alone cannot start from an empty page, add an empty section or row, use the Divi Library, or change global colors, presets and Theme Builder templates. Section 6 adds that.

## 5. When something fails

| Message or symptom | What to do |
|---|---|
| "AI clients can't connect. The site isn't on HTTPS." | Browser sign-in needs HTTPS. On a local site, use an API token |
| 401 | The token is wrong, expired, revoked or from another site. Check that `WP_MCP_TOKEN` is set in this terminal |
| "The layout … changed since it was read" | Read the page again and repeat the edit |
| "… has post … open in the editor" | Ask that person to close the builder, then try again |
| "WordPress's save filters also change the rest of the page" | The page holds HTML this user may not post, such as an iframe. Ask a user who may post it to make the edit |
| The empty page has no builder | Install divi4-mcp (section 6) and ask the AI to add a section |
| "These pages are open in an editor …" / "… has the Theme Builder open …" when changing a color, preset or template | Close every Divi builder on the site, wait about 3 minutes and try again |
| "Divi's Role Editor does not give this account …" | Allow it for that role in **Divi → Role Editor** |
| A tool is missing | It is switched off in **Tools**, or not included in the token |

**Stop access:** **Dashboard → Pause AI access** stops all clients. **Connections → API tokens → Revoke** stops one.

**Remove:** deactivating the plugin keeps its settings. Deleting it also removes its tokens, logs and change history, on every site of a multisite network. Pages stay as they are.

## 6. divi4-mcp

### Install

Needs WordPress 6.9 or later, Divi 4, PHP 7.4 or later, and Easy MCP AI from section 1.

Set up Easy MCP AI first (sections 1 and 2) and click **Save changes** on its **Tools** page. If both plugins are activated at the same time, Easy MCP AI takes most tools of divi4-mcp as already approved.

1. On GitHub, open **Releases** and download `divi4-mcp.zip`. The "Source code" files also work, but WordPress treats each version of them as another plugin.
2. Go to **Plugins → Add New Plugin → Upload Plugin**, choose the ZIP and activate it. On multisite, a network administrator uploads it, and each site that needs it activates it.
3. A notice on the admin pages tells you when Divi 4 or Easy MCP AI is missing.

### Turn the tools on

1. Open **Easy MCP AI → Tools** and find the abilities of divi4-mcp under **Plugin / Theme abilities**.
2. Check what is on. In the order above, the four that only list things are on and the ones that write are off.
3. Turn on what the job needs, turn off the rest and click **Save changes**. The four in bold count as **Destructive**, because they can replace a page or change many pages at once:

| Job | Turn on |
|---|---|
| Build and extend pages | `create-page`, `add-section`, `add-row` |
| Reuse designs | **`apply-library-item`**, `create-library-item` |
| Colors and presets | **`update-global-colors`**, **`update-presets`**, `style-elements` |
| Headers, footers and templates | `create-template`, **`update-template`** |

4. If the client uses a **Custom** token, add the new tools to that token too.

Changing colors, presets and templates affects many pages at once. Leave those off for an AI that only writes content, or give its user the Editor role: editors cannot change them. The [README](../README.md#abilities) lists the permission for each ability.

### Teach the client

Copy [`skills/divi4`](../skills/divi4/SKILL.md) into the skills folder of your client. For Claude Code, run this in the folder of divi4-mcp:

```bash
mkdir -p ~/.claude/skills && cp -R skills/divi4 ~/.claude/skills/
```

### Use it

- "Create a draft page 'About us' with a large header, three columns with our values and a contact button."
- "Add a section with two columns below the second section of page 42."
- "Save the price table of page 42 to the Library and add it to page 57."
- "Make a global color for our green and use it for all buttons on page 42."
- "Create a template for the search page with its own footer. Leave it off."

| Task | What happens |
|---|---|
| New page | Always saved as a draft |
| Global Library item | Stays linked. A later change of the item shows on every page that uses it |
| Color or preset | Every page that uses it changes. The reply holds the previous values |
| New template | Turned off, so no page changes until you turn it on |
| Template without its own header or footer | Uses the layouts of the default template. Editing those changes the whole site |

### Before colors, presets and templates

Close all Divi builders. An open builder holds its own copy of all colors and presets and saves it over newer ones. The plugin refuses these changes while a builder is open and for about 3 minutes after it was closed. It does not notice a builder that nobody touched for an hour: reload such a tab before you save there.

### Undo

| Change | How |
|---|---|
| Page, Library item or layout | `wp_list_revisions`, then `wp_restore_revision`, or **Easy MCP AI → Change history** |
| Global color | Ask the AI to send the previous values back, from the reply of the change |
| Preset | The preset history in the Visual Builder, or the previous settings, name and default from the reply |
| Template | Ask the AI to restore the previous state from the reply, or turn the template off |

### Remove

Deactivate and delete divi4-mcp under **Plugins**. It stores no settings or tables of its own. Pages, Library items, colors, presets and templates stay as normal Divi content.
