/**
 * Tienda Lumia — Controlador accesible para Mega Menú (escritorio/móvil)
 * y panel desplegable de filtros del catálogo en móvil.
 */
(function () {
  "use strict";

  const MOBILE_BP = 921;

  function isMobileViewport() {
    return window.innerWidth <= MOBILE_BP;
  }

  /* ------------------------------------------------------------------------
     1. Mega Menú accesible (Hover/Click escritorio, Acordeón móvil, Teclado, Escape)
     ------------------------------------------------------------------------ */
  function initMegaMenus() {
    const megaItems = document.querySelectorAll(".lumia-has-mega");
    if (!megaItems.length) {
      return;
    }

    function setOpen(item, open) {
      const btn = item.querySelector(".lumia-mega-toggle");
      const panel = item.querySelector(".lumia-mega-panel");
      if (!btn || !panel) {
        return;
      }
      btn.setAttribute("aria-expanded", open ? "true" : "false");
      panel.hidden = !open;
      item.classList.toggle("is-mega-open", open);
    }

    function closeAll(exceptItem) {
      megaItems.forEach(function (item) {
        if (item !== exceptItem) {
          setOpen(item, false);
        }
      });
    }

    megaItems.forEach(function (item) {
      const btn = item.querySelector(".lumia-mega-toggle");
      const panel = item.querySelector(".lumia-mega-panel");
      if (!btn || !panel) {
        return;
      }

      let hoverTimer = null;

      btn.addEventListener("click", function (ev) {
        ev.preventDefault();
        ev.stopPropagation();
        const willOpen = panel.hidden;
        closeAll(item);
        setOpen(item, willOpen);
      });

      btn.addEventListener("keydown", function (ev) {
        if (ev.key === "ArrowDown") {
          ev.preventDefault();
          setOpen(item, true);
          const firstLink = panel.querySelector("a");
          if (firstLink) {
            firstLink.focus();
          }
        }
      });

      item.addEventListener("mouseenter", function () {
        if (isMobileViewport()) {
          return;
        }
        window.clearTimeout(hoverTimer);
        closeAll(item);
        setOpen(item, true);
      });

      item.addEventListener("mouseleave", function () {
        if (isMobileViewport()) {
          return;
        }
        hoverTimer = window.setTimeout(function () {
          setOpen(item, false);
        }, 160);
      });

      item.addEventListener("keydown", function (ev) {
        if (ev.key === "Escape" && !panel.hidden) {
          ev.preventDefault();
          setOpen(item, false);
          btn.focus();
        }
      });

      item.addEventListener("focusout", function (ev) {
        if (isMobileViewport()) {
          return;
        }
        if (!panel.hidden && ev.relatedTarget && !item.contains(ev.relatedTarget)) {
          setOpen(item, false);
        }
      });
    });

    // Cerrar al hacer clic fuera
    document.addEventListener("click", function (ev) {
      megaItems.forEach(function (item) {
        if (!item.contains(ev.target)) {
          setOpen(item, false);
        }
      });
    });
  }

  /* ------------------------------------------------------------------------
     2. Drawer desplegable de filtros en móvil
     ------------------------------------------------------------------------ */
  function initCatalogDrawer() {
    const trigger = document.querySelector(".lumia-mobile-filter-trigger");
    const drawer = document.getElementById("lumia-filter-drawer");
    const closeBtn = drawer ? drawer.querySelector(".lumia-sidebar-close") : null;
    const backdrop = document.querySelector(".lumia-filter-backdrop");

    if (!trigger || !drawer || !backdrop) {
      return;
    }

    function setDrawer(open) {
      drawer.classList.toggle("is-open", open);
      backdrop.hidden = !open;
      trigger.setAttribute("aria-expanded", open ? "true" : "false");
      document.body.style.overflow = open ? "hidden" : "";
      if (open && closeBtn) {
        closeBtn.focus();
      } else if (!open) {
        trigger.focus();
      }
    }

    trigger.addEventListener("click", function () {
      setDrawer(!drawer.classList.contains("is-open"));
    });

    if (closeBtn) {
      closeBtn.addEventListener("click", function () {
        setDrawer(false);
      });
    }

    backdrop.addEventListener("click", function () {
      setDrawer(false);
    });

    document.addEventListener("keydown", function (ev) {
      if (ev.key === "Escape" && drawer.classList.contains("is-open")) {
        setDrawer(false);
      }
    });
  }

  /* ------------------------------------------------------------------------
     3. Limpiar parámetros vacíos al enviar filtros (URLs limpias, sin conflictos)
     ------------------------------------------------------------------------ */
  function initFilterFormCleanup() {
    const form = document.querySelector(".lumia-filter-form");
    if (!form) {
      return;
    }

    form.addEventListener("submit", function () {
      const inputs = form.querySelectorAll("input");
      inputs.forEach(function (input) {
        if (input.type === "radio" || input.type === "checkbox") {
          if (input.checked && input.value === "") {
            input.disabled = true;
          }
          return;
        }
        if (input.value.trim() === "") {
          input.disabled = true;
        }
      });
    });
  }

  document.addEventListener("DOMContentLoaded", function () {
    initMegaMenus();
    initCatalogDrawer();
    initFilterFormCleanup();
  });
})();
