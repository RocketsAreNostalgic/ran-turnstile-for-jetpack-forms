/**
 * Turns marked `<details>` elements into the collapsible card from `@wordpress/ui`.
 *
 * Mark an element with `data-ran-collapsible-card`. Its `<summary>` needs a heading,
 * which gives the card its title and heading level. Any other elements in the summary
 * become the header's description. The card starts open if the `<details>` is open.
 *
 * The page's own elements move into the card, so forms, values and event listeners
 * carry on working. If anything goes wrong first, the `<details>` stays as it was.
 * An `<iframe>` in the content reloads when it moves.
 *
 * The card keeps the `id` and `class` of the `<details>`, but not its other attributes
 * or listeners. To open a card later, click its header.
 *
 * Load the built file in the footer, after `wp-element`.
 */
import { Card, CollapsibleCard } from '@wordpress/ui';

const { createElement, createRoot, flushSync } = window.wp.element;

/**
 * Replace one `<details>` with a collapsible card.
 *
 * @param {HTMLDetailsElement} details Marked element.
 * @return {void}
 */
function mountCard(details) {
	const summary = details.querySelector(':scope > summary');
	const heading = summary?.querySelector(
		':scope > :is(h1, h2, h3, h4, h5, h6)'
	);

	if (!heading) {
		return;
	}

	const description = [...summary.children].filter(
		(element) => element !== heading
	);
	const titleSlot = { current: null };
	const descriptionSlot = { current: null };
	const contentSlot = { current: null };
	const host = document.createElement('div');

	flushSync(() =>
		createRoot(host).render(
			createElement(
				CollapsibleCard.Root,
				{
					id: details.id || undefined,
					className: details.className || undefined,
					defaultOpen: details.open,
				},
				createElement(
					CollapsibleCard.Header,
					{
						render: createElement(heading.localName, {
							id: heading.id || undefined,
							className: heading.className || undefined,
						}),
					},
					createElement(Card.Title, { ref: titleSlot }),
					description.length > 0 &&
						createElement(CollapsibleCard.HeaderDescription, {
							ref: descriptionSlot,
						})
				),
				createElement(
					CollapsibleCard.Content,
					null,
					createElement('div', { ref: contentSlot })
				)
			)
		)
	);

	// React 19 reports a failed render instead of throwing, and leaves this empty.
	if (!contentSlot.current) {
		return;
	}

	const content = [...details.childNodes].filter((node) => node !== summary);
	const { activeElement } = details.ownerDocument;
	const focused = details.contains(activeElement) ? activeElement : null;

	titleSlot.current.append(...heading.childNodes);
	descriptionSlot.current?.append(...description);
	contentSlot.current.append(...content);
	details.replaceWith(host);

	// The browser can't focus or explain an invalid field in a closed card, so open it.
	// This is the event for finding text in a closed card, which opens it without animation.
	host.addEventListener(
		'invalid',
		({ target }) =>
			flushSync(() =>
				target
					.closest('[hidden="until-found"]')
					?.dispatchEvent(new window.Event('beforematch'))
			),
		true
	);

	// Moving an element takes the focus off it.
	if (focused) {
		const target =
			focused === summary
				? host.querySelector('[aria-expanded]')
				: focused;
		target.focus({ preventScroll: true });
	}
}

document
	.querySelectorAll('details[data-ran-collapsible-card]')
	.forEach(mountCard);
