#!/usr/bin/env bash
#
# Turn a disposable WordPress install into a network, then check that each site
# uses its own keys and that deleting the plugin removes them all.
#
# Usage: bash scripts/check-multisite-install.sh <wordpress-path>
# The install must already contain Jetpack and this plugin from a release ZIP.
# This changes the install permanently, so never point it at a site you want
# to keep.

set -euo pipefail

wp_path="${1:?Usage: check-multisite-install.sh <disposable-wordpress-path>}"
plugin='ran-turnstile-for-jetpack-forms'
option='ran_turnstile_for_jetpack_forms_settings'

site() {
	local url="$1"
	shift
	wp "$@" --path="$wp_path" --url="$url"
}

fail() {
	echo "$1" >&2
	exit 1
}

save_keys() {
	site "$1" option update "$option" "{\"turnstile_enabled\":1,\"turnstile_site_key\":\"$2\",\"turnstile_secret_key\":\"example-secret\"}" --format=json
}

# Render a form and confirm that it uses this site's own key.
assert_site_key() {
	# These are PHP variables, not shell variables.
	# shellcheck disable=SC2016
	EXPECTED_KEY="$2" site "$1" eval '
		$html = apply_filters( "jetpack_contact_form_html", "<form class=\"contact-form\"><input type=\"submit\"></form>" );
		exit( str_contains( $html, "data-sitekey=\"" . getenv( "EXPECTED_KEY" ) . "\"" ) ? 0 : 1 );
	' || fail "The form on $1 did not use the key $2."
}

main_url="$(wp option get siteurl --path="$wp_path")"
second_url="${main_url%/}/second"

wp plugin deactivate "$plugin" jetpack --path="$wp_path"
wp core multisite-convert --path="$wp_path"
site "$main_url" site create --slug=second

site "$second_url" plugin activate jetpack
site "$second_url" plugin activate "$plugin"
save_keys "$second_url" second-site-key
assert_site_key "$second_url" second-site-key
main_status="$(site "$main_url" plugin get "$plugin" --field=status)"
[ "$main_status" = 'inactive' ] || fail "Expected the plugin to be inactive on the main site, but it is ${main_status}."

site "$second_url" plugin deactivate "$plugin" jetpack
site "$main_url" plugin activate jetpack --network
site "$main_url" plugin activate "$plugin" --network
save_keys "$main_url" main-site-key
assert_site_key "$main_url" main-site-key
assert_site_key "$second_url" second-site-key

site "$main_url" plugin deactivate "$plugin" --network
site "$main_url" plugin uninstall "$plugin"
for url in "$main_url" "$second_url"; do
	remaining="$(site "$url" option list --search="$option" --format=count)"
	[ "$remaining" = '0' ] || fail "Deleting the plugin left its settings on $url."
done

echo 'Multisite install check passed.'
