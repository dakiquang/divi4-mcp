# Contact form

Divi's form is `et_pb_contact_form`, with one `et_pb_contact_field` inside for each field. If the site uses a form plugin with a Divi module, use that one: it may store the entries. Divi's form only sends an email and keeps nothing.

Ask who gets the messages. Never guess an address. Until you know it, leave `email` out, keep the page a draft and say so: without an address Divi sends to the administrator, on a multisite network to that of the whole network.

```json
{
  "post_id": 42,
  "version": "<version>",
  "ops": [
    { "op": "insert", "element_type": "et_pb_contact_form", "parent": "2.0.0", "ref": "$form",
      "fields": { "title": "Ask us", "email": "office@example.com", "submit_button_text": "Send", "success_message": "Thank you. We reply within two days.", "captcha": true } },
    { "op": "insert", "element_type": "et_pb_contact_field", "parent": "$form", "fields": { "field_id": "Name", "field_title": "Name", "field_type": "input", "fullwidth_field": false } },
    { "op": "insert", "element_type": "et_pb_contact_field", "parent": "$form", "fields": { "field_id": "Email", "field_title": "Email", "field_type": "email", "fullwidth_field": false } },
    { "op": "insert", "element_type": "et_pb_contact_field", "parent": "$form", "fields": { "field_id": "Message", "field_title": "Message", "field_type": "text", "fullwidth_field": true } }
  ]
}
```

- `field_id` is needed, used once in a form, and has only letters, digits and `_`.
- `field_type` is `input`, `email`, `text` (several lines), `checkbox`, `radio` or `select`. The options of the last three cannot be written with these tools: duplicate a field that has them, or ask the person to fill them in in the Divi Builder.
- A field is required unless `required_mark` is `false`. Ask for as little as possible.
- Two fields with `fullwidth_field: false` stand side by side.
- `captcha` is a small sum, and is on unless you send `false`. reCAPTCHA needs an account that is set up in Divi.
- Promise a time to reply in `success_message` only when the person gave it.
- Labels are inside the fields as placeholders in Divi's form. Keep them short.
- `"ref": "$form"` gives the new form a name, so that the fields can use it as `parent` in the same call.
- Style it with a preset for `et_pb_contact_form`. The button takes the names of a button preset, such as `custom_button`, `button_bg_color` and `button_text_size`; the fields take `form_field_…` and the title `title_…`. See `divi4-ui-styling`.

**Check.** Send one test message only when the person agrees, with made-up data, and ask whether it arrived. That the page shows the success message does not prove that the email was delivered.
