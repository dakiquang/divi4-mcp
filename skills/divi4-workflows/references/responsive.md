# Phones and tablets

Divi 4 designs for the desktop first. The plain value of a setting is for the desktop, the one ending in `_tablet` applies up to 980 px and the one ending in `_phone` up to 767 px. A smaller screen without a value of its own takes the next larger one.

## What Divi does by itself

- Rows of two and three columns become one column from 980 px down, on tablets too, in the order from left to right. Rows of four equal columns show two beside each other on tablets and one on phones.
- Sections and rows without `custom_padding` get less space above and below. One with `custom_padding` keeps its desktop value on phones, which is the usual cause of too much empty space.

## Find what needs work

Open the page at about 820 and 390 px, or read the settings: large font sizes without a `_phone` value, fixed widths, wide `custom_padding` on the left and right.

## Change it

`wp_update_page_layout` does not write values for phones and tablets. They go into a preset.

**The elements are styled one by one:** turn the look of one into a preset and give it to the others with `…promote_styles`. The page looks as before. Then add the values for phones to that preset with `…update_presets`. A text, a section and a button need a preset each.

```json
{ "post_id": 42, "version": "<version>", "from": "1.0.0.1", "name": "Button / page", "elements": ["1.0.1.1", "1.0.2.1"], "dry_run": true }
```

**The elements have a preset:**

1. `…list_presets`, and `…inspect_styles` for the preset the elements use now: other pages may follow it.
2. When all its pages should change, change that preset. Otherwise add a new one with the settings of the old one and the values for phones.
3. `…update_presets` with a dry run, then for real.
4. Give the elements the preset with `…style_elements`. A setting on the element itself still wins over the preset; remove it with `…change_attributes` and `all_states: true`.

Send `<setting>_last_edited` as `on|phone` or `on|tablet` with these values. Without it Divi ignores them:

```json
{ "header_font_size": "56px", "header_font_size_tablet": "44px", "header_font_size_phone": "34px", "header_font_size_last_edited": "on|phone" }
```

These are only the `settings` of one entry in `changes`.

To change a value that an element has already, such as `header_font_size_phone`, `…change_attributes` with `from` and `to` is enough.

## Good values to start from

| Setting | Desktop | Phone |
|---|---|---|
| Main heading | 48 to 60 px | 32 to 38 px |
| Second heading | 32 to 40 px | 26 to 30 px |
| Text | 17 to 19 px | 16 to 18 px |
| Space above and below a section | 80 to 110 px | 48 to 64 px |

## Order and hiding

- The order on phones is the order on the page. When a picture on the left should come below its text on phones, move the text column first, and accept that the text is on the left on desktops too.
- `disabled_on` hides an element: phone, tablet, desktop, so `on|off|off` hides it on phones. It goes into a preset as well. The hidden element is still loaded and still in the page for search engines. Use it for a decoration, not for two versions of the same text.
