---
name: divi4-ui-ux-pro-max
description: Choose the look of a Divi 4 website or page from a searchable library of palettes, font pairs, styles, page structures and UX rules. Use before building or restyling a Divi 4 page when colors, fonts, layout or tone are open, and to review a Divi 4 page for usability and accessibility.
---

# UI/UX Pro Max for Divi 4

A port of the design library ui-ux-pro-max to websites built with Divi 4. This skill helps you decide. The skill `divi4-ui-styling` turns the decision into Divi colors and presets, and `divi4` explains the tools.

Run the search with the full path of this skill's folder. It needs Python 3 and nothing else:

```bash
python3 <this folder>/scripts/search.py "<2 to 5 words>" --domain <domain> -n 3
```

Without Python, read the CSV files in `data/`: the first row names the columns.

| Question | Domain |
|---|---|
| What do sites of this kind need? | `product` |
| Which colors? | `color` |
| Which fonts? | `typography` |
| Which visual style? | `style` |
| Which sections, in which order? | `landing` |
| What makes it usable and accessible? | `ux` |

`--design-system` answers the first five at once: `search.py "<business> <tone>" --design-system -f markdown`.

## What comes first

1. **What the person said**, and what the site has already. Read its colors and presets with `…list_global_colors` and `…list_presets`, and look at an existing page. A new page on an existing site follows that site; do not search for another look.
2. **The logo.** Its colors and its lettering decide the palette and the heading font. Use the library only for what the logo leaves open, such as a neutral background or a body font.
3. **The library.** It is a list of suggestions, matched by words. It does not know the business.

## Decide

1. Describe the business in words the library may know. It knows terms such as `clinic`, `law firm`, `real estate`, `sports club`, `luxury`; the column `Product Type` of `data/products.csv` lists all. `style` and `landing` seldom find a kind of business. Search them for a quality, such as `minimal` or `social proof`, or read `data/landing.csv`. For an unusual business, search for the closest kind and say which one you used.
2. Judge the result. Drop a style that does not suit the visitors, whatever its rank: a playful style for a clinic is a poor match, not a bold idea. When nothing fits, say so and choose yourself. Never present your own choice as a result of the search.
3. Expect `color` and `typography` to help most. The style and the page pattern of `--design-system` are often wrong for the business.
4. Write the decision down in a few lines and show it to the person before you change colors or presets of a site:
   - **Colors:** one main color, one for buttons, dark text, a white or near-white background, one light tint, one dark background. Six are enough.
   - **Fonts:** one for headings, one for text. All fonts in `data/typography.csv` are offered by Divi 4.27.9.
   - **Style:** corners (0, about 6 to 10 px, or 20 px and more), lines or soft shadows, how much space.
   - **Sections:** their order, with one purpose each.
5. Check contrast before you use a pair of colors: 4.5:1 for text, 3:1 for headings from 24 px. A bright logo color often fails as text or behind white text. Keep it for lines and areas and use a darker shade for buttons and links.

## What does not carry over to Divi 4

- CSS variables, Tailwind classes and `@import` lines in the results. Colors become global colors, everything else becomes presets.
- Dark mode. Divi 4 has no switch for it.
- Animation code, blur and glass effects. Divi's own animations and hover settings are enough for a website.
- Invented proof. The library often asks for reviews, numbers and customer logos. Add such a section only with real content from the person.

## Review a page

Search `ux` for one topic at a time, such as `"heading hierarchy"`, `"touch target"`, `"form labels"`. Look at the page itself on desktop and phone, not only at its layout data. Report each problem with the element's address, what a visitor notices, and the change that fixes it. Put these first:

1. Text that is hard to read: contrast, size below 16 px, lines longer than about 75 characters.
2. No clear main action, or several that compete.
3. More than one `h1`, none, or skipped heading levels.
4. Images that carry meaning without alternative text.
5. Anything cut off, overlapping or scrolling sideways on a phone.

See `NOTICE.md` for the source and license.
