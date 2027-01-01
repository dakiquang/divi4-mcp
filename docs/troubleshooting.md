# Troubleshooting

[Documentation](../README.md#documentation)

A refused call changes no layout. Read the message first: it says what was wrong and usually what to do.

## Connection

| Message or symptom | What to do |
|---|---|
| "AI clients can't connect. The site isn't on HTTPS." | Browser sign-in needs HTTPS. On a local site, use an [API token](connecting-clients.md#local-site-without-https-api-token) |
| 401 | The token is wrong, expired, revoked or from another site. Check that `WP_MCP_TOKEN` is set in this terminal |
| Browser sign-in does not start or finish | Some servers block every address that starts with `/.well-known/`, where clients look for the sign-in details. Open `https://example.com/.well-known/oauth-authorization-server` on your site: a 403 page from the server means that it is blocked. Easy MCP AI then points clients to copies of these details below `/wp-json/`. Its diagnostics say that ChatGPT and Claude connect that way, and that a client that looks only at the root of the domain can fail; we have not tried it. If it does not work, ask your host to allow the address, or use an API token |
| "The tool policy could not be saved. Nothing was changed; try again." | Easy MCP AI has not finished its setup, for example right after activation with WP-CLI. Open `/wp-json/easy-mcp-ai/v1/mcp` on that site once, then save again |
| Notice that Divi 4 or Easy MCP AI is missing | Activate it on this site. On a multisite, each site needs its own activation |

## Codex refuses to write

"MCP tool call requires approval, but approval policy is never" comes from Codex, not from the site. See [Codex](connecting-clients.md#codex).

## A tool is missing

1. Look under **Easy MCP AI → Tools**. Tools that write start switched off.
2. A **Custom** token holds only the tools you picked. Add the new ones to it.
3. On a site with Divi 5, Divi 4 MCP adds no tools.
4. Reconnect the client, so that it reads the list of tools again.

If the tool is there but the client does not use it, see [How an AI client finds the tools](ai-clients.md).

## Saving is refused

| Message | Cause and solution |
|---|---|
| "The layout … changed since it was read" or "Post … changed since it was read" | Someone saved the page in between. Read it again and repeat the change |
| "… has post … open in the editor" | Someone has the page open, perhaps under the same account as the AI. Close it there, then wait about 3 minutes |
| "These pages are open in an editor …" | Colors and presets cannot change while any Divi page is open. Close all builders and wait about 3 minutes |
| "… has the Theme Builder open …" | Close it and wait about 3 minutes |
| "Divi's Role Editor does not give this account …" | Allow it for that role under **Divi → Role Editor** |
| "WordPress's save filters also change the rest of the page" | The page holds HTML this user may not post, such as an iframe. Let a user who may post it make the edit |
| "Nothing was changed: the texts or the image were not found …" | Give the text as it shows on the page, without HTML, with the same capitals. A text that is partly bold or a link is not found as a whole. The message lists what was found but left alone |
| "Another edit of post … is being saved" or "Another change of … is being saved" | Two changes came at the same moment. Read again and repeat the change |
| "Template … is already used on …" | Divi allows one template for each place. Change the conditions of the other template first |
| "Template … is turned on. Turn it off first …" | Only a template that is turned off goes to the Trash. Turn it off, look at its pages, then try again |
| "This is the default template of the whole site …" | The tools do not change it. Use the Theme Builder |
| "… is locked in Divi …" | The element is locked, and this account has no right to **Lock Item** in the Divi Role Editor. Unlock it in the builder, or let an account with that right make the change |
| "Element …: it has no _builder_version …" | The layout is older than Divi 3.0.48 or was written by hand. Open and save the page in the Divi Builder once |
| "Divi has no font …" | Use the exact name from Divi's font list. The message suggests similar names. Add a font that Divi does not have with `add-font`, or upload it in the Divi Builder |
| "Change … is no longer in place …" | The same color, preset, template or setting was changed again later. Undo the later change first |
| "… is still named in …" | Something uses this color or preset, perhaps in the Trash. Change it there first |
| "There is no change … that this account may see …" | Changes are kept for 30 days, the last 50 at most, and an account sees only the kinds it may change itself |
| "The Trash is turned off on this site …" | WordPress would delete for good, so the tool does nothing. Remove the item in Divi |
| "WordPress cannot write to Divi's cache folder …" | The folder `wp-content/et-cache` belongs to another user of the server. Ask your host to correct its owner |
| "The CSS of the whole site was cleared a moment ago …" | This works once in five minutes. Wait, or clear one page |
| "The Divi Builder is off for post type …" | Turn it on under **Divi → Theme Options → Builder** |
| "Post … holds content that is not a Divi 4 layout" | The page was made with another editor. Create a new page |
| "… in a form that cannot be edited here" | Open the page in the Visual Builder, save it and try again |
| "Easy MCP AI does not write layouts of Divi … yet" | Easy MCP AI does not support your Divi version yet. Wait for its update |

## The result is not what you expected

| Symptom | Cause and solution |
|---|---|
| The old page still shows | A cache plugin or CDN keeps it. Clear the cache, and check in a private window |
| New sizes and colors of a template do not show, and the page has no CSS for them | Divi cannot write to `wp-content/et-cache`, for example after a command ran as another user on the server. Give the folder back to the user of the web server |
| A preset has no effect on an element | The element has settings of its own, which win. Remove them with [`change-attributes`](reference.md#divi4-mcpchange-attributes) |
| An element with a display condition shows to the wrong visitors | A page cache or CDN keeps the page made for somebody else. Leave the page out of the cache |
| Images of an imported layout disappear later | They still load from the first site. Upload them and change the addresses |
| An edit of a page disappeared after a copy went live | The page was edited while the copy waited. Restore the edit from the revisions of the page |
| A change of a color or preset disappeared | A builder that was left open saved its own copy. Close or reload all builders, then make the change again |
| A preset setting has no effect | The element may have its own value for that setting, which wins. Divi also leaves out a value that equals its default |
| Fonts, logo or social links went back | The Theme Options or the Customizer was open and saved its own copy. Close it, then make the change again |
| A new logo or social link does not show | The page uses a header or footer from the Theme Builder. Change it in that template |
| Another font shows | In a preset, the name must match Google Fonts exactly. A wrong name is not refused there |
| The color of a button does not show | `custom_button` must be on |
| A template shows a header or footer you did not choose | An area you left out uses the default template |

## Still stuck?

**Easy MCP AI → Dashboard → Diagnostics** checks the connection, and its audit log lists the calls. For a problem with the Divi 4 tools, open an [issue](https://github.com/dakiquang/divi4-mcp/issues) as described in [CONTRIBUTING.md](../CONTRIBUTING.md#report-a-bug).
