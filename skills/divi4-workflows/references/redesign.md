# Give an existing page a new look

The texts, links, forms and the address of the page stay. Only the design changes, unless the person asked for more.

1. **Take stock.** Read the page with its settings. Write down the sections in order, and every link, image, form and ID. This list is your check at the end.
2. **Look for a system.** `…get_site_design`, `…list_global_colors`, `…list_presets`, and `…inspect_styles` with `repeated: true` and the `post_id`: it shows buttons, texts and cards that look the same but are styled one by one.
3. **Agree on the direction** before you change anything: what the page should achieve, what stays, which sections move or go. Three to five sentences are enough. If the look itself is open, use the skill `divi4-ui-ux-pro-max`; for presets, `divi4-ui-styling`.
4. **Make a copy** with `wp_duplicate_post`.
5. **Clean up the styles first.** Turn repeated styles into presets with `…promote_styles`; the page looks the same afterwards. Now one preset changes them all.
6. **Then the design.** New presets for this page, with names of their own. Do not change a preset or global color that other pages use, unless the person wants the whole site to change.
7. **Then the structure.** Move and add sections last. Duplicate a section that exists rather than building a similar one.
8. **Remove leftovers.** `…change_attributes` takes settings off elements that would win over the new presets, such as an old `background_color`. Name the elements or the modules, and do a dry run.
9. **Check** against the list of step 1 and with [check.md](check.md). Then show the preview link and wait. The person decides when the copy replaces the page.

Presets and global colors are shared. New ones made for the copy show nowhere else; changed ones are live at once.
