A notification's message and subject and a confirmation message are Antlers templates. In a notification's message write a submitted field as `{{ submission:<handle> }}`. In a subject on Statamic 6.43, a confirmation message or a query string write the bare handle, for example `{{ name }}`, and `{{ id }}` for the submission's ID.

On Statamic 6.43 the instructions of the form settings screen's **Email** section list the tags below. The add-on does not define the ones marked *application*: they work only when the application defines them and lists the tag, beside `@default`, in `statamic.antlers.allowedContentTags`.

| Tag | Result |
| --- | --- |
| `{{ admin_email }}` | *Application.* The site's default email address. |
| `{{ form:title }}` | The form's title. |
| `{{ form:handle }}` | The form's handle. |
| `{{ submission:id }}` | The submission's ID, in a notification's message. |
| `{{ submission:<handle> }}` | A submitted field's value, in a notification's message. Replace `<handle>` with the field's handle, for example `{{ submission:email }}`. |
| `{{ all_fields }}` | *Application.* Every submitted field, formatted. |
| `{{ referrer }}` | *Application.* The referring page's URL. |
| `{{ ip }}` | *Application.* The submitter's IP address. |
| `{{ today }}` | The current date. Statamic supplies it to a notification's message, not to its subject or to a confirmation, and prints it in the site's date format. |
| `{{ today:time }}` | *Application.* The current time. |
| `{{ today:timestamp }}` | *Application.* The Unix timestamp. |
| `{{ today format="Y-m-d" }}` | The date in a format of your choosing, such as `M. j, Y` for `Jan. 1, 2025`. Available where `{{ today }}` is. |

Where the application defines `{{ all_fields }}`, the help lists these parameters: `show_value="true"` for the stored value instead of the label, `show_empty="true"` to include fields with no value, and `hide_hidden="true"` to leave out hidden field types. When a notification has no message, Statamic's list of fields is sent, and the add-on lists each set of a replicator field under its label with each subfield's label and value.

While quiz scoring is on, the help also lists the quiz and survey tags: see [Quiz and survey tags](Quiz-and-survey-tags.md).

Where the tags run: [Send notifications](Send-notifications.md) and [Choose what visitors see after submitting](Choose-a-confirmation.md).
