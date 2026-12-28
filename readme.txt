=== RAN Turnstile for Jetpack Forms ===
Contributors: rocketsarenostalgic
Tags: turnstile, jetpack forms, contact form, anti-spam, captcha
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.0
X-Release-Please-Start-Version: x-release-please-start-version
Stable tag: 0.5.0
X-Release-Please-End: x-release-please-end
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Stops spam bots with Cloudflare Turnstile on every Jetpack form on your site. Add your keys once, and new forms are covered too.

== Description ==

If your site has a contact form, sooner or later the bots will find it. The junk lands in the same inbox as the messages you care about, and someone has to sort through it.

RAN Turnstile for Jetpack Forms puts Cloudflare Turnstile in front of every Jetpack form on your site. Most visitors won't have to do anything, because the check only appears when Cloudflare wants a closer look. It suits any site that already uses Jetpack for its forms, from a one-page business site to a network of them. Add your Cloudflare keys once, and any form you add later is covered too.

= What your visitors see =

Suppose someone fills in your booking inquiry form. Turnstile checks their browser in the background, and they press Send as usual. If Cloudflare isn't sure about them, a box to tick appears at the bottom of the form. There are no pictures to pick out or letters to read.

If the check fails, the message isn't sent, and the form asks them to try again.

= What stays the same =

Jetpack still runs the form, sends your notifications and saves the responses. You don't need to rebuild your forms or add anything to them.

If you use Akismet, keep it on. The two do different jobs. Turnstile checks whether a bot is sending the form. Akismet checks the message for spam, using what was written and details such as the sender's email and IP address. Turnstile goes first, so a message it refuses never reaches Akismet.

Akismet is a separate plugin, and you don't need it to use this one. It's free for personal sites that aren't commercial, and some Jetpack plans include it.

= Settings =

You turn protection on for the whole site, and that's usually all there is to do. You can also:

* show the Turnstile box on every form all the time, if you'd like visitors to see that it's protected.
* run a health check, which tests your keys with Cloudflare without sending a message.
* use Cloudflare's test keys while you build a site. The plugin gives you a pair that lets everything through, and won't use any test key on a live site.

= What you need =

You need Jetpack with its forms turned on, and a free Cloudflare account. Your site doesn't have to use Cloudflare for anything else.

This plugin only covers Jetpack forms. If you want Turnstile on your login page, WooCommerce or another form plugin, you'll need something else.

== Installation ==

1. Install and activate Jetpack, and turn on its forms.
2. In **Plugins → Add Plugin**, search for "RAN Turnstile for Jetpack Forms", then install and activate it.
3. In your Cloudflare account, open **Turnstile** and add your site. Cloudflare gives you a site key and a secret key.
4. In WordPress, open **Settings → RAN Turnstile for Jetpack Forms**, or **RAN Apps → Turnstile** if you have that menu. Go to the plugin's own **Settings** tab. Add both keys, turn on protection and save. Don't turn it on without the keys, because your forms will refuse every message until they're there. If that happens, a warning in your WordPress admin says which key is missing.
5. Run the health check, then send yourself a message from a form on your site. Jetpack's form preview skips the check, so it won't tell you if this is working.

== Frequently Asked Questions ==

= Is Turnstile free? =

Cloudflare has a free plan, with no limit on the number of checks. When this was written, it covered up to 20 sets of keys, each for up to 10 website addresses.

= Will it stop all spam? =

No. It's there to stop bots. It won't stop a person who fills in your form by hand, so it's worth keeping Akismet for those.

= Can I leave one form out? =

Not in the settings. A developer can leave a form out with the `ran_turnstile_for_jetpack_forms_should_protect_form` filter.

= What if another plugin already adds Turnstile to my Jetpack forms? =

Use one or the other. If this plugin finds another Turnstile box on a form, it doesn't add a second one, and the form won't accept messages until you turn one of them off.

= What happens if Cloudflare can't be reached? =

The message isn't sent, and the form asks the visitor to try again.

Visitors with JavaScript turned off can't send the form either. The form tells them it needs JavaScript. It's worth putting an email address or phone number on your contact page.

With Jetpack 14.3 to 14.9, those explanations don't appear if the page reloads when the form is sent, such as when JavaScript is off or the form sends people to another page. Update Jetpack to show them.

= Does it work with RAN EmailOctopus for Jetpack Forms? =

Yes. Turnstile checks the visitor first, and then EmailOctopus handles the newsletter signup.

= Can I keep my keys out of the database? =

Yes. Set `RAN_TURNSTILE_FOR_JETPACK_FORMS_SITE_KEY` and `RAN_TURNSTILE_FOR_JETPACK_FORMS_SECRET_KEY` in `wp-config.php`.

= Does it work on multisite? =

Yes. Each site has its own settings, and protection is off until you turn it on there. Keys in `wp-config.php` apply to every site. To activate the plugin for the whole network, activate Jetpack for the network first.

= What happens to my settings if I delete the plugin? =

They're removed, on every site if you use a network. Keys in `wp-config.php` stay until you remove them.

== External services ==

This plugin uses Cloudflare Turnstile to check whether a visitor is likely to be a person. You need a free Cloudflare account. All of this goes to `challenges.cloudflare.com`:

* **When a page shows a protected form,** the visitor's browser loads Turnstile from Cloudflare.
* **When they send the form,** your site sends Cloudflare your secret key and the result of that check. The plugin doesn't send Cloudflare what they wrote, or their IP address.
* **When you open the plugin's settings with protection on,** your own browser loads Turnstile too, ready for the health check. Running the check sends Cloudflare your secret key and the result.

You may need to mention this in your privacy policy. See Cloudflare's [Turnstile Privacy Addendum](https://www.cloudflare.com/turnstile-privacy-policy/), [Privacy Policy](https://www.cloudflare.com/privacypolicy/) and [Terms](https://www.cloudflare.com/website-terms/).

Jetpack handles the form itself under its own terms. See the [Jetpack Privacy Center](https://jetpack.com/support/privacy/) and [Automattic's Terms of Service](https://wordpress.com/tos/).

This plugin is made by [Rockets Are Nostalgic](https://rocketsarenostalgic.com/). It isn't affiliated with Cloudflare, Automattic or Jetpack. We also make [other WordPress plugins](https://wordpress.org/plugins/author/rocketsarenostalgic/).

== Source code ==

`assets/ran-collapsible-card.js` is minified. It's built from `src/ran-collapsible-card.js` and WordPress's own `@wordpress/ui` package. The source and the build command are [on GitHub](https://github.com/RocketsAreNostalgic/ran-turnstile-for-jetpack-forms).

== Screenshots ==

1. A booking inquiry form as most visitors see it, with nothing extra to do.
2. The same form when Cloudflare asks the visitor to tick a box. The red label is there because this picture uses Cloudflare's test keys.
3. The settings, with a health check that has passed. The keys are Cloudflare's public test keys.

== Changelog ==

= 0.5.0 =
* Deleting the plugin now removes its settings and saved keys, on every site if you use a network. Keys in `wp-config.php` stay.
* With Jetpack 15.3 or older, choosing "Check for spam" no longer moves good messages to spam.
* If a message is refused, the form now says so when the page reloads too, such as when it sends people to another page or JavaScript is off. This needs Jetpack 15.0 or newer, or 14.2 or older.
* If protection is on but can't work, because a key is missing or a live site uses Cloudflare's test keys, a warning in your WordPress admin now says what's wrong.
* On a live site, the plugin now refuses all of Cloudflare's test keys, even if only one of your two keys is a test key.
* If Cloudflare is slow, the form now waits up to 5 seconds for the check instead of 10.
* The plugin no longer sends visitors' IP addresses to Cloudflare.
* If a developer leaves a form out with a filter, the plugin now uses Jetpack's own record of which form was sent. The filter also gets the right post for every form in it, so leaving out a post by its `post_id` now leaves out all its forms, not just the first.
* After you run the health check, the page now shows you the result.
* The health check now tells you if Jetpack's forms are turned off, and its results can be translated.
* If the health check fails, it now tells you when the secret key may be wrong, or when you're using Cloudflare's test keys that always fail.
* The plugin has a new logo, and its settings page has a new header and colors.
* In high contrast mode, the settings page now shows which tab you're on.
* If you can open settings for more than one of our plugins, they're now together under RAN Apps in the sidebar.
* Tested with WordPress 7.2.

See the [full history on GitHub](https://github.com/RocketsAreNostalgic/ran-turnstile-for-jetpack-forms/blob/main/CHANGELOG.md).

== Upgrade Notice ==

= 0.5.0 =
With Jetpack 15.3 or older, "Check for spam" no longer moves good messages to spam.
