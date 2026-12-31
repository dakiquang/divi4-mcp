# Template for blog posts or another post type

One layout that fills itself from each post: title, image, date, author and text.

Tools: `…list_template_conditions`, `…create_template`, `…add_section`, `wp_update_page_layout`, `…list_dynamic_content`, `…set_dynamic_content`, `…update_template`.

1. **See what is there.** `…list_template_conditions` lists the conditions and templates. Each condition is used by one template only. "All Posts" is `singular:post_type:post:all`, and one post is `singular:post_type:post:id:<ID>`.
2. **Create the template**, turned off, with a body of its own, for one post first. Leave out the header and footer: they stay those of the default template.

```json
{ "name": "Blog post", "use_on": ["singular:post_type:post:id:57"], "body": { "empty": true } }
```

3. **Build the body** with its `layout_id` as `post_id`: `wp_get_page_layout` for the `version`, then `…add_section`, for example one row for the title and the image, one for the text, one for the way on to other posts.
4. **Add the modules** in one call. The text of the post comes from `et_pb_post_content`: without it the posts lose their text. Use `et_pb_heading` for the title: it is an `h1` unless told otherwise. Its size is `title_font_size`, better set in a preset with a value for phones. Use `et_pb_text` for the date and the author, and `et_pb_image` for the picture. `et_pb_post_nav` links to the previous and the next post; the newest post has no next one. `et_pb_post_title` shows title, author, date and image in one module without any binding, always in that arrangement; choose separate modules when the person describes an arrangement or a style.
   **Comments:** a body of your own also takes the place of the comments and their form. Add `et_pb_comments` when the posts have comments, or ask.
5. **Fill the fields.** `…list_dynamic_content` with the `address` of a module lists its fields and the `sources`, which are the same for every module. The author is `post_author`. Then set them in one call:

```json
{
  "post_id": 310,
  "version": "<version>",
  "fields": [
    { "address": "0.0.0.0", "field": "title", "source": "post_title" },
    { "address": "0.0.0.1", "field": "content", "source": "post_date", "settings": { "before": "Published on " } },
    { "address": "0.0.0.2", "field": "src", "source": "post_featured_image" }
  ]
}
```

   Send only the `settings` that the list names for a source.
6. **Custom fields** are among the sources when a post has them. Every visitor sees the value of a bound field. Never bind one that holds something private.
7. **Try it on one post.** Turn the template on with `…update_template` and look at the post: is everything there, and does the title have the size you set? Then try a post with a long title and one without a featured image, by changing `use_on`. Without an image the module shows nothing, so look at the space it leaves.
8. When the person agrees, set `use_on` to all posts, with a dry run first. Tell them how many posts change.

To take it back, turn the template off. `…undo_site_change` with the `change_id` of `…update_template` undoes the last change of its settings, and with that of `…create_template` it puts the template in the Trash.

For a list of posts use `et_pb_blog`. In a template for categories or the blog, `use_current_loop: true` makes it show the posts of that page.
