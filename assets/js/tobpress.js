/**
 * TobPress front-end behaviour — one vanilla-JS file, zero jQuery.
 *
 * Features: dark-mode toggle (system / light / dark), mobile drawer
 * menu with focus trap, header search bar, featured carousel with
 * pause control, TOC scrollspy, reading progress, back-to-top,
 * content image lightbox, comment emoji panel, Ajax comment submit,
 * view beacon. Every feature checks for its elements first, so pages
 * without them simply skip the code.
 *
 * UI strings come from window.tobpressI18n (wp_localize_script in
 * functions.php); the Chinese fallbacks keep the script working if
 * the localization object is missing.
 */
(function () {
	'use strict';

	var root = document.documentElement;
	var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var i18n = window.tobpressI18n || {};

	function t(key, fallback) {
		return i18n[key] || fallback;
	}

	function onReady(fn) {
		if (document.readyState !== 'loading') {
			fn();
		} else {
			document.addEventListener('DOMContentLoaded', fn);
		}
	}

	/* Copy text with a legacy fallback; done(ok) always runs. */
	function copyText(text, done) {
		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(text).then(
				function () { done(true); },
				function () { done(false); }
			);
			return;
		}
		var ta = document.createElement('textarea');
		ta.value = text;
		ta.setAttribute('readonly', '');
		ta.style.position = 'fixed';
		ta.style.opacity = '0';
		document.body.appendChild(ta);
		ta.select();
		var ok = false;
		try {
			ok = document.execCommand('copy');
		} catch (err) {}
		document.body.removeChild(ta);
		done(ok);
	}

	/* ---------------- Dark mode toggle (system → light → dark) ---------------- */
	var themeToggles = document.querySelectorAll('.tb-theme-toggle');
	if (themeToggles.length) {
		var themeModes = ['system', 'light', 'dark'];
		var darkQuery = window.matchMedia('(prefers-color-scheme: dark)');
		var themeMode = 'system';
		try {
			var stored = localStorage.getItem('tobpress-theme');
			if (themeModes.indexOf(stored) > -1) {
				themeMode = stored;
			} else if (themeModes.indexOf(root.getAttribute('data-theme-mode')) > -1) {
				// Boot script in <head> records the site default here.
				themeMode = root.getAttribute('data-theme-mode');
			}
		} catch (e) {
			/* Storage unavailable — fall back to following the system. */
		}

		var applyTheme = function () {
			var resolved = themeMode === 'system' ? (darkQuery.matches ? 'dark' : 'light') : themeMode;
			root.setAttribute('data-theme', resolved);
			root.setAttribute('data-theme-mode', themeMode);
			var labels = {
				system: t('themeModeSystem', '切换深色模式（当前：跟随系统）'),
				light: t('themeModeLight', '切换深色模式（当前：浅色）'),
				dark: t('themeModeDark', '切换深色模式（当前：深色）')
			};
			themeToggles.forEach(function (btn) {
				btn.setAttribute('aria-pressed', resolved === 'dark' ? 'true' : 'false');
				btn.setAttribute('aria-label', labels[themeMode]);
			});
		};

		applyTheme();

		themeToggles.forEach(function (btn) {
			btn.addEventListener('click', function () {
				themeMode = themeModes[(themeModes.indexOf(themeMode) + 1) % themeModes.length];
				try {
					localStorage.setItem('tobpress-theme', themeMode);
				} catch (e) {
					/* Storage unavailable (private mode etc.) — toggle still applies to this page. */
				}
				applyTheme();
			});
		});

		var onSystemChange = function () {
			if (themeMode === 'system') {
				applyTheme();
			}
		};
		if (darkQuery.addEventListener) {
			darkQuery.addEventListener('change', onSystemChange);
		} else if (darkQuery.addListener) {
			darkQuery.addListener(onSystemChange);
		}
	}

	/* ---------------- Header search bar ---------------- */
	var searchToggle = document.querySelector('.tb-search-toggle');
	var searchBar = document.getElementById('tb-search-bar');
	if (searchToggle && searchBar) {
		searchToggle.addEventListener('click', function () {
			var open = searchBar.hasAttribute('hidden');
			if (open) {
				searchBar.removeAttribute('hidden');
				searchToggle.setAttribute('aria-expanded', 'true');
				var field = searchBar.querySelector('input[type="search"]');
				if (field) {
					field.focus();
				}
			} else {
				searchBar.setAttribute('hidden', '');
				searchToggle.setAttribute('aria-expanded', 'false');
			}
		});
	}

	/* ---------------- Mobile drawer menu (focus trap + inert background) ---------------- */
	var menuToggle = document.querySelector('.tb-menu-toggle');
	var mobileMenu = document.getElementById('tb-mobile-menu');
	var scrim = document.getElementById('tb-scrim');
	if (menuToggle && mobileMenu && scrim) {
		var menuOpen = false;
		var closeTimer = null;
		var supportsInert = 'inert' in HTMLElement.prototype;
		var backgroundEls = document.querySelectorAll(
			'.tb-header, body > .tb-wrap, .tb-footer, .tb-tabbar, .tb-notice, #tb-to-top'
		);

		var setBackgroundInert = function (inert) {
			if (!supportsInert) {
				return;
			}
			backgroundEls.forEach(function (el) {
				el.inert = inert;
			});
		};

		var focusableInMenu = function () {
			var els = mobileMenu.querySelectorAll(
				'a[href], button:not([disabled]), input:not([disabled]), select, textarea, [tabindex]:not([tabindex="-1"])'
			);
			return Array.prototype.filter.call(els, function (el) {
				return el.getClientRects().length > 0;
			});
		};

		function openMenu() {
			// Cancel a pending close-hide, or reopening quickly
			// would let the old timer hide the reopened drawer.
			if (closeTimer !== null) {
				window.clearTimeout(closeTimer);
				closeTimer = null;
			}
			menuOpen = true;
			mobileMenu.removeAttribute('hidden');
			scrim.removeAttribute('hidden');
			// Next frame so the CSS transition can run.
			requestAnimationFrame(function () {
				mobileMenu.classList.add('is-open');
				scrim.classList.add('is-open');
			});
			menuToggle.setAttribute('aria-expanded', 'true');
			menuToggle.setAttribute('aria-label', t('menuClose', '关闭菜单'));
			setBackgroundInert(true);
			var focusables = focusableInMenu();
			if (focusables.length) {
				focusables[0].focus();
			}
		}

		function closeMenu() {
			if (!menuOpen) {
				return;
			}
			menuOpen = false;
			mobileMenu.classList.remove('is-open');
			scrim.classList.remove('is-open');
			menuToggle.setAttribute('aria-expanded', 'false');
			menuToggle.setAttribute('aria-label', t('menuOpen', '打开菜单'));
			// Release the background before returning focus to the toggle,
			// which lives inside the (previously inert) header.
			setBackgroundInert(false);
			closeTimer = window.setTimeout(function () {
				closeTimer = null;
				if (!menuOpen) {
					mobileMenu.setAttribute('hidden', '');
					scrim.setAttribute('hidden', '');
				}
			}, 260);
			menuToggle.focus();
		}

		menuToggle.addEventListener('click', function () {
			if (menuOpen) {
				closeMenu();
			} else {
				openMenu();
			}
		});
		scrim.addEventListener('click', closeMenu);
		document.addEventListener('keydown', function (e) {
			if (!menuOpen) {
				return;
			}
			if (e.key === 'Escape') {
				closeMenu();
				return;
			}
			if (e.key !== 'Tab') {
				return;
			}
			// Focus trap: keep Tab cycling inside the drawer. This also
			// covers browsers without inert support.
			var focusables = focusableInMenu();
			if (!focusables.length) {
				e.preventDefault();
				return;
			}
			var first = focusables[0];
			var last = focusables[focusables.length - 1];
			if (e.shiftKey && (document.activeElement === first || !mobileMenu.contains(document.activeElement))) {
				e.preventDefault();
				last.focus();
			} else if (!e.shiftKey && (document.activeElement === last || !mobileMenu.contains(document.activeElement))) {
				e.preventDefault();
				first.focus();
			}
		});
	}

	/* ---------------- Notice bar (dismiss per content hash) ---------------- */
	var notice = document.getElementById('tb-notice');
	if (notice) {
		var noticeKey = 'tobpress_notice_closed';
		var noticeHash = notice.getAttribute('data-notice') || '';
		var noticeClosed = '';
		try {
			noticeClosed = window.localStorage.getItem(noticeKey) || '';
		} catch (e) {}
		if (noticeClosed !== noticeHash) {
			notice.hidden = false;
		}
		var noticeClose = document.getElementById('tb-notice-close');
		if (noticeClose) {
			noticeClose.addEventListener('click', function () {
				notice.hidden = true;
				try {
					window.localStorage.setItem(noticeKey, noticeHash);
				} catch (e) {}
			});
		}
	}

	/* ---------------- Mobile tab bar (proxy to header controls) ---------------- */
	document.querySelectorAll('[data-tab-proxy]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var target = document.querySelector(btn.getAttribute('data-tab-proxy'));
			if (target) {
				target.click();
			}
		});
	});

	/* ---------------- Featured carousel (with pause/play control) ---------------- */
	var track = document.getElementById('tb-carousel-track');
	if (track) {
		var carousel = track.closest('.tb-carousel');
		var step = function () {
			return track.clientWidth;
		};
		var goTo = function (dir) {
			var max = track.scrollWidth - track.clientWidth - 4;
			var nextPos = track.scrollLeft + dir * step();
			if (nextPos > max) {
				nextPos = 0;
			}
			if (nextPos < 0) {
				nextPos = max;
			}
			track.scrollTo({ left: nextPos, behavior: reduceMotion ? 'auto' : 'smooth' });
		};
		var prevBtn = carousel ? carousel.querySelector('.tb-carousel-prev') : null;
		var nextBtn = carousel ? carousel.querySelector('.tb-carousel-next') : null;
		if (prevBtn) {
			prevBtn.addEventListener('click', function () { goTo(-1); });
		}
		if (nextBtn) {
			nextBtn.addEventListener('click', function () { goTo(1); });
		}
		if (!reduceMotion && track.children.length > 1 && carousel) {
			var timer = null;
			var userPaused = false;
			var hoverPaused = false;

			var pauseBtn = document.createElement('button');
			pauseBtn.type = 'button';
			pauseBtn.className = 'tb-icon-btn tb-carousel-btn tb-carousel-pause';
			carousel.appendChild(pauseBtn);

			var syncCarousel = function () {
				var shouldRun = !userPaused && !hoverPaused;
				if (shouldRun && !timer) {
					timer = window.setInterval(function () { goTo(1); }, 6000);
				} else if (!shouldRun && timer) {
					window.clearInterval(timer);
					timer = null;
				}
				pauseBtn.setAttribute('aria-pressed', userPaused ? 'true' : 'false');
				pauseBtn.setAttribute(
					'aria-label',
					userPaused ? t('carouselPlay', '播放轮播') : t('carouselPause', '暂停轮播')
				);
				pauseBtn.innerHTML = userPaused
					? '<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>'
					: '<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true"><path d="M7 5h4v14H7zM13 5h4v14h-4z"/></svg>';
			};

			pauseBtn.addEventListener('click', function () {
				userPaused = !userPaused;
				syncCarousel();
			});
			// Direct interaction pauses autoplay; the pause/play button
			// reflects that state and can resume it.
			var pauseForInteraction = function () {
				if (!userPaused) {
					userPaused = true;
					syncCarousel();
				}
			};
			track.addEventListener('pointerdown', pauseForInteraction);
			track.addEventListener('focusin', pauseForInteraction);
			carousel.addEventListener('pointerenter', function () {
				hoverPaused = true;
				syncCarousel();
			});
			carousel.addEventListener('pointerleave', function () {
				hoverPaused = false;
				syncCarousel();
			});
			syncCarousel();
		}
	}

	/* ---------------- TOC scrollspy ---------------- */
	var tocLinks = document.querySelectorAll('.tb-toc a[href^="#"]');
	if (tocLinks.length && 'IntersectionObserver' in window) {
		var linkById = {};
		tocLinks.forEach(function (link) {
			linkById[link.getAttribute('href').slice(1)] = link;
		});
		var spy = new IntersectionObserver(
			function (entries) {
				entries.forEach(function (entry) {
					if (entry.isIntersecting) {
						tocLinks.forEach(function (l) { l.classList.remove('is-active'); });
						var active = linkById[entry.target.id];
						if (active) {
							active.classList.add('is-active');
						}
					}
				});
			},
			{ rootMargin: '-15% 0px -70% 0px' }
		);
		Object.keys(linkById).forEach(function (id) {
			var el = document.getElementById(id);
			if (el) {
				spy.observe(el);
			}
		});
	}

	/* ---------------- Reading progress + back-to-top (one rAF-throttled scroll handler) ---------------- */
	var progress = document.getElementById('tb-progress');
	var toTop = document.getElementById('tb-to-top');
	if (progress || toTop) {
		var ticking = false;
		var update = function () {
			ticking = false;
			var doc = document.documentElement;
			var total = doc.scrollHeight - window.innerHeight;
			var y = window.scrollY || doc.scrollTop;
			if (progress) {
				var ratio = total > 0 ? Math.min(1, Math.max(0, y / total)) : 0;
				progress.style.width = (ratio * 100).toFixed(2) + '%';
			}
			if (toTop) {
				toTop.classList.toggle('is-visible', y > 400);
			}
		};
		window.addEventListener(
			'scroll',
			function () {
				if (!ticking) {
					ticking = true;
					requestAnimationFrame(update);
				}
			},
			{ passive: true }
		);
		update();
	}
	if (toTop) {
		toTop.addEventListener('click', function () {
			window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
		});
	}

	/* ---------------- Image lightbox (mouse + keyboard) ---------------- */
	onReady(function () {
		var content = document.querySelector('.tb-content');
		if (!content) {
			return;
		}
		var dlg = document.createElement('dialog');
		dlg.className = 'tb-lightbox';
		dlg.setAttribute('aria-label', t('imagePreview', '图片预览'));
		var big = document.createElement('img');
		big.alt = '';
		var closeBtn = document.createElement('button');
		closeBtn.type = 'button';
		closeBtn.className = 'tb-icon-btn tb-lightbox-close';
		closeBtn.setAttribute('aria-label', t('close', '关闭'));
		closeBtn.textContent = '✕';
		dlg.appendChild(big);
		dlg.appendChild(closeBtn);
		document.body.appendChild(dlg);

		var lastTrigger = null;

		var closeLightbox = function () {
			if (typeof dlg.close === 'function' && dlg.open) {
				dlg.close(); // Fires 'close', which restores focus.
			} else {
				dlg.removeAttribute('open');
				restoreFocus();
			}
		};
		var restoreFocus = function () {
			if (lastTrigger && document.contains(lastTrigger)) {
				lastTrigger.focus();
			}
			lastTrigger = null;
		};

		closeBtn.addEventListener('click', closeLightbox);
		dlg.addEventListener('click', function (e) {
			if (e.target === dlg) {
				closeLightbox();
			}
		});
		dlg.addEventListener('close', restoreFocus);
		dlg.addEventListener('keydown', function (e) {
			// Native <dialog> already closes on Esc; this covers the
			// fallback path where showModal is unavailable.
			if (e.key === 'Escape') {
				e.preventDefault();
				closeLightbox();
			}
		});

		var openLightbox = function (img) {
			big.src = img.currentSrc || img.src;
			big.alt = img.alt || '';
			lastTrigger = img;
			if (typeof dlg.showModal === 'function') {
				if (!dlg.open) {
					dlg.showModal();
				}
			} else {
				dlg.setAttribute('open', '');
			}
			closeBtn.focus();
		};

		// Make content images keyboard-reachable: focusable, announced
		// as a button, Enter/Space opens the lightbox.
		content.querySelectorAll('img').forEach(function (img) {
			if (img.closest('a') || img.hasAttribute('tabindex')) {
				return;
			}
			img.setAttribute('tabindex', '0');
			img.setAttribute('role', 'button');
			img.setAttribute(
				'aria-label',
				img.alt ? t('viewImage', '查看大图') + '：' + img.alt : t('viewImage', '查看大图')
			);
		});

		content.addEventListener('click', function (e) {
			var img = e.target.closest('img');
			if (!img || img.closest('a')) {
				return;
			}
			openLightbox(img);
		});
		content.addEventListener('keydown', function (e) {
			if (e.key !== 'Enter' && e.key !== ' ' && e.key !== 'Spacebar') {
				return;
			}
			var img = e.target.closest ? e.target.closest('img') : null;
			if (!img || img.closest('a') || img.getAttribute('role') !== 'button') {
				return;
			}
			e.preventDefault();
			openLightbox(img);
		});
	});

	/* ---------------- Comment extras (emoji panel) ---------------- */
	// Extracted so the Ajax comment submit can re-bind after it swaps
	// in a fresh #comments section. One document-level closer is
	// registered once and always points at the live panel.
	var activeEmoji = null;
	document.addEventListener('click', function (e) {
		if (activeEmoji && !activeEmoji.wrap.contains(e.target)) {
			activeEmoji.panel.classList.remove('is-open');
			activeEmoji.toggle.setAttribute('aria-expanded', 'false');
		}
	});

	function initCommentExtras(container) {
		var scope = container && container.querySelector ? container : document;
		var textarea = scope.querySelector('#comment');
		if (!textarea || !textarea.closest('#commentform')) {
			return;
		}
		if (textarea.parentNode.querySelector('.tb-emoji-wrap')) {
			return; // Already bound (e.g. re-run on the same section).
		}
		var emojis = ['😀', '😁', '😂', '🙂', '😉', '😍', '🤔', '😅', '👍', '👏', '🙏', '🎉', '❤️', '🔥', '💯', '✅', '⭐', '🌸', '☕', '📌', '💡', '⚠️', '🐛', '🚀', '🎈', '🍀', '📷'];
		var wrap = document.createElement('div');
		wrap.className = 'tb-emoji-wrap';
		var toggle = document.createElement('button');
		toggle.type = 'button';
		toggle.className = 'tb-emoji-toggle';
		toggle.setAttribute('aria-expanded', 'false');
		toggle.textContent = '😀 ' + t('emoji', '表情');
		var panel = document.createElement('div');
		panel.className = 'tb-emoji-panel';
		emojis.forEach(function (emo) {
			var b = document.createElement('button');
			b.type = 'button';
			b.textContent = emo;
			b.setAttribute('aria-label', emo);
			b.addEventListener('click', function () {
				var start = textarea.selectionStart || textarea.value.length;
				var end = textarea.selectionEnd || textarea.value.length;
				textarea.value = textarea.value.slice(0, start) + emo + textarea.value.slice(end);
				textarea.focus();
				var pos = start + emo.length;
				textarea.setSelectionRange(pos, pos);
			});
			panel.appendChild(b);
		});
		wrap.appendChild(toggle);
		wrap.appendChild(panel);
		textarea.parentNode.insertBefore(wrap, textarea);
		activeEmoji = { wrap: wrap, panel: panel, toggle: toggle };

		toggle.addEventListener('click', function () {
			var open = panel.classList.toggle('is-open');
			toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
		});
	}

	onReady(function () {
		initCommentExtras(document);
	});

	/* ---------------- Comment reply links (delegated) ---------------- */
	// Core comment-reply.js binds .comment-reply-link clicks once on
	// page load; after the Ajax submit swaps in a fresh #comments
	// section those bindings are gone. A single capture-phase
	// delegated handler covers both the original and swapped-in
	// links (and stops core's own handler double-firing).
	document.addEventListener('click', function (e) {
		var link = e.target.closest ? e.target.closest('.comment-reply-link') : null;
		if (!link || !window.addComment || typeof window.addComment.moveForm !== 'function') {
			return;
		}
		var commentId = link.getAttribute('data-commentid');
		var postId = link.getAttribute('data-postid');
		if (!commentId || !postId) {
			return;
		}
		e.preventDefault();
		e.stopPropagation();
		window.addComment.moveForm(
			link.getAttribute('data-belowelement') || ('comment-' + commentId),
			commentId,
			link.getAttribute('data-respondelement') || 'respond',
			postId
		);
	}, true);

	/* ---------------- Ajax comment submit (progressive enhancement) ---------------- */
	// On any failure we NEVER fall back to a native re-submit: the
	// comment may already be saved server-side (moderation/error page
	// without #comments), and re-posting would duplicate it. Instead
	// we show an error, restore the button and keep the user's input.
	document.addEventListener('submit', function (e) {
		var form = e.target;
		if (!form || form.id !== 'commentform') {
			return;
		}
		if (!window.fetch || !window.FormData || !window.DOMParser) {
			return; // Native submit.
		}
		e.preventDefault();

		var section = document.getElementById('comments');
		var submitBtn = form.querySelector('[type="submit"]');
		if (submitBtn && submitBtn.disabled) {
			return; // Already in flight.
		}
		var noticeEl = form.querySelector('.tb-comment-notice');
		if (!noticeEl) {
			noticeEl = document.createElement('p');
			noticeEl.className = 'tb-comment-notice';
			noticeEl.setAttribute('role', 'status');
			form.insertBefore(noticeEl, form.firstChild);
		}
		noticeEl.classList.remove('is-error');
		noticeEl.setAttribute('role', 'status');
		noticeEl.textContent = t('submitting', '正在提交…');
		if (submitBtn) {
			submitBtn.disabled = true;
		}

		var showError = function () {
			noticeEl.classList.add('is-error');
			noticeEl.setAttribute('role', 'alert');
			noticeEl.textContent = t(
				'commentError',
				'提交失败，评论可能已经保存。请刷新页面确认后再重试，以免重复提交；你填写的内容已保留。'
			);
			if (submitBtn) {
				submitBtn.disabled = false;
			}
			// Form fields are left untouched so the input survives.
		};

		window
			.fetch(form.action, {
				method: 'POST',
				body: new FormData(form),
				credentials: 'same-origin',
			})
			.then(function (res) {
				return res.text().then(function (html) {
					return { html: html, url: res.url || '' };
				});
			})
			.then(function (result) {
				var doc = new DOMParser().parseFromString(result.html, 'text/html');
				var fresh = doc.getElementById('comments');
				if (!fresh || !section) {
					showError();
					return;
				}
				section.replaceWith(fresh);
				var target = document.getElementById('comments');
				if (!target) {
					return;
				}
				// Re-bind emoji panel etc. inside the fresh section.
				initCommentExtras(target);
				// Move focus to the new comment when WordPress redirected
				// to its anchor, otherwise to the comments heading.
				var focusEl = null;
				var hash = '';
				try {
					hash = new URL(result.url, window.location.href).hash;
				} catch (err) {}
				if (hash && hash.length > 1) {
					var anchored = document.getElementById(hash.slice(1));
					if (anchored && target.contains(anchored)) {
						focusEl = anchored;
					}
				}
				if (!focusEl) {
					focusEl = target.querySelector('.tb-section-title') || target;
				}
				focusEl.setAttribute('tabindex', '-1');
				target.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' });
				focusEl.focus({ preventScroll: true });
			})
			.catch(function () {
				showError();
			});
	});

	/* ---------------- View beacon (Ajax, once, silent) ---------------- */
	onReady(function () {
		var viewEl = document.querySelector('[data-tb-view]');
		if (!viewEl || viewEl.dataset.tbViewSent === '1') {
			return;
		}
		if (!window.tobpressData || !window.tobpressData.ajaxUrl || !window.fetch) {
			return;
		}
		viewEl.dataset.tbViewSent = '1';
		var body = new URLSearchParams();
		body.set('action', 'tobpress_view');
		body.set('post_id', viewEl.getAttribute('data-tb-view'));
		if (window.tobpressData.nonce) {
			body.set('_ajax_nonce', window.tobpressData.nonce);
		}
		fetch(window.tobpressData.ajaxUrl, {
			method: 'POST',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body: body.toString(),
			credentials: 'same-origin',
			keepalive: true
		}).catch(function () {});
	});

	/* ---------------- Like button ---------------- */
	document.addEventListener('click', function (e) {
		var btn = e.target.closest('[data-like]');
		if (!btn || !window.tobpressData) {
			return;
		}
		if (btn.classList.contains('is-liked') || btn.dataset.tbPending) {
			return;
		}
		btn.dataset.tbPending = '1';
		var body = new URLSearchParams();
		body.set('action', 'tobpress_like');
		body.set('post_id', btn.getAttribute('data-like'));
		body.set('_ajax_nonce', window.tobpressData.nonce);
		fetch(window.tobpressData.ajaxUrl, {
			method: 'POST',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body: body.toString(),
			credentials: 'same-origin'
		})
			.then(function (res) {
				return res.json();
			})
			.then(function (data) {
				delete btn.dataset.tbPending;
				if (!data || !data.success) {
					return;
				}
				btn.classList.add('is-liked');
				btn.setAttribute('aria-pressed', 'true');
				var svg = btn.querySelector('svg');
				if (svg) {
					svg.setAttribute('fill', 'currentColor');
				}
				var count = btn.querySelector('.tb-like-count');
				if (count && data.data && data.data.formatted) {
					count.textContent = data.data.formatted;
				}
			})
			.catch(function () {
				delete btn.dataset.tbPending;
			});
	});

	/* ---------------- Search shortcut (Ctrl/Cmd + K) ---------------- */
	document.addEventListener('keydown', function (e) {
		if ((e.ctrlKey || e.metaKey) && (e.key === 'k' || e.key === 'K')) {
			var tgl = document.querySelector('.tb-search-toggle');
			if (tgl) {
				e.preventDefault();
				tgl.click();
			}
		}
	});

	/* ---------------- Code block copy buttons ---------------- */
	document.querySelectorAll('.tb-content pre').forEach(function (pre) {
		if (pre.querySelector('.tb-copy-btn')) {
			return;
		}
		var btn = document.createElement('button');
		btn.type = 'button';
		btn.className = 'tb-copy-btn';
		btn.textContent = t('copy', '复制');
		btn.addEventListener('click', function () {
			var code = pre.querySelector('code') || pre;
			copyText(code.innerText, function () {
				btn.textContent = t('copied', '已复制');
				btn.classList.add('is-done');
				setTimeout(function () {
					btn.textContent = t('copy', '复制');
					btn.classList.remove('is-done');
				}, 2000);
			});
		});
		pre.appendChild(btn);
	});

	/* ---------------- Share row ---------------- */
	document.querySelectorAll('[data-share-copy]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var url = btn.getAttribute('data-share-copy');
			copyText(url, function () {
				var old = btn.textContent;
				btn.textContent = t('copied', '已复制');
				setTimeout(function () {
					btn.textContent = old;
				}, 2000);
			});
		});
	});
	// WeChat: no third-party QR service. Copy the link and prompt the
	// user to paste it into WeChat. The .tb-share-qr class is kept so
	// existing styles continue to apply to the hint popover.
	document.querySelectorAll('[data-share-wx]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var wrap = btn.closest('.tb-share-wx');
			var pop = wrap ? wrap.querySelector('.tb-share-qr') : null;
			if (!pop) {
				return;
			}
			var show = pop.hasAttribute('hidden');
			if (!show) {
				pop.setAttribute('hidden', '');
				btn.setAttribute('aria-expanded', 'false');
				return;
			}
			var hint = pop.querySelector('.tb-share-wx-hint') || pop;
			copyText(btn.getAttribute('data-share-wx'), function (ok) {
				hint.textContent = ok
					? t('wxCopied', '链接已复制，打开微信粘贴即可分享。')
					: t('wxCopyFail', '复制失败，请手动复制浏览器地址栏链接到微信分享。');
				pop.removeAttribute('hidden');
				btn.setAttribute('aria-expanded', 'true');
			});
		});
	});

	/* ---------------- Reward dialog ---------------- */
	var rewardDlg = document.getElementById('tb-reward');
	if (rewardDlg && typeof rewardDlg.showModal === 'function') {
		document.querySelectorAll('[data-reward-open]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				rewardDlg.showModal();
			});
		});
		var rewardClose = rewardDlg.querySelector('[data-reward-close]');
		if (rewardClose) {
			rewardClose.addEventListener('click', function () {
				rewardDlg.close();
			});
		}
		rewardDlg.addEventListener('click', function (e) {
			if (e.target === rewardDlg) {
				rewardDlg.close();
			}
		});
	}

	/* ---------------- Comment likes ---------------- */
	document.addEventListener('click', function (e) {
		var btn = e.target.closest('.tb-clike-btn');
		if (!btn || btn.classList.contains('is-liked')) {
			return;
		}
		if (!window.tobpressData || !window.tobpressData.ajaxUrl) {
			return;
		}
		btn.classList.add('is-liked');
		btn.setAttribute('aria-pressed', 'true');
		var svg = btn.querySelector('svg');
		if (svg) {
			svg.setAttribute('fill', 'currentColor');
		}
		var rollback = function () {
			// Failed request: undo the optimistic state so the
			// button is not stuck liked and can be retried.
			btn.classList.remove('is-liked');
			btn.setAttribute('aria-pressed', 'false');
			if (svg) {
				svg.setAttribute('fill', 'none');
			}
		};
		var body = new URLSearchParams();
		body.set('action', 'tobpress_comment_like');
		body.set('comment_id', btn.getAttribute('data-comment-id'));
		body.set('_ajax_nonce', window.tobpressData.nonce);
		fetch(window.tobpressData.ajaxUrl, {
			method: 'POST',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body: body.toString(),
			credentials: 'same-origin'
		})
			.then(function (res) {
				return res.json();
			})
			.then(function (data) {
				if (data && data.success && data.data) {
					var count = btn.querySelector('.tb-clike-count');
					if (count) {
						count.textContent = data.data.count;
					}
				} else {
					rollback();
				}
			})
			.catch(rollback);
	});

	/* ---------------- Image fade-in (blur-up style) ---------------- */
	document.querySelectorAll('.tb-card-thumb img, .tb-featured img').forEach(function (img) {
		var mark = function () {
			img.classList.add('is-loaded');
		};
		if (img.complete && img.naturalWidth > 0) {
			mark();
		} else if (img.complete) {
			// Already finished and failed (broken src): reveal
			// anyway instead of staying transparent forever.
			mark();
		} else {
			img.addEventListener('load', mark);
			img.addEventListener('error', mark);
		}
	});
})();
