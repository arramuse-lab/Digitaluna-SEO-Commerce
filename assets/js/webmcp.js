(function () {
	'use strict';

	// Annotate the WordPress comment form with Declarative WebMCP attributes
	// (no toolautosubmit so a human always confirms before posting).
	var commentForm = document.getElementById('commentform');
	if (commentForm && !commentForm.hasAttribute('toolname')) {
		var cfg = window.companionSenjaWebMCP || {};
		var desc = cfg.commentDescription || 'Submit a reader comment on the current article (requires user confirmation)';
		commentForm.setAttribute('toolname', 'submit_comment');
		commentForm.setAttribute('tooldescription', desc);
	}

	// Progressive-enhancement Imperative WebMCP tool (zero cost if unsupported).
	if (typeof navigator !== 'undefined' && navigator.modelContext && typeof navigator.modelContext.registerTool === 'function') {
		try {
			navigator.modelContext.registerTool({
				name: 'get_page_summary',
				description: 'Return structured page metadata, headings, products, and navigation links for the current page.',
				inputSchema: {
					type: 'object',
					properties: {},
					additionalProperties: false
				},
				execute: function () {
					var headings = Array.prototype.slice.call(document.querySelectorAll('main h1, main h2, main h3'), 0, 20).map(function (el) {
						return { level: el.tagName.toLowerCase(), text: (el.textContent || '').trim() };
					});
					var products = Array.prototype.slice.call(document.querySelectorAll('.senja-product-card, ul.products li.product'), 0, 20).map(function (card) {
						var titleEl = card.querySelector('h2, h3, .woocommerce-loop-product__title');
						var priceEl = card.querySelector('.price');
						var linkEl = card.querySelector('a[href]');
						return {
							title: titleEl ? titleEl.textContent.trim() : '',
							price: priceEl ? priceEl.textContent.trim() : '',
							url: linkEl ? linkEl.href : ''
						};
					});
					var navLinks = Array.prototype.slice.call(document.querySelectorAll('#site-navigation a[href], .senja-category-pills a[href]'), 0, 20).map(function (a) {
						return { label: (a.textContent || '').trim(), url: a.href };
					});
					return JSON.stringify({
						title: document.title,
						url: window.location.href,
						headings: headings,
						products: products,
						navigation: navLinks
					});
				}
			});
		} catch (e) {
			// Ignore if WebMCP registration is unavailable in the current context.
		}
	}
})();
