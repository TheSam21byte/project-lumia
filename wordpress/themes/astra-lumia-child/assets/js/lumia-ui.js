/**
 * Tienda Lumia — Mejoras de UI no invasivas para el widget Lumia Chat.
 * Agrega placeholder útil y chips de sugerencias rápidas reutilizando el
 * envío nativo del plugin lumia-chat sin modificar su lógica ni seguridad.
 */
(function () {
  "use strict";

  const uiCfg = window.AstraLumiaUI || {};
  const suggestions = Array.isArray(uiCfg.suggestions) ? uiCfg.suggestions : [];

  function enhanceWidget(root) {
    const form = root.querySelector(".lumia-chat-form");
    const input = root.querySelector(".lumia-chat-input");
    if (!form || !input) {
      return;
    }

    if (uiCfg.placeholder) {
      input.setAttribute("placeholder", uiCfg.placeholder);
    }

    if (suggestions.length === 0 || root.querySelector(".lumia-quick-chips")) {
      return;
    }

    const bar = document.createElement("div");
    bar.className = "lumia-quick-chips";
    bar.setAttribute("role", "group");
    bar.setAttribute("aria-label", "Sugerencias rápidas");

    suggestions.forEach(function (label) {
      const btn = document.createElement("button");
      btn.type = "button";
      btn.className = "lumia-quick-chip";
      btn.textContent = label;
      btn.addEventListener("click", function () {
        if (input.disabled) {
          return;
        }
        input.value = label;
        input.focus();
        if (typeof form.requestSubmit === "function") {
          form.requestSubmit();
        } else {
          form.dispatchEvent(new Event("submit", { bubbles: true, cancelable: true }));
        }
      });
      bar.appendChild(btn);
    });

    form.parentNode.insertBefore(bar, form);
  }

  document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll("[data-lumia-widget]").forEach(enhanceWidget);
  });
})();
