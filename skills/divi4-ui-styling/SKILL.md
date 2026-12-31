---
name: divi4-ui-styling
description: Style Divi 4 pages as a consistent system with global colors, presets, responsive values, hover states, cards, buttons and forms, through MCP. Use when a Divi 4 page or site needs consistent styling, when turning a brand or design into Divi presets, or when a design is described in Tailwind or shadcn/ui terms and has to be built in Divi 4.
---

# UI styling for Divi 4

A design system in Divi 4 is made of global colors and presets. This skill carries the way of working of shadcn/ui and Tailwind over to them: name the decisions once, build variants, reuse them. Read the skill `divi4` first; it explains the tools and their rules. Tools written with `…` start with `wp_ability_divi4_mcp_`.

| Tailwind or shadcn/ui | Divi 4 |
|---|---|
| Color token (`primary`, `muted`) | Global color; use its `gcid-…` ID |
| Component variant (`variant="outline"`) | Preset, named `Button / outline` |
| Default variant | `make_default`, which also changes **every** element of that module without a preset |
| Utility class (`p-6`, `text-lg`) | A setting in a preset |
| `rounded-lg`, `border`, `shadow-md` | `border_radii`, `border_width_all` with `border_color_all`, and `box_shadow_style` in a preset; on buttons `button_border_radius` and `button_border_width` |
| `md:`, `lg:` (small screen first) | The plain value is for desktop; `_tablet` applies up to 980 px and `_phone` up to 767 px |
| `hover:` | The suffix `__hover` with `__hover_enabled` |
| `dark:` | Does not exist. Make a second preset for text on dark sections |
| `gap-*` | `gutter_width` 1 to 4 on the row, with `use_custom_gutter` on |
| `items-stretch` | `make_equal` on the row |
| `max-w-prose` | `max_width` around `680px` in the text preset |

## Work in this order

1. **Read what is there:** `…get_site_design` for the fonts, text sizes and Customizer colors, `…list_global_colors`, `…list_presets`, and one or two good pages. Extend an existing system. Do not build a second one beside it, unless the presets belong to something else, such as a campaign or another brand: then leave them alone and start your names with a prefix.
   One font for all headings or all text of the site belongs in `…update_site_design`, not in every preset. It changes every page, so ask first.
2. **Colors:** add what is missing with `…update_global_colors`. Four come from the Customizer and can only be changed there: `gcid-primary-color`, `gcid-secondary-color`, `gcid-heading-color`, `gcid-body-color`. On many sites they still hold Divi's original values, so check them before you use them.
3. **Presets:** create them in one call, with a dry run first. Give every preset a different name; the reply lists the IDs in the order you sent them.
   On a page that exists, look for repeated looks first: `…inspect_styles` with `repeated: true`, then `…promote_styles`.
4. **Build** the page as described in `divi4`, then give elements their presets with `…style_elements`. Set single values on an element only for a real exception.
5. **Look** at the page on desktop and phone.

Presets hold settings that `wp_update_page_layout` does not write: fonts, spacing, widths and custom CSS.

## A starting set

Replace fonts and sizes with those of the site, and the colors with the `gcid-…` IDs of its global colors. The colors here are examples. `version` comes from `…list_presets`.

```json
{
  "version": "<version>",
  "changes": [
    { "module": "et_pb_section", "name": "Section / light", "settings": {
      "background_color": "#ffffff", "custom_padding": "96px||96px||true|false", "custom_padding_phone": "56px||56px||true|false", "custom_padding_last_edited": "on|phone" } },
    { "module": "et_pb_section", "name": "Section / dark", "settings": {
      "background_color": "#17423a", "custom_padding": "96px||96px||true|false", "custom_padding_phone": "56px||56px||true|false", "custom_padding_last_edited": "on|phone" } },
    { "module": "et_pb_row", "name": "Row / cards", "settings": {
      "make_equal": "on", "use_custom_gutter": "on", "gutter_width": "2", "custom_padding": "0px||0px||true|false" } },
    { "module": "et_pb_column", "name": "Card / plain", "settings": {
      "background_color": "#ffffff", "custom_padding": "28px|28px|28px|28px|true|true",
      "custom_css_main_element": "border:1px solid #d9dde3;border-radius:8px;" } },
    { "module": "et_pb_text", "name": "Text / on light", "settings": {
      "text_font": "Source Sans 3||||||||", "text_font_size": "18px", "text_line_height": "1.65em", "text_text_color": "#2b3431",
      "header_font": "Lora|700|||||||", "header_font_size": "56px", "header_font_size_phone": "36px", "header_font_size_last_edited": "on|phone", "header_line_height": "1.1em", "header_text_color": "#17302a",
      "header_2_font": "Lora|700|||||||", "header_2_font_size": "36px", "header_2_font_size_phone": "28px", "header_2_font_size_last_edited": "on|phone", "header_2_line_height": "1.2em", "header_2_text_color": "#17302a",
      "header_3_font": "Lora|700|||||||", "header_3_font_size": "24px", "header_3_line_height": "1.3em", "header_3_text_color": "#17302a",
      "max_width": "680px" } },
    { "module": "et_pb_text", "name": "Text / on dark", "settings": {
      "text_font": "Source Sans 3||||||||", "text_font_size": "18px", "text_line_height": "1.65em", "text_text_color": "#ffffff",
      "header_2_font": "Lora|700|||||||", "header_2_font_size": "36px", "header_2_font_size_phone": "28px", "header_2_font_size_last_edited": "on|phone", "header_2_line_height": "1.2em", "header_2_text_color": "#ffffff",
      "max_width": "680px" } },
    { "module": "et_pb_button", "name": "Button / main", "settings": {
      "custom_button": "on", "button_bg_color": "#1f6b5c", "button_text_color": "#ffffff", "button_font": "Source Sans 3|700|||||||", "button_text_size": "17px",
      "button_border_width": "0px", "button_border_radius": "6px", "button_use_icon": "off", "custom_padding": "14px|28px|14px|28px|true|true",
      "button_bg_color__hover_enabled": "on|hover", "button_bg_color__hover": "#17423a" } },
    { "module": "et_pb_button", "name": "Button / outline", "settings": {
      "custom_button": "on", "button_bg_color": "rgba(255,255,255,0)", "button_text_color": "#17423a", "button_font": "Source Sans 3|700|||||||", "button_text_size": "17px",
      "button_border_width": "2px", "button_border_color": "#17423a", "button_border_radius": "6px", "button_use_icon": "off", "custom_padding": "12px|26px|12px|26px|true|true" } },
    { "module": "et_pb_button", "name": "Button / on dark", "settings": {
      "custom_button": "on", "button_bg_color": "#ffffff", "button_text_color": "#17423a", "button_font": "Source Sans 3|700|||||||", "button_text_size": "17px",
      "button_border_width": "0px", "button_border_radius": "6px", "button_use_icon": "off", "custom_padding": "14px|28px|14px|28px|true|true" } },
    { "module": "et_pb_image", "name": "Image / rounded", "settings": {
      "custom_css_main_element": "border-radius:8px;overflow:hidden;" } },
    { "module": "et_pb_fullwidth_header", "name": "Hero", "settings": {
      "background_color": "#eef5f2", "custom_padding": "96px||96px||true|false", "custom_padding_phone": "56px||56px||true|false", "custom_padding_last_edited": "on|phone",
      "title_font": "Lora|700|||||||", "title_font_size": "56px", "title_font_size_phone": "36px", "title_font_size_last_edited": "on|phone", "title_line_height": "1.1em", "title_text_color": "#17302a",
      "content_font": "Source Sans 3||||||||", "content_font_size": "20px", "content_line_height": "1.6em", "content_text_color": "#2b3431",
      "custom_button_one": "on", "button_one_bg_color": "#1f6b5c", "button_one_text_color": "#ffffff", "button_one_font": "Source Sans 3|700|||||||", "button_one_text_size": "17px", "button_one_border_width": "0px", "button_one_border_radius": "6px", "button_one_use_icon": "off", "button_one_custom_padding": "14px|28px|14px|28px|true|true",
      "custom_button_two": "on", "button_two_bg_color": "rgba(255,255,255,0)", "button_two_text_color": "#17423a", "button_two_font": "Source Sans 3|700|||||||", "button_two_text_size": "17px", "button_two_border_width": "2px", "button_two_border_color": "#17423a", "button_two_border_radius": "6px", "button_two_use_icon": "off", "button_two_custom_padding": "12px|26px|12px|26px|true|true" } }
  ]
}
```

Make only the presets the page needs. Fullwidth sections have presets of their own, under `et_pb_section_fullwidth`.

**Names of settings.** `wp_list_layout_elements` does not list all of them. Those for text follow a pattern: the part, then `_font`, `_font_size`, `_text_color`, `_line_height` or `_letter_spacing`. A name that does not exist is refused, so a dry run tells you.

| Module | Parts |
|---|---|
| `et_pb_text` | `text`, `link`, `ul`, `ol`, `quote`, `header`, `header_2` to `header_6` |
| `et_pb_blurb`, `et_pb_slider`, `et_pb_signup`, `et_pb_cta` | `header`, `body` |
| `et_pb_fullwidth_header` | `title`, `subhead`, `content` |
| `et_pb_contact_form` | `title`, `form_field` |
| `et_pb_accordion` | `toggle`, `closed_toggle`, `body` |
| `et_pb_toggle` | `title`, `body` |
| `et_pb_tabs` | `tab`, `body` |
| `et_pb_testimonial` | `body`, `author`, `position`, `company` |
| `et_pb_team_member` | `header`, `position`, `body` |
| `et_pb_pricing_tables` | `header`, `subheader`, `price`, `body` |
| `et_pb_number_counter` | `number`, `title` |
| `et_pb_menu` | `menu` |

Buttons inside a module take the names of `Button / main`, such as `button_text_size`, or `button_one_…` and `button_two_…`, with `custom_button`, `custom_button_one` or `custom_button_two` on.

How values are written:

- **Font:** `Family|weight|||||||`, such as `Lora|700|||||||`. The family is a name from Google Fonts, written exactly. A wrong name is not refused; the browser shows another font.
- **Spacing:** top, right, bottom, left, then whether top and bottom and left and right are linked: `96px||96px||true|false`. An empty part keeps the default.
- **Defaults:** Divi leaves out a value that equals its own default, and then a rule of the theme may win. An `h3` of `22px` is the default and shows at 20 px in narrow columns; `24px` is kept.
- **Other screens:** add `_tablet` or `_phone` to the name, and send `<field>_last_edited` as `on|phone`. Without it Divi ignores the values.
- **Custom CSS:** declarations only, no selectors and no `<`, `[`, `]`, `"` or `\`.

## Components

| You need | Use | Notes |
|---|---|---|
| Hero with two buttons side by side | `et_pb_fullwidth_header` in a fullwidth section | It has its own preset; button presets do not reach its buttons. Two `et_pb_button` in one column stand below each other |
| Card | Column with a card preset, holding text, image and button modules | The row needs `Row / cards` for equal height. Do not put a card in a card |
| Card with icon | `et_pb_blurb` | `use_icon`, `icon_color`, `image_icon_width` |
| Alert, call to action | Section with a background color | One heading, one sentence, one button. `et_pb_cta` puts them in one module |
| Accordion, FAQ | `et_pb_accordion`, or `et_pb_toggle` for a single one | |
| Tabs | `et_pb_tabs` | Only for equal alternatives; tabs hide text from people who skim |
| Form | `et_pb_contact_form`, `et_pb_signup` | Set the address that receives the mail in `email`. Send a test message only when the person agrees |
| Badge, eyebrow line | `et_pb_text` with its own preset | |
| Separator | `et_pb_divider` | `color`, `divider_weight` |
| Quote | `et_pb_testimonial` | Real quotes only |
| Prices | `et_pb_pricing_tables` | |
| Figures | `et_pb_number_counter` | Real figures only |
| Navigation | `et_pb_menu` in a Theme Builder header | |
| Carousel | `et_pb_slider` | Avoid for important content; most visitors see the first slide only |
| Dialog, drawer, tooltip, command menu, data table | No module | Say so. Do not imitate them with custom CSS |

## Layout

- Use one spacing scale: 8, 16, 24, 48, 96 px. Less space inside a group than between groups.
- Set backgrounds on sections, which reach the full width of the window. A strong call to action works best there, not in a small box.
- Keep cards of one row at the same height and on one line.
- Two columns become one on phones, in the order of the page. Put the text column first when its heading should come first.
- At most six text sizes and two fonts.

## Accessibility

- One `h1` on a page, then `h2` and `h3` in order. Choose the level for the structure and the size in the preset.
- White text on Divi's original blue `#2ea3f2` reaches only 2.75:1. Choose a darker button color.
- Contrast of 4.5:1 for text and 3:1 for headings from 24 px, also on hover. Text on a photo needs a dark layer over the photo: `background_color_gradient_overlays_image` with a gradient in the section preset.
- Aim for buttons 44 px high on phones; the padding of `Button / main` gives that. The WCAG minimum is 24 px.
- Never remove focus outlines with custom CSS.
- Link text says where it goes. Not "Click here".

## Links within a page

Give the target an ID, then link to it with `#contact`:

```json
{ "post_id": 42, "version": "<version>", "elements": [ { "address": "4", "css_id": "contact" } ] }
```

## Check

Read back the presets you made, then look at the page at about 1440 and 390 px wide: fonts loaded, cards even, buttons clearly buttons, nothing cut off. If you cannot see the page, say so and ask the person to look.
