(function (wp, config) {
	var registerBlockType = wp.blocks.registerBlockType;
	var el = wp.element.createElement;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var useRef = wp.element.useRef;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var RichText = wp.blockEditor.RichText;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var PanelBody = wp.components.PanelBody;
	var TextControl = wp.components.TextControl;
	var RangeControl = wp.components.RangeControl;
	var ToggleControl = wp.components.ToggleControl;
	var Button = wp.components.Button;
	var Spinner = wp.components.Spinner;
	var apiFetch = wp.apiFetch;

	config = config || {};

	function __(text) {
		if (config.i18n && config.i18n[text]) {
			return config.i18n[text];
		}
		if (wp.i18n && wp.i18n.__) {
			return wp.i18n.__(text, 'tlloancy-review-qr');
		}
		return text;
	}

	function defaultHeading() {
		return config.defaultHeading || __('Let us know what you think of us!', 'tlloancy-review-qr');
	}

	function defaultSize(size) {
		if (size && size > 0) {
			return size;
		}
		return config.defaultSize || 220;
	}

	function useDebounced(value, delay) {
		var state = useState(value);
		var debounced = state[0];
		var setDebounced = state[1];
		useEffect(
			function () {
				var t = window.setTimeout(function () {
					setDebounced(value);
				}, delay);
				return function () {
					window.clearTimeout(t);
				};
			},
			[value, delay]
		);
		return debounced;
	}

	function LoupeIcon() {
		return el(
			'svg',
			{
				className: 'srqr-loupe',
				xmlns: 'http://www.w3.org/2000/svg',
				viewBox: '0 0 24 24',
				width: 22,
				height: 22,
				'aria-hidden': 'true',
				focusable: 'false',
			},
			el('circle', {
				cx: 10.5,
				cy: 10.5,
				r: 6.25,
				fill: 'none',
				stroke: 'currentColor',
				strokeWidth: 2.25,
			}),
			el('path', {
				d: 'M15.4 15.4L21 21',
				fill: 'none',
				stroke: 'currentColor',
				strokeWidth: 2.25,
				strokeLinecap: 'round',
			})
		);
	}

	function SearchField(props) {
		var query = props.query;
		var setQuery = props.setQuery;
		var results = props.results;
		var loading = props.loading;
		var error = props.error;
		var onPick = props.onPick;
		var open = results.length > 0;

		return el(
			'div',
			{ className: 'srqr-search' },
			el(
				'label',
				{ className: 'srqr-search__label', htmlFor: props.inputId },
				__('Search with the magnifying glass', 'tlloancy-review-qr')
			),
			el(
				'div',
				{ className: 'srqr-search__field' },
				el(LoupeIcon),
				el('input', {
					id: props.inputId,
					type: 'search',
					className: 'srqr-search__input',
					placeholder: __('Type a business name or paste any review URL…', 'tlloancy-review-qr'),
					value: query,
					autoComplete: 'off',
					onChange: function (event) {
						setQuery(event.target.value);
					},
				}),
				loading ? el(Spinner) : null
			),
			error
				? el(
						'p',
						{ className: 'srqr-search__error' },
						error
				  )
				: null,
			open
				? el(
						'ul',
						{ className: 'srqr-search__list', role: 'listbox' },
						results.map(function (item, index) {
							var title = item.name || item.url;
							var meta = item.address || (item.source === 'custom' ? __('Any review link', 'tlloancy-review-qr') : item.place_id);
							return el(
								'li',
								{ key: (item.place_id || item.url || '') + index },
								el(
									'button',
									{
										type: 'button',
										className: 'srqr-search__item',
										onClick: function () {
											onPick(item);
										},
									},
									el('strong', null, title),
									meta ? el('span', null, meta) : null
								)
							);
						})
				  )
				: null
		);
	}

	function Edit(props) {
		var attributes = props.attributes;
		var setAttributes = props.setAttributes;
		var heading = attributes.heading;
		var url = attributes.url || '';
		var placeName = attributes.placeName || '';
		var showName = attributes.showName !== false;
		var size = defaultSize(attributes.size);
		var newTab = typeof attributes.newTab === 'boolean' ? attributes.newTab : !!config.defaultNewTab;

		var queryState = useState('');
		var query = queryState[0];
		var setQuery = queryState[1];
		var resultsState = useState([]);
		var results = resultsState[0];
		var setResults = resultsState[1];
		var loadingState = useState(false);
		var loading = loadingState[0];
		var setLoading = loadingState[1];
		var errorState = useState('');
		var error = errorState[0];
		var setError = errorState[1];
		var svgState = useState('');
		var svg = svgState[0];
		var setSvg = svgState[1];
		var qrErrorState = useState('');
		var qrError = qrErrorState[0];
		var setQrError = qrErrorState[1];
		var requestId = useRef(0);
		var debounced = useDebounced(query.trim(), 350);

		useEffect(
			function () {
				if (!heading) {
					setAttributes({ heading: defaultHeading() });
				}
				if (!attributes.size) {
					setAttributes({ size: defaultSize(0) });
				}
				if (typeof attributes.newTab !== 'boolean') {
					setAttributes({ newTab: !!config.defaultNewTab });
				}
			},
			[]
		);

		useEffect(
			function () {
				if (debounced.length < 2) {
					setResults([]);
					setError('');
					setLoading(false);
					return;
				}
				var id = requestId.current + 1;
				requestId.current = id;
				setLoading(true);
				setError('');
				apiFetch({ path: '/tlloancy-review-qr/v1/search?q=' + encodeURIComponent(debounced) })
					.then(function (data) {
						if (id !== requestId.current) {
							return;
						}
						setLoading(false);
						setResults((data && data.results) || []);
						setError((data && data.error) || '');
					})
					.catch(function (err) {
						if (id !== requestId.current) {
							return;
						}
						setLoading(false);
						setResults([]);
						setError((err && err.message) || __('Search failed.', 'tlloancy-review-qr'));
					});
			},
			[debounced]
		);

		useEffect(
			function () {
				if (!url) {
					setSvg('');
					setQrError('');
					return;
				}
				setQrError('');
				apiFetch({
					path: '/tlloancy-review-qr/v1/qr?url=' + encodeURIComponent(url) + '&size=' + encodeURIComponent(String(size)),
				})
					.then(function (data) {
						setSvg((data && data.svg) || '');
					})
					.catch(function (err) {
						setSvg('');
						setQrError((err && err.message) || __('Could not build the QR code.', 'tlloancy-review-qr'));
					});
			},
			[url, size]
		);

		function pick(item) {
			setAttributes({
				url: item.url || '',
				placeId: item.place_id || '',
				placeName: item.name || '',
				placeAddress: item.address || '',
				source: item.source || '',
			});
			setQuery('');
			setResults([]);
			setError('');
		}

		function clearDestination() {
			setAttributes({
				url: '',
				placeId: '',
				placeName: '',
				placeAddress: '',
				source: '',
			});
			setSvg('');
		}

		var blockProps = useBlockProps({
			className: 'srqr-editor',
		});

		return el(
			'div',
			blockProps,
			el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: __('Review destination', 'tlloancy-review-qr'), initialOpen: true },
					url
						? el(
								'div',
								{ className: 'srqr-inspector-dest' },
								el('p', null, el('strong', null, placeName || url)),
								placeName && url ? el('p', { className: 'description' }, url) : null,
								el(
									Button,
									{ variant: 'secondary', onClick: clearDestination },
									__('Change destination', 'tlloancy-review-qr')
								)
						  )
						: el('p', { className: 'description' }, __('Use the search field in the block, or paste a URL below.', 'tlloancy-review-qr')),
					el(TextControl, {
						label: __('Review URL', 'tlloancy-review-qr'),
						value: url,
						onChange: function (value) {
							setAttributes({
								url: value,
								source: value ? 'custom' : '',
								placeId: '',
							});
						},
						help: __('Google, Facebook, Trustpilot, TripAdvisor, a form on your site — any https link works.', 'tlloancy-review-qr'),
					})
				),
				el(
					PanelBody,
					{ title: __('Display', 'tlloancy-review-qr'), initialOpen: true },
					el(RangeControl, {
						label: __('QR size', 'tlloancy-review-qr'),
						value: size,
						onChange: function (value) {
							setAttributes({ size: value });
						},
						min: 80,
						max: 640,
						step: 10,
					}),
					el(ToggleControl, {
						label: __('Show the place or link name under the QR', 'tlloancy-review-qr'),
						checked: showName,
						onChange: function (value) {
							setAttributes({ showName: value });
						},
					}),
					el(ToggleControl, {
						label: __('Open the link in a new tab on the website', 'tlloancy-review-qr'),
						checked: newTab,
						onChange: function (value) {
							setAttributes({ newTab: value });
						},
					})
				)
			),
			el(
				'div',
				{ className: 'srqr-editor__canvas' },
				el(SearchField, {
					inputId: 'srqr-search-' + props.clientId,
					query: query,
					setQuery: setQuery,
					results: results,
					loading: loading,
					error: error,
					onPick: pick,
				}),
				el(RichText, {
					tagName: 'p',
					className: 'srqr-editor__heading',
					value: heading,
					allowedFormats: ['core/bold', 'core/italic'],
					placeholder: defaultHeading(),
					onChange: function (value) {
						setAttributes({ heading: value });
					},
				}),
				url && svg
					? el('div', {
							className: 'srqr-editor__qr',
							style: { width: size + 'px' },
							dangerouslySetInnerHTML: { __html: svg },
					  })
					: null,
				url && !svg && !qrError ? el(Spinner) : null,
				qrError ? el('p', { className: 'srqr-search__error' }, qrError) : null,
				!url
					? el(
							'p',
							{ className: 'srqr-editor__hint' },
							__('Pick a Google listing or paste any review link. A QR code is created automatically.', 'tlloancy-review-qr')
					  )
					: null,
				showName && placeName ? el('p', { className: 'srqr-editor__meta' }, placeName) : null
			)
		);
	}

	registerBlockType('srqr/review-qr', {
		edit: Edit,
		save: function () {
			return null;
		},
	});
})(window.wp, window.srqrBlock);
