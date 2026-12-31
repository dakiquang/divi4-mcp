# Show something only to some visitors, or for some time

`…set_display_conditions` gives a section, row or module conditions, such as signed in or not, a role, a date, a page or what is in the cart.

1. **Ask what happens for everybody else.** Often there must be a second element with the opposite condition, or a gap is left.
2. **Read what is there:** the same call with `dry_run: true` and without `conditions` returns the present list. A list you send replaces it. To keep a condition, send its `id`.
3. **Set it.** `match: "all"` means that every condition must be true, `any` that one is enough.

```json
{
  "post_id": 42, "version": "<version>", "address": "1", "match": "all",
  "conditions": [
    { "type": "dateTime", "rule": "isAfter", "date": "2027-03-01" },
    { "type": "dateTime", "rule": "isBefore", "date": "2027-03-15" }
  ]
}
```

4. **Check both sides:** as a visitor who should see it and as one who should not. Dates use the time zone of the site.

**It is not a lock.** The text can still be found, for example by search or in the REST API. Do not put prices for members, passwords or personal data behind a condition. Say so when the person asks for "only members may see this", and suggest a membership plugin.

**Page caches** store one version of the page for everybody. With a cache plugin, a caching host or a CDN, a page with conditions about the visitor or the time must be left out of the cache. Tell the person.
