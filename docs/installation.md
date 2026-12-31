# Installation

[Documentation](../README.md#documentation) · Next: [Connect a client](connecting-clients.md)

1. [Before you start](#before-you-start)
2. [Install Easy MCP AI](#install-easy-mcp-ai)
3. [Limit its tools](#limit-its-tools)
4. [Install Divi 4 MCP](#install-divi-4-mcp)
5. [Turn the tools on](#turn-the-tools-on)
6. [Multisite](#multisite) · [Update](#update) · [Remove](#remove)

## Before you start

- WordPress 6.9 or later, PHP 7.4 or later, and Divi 4 as the active theme or parent theme.
- An administrator account.
- A staging or local site for the first try, and a backup of the database.

Follow the order of this page. When both plugins are activated at the same time, Easy MCP AI treats most tools of Divi 4 MCP as already approved, and tools that write start switched on.

## Install Easy MCP AI

1. Go to **Plugins → Add New Plugin** and search for "Easy MCP AI".
2. Click **Install Now**, then **Activate**.
3. Open **Easy MCP AI → Dashboard** and read **Diagnostics**.

## Limit its tools

Many tools that write or delete are on by default. Before you connect a client:

1. Open **Easy MCP AI → Tools**.
2. In **Destructive**, click **Disable all**. Restoring a revision still works.
3. In **Unrestricted access**, click **Disable all**. These tools reach other REST routes of the site: in our test `wp_rest_read` returned WooCommerce orders and customers even with the WooCommerce tools off.
4. In **Read**, switch off `wp_list_users`, `wp_get_user` and `wp_get_user_meta` unless the job needs them. If the site keeps orders or form entries, also switch off `wp_find_in_site`, `wp_find_in_post`, `wp_list_cpt_items`, `wp_get_cpt_item` and `wp_get_post_full`. [Why](safety.md#personal-data)
5. Leave **Cloud tools** off. They send data to an outside service.
6. Click **Save changes**, also when you changed nothing.
7. In **Settings**, keep **Audit log** and **Change history** on, and **When plugins add tools** at **Hold Write and Destructive**.

**Draft mode** in Settings is off by default, so an edit to a published page goes live at once. With **New content**, the create tools of Easy MCP AI save drafts, but edits to published pages still go live. **Strict** is meant to stop anything from going live; it was not tested with Divi 4.

## Install Divi 4 MCP

1. Download [`divi4-mcp.zip`](https://github.com/dakiquang/divi4-mcp/releases/latest) from the latest release. Do not use the "Source code" files: WordPress treats each version of them as another plugin.
2. Go to **Plugins → Add New Plugin → Upload Plugin**, choose the ZIP and click **Install Now**.
3. Click **Activate**.

A notice on the admin pages tells you when Divi 4 or Easy MCP AI is missing.

With WP-CLI, after you have limited the tools of Easy MCP AI:

```bash
wp plugin install https://github.com/dakiquang/divi4-mcp/releases/latest/download/divi4-mcp.zip --activate
```

## Turn the tools on

1. Open **Easy MCP AI → Tools** and find the abilities of `divi4-mcp` under **Plugin / Theme abilities**.
2. Check what is on. In the order above, the ten that only read are on and the ones that write are off.
3. Turn on what the job needs and click **Save changes**.

| Job | Turn on |
|---|---|
| Build and extend pages | `create-page`, `add-section`, `add-row` |
| Replace text and images | `replace-in-layout` |
| Change or remove settings, lock elements | `change-attributes`, `lock-elements` |
| Dynamic content, display conditions | `set-dynamic-content`, `set-display-conditions` |
| Reuse designs | **`apply-library-item`**, `create-library-item` |
| Rename, sort and throw away Library items | **`update-library-item`** |
| Make elements global or local | **`change-global-element`** |
| Bring a layout from another site | **`import-layout`** |
| Colors and presets | **`update-global-colors`**, **`update-presets`**, **`promote-styles`**, `style-elements` |
| Headers, footers and templates | `create-template`, **`update-template`** |
| Fonts, logo and social links of the site | **`update-site-design`**, **`add-font`**, `clear-css-cache` |
| Custom CSS of a page | **`update-page-css`** |
| Undo changes of colors, presets, templates, settings and Library items | **`undo-site-change`** |
| Remove unused colors and presets | **`remove-unused-styles`** |

Those in bold count as **Destructive**, because they can replace a page or change many pages at once. For an AI that only writes content, the first four rows are enough.

Editing modules also needs `wp_get_page_layout`, `wp_list_layout_elements` and `wp_update_page_layout` of Easy MCP AI. Undo on pages needs `wp_list_revisions` and `wp_restore_revision`.

To change published pages [through a copy](usage.md#change-a-published-page-through-a-copy), turn on `wp_duplicate_post`, `wp_create_preview_link` and `wp_republish_post`. The last one is in **Destructive**.

Next: [connect a client](connecting-clients.md).

## Multisite

A network administrator uploads both plugins. Activate and set them up on each site that needs them: tools, tokens and settings belong to one site.

Do not use **Network Activate**. It turns both plugins on for every site of the network, also where nobody has limited the tools.

With WP-CLI, name the site in every command with `--url`, and activate Easy MCP AI first:

```bash
wp plugin activate easy-mcp-ai --url=https://example.com
```

Then open `https://example.com/wp-json/easy-mcp-ai/v1/mcp` once. The reply is 401, which is right. Until a web request reaches the site, Easy MCP AI may refuse to save its tool settings. Limit the tools, and only then activate Divi 4 MCP.

## Update

WordPress does not announce new versions of Divi 4 MCP, because it is not in the WordPress.org directory. To hear about them, choose **Watch → Custom → Releases** on GitHub.

1. Read the [changelog](../CHANGELOG.md).
2. Upload the new `divi4-mcp.zip` as before and choose to replace the current version.
3. Look at **Easy MCP AI → Tools** for new tools. Your choices for the others stay, and new tools that write start switched off.
4. If you use the [skills](skills.md), copy them again.

Update 0.3.0 to 0.3.1 or later. In 0.3.0, undoing some changes failed or kept the new values, and a copy of a template could lose scripts and iframes. After the update you can still undo the changes 0.3.0 remembered. One exception: when 0.3.0 restored a template from the Trash and changed it in the same step, it did not keep the values from before.

After an update of Divi or Easy MCP AI, let the AI read a page and do a dry run on staging before you go on.

## Remove

Deactivate and delete Divi 4 MCP under **Plugins**. That also deletes its list of changes, so they can no longer be undone. Pages, Library items, colors, presets and templates stay as normal Divi content.

Deactivating Easy MCP AI keeps its settings. Deleting it also removes its tokens, logs and change history, on every site of a multisite network.
