Each notification email on a form can be switched off, sent only when conditions pass, and sent to recipients chosen from the submission. On Statamic 6.43 these are columns the add-on adds to Statamic's own **Email** section on the form settings screen. Statamic 6.44 moved email notifications to a form's connections screen, where the add-on adds no columns: a notification saved earlier keeps its stored settings until the form's Email connection is saved there, which removes them. A new one uses Statamic's own fields.

With the `control_panel` switch off the added columns are not shown, and with the `notifications` switch off notifications send the way Statamic's own job sends them (see [Configuration](Configuration.md)).

## Steps

1. On Statamic 6.43, open the form's settings screen and add an email under **Email**, or open an existing one.
2. Give it a **Name**, a **Subject** (required) and a **Message** (required). The message is rich text with [merge tags](Merge-tags.md).
3. Choose who receives it: **TO**, **CC**, **BCC** and **Reply To** each have a recipient type (see below).
4. Optionally set a **From Name**, and **Conditional Logic** to send only for some submissions.
5. Save the form.

## Added columns

| Column | Handle | Effect |
| --- | --- | --- |
| **Active** | `enabled` | On by default. Off, the notification is skipped. |
| **Name** | `name` | A name for the notification, used in the debug log line when it has no TO recipient and, on Statamic 6.43, when it is inactive. A notification its conditions skip is not logged. |
| **TO**, **CC**, **BCC** and **Reply To Recipient Type** | `to_type`, `cc_type`, `bcc_type`, `reply_to_type` | How each recipient is chosen. |
| **From Name** | `from_name` | The name shown as the sender. The field appears while **Sender** is filled in. |
| **Message** | `message` | The body, in rich text. |
| **Conditional Logic** | `conditional_logic` | Send only when the conditions pass. See [Conditional logic](Conditional-logic.md). |

## Recipient types

| Type | Fields | Recipients |
| --- | --- | --- |
| **Enter One or More Email Addresses** | the recipient field | The addresses written there. A merge tag in them is resolved when the email is sent. |
| **Select a Form Field** | **Recipient(s) Field** | The address the visitor submitted in that field. The list offers only required fields of a fieldtype with the handle `email`, so a **Text** field that takes an email address is not offered. |
| **Configure Conditional Routing** | **Recipients Conditional Routing** | A list of rows (a field, an operator, a value and an address). Every row that matches the submission adds its address. |

Addresses taken from the submission (a form field or routing) are kept only when they are valid email addresses and hold no template characters (`{` or `}`) or control characters. A notification that resolves no TO recipient is not sent.

## When a notification is sent

For each notification, in order: an inactive one is skipped, then **Conditional Logic** is evaluated and a failing one is skipped, then recipients are resolved and one with no TO recipient is skipped. Notifications are decided independently, so one skipped notification never stops another.

## Links in the message

A link to a page or a file of the site is sent with the full address of the site, so it opens from an email program. Links to other sites, `mailto:` and `tel:` links, and links whose address is a merge tag are sent as written.

## Attached files

A notification attaches uploaded files only when its own **Attachments** setting is on, and then only from the upload fields flagged to attach. The flag belongs to the field, so it applies to every notification of the form. On Statamic 6.43, open an **Assets** field in the form's blueprint and turn on **Attach to Email** (`attach_to_email`). Statamic 6.44 and later edit form fields on another screen, where the toggle is not shown: set `attach_to_email: true` on the **Assets** or **Form Upload** field in the form's own YAML file, under `fields`, or in its blueprint file when the form has not been saved since the upgrade. A field without it is left out of every notification. On Statamic 6.43 a **Files** field is attached as Statamic attaches it. On 6.45 a form's **Files** field becomes a **Form Upload** field and needs the flag too. A field the form imports from a fieldset cannot be flagged from the form's blueprint, and a field nested in a **Group** is never attached. With the `notifications` switch off, or a notification job of the host's own in `statamic.forms.send_email_job`, the toggle is not shown, and Statamic's own email attaches every upload field when **Attachments** is on.

## Queued notifications

A notification sent from a queue worker cannot see the visitor's request. With the `submission_data` switch on, the add-on captures the visitor's IP address, referrer, query parameters and site when the form is submitted and makes them available while the email renders (`FormRequestContext::active()`). It includes no tag that prints them: the application's own `{{ ip }}` and `{{ referrer }}` tags must read them from there. With the switch on, a warning is also logged when a notification is queued without a captured context. With it off, nothing is captured and nothing is logged. See [Save submission data](Save-submission-data.md).

## Reference

- [Merge tags](Merge-tags.md): what the message and subject can contain.
- [Configuration](Configuration.md): the `notifications` and `control_panel` switches.
