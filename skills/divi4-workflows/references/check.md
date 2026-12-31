# Check a page after a change

A tool reports what was stored. It does not say how the page looks. Do the first part always, and the second when you can open the page in a browser.

## In the layout

Read the page with `wp_get_page_layout`, `include_settings: true` and `depth: 8`. Without `depth` it stops at the modules, and the fields of a form or the items of an accordion show only as `children_count`. Look for:

- texts, links and images that are not what the person asked for
- links that are empty or `#`, and links to drafts
- placeholders. List them; do not remove them without telling
- more than one `h1`, or a heading level left out
- images without alternative text
- elements that lost their preset, or have colors of their own where the page uses global colors
- `warnings` and `skipped` in the replies of the calls you made. Each one is either solved or goes into the report

Compare with the page before the change: nothing else may be different. `wp_get_page` or `wp_get_post` tells whether it is a draft or published.

## In a browser

For a draft or a copy, make a link with `wp_create_preview_link`. Look at three widths: about 1440, 820 and 390 px.

| Look at | Wrong when |
|---|---|
| First screen | The heading, the main sentence or the button is cut off or too small |
| Width | The page can be scrolled sideways |
| Columns | Cards of one row have different heights, or a single card is left on a line of its own |
| Text | A line is wider than about 80 characters, or text on a picture is hard to read |
| Buttons and links | They look like text, or are less than 24 px high |
| New settings | A size or color you set does not show. It was stored, but something else wins: a preset, a setting on the element, or the theme |
| Fonts | The browser shows a stand-in font: the name is misspelled or the font is not on the site |

If the page still shows the old design, reload it once without the browser cache. Then clear the CSS of that page with `…clear_css_cache`. For a template, that is the page or post you look at. If the old page remains, a cache plugin or CDN keeps it; tell the person.

If you cannot open the page, say so and ask the person to look on a computer and a phone. Do not write that it looks right.

## When something is wrong

Fix it on the same copy or draft and check again. After two attempts that did not help, go back to the last good revision with `wp_restore_revision` and say what you tried.
