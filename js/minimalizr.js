jQuery(() => {

	toggleMinimalModal();
	toggleDropdownMenu();
	handleScrollPaddingTop();
});

const handleScrollPaddingTop = () => {

	const headerHeight = (jQuery('#minimal-header').length > 0) 
		? jQuery('#minimal-header').height() 
		: 0;
	const adminBarHeight = (jQuery('#wpadminbar').length > 0) 
		? jQuery('#wpadminbar').height()
		: 0;

	const padding = headerHeight + adminBarHeight;

	jQuery('html').css({'scroll-padding-top' : `${padding}px`});
};

const toggleMinimalModal = () => {
	const navigation = document.getElementById('minimal-navigation');
	const trigger = document.querySelector('[data-toggle="offcanvas"]');
	if (!navigation || !trigger) return;

	const desktop = window.matchMedia('(min-width: 1025px)');
	const setOpen = (open, returnFocus = false) => {
		open = open && !desktop.matches;
		if (!open && (returnFocus || navigation.contains(document.activeElement)) && !desktop.matches) {
			trigger.focus();
		}
		jQuery('body').toggleClass('toggled', open);
		trigger.setAttribute('aria-expanded', String(open));
		navigation.inert = !desktop.matches && !open;
		jQuery(trigger).find('.dashicons')
			.toggleClass('dashicons-menu', !open)
			.toggleClass('dashicons-no', open);
		jQuery(navigation).find('.dropdown-menu').addClass('hidden');
		jQuery(navigation).find('[data-toggle="dropdown"]').attr('aria-expanded', 'false');
		if (open) navigation.querySelector('a[href]')?.focus();
	};

	trigger.addEventListener('click', () => {
		setOpen(trigger.getAttribute('aria-expanded') !== 'true');
	});
	jQuery('.menu-overlay').on('click', () => setOpen(false, true));
	document.addEventListener('keydown', event => {
		if (event.key === 'Escape' && trigger.getAttribute('aria-expanded') === 'true'
			&& !document.querySelector('dialog:modal')) {
			event.preventDefault();
			setOpen(false, true);
		}
	});
	navigation.addEventListener('focusout', event => {
		if (event.relatedTarget && !navigation.contains(event.relatedTarget) && event.relatedTarget !== trigger) {
			setOpen(false);
		}
	});
	desktop.addEventListener('change', () => setOpen(false));
	setOpen(false);
};

const toggleDropdownMenu = () => {
	const dropdowns = jQuery('.minimal-top-menu > li.dropdown');
	const desktop = window.matchMedia('(min-width: 1025px)');
	const setExpanded = (item, expanded) => {
		const dropdown = jQuery(item);
		dropdown.find('.dropdown-menu').toggleClass('hidden', !expanded);
		dropdown.children('[data-toggle="dropdown"]').attr('aria-expanded', String(expanded));
	};

	dropdowns.each((index, item) => {
		const trigger = item.querySelector('[data-toggle="dropdown"]');
		const menu = item.querySelector('.dropdown-menu');
		if (!trigger || !menu) return;
		menu.id ||= `minimal-submenu-${index}`;
		trigger.setAttribute('aria-controls', menu.id);

		const open = () => {
			dropdowns.not(item).each((_, other) => setExpanded(other, false));
			setExpanded(item, true);
		};
		trigger.addEventListener('click', event => {
			event.preventDefault();
			if (trigger.getAttribute('aria-expanded') === 'true') setExpanded(item, false);
			else open();
		});
		trigger.addEventListener('keydown', event => {
			if (event.key !== ' ' && event.key !== 'ArrowDown') return;
			event.preventDefault();
			open();
			if (event.key === 'ArrowDown') menu.querySelector('a[href]')?.focus();
		});
		item.addEventListener('keydown', event => {
			if (event.key !== 'Escape' || trigger.getAttribute('aria-expanded') !== 'true') return;
			event.preventDefault();
			event.stopPropagation();
			setExpanded(item, false);
			trigger.focus();
		});
		item.addEventListener('focusout', event => {
			if (!item.contains(event.relatedTarget)) setExpanded(item, false);
		});
		item.addEventListener('mouseenter', () => {
			if (desktop.matches) open();
		});
		item.addEventListener('mouseleave', () => {
			if (desktop.matches && !item.contains(document.activeElement)) setExpanded(item, false);
		});
	});
};

let dyAlertSequence = 0;

/**
 * Displays a modal alert and resolves when the alert is closed.
 *
 * @param {*} message Alert message displayed as plain text.
 * @param {string|false|null} button Button label, or a falsy value to hide it.
 * @param {Function|null} btnCallback Callback executed when the button closes the alert.
 * @returns {Promise<void>} Resolves when the alert begins closing.
 */
const dyAlert = (message = 'ERROR', button = 'OK', btnCallback = null) => {
	return new Promise((resolve) => {
		const $modal = jQuery(`
			<dialog class="dy-alert" aria-label="Alert" closedby="any">
				<p class="dy-alert__message"></p>
			</dialog>
		`);
		const modal = $modal[0];
		const messageId = `dy-alert-message-${++dyAlertSequence}`;
		$modal.attr('aria-describedby', messageId);
		$modal.find('.dy-alert__message').attr('id', messageId).text(message);

		if (button && typeof button === 'string') {
			const $button = jQuery('<button>', {
				type: 'button',
				class: 'pure-button rounded',
				autofocus: true,
			});
			$button
				.append(jQuery('<span>', {
					class: 'dashicons dashicons-yes-alt',
					'aria-hidden': 'true',
				}))
				.append(document.createTextNode(` ${button}`));
			$modal.append($button);
		}

		let closed = false;
		const finish = () => {
			if (closed) return;
			closed = true;
			$modal.removeClass('dy-alert--visible');
			setTimeout(() => $modal.remove(), 150);
			resolve();
		};
		const close = () => {
			if (closed) return;
			modal.close();
			finish();
		};
		$modal.find('.pure-button').one('click', () => {
			close();
			if (typeof btnCallback === 'function') btnCallback();
		});
		modal.addEventListener('close', finish, {once: true});
		// Preserve backdrop dismissal where closedby is not supported.
		if (!('closedBy' in HTMLDialogElement.prototype)) {
			let pressedOutside = false;
			const isOutside = event => {
				const rect = modal.getBoundingClientRect();
				return event.clientX < rect.left || event.clientX > rect.right
					|| event.clientY < rect.top || event.clientY > rect.bottom;
			};
			modal.addEventListener('pointerdown', event => { pressedOutside = isOutside(event); });
			modal.addEventListener('pointerup', event => {
				if (pressedOutside && isOutside(event)) close();
			});
		}
		jQuery('body').append($modal);
		modal.showModal();
		requestAnimationFrame(() => {
			if (!closed) $modal.addClass('dy-alert--visible');
		});
	});
};
