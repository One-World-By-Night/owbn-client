# Archivist Settings

OAT's own settings on the Archivist site: who may create characters, the regulation rules, and the creature taxonomy.

## Who can use this

Accounts with the Archivist's access on the Archivist site.

## How to get there

On archivist.owbn.net, wp-admin → **Archivist** → **Settings**.

## The screen

Three tabs:

- **General** - **Character Creation — Allowed Roles**: one role pattern per line, with `*` for any slug, such as `chronicle/*/hst`, `coordinator/*/coordinator` and `exec/*/coordinator`. Anyone holding a matching role can create characters on Submit a Request; leave it empty to let everyone signed in create them. Players (a player/approved role, or a Player role in a chronicle) can always create their own PC, whatever the list says. **Auto-approval notice to Council** - the addresses told when Bump Bump Pass approves a request; empty announces nothing. **Bump Bump Pass: Genre Coordinator elections** - one election per line, such as `2027-03-01 to 2027-03-20`, or only the start date while it runs. The 14-day clock stops from the start until one week after the end, and no request passes by Bump Bump Pass until the end date is in. The clock also stops from the 4th Thursday in November through January 3rd every year, with no setting. **Clock stopped** lists the stretches counted now. **Thursday report: Bump Bump Pass** - the addresses that get an email every Thursday at noon Eastern from web@owbn.net, listing each request waiting in Coordinator Review with its office, a link to it and the days left; it starts as owbn-coords@owbn.net, and empty turns it off. Below it, when it goes next and when it last went. **Save, then email me a copy now** saves and sends one copy to your own address only. **Save Settings** saves.
- **Regulation Rules** - see [Regulation Rules](admin-regulation-rules.md).
- **Creature Taxonomy** - see [Creature Taxonomy](admin-taxonomy.md).

## Common tasks

### Let another role create characters

1. On **General**, add the role's pattern on its own line.
2. Click **Save Settings**.

## Things to know

- Site admins can always create characters, whatever the list says. So can players, for their own PC.
- The list says who may create at all. Where: staff only in chronicles they're staff of, and a player only their own PC, in any chronicle, where that chronicle's HST approves it; Coordinators and the exec offices anywhere.
- Other OWbN sites read this list through the Archivist site and keep a copy for five minutes. If they can't reach it, nobody but site admins can create characters there until they can.

## Troubleshooting

- **Someone with the role still can't create characters.** Their roles reach OAT within about fifteen minutes, or when they sign in again.

## Related

- [Regulation Rules](admin-regulation-rules.md)
- [Creature Taxonomy](admin-taxonomy.md)
- [Who Can Do What](roles.md)
