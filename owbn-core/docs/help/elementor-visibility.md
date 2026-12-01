# AccessSchema Visibility in Elementor

Show an Elementor widget, container, section or column only to members who hold certain OWbN roles.

## Who can use this

Anyone who can edit the page in Elementor.

## How to get there

Open the page in Elementor, select the element, then **Advanced** → **AccessSchema Visibility**.

## The screen

- **Restrict by AccessSchema** - on, and only the roles in **Visible to** see the element. Off, and everyone sees it as usual.
- **Visible to** - one role per line. A member sees the element when any role they hold matches any line.

## Writing the roles

| Line | Who sees it |
| ---- | ----------- |
| `chronicle/*/hst` | The HST of any chronicle |
| `chronicle/kony/hst` | KONY's HST only |
| `chronicle/kony/**` | Anyone with a role in KONY |
| `coordinator/**` | Anyone with a coordinator role |
| `exec/*/coordinator` | Any executive coordinator |

- `*` stands for one part of the path, `**` for any number of parts.
- A wildcard has to be a whole part: `chronicle/k*/hst` matches nothing.
- Paths are singular: `chronicle`, `coordinator`, `exec`. `chronicles/*/hst` matches nobody.
- Capitals and stray spaces don't matter.

## Common tasks

### Show a block only to HSTs

1. Select the container that holds the block.
2. **Advanced** → **AccessSchema Visibility**, turn on **Restrict by AccessSchema**.
3. In **Visible to**, type `chronicle/*/hst`.
4. Click **Publish**.

### Show a block to one chronicle's staff

1. Turn on **Restrict by AccessSchema** on the block, as above.
2. Add one line per role: `chronicle/kony/hst`, `chronicle/kony/ast`, `chronicle/kony/staff`.
3. Click **Publish**.

## Things to know

- Signed-out visitors, anyone without a matching role, and everyone when **Visible to** is empty get nothing. The element is left out of the page entirely, so it isn't in the page source either.
- Restricting a container restricts everything inside it.
- The Elementor editor always shows restricted elements, so you can still edit them. To check what members see, view the page signed in with an account that holds the role, and with one that doesn't.
- Each site keeps a copy of members' roles. A change on the role server reaches the site within about 15 minutes; **Refresh my Roles**, under your name on the admin bar, fetches yours at once.
- Restricted text stays out of the site's search and feeds.
- It's on Elementor's classic widgets and containers, ours and Elementor's own. Elementor's newer v4 elements don't have it.

## Troubleshooting

- **Someone with the role can't see it.** Check the line is singular and spelled the way the role is. Then have them click **Refresh my Roles**.
- **Nobody sees it.** **Visible to** is empty, or no line matches a real role.
- **Everyone sees it.** **Restrict by AccessSchema** is off, or a line is just `**`.

## Related

- [accessSchema Settings](settings-accessschema.md)
- [Title, Categories and Tags in Elementor](elementor-post-details.md)
- [OWBN Core Troubleshooting](troubleshooting.md)
