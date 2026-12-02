/**
 * Lumia Tech — Mejoras de UI no invasivas para el widget Lumia Chat.
 * - Agrega placeholder útil y chips de sugerencias rápidas reutilizando el submit nativo.
 * - Conecta los botones [data-lumia-open-chat] (portada y footer) al widget existente sin crear un segundo chatbot.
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

  function openExistingLumiaChat() {
    const floating = document.querySelector('[data-lumia-widget="floating"]');
    if (!floating) {
      return;
    }
    const fab = floating.querySelector(".lumia-chat-fab");
    const panel = floating.querySelector(".lumia-chat-panel");
    const input = floating.querySelector(".lumia-chat-input");

    if (panel && panel.hidden && fab) {
      fab.click();
    } else if (input) {
      input.focus();
    }
  }

  document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll("[data-lumia-widget]").forEach(enhanceWidget);

    document.querySelectorAll("[data-lumia-open-chat]").forEach(function (btn) {
      btn.addEventListener("click", function () {
        openExistingLumiaChat();
      });
    });
  });
})();
