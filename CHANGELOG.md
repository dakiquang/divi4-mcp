# Changelog

## Unreleased

- Changed: the descriptions of 22 tools use the words people ask with, such as header, footer, landing page or logged-in users, and say which tool to use instead where two are easily mixed up. AI clients search these texts. What the tools do is the same.
- Changed: the description of the skill `divi4` starts with what it covers, because Easy MCP AI shows only the beginning. Copy the skill again after the update.
- Documentation: [examples](docs/examples.md) with ten whole jobs, [how an AI client finds the tools](docs/ai-clients.md), and [AGENTS.md](AGENTS.md) for agents that read the repository.

## 0.4.0 (1 January 2027)

Twelve new tools. Those that write start switched off, so turn on what you need under **Easy MCP AI → Tools**.

- New: `list-dynamic-content` and `set-dynamic-content` fill fields from the post, such as its title, featured image or a custom field.
- New: `set-display-conditions` shows an element only to some visitors, on some pages or for some time.
- New: `find-icons` finds icons of Divi and Font Awesome. `style-elements` sets them.
- New: `change-attributes` removes settings from elements, or changes one value everywhere on a page. `lock-elements` locks and unlocks elements.
- New: `promote-styles` turns the look of an element into a preset and gives it to others, without changing how the page looks. `inspect-styles` with `repeated` finds elements that look the same.
- New: `update-page-css` changes the custom CSS of a page. `add-font` adds a TTF or OTF font.
- New: `change-global-element` makes an element global, or gives a page its own copy. `update-library-item` makes a Library item global or local.
- New: `export-layout` and `import-layout` move a layout to another site with its presets and global colors. The files fit Divi's own Import & Export both ways.
- New skill `divi4-workflows` with the steps of larger jobs. The skills `divi4` and `divi4-ui-styling` cover the new tools. Copy the skills again after the update.
- Fixed: `update-presets` did not know the settings for corners, borders, shadows and transforms and refused them, except on buttons.
- Fixed: for a global module, `inspect-styles` counted the preset of its Library item instead of the one the page names, which is the one Divi shows.
- Documentation: how to give an AI the rules of one site.

## 0.3.1 (31 December 2026)

Fixes for 0.3.0. Stored changes and tool choices stay.

- Fixed: undoing a restore that also changed the name, categories or tags of a Library item failed and left the item in the Trash with the new values.
- Fixed: undoing a restore that also changed the name, conditions or areas of a template reported success but kept the new values.
- Fixed: a copy of a template lost scripts, iframes and other code when the account may not post unfiltered HTML, such as an administrator of one site in a multisite network. The original was not changed.
- Fixed: a template could not be restored with its conditions while a page it is used on was in the Trash.
- Fixed: when an account that may not post unfiltered HTML renamed or restored a Library item, the revision WordPress made lost its code. The item itself kept it.
- Fixed: moving a Library item or template to the Trash or back could replace a save someone else made at the same moment with the text from before.
- Fixed: `inspect-styles` did not count a global color in the page settings of a page without a Divi layout. `remove-unused-styles` did find it.
- Fixed: `remove-unused-styles` did not look at the content a post had before Divi's builder was turned on, which comes back when the builder is turned off.
- Fixed: with a full list of changes, a call that changed nothing removed the oldest change that could be undone.
- Fixed: an account that may change presets but not theme options can list and undo its own changes of presets, as documented.
- Fixed: checking who may use `list-site-changes` and `undo-site-change` caused a PHP error when Easy MCP AI was not active. So did removing a global color with `remove-unused-styles`.
- Documentation: a copy of a template keeps sharing a layout with the default template.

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
