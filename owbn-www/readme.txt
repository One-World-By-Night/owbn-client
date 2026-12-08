=== OWBN WWW ===
Contributors: oneWorldByNight
Tags: owbn
Requires at least: 6.0
Requires PHP: 7.4
Stable tag: 0.4.8
License: GPL-2.0-or-later

Pieces only the public OWBN website uses, kept in git rather than in its child theme.

== Description ==

* `[www_news count="3"]`: the latest published posts as cards, with a "News & Events" heading and an "All news & events" link.
* `[www_member_bar]`: for signed-in members only, a link to submit a chronicle report on the Archivist site (`?auth=sso`).
* /chronicles/ sends visitors to Find a Game for good (301), with any query string.
* Signed-in members: no WordPress toolbar unless they can edit the site, and avatars are an image built into the page, never fetched from Gravatar.
* Log In (the OAuth 2.0 Single Sign On Client plugin): a `?auth=sso` link only returns members to an address on this site, and the plugin no longer rebuilds WordPress's rewrite rules on every request.
* The log-in screen opens with "Don't have an account? Request one here." linking to /account-registration/ (in Portuguese when the screen is in Portuguese). The lost-password, reset and pop-up log-in screens don't show it.
* The phone menu: tapping a caret opens or closes its submenu, tapping a label opens its page, and one submenu is open at a time (SmartMenus "accordion-link").
* Four Gravity Forms, defined in `includes/forms-definitions.php` (each page carries its own introduction; the form's description isn't shown) and placed with `[owbn_www_form key="news|event|bad-first-game|listing-problem"]`. `wp eval 'var_dump( owbn_www_install_forms( <reviewer user id> ) );'` creates them or brings them up to date. Every field works with scripts blocked, and none of them uses AJAX.
  * Submit news and Submit an event go through a Gravity Flow "Marketing review" step. After an approval, Home and News & Events (and their /pt/ copies) are cleared from SiteGround's page cache, each page on its own, through SiteGround's Site Tools socket (with or without the SiteGround Speed Optimizer plugin). Approved news becomes a published post (featured image, submitter and team kept as post meta). An approved event becomes a published owbn-board event; this site must hold the events (`owbn_board_events_host` "1"). Its times are converted from the host chronicle's time zone. A rejection emails the submitter with the reviewer's note.
  * A bad first game goes to the Executive Team (the HC, AHC1 and AHC2 office addresses). A listing problem goes to the chronicle's Head Storyteller, with the web team copied. Before launch, the option `owbn_www_forms_inbox` (an email address) sends both to that one address instead, with the intended recipients in the subject.
  * The chronicle detail page (drawn by owbn-entities' template) ends with a link to the listing-problem form with that chronicle (`?slug=`) already picked. `[owbn_www_listing_link page="/find-a-game/listing-problem/"]` prints the same link anywhere else.
  * The chronicle, office and genre pick-lists are filled from owbn-core each time a form is shown.
  * A hidden field that bots fill in (rendered by the server; Gravity Forms' own honeypot needs its scripts, so it is off), and one visitor can send a form at most five times an hour.

== Changelog ==

= 0.4.8 =
* Log Out in the header menu for signed-in members. The toolbar, where it lived, shows only to people who can edit the site, so a member had no way to sign out. The menu item itself is one custom link with the class owbn-logout, set to show to signed-in visitors; the plugin gives it the real log-out address and, on the Portuguese pages, the name "Sair".
* accounts/sync-list accepts more than one key: each site that syncs accounts can hold a key of its own (option owbn_www_accounts_sync_key_hashes, label to SHA-256), so one site's key can be dropped without touching the others. The existing key keeps working.

= 0.4.7 =
* POST /owbn/v1/accounts/sync-list also sends each account's AccessSchema roles, so the archivist's daily account sync brings everyone's roles in the same one call.

= 0.4.6 =
* The log-in screen opens with "Don't have an account? Request one here.", linking to the account request page, so a visitor on a phone sees how to get an account without opening the menu.

= 0.4.5 =
* POST /owbn/v1/accounts/sync-list: every account's login, email, names and player id for the archivist's daily account sync, answered only to the sync key (stored here as a SHA-256 hash).

= 0.4.4 =
* Equal-width buttons: on each page, every button in the content is as wide as the widest one, and never wider than its column on a phone.

= 0.4.3 =
* Signed-in members no longer get the WordPress toolbar (people who can edit the site still do), and every avatar is an image built into the page, so no page asks Gravatar for one. A member's IP address stays on the site, as the privacy policy says.

= 0.4.2 =
* The listing link shows on the chronicle detail page, which owbn-entities draws with its own template.

= 0.4.1 =
* After an approval, the page cache is cleared for Home and News & Events only, also where the SiteGround Speed Optimizer plugin is off; it no longer clears the whole site.

= 0.4.0 =
* The site's four forms: submit news, submit an event, a bad first game, a problem with a listing. Includes their review step, email routing and submission limit.

= 0.3.0 =
* Log In safety: an off-site `redirect_uri` on `?auth=sso` is dropped (the plugin would send a signed-in member anywhere), and the plugin's rewrite-rule rebuild on every request is taken off.

= 0.2.1 =
* Phone menu: a tap on a caret's icon toggles the submenu (in 0.2.0 it landed on the icon, not the caret, and opened the page).

= 0.2.0 =
* Phone menu: a caret toggles its submenu instead of a second tap opening the page, and opening one submenu closes the others.

= 0.1.0 =
* The two shortcodes moved here from the wp-eternal-www child theme, and the /chronicles/ redirect.
