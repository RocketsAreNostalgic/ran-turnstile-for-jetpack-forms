![RAN Turnstile for Jetpack Forms. Protects your Jetpack forms with Cloudflare Turnstile.](https://raw.githubusercontent.com/RocketsAreNostalgic/ran-turnstile-for-jetpack-forms/main/wordpress-org/assets/banner-1544x500.png)

# RAN Turnstile for Jetpack Forms

**Overview** · Rockets Are Nostalgic

---

RAN Turnstile for Jetpack Forms puts Cloudflare Turnstile in front of every Jetpack form on your site, to stop bots from sending you spam. Add your Cloudflare keys once, and any form you add later is covered too.

For example, suppose someone fills in your booking inquiry form. Turnstile checks their browser in the background, and they press Send as usual. If Cloudflare isn't sure about them, a box to tick appears at the bottom of the form. If the check fails, the message isn't sent, and the form asks them to try again.

Jetpack still runs the form, sends your notifications and saves the responses.

## What you need

- WordPress 6.5 or newer.
- PHP 8.0 or newer.
- Jetpack, with its forms turned on.
- A free Cloudflare account. Your site doesn't have to use Cloudflare for anything else.

## Install

1. Install and activate Jetpack, and turn on its forms.
2. Download `ran-turnstile-for-jetpack-forms-<version>.zip` from [Releases](https://github.com/RocketsAreNostalgic/ran-turnstile-for-jetpack-forms/releases). Don't use GitHub's **Source code** archives.
3. In WordPress, open **Plugins → Add Plugin → Upload Plugin**, upload the ZIP, and activate **RAN Turnstile for Jetpack Forms**.
4. In your Cloudflare account, open **Turnstile** and add your site. Cloudflare gives you a site key and a secret key.
5. Open **Settings → RAN Turnstile for Jetpack Forms**, or **RAN Apps → Turnstile** if you have that menu. Go to the **Settings** tab. Add both keys, turn on protection and save. Don't turn it on without the keys, because your forms will refuse every message until they're there. If that happens, a warning in your WordPress admin says which key is missing.
6. Choose **Run health check**, which tests your keys with Cloudflare without sending a message.
7. Send yourself a message from a form on your site. Jetpack's form preview skips the check, so it won't tell you if this is working.

The plugin doesn't update itself. To update, upload the ZIP from a newer release the same way, and let WordPress replace the installed version. Your settings are kept.

## Use

Protection covers the whole site, so there's nothing to add to your forms. Visitors only see the Turnstile box if Cloudflare needs them to do something. To show it on every form all the time, turn on **Always show the Turnstile widget**.

### With Akismet

If you use Akismet, keep it on. Turnstile checks whether a bot is sending the form, and Akismet checks the message for spam. Turnstile goes first, so a message it refuses never reaches Akismet. Akismet is a separate plugin, and you don't need it to use this one.

### With RAN EmailOctopus for Jetpack Forms

Both plugins can work on the same form. Turnstile checks the visitor first, and then EmailOctopus handles the newsletter signup.

### Keep your keys out of the database

Set them in `wp-config.php` instead:

```php
define( 'RAN_TURNSTILE_FOR_JETPACK_FORMS_SITE_KEY', '...' );
define( 'RAN_TURNSTILE_FOR_JETPACK_FORMS_SECRET_KEY', '...' );
```

These are used instead of any keys saved in the settings, including Cloudflare's test keys.

### Test on a development site

On the **Settings** tab, open **Local testing keys** and choose **Set up always pass** or **Set up always fail**. Each one turns on protection and replaces your saved keys with a pair of Cloudflare's test keys. One pair lets every message through, and the other refuses them all, so you can check what visitors see.

The buttons aren't there on a live site, where even one test key makes your forms refuse every message. WordPress treats every site as live unless `WP_ENVIRONMENT_TYPE` says otherwise, so set it to `local`, `development` or `staging` first.

### Leave a form out

There's no setting for this, but a developer can use a filter, such as when another plugin already protects the form:

```php
add_filter(
	'ran_turnstile_for_jetpack_forms_should_protect_form',
	function ( $protect, $context ) {
		return 'my-stable-form-hash' === $context['form_hash'] ? false : $protect;
	},
	10,
	2
);
```

`$context` contains `phase` (`render` or `submission`), `form_id`, `form_hash` and `post_id`, which is `0` for a form in a widget or template. When a form is sent, these come from Jetpack's own record of the form. The filter runs when the form is shown and again when it's sent. It must give the same answer both times, or the form may refuse messages, so base the decision on the form ID or hash. Name only the forms you want to leave out, and return `$protect` for the rest. To protect only some forms, use `post_id`, because Jetpack can give a form a new ID and hash when it shows the page again.

### Change when the box appears on one form

The `ran_turnstile_for_jetpack_forms_widget_appearance` filter receives the saved choice, and a context with `form_id` and `form_hash`. Return `always` or `interaction-only`. Any other value is ignored.

## Limits worth knowing first

- **Only Jetpack forms:** the plugin doesn't cover your login page, comments, WooCommerce or other form plugins.
- **It won't stop all spam:** a person who fills in your form by hand can still get through.
- **If Cloudflare can't be reached:** the message isn't sent, and the form asks the visitor to try again.
- **Without JavaScript:** visitors can't send the form, and the form tells them it needs JavaScript. It's worth putting an email address or phone number on your contact page.
- **With Jetpack 14.3 to 14.9:** those explanations don't appear if the page reloads when the form is sent, such as when JavaScript is off or the form sends people to another page. Update Jetpack to show them.
- **One Turnstile plugin for each form:** if another plugin has already added Turnstile to a form, this one doesn't add a second box. The form won't accept messages until you turn one of them off, or leave the form out.
- **On multisite:** each site has its own settings, and protection is off until you turn it on there. Keys in `wp-config.php` apply to every site. If your sites use different domains, add each one to your keys in Cloudflare, or give each site its own keys. To activate the plugin for the whole network, activate Jetpack for the network first.
- **Deleting the plugin:** this removes its settings and saved keys, on every site if you use a network. Keys in `wp-config.php` stay until you remove them.

## What's sent to Cloudflare

All of this goes to `challenges.cloudflare.com`:

- **When a page shows a protected form,** the visitor's browser loads the Turnstile script.
- **When they send the form,** your site sends your secret key and the result of that check. The secret key is only sent from your server, never to a browser. The plugin doesn't send what the visitor wrote, or their IP address.
- **When you open the plugin's Settings tab with protection on,** your own browser loads the script for the health check. Running the check sends your secret key and the result.

You're responsible for your own Cloudflare and Jetpack accounts, and for telling your visitors about these services. See Cloudflare's [Turnstile Privacy Addendum](https://www.cloudflare.com/turnstile-privacy-policy/) and the [Jetpack Privacy Center](https://jetpack.com/support/privacy/).

## Where next

- [Quality checks](https://github.com/RocketsAreNostalgic/ran-turnstile-for-jetpack-forms/blob/main/QUALITY.md): how to run the checks on your own computer.
- [Releases](https://github.com/RocketsAreNostalgic/ran-turnstile-for-jetpack-forms/blob/main/RELEASE.md): how a version is built and published.
- [Support](https://github.com/RocketsAreNostalgic/.github/blob/main/SUPPORT.md): what to include in a question or bug report, and what to leave out.
- [Contributing](https://github.com/RocketsAreNostalgic/.github/blob/main/CONTRIBUTING.md): how to report issues and suggest changes.
- [Security](https://github.com/RocketsAreNostalgic/.github/blob/main/SECURITY.md): how to report a security problem privately.

## License

Licensed under [GPL-2.0-or-later](LICENSE), including the images. Rockets Are Nostalgic™ and our logos are our trademarks, and the license doesn't give permission to use them as your own brand. This project is independent, and isn't affiliated with or endorsed by WordPress, Cloudflare or Automattic.
