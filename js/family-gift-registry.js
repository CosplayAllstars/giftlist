/**
 * Family Gift Registry front-end enhancements.
 *
 * Progressive enhancement only: without this script the filters work
 * as a GET form and each reservation checkbox submits its form.
 * With it, filter changes and reservation toggles update in place.
 */
(function () {
	'use strict';

	if (typeof window.fgrAjax === 'undefined') {
		return;
	}

	function post(data) {
		var body = new URLSearchParams();
		body.set('nonce', window.fgrAjax.nonce);
		Object.keys(data).forEach(function (key) {
			body.set(key, data[key]);
		});
		return fetch(window.fgrAjax.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString()
		}).then(function (response) {
			return response.json();
		});
	}

	function applyClaimState(checkbox, state) {
		checkbox.classList.remove('fgr-checkbox-available', 'fgr-checkbox-own', 'fgr-checkbox-other');
		if (state === 'mine') {
			checkbox.classList.add('fgr-checkbox-own');
			checkbox.checked = true;
			checkbox.disabled = false;
			checkbox.title = 'Reserved by you. Tick to release';
		} else if (state === 'other') {
			checkbox.classList.add('fgr-checkbox-other');
			checkbox.checked = true;
			checkbox.disabled = true;
			checkbox.title = 'Reserved by another family member';
		} else {
			checkbox.classList.add('fgr-checkbox-available');
			checkbox.checked = false;
			checkbox.disabled = false;
			checkbox.title = 'Available to reserve';
		}
	}

	function initSection(section) {
		var results = section.querySelector('.fgr-results');
		var form = section.querySelector('.fgr-filters');
		if (!results || !form) {
			return;
		}

		// Take over the reservation checkboxes inside this section.
		// Event delegation survives the results area being re-rendered.
		// The inline onchange (the no-JS submit) is removed per checkbox
		// before any user interaction can trigger it.
		function claimCheckboxes() {
			return results.querySelectorAll('.fgr-claim-checkbox');
		}
		claimCheckboxes().forEach(function (checkbox) {
			checkbox.onchange = null;
			checkbox.removeAttribute('onchange');
		});

		results.addEventListener('change', function (event) {
			var checkbox = event.target;
			if (!checkbox.classList || !checkbox.classList.contains('fgr-claim-checkbox')) {
				return;
			}
			event.preventDefault();
			checkbox.onchange = null;
			checkbox.removeAttribute('onchange');

			var wanted = checkbox.checked ? '1' : '0';
			checkbox.disabled = true;

			post({
				action: 'fgr_toggle_claim',
				gift_id: checkbox.getAttribute('data-gift-id') || '',
				reserve: wanted
			}).then(function (payload) {
				if (payload && payload.success && payload.data && payload.data.state) {
					applyClaimState(checkbox, payload.data.state);
				} else {
					// Revert the visual change; the server did not accept it.
					checkbox.checked = !checkbox.checked;
					checkbox.disabled = false;
				}
			}).catch(function () {
				checkbox.checked = !checkbox.checked;
				checkbox.disabled = false;
			});
		});

		function currentFilters() {
			return {
				fgr_user: form.querySelector('[name="fgr_user"]').value,
				fgr_occasion: form.querySelector('[name="fgr_occasion"]').value,
				fgr_taken: form.querySelector('[name="fgr_taken"]').value
			};
		}

		var requestInFlight = false;
		var queued = false;

		function applyFilters() {
			if (requestInFlight) {
				queued = true;
				return;
			}
			requestInFlight = true;
			results.classList.add('fgr-loading');
			results.setAttribute('aria-busy', 'true');

			var filters = currentFilters();

			post(Object.assign({ action: 'fgr_filter_gifts' }, filters)).then(function (payload) {
				if (payload && payload.success && payload.data && typeof payload.data.html === 'string') {
					results.innerHTML = payload.data.html;
					claimCheckboxes().forEach(function (checkbox) {
						checkbox.onchange = null;
						checkbox.removeAttribute('onchange');
					});

					// Keep the URL in step so a filtered view can be
					// shared or bookmarked and Back/Forward behave.
					var url = new URL(window.location.href);
					Object.keys(filters).forEach(function (key) {
						if (filters[key] === '' || filters[key] === '0') {
							url.searchParams.delete(key);
						} else {
							url.searchParams.set(key, filters[key]);
						}
					});
					window.history.pushState({ fgrFilters: filters }, '', url.toString());
				}
			}).catch(function () {
				// Leave the current list in place on a failed request.
			}).then(function () {
				requestInFlight = false;
				results.classList.remove('fgr-loading');
				results.removeAttribute('aria-busy');
				if (queued) {
					queued = false;
					applyFilters();
				}
			});
		}

		form.addEventListener('change', function (event) {
			if (event.target && event.target.tagName === 'SELECT') {
				applyFilters();
			}
		});

		form.addEventListener('submit', function (event) {
			event.preventDefault();
			applyFilters();
		});

		var reset = form.querySelector('a');
		if (reset) {
			reset.addEventListener('click', function (event) {
				event.preventDefault();
				form.querySelector('[name="fgr_user"]').value = '0';
				form.querySelector('[name="fgr_occasion"]').value = '';
				form.querySelector('[name="fgr_taken"]').value = '';
				applyFilters();
			});
		}

		window.addEventListener('popstate', function () {
			var params = new URL(window.location.href).searchParams;
			form.querySelector('[name="fgr_user"]').value = params.get('fgr_user') || '0';
			form.querySelector('[name="fgr_occasion"]').value = params.get('fgr_occasion') || '';
			form.querySelector('[name="fgr_taken"]').value = params.get('fgr_taken') || '';
			applyFilters();
		});
	}

	document.addEventListener('DOMContentLoaded', function () {
		document.querySelectorAll('.fgr-list-section').forEach(initSection);
	});
})();
