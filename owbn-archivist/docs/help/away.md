# Away

Say what happens to the requests waiting on your office while you are away. Pick one of four, give it a start date and an end date, and it runs on its own.

## Who can use this

A Coordinator, for their own office. A Sub-Coordinator can use **Delegate** for their own seat. The Archivist and Exec can set or turn off a break for any office, for a Coordinator who forgot.

## How to get there

On archivist.owbn.net, wp-admin → **Archivist** → **Away**. The menu item shows only for people who hold a Coordinator or Sub-Coordinator seat, and for the Archivist and Exec.

## The screen

- **Deny all new requests** - every new request that reaches your Coordinator Review between the two dates is declined at once, and the requester is told. Requests already waiting stay as they are.
- **Hold all new requests** - the 14-day Bump Bump Pass clock stops on every new request that reaches your Coordinator Review between the two dates, and starts when the break ends. Requests already waiting keep counting.
- **Hold all clocks** - the 14-day Bump Bump Pass clock stops on every request waiting on you, new and already waiting, between the two dates. It picks up where it stopped.
- **Delegate** - the person you name sees every request waiting on you, now and as new ones arrive, and can approve them. You see them too.
- **Start date** - blank means now.
- **End date** - the last day of the break, included. Blank means until you turn it off.
- **Delegate** - the email of the person's account. Only for **Delegate**.
- **Message** - goes in the Thursday report to the Coordinators list and in the email to your delegate. The requester reads it too: in the note on a declined request with **Deny all new requests**, and in a note on the request and one email with **Hold all new requests**, **Hold all clocks** and **Delegate**.
- **Turn it off** - ends the break you have now.
- **Recent** - the latest breaks for the office.
- The Archivist and Exec also see an **Office** picker and **Running now**, every break running on any office.

## Common tasks

### Turn away new requests while you are away

1. Open **Away**.
2. Pick **Deny all new requests**, set the dates, and write a line the requester should read.
3. Click **Start the break**.

### Hold new requests while you are away

1. Open **Away**.
2. Pick **Hold all new requests**, set the dates, and write a line if you like.
3. Click **Start the break**.

### Stop every clock

1. Pick **Hold all clocks**, set the dates, and click **Start the break**.

### Hand your requests to someone

1. Pick **Delegate** and type the email of their account.
2. Set the dates and click **Start the break**. They get an email, and every request waiting on you now waits on them too.

### Come back early

1. Open **Away** and click **Turn it off**.

## Things to know

- One break per office at a time. Starting a new one ends the old one.
- Nothing here approves a request. A hold only stops a clock; every request still waits for a Coordinator. **Deny all new requests** is the one choice that declines anything.
- **Deny all new requests** looks only at requests that reach Coordinator Review after the break starts. Requests already waiting are not touched. A request for two offices is declined if either office is away. The requester is told, and can submit it again when you are back.
- **Hold all new requests** looks only at requests that reach Coordinator Review after the break starts. Requests already waiting keep counting. A request for two offices is held if either office is on hold.
- **Hold all clocks** counts only requests still waiting on your office. When a request is waiting on two offices and yours has approved, your break no longer holds it.
- **Delegate** works beside you. Either of you can approve and it counts for the office. When the break ends, the delegate comes off every request they had not acted on; what they approved stays approved.
- With **Hold all new requests**, **Hold all clocks** and **Delegate**, a request that reaches your Coordinator Review during the break gets a note on its timeline and the requester gets one email: your office, the last day of the break, what it means for the request (the clock stops, or the delegate can approve), and your message. With **Hold all clocks** and **Delegate**, requests already waiting get the same note and email when the break takes effect. Each request is told once per break.
- A delegate can be anyone with an account on the Archivist site. The match is by email.
- A break that starts later does nothing until its start date. A delegate is added by the next hourly check.
- The bylaw's holiday window (the 4th Thursday in November through January 3rd) and the election windows stop the clock on their own, with or without a break. See [Archivist Settings](admin-settings.md).

## Troubleshooting

- **"No account has that email address."** The person has no account on the Archivist site yet. Ask them to sign in once, or check the email.
- **The delegate does not see a request yet.** The break has not started, or the hourly check has not run. A new request reaches them at once.
- **The Away item is missing.** You hold no Coordinator or Sub-Coordinator seat here. Roles reach OAT within about fifteen minutes, or when you sign in again.

## Related

- [Approval Flow](approval-flow.md)
- [Archivist Settings](admin-settings.md)
- [Who Can Do What](roles.md)
