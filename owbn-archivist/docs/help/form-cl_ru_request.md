# R&U Request

Records a character's regulated items: the Regulation & Usage rules it falls under, and the Coordinators who control them.

## Who can use this

Filed by: Players for their own characters, and staff for their chronicle's.

## How to get there

On the website: the Archivist Submit page → Domain **Character Lifecycle** → Form **R&U Request**. In wp-admin: Archivist → Workspace → **New Submission** tab.

## The screen

| Field | Required | What to enter |
| --- | --- | --- |
| Chronicle | Yes | Search for the chronicle. |
| Character Name | Yes | Search for an existing character or create a new one. |
| Character Status | - | Pick one. Choices: Active, Dead, Inactive, Removed IC, Removed OOC. |
| Regulation Rules | - | Select applicable regulation rules. Each rule you pick has a box for which item it is (for example **Merit: Earth Feeder**). A rule can be picked more than once; then every one of its boxes must say which. |
| Controlling Coordinator(s) | - | Automatically populated from selected regulation rules. |
| Add another character | - | Adds a block with its own Character Name, Character Status and Regulation Rules, to file the same kind of request for another character in the same go. **Remove** drops a block. Up to 10 characters in all. |
| Coordinators Who Must Approve | - | Tick every coordinator whose power, rule or item this uses (for example necromancy: the Giovanni Coordinator). Each one you tick must approve, unless every rule you picked is only a notice for the character (such as a Reputation Merit on an NPC): then the office you tick is told when the request is approved and does not have to approve. A rule that doesn't say which coordinator also needs this: nothing is guessed from the character, so with nothing ticked the request is refused until you tick one. A rule that asks for the character's clan or sect coordinator goes there on its own. |

The form fills in **Submitted By** and your email from your account.

Reviewers fill in their own fields on the request's page: **Review Note**, **Coordinator Note**, **Resolution Notes**, **Resolution Type**.

### Where it goes

Submission → Staff Review (the chronicle's HST) → Coordinator Review, when a rule needs a Coordinator → Archivist Review. When you are the Coordinator of an office the request belongs to, Staff Review is skipped and it goes straight to Coordinator Review.

## Common tasks

### File several characters in one request

1. Fill in the first character and its rules as usual.
2. Click **Add another character** and fill in the block that appears: the character, its status and its rules. Repeat for each character. Use **Remove** on a block you don't want.
3. Tick **Coordinators Who Must Approve** once; it applies to every character.
4. Click **Submit Request**. Each rule of each character becomes a line. Lines in the same chronicle with the same approvers open together as one request page; lines for another chronicle, or that go to another coordinator, are filed as their own requests.

### File several items under one rule

1. Pick the rule and type the first item in the box beside it (for example **Merit: Earth Feeder**).
2. Pick the same rule again for the next item and type it in the new box. Repeat for each item.
3. Click **Submit Request**. Each copy becomes its own line, described as the rule followed by what its box says.

### File it

1. Open Submit a Request and pick **Character Lifecycle**, then **R&U Request**.
2. Fill in the fields above; the form stars the ones marked Yes.
3. Click **Submit Request** and follow it from its page.

## Things to know

- Pick every rule the item falls under; **Controlling Coordinator(s)** fills in from them and decides who reviews it.
- A rule marked Elevated means a Coordinator must act; the request won't approve itself.
- **Several characters.** Each extra character takes its own chronicle from the character you pick, so one request can cover characters in different chronicles. Each of those lines goes to its own chronicle's HST.
- **Several rules, one request page.** Each rule you pick becomes its own line: its own request and, once approved, its own entry on the character. Lines that have the same approvers open together on one page, where a reviewer can approve every line at once or veto a single line. A line that goes to a different Coordinator is filed as a separate request.
- Tick every coordinator whose power, rule or item the request uses under **Coordinators Who Must Approve**; each one must approve before it moves on, unless every rule you picked is only a notice for the character (such as a Reputation Merit on an NPC), when the office is only told once it is approved. A rule that doesn't say which coordinator (such as "Appropriate Coordinator") is never sent to the character's clan or sect coordinator by guesswork: you must tick one. Only a rule that asks for the clan or sect coordinator goes there on its own.

## Troubleshooting

- **"Submission failed. Please check the form and try again."** A required field is empty. Fill in every field marked Yes above.
- **"... is picked more than once. In the box beside each one, say which one it is."** A rule is on the form more than once and one of its boxes is empty. Fill in every box beside that rule.

## Related

- [How a Request Moves](approval-flow.md)
- [Submit a Request](submit.md)
- [Form Field Reference](form-field-reference.md)
