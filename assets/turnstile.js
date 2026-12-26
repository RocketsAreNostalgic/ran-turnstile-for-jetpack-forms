/**
 * Resets the Turnstile widget after a Jetpack form fails to send, because
 * Cloudflare accepts each token only once.
 *
 * Runs once, for the plugin's widgets already on the page. Watches the classes
 * Jetpack changes while a form is sending, and the form's own reset event. Uses
 * window.turnstile from Cloudflare's script, which loads first.
 */
(function () {
	'use strict';

	const widgetSelector =
		'.ran-turnstile-for-jetpack-forms > .cf-turnstile[id]';
	const submittingSelector = '[data-wp-class--is-submitting].is-submitting';

	/**
	 * Clears a widget's used token, so the visitor can try again.
	 *
	 * @param {Element} widget Widget element with an ID.
	 * @return {void}
	 */
	function resetWidget(widget) {
		if (window.turnstile && widget.id) {
			window.turnstile.reset('#' + widget.id);
		}
	}

	document.querySelectorAll(widgetSelector).forEach(function (widget) {
		const form = widget.closest('form');

		if (!form) {
			return;
		}

		let wasSubmitting = Boolean(form.querySelector(submittingSelector));
		const observer = new MutationObserver(function () {
			const isSubmitting = Boolean(
				form.querySelector(submittingSelector)
			);

			if (
				wasSubmitting &&
				!isSubmitting &&
				!form.classList.contains('submission-success')
			) {
				resetWidget(widget);
			}

			wasSubmitting = isSubmitting;
		});

		observer.observe(form, {
			attributes: true,
			attributeFilter: ['class'],
			subtree: true,
		});

		form.addEventListener('reset', function () {
			window.requestAnimationFrame(function () {
				resetWidget(widget);
			});
		});
	});
})();
