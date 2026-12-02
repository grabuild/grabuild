/* ==========================================================================
   Persona — vanilla JS only (no libraries). Every init guards its elements.
   ========================================================================== */
(function () {
  "use strict";

  var prefersReduced = window.matchMedia
    ? window.matchMedia("(prefers-reduced-motion: reduce)").matches
    : false;

  /* --------------------------------------------------- sticky header --- */
  function initStickyHeader() {
    var header = document.getElementById("siteHeader");
    if (!header) return;
    var onScroll = function () {
      header.classList.toggle("is-stuck", window.scrollY > 24);
    };
    onScroll();
    window.addEventListener("scroll", onScroll, { passive: true });
  }

  /* ------------------------------------------------------ mobile nav --- */
  function initMobileNav() {
    var toggle = document.getElementById("navToggle");
    var nav = document.getElementById("primaryNav");
    var header = document.getElementById("siteHeader");
    if (!toggle || !nav) return;

    var isOpen = function () {
      return nav.classList.contains("open");
    };

    var close = function (restoreFocus) {
      nav.classList.remove("open");
      toggle.setAttribute("aria-expanded", "false");
      toggle.setAttribute("aria-label", "Open menu");
      if (restoreFocus) toggle.focus();
    };

    var open = function () {
      nav.classList.add("open");
      toggle.setAttribute("aria-expanded", "true");
      toggle.setAttribute("aria-label", "Close menu");
    };

    toggle.addEventListener("click", function () {
      if (isOpen()) close(false);
      else open();
    });

    // Close after selecting a navigation link.
    nav.addEventListener("click", function (e) {
      var link = e.target.closest && e.target.closest("a");
      if (link) close(false);
    });

    // Close when the user taps or clicks outside the mobile menu.
    document.addEventListener("pointerdown", function (e) {
      if (!isOpen()) return;
      if (nav.contains(e.target) || toggle.contains(e.target)) return;
      close(false);
    });

    // Escape closes the menu and returns focus to the menu button.
    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape" && isOpen()) close(true);
    });

    // Do not leave the mobile menu open after switching to desktop width.
    var desktopQuery = window.matchMedia ? window.matchMedia("(min-width: 992px)") : null;
    if (desktopQuery) {
      var onBreakpointChange = function (event) {
        if (event.matches) close(false);
      };
      if (desktopQuery.addEventListener) {
        desktopQuery.addEventListener("change", onBreakpointChange);
      } else if (desktopQuery.addListener) {
        desktopQuery.addListener(onBreakpointChange);
      }
    }

    // Keep the menu closed when a page is restored from the back-forward cache.
    window.addEventListener("pageshow", function () {
      if (header && window.innerWidth >= 992) close(false);
    });
  }

  /* ---------------------------------------------------- smooth-scroll --- */
  function initSmoothScroll() {
    var links = document.querySelectorAll('a[href^="#"]');
    if (!links.length) return;
    links.forEach(function (link) {
      link.addEventListener("click", function (e) {
        var id = link.getAttribute("href");
        if (!id || id === "#" || id.length < 2) return;
        var target = document.querySelector(id);
        if (!target) return;
        e.preventDefault();
        var top = target.getBoundingClientRect().top + window.scrollY - 72;
        window.scrollTo({ top: top, behavior: prefersReduced ? "auto" : "smooth" });
      });
    });
  }

  /* ---------------------------------------------------- scroll spy ----- */
  function initScrollSpy() {
    var links = Array.prototype.slice.call(
      document.querySelectorAll('.nav-links a[href^="#"]')
    );
    if (!links.length || !("IntersectionObserver" in window)) return;
    var map = {};
    links.forEach(function (l) {
      var sel = l.getAttribute("href");
      var sec = sel && sel.length > 1 ? document.querySelector(sel) : null;
      if (sec) map[sec.id] = l;
    });
    var sections = Object.keys(map).map(function (id) {
      return document.getElementById(id);
    });
    if (!sections.length) return;

    var obs = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          links.forEach(function (l) { l.classList.remove("active"); });
          var active = map[entry.target.id];
          if (active) active.classList.add("active");
        }
      });
    }, { rootMargin: "-45% 0px -50% 0px", threshold: 0 });

    sections.forEach(function (s) { obs.observe(s); });
  }

  /* -------------------------------------------------- scroll reveal ---- */
  function initReveal() {
    var els = document.querySelectorAll(".reveal");
    if (!els.length) return;
    if (prefersReduced || !("IntersectionObserver" in window)) {
      els.forEach(function (el) { el.classList.add("is-visible"); });
      return;
    }
    var obs = new IntersectionObserver(function (entries, o) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add("is-visible");
          o.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12, rootMargin: "0px 0px -8% 0px" });
    els.forEach(function (el) { obs.observe(el); });
  }

  /* ------------------------------------------------- count-up stats ---- */
  function initCounters() {
    var nums = document.querySelectorAll(".num[data-count]");
    if (!nums.length) return;

    var run = function (el) {
      var target = parseInt(el.getAttribute("data-count"), 10) || 0;
      var valEl = el.querySelector(".val");
      if (!valEl) return;
      if (prefersReduced) { valEl.textContent = String(target); return; }
      var start = null;
      var dur = 1400;
      var step = function (ts) {
        if (start === null) start = ts;
        var p = Math.min((ts - start) / dur, 1);
        var eased = 1 - Math.pow(1 - p, 3);
        valEl.textContent = String(Math.round(eased * target));
        if (p < 1) requestAnimationFrame(step);
        else valEl.textContent = String(target);
      };
      requestAnimationFrame(step);
    };

    if (!("IntersectionObserver" in window)) {
      nums.forEach(run);
      return;
    }
    var obs = new IntersectionObserver(function (entries, o) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          run(entry.target);
          o.unobserve(entry.target);
        }
      });
    }, { threshold: 0.5 });
    nums.forEach(function (n) { obs.observe(n); });
  }

  /* ------------------------------------------------- work filtering ---- */
  function initFilters() {
    var buttons = document.querySelectorAll(".filter-btn");
    var cards = document.querySelectorAll(".work-card");
    if (!buttons.length || !cards.length) return;

    buttons.forEach(function (btn) {
      btn.addEventListener("click", function () {
        var filter = btn.getAttribute("data-filter");
        buttons.forEach(function (b) { b.classList.remove("active"); });
        btn.classList.add("active");
        cards.forEach(function (card) {
          var match = filter === "all" || card.getAttribute("data-cat") === filter;
          card.classList.toggle("is-hidden", !match);
        });
      });
    });
  }

  /* --------------------------------------------- testimonials slider --- */
  function initTestimonials() {
    var track = document.getElementById("tstTrack");
    var prev = document.getElementById("tstPrev");
    var next = document.getElementById("tstNext");
    var dotsWrap = document.getElementById("tstDots");
    if (!track || track.getAttribute("data-slider-ready") === "true") return;

    var cards = Array.prototype.slice.call(track.querySelectorAll(".tst-card"));
    if (!cards.length) return;

    track.setAttribute("data-slider-ready", "true");

    var reducedMotion = prefersReduced;
    var dots = [];

    // Reuse authored dots when present; otherwise create accessible controls.
    if (dotsWrap) {
      var existingDots = dotsWrap.querySelectorAll("button");
      if (existingDots.length === cards.length) {
        dots = Array.prototype.slice.call(existingDots);
      } else if (!existingDots.length) {
        cards.forEach(function (_, i) {
          var dot = document.createElement("button");
          dot.type = "button";
          dot.setAttribute("aria-label", "Go to testimonial " + (i + 1));
          dot.setAttribute("aria-pressed", "false");
          dotsWrap.appendChild(dot);
          dots.push(dot);
        });
      }
    }

    var getCardLeft = function (index) {
      var trackLeft = track.getBoundingClientRect().left;
      var cardLeft = cards[index].getBoundingClientRect().left;
      return Math.max(0, track.scrollLeft + cardLeft - trackLeft);
    };

    var getActiveIndex = function () {
      var current = track.scrollLeft;
      var active = 0;
      var smallestDistance = Infinity;

      cards.forEach(function (_, i) {
        var distance = Math.abs(getCardLeft(i) - current);
        if (distance < smallestDistance) {
          smallestDistance = distance;
          active = i;
        }
      });

      return active;
    };

    var goTo = function (index) {
      var safeIndex = Math.max(0, Math.min(index, cards.length - 1));
      track.scrollTo({
        left: getCardLeft(safeIndex),
        behavior: reducedMotion ? "auto" : "smooth"
      });
    };

    var updateUI = function () {
      var activeIndex = getActiveIndex();
      var maxScroll = Math.max(0, track.scrollWidth - track.clientWidth);

      dots.forEach(function (dot, i) {
        var active = i === activeIndex;
        dot.classList.toggle("active", active);
        dot.setAttribute("aria-pressed", active ? "true" : "false");
      });

      if (prev) prev.disabled = maxScroll <= 2 || track.scrollLeft <= 2;
      if (next) next.disabled = maxScroll <= 2 || track.scrollLeft >= maxScroll - 2;
    };

    dots.forEach(function (dot, i) {
      dot.addEventListener("click", function () { goTo(i); });
    });

    if (prev) {
      prev.addEventListener("click", function () {
        goTo(getActiveIndex() - 1);
      });
    }

    if (next) {
      next.addEventListener("click", function () {
        goTo(getActiveIndex() + 1);
      });
    }

    var ticking = false;
    track.addEventListener("scroll", function () {
      if (ticking) return;
      ticking = true;
      window.requestAnimationFrame(function () {
        updateUI();
        ticking = false;
      });
    }, { passive: true });

    window.addEventListener("resize", function () {
      window.requestAnimationFrame(updateUI);
    }, { passive: true });

    // Native horizontal scrolling remains enabled for touch and trackpad users.
    updateUI();
  }

  /* ------------------------------------------------- contact form ------ */
  function initContactForm() {
    var form = document.getElementById("contactForm");
    if (!form) return;
    var note = document.getElementById("formNote");

    var setInvalid = function (input, bad) {
      var field = input.closest(".field") || (input.parentNode && input.parentNode.closest(".field"));
      if (field) field.classList.toggle("invalid", bad);
    };

    var validateEmail = function (v) {
      return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v);
    };

    form.addEventListener("submit", function (e) {
      e.preventDefault();
      var name = form.querySelector("#cf-name");
      var email = form.querySelector("#cf-email");
      var msg = form.querySelector("#cf-msg");
      var ok = true;

      if (name && !name.value.trim()) { setInvalid(name, true); ok = false; } else if (name) setInvalid(name, false);
      if (email && !validateEmail(email.value.trim())) { setInvalid(email, true); ok = false; } else if (email) setInvalid(email, false);
      if (msg && msg.value.trim().length < 2) { setInvalid(msg, true); ok = false; } else if (msg) setInvalid(msg, false);

      if (!ok) {
        var firstBad = form.querySelector(".field.invalid input, .field.invalid textarea");
        if (firstBad) firstBad.focus();
        if (note) note.classList.remove("show");
        return;
      }

      if (note) note.classList.add("show");
      form.reset();
    });

    // clear invalid state as the user fixes fields
    form.addEventListener("input", function (e) {
      var field = e.target.closest && e.target.closest(".field.invalid");
      if (field) field.classList.remove("invalid");
    });
  }

  /* ----------------------------------------------------------- boot ---- */
  function boot() {
    initStickyHeader();
    initMobileNav();
    initSmoothScroll();
    initScrollSpy();
    initReveal();
    initCounters();
    initFilters();
    initTestimonials();
    initContactForm();
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", boot);
  } else {
    boot();
  }
})();
