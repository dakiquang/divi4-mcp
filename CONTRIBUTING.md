# Contributing

Bug reports, documentation fixes and pull requests are welcome.

## Report a bug

Open an [issue](https://github.com/dakiquang/divi4-mcp/issues) with:

- the versions of WordPress, PHP, Divi, Easy MCP AI and Divi 4 MCP, and whether the site is a multisite
- the tool that was called and its input
- the full message you got, and what you expected instead

Remove tokens, addresses of private sites and customer data first. For a security problem, open an issue without details and ask for a private way to send them.

## Set up a site

The tests need Divi, which is commercial, so they do not run on GitHub. Use a disposable site with Divi 4 and Easy MCP AI active, and link or copy this repository to `wp-content/plugins/divi4-mcp`.

`WP_ENVIRONMENT_TYPE` must not be `production`; the tests refuse to run there. They create and delete posts, users and Library terms, and change Divi's options and put them back. Never use a site you need.

## Run the tests

```bash
wp eval-file wp-content/plugins/divi4-mcp/tests/run.php --url=<site>
```

Add names to run a part, such as `styles docs`:

| Name | What it checks |
|---|---|
| `structure` | Sections, rows and addresses |
| `pages` | New pages, sections and rows, conflicts, permissions |
| `library` | Library items |
| `global-elements` | Making elements global and local |
| `transfer` | Export and import |
| `replace` | Texts and images replaced across a layout |
| `attributes` | Settings removed or replaced on many elements, and locks |
| `promote-styles` | Repeated styles, and turning them into a preset without a change of look |
| `styles` | Global colors, presets and `style-elements` |
| `dynamic` | Dynamic content and icons |
| `conditions` | Display conditions, each type shown and hidden |
| `style-usage` | Where colors and presets are used |
| `theme-builder` | Templates, undoing their changes, and open builders |
| `site-changes` | Undoing changes of colors and presets, and removing unused ones |
| `page-css` | The custom CSS of a page |
| `fonts` | Added fonts, and files that are none |
| `site-settings` | Fonts and other settings of the site, and clearing its CSS |
| `skills` | Modules and examples named in the skills |
| `docs` | The tool reference, the examples and the tool names in the documentation against the registered abilities |

GitHub checks only that every PHP file is valid in PHP 7.4 to 8.4.

## Send a change

- Start from `main` and keep one topic per pull request.
- Add a test that fails without your change.
- When a tool or a parameter changes, update [docs/reference.md](docs/reference.md); the `docs` tests fail otherwise. Add a line to [CHANGELOG.md](CHANGELOG.md).
- AI clients search the description of a tool. Its first sentence says everything the tool does, in the words people use. Words for a task that another tool does lead clients to the wrong one. Put the calls of a new example in [docs/examples.md](docs/examples.md) below the name of their tool, and run them on a test site.
- Write commit messages as [Conventional Commits](https://www.conventionalcommits.org/), such as `fix: keep the ID of a duplicated section`.
- Do not include code or files of Divi or other commercial products.

## Where things are

| Path | Contents |
|---|---|
| `divi4-mcp.php` | Plugin header and loading |
| `includes/class-*-abilities.php` | The abilities: parameters, permissions and replies |
| `includes/class-bridge.php` | The only place that calls Easy MCP AI |
| `includes/class-layout-writer.php` | Checks and saves layouts |
| `includes/class-site-styles.php`, `class-site-settings.php`, `class-theme-builder.php`, `class-library.php` | Divi's own storage |
| `includes/class-dynamic-content.php`, `class-display-conditions.php`, `class-icons.php` | Sources of fields, when elements show, and the icon list |
| `includes/class-replacement.php`, `class-image-swap.php` | Replacing texts and images |
| `includes/class-style-usage.php` | Counts where colors and presets are used |
| `includes/class-site-changes.php`, `class-*-items.php` | Remembered changes, and how each kind is read and put back |
| `includes/class-open-builders.php` | Notices open Divi builders |
| `skills/` | Skills for AI clients |
| `tests/` | Tests |
