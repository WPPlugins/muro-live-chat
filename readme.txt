=== muro Live Chat ===
Contributors: murochat
Tags: live chat, chat widget, customer support, website chat, support
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Live chat for WordPress, answered from one inbox for all your sites. Paste your widget ID and the chat shows on every page.

== Description ==

muro is a live chat built for people who run more than one website. This plugin adds the muro chat widget to every page of your WordPress site, without editing your theme, and every conversation lands in one shared inbox at muro.chat.

**Why muro**

* **One inbox for all your sites.** Run the chat on your shop, your blog and your clients' sites, and answer everyone from the same inbox, on the web, on mobile or by replying to the notification email.
* **Multi-site live chat.** Each site keeps its own widget and colors, and you switch between sites with one click.
* **White-label live chat for agencies.** Install the plugin on every client site and answer each client's visitors from your own inbox. Higher plans remove the muro badge and let you run muro under your own domain.
* **Light on your pages.** The widget loads asynchronously in the footer, after your content, and weighs about 9 KB gzipped.
* **Hosted in the EU.** muro runs on servers in Germany. Visitor IP addresses are truncated before storage.
* **Optional AI answers** grounded in your own help articles, with a hand-off to a human when the question needs one (on paid plans).

**What the plugin does**

* Paste the widget ID of the site and save, or connect with a muro API key: the plugin finds the site by its domain (or adds it) and fills the ID in.
* Switch the chat off and on without losing the setting.
* Loads nothing in the WordPress admin, and nothing at all while no widget ID is set.
* Stores two options in your database (the widget ID and the on/off switch) and removes them when you delete the plugin.

You need a muro account to get a widget ID. One site is free, with no card.

= For developers =

The chat loads on every public page by default. To keep it off some pages, use the `muro_live_chat_should_load` filter:

`add_filter( 'muro_live_chat_should_load', function ( $load ) { return $load && ! is_checkout(); } );`

== External services ==

This plugin connects to muro.chat, the service that runs the chat. It is needed for the chat to work at all.

* **What is loaded, and when:** the script https://muro.chat/widget.js, on the public pages of your site, once a widget ID is saved and the chat is switched on. Nothing is loaded in the admin, and nothing is loaded while the widget ID is empty or the chat is switched off.
* **What the widget sends:** when a visitor opens a page, the widget sends muro.chat the widget ID, a random visitor identifier stored in the browser, and the page address (without its query string). Like any web request, it also carries the browser's user agent and language, and muro.chat sees the visitor's IP address, which it truncates before storing it. When the visitor writes in the chat, their messages and, if they give them, their name and email address are sent to muro.chat so the site owner can read and answer them.
* **Connect with an API key:** only when you click Connect in Settings, muro Live Chat, the plugin sends the key and this site's domain and name to https://muro.chat/api/v1/sites, to find the site in your muro workspace or add it. The key is used for that request only and is not stored.
* **Badge:** the chat window shows a small "Powered by muro.chat" link, which is part of the muro service. Plans with white-label remove it from the muro dashboard.
* **Service provider:** muro, https://muro.chat
* **Terms of service:** https://muro.chat/legal/terms
* **Privacy policy:** https://muro.chat/legal/privacy
* **Subprocessors:** https://muro.chat/legal/subprocessors

== Installation ==

1. In WordPress, open Plugins, Add New Plugin, search for "muro Live Chat", then click Install Now and Activate.
2. In your muro dashboard (https://muro.chat/app), add the site and copy its widget ID. It starts with wgt_.
3. In WordPress, open Settings, muro Live Chat, paste the ID and save.
4. Open your site in a private window: the chat bubble is in the corner. If you use a page cache, clear it first.

On a paid muro plan you can skip step 2: create an API key in muro (Settings, API keys), paste it in the plugin and click Connect.

== Frequently Asked Questions ==

= Where do I find my widget ID? =

In your muro dashboard: Sites, then the site, then Install. Each site has its own ID, which starts with wgt_.

= Is muro free? =

One site is free, with human chat and no card. Paid plans add more sites, AI answers, the API and white-label. See https://muro.chat/pricing

= Can I answer the chats of several sites from one place? =

Yes, that is what muro is built for. Install the plugin on each site with that site's widget ID, and every conversation lands in the same muro inbox, tagged with the site it came from.

= Does it slow my site down? =

The widget loads asynchronously in the footer, after your content, and weighs about 9 KB gzipped.

= Does it work with page builders and caching plugins? =

Yes. The plugin uses the standard WordPress script functions, so it works with any theme or builder. Clear your page cache after saving the ID. If you combine or delay scripts, keep https://muro.chat/widget.js out of it.

= Is it GDPR friendly? =

muro is hosted in Germany, truncates IP addresses and offers a data processing agreement. Details: https://muro.chat/legal/privacy

= How do I remove the chat? =

Untick "Show the chat" and save to hide it for a while. Empty the widget ID and save, or deactivate the plugin, to remove it. Deleting the plugin also deletes its settings.

== Screenshots ==

1. The settings screen: paste the widget ID, or connect with an API key.
2. The chat widget on a site, open on a conversation.
3. The muro inbox: conversations from all your sites in one place.

== Changelog ==

= 1.2.0 =
* New: switch the chat off and on without losing the widget ID.
* New: "Open muro inbox" and "Check the install in muro" buttons on the settings screen.
* New: the muro_live_chat_should_load filter keeps the chat off chosen pages.
* Clearer message when an API key belongs to a plan without API access.
* Error messages after Connect no longer travel as text in the address bar.
* Deleting the plugin cleans its settings on every site of a network.
* Tested up to WordPress 7.2.

= 1.1.0 =
* Connect with a muro API key instead of pasting the widget ID.
* The copy downloaded from the muro dashboard comes with the site's widget ID already set.

= 1.0.0 =
* First release: widget ID setting, async widget loading on public pages.

== Upgrade Notice ==

= 1.2.0 =
On/off switch, inbox shortcut, and a filter to keep the chat off chosen pages.
