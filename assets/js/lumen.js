/* ==========================================================================
   Lumen v1.0.12 - Clean, Warm & Minimalist Vanilla JS Engine
   Theme Toggle / Fixed Header / Reading Progress / Mobile Drawer
   Search Auto-Collapse / Pinned Code Toolbar + Copy / Table Wrap
   Floating & Compact TOC / Back to Top / Optional Music / Pjax & Ajax
   ========================================================================== */
(function () {
  "use strict";

  var CFG = window.LUMEN_CONFIG || {};
  var STORAGE_KEY = "lumen-theme";
  var root = document.documentElement;
  var darkQuery = window.matchMedia ? window.matchMedia("(prefers-color-scheme: dark)") : null;
  var scrollRafHandlers = [];
  var scrollTicking = false;
  var tocCleanup = null;
  var headerResizeObserver = null;

  function onScroll(fn) {
    scrollRafHandlers.push(fn);
  }

  function runScrollHandlers() {
    scrollTicking = false;
    for (var i = 0; i < scrollRafHandlers.length; i++) {
      if (typeof scrollRafHandlers[i] === "function") {
        scrollRafHandlers[i]();
      }
    }
  }

  window.addEventListener(
    "scroll",
    function () {
      if (!scrollTicking) {
        window.requestAnimationFrame(runScrollHandlers);
        scrollTicking = true;
      }
    },
    { passive: true }
  );

  function getDefaultTheme() {
    if (CFG.defaultTheme === "dark" || CFG.defaultTheme === "light") {
      return CFG.defaultTheme;
    }
    return darkQuery && darkQuery.matches ? "dark" : "light";
  }

  function getEffectiveTheme() {
    var current = root.getAttribute("data-theme");
    return current === "dark" || current === "light" ? current : getDefaultTheme();
  }

  var openMobileNavFn = null;

  function isMobileView() {
    return window.innerWidth <= 767;
  }

  function isEditableTarget(el) {
    if (!el || !el.tagName) return false;
    var tag = el.tagName.toUpperCase();
    return tag === "INPUT" || tag === "TEXTAREA" || tag === "SELECT" || !!el.isContentEditable;
  }

  var tocLockByHeadingFn = null;
  var tocClearLockFn = null;

  function isHeadFixed() {
    return !!(document.body && document.body.classList.contains("head-fixed"));
  }

  function getFixedHeaderHeight() {
    if (!isHeadFixed()) return 0;
    var header = document.getElementById("header");
    return header ? Math.ceil(header.getBoundingClientRect().height) : 0;
  }

  function getScrollBehavior() {
    var reduce = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    return reduce ? "auto" : "smooth";
  }

  function getCurrentScrollY() {
    if (window.pageYOffset !== undefined) return window.pageYOffset;
    if (window.scrollY !== undefined) return window.scrollY;
    return root.scrollTop || 0;
  }

  function getScrollTargetTop(el, extraGap) {
    var gap = typeof extraGap === "number" ? extraGap : 18;
    var headerH = getFixedHeaderHeight();
    var rect = el.getBoundingClientRect();
    var rawTop = getCurrentScrollY() + rect.top - headerH - gap;
    var maxY = Math.max(0, document.documentElement.scrollHeight - window.innerHeight);
    return Math.min(maxY, Math.max(0, Math.round(rawTop)));
  }

  function scrollToElement(el, extraGap) {
    if (!el) return 0;
    var targetY = getScrollTargetTop(el, extraGap);
    var behavior = getScrollBehavior();
    if (typeof window.scrollTo === "function") {
      try {
        window.scrollTo({ top: targetY, behavior: behavior });
      } catch (err) {
        window.scrollTo(0, targetY);
      }
    }
    return targetY;
  }

  /* 1. Theme Toggle (with older Safari matchMedia fallback) */
  function initThemeToggle() {
    var btn = document.getElementById("theme-toggle");
    var activeThemeSeq = 0;
    if (!btn) return;

    var ICON_SUN =
      '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
      '<circle cx="12" cy="12" r="4"></circle>' +
      '<path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"></path>' +
      "</svg>";

    var ICON_MOON =
      '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
      '<path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"></path>' +
      "</svg>";

    function syncThemeColor(isDark) {
      var meta = document.getElementById("lumen-theme-color");
      if (meta) {
        meta.setAttribute("content", isDark ? "#0f131a" : "#fafafa");
      }
    }

    function syncButton() {
      var isDark = getEffectiveTheme() === "dark";
      btn.innerHTML = isDark ? ICON_SUN : ICON_MOON;
      var label = isDark ? "切换到浅色模式" : "切换到暗黑模式";
      btn.setAttribute("aria-label", label);
      btn.title = label;
      syncThemeColor(isDark);
    }

    function applyTheme(next) {
      root.setAttribute("data-theme", next);
      try {
        if (next === getDefaultTheme()) {
          localStorage.removeItem(STORAGE_KEY);
        } else {
          localStorage.setItem(STORAGE_KEY, next);
        }
      } catch (e) {}
      syncButton();
    }

    btn.addEventListener("click", function () {
      var next = getEffectiveTheme() === "dark" ? "light" : "dark";
      var reduceMotion = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
      if (typeof document.startViewTransition !== "function" || reduceMotion || typeof root.animate !== "function") {
        applyTheme(next);
        return;
      }

      var rect = btn.getBoundingClientRect();
      var x = rect.left + rect.width / 2;
      var y = rect.top + rect.height / 2;
      var dx = Math.max(x, window.innerWidth - x);
      var dy = Math.max(y, window.innerHeight - y);
      var endRadius = Math.sqrt(dx * dx + dy * dy) + 2;

      var mySeq = ++activeThemeSeq;
      root.classList.add("is-theme-switching");
      var transition;
      try {
        transition = document.startViewTransition(function () {
          applyTheme(next);
        });
      } catch (err) {
        root.classList.remove("is-theme-switching");
        applyTheme(next);
        return;
      }

      if (transition && transition.ready && typeof transition.ready.then === "function") {
        transition.ready.then(function () {
          try {
            root.animate(
              {
                clipPath: [
                  "circle(0px at " + x + "px " + y + "px)",
                  "circle(" + endRadius + "px at " + x + "px " + y + "px)"
                ]
              },
              {
                duration: 680,
                easing: "cubic-bezier(0.4, 0, 0.2, 1)",
                fill: "forwards",
                pseudoElement: "::view-transition-new(root)"
              }
            );
          } catch (animErr) {}
        }).catch(function () {});
      }

      function clearSwitching() {
        if (mySeq === activeThemeSeq) {
          root.classList.remove("is-theme-switching");
        }
      }
      if (transition && transition.finished && typeof transition.finished.then === "function") {
        transition.finished.then(clearSwitching).catch(clearSwitching);
      } else {
        setTimeout(clearSwitching, 760);
      }
    });

    function onSystemThemeChange() {
      var saved = null;
      try {
        saved = localStorage.getItem(STORAGE_KEY);
      } catch (e) {}
      if (!saved && (!CFG.defaultTheme || CFG.defaultTheme === "auto")) {
        root.setAttribute("data-theme", darkQuery && darkQuery.matches ? "dark" : "light");
      }
      syncButton();
    }

    if (darkQuery) {
      if (darkQuery.addEventListener) {
        darkQuery.addEventListener("change", onSystemThemeChange);
      } else if (darkQuery.addListener) {
        darkQuery.addListener(onSystemThemeChange);
      }
    }

    syncButton();
  }

  /* 2. Fixed Header Dynamic Height & Scroll Shadow */
  function initHeader() {
    var header = document.getElementById("header");
    if (!header) return;

    var lastHeight = 0;
    function updateHeaderOffset() {
      if (header.classList.contains("on")) return;
      var h = Math.ceil(header.getBoundingClientRect().height);
      if (h > 0 && h !== lastHeight) {
        lastHeight = h;
        root.style.setProperty("--header-offset", h + "px");
      }
    }

    function syncScrollState() {
      header.classList.toggle("is-scrolled", window.scrollY > 12);
    }

    onScroll(syncScrollState);
    window.addEventListener("resize", updateHeaderOffset);
    window.addEventListener("load", updateHeaderOffset);

    if (window.ResizeObserver) {
      headerResizeObserver = new ResizeObserver(updateHeaderOffset);
      headerResizeObserver.observe(header);
    }

    if (!isHeadFixed()) {
      root.style.scrollPaddingTop = "18px";
    } else {
      root.style.scrollPaddingTop = "";
    }

    syncScrollState();
    updateHeaderOffset();
  }

  /* 3. Reading Progress Bar */
  function initReadingProgress() {
    var barWrap = document.getElementById("reading-progress");
    if (!barWrap) return;
    var bar = barWrap.querySelector("span");
    if (!bar) return;

    function updateProgress() {
      var doc = document.documentElement;
      var scrollable = doc.scrollHeight - window.innerHeight;
      if (scrollable <= 120) {
        bar.style.width = "0%";
        return;
      }
      var pct = Math.min(100, Math.max(0, (window.scrollY / scrollable) * 100));
      bar.style.width = pct.toFixed(2) + "%";
    }

    onScroll(updateProgress);
    window.addEventListener("resize", updateProgress);
    updateProgress();
  }

  /* 4. Mobile Drawer Enhancements */
  function initMobileNav() {
    var header = document.getElementById("header");
    var nav = document.getElementById("nav");
    var toggleBtn = document.getElementById("nav-switch");
    if (!header || !toggleBtn) return;

    var backdrop = document.createElement("div");
    backdrop.className = "nav-backdrop";
    document.body.appendChild(backdrop);

    function syncNavState() {
      var isOpen = header.classList.contains("on") && isMobileView();
      backdrop.classList.toggle("is-visible", isOpen);
      document.body.classList.toggle("nav-open", isOpen);
      toggleBtn.setAttribute("aria-expanded", isOpen ? "true" : "false");
    }

    function closeNav() {
      header.classList.remove("on");
      syncNavState();
    }

    toggleBtn.addEventListener("click", function () {
      header.classList.toggle("on");
      syncNavState();
    });

    backdrop.addEventListener("click", closeNav);

    if (nav) {
      nav.addEventListener("click", function (e) {
        var target = e.target;
        var link = target && target.closest ? target.closest("a[href]") : null;
        if (link && isMobileView()) {
          closeNav();
        }
      });
    }

    document.addEventListener("keydown", function (e) {
      if ((e.key === "Escape" || e.keyCode === 27) && header.classList.contains("on")) {
        closeNav();
      }
    });

    window.addEventListener("resize", function () {
      if (!isMobileView() && header.classList.contains("on")) {
        closeNav();
      } else {
        syncNavState();
      }
    });

    openMobileNavFn = function () {
      if (!header.classList.contains("on")) {
        header.classList.add("on");
        syncNavState();
      }
    };

    syncNavState();
  }

  /* 5. Desktop Search Expand & Empty Auto-Collapse */
  function initSearch() {
    var siteSearch = document.getElementById("site-search");
    var searchForm = document.getElementById("search");
    var searchInput = document.getElementById("s");
    if (!siteSearch || !searchForm || !searchInput) return;

    var searchBtn = searchForm.querySelector('button[type="submit"], button');

    function isEmpty() {
      return (searchInput.value || "").replace(/^\s+|\s+$/g, "") === "";
    }

    function openSearch() {
      siteSearch.classList.add("is-open");
      if (searchBtn) searchBtn.setAttribute("aria-expanded", "true");
      setTimeout(function () {
        try {
          searchInput.focus();
        } catch (e) {}
      }, 60);
    }

    function closeSearch() {
      siteSearch.classList.remove("is-open");
      if (searchBtn) searchBtn.setAttribute("aria-expanded", "false");
      try {
        searchInput.blur();
      } catch (e) {}
    }

    if (!isEmpty()) {
      siteSearch.classList.add("is-open");
      if (searchBtn) searchBtn.setAttribute("aria-expanded", "true");
    }

    if (searchBtn) {
      searchBtn.addEventListener("click", function (e) {
        if (isMobileView()) {
          if (isEmpty()) {
            e.preventDefault();
            try {
              searchInput.focus();
            } catch (err) {}
          }
          return;
        }
        if (!siteSearch.classList.contains("is-open")) {
          e.preventDefault();
          openSearch();
          return;
        }
        if (isEmpty()) {
          e.preventDefault();
          closeSearch();
        }
      });
    }

    searchForm.addEventListener("submit", function (e) {
      if (isEmpty()) {
        e.preventDefault();
        if (isMobileView()) {
          try {
            searchInput.focus();
          } catch (err) {}
        } else if (!siteSearch.classList.contains("is-open")) {
          openSearch();
        } else {
          closeSearch();
        }
      }
    });

    document.addEventListener("click", function (e) {
      if (isMobileView() || !siteSearch.classList.contains("is-open")) return;
      if (siteSearch.contains(e.target)) return;
      if (isEmpty()) closeSearch();
    });

    document.addEventListener("keydown", function (e) {
      var key = e.key || "";
      var lower = key.toLowerCase ? key.toLowerCase() : "";
      var isCmdK = (e.ctrlKey || e.metaKey) && !e.altKey && !e.shiftKey && lower === "k";
      var isSlash = !e.ctrlKey && !e.metaKey && !e.altKey && key === "/" && !isEditableTarget(e.target);
      if (isCmdK || isSlash) {
        var lb = document.getElementById("lumen-lightbox");
        if (lb && lb.classList.contains("is-open")) return;
        e.preventDefault();
        if (isMobileView()) {
          if (openMobileNavFn) openMobileNavFn();
          setTimeout(function () {
            try {
              searchInput.focus();
              if (searchInput.select) searchInput.select();
            } catch (err) {}
          }, 60);
        } else {
          openSearch();
          setTimeout(function () {
            try {
              if (searchInput.select) searchInput.select();
            } catch (err) {}
          }, 65);
        }
        return;
      }
      if (isMobileView() || !siteSearch.classList.contains("is-open")) return;
      if (key === "Escape" || e.keyCode === 27) {
        if (isEmpty()) {
          closeSearch();
        } else {
          try {
            searchInput.blur();
          } catch (err) {}
        }
      }
    });
  }

  /* 6. Code Block Wrapper + Pinned Language Badge & Copy Button */
  function copyText(text) {
    if (navigator.clipboard && navigator.clipboard.writeText && window.isSecureContext) {
      return navigator.clipboard.writeText(text);
    }
    return new Promise(function (resolve, reject) {
      try {
        var ta = document.createElement("textarea");
        ta.value = text;
        ta.setAttribute("readonly", "");
        ta.style.position = "fixed";
        ta.style.left = "-9999px";
        document.body.appendChild(ta);
        ta.select();
        var ok = document.execCommand("copy");
        document.body.removeChild(ta);
        if (ok) {
          resolve();
        } else {
          reject(new Error("execCommand failed"));
        }
      } catch (err) {
        reject(err);
      }
    });
  }

  function enhanceCodeBlocks() {
    var wantCopy = CFG.codeCopy !== false;
    var wantFold = CFG.codeFold !== false;
    if (!wantCopy && !wantFold) return;

    document.querySelectorAll(".post-content pre").forEach(function (pre) {
      var wrapper = pre.parentElement && pre.parentElement.classList.contains("code-block")
        ? pre.parentElement
        : null;
      var code = pre.querySelector("code");

      if (!wrapper) {
        wrapper = document.createElement("div");
        wrapper.className = "code-block" + (wantCopy ? "" : " no-toolbar");

        if (pre.parentNode) {
          pre.parentNode.insertBefore(wrapper, pre);
          wrapper.appendChild(pre);
        }

        if (wantCopy) {
          var lang = "";
          var cls = ((code && code.className) || pre.className || "").split(/\s+/);
          for (var i = 0; i < cls.length; i++) {
            var m = cls[i].match(/^(?:language-|lang-)([a-z0-9_+#-]+)$/i);
            if (m) {
              lang = m[1];
              break;
            }
          }

          var bar = document.createElement("div");
          bar.className = "code-toolbar";

          var langWrap = document.createElement("span");
          langWrap.className = "code-lang-wrap";

          var dot = document.createElement("span");
          dot.className = "code-lang-dot";
          dot.setAttribute("aria-hidden", "true");

          var langEl = document.createElement("span");
          langEl.className = "code-lang";
          langEl.textContent = lang;

          langWrap.appendChild(dot);
          langWrap.appendChild(langEl);

          var btn = document.createElement("button");
          btn.className = "code-copy-btn";
          btn.type = "button";
          btn.textContent = "复制";
          var copyTimer = null;
          btn.addEventListener("click", function () {
            var target = code || pre;
            var raw = target.textContent || target.innerText || "";
            if (copyTimer) clearTimeout(copyTimer);
            copyText(raw).then(
              function () {
                btn.classList.remove("is-failed");
                btn.classList.add("is-copied");
                btn.textContent = "✓ 已复制";
                copyTimer = setTimeout(function () {
                  btn.classList.remove("is-copied");
                  btn.textContent = "复制";
                }, 1600);
              },
              function () {
                btn.classList.remove("is-copied");
                btn.classList.add("is-failed");
                btn.textContent = "复制失败";
                copyTimer = setTimeout(function () {
                  btn.classList.remove("is-failed");
                  btn.textContent = "复制";
                }, 1600);
              }
            );
          });

          bar.appendChild(langWrap);
          bar.appendChild(btn);
          wrapper.insertBefore(bar, pre);
        }
      }

      if (wantFold && !wrapper.getAttribute("data-fold-checked")) {
        var rawText = ((code || pre).textContent || "").replace(/\r?\n$/, "");
        var lineCount = rawText ? rawText.split(/\r?\n/).length : 0;
        if (pre.scrollHeight > 480 && lineCount >= 22) {
          wrapper.setAttribute("data-fold-checked", "1");
          wrapper.classList.add("is-folded");
          var foldBtn = document.createElement("button");
          foldBtn.type = "button";
          foldBtn.className = "code-fold-btn";
          foldBtn.setAttribute("aria-expanded", "false");
          foldBtn.textContent = "展开全部（" + lineCount + " 行）";
          foldBtn.addEventListener("click", function () {
            var isFolded = wrapper.classList.toggle("is-folded");
            foldBtn.setAttribute("aria-expanded", isFolded ? "false" : "true");
            foldBtn.textContent = isFolded ? "展开全部（" + lineCount + " 行）" : "收起代码";
            if (isFolded) {
              var hOff = getFixedHeaderHeight() + 18;
              var rect = wrapper.getBoundingClientRect();
              if (rect.top < hOff) {
                if (tocClearLockFn) tocClearLockFn();
                scrollToElement(wrapper, 18);
              }
            }
            runScrollHandlers();
          });
          wrapper.appendChild(foldBtn);
        } else if (pre.scrollHeight > 0) {
          wrapper.setAttribute("data-fold-checked", "1");
        }
      }
    });
  }

  /* 7. Table Scroll Wrappers & Overflow Edge Hints (Idempotent) */
  var tableResizeBound = false;

  function updateTableHints() {
    document.querySelectorAll(".post-content .table-shell").forEach(function (shell) {
      var wrap = shell.querySelector(".table-wrap");
      if (!wrap) return;
      var maxScroll = wrap.scrollWidth - wrap.clientWidth;
      shell.classList.toggle("is-scroll-left", maxScroll > 2 && wrap.scrollLeft > 2);
      shell.classList.toggle("is-scroll-right", maxScroll > 2 && (maxScroll - wrap.scrollLeft) > 2);
    });
  }

  function enhanceTables() {
    document.querySelectorAll(".post-content table").forEach(function (table) {
      var wrap = table.parentElement && table.parentElement.classList.contains("table-wrap")
        ? table.parentElement
        : null;
      if (!wrap) {
        wrap = document.createElement("div");
        wrap.className = "table-wrap";
        if (table.parentNode) {
          table.parentNode.insertBefore(wrap, table);
          wrap.appendChild(table);
        }
      }
      var shell = wrap.parentElement && wrap.parentElement.classList.contains("table-shell")
        ? wrap.parentElement
        : null;
      if (!shell) {
        shell = document.createElement("div");
        shell.className = "table-shell";
        if (wrap.parentNode) {
          wrap.parentNode.insertBefore(shell, wrap);
          shell.appendChild(wrap);
        }
      }
      if (!wrap.getAttribute("data-scroll-hint-bound")) {
        wrap.setAttribute("data-scroll-hint-bound", "1");
        wrap.addEventListener("scroll", updateTableHints, { passive: true });
      }
    });
    if (!tableResizeBound) {
      tableResizeBound = true;
      window.addEventListener("resize", updateTableHints);
      window.addEventListener("load", updateTableHints);
    }
    updateTableHints();
  }

  /* 8. Friend Link Favicon Fallback */
  function enhanceLinkIcons() {
    document.querySelectorAll(".post-content .links img[data-link-icon]").forEach(function (img) {
      if (img.getAttribute("data-bound")) return;
      img.setAttribute("data-bound", "1");
      img.addEventListener("error", function () {
        var fallback = document.createElement("i");
        fallback.className = "link-fallback-icon";
        fallback.textContent = "✦";
        if (img.parentNode) img.parentNode.replaceChild(fallback, img);
      });
    });
  }

  /* 8.1 Mild Markdown Callouts (> [!NOTE] / [!INFO] / [!TIP] / [!WARNING]) */
  function enhanceCallouts() {
    var META = {
      note: {
        label: "说明",
        icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>'
      },
      info: {
        label: "信息",
        icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>'
      },
      tip: {
        label: "提示",
        icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18h6M10 22h4M12 2a7 7 0 0 0-4 12.7c.6.5 1 1.2 1 2V17h6v-.3c0-.8.4-1.5 1-2A7 7 0 0 0 12 2Z"/></svg>'
      },
      warning: {
        label: "注意",
        icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>'
      }
    };

    var markerHead = /^(?:[\s\u00a0\u200b\ufeff]|&nbsp;|&#160;)*(?:\[|&#91;|&#x5b;)!(NOTE|TIP|INFO|WARNING)(?:\]|&#93;|&#x5d;)(?:(?:[ \t\u00a0]|&nbsp;|&#160;)*[:：](?:[ \t\u00a0]|&nbsp;|&#160;)*(?:<br\s*\/?>|\r?\n)?[ \t\u00a0]*|(?:[ \t\u00a0]|&nbsp;|&#160;)*(?:<br\s*\/?>|\r?\n)[ \t\u00a0]*|(?:[ \t\u00a0]|&nbsp;|&#160;)+|$)/i;
    var markerSplit = /(?:<br\s*\/?>|\r?\n)[ \t\u00a0]*(?=(?:[\s\u00a0\u200b\ufeff]|&nbsp;|&#160;)*(?:\[|&#91;|&#x5b;)!(?:NOTE|TIP|INFO|WARNING)(?:\]|&#93;|&#x5d;)(?:(?:[ \t\u00a0]|&nbsp;|&#160;)*[:：]|(?:[ \t\u00a0]|&nbsp;|&#160;)*(?:<br\s*\/?>|\r?\n)|(?:[ \t\u00a0]|&nbsp;|&#160;)+|$))/i;

    function isBlankHtml(html) {
      return (html || "").replace(/<br\s*\/?>|&nbsp;|&#160;|[\s\u00a0\u200b\ufeff]/gi, "") === "";
    }

    function trimEdgeBr(html) {
      return (html || "")
        .replace(/^(?:[\s\u00a0\u200b\ufeff]|&nbsp;|&#160;|<br\s*\/?>)+/i, "")
        .replace(/(?:[\s\u00a0\u200b\ufeff]|&nbsp;|&#160;|<br\s*\/?>)+$/i, "");
    }

    function splitParagraphByMarkers(pEl) {
      var html = pEl.innerHTML;
      var saved = [];
      var masked = html.replace(/<(code|pre)\b[^>]*>[\s\S]*?<\/\1>/gi, function (seg) {
        var token = "@@LC" + saved.length + "@@";
        saved.push(seg);
        return token;
      });
      var pieces = masked.split(markerSplit);
      if (pieces.length <= 1) return [pEl];

      var out = [];
      for (var i = 0; i < pieces.length; i++) {
        var restored = pieces[i].replace(/@@LC(\d+)@@/g, function (_, idx) {
          return saved[parseInt(idx, 10)] || "";
        });
        restored = trimEdgeBr(restored);
        if (isBlankHtml(restored)) continue;
        var p = document.createElement("p");
        p.innerHTML = restored;
        out.push(p);
      }
      return out.length ? out : [pEl];
    }

    function applyCallout(bq, kind) {
      var info = META[kind];
      if (!info) return;
      var firstEl = bq.firstElementChild;
      if (firstEl && firstEl.tagName === "P") {
        var m = firstEl.innerHTML.match(markerHead);
        if (m) {
          var rest = trimEdgeBr(firstEl.innerHTML.slice(m[0].length));
          if (isBlankHtml(rest)) {
            bq.removeChild(firstEl);
          } else {
            firstEl.innerHTML = rest;
          }
        }
      }
      var title = document.createElement("div");
      title.className = "callout-title";
      title.innerHTML = info.icon + "<span>" + info.label + "</span>";
      bq.classList.add("is-callout", "is-" + kind);
      bq.insertBefore(title, bq.firstChild);
    }

    var blocks = Array.prototype.slice.call(document.querySelectorAll(".post-content blockquote"));
    blocks.forEach(function (bq) {
      if (bq.classList.contains("is-callout")) return;

      /* Wrap rare blockquotes with raw inline/text children (no <p>) */
      if (!bq.querySelector("p, ul, ol, pre, table, blockquote, div") && bq.childNodes.length) {
        if (markerHead.test(bq.innerHTML)) {
          var wrapP = document.createElement("p");
          wrapP.innerHTML = bq.innerHTML;
          bq.innerHTML = "";
          bq.appendChild(wrapP);
        }
      }

      /* Expand direct children (split merged callouts inside a single <p>) */
      var kids = Array.prototype.slice.call(bq.children);
      var expanded = [];
      var hasAnyMarker = false;
      for (var i = 0; i < kids.length; i++) {
        var el = kids[i];
        if (el.tagName === "P") {
          var parts = splitParagraphByMarkers(el);
          for (var j = 0; j < parts.length; j++) {
            if (markerHead.test(parts[j].innerHTML)) hasAnyMarker = true;
            expanded.push(parts[j]);
          }
        } else {
          expanded.push(el);
        }
      }
      if (!hasAnyMarker) return;

      /* Group elements so consecutive > [!...] blocks become separate callout cards */
      var groups = [];
      var current = null;
      for (var k = 0; k < expanded.length; k++) {
        var node = expanded[k];
        var m = node.tagName === "P" ? node.innerHTML.match(markerHead) : null;
        if (m) {
          current = { kind: m[1].toLowerCase(), nodes: [node] };
          groups.push(current);
        } else {
          if (!current) {
            current = { kind: null, nodes: [] };
            groups.push(current);
          }
          current.nodes.push(node);
        }
      }

      if (groups.length === 1 && groups[0].kind) {
        while (bq.firstChild) bq.removeChild(bq.firstChild);
        for (var a = 0; a < groups[0].nodes.length; a++) {
          bq.appendChild(groups[0].nodes[a]);
        }
        applyCallout(bq, groups[0].kind);
        return;
      }

      var parent = bq.parentNode;
      if (!parent) return;
      var frag = document.createDocumentFragment();
      for (var g = 0; g < groups.length; g++) {
        var grp = groups[g];
        var newBq = document.createElement("blockquote");
        for (var r = 0; r < grp.nodes.length; r++) {
          newBq.appendChild(grp.nodes[r]);
        }
        if (grp.kind) {
          applyCallout(newBq, grp.kind);
        }
        frag.appendChild(newBq);
      }
      parent.replaceChild(frag, bq);
    });
  }

  /* Helper: ensure heading has a unique non-empty anchor ID */
  function ensureHeadingId(heading, index) {
    if (heading.id) return heading.id;
    var base = "toc-" + (index + 1);
    var candidate = base;
    var suffix = 2;
    while (document.getElementById(candidate)) {
      candidate = base + "-" + suffix;
      suffix++;
    }
    heading.id = candidate;
    return candidate;
  }

  /* Helper: read clean heading text excluding injected .heading-anchor */
  function getCleanHeadingText(heading) {
    var parts = [];
    for (var i = 0; i < heading.childNodes.length; i++) {
      var node = heading.childNodes[i];
      if (node.nodeType === 1 && node.classList && node.classList.contains("heading-anchor")) {
        continue;
      }
      parts.push(node.textContent || "");
    }
    return parts.join("").trim();
  }

  /* 8.2 Hover # Anchor Copy on Single Post Headings */
  function enhanceHeadingAnchors() {
    var main = document.getElementById("main");
    var posts = main ? main.querySelectorAll(".post") : [];
    if (posts.length !== 1 || (main && main.querySelector(".post .more"))) return;

    var content = main.querySelector(".post-content");
    if (!content) return;

    content.querySelectorAll("h2, h3").forEach(function (heading, index) {
      if (heading.querySelector(".heading-anchor")) return;
      var id = ensureHeadingId(heading, index);
      var anchor = document.createElement("a");
      anchor.className = "heading-anchor";
      anchor.href = "#" + id;
      anchor.textContent = "#";
      anchor.setAttribute("aria-label", "复制小节链接");
      anchor.title = "复制小节链接";
      var timer = null;
      anchor.addEventListener("click", function (e) {
        e.preventDefault();
        var fullUrl = window.location.href.split("#")[0] + "#" + id;
        if (history.replaceState) {
          history.replaceState(null, "", "#" + id);
        }
        if (tocLockByHeadingFn) tocLockByHeadingFn(heading);
        scrollToElement(heading, 18);
        if (timer) clearTimeout(timer);
        copyText(fullUrl).then(
          function () {
            anchor.classList.add("is-copied");
            anchor.textContent = "✓";
            timer = setTimeout(function () {
              anchor.classList.remove("is-copied");
              anchor.textContent = "#";
            }, 1400);
          },
          function () {}
        );
      });
      heading.appendChild(anchor);
    });
  }

  /* 8.3 Lightweight Native Image Lightbox */
  var lightboxState = null;

  function isImageHref(href) {
    if (!href) return false;
    return /\.(?:png|jpe?g|gif|webp|avif|svg|bmp)(?:[?#].*)?$/i.test(href);
  }

  function ensureLightbox() {
    if (lightboxState) return lightboxState;
    var overlay = document.createElement("div");
    overlay.id = "lumen-lightbox";
    overlay.className = "lumen-lightbox";
    overlay.setAttribute("role", "dialog");
    overlay.setAttribute("aria-modal", "true");
    overlay.setAttribute("aria-label", "图片预览");

    var closeBtn = document.createElement("button");
    closeBtn.type = "button";
    closeBtn.className = "lumen-lightbox-close";
    closeBtn.setAttribute("aria-label", "关闭预览");
    closeBtn.innerHTML = "&times;";

    var bigImg = document.createElement("img");
    bigImg.className = "lumen-lightbox-img";
    bigImg.alt = "";

    var caption = document.createElement("p");
    caption.className = "lumen-lightbox-caption";

    overlay.appendChild(closeBtn);
    overlay.appendChild(bigImg);
    overlay.appendChild(caption);
    document.body.appendChild(overlay);

    var state = {
      overlay: overlay,
      img: bigImg,
      caption: caption,
      closeBtn: closeBtn,
      lastTrigger: null,
      close: function () {
        if (!overlay.classList.contains("is-open")) return;
        overlay.classList.remove("is-open");
        document.body.classList.remove("lightbox-open");
        if (state.lastTrigger && typeof state.lastTrigger.focus === "function" && document.body.contains(state.lastTrigger)) {
          try {
            state.lastTrigger.focus();
          } catch (e) {}
        }
        state.lastTrigger = null;
      },
      open: function (src, altText, triggerEl) {
        if (!src) return;
        state.lastTrigger = triggerEl || null;
        bigImg.src = src;
        bigImg.alt = altText || "";
        caption.textContent = altText || "";
        overlay.classList.add("is-open");
        document.body.classList.add("lightbox-open");
        try {
          closeBtn.focus();
        } catch (e) {}
      }
    };

    overlay.addEventListener("click", function (e) {
      if (e.target === caption) return;
      state.close();
    });
    closeBtn.addEventListener("click", function (e) {
      e.stopPropagation();
      state.close();
    });
    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape" || e.keyCode === 27) {
        state.close();
      }
    });
    window.addEventListener("popstate", state.close);

    lightboxState = state;
    return state;
  }

  function enhanceLightbox() {
    document.querySelectorAll(".post-content img").forEach(function (img) {
      if (img.getAttribute("data-lb-bound")) return;
      if (img.hasAttribute("data-link-icon") || img.hasAttribute("data-no-lightbox")) return;
      if (img.closest && (img.closest(".links") || img.closest(".reward-item"))) return;

      var parentLink = img.closest ? img.closest("a[href]") : null;
      var targetSrc = "";
      if (parentLink) {
        var href = parentLink.getAttribute("href") || "";
        if (!isImageHref(href)) return;
        targetSrc = parentLink.href || href;
      }

      img.setAttribute("data-lb-bound", "1");
      img.classList.add("is-zoomable");

      var clickTarget = parentLink || img;
      clickTarget.addEventListener("click", function (e) {
        if (e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
        var src = targetSrc || img.currentSrc || img.getAttribute("src") || "";
        if (!src) return;
        e.preventDefault();
        ensureLightbox().open(src, img.getAttribute("alt") || "", clickTarget);
      });
    });
  }

  /* 9. Floating Desktop TOC + Compact TOC Drawer (Auto-adapts to contentWidth) */
  function buildToc() {
    if (tocCleanup) {
      tocCleanup();
      tocCleanup = null;
    }

    var mode = CFG.catalog || "open";
    if (mode === "0") return;

    var main = document.getElementById("main");
    var posts = main ? main.querySelectorAll(".post") : [];
    if (posts.length !== 1 || (main && main.querySelector(".post .more"))) return;

    var content = main.querySelector(".post-content");
    if (!content) return;

    if (mode === "post" && !content.getAttribute("data-catalog-enabled")) return;

    var headings = Array.prototype.slice.call(content.querySelectorAll("h2, h3"));
    if (headings.length < 2) return;

    var minLevel = headings.reduce(function (min, el) {
      var lv = parseInt(el.tagName.slice(1), 10);
      return lv < min ? lv : min;
    }, 6);


    var aside = document.createElement("aside");
    aside.className = "post-toc";
    aside.setAttribute("aria-label", "文章目录");

    var title = document.createElement("div");
    title.className = "post-toc-title";
    title.textContent = "目录";
    aside.appendChild(title);

    var list = document.createElement("ul");
    list.className = "post-toc-list has-indicator";

    var indicator = document.createElement("li");
    indicator.className = "post-toc-indicator";
    indicator.setAttribute("aria-hidden", "true");
    list.appendChild(indicator);

    var mobilePanel = document.createElement("div");
    mobilePanel.className = "toc-mobile-panel";
    mobilePanel.setAttribute("aria-label", "文章目录");
    var mTitle = document.createElement("div");
    mTitle.className = "post-toc-title";
    mTitle.textContent = "目录";
    var mList = document.createElement("ul");
    mList.className = "post-toc-list";
    mobilePanel.appendChild(mTitle);
    mobilePanel.appendChild(mList);

    var mobileBtn = document.getElementById("toc-mobile-btn");

    var desktopLinks = [];
    var mobileLinks = [];
    var currentIndex = -1;
    var lockedIndex = -1;
    var lockSetAt = 0;

    function clearLock() {
      lockedIndex = -1;
      lockSetAt = 0;
    }

    function lockToIndex(idx) {
      if (idx < 0 || idx >= headings.length) return;
      lockedIndex = idx;
      lockSetAt = Date.now ? Date.now() : new Date().getTime();
      setActive(idx);
    }

    function syncTocLayout() {
      var isOneCol = document.body.classList.contains("one-col");
      var cw = parseInt(window.getComputedStyle(root).getPropertyValue("--content-width"), 10) || 760;
      var neededHalf = isOneCol ? cw / 2 : 530;
      var rightGutter = window.innerWidth / 2 - neededHalf - 44;
      var useCompact = window.innerWidth < 1240 || rightGutter < 130;
      document.body.classList.toggle("toc-compact", useCompact);
      if (!useCompact) {
        closeMobilePanel();
        if (currentIndex >= 0 && desktopLinks[currentIndex]) {
          syncIndicator(desktopLinks[currentIndex]);
        }
      }
    }

    function syncIndicator(activeLink) {
      if (!indicator || !activeLink || activeLink.offsetHeight <= 0) return;
      indicator.style.opacity = "1";
      indicator.style.height = Math.max(16, activeLink.offsetHeight - 8) + "px";
      indicator.style.transform = "translateY(" + (activeLink.offsetTop + 4) + "px)";
    }

    function closeMobilePanel() {
      mobilePanel.classList.remove("is-open");
      if (mobileBtn) mobileBtn.setAttribute("aria-expanded", "false");
    }

    function setActive(index) {
      if (index === currentIndex || index < 0 || index >= desktopLinks.length) return;
      if (currentIndex >= 0) {
        if (desktopLinks[currentIndex]) desktopLinks[currentIndex].classList.remove("is-active");
        if (mobileLinks[currentIndex]) mobileLinks[currentIndex].classList.remove("is-active");
      }
      currentIndex = index;
      var activeLink = desktopLinks[index];
      activeLink.classList.add("is-active");
      if (mobileLinks[index]) mobileLinks[index].classList.add("is-active");
      syncIndicator(activeLink);

      var linkTop = activeLink.offsetTop;
      var linkBottom = linkTop + activeLink.offsetHeight;
      if (list.clientHeight > 0 && (linkTop < list.scrollTop || linkBottom > list.scrollTop + list.clientHeight)) {
        var targetTop = Math.max(0, linkTop - list.clientHeight / 3);
        if (typeof list.scrollTo === "function") {
          list.scrollTo({ top: targetTop, behavior: getScrollBehavior() });
        } else {
          list.scrollTop = targetTop;
        }
      }
    }

    headings.forEach(function (heading, index) {
      ensureHeadingId(heading, index);
      var level = parseInt(heading.tagName.slice(1), 10);
      var itemClass = "post-toc-item" + (level > minLevel ? " is-sub" : "");
      var text = getCleanHeadingText(heading);

      function makeLink(closeOnClick) {
        var li = document.createElement("li");
        li.className = itemClass;
        var a = document.createElement("a");
        a.className = "post-toc-link";
        a.href = "#" + heading.id;
        a.textContent = text;
        a.title = text;
        a.addEventListener("click", function (e) {
          e.preventDefault();
          lockToIndex(index);
          scrollToElement(heading, 18);
          if (history.replaceState) {
            history.replaceState(null, "", "#" + heading.id);
          }
          if (closeOnClick) closeMobilePanel();
        });
        li.appendChild(a);
        return { li: li, a: a };
      }

      var d = makeLink(false);
      list.appendChild(d.li);
      desktopLinks.push(d.a);

      var m = makeLink(true);
      mList.appendChild(m.li);
      mobileLinks.push(m.a);
    });

    aside.appendChild(list);
    document.body.appendChild(aside);
    document.body.appendChild(mobilePanel);

    function toggleMobilePanel(e) {
      e.stopPropagation();
      var open = mobilePanel.classList.toggle("is-open");
      if (mobileBtn) mobileBtn.setAttribute("aria-expanded", open ? "true" : "false");
    }

    function onDocClick(e) {
      if (!mobilePanel.classList.contains("is-open")) return;
      if (mobilePanel.contains(e.target) || (mobileBtn && mobileBtn.contains(e.target))) return;
      closeMobilePanel();
    }

    function onKeyDown(e) {
      if ((e.key === "Escape" || e.keyCode === 27) && mobilePanel.classList.contains("is-open")) {
        closeMobilePanel();
      }
    }

    if (mobileBtn) {
      mobileBtn.addEventListener("click", toggleMobilePanel);
      mobileBtn.hidden = false;
      mobileBtn.removeAttribute("hidden");
      mobileBtn.classList.add("is-ready");
    }
    function onUserWheel(e) {
      if (lockedIndex === -1) return;
      var now = Date.now ? Date.now() : new Date().getTime();
      var dx = Math.abs(e && typeof e.deltaX === "number" ? e.deltaX : 0);
      var dy = Math.abs(e && typeof e.deltaY === "number" ? e.deltaY : 0);
      if (now - lockSetAt < 350 && dx < 12 && dy < 12) {
        return;
      }
      clearLock();
    }

    function onUserScrollGesture() {
      clearLock();
    }

    function onHashChange() {
      clearLock();
      updateActive();
    }

    function onScrollbarMouseDown(e) {
      if (e.target === root && e.clientX >= root.clientWidth) {
        clearLock();
      }
    }

    function onScrollKeyDown(e) {
      if (isEditableTarget(e.target)) return;
      var k = e.key || "";
      if (k === "ArrowUp" || k === "ArrowDown" || k === "PageUp" || k === "PageDown" || k === "Home" || k === "End" || k === " ") {
        clearLock();
      }
    }

    function onWindowLoad() {
      syncTocLayout();
      if (currentIndex >= 0 && desktopLinks[currentIndex]) {
        syncIndicator(desktopLinks[currentIndex]);
      }
      updateActive();
    }

    tocClearLockFn = clearLock;
    tocLockByHeadingFn = function (targetHeading) {
      var targetIdx = headings.indexOf(targetHeading);
      if (targetIdx !== -1) {
        lockToIndex(targetIdx);
      }
    };

    document.addEventListener("click", onDocClick);
    document.addEventListener("keydown", onKeyDown);
    document.addEventListener("keydown", onScrollKeyDown);
    document.addEventListener("mousedown", onScrollbarMouseDown);
    window.addEventListener("wheel", onUserWheel, { passive: true });
    window.addEventListener("touchmove", onUserScrollGesture, { passive: true });
    window.addEventListener("hashchange", onHashChange);
    window.addEventListener("resize", syncTocLayout);
    window.addEventListener("load", onWindowLoad);

    function updateActive() {
      if (lockedIndex !== -1) {
        return;
      }
      var scrollable = document.documentElement.scrollHeight - window.innerHeight;
      if (scrollable > 60 && window.innerHeight + getCurrentScrollY() >= document.documentElement.scrollHeight - 24) {
        setActive(headings.length - 1);
        return;
      }
      var threshold = getFixedHeaderHeight() + 32;
      var idx = 0;
      for (var i = 0; i < headings.length; i++) {
        if (headings[i].getBoundingClientRect().top <= threshold) {
          idx = i;
        } else {
          break;
        }
      }
      setActive(idx);
    }

    scrollRafHandlers.push(updateActive);
    syncTocLayout();
    updateActive();

    tocCleanup = function () {
      tocClearLockFn = null;
      tocLockByHeadingFn = null;
      if (aside.parentNode) aside.parentNode.removeChild(aside);
      if (mobilePanel.parentNode) mobilePanel.parentNode.removeChild(mobilePanel);
      document.body.classList.remove("toc-compact");
      if (mobileBtn) {
        mobileBtn.classList.remove("is-ready");
        mobileBtn.hidden = true;
        mobileBtn.setAttribute("hidden", "");
        mobileBtn.removeEventListener("click", toggleMobilePanel);
        mobileBtn.setAttribute("aria-expanded", "false");
      }
      document.removeEventListener("click", onDocClick);
      document.removeEventListener("keydown", onKeyDown);
      document.removeEventListener("keydown", onScrollKeyDown);
      document.removeEventListener("mousedown", onScrollbarMouseDown);
      window.removeEventListener("wheel", onUserWheel);
      window.removeEventListener("touchmove", onUserScrollGesture);
      window.removeEventListener("hashchange", onHashChange);
      window.removeEventListener("resize", syncTocLayout);
      window.removeEventListener("load", onWindowLoad);
      var pos = scrollRafHandlers.indexOf(updateActive);
      if (pos !== -1) scrollRafHandlers.splice(pos, 1);
    };
  }

  /* 10. Back to Top & Back to Bottom */
  function initScrollButtons() {
    var topBtn = document.getElementById("back-to-top");
    var bottomBtn = document.getElementById("back-to-bottom");
    if (!topBtn && !bottomBtn) return;

    function setBtnVisible(el, visible, isShort) {
      if (!el) return;
      el.classList.toggle("is-hidden-slot", isShort);
      var active = !isShort && visible;
      el.classList.toggle("is-visible", active);
      el.setAttribute("aria-hidden", active ? "false" : "true");
      if (active) {
        el.removeAttribute("tabindex");
      } else {
        el.setAttribute("tabindex", "-1");
      }
    }

    if (topBtn) {
      topBtn.addEventListener("click", function () {
        if (tocClearLockFn) tocClearLockFn();
        window.scrollTo({ top: 0, behavior: getScrollBehavior() });
      });
    }

    if (bottomBtn) {
      bottomBtn.addEventListener("click", function () {
        if (tocClearLockFn) tocClearLockFn();
        var maxY = Math.max(0, document.documentElement.scrollHeight - window.innerHeight);
        window.scrollTo({ top: maxY, behavior: getScrollBehavior() });
      });
    }

    function toggle() {
      var scrollable = document.documentElement.scrollHeight - window.innerHeight;
      var isShort = scrollable <= 300;
      var y = window.scrollY;
      setBtnVisible(topBtn, y > 300, isShort);
      setBtnVisible(bottomBtn, (scrollable - y) > 240, isShort);
    }

    onScroll(toggle);
    window.addEventListener("resize", toggle);
    window.addEventListener("load", toggle);
    toggle();
  }

  /* 10.1 Quiet Post Footer Actions (Copy Permalink / Print PDF) */
  function enhancePostActions() {
    var copyBtn = document.getElementById("copy-post-link");
    if (copyBtn && !copyBtn.getAttribute("data-bound")) {
      copyBtn.setAttribute("data-bound", "1");
      var labelEl = copyBtn.querySelector("span");
      var copyTimer = null;
      copyBtn.addEventListener("click", function () {
        var url = copyBtn.getAttribute("data-url") || window.location.href.split("#")[0];
        if (copyTimer) clearTimeout(copyTimer);
        copyText(url).then(
          function () {
            copyBtn.classList.add("is-copied");
            if (labelEl) labelEl.textContent = "✓ 已复制";
            copyTimer = setTimeout(function () {
              copyBtn.classList.remove("is-copied");
              if (labelEl) labelEl.textContent = "复制链接";
            }, 1600);
          },
          function () {
            if (labelEl) labelEl.textContent = "复制失败";
            copyTimer = setTimeout(function () {
              if (labelEl) labelEl.textContent = "复制链接";
            }, 1600);
          }
        );
      });
    }

    var printBtn = document.getElementById("print-post-btn");
    if (printBtn && !printBtn.getAttribute("data-bound")) {
      printBtn.setAttribute("data-bound", "1");
      printBtn.addEventListener("click", function () {
        if (typeof window.print === "function") {
          window.print();
        }
      });
    }
  }

  /* 10.2 Instant Client-Side Archive Filter */
  function initArchiveFilter() {
    var input = document.getElementById("archive-filter");
    var listWrap = document.querySelector(".archive-list");
    var countEl = document.getElementById("archive-count");
    var emptyEl = document.getElementById("archive-empty");
    if (!input || !listWrap || input.getAttribute("data-bound")) return;

    input.setAttribute("data-bound", "1");
    var total = countEl ? parseInt(countEl.getAttribute("data-total"), 10) || 0 : 0;
    var headings = Array.prototype.slice.call(listWrap.querySelectorAll("h3"));
    var groups = [];
    for (var i = 0; i < headings.length; i++) {
      var h = headings[i];
      var ul = h.nextElementSibling;
      if (ul && ul.tagName === "UL") {
        groups.push({ heading: h, ul: ul, items: Array.prototype.slice.call(ul.querySelectorAll("li")) });
      }
    }

    function applyFilter() {
      var raw = (input.value || "").replace(/^\s+|\s+$/g, "").toLowerCase();
      var terms = raw ? raw.split(/\s+/) : [];
      var visibleTotal = 0;

      for (var g = 0; g < groups.length; g++) {
        var grp = groups[g];
        var grpVisible = 0;
        for (var j = 0; j < grp.items.length; j++) {
          var li = grp.items[j];
          var hay = (li.textContent || "").toLowerCase();
          var matched = true;
          for (var t = 0; t < terms.length; t++) {
            if (hay.indexOf(terms[t]) === -1) {
              matched = false;
              break;
            }
          }
          li.hidden = !matched;
          if (matched) grpVisible++;
        }
        grp.heading.hidden = grpVisible === 0;
        grp.ul.hidden = grpVisible === 0;
        visibleTotal += grpVisible;
      }

      if (countEl) {
        countEl.textContent = terms.length
          ? "匹配 " + visibleTotal + " / 共 " + total + " 篇"
          : "共发布 " + total + " 篇文章";
      }
      if (emptyEl) {
        emptyEl.hidden = !(terms.length && visibleTotal === 0);
      }
    }

    input.addEventListener("input", applyFilter);
    input.addEventListener("search", applyFilter);
    input.addEventListener("keydown", function (e) {
      if ((e.key === "Escape" || e.keyCode === 27) && input.value !== "") {
        e.stopPropagation();
        input.value = "";
        applyFilter();
      }
    });
  }

  /* 11. Optional Background Music (No duplicate queue, safe error cap) */
  function initMusic() {
    var btn = document.getElementById("music");
    var audio = document.getElementById("audio");
    if (!btn || !audio) return;

    var raw = audio.getAttribute("data-src") || "";
    var playlist = raw.split(",").map(function (s) { return s.trim(); }).filter(Boolean);
    if (!playlist.length) return;

    var vol = parseFloat(audio.getAttribute("data-vol"));
    if (!isNaN(vol) && vol >= 0 && vol <= 1) {
      audio.volume = vol;
    }

    var currentIdx = 0;
    var failCount = 0;
    var bar = btn.querySelector("i");
    audio.src = playlist[currentIdx];

    function onPlay() {
      failCount = 0;
      btn.classList.add("is-playing");
      btn.title = "暂停背景音乐";
    }
    function onPause() {
      btn.classList.remove("is-playing");
      btn.title = "播放背景音乐";
    }
    function onTimeUpdate() {
      if (bar && audio.duration > 0) {
        bar.style.width = ((audio.currentTime / audio.duration) * 100).toFixed(1) + "%";
      }
    }
    function advance(isError) {
      if (isError) {
        failCount++;
        if (failCount >= playlist.length) {
          btn.style.display = "none";
          return;
        }
      }
      currentIdx = (currentIdx + 1) % playlist.length;
      audio.src = playlist[currentIdx];
      var playPromise = audio.play();
      if (playPromise && typeof playPromise.catch === "function") {
        playPromise.catch(function () {});
      }
    }

    audio.addEventListener("play", onPlay);
    audio.addEventListener("pause", onPause);
    audio.addEventListener("ended", function () { advance(false); });
    audio.addEventListener("error", function () { advance(true); });
    audio.addEventListener("timeupdate", onTimeUpdate);

    btn.addEventListener("click", function () {
      if (audio.paused) {
        var playPromise = audio.play();
        if (playPromise && typeof playPromise.catch === "function") {
          playPromise.catch(function () { advance(true); });
        }
      } else {
        audio.pause();
      }
    });
  }

  /* 12. Optional Sidebar Sticky (Dual-Column Mode) */
  function initSidebarSticky() {
    var sb = document.getElementById("secondary");
    if (!sb || !sb.hasAttribute("data-sticky")) return;

    function updateSidebar() {
      if (window.innerWidth <= 960) {
        sb.removeAttribute("style");
        return;
      }
      var offset = getFixedHeaderHeight() + 24;
      sb.style.position = "sticky";
      sb.style.top = offset + "px";
    }

    window.addEventListener("resize", updateSidebar);
    updateSidebar();
  }

  /* 13. Optional Highlight.js Init (Idempotent) */
  function runHighlight() {
    if (typeof window.hljs === "undefined") return;
    document.querySelectorAll(".post-content pre code").forEach(function (block) {
      if (block.getAttribute("data-highlighted") || block.classList.contains("hljs")) return;
      if (window.hljs.highlightElement) {
        window.hljs.highlightElement(block);
      } else if (window.hljs.highlightBlock) {
        window.hljs.highlightBlock(block);
      }
    });
  }

  function syncNavCurrent() {
    var currentPath = window.location.pathname.replace(/\/+$/, "") || "/";
    document.querySelectorAll("#nav .nav-menu li").forEach(function (li) {
      li.classList.remove("current");
    });
    document.querySelectorAll("#nav .nav-menu a[href]").forEach(function (a) {
      try {
        var url = new URL(a.href, window.location.origin);
        if (url.origin !== window.location.origin) return;
        var path = url.pathname.replace(/\/+$/, "") || "/";
        if (path === currentPath) {
          var li = a.closest("li");
          if (li) li.classList.add("current");
          var parentLi = li && li.parentElement ? li.parentElement.closest("li.menu-parent") : null;
          if (parentLi) parentLi.classList.add("current");
        }
      } catch (e) {}
    });
  }

  function enhanceContent() {
    runHighlight();
    enhanceCodeBlocks();
    enhanceTables();
    enhanceLinkIcons();
    enhanceCallouts();
    enhanceLightbox();
    enhancePostActions();
    initArchiveFilter();
    buildToc();
    enhanceHeadingAnchors();
  }

  /* 14. Optional Pjax & Ajax Pagination (Only When jQuery Enabled) */
  function initOptionalAjax() {
    var $ = window.jQuery;
    if (!$) return;

    var ajaxBusy = false;

    function parseHtmlSafe(html) {
      if (window.DOMParser) {
        return new window.DOMParser().parseFromString(html, "text/html");
      }
      var doc = document.implementation.createHTMLDocument("");
      doc.documentElement.innerHTML = html;
      return doc;
    }

    function bindAjaxLoad() {
      var wrap = $(".ajaxload");
      if (!wrap.length) return;
      wrap.find('li[class!="next"]').remove();
      wrap.find(".next a").off("click.lumen").on("click.lumen", function () {
        if (ajaxBusy) return false;
        var link = $(this);
        var url = link.attr("href");
        if (!url) return false;
        ajaxBusy = true;
        link.text("正在加载…");
        $.ajax({
          url: url,
          dataType: "html",
          error: function () {
            link.text("加载失败，点击重试");
            ajaxBusy = false;
          },
          success: function (html) {
            var doc = parseHtmlSafe(html);
            var posts = doc.querySelectorAll("#main .post");
            var nextAnchor = doc.querySelector(".ajaxload .next a");
            var nextUrl = nextAnchor ? nextAnchor.getAttribute("href") : "";
            var wrapEl = wrap.get(0);
            if (posts.length && wrapEl && wrapEl.parentNode) {
              for (var i = 0; i < posts.length; i++) {
                wrapEl.parentNode.insertBefore(document.importNode(posts[i], true), wrapEl);
              }
            }
            if (nextUrl) {
              link.text("查看更多").attr("href", nextUrl);
            } else {
              link.remove();
              wrap.find(".next").text("没有更多文章了");
            }
            enhanceContent();
            runScrollHandlers();
            ajaxBusy = false;
          }
        });
        return false;
      });
    }

    bindAjaxLoad();

    onScroll(function () {
      if (ajaxBusy) return;
      if (!$(".ajaxload.auto").length) return;
      var nextLink = $(".ajaxload .next a");
      if (!nextLink.attr("href")) return;
      if (window.scrollY + window.innerHeight + 60 >= document.documentElement.scrollHeight) {
        nextLink.trigger("click.lumen");
      }
    });

    if (document.getElementById("body") && document.getElementById("body").hasAttribute("data-pjax") && $.fn.pjax) {
      $(document)
        .pjax('a:not(a[target="_blank"], a[no-pjax], a[href^="#"], a[href^="javascript:"], a[href^="mailto:"], a[href*="/admin/"], a[href*="/action/"], a[href*="/feed"], a[href*="logout"])', {
          container: "#main",
          fragment: "#main",
          timeout: 10000
        })
        .on("submit", "form#search, form#comment-form", function (e) {
          if (e.isDefaultPrevented()) return;
          if (this.id === "search") {
            var q = (document.getElementById("s") || {}).value || "";
            if (q.replace(/^\s+|\s+$/g, "") === "") {
              e.preventDefault();
              return;
            }
          }
          $.pjax.submit(e, {
            container: "#main",
            fragment: "#main",
            timeout: 10000
          });
        })
        .on("pjax:send", function () {
          if (lightboxState) lightboxState.close();
          if (!document.getElementById("pjax-bar")) {
            var bar = document.createElement("div");
            bar.id = "pjax-bar";
            document.body.appendChild(bar);
          }
        })
        .on("pjax:complete", function () {
          var bar = document.getElementById("pjax-bar");
          if (bar) setTimeout(function () { if (bar.parentNode) bar.parentNode.removeChild(bar); }, 250);
          var header = document.getElementById("header");
          if (header) header.classList.remove("on");
          var navSwitch = document.getElementById("nav-switch");
          if (navSwitch) navSwitch.setAttribute("aria-expanded", "false");
          document.body.classList.remove("nav-open");
          var bd = document.querySelector(".nav-backdrop");
          if (bd) bd.classList.remove("is-visible");
          var si = document.getElementById("s");
          var ss = document.getElementById("site-search");
          var sb = document.querySelector("#search button[type='submit']");
          var isSearchPage = /[?&]s=|\/search\//i.test(window.location.href);
          if (si && !isSearchPage) {
            si.value = "";
            if (ss) ss.classList.remove("is-open");
            if (sb) sb.setAttribute("aria-expanded", "false");
          } else if (sb && ss) {
            sb.setAttribute("aria-expanded", ss.classList.contains("is-open") ? "true" : "false");
          }
        })
        .on("pjax:end", function () {
          syncNavCurrent();
          bindAjaxLoad();
          enhanceContent();
          window.scrollTo(0, 0);
          runScrollHandlers();
          if (typeof window._hmt !== "undefined") {
            window._hmt.push(["_trackPageview", location.pathname + location.search]);
          }
          if (typeof window.ga !== "undefined") {
            window.ga("send", "pageview", location.pathname + location.search);
          }
        });
    }
  }

  /* Public Hook */
  window.LumenTheme = {
    reinit: enhanceContent
  };

  /* Boot */
  document.addEventListener("DOMContentLoaded", function () {
    initThemeToggle();
    initHeader();
    initReadingProgress();
    initMobileNav();
    initSearch();
    initScrollButtons();
    initMusic();
    initSidebarSticky();
    enhanceContent();
    initOptionalAjax();

    if (window.console && window.console.log) {
      window.console.log(
        "%c Lumen v1.0.12 %c 清爽而有温度 ",
        "color:#fff;background:#356bd8;padding:3px 6px;border-radius:3px 0 0 3px;font-weight:600",
        "color:#e2e8f0;background:#171d29;padding:3px 6px;border-radius:0 3px 3px 0"
      );
    }
  });
})();
