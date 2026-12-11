(function () {
	'use strict';

	var cfg = window.companionSenjaMetabox || {};
	var i18n = cfg.i18n || {};
	var root = document.getElementById('csc-metabox-root');
	if (!root) {
		return;
	}

	var kwInput = document.getElementById('csc-focus-kw');
	var titleInput = document.getElementById('csc-seo-title');
	var descInput = document.getElementById('csc-seo-desc');
	var brandInput = document.getElementById('csc-brand');
	var gtinInput = document.getElementById('csc-gtin');
	var titleCounter = document.getElementById('csc-title-counter');
	var descCounter = document.getElementById('csc-desc-counter');
	var serpCard = document.getElementById('csc-serp-card');
	var serpUrl = document.getElementById('csc-serp-url');
	var serpTitle = document.getElementById('csc-serp-title');
	var serpRich = document.getElementById('csc-serp-rich');
	var serpDesc = document.getElementById('csc-serp-desc');
	var scorePill = document.getElementById('csc-score-pill');
	var scoreLabel = document.getElementById('csc-score-label');
	var checklistEl = document.getElementById('csc-checklist');

	// Metabox tab switcher.
	var tabBtns = root.querySelectorAll('[data-csc-tab]');
	var panes = root.querySelectorAll('[data-csc-pane]');
	Array.prototype.forEach.call(tabBtns, function (btn) {
		btn.addEventListener('click', function () {
			var target = btn.getAttribute('data-csc-tab');
			Array.prototype.forEach.call(tabBtns, function (b) {
				var active = b.getAttribute('data-csc-tab') === target;
				b.classList.toggle('is-active', active);
				b.setAttribute('aria-selected', active ? 'true' : 'false');
			});
			Array.prototype.forEach.call(panes, function (p) {
				p.classList.toggle('is-active', p.getAttribute('data-csc-pane') === target);
			});
		});
	});

	// Desktop / Mobile SERP toggle.
	var viewBtns = root.querySelectorAll('[data-csc-view]');
	Array.prototype.forEach.call(viewBtns, function (btn) {
		btn.addEventListener('click', function () {
			var view = btn.getAttribute('data-csc-view');
			Array.prototype.forEach.call(viewBtns, function (b) {
				b.classList.toggle('is-active', b.getAttribute('data-csc-view') === view);
			});
			if (serpCard) {
				serpCard.classList.toggle('is-mobile', view === 'mobile');
			}
		});
	});

	function stripHtml(html) {
		var tmp = document.createElement('div');
		tmp.innerHTML = String(html || '');
		return (tmp.textContent || tmp.innerText || '').replace(/\s+/g, ' ').trim();
	}

	function normalize(str) {
		return stripHtml(str).toLowerCase();
	}

	function getEditorSnapshot() {
		var title = '';
		var slug = '';
		var contentHtml = '';
		var excerptHtml = '';

		// Block Editor (Gutenberg) if available.
		if (window.wp && window.wp.data && typeof window.wp.data.select === 'function') {
			var editor = window.wp.data.select('core/editor');
			if (editor && typeof editor.getEditedPostAttribute === 'function') {
				title = String(editor.getEditedPostAttribute('title') || '');
				slug = String(editor.getEditedPostAttribute('slug') || '');
				contentHtml = String(editor.getEditedPostContent ? editor.getEditedPostContent() : (editor.getEditedPostAttribute('content') || ''));
				excerptHtml = String(editor.getEditedPostAttribute('excerpt') || '');
			}
		}

		// Classic Editor / WooCommerce Product Editor fallback.
		if (!title) {
			var classicTitle = document.getElementById('title');
			if (classicTitle) {
				title = classicTitle.value || '';
			}
		}
		if (!slug) {
			var slugEl = document.getElementById('editable-post-name') || document.getElementById('post_name');
			if (slugEl) {
				slug = slugEl.value || slugEl.textContent || '';
			}
		}
		if (!contentHtml) {
			if (window.tinymce && window.tinymce.get && window.tinymce.get('content') && !window.tinymce.get('content').isHidden()) {
				contentHtml = window.tinymce.get('content').getContent() || '';
			} else {
				var contentEl = document.getElementById('content');
				if (contentEl) {
					contentHtml = contentEl.value || '';
				}
			}
		}
		if (!excerptHtml) {
			if (window.tinymce && window.tinymce.get && window.tinymce.get('excerpt') && !window.tinymce.get('excerpt').isHidden()) {
				excerptHtml = window.tinymce.get('excerpt').getContent() || '';
			} else {
				var excerptEl = document.getElementById('excerpt');
				if (excerptEl) {
					excerptHtml = excerptEl.value || '';
				}
			}
		}

		// Live WooCommerce SKU & price inputs if present in product editor.
		var skuEl = document.getElementById('_sku');
		var regPriceEl = document.getElementById('_regular_price');
		var salePriceEl = document.getElementById('_sale_price');
		var sku = skuEl ? String(skuEl.value || '').trim() : (cfg.sku || '');
		var livePrice = '';
		if (salePriceEl && String(salePriceEl.value || '').trim() !== '') {
			livePrice = String(salePriceEl.value).trim();
		} else if (regPriceEl && String(regPriceEl.value || '').trim() !== '') {
			livePrice = String(regPriceEl.value).trim();
		} else {
			livePrice = cfg.price || '';
		}

		return {
			title: title.trim(),
			slug: slug.trim(),
			contentHtml: contentHtml,
			excerptHtml: excerptHtml,
			sku: sku,
			price: livePrice,
			brand: brandInput && brandInput.value.trim() ? brandInput.value.trim() : (cfg.brand || cfg.siteName || ''),
			gtin: gtinInput && gtinInput.value.trim() ? gtinInput.value.trim() : (cfg.gtin || '')
		};
	}

	function renderTemplate(tpl, snap) {
		var sep = cfg.separator || '|';
		var map = {
			'{title}': snap.title || '',
			'{site_name}': cfg.siteName || '',
			'{sep}': sep,
			'{separator}': sep,
			'{brand}': snap.brand || '',
			'{sku}': snap.sku || '',
			'{price}': snap.price || '',
			'{category}': cfg.category || '',
			'{excerpt}': stripHtml(snap.excerptHtml || snap.contentHtml).slice(0, 155),
			'{year}': String(new Date().getFullYear()),
			'{page}': ''
		};
		var out = String(tpl || '');
		Object.keys(map).forEach(function (k) {
			out = out.split(k).join(map[k]);
		});
		out = out.replace(/\{[a-z0-9_]+\}/gi, '').replace(/\s+/g, ' ').trim();
		var escapedSep = sep.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
		out = out.replace(new RegExp('(?:\\s*' + escapedSep + '\\s*){2,}', 'g'), ' ' + sep + ' ');
		out = out.replace(new RegExp('^\\s*' + escapedSep + '\\s*|\\s*' + escapedSep + '\\s*$', 'g'), '');
		return out.trim();
	}

	function setCounter(el, len, minGood, maxGood) {
		if (!el) {
			return;
		}
		el.textContent = len + ' / ' + maxGood;
		el.classList.remove('is-good', 'is-warn', 'is-over');
		if (len >= minGood && len <= maxGood) {
			el.classList.add('is-good');
		} else if (len > maxGood) {
			el.classList.add('is-over');
		} else if (len > 0) {
			el.classList.add('is-warn');
		}
	}

	function buildBreadcrumbUrl(permalink, slug) {
		var url = String(permalink || cfg.siteUrl || '');
		if (slug && url) {
			url = url.replace(/\/[^\/]+\/?$/, '/' + slug + '/');
		}
		return url.replace(/^https?:\/\//i, '').replace(/\/$/, '').split('/').join(' › ');
	}

	function analyze() {
		var snap = getEditorSnapshot();
		var kw = normalize(kwInput ? kwInput.value : '');
		var rawTitle = titleInput ? titleInput.value.trim() : '';
		var rawDesc = descInput ? descInput.value.trim() : '';

		var resolvedTitle = rawTitle
			? renderTemplate(rawTitle, snap)
			: renderTemplate(cfg.defaultTitleTpl || '{title} {sep} {site_name}', snap);

		var fallbackDesc = stripHtml(snap.excerptHtml || snap.contentHtml).slice(0, 155);
		var resolvedDesc = rawDesc ? renderTemplate(rawDesc, snap) : fallbackDesc;

		// Update SERP preview.
		if (serpUrl) {
			serpUrl.textContent = buildBreadcrumbUrl(cfg.permalink, snap.slug);
		}
		if (serpTitle) {
			serpTitle.textContent = resolvedTitle || snap.title || cfg.siteName || '';
		}
		if (serpDesc) {
			serpDesc.textContent = resolvedDesc || i18n.noMetaHint || '';
		}
		if (serpRich && cfg.isProduct) {
			var parts = [];
			if (cfg.reviewCount > 0 && parseFloat(cfg.rating) > 0) {
				parts.push('<span class="csc-stars">&#9733;&#9733;&#9733;&#9733;&#9733;</span> ' + parseFloat(cfg.rating).toFixed(1) + ' (' + cfg.reviewCount + ' ' + (i18n.reviews || 'reviews') + ')');
			}
			if (snap.price) {
				parts.push(snap.price);
			}
			if (cfg.stockStatus === 'outofstock') {
				parts.push(i18n.outOfStock || 'Out of stock');
			} else if (cfg.stockStatus === 'onbackorder') {
				parts.push(i18n.backorder || 'Available on backorder');
			} else if (snap.price || cfg.stockStatus === 'instock') {
				parts.push(i18n.inStock || 'In stock');
			}
			serpRich.innerHTML = parts.join(' &middot; ');
		}

		setCounter(titleCounter, resolvedTitle.length, 30, 60);
		setCounter(descCounter, resolvedDesc.length, 120, 155);

		// Compute 12-point Ecommerce On-Page SEO score (mirrors PHP companion_senja_calculate_onpage_score).
		var combinedHtml = (snap.contentHtml || '') + ' ' + (snap.excerptHtml || '');
		var plainBody = stripHtml(combinedHtml);
		var lowerBody = plainBody.toLowerCase();
		var words = plainBody ? plainBody.split(/\s+/).filter(Boolean) : [];
		var wordCount = words.length;
		var minWords = cfg.minWords || 200;
		var slugClean = snap.slug.toLowerCase().replace(/[-_]+/g, ' ');
		var kwSlug = kw.replace(/[-_]+/g, ' ');

		var checks = [];
		var score = 0;

		// 1. Focus keyword set (8)
		if (kw) {
			score += 8;
			checks.push({ status: 'pass', text: i18n.chkFocusKw });
		} else {
			checks.push({ status: 'fail', text: i18n.chkFocusKw });
		}

		// 2. Keyword in SEO title (10)
		if (kw && normalize(resolvedTitle).indexOf(kw) !== -1) {
			score += 10;
			checks.push({ status: 'pass', text: i18n.chkKwTitle });
		} else {
			checks.push({ status: kw ? 'fail' : 'warn', text: i18n.chkKwTitle });
		}

		// 3. SEO title length 30-60 (10 / 5)
		if (resolvedTitle.length >= 30 && resolvedTitle.length <= 60) {
			score += 10;
			checks.push({ status: 'pass', text: i18n.chkTitleLen + ' (' + resolvedTitle.length + ')' });
		} else if (resolvedTitle.length > 0) {
			score += 5;
			checks.push({ status: 'warn', text: i18n.chkTitleLen + ' (' + resolvedTitle.length + ')' });
		} else {
			checks.push({ status: 'fail', text: i18n.chkTitleLen });
		}

		// 4. Keyword in Meta Description (8)
		if (kw && normalize(resolvedDesc).indexOf(kw) !== -1) {
			score += 8;
			checks.push({ status: 'pass', text: i18n.chkKwMeta });
		} else {
			checks.push({ status: kw ? 'fail' : 'warn', text: i18n.chkKwMeta });
		}

		// 5. Meta Description length 120-155 (10 / 5)
		if (resolvedDesc.length >= 120 && resolvedDesc.length <= 155) {
			score += 10;
			checks.push({ status: 'pass', text: i18n.chkMetaLen + ' (' + resolvedDesc.length + ')' });
		} else if (resolvedDesc.length >= 60 && resolvedDesc.length <= 170) {
			score += 5;
			checks.push({ status: 'warn', text: i18n.chkMetaLen + ' (' + resolvedDesc.length + ')' });
		} else {
			checks.push({ status: 'fail', text: i18n.chkMetaLen + ' (' + resolvedDesc.length + ')' });
		}

		// 6. Keyword in URL slug (8)
		if (kwSlug && slugClean.indexOf(kwSlug) !== -1) {
			score += 8;
			checks.push({ status: 'pass', text: i18n.chkKwSlug });
		} else {
			checks.push({ status: kw ? 'warn' : 'fail', text: i18n.chkKwSlug });
		}

		// 7. Keyword in intro/body (8)
		if (kw && lowerBody.indexOf(kw) !== -1) {
			score += 8;
			checks.push({ status: 'pass', text: i18n.chkKwIntro });
		} else {
			checks.push({ status: kw ? 'fail' : 'warn', text: i18n.chkKwIntro });
		}

		// 8. Copy depth (10 / 5)
		if (wordCount >= minWords) {
			score += 10;
			checks.push({ status: 'pass', text: i18n.chkWordCount + ' (' + wordCount + ' words)' });
		} else if (wordCount >= 80) {
			score += 5;
			checks.push({ status: 'warn', text: i18n.chkWordCount + ' (' + wordCount + ' words)' });
		} else {
			checks.push({ status: 'fail', text: i18n.chkWordCount + ' (' + wordCount + ' words)' });
		}

		// 9. Subheadings H2/H3 (6)
		if (/<h[23]\b/i.test(snap.contentHtml || '')) {
			score += 6;
			checks.push({ status: 'pass', text: i18n.chkHeadings });
		} else {
			checks.push({ status: 'warn', text: i18n.chkHeadings });
		}

		// 10. Internal link (6)
		var hasInternalLink = false;
		var linkRe = /<a\b[^>]+href=(["'])([^"']+)\1/gi;
		var m;
		while ((m = linkRe.exec(combinedHtml)) !== null) {
			var href = m[2] || '';
			if (href.charAt(0) === '/' || (cfg.homeHost && href.toLowerCase().indexOf(cfg.homeHost.toLowerCase()) !== -1)) {
				hasInternalLink = true;
				break;
			}
		}
		if (hasInternalLink) {
			score += 6;
			checks.push({ status: 'pass', text: i18n.chkIntLinks });
		} else {
			checks.push({ status: 'warn', text: i18n.chkIntLinks });
		}

		// 11. Featured Image & ALT text (8 / 4)
		var hasThumb = Boolean(cfg.hasThumb) || Boolean(document.querySelector('#set-post-thumbnail img'));
		if (hasThumb) {
			if (cfg.thumbAlt || (cfg.isProduct && cfg.autoImageAlt)) {
				score += 8;
				checks.push({ status: 'pass', text: i18n.chkImageAlt });
			} else {
				score += 4;
				checks.push({ status: 'warn', text: i18n.chkImageAlt });
			}
		} else {
			checks.push({ status: 'fail', text: i18n.chkImageAlt });
		}

		// 12. Product identifiers or H1 keyword (8)
		if (cfg.isProduct) {
			var commPts = 0;
			if (snap.sku) {
				commPts += 3;
			}
			if (snap.price) {
				commPts += 3;
			}
			if (snap.gtin || (brandInput && brandInput.value.trim())) {
				commPts += 2;
			}
			score += commPts;
			checks.push({
				status: commPts >= 6 ? 'pass' : (commPts > 0 ? 'warn' : 'fail'),
				text: i18n.chkCommerce
			});
		} else if (kw && normalize(snap.title).indexOf(kw) !== -1) {
			score += 8;
			checks.push({ status: 'pass', text: i18n.chkCommerce });
		} else {
			checks.push({ status: kw ? 'warn' : 'fail', text: i18n.chkCommerce });
		}

		// Render score badge & checklist.
		if (scorePill) {
			scorePill.textContent = score + '/100';
			scorePill.classList.remove('csc-score-pill--good', 'csc-score-pill--ok', 'csc-score-pill--low');
			if (score >= 80) {
				scorePill.classList.add('csc-score-pill--good');
			} else if (score >= 55) {
				scorePill.classList.add('csc-score-pill--ok');
			} else {
				scorePill.classList.add('csc-score-pill--low');
			}
		}
		if (scoreLabel) {
			if (score >= 80) {
				scoreLabel.textContent = i18n.labelGood || 'Strong Ecommerce On-Page SEO';
			} else if (score >= 55) {
				scoreLabel.textContent = i18n.labelOk || 'Improvable On-Page SEO';
			} else {
				scoreLabel.textContent = i18n.labelNeeds || 'Needs On-Page Optimization';
			}
		}
		if (checklistEl) {
			checklistEl.innerHTML = '';
			checks.forEach(function (item) {
				var li = document.createElement('li');
				li.className = 'is-' + item.status;
				var dot = document.createElement('span');
				dot.className = 'csc-chk-dot';
				dot.textContent = item.status === 'pass' ? '✓' : (item.status === 'warn' ? '!' : '×');
				var txt = document.createElement('span');
				txt.textContent = item.text || '';
				li.appendChild(dot);
				li.appendChild(txt);
				checklistEl.appendChild(li);
			});
		}
	}

	var debounceTimer = null;
	function scheduleAnalyze() {
		clearTimeout(debounceTimer);
		debounceTimer = setTimeout(analyze, 180);
	}

	[kwInput, titleInput, descInput, brandInput, gtinInput].forEach(function (el) {
		if (el) {
			el.addEventListener('input', scheduleAnalyze);
		}
	});

	['title', 'content', 'excerpt', '_sku', '_regular_price', '_sale_price'].forEach(function (id) {
		var el = document.getElementById(id);
		if (el) {
			el.addEventListener('input', scheduleAnalyze);
			el.addEventListener('change', scheduleAnalyze);
		}
	});

	if (window.wp && window.wp.data && typeof window.wp.data.subscribe === 'function') {
		window.wp.data.subscribe(scheduleAnalyze);
	}

	analyze();
})();
