/* ============================================================
   CampusFlow v2 — comportements communs des maquettes
   Vanilla JS, sans dépendance.
   ============================================================ */
(function () {
  "use strict";

  var body = document.body;
  var isDesktop = window.matchMedia("(min-width: 1025px)");

  /* ---------- Menu latéral (mobile) ---------- */
  var sidebar = document.getElementById("sidebar");
  var toggles = document.querySelectorAll("[data-sidebar-toggle]");
  var closers = document.querySelectorAll("[data-sidebar-close]");

  function setToggles(value) {
    toggles.forEach(function (t) {
      t.setAttribute("aria-expanded", value);
    });
  }

  function openSidebar() {
    if (!sidebar) return;
    body.classList.add("sidebar-open");
    setToggles("true");
    var first = sidebar.querySelector("a, button");
    if (first) first.focus();
  }

  function closeSidebar() {
    if (!sidebar) return;
    body.classList.remove("sidebar-open");
    setToggles("false");
    var active = document.activeElement;
    if (active && sidebar.contains(active)) {
      var toggle = document.querySelector("[data-sidebar-toggle]");
      if (toggle) toggle.focus();
    }
  }

  toggles.forEach(function (btn) {
    btn.addEventListener("click", function () {
      if (body.classList.contains("sidebar-open")) closeSidebar();
      else openSidebar();
    });
  });
  closers.forEach(function (btn) {
    btn.addEventListener("click", closeSidebar);
  });

  if (sidebar) {
    sidebar.querySelectorAll("a").forEach(function (link) {
      link.addEventListener("click", function () {
        if (!isDesktop.matches) closeSidebar();
      });
    });
  }

  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape" && body.classList.contains("sidebar-open"))
      closeSidebar();
  });

  document.addEventListener("keydown", function (e) {
    if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === "k") {
      var search = document.querySelector(".topbar__search input");
      if (!search) return;
      e.preventDefault();
      search.focus();
    }
  });

  isDesktop.addEventListener("change", function (e) {
    if (e.matches) closeSidebar();
  });

  /* ---------- Replier / déplier le menu (desktop) ---------- */
  var COLLAPSE_KEY = "cf-sidebar-collapsed";
  var collapseBtns = document.querySelectorAll("[data-sidebar-collapse]");

  function applyCollapse(collapsed) {
    body.classList.toggle("sidebar-collapsed", collapsed);
    collapseBtns.forEach(function (btn) {
      btn.setAttribute("aria-pressed", collapsed ? "true" : "false");
      btn.setAttribute(
        "aria-label",
        collapsed ? "Déployer le menu" : "Réduire le menu",
      );
    });
  }

  var stored = null;
  try {
    stored = window.localStorage.getItem(COLLAPSE_KEY);
  } catch (err) {
    stored = null;
  }
  if (stored === "true" && isDesktop.matches) applyCollapse(true);

  collapseBtns.forEach(function (btn) {
    btn.addEventListener("click", function () {
      var collapsed = !body.classList.contains("sidebar-collapsed");
      applyCollapse(collapsed);
      try {
        window.localStorage.setItem(COLLAPSE_KEY, collapsed ? "true" : "false");
      } catch (err) {}
    });
  });

  /* En revenant sur desktop, on réapplique le choix mémorisé. */
  isDesktop.addEventListener("change", function (e) {
    if (!e.matches) return;
    var value = null;
    try {
      value = window.localStorage.getItem(COLLAPSE_KEY);
    } catch (err) {
      value = null;
    }
    applyCollapse(value === "true");
  });

  /* ---------- Menus déroulants ---------- */
  function closeAllDropdowns(except) {
    document.querySelectorAll("[data-dropdown]").forEach(function (wrap) {
      if (except && wrap === except) return;
      var menu = wrap.querySelector(".menu-pop");
      var trigger = wrap.querySelector("[data-dropdown-toggle]");
      if (menu && !menu.hidden) menu.hidden = true;
      if (trigger) trigger.setAttribute("aria-expanded", "false");
    });
  }

  document.querySelectorAll("[data-dropdown]").forEach(function (wrap) {
    var trigger = wrap.querySelector("[data-dropdown-toggle]");
    var menu = wrap.querySelector(".menu-pop");
    if (!trigger || !menu) return;

    trigger.addEventListener("click", function (e) {
      e.stopPropagation();
      var wasOpen = !menu.hidden;
      closeAllDropdowns(wrap);
      menu.hidden = wasOpen;
      trigger.setAttribute("aria-expanded", wasOpen ? "false" : "true");
    });

    menu.addEventListener("click", function (e) {
      e.stopPropagation();
    });
  });

  document.addEventListener("click", function () {
    closeAllDropdowns();
  });
  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape") closeAllDropdowns();
  });

  /* ---------- Messages flash ---------- */
  function dismissFlash(flash) {
    if (!flash) return;
    flash.style.transition = "opacity .2s ease, transform .2s ease";
    flash.style.opacity = "0";
    flash.style.transform = "translateY(-5px)";
    window.setTimeout(function () {
      flash.remove();
    }, 200);
  }

  document.querySelectorAll("[data-dismiss]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      dismissFlash(btn.closest(".flash"));
    });
  });

  /* Les erreurs restent jusqu'à fermeture ; les autres s'effacent après un délai long. */
  document.querySelectorAll(".flash").forEach(function (flash) {
    if (flash.classList.contains("flash--error")) return;
    var delay = flash.classList.contains("flash--warning") ? 12000 : 8000;
    window.setTimeout(function () {
      if (!document.body.contains(flash)) return;
      flash.style.transition = "opacity .3s ease";
      flash.style.opacity = "0";
      window.setTimeout(function () {
        flash.remove();
      }, 300);
    }, delay);
  });

  /* ---------- Modale de confirmation ---------- */
  var modal = document.getElementById("confirmModal");
  if (modal) {
    var lastFocus = null;
    var modalForm = modal.querySelector("[data-confirm-form]");
    var modalFields = modal.querySelector("[data-confirm-fields]");
    var modalTitle = modal.querySelector(".modal__title");
    var modalText = modal.querySelector("[data-confirm-text]");
    var confirmLabel = modal.querySelector("[data-confirm-label]");
    var confirmButton = modal.querySelector("[data-confirm-form] button[type='submit']");

    function openModal(trigger, sourceForm) {
      lastFocus = document.activeElement;
      var title =
        trigger.getAttribute("data-confirm-title") ||
        (sourceForm && sourceForm.getAttribute("data-confirm-title")) ||
        "Confirmer cette action";
      var text =
        trigger.getAttribute("data-confirm-text") ||
        (sourceForm && sourceForm.getAttribute("data-confirm")) ||
        "Vérifiez les détails avant de continuer.";
      var label =
        trigger.getAttribute("data-confirm-label") ||
        (sourceForm &&
          sourceForm.querySelector("button[type='submit'], button:not([type])") &&
          sourceForm
            .querySelector("button[type='submit'], button:not([type])")
            .textContent.trim()) ||
        "Confirmer";

      if (modalTitle) modalTitle.textContent = title;
      if (modalText) modalText.textContent = text;
      if (confirmLabel) confirmLabel.textContent = label;
      if (modalForm && sourceForm) {
        modalForm.action = sourceForm.action;
        modalForm.method = sourceForm.method;
        if (modalFields) {
          modalFields.textContent = "";
          sourceForm
            .querySelectorAll("input[name], select[name], textarea[name]")
            .forEach(function (field) {
              if (field.name === "_token") return;
              if (
                (field.type === "checkbox" || field.type === "radio") &&
                !field.checked
              ) {
                return;
              }
              var hidden = document.createElement("input");
              hidden.type = "hidden";
              hidden.name = field.name;
              hidden.value = field.value;
              modalFields.appendChild(hidden);
            });
        }
      } else if (modalForm) {
        var action = trigger.getAttribute("data-confirm-action");
        if (action) modalForm.action = action;
      }

      body.classList.add("modal-open");
      modal.hidden = false;
      var focusable = modal.querySelector(
        "button, [href], input, select, textarea",
      );
      if (focusable) focusable.focus();
    }

    function closeModal() {
      modal.hidden = true;
      body.classList.remove("modal-open");
      if (lastFocus) lastFocus.focus();
    }

    document.querySelectorAll("[data-modal-open]").forEach(function (btn) {
      btn.addEventListener("click", function (e) {
        e.preventDefault();
        openModal(btn, null);
      });
    });

    modal.querySelectorAll("[data-modal-close]").forEach(function (el) {
      el.addEventListener("click", closeModal);
    });

    modal.addEventListener("keydown", function (e) {
      if (e.key === "Escape") {
        closeModal();
        return;
      }
      if (e.key === "Tab") {
        var items = modal.querySelectorAll(
          "button:not(:disabled), [href], input:not(:disabled), select:not(:disabled), textarea:not(:disabled)",
        );
        if (!items.length) return;
        var first = items[0];
        var last = items[items.length - 1];
        if (e.shiftKey && document.activeElement === first) {
          e.preventDefault();
          last.focus();
        } else if (!e.shiftKey && document.activeElement === last) {
          e.preventDefault();
          first.focus();
        }
      }
    });

    document.querySelectorAll("form[data-confirm]").forEach(function (form) {
      form.addEventListener("submit", function (event) {
        var message = form.getAttribute("data-confirm") || "Confirmer cette action ?";
        if (/supprimer|refuser|désactiver|corbeille/i.test(message)) {
          event.preventDefault();
          openModal(form, form);
          return;
        }
        if (!window.confirm(message)) event.preventDefault();
      });
    });
  }

  /* ---------- Retour en haut ---------- */
  document.querySelectorAll("[data-to-top]").forEach(function (link) {
    link.addEventListener("click", function (e) {
      e.preventDefault();
      window.scrollTo({ top: 0, behavior: "smooth" });
    });
  });

  /* ---------- Bouton « Page précédente » ---------- */
  document.querySelectorAll("[data-back]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      if (window.history.length > 1) window.history.back();
      else window.location.href = "/";
    });
  });

  /* ---------- Soumission unique (ex-data-once / ex-data-loading) ---------- */
  document.querySelectorAll("form[data-once]").forEach(function (form) {
    form.addEventListener("submit", function () {
      if (form.hasAttribute("data-confirm")) return;
      if (form.dataset.submitting === "true") return;
      form.dataset.submitting = "true";

      var button = form.querySelector("[data-loading]");
      if (button) {
        button.dataset.originalLabel = button.textContent;
        button.textContent = button.getAttribute("data-loading");
        button.setAttribute("aria-disabled", "true");
        window.setTimeout(function () {
          button.disabled = true;
        }, 0);
      }
    });
  });

  /* ---------- Cooldown de renvoi de l'e-mail de confirmation ---------- */
  document.querySelectorAll("form[data-resend-cooldown]").forEach(function (form) {
    var seconds = parseInt(form.getAttribute("data-resend-cooldown"), 10);
    var button = form.querySelector("button[type=submit]");
    var label = form.querySelector("[data-cooldown-label]");

    if (!button || !label || isNaN(seconds) || seconds <= 0) return;

    var hint = form.querySelector("[data-cooldown-hint]");
    var initialLabel = label.textContent;
    var remaining = seconds;

    var paint = function () {
      if (remaining > 0) {
        button.disabled = true;
        button.setAttribute("aria-disabled", "true");
        label.textContent = "Nouvel envoi dans " + remaining + " s";

        if (hint) {
          hint.hidden = false;
          hint.textContent =
            "Vous pourrez demander un nouvel e-mail dans " +
            remaining + " seconde" + (remaining > 1 ? "s" : "") + ".";
        }
      } else {
        button.disabled = false;
        button.removeAttribute("aria-disabled");
        label.textContent = initialLabel;

        if (hint) {
          hint.hidden = true;
          hint.textContent = "";
        }
      }
    };

    paint();

    var timer = window.setInterval(function () {
      remaining -= 1;
      if (remaining <= 0) window.clearInterval(timer);
      paint();
    }, 1000);
  });

})();
