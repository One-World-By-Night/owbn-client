# Merge Characters

Joins two records of one character into one: when an approval, a re-registration or a mistake left the same character on the registry twice.

## Who can use this

The Archivist, and site admins on the Archivist site.

## How to get there

On archivist.owbn.net, wp-admin → **Archivist** → **Merge Characters**.

## The screen

- **Find the two records** - search by character name, player name, player email, or `#` and the record number. Each result shows its number, player, chronicle, type, status and how many requests it has. Pick **Keep** on one and **Duplicate** on the other, then click **Compare these two**.
- **Possible duplicates** - records that share a character name and a player email. It is only a place to start: look at both before you merge. The record with the most requests is offered as the one to keep.
- **Merge record** - every merge made, newest first, with who made it, when, and why. An **Undo** button sits on each merge that has not been undone.

### The comparison

- **Keep #A, merge #B into it** - the record you keep and the duplicate. **Swap: keep the other one** turns them around.
- **Warnings** - a PC and an NPC, different accounts, different player emails, different chronicles, and open requests that will move too. A warning does not stop the merge.
- **The two records** - the fields side by side. Where they are the same it says so. Where only the duplicate has a value, you choose **Fill from the duplicate** or **Leave blank**. Where both have a value and they differ, you choose **Keep** or **Use the duplicate's**.
- **What moves to the kept character** - how many requests, learned content items and request references move.
- **The duplicate's grants** - what happens to each: **Moves to the kept character**, **Ends (the kept character has its own)**, or **Stays on the duplicate (already ended)**.
- **Why** - required. It is kept with the merge record.

## Common tasks

### Merge two records of one character

1. Open **Merge Characters** and search for the character. Look at the request counts: the record with the history is usually the one to keep.
2. Pick **Keep** on that record and **Duplicate** on the other, then click **Compare these two**. Or start from **Possible duplicates** and click **Compare**.
3. Read the warnings and the table. Make the choice on each row that offers one.
4. Write the reason.
5. Click **Merge #B into #A**.

The page says the merge is done and lists it under **Merge record**.

### Undo a merge

1. Open **Merge Characters** and find the merge under **Merge record**.
2. Click **Undo**. The page says what went back.

### Find records that may be the same character

1. Open **Merge Characters** and look under **Possible duplicates**.
2. Click **Compare** on a pair to see both records before you decide anything.

## Things to know

- **The duplicate is not deleted.** It stays on file as an alias of the character you kept. Its old link, its old UUID and its old record number all open the kept character, and it no longer shows in lists, searches, reports or pickers.
- **What moves:** the duplicate's requests (open ones too, which carry on where they were), its learned content, its Coordinator grants (unless the kept character already has the same one), and every place a request recorded the duplicate as its character.
- **What does not move:** the text of requests, approvals and timelines are records and are not edited. The duplicate's grant to its own chronicle ends; the kept character keeps its own.
- **The account link.** If the kept record has no linked account and the duplicate has one, the kept record takes it, so the player finds the character under their account. Choose **Leave blank** on that row to stop it.
- **Nobody is emailed.**
- **Undo puts back what the merge moved.** A request filed on the kept character after the merge stays on it. A field that was changed after the merge is not put back.
- **Undo newest first.** A merge cannot be undone while the character it kept has itself been merged into another one; undo that later merge first.

## Troubleshooting

- **"Say why these two are being merged."** The reason is required.
- **"That is one character, not two."** The same record was picked twice.
- **"The character to keep was already merged into another one."** Choose the record it was merged into.
- **"The duplicate was already merged into another character."** It is already an alias. Nothing more to do.
- **"The primary was merged into another character since. Undo the later merge first."** Undo the newer merge in **Merge record**, then this one.
- **The Merge button is greyed out.** A database table the merge writes to cannot roll back a failed merge, so the merge will not run. Ask the Web team.

## Related

- [Character Record](registry-detail.md)
- [Archivist Registry](registry.md)
- [Account Sync](admin-account-sync.md)
- [Archivist Guide](../admin-guide.md#characters-and-the-registry)
