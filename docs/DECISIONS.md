# Decision log

The canonical record of **why** this repository is the way it is: the reasoning and the **rejected alternatives** behind decisions that have closed. It is the guard against silently reopening a settled decision.

**Consult it before acting.** Before proposing a change, reopening a question, or picking an approach, check here first: the path under consideration may already be a decided-and-recorded one, or an explicitly rejected one. If it is, follow the record (or make the case to revisit it); do not quietly re-decide.

**When a seam closes, record the verdict in both places.** Capture the *what*, *why* and rejected alternatives **here** (the cross-ticket index) **and** in the GitHub issue's `## Decision` section (the per-ticket record), keeping the two in sync. This file does not replace the issue tracker, which stays the system of record for a single ticket's status.

See the [`design-decision-forks`](../.claude/rules/design-decision-forks.md) rule for how a fork is surfaced and driven to resolution before its verdict lands here.

## How to add an entry

Oldest first, one entry per closed decision, so **a new entry is appended to the end of the file**. Keep it terse; the issue carries the depth. Each entry is preceded by exactly one blank line, which `.claude/skills/decision-log/scripts/check-decision-log-order.mjs` enforces along with the date order. The file is marked `merge=union` in `.gitattributes`, so two branches that each append an entry merge without a conflict.

```markdown
## YYYY-MM-DD: <short decision title> (<#issue or area>)

**Decision.** <what was decided, in a sentence or two>

**Why.** <the reasoning that settled it>

**Rejected.** <the alternatives considered, and why each lost>

**Companion.** <link to the GitHub issue holding the full reasoning>
```

---

## 2026-10-14: Started from the add-on template (repository setup)

**Decision.** This repository started from `UAMS-Web/statamic-addon-template`. It carries no synced files (`.agents/`, `.claude/`, `.cursor/`) and no `LICENSE`, and `composer.json` has no `license` field.

**Why.** The shared rules and skills reach a repository by onboarding it to the sync in `UAMS-Web/uams-claude-skills`, not by copying a snapshot that goes stale. The license waits on the general decision from UAMS legal in `UAMS-Web/uams-statamic#261`.

**Rejected.** Snapshotting the synced files into the template: every new add-on would begin with a stale copy that conflicts with its first sync pull request. Copying a license from an existing add-on: legal has not decided which license applies.

**Companion.** `UAMS-Web/uams-statamic#261`.

## 2026-10-22: The ruleset requires one aggregate check, and the drift check is removed (UAMS-Web/uams-claude-skills#298)

**Decision.** `ci.yml` ends in a `CI` job that `needs:` every other job and fails unless each reports `success`. The organization ruleset for this repository requires `CI`, `Attribution footer` and `Closing keywords` and no per-job name. `check-required-checks.yml`, `scripts/check-required-checks.mjs` and its test are removed.

**Why.** The ruleset listed a name per job, so every rename or added job meant editing the ruleset, and the drift check existed only to report when the two lists disagreed. With one aggregate name the lists cannot disagree: a job that is missing from the `needs:` of `CI` is the only drift left.

**Rejected.** Keeping the drift check beside the aggregate: it would compare a list of three names with job names it no longer has to match. Gating `CI` on a remote-CI variable: this repository is public and runs every job on every pull request.

**Companion.** `UAMS-Web/uams-claude-skills#292`, `UAMS-Web/statamic-multisite-forms#198`.

## 2026-10-23: The add-on goes to Packagist on MIT, ahead of UAMS legal's decision (#7)

**Decision.** The operator decided on 2026-10-15 to publish `uams-web/statamic-form-settings` on Packagist, the same way as `UAMS-Web/statamic-alpine-csp-forms`, so that `UAMS-Web/uams-statamic` can require it by name. The add-on is MIT licensed (`LICENSE`, `"license": "MIT"`), matching `UAMS-Web/statamic-multisite-forms`, ahead of `UAMS-Web/uams-statamic#261`. The Marketplace is not part of this decision.

**Why.** A public Packagist package needs a declared license, and `uams-statamic` requires the add-on by Composer name rather than by path. Matching the sibling add-on keeps one license across the add-ons that site requires, and the file can change if UAMS legal decides otherwise.

**Rejected.** Waiting for UAMS legal before declaring a license: the package cannot be listed without one, and the site cannot require it by name until it is listed. Requiring the add-on from a path repository: it ties the site to one machine's checkout.

**Companion.** `UAMS-Web/uams-statamic#263`, `UAMS-Web/uams-statamic#261`.

## 2026-10-23: Host-specific Control Panel assumptions become configuration (#15)

**Decision.** The confirmation page pickers read their collections from `confirmation_page_collections` (default `['pages']`). The Article Bard toolbar no longer includes `bts_attributes`; `article_bard_extra_buttons` adds it back. The URL placeholder is neutral (`https://example.com/`). The Quiz Settings section and the quiz and survey merge-tag help appear only when `quiz_scoring` is on, which defaults to off.

**Why.** The add-on is published for any Statamic site, and nothing in it scores a quiz, names a UAMS domain or ships the `bts_attributes` button.

**Rejected.** Detecting a scorer by class or container binding: the scorer lives in the host site today, so there is nothing stable to detect. Keeping the UAMS defaults on: the add-on would show every other site controls that do nothing.

**Companion.** `UAMS-Web/uams-statamic#263` sets `FORM_SETTINGS_QUIZ_SCORING=true` and `article_bard_extra_buttons` to keep its current screen.

## 2026-10-23: An unreadable schedule date closes the form (#14)

**Decision.** A form with scheduling on and a start or end date that cannot be read is closed, with the state `schedule_unreadable` and the default closed message. The catch narrows to Carbon's `InvalidFormatException`. A blank date still means no limit.

**Why.** Treating an unreadable date as no limit left a form open past an end date nobody could see was broken.

**Rejected.** Staying open with a logged warning: the warning reaches only the log, and an unreadable end date still never closes the form.

## 2026-10-23: A Bard confirmation message is rendered as HTML with Antlers over it (#13)

**Decision.** A `confirmation_message` stored as a Bard document is augmented to HTML, Antlers runs over it with the submission context a plain-string message already gets, and the result is printed as Bard HTML without sanitizing. An empty message keeps Statamic's own success text.

**Why.** The field is a Bard field, so every stored message was an array that rendered as nothing. Only super users and roles with `configure forms` can edit a confirmation, so the content has the trust a plain-string message already had.

**Rejected.** Dropping Antlers (merge tags such as `{{ name }}` would stop working), an allow-list sanitizer (needs a new dependency), escaping (loses Bard formatting) and a restricted Antlers context (new code for little gain given who can edit).

## 2026-10-23: Each parallel test worker gets its own asset container directory (#19)

**Decision.** `tests/TestCase.php` points the asset container store at a directory named for the parallel worker token, beside the one Statamic's `AddonTestCase` shares.

**Why.** The shared directory is read by every worker. A container one worker saves on a disk only that worker has faked fails another worker's entry save with "Disk [attach_to_email_disk] does not have a configured driver", which showed up as an intermittent failure in `FormConfirmationTest`. The cause the ticket suspected, a container outliving its cleanup, was not the cause: the cleanup already runs after every test, and a neighbor reads the file while the saving test is still running.

**Rejected.** Hardening the cleanup in `FormEmailAttachToEmailTest`: it cannot close a window that exists while the test is running.

## 2026-10-29: Quiz and survey scoring move into this add-on behind quiz_scoring (UAMS-Web/uams-statamic#264)

**Decision.** The quiz and survey scorers, the `quiz` and `survey` tags, the `quiz` and `likert_scale` fieldtypes and their rules move here from `UAMS-Web/uams-statamic`, as `UAMS-Web/uams-statamic#262` was revised on 2026-10-29. The existing `quiz_scoring` key switches them, and it now defaults to on, with a missing key read as on. Off, the tags render nothing and the Quiz Settings section and merge-tag help are absent; the fieldtypes and their public form views register either way. While scoring is on, the add-on adds `quiz`, `quiz:*`, `survey` and `survey:*` to `statamic.antlers.allowedContentTags`, after the host's entries, and after Statamic's defaults when the host sets no list, unless the host sets `quiz_tags_in_user_content` to false.

**Why.** The key's old default, off, rested on "nothing in this add-on scores a quiz", which no longer holds, and the site that uses it ran 0.1.0, where the section always showed: on by default keeps that site as it was. The fieldtypes stay registered for the reason the other fieldtypes do: a stored blueprint names them. Statamic's default user-content allowlist names only its own tags and the host's `App\Tags`, so a confirmation or email that used `{{ quiz:score }}` would render nothing once the tag left the host; the operator chose the add-on adding the tags itself, with an opt-out, over each host editing its allowlist. The quiz field view resolves its control the way Statamic's `Fieldtype::view()` does, because the host's copy it used to name exists only in that host.

**Rejected.** A `features.quiz_scoring` switch: the key already existed and gates the same section. Keeping the default off: the site would lose its grading section and results on upgrade unless it set an environment variable. Registering the fieldtypes only when scoring is on: a stored quiz form would stop rendering. Leaving the allowlist to each host: every confirmation and email using the tags breaks silently in a host that misses the step.

**Companion.** `UAMS-Web/uams-statamic#264`, `UAMS-Web/uams-statamic#262`.

## 2026-11-01: Submission metadata and request context move into this add-on behind submission_data (UAMS-Web/uams-statamic#265)

**Decision.** The listeners that save the `_*` submission metadata (`AppendSubmissionMetadata`), capture the submitter's request context (`CaptureFormRequestContext`) and warn about a form email queued without it (`WarnWhenFormEmailQueued`) move here from `UAMS-Web/uams-statamic`, with `FormRequestContext` and `FormRequestSubmissionContext`. They are switched by `features.submission_data`, which defaults to off, and are registered in `bootAddon()` only while it is on. The site that names a submission's site through the multisite forms add-on is reached through a new `SubmissionSite` contract with a plain default, `CurrentSubmissionSite`, that a host rebinds. No package is added.

**Why.** The metadata and the context are one feature that reads the same request, and the notification job already carries a `requestContext` that only this feature fills. The multisite add-on supplies the one dependency the listeners had, the site of the page a form was on; a contract with the same shape as `SubmissionContext` keeps this add-on free of that package. Registration in `bootAddon()` runs after a host's own listeners are registered, so the metadata and the capture follow a host check such as per-choice submission limits, which stay in the site.

**Rejected.** Defaulting the switch to on: the site would have gained listeners it already registers itself. Requiring the multisite forms add-on: it is a hard dependency for a feature that only needs a site name. Registering the listeners in `register()`: they would run ahead of a host's refusal and save metadata for a submission the host then rejects.

**Companion.** `UAMS-Web/uams-statamic#265`.

## 2026-11-24: Core `enabled` and `conditions` decide whether a notification row sends on Statamic 6.44 (#117)

**Decision.** Where Statamic 6.44 evaluates a connection row (`enabled` and `conditions`, through `ConnectionLogic::passes`, before the send job exists), that is the authoritative gate. The add-on's `conditional_logic` is read only from a stored row that already carries it, and the add-on settings save no longer writes `connections.email`.

**Why.** Core's gate runs earlier and has the 6.44 authoring screen, while the add-on's grid that authored `conditional_logic` no longer exists there. A row authored on 6.44 therefore carries `conditions` only, and a row saved before carries `conditional_logic` only, so one system decides each row in practice.

**Rejected.** Making `conditional_logic` authoritative: nothing on 6.44 can author it. Mapping `conditional_logic` to `conditions` in this change: the operator sets are not confirmed to correspond, so the mapping and the retirement of the add-on evaluator wait for the follow-up.

**Companion.** `UAMS-Web/aether-form-settings#117`, `UAMS-Web/aether-form-settings#123`.

## 2026-11-24: An empty question label follows core's humanized handle on `statamic/cms` 6.44, and the quiz names the Forms 2 choice views (#120)

**Decision.** The scorers keep reading `Field::display()` and falling back to the handle only when it is empty. On 6.44 Statamic drops an empty `display` while it builds the blueprint, so a question with no label reports its humanized handle (`Q1`) there and the bare handle (`q1`) on earlier releases; the scorer tests assert each. The quiz fieldtype names the Forms 2 view for its control (`multi_choice` for `radio`, `dropdown` for `select`, `checkboxes` for `checkboxes`), published copy first, and the fieldtype's own view on earlier releases.

**Why.** The humanized label is what the Control Panel and the submission show for the same field on 6.44, so reading anything else would make the scored label disagree with the form. Statamic's own `Fallback::view()` would pick `yes_no` for `radio`, because it takes the first Forms 2 type wrapping that fieldtype, which is not a list of the configured answers.

**Rejected.** Reading the stored `display` key directly to keep `q1` on 6.44: it also changes a missing display from `Q1` to the handle on every release, which `SurveyScorerTest` pins. Using `Fallback::view()` unchanged: renders a quiz as a yes/no control.

**Companion.** `UAMS-Web/aether-form-settings#120`.

## 2026-11-24: The add-on keeps its Restrictions settings beside Statamic 6.44's Access settings, and `require_login_message` has one owner (#118)

**Decision.** The add-on keeps `limit_entries*`, `schedule_form*` and `require_login_query`, and core's Access settings (`close_date`, `submission_limit`, `closed_message`, `require_login`) apply alongside them: a form is closed when either closes it, and core refuses first, with its own message. `require_login_message` is declared once, by core when core defines it, shown for either login rule, so one stored message serves both. No stored value is migrated.

**Why.** The add-on covers what core lacks (a start date, a `year` period, the query-string login rule), and the stored keys are the same keys the enforcement and the `restriction` tag read. A shared handle was the only collision, and one stored value of one meaning (the message shown when login is required) can serve both rules.

**Rejected.** Migrating `limit_entries*` to `submission_limit` and `schedule_form` to `close_date`: core has no start date or `year` period, and core counts finalized submissions where the add-on counts all stored ones, so a mechanical migration would change what a stored limit means. Renaming the add-on's message handle: it would orphan every stored message and leave two messages for one situation.

**Companion.** `UAMS-Web/aether-form-settings#118`.

## 2026-12-13: The add-on declares the `attach_to_email` setting it reads (#199)

**Decision.** The notification email keeps leaving out an `assets` or `form_upload` field whose config does not set `attach_to_email`, and the add-on now declares that setting itself: an **Attach to Email** toggle in the field's settings, shown only while a form blueprint's field is edited and only with the `notifications` switch on. A middleware on the Control Panel adds the toggle to the class each handle resolves to for the length of the field editor's request, and removes it again. It is registered only while the add-on's own job sends notifications. Two limits are accepted: a field a form imports from a fieldset cannot be flagged from the form's blueprint, and an `assets` field nested in a Group is offered the toggle though only top-level fields are attached.

**Why.** `UAMS-Web/aether-fieldtypes#229` removed the toggle from that package's `Assets` fieldtype, so a new field could no longer be flagged and every new upload field was left out of the email. The add-on that reads the setting is the one that should declare it.

**Rejected.** Dropping the filter: uploads that are not sent today would start being emailed. Restoring the toggle in `aether-fieldtypes`: it would show on sites where nothing reads it. Declaring it for good at boot with `appendConfigField()`: it would show in collection and every other blueprint too, and it would miss a subclass that another add-on registers for `assets`.

**Companion.** `UAMS-Web/aether-fieldtypes#229`; `UAMS-Web/aether-wordpress-importer#769` writes the key.

## 2026-12-14: The `statamic/cms` floor is `^6.43.2` (#210)

**Decision.** `composer.json` requires `statamic/cms` `^6.43.2`. The repository owner decided that every repository raises its floor to it. The 6.43.x hold is unchanged.

**Why.** `uams-web/patches-statamic-cms` pins an exact 6.43 release and the version in use is on the 6.43 or later line, so the older releases `^6.35` allowed were not tested.

**Rejected.** Keeping `^6.35`: it promises releases that nothing here tests.
