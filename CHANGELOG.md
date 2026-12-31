# Changelog

## 0.3.0 (31 December 2026)

- New: `undo-site-change` puts back a change of global colors, presets, templates, site settings or Library items, up to 30 days later. `list-site-changes` lists these changes with the values before and after. The tools that make them return a `change_id`.
- New: `remove-unused-styles` removes a global color or preset that nothing uses.
- New: `update-library-item` changes the name, categories and tags of a Library item, and moves it to the Trash and back. A global item in use stays. `list-library-items` can list the Trash.
- New: `create-template` takes `copy_of`, to try a change on a copy of a template before visitors see it. `update-template` moves a template to the Trash and back, and `list-template-conditions` can list the Trash.
- New: `get-site-design` reads the fonts, colors and design settings of the site, without API keys. `update-site-design` changes the fonts, logo, navigation, social links and default palette. `clear-css-cache` clears the CSS Divi generated.
- Deleting the plugin removes its list of changes, on every site of a multisite network.
- Skill `divi4`: how to change a live header or footer on a copy, change fonts of the site, and undo. Copy the skills again after the update.
- Fixed: `inspect-styles` did not count a global color in Divi's page settings (background of the content area and of sections), so such a color could look unused.

## 0.2.1 (31 December 2026)

- New: `inspect-styles` shows which pages, Library items and Theme Builder layouts use a global color or preset, and how many elements in each. It counts elements that follow a default preset too, and names the layouts it could not read. It changes nothing.

## 0.2.0 (31 December 2026)

- New: `replace-in-layout` replaces texts, or one image with another, everywhere on a page, in a Library item or in a Theme Builder layout. It lists each change, and each place it left alone with the reason. It starts switched off: turn it on under **Easy MCP AI → Tools**.
- Skill `divi4` and the usage guide: how to change a published page through a copy with a preview link, and how to undo it. Easy MCP AI has the tools for this.
- Documentation: how approvals of Easy MCP AI work with these tools.

## 0.1.1 (31 December 2026)

- Fixed: custom CSS in a preset without a semicolon at the end ran into the CSS that Divi puts after it, and browsers dropped both. `update-presets` now adds the semicolon. Presets saved earlier change when their CSS is sent again.
- New: `style-elements` takes `css_id`, so a link such as `#contact` can lead to a section or module.
- New skills: `divi4-ui-styling` for styling with global colors and presets, and `divi4-ui-ux-pro-max` for choosing colors, fonts and page structure. The second contains data and scripts from ui-ux-pro-max-skill (MIT).
- Skill `divi4`: how to set fonts, spacing and IDs.
- Documentation rewritten: separate guides for installation, connecting, usage, skills, safety and troubleshooting, a reference of all tools, and a contributing guide.

## 0.1.0 (31 December 2026)

First version. Requires Easy MCP AI.

- Pages: create a draft page from sections and rows; add sections and rows, also to an empty page.
- Library: list items, use one on a page, save a page or a part of it as an item.
- Global colors and presets: list, add and change them; give elements of a page a preset or a global color.
- Theme Builder: list conditions and templates, create a template that is turned off, change a template or turn it on or off.
- Marks pages that are open in the Visual Builder or Theme Builder, so changes that the builder would overwrite are refused.
- Skill `divi4` for AI clients.
