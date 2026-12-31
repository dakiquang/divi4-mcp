# When a tool is missing or refused

| What you see | What to do |
|---|---|
| A tool is not in your list | `wp_list_disabled_tools` says whether it is switched off. It can be turned on under **Easy MCP AI → Tools**; a token may also leave it out. Tell the person; do not take another way around it |
| No tool of the site at all, or 401 | The connection failed: wrong address, expired or revoked token, or access is paused in the Easy MCP AI dashboard. The person checks this in WordPress |
| Sign-in in the browser does not start | The server may block addresses with `/.well-known/`. The person can ask the host, or use an API token |
| "… changed since it was read" | Read again. See whether your change still makes sense, then send it with the new `version` |
| "… open in the editor", "… open in an editor", "… has the Theme Builder open" | Someone works there. Ask them to save and close it, wait about 3 minutes, try once more |
| "Divi's Role Editor does not give this account …" | The site does not want this account to do that. Tell the person which right is missing; do not try another tool for the same change |
| "… is locked in Divi …" | Someone locked the element on purpose. Ask before `…lock_elements` unlocks it |
| A field is refused | Look the name up with `wp_list_layout_elements`, `tab: "all"`. Fonts, spacing and values for phones go into presets |
| "WordPress's save filters also change the rest of the page" | The page holds code that this account may not save. An account that may has to do it |
| Saved, but the page looks the same | See [check.md](check.md) |

Do not repeat a refused call unchanged. Do not write `post_content` with another tool, and do not run code or SQL to get around a refusal: the refusal protects the page.
