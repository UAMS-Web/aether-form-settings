The **Conditional Logic** field appears on each notification and each additional confirmation. It decides whether that notification is sent or that confirmation is chosen, from what the visitor submitted.

## How it is evaluated

- **No conditions always passes.** Leave the field empty to always send or always choose. In a hand-edited or imported form, remove the key: an empty `if_any`, `show_when_any`, `unless` or `hide_when` group does not pass.
- **All or any.** A condition group written with `if` passes when every condition passes. The `_any` forms (`if_any`) pass when at least one does. The `unless` and `hide_when` forms invert the result.
- **Keys** the evaluator reads: `if`, `if_any`, `show_when`, `show_when_any`, `unless`, `unless_any`, `hide_when` and `hide_when_any`. Only the first recognized key in a field is evaluated, and `always_save` is ignored.
- **Operators:** `equals`, `not`, `contains`, `contains_any`, `includes_any`, `===`, `!==`, `>`, `>=`, `<`, `<=` and `custom`. An unknown operator is evaluated as `equals`. `includes_any` tests membership in a list, where `contains_any` tests for a substring. `custom` always counts as met, because a custom JavaScript condition cannot run on the server. Under `unless` or `hide_when`, which invert the outcome, it counts against the group: do not use it to limit a notification or a confirmation. Stored routing rows may also use `starts_with` and `ends_with`.

A condition names a field handle, an operator and a value.

## Conditions on a quiz result

On a form with quiz questions, the conditions of an additional confirmation may also name a result of the quiz. Type the name into the condition's **Field** box:

| Name | Value |
| --- | --- |
| `quiz_score` | The total score. |
| `quiz_percent` | The percentage score, rounded, as a bare number such as `85`. |
| `quiz_grade` | The letter grade, when the form gives letter grades. |

For a message per score range, give each range its own confirmation. Two conditions on `quiz_score`, such as `>= 5` and `<= 9`, set both ends of a range:

```yaml
conditional_logic:
  if:
    quiz_score:
      - '>= 5'
      - '<= 9'
```

- The score counts the questions that were answered. To score only complete submissions, make the questions required.
- A confirmation whose conditions name a result that the submission does not have is never chosen, whatever its other conditions. That is the case when no quiz question was answered, when the form gives no letter grade, and while `quiz_scoring` is off. The visitor then sees the default confirmation, unless another one passes.
- A submitted value with one of these names cannot replace the result.
- The names work in confirmations only, not in the conditions of a notification.

## Where it applies

- [Send notifications](Send-notifications.md): the **Conditional Logic** column, and the rows of **Conditional Routing**.
- [Choose what visitors see after submitting](Choose-a-confirmation.md): each additional confirmation.
