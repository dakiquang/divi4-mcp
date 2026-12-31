# Template for blog posts or another post type

One layout that fills itself from each post: title, image, date, author and text.

Tools: `…list_template_conditions`, `…create_template`, `…add_section`, `wp_update_page_layout`, `…list_dynamic_content`, `…set_dynamic_content`, `…update_template`.

1. **See what is there.** `…list_template_conditions` lists the conditions and templates. Each condition is used by one template only. "All Posts" is `singular:post_type:post:all`.
2. **Create the template**, turned off, with a body of its own. Leave out the header and footer: they stay those of the default template.

```json
{ "name": "Blog post", "use_on": ["singular:post_type:post:all"], "body": { "empty": true } }
```

3. **Build the body** with its `layout_id` as `post_id`: `wp_get_page_layout` for the `version`, then `…add_section`, for example one row for the title and the image, one for the text, one for the way on to other posts.
4. **Add the modules** in one call. The text of the post comes from `et_pb_post_content`: without it the posts lose their text. Use `et_pb_heading` for the title: it is an `h1` unless told otherwise. Use `et_pb_text` for the date and `et_pb_image` for the picture. `et_pb_post_nav` leads to the next post, `et_pb_comments` shows the comments. `et_pb_post_title` shows title, author, date and image in one module, without any binding; choose it when the standard look is enough.
5. **Fill the fields.** `…list_dynamic_content` with the `address` of a module lists its fields and the `sources`. Then set them in one call:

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
7. **Try it on one post.** Set `use_on` to a single post with `…update_template`, turn the template on, and look at the post. Choose one with a long title, and one without a featured image: the image module then shows nothing, so look at the space it leaves.
8. When the person agrees, set `use_on` to all posts. Tell them how many posts change.

Undo with `…undo_site_change` and the `change_id` of `…update_template`, or turn the template off.

For a list of posts use `et_pb_blog`. In a template for categories or the blog, `use_current_loop: true` makes it show the posts of that page.
