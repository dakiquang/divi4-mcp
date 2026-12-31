# Shop pages and product templates

The modules that start with `et_pb_wc_` exist only while WooCommerce is active. Get their fields from `wp_list_layout_elements` like those of any module.

## A list of products on a page

`et_pb_shop` with `type` as `latest`, `featured`, `sale`, `best_selling` or `top_rated`, `posts_number` and `columns_number`. Choosing categories is not possible with these tools: duplicate a module that has them, or ask the person to choose them in the Divi Builder.

## A template for products

As in [dynamic-template.md](dynamic-template.md), with `singular:post_type:product:all` as the condition. The modules show the product of the page by themselves, so they need no dynamic content.

| Part | Module |
|---|---|
| Way back | `et_pb_wc_breadcrumb` |
| Messages such as "added to the cart" | `et_pb_wc_cart_notice`. Do not leave it out |
| Pictures | `et_pb_wc_images` |
| Name, rating, price | `et_pb_wc_title`, `et_pb_wc_rating`, `et_pb_wc_price` |
| Short description | `et_pb_wc_description` |
| Choice, quantity and button | `et_pb_wc_add_to_cart` |
| Stock, SKU and categories | `et_pb_wc_stock`, `et_pb_wc_meta` |
| Description, details and reviews | `et_pb_wc_tabs` |
| More products | `et_pb_wc_related_products`, `et_pb_wc_upsells` |

Try the template on one simple product and one with variations before it is used on all.

## Cart and checkout

Change their look only when the person asks for exactly that. Keep every module that is there: a checkout without its payment or address part takes no orders. Work on a copy, and ask the person to place a test order before and after it goes live.

## Take care

- Prices, stock and product data belong to WooCommerce. Do not type them into a text module.
- Orders and customers are personal data. You need none of it for design work: do not read it.
