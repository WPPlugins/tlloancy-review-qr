(function () {
	var config = window.srqrAdmin || {};

	function headers() {
		return {
			'Content-Type': 'application/json',
			'X-WP-Nonce': config.nonce || '',
		};
	}

	function i18n(key) {
		return (config.i18n && config.i18n[key]) || '';
	}

	function setStatus(message, kind) {
		var el = document.getElementById('srqr-admin-status');
		if (!el) {
			return;
		}
		if (!message) {
			el.hidden = true;
			el.textContent = '';
			el.className = 'srqr-finder__status';
			return;
		}
		el.hidden = false;
		el.textContent = message;
		el.className = 'srqr-finder__status' + (kind ? ' srqr-finder__status--' + kind : '');
	}

	function emptyEl() {
		return document.getElementById('srqr-library-empty');
	}

	function listEl() {
		return document.getElementById('srqr-library-list');
	}

	function syncEmpty() {
		var list = listEl();
		var empty = emptyEl();
		if (!list || !empty) {
			return;
		}
		empty.hidden = list.children.length > 0;
	}

	function cardFromItem(item) {
		var li = document.createElement('li');
		var qr = document.createElement('div');
		var body = document.createElement('div');
		var name = document.createElement('p');
		var fieldId = 'srqr-sc-' + item.id;
		var label = document.createElement('label');
		var input = document.createElement('input');
		var downloads = document.createElement('p');
		var actions = document.createElement('p');
		var copy = document.createElement('button');
		var del = document.createElement('button');

		li.className = 'srqr-library__card';
		li.setAttribute('data-id', item.id);
		qr.className = 'srqr-library__qr';
		qr.setAttribute('aria-hidden', 'true');
		qr.innerHTML = item.svg || '';
		body.className = 'srqr-library__body';
		name.className = 'srqr-library__name';
		name.textContent = item.name || item.shortcode || '';
		label.className = 'srqr-library__label';
		label.setAttribute('for', fieldId);
		label.textContent = i18n('shortcode');
		input.type = 'text';
		input.className = 'srqr-library__code';
		input.id = fieldId;
		input.value = item.shortcode || '';
		input.readOnly = true;
		downloads.className = 'srqr-library__downloads';
		if (item.download_png) {
			var png = document.createElement('a');
			png.className = 'button button-small';
			png.href = item.download_png;
			png.textContent = i18n('dlPng');
			downloads.appendChild(png);
		}
		if (item.download_svg) {
			var svgLink = document.createElement('a');
			svgLink.className = 'button button-small';
			svgLink.href = item.download_svg;
			svgLink.textContent = i18n('dlSvg');
			downloads.appendChild(svgLink);
		}
		actions.className = 'srqr-library__actions';
		copy.type = 'button';
		copy.className = 'button-link srqr-library__copy';
		copy.textContent = i18n('copy');
		del.type = 'button';
		del.className = 'button-link-delete srqr-library__delete';
		del.textContent = i18n('delete');

		body.appendChild(name);
		if (item.address && item.address !== item.name) {
			var addr = document.createElement('p');
			addr.className = 'srqr-library__addr';
			addr.textContent = item.address;
			body.appendChild(addr);
		}
		body.appendChild(label);
		body.appendChild(input);
		if (downloads.childNodes.length) {
			body.appendChild(downloads);
		}
		actions.appendChild(copy);
		actions.appendChild(del);
		body.appendChild(actions);
		li.appendChild(qr);
		li.appendChild(body);
		return li;
	}

	function flash(card) {
		if (!card) {
			return;
		}
		card.classList.remove('is-flash');
		void card.offsetWidth;
		card.classList.add('is-flash');
		card.scrollIntoView({ block: 'nearest' });
	}

	function upsertCard(item) {
		var list = listEl();
		if (!list || !item || !item.id) {
			return false;
		}
		var existing = list.querySelector('[data-id="' + item.id + '"]');
		if (existing) {
			flash(existing);
			syncEmpty();
			return false;
		}
		var card = cardFromItem(item);
		list.insertBefore(card, list.firstChild);
		flash(card);
		syncEmpty();
		return true;
	}

	function copyField(input, button) {
		if (!input) {
			return;
		}
		input.focus();
		input.select();
		function done() {
			if (button) {
				button.textContent = i18n('copied');
				window.setTimeout(function () {
					button.textContent = i18n('copy');
				}, 1600);
			}
		}
		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(input.value).then(done).catch(function () {
				try {
					document.execCommand('copy');
					done();
				} catch (e) {
					/* ignore */
				}
			});
			return;
		}
		try {
			document.execCommand('copy');
			done();
		} catch (e) {
			/* ignore */
		}
	}

	function saveItem(item) {
		if (!config.savedUrl || !item || !item.url) {
			return;
		}
		window
			.fetch(config.savedUrl, {
				method: 'POST',
				headers: headers(),
				credentials: 'same-origin',
				body: JSON.stringify({
					url: item.url,
					name: item.name || '',
					place_id: item.place_id || '',
					address: item.address || '',
				}),
			})
			.then(function (res) {
				return res.json().then(function (data) {
					return { ok: res.ok, data: data };
				});
			})
			.then(function (pack) {
				if (!pack.ok || !pack.data || !pack.data.id) {
					setStatus((pack.data && pack.data.message) || i18n('saveFail'), 'fail');
					return;
				}
				var created = upsertCard(pack.data);
				setStatus(created ? i18n('saved') : i18n('dup'), created ? 'ok' : '');
			})
			.catch(function () {
				setStatus(i18n('saveFail'), 'fail');
			});
	}

	function deleteItem(id, card) {
		if (!config.savedUrl || !id) {
			return;
		}
		window
			.fetch(config.savedUrl.replace(/\/$/, '') + '/' + encodeURIComponent(id), {
				method: 'DELETE',
				headers: headers(),
				credentials: 'same-origin',
			})
			.then(function (res) {
				if (!res.ok) {
					throw new Error('delete');
				}
				if (card && card.parentNode) {
					card.parentNode.removeChild(card);
				}
				syncEmpty();
				setStatus('');
			})
			.catch(function () {
				setStatus(i18n('delFail'), 'fail');
			});
	}

	function bindLibrary() {
		var list = listEl();
		if (!list) {
			return;
		}
		list.addEventListener('click', function (event) {
			var copy = event.target.closest('.srqr-library__copy');
			var del = event.target.closest('.srqr-library__delete');
			var card = event.target.closest('.srqr-library__card');
			if (copy && card) {
				event.preventDefault();
				copyField(card.querySelector('.srqr-library__code'), copy);
				return;
			}
			if (del && card) {
				event.preventDefault();
				if (!window.confirm(i18n('delAsk'))) {
					return;
				}
				deleteItem(card.getAttribute('data-id'), card);
			}
		});
		list.addEventListener('focusin', function (event) {
			if (event.target.classList.contains('srqr-library__code')) {
				event.target.select();
			}
		});
	}

	function bindSearch() {
		var input = document.getElementById('srqr-admin-search');
		var list = document.getElementById('srqr-admin-search-list');
		var error = document.getElementById('srqr-admin-search-error');
		var spinner = document.getElementById('srqr-admin-search-spinner');
		if (!input || !list || !config.searchUrl) {
			return;
		}

		var timer = null;
		var seq = 0;

		function setError(message) {
			if (!error) {
				return;
			}
			if (message) {
				error.hidden = false;
				error.textContent = message;
			} else {
				error.hidden = true;
				error.textContent = '';
			}
		}

		function renderResults(results) {
			list.innerHTML = '';
			if (!results || !results.length) {
				list.hidden = true;
				return;
			}
			results.forEach(function (item) {
				var li = document.createElement('li');
				var btn = document.createElement('button');
				var title = document.createElement('strong');
				var meta = document.createElement('span');
				btn.type = 'button';
				btn.className = 'srqr-search__item';
				title.textContent = item.name || item.url || '';
				meta.textContent = item.address || (item.source === 'custom' ? i18n('anyLink') : item.place_id || '');
				btn.appendChild(title);
				if (meta.textContent) {
					btn.appendChild(meta);
				}
				btn.addEventListener('click', function () {
					pick(item);
				});
				li.appendChild(btn);
				list.appendChild(li);
			});
			list.hidden = false;
		}

		function pick(item) {
			input.value = item.name || item.url || '';
			list.hidden = true;
			setError('');
			saveItem(item);
		}

		function search(query) {
			var id = ++seq;
			if (spinner) {
				spinner.classList.add('is-active');
			}
			window
				.fetch(config.searchUrl + '?q=' + encodeURIComponent(query), {
					headers: headers(),
					credentials: 'same-origin',
				})
				.then(function (res) {
					return res.json();
				})
				.then(function (data) {
					if (id !== seq) {
						return;
					}
					if (spinner) {
						spinner.classList.remove('is-active');
					}
					setError((data && data.error) || '');
					renderResults((data && data.results) || []);
				})
				.catch(function () {
					if (id !== seq) {
						return;
					}
					if (spinner) {
						spinner.classList.remove('is-active');
					}
					setError(i18n('fail'));
					renderResults([]);
				});
		}

		input.addEventListener('input', function () {
			var query = input.value.trim();
			window.clearTimeout(timer);
			if (query.length < 2) {
				list.hidden = true;
				setError('');
				if (spinner) {
					spinner.classList.remove('is-active');
				}
				return;
			}
			timer = window.setTimeout(function () {
				search(query);
			}, 350);
		});
	}

	bindSearch();
	bindLibrary();
})();
