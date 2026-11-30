(function () {
  "use strict";

  const cfg = window.LumiaChatConfig || {};
  if (!cfg.endpoint) {
    return;
  }

  function getSessionId() {
    const storageKey = "lumia_chat_session_id";
    let sid = null;
    try {
      sid = window.sessionStorage.getItem(storageKey);
    } catch (_e) {
      sid = null;
    }
    if (!sid || !/^[a-zA-Z0-9_-]{4,128}$/.test(sid)) {
      const rand = Math.random().toString(36).slice(2, 10);
      sid = "lumia_" + Date.now().toString(36) + "_" + rand;
      try {
        window.sessionStorage.setItem(storageKey, sid);
      } catch (_e) {
        // Ignorar si sessionStorage no está disponible
      }
    }
    return sid;
  }

  function createMessageEl(text, type) {
    const el = document.createElement("div");
    el.className = "lumia-msg lumia-msg--" + type;
    el.textContent = text;
    return el;
  }

  function createProductCardsEl(products) {
    const wrapper = document.createElement("div");
    wrapper.className = "lumia-products";

    products.forEach(function (p) {
      const card = document.createElement("article");
      card.className = "lumia-product-card";

      const name = document.createElement("p");
      name.className = "lumia-product-name";
      name.textContent = p.nombre || "Producto";
      card.appendChild(name);

      const meta = document.createElement("div");
      meta.className = "lumia-product-meta";

      if (p.en_oferta && p.precio_oferta_pen) {
        if (p.precio_regular_pen) {
          const oldPrice = document.createElement("span");
          oldPrice.className = "lumia-price lumia-price--old";
          oldPrice.textContent = "S/ " + p.precio_regular_pen;
          meta.appendChild(oldPrice);
        }
        const salePrice = document.createElement("span");
        salePrice.className = "lumia-price lumia-price--sale";
        salePrice.textContent = "S/ " + p.precio_oferta_pen;
        meta.appendChild(salePrice);
      } else if (p.precio_pen) {
        const price = document.createElement("span");
        price.className = "lumia-price";
        price.textContent = "S/ " + p.precio_pen;
        meta.appendChild(price);
      }

      const stock = document.createElement("span");
      stock.className = "lumia-stock " + (p.en_stock ? "lumia-stock--in" : "lumia-stock--out");
      if (p.en_stock) {
        stock.textContent =
          typeof p.stock === "number" ? "En stock (" + p.stock + ")" : "Disponible";
      } else {
        stock.textContent = "Agotado";
      }
      meta.appendChild(stock);
      card.appendChild(meta);

      if (p.url && /^https?:\/\//i.test(p.url)) {
        const link = document.createElement("a");
        link.className = "lumia-product-link";
        link.href = p.url;
        link.textContent = "Ver ficha del producto →";
        card.appendChild(link);
      }

      wrapper.appendChild(card);
    });

    return wrapper;
  }

  function initWidget(root) {
    const messagesEl = root.querySelector(".lumia-chat-messages");
    const formEl = root.querySelector(".lumia-chat-form");
    const inputEl = root.querySelector(".lumia-chat-input");
    const sendBtn = root.querySelector(".lumia-chat-send");
    const fabBtn = root.querySelector(".lumia-chat-fab");
    const panelEl = root.querySelector(".lumia-chat-panel");
    const closeBtn = root.querySelector(".lumia-chat-close");

    if (!messagesEl || !formEl || !inputEl || !sendBtn) {
      return;
    }

    // Mensaje inicial de bienvenida
    messagesEl.appendChild(
      createMessageEl(
        cfg.welcomeMessage || "¡Hola! Soy Lumia. ¿En qué producto tecnológico te ayudo hoy?",
        "bot"
      )
    );

    function scrollToBottom() {
      messagesEl.scrollTop = messagesEl.scrollHeight;
    }

    function setPanelOpen(open) {
      if (!panelEl || !fabBtn) {
        return;
      }
      panelEl.hidden = !open;
      fabBtn.setAttribute("aria-expanded", open ? "true" : "false");
      if (open) {
        inputEl.focus();
        scrollToBottom();
      } else {
        fabBtn.focus();
      }
    }

    if (fabBtn && panelEl) {
      fabBtn.addEventListener("click", function () {
        setPanelOpen(panelEl.hidden);
      });
    }

    if (closeBtn && panelEl) {
      closeBtn.addEventListener("click", function () {
        setPanelOpen(false);
      });
    }

    root.addEventListener("keydown", function (ev) {
      if (ev.key === "Escape" && panelEl && !panelEl.hidden) {
        setPanelOpen(false);
      }
    });

    let sending = false;

    formEl.addEventListener("submit", async function (ev) {
      ev.preventDefault();
      if (sending) {
        return;
      }

      const text = inputEl.value.trim();
      if (!text) {
        return;
      }

      sending = true;
      inputEl.value = "";
      inputEl.disabled = true;
      sendBtn.disabled = true;

      messagesEl.appendChild(createMessageEl(text, "user"));
      const loadingEl = createMessageEl("Lumia está consultando la tienda...", "loading");
      messagesEl.appendChild(loadingEl);
      scrollToBottom();

      try {
        const resp = await fetch(cfg.endpoint, {
          method: "POST",
          credentials: "same-origin",
          headers: {
            "Content-Type": "application/json",
            "X-WP-Nonce": cfg.nonce || "",
          },
          body: JSON.stringify({
            session_id: getSessionId(),
            message: text,
          }),
        });

        const data = await resp.json().catch(function () {
          return {};
        });

        loadingEl.remove();

        if (!resp.ok) {
          const errMsg =
            (data && data.message) ||
            (resp.status === 429
              ? "Enviaste demasiados mensajes. Espera un minuto e intenta nuevamente."
              : "No pude procesar tu consulta en este momento. Intenta nuevamente.");
          messagesEl.appendChild(createMessageEl(errMsg, "error"));
        } else {
          messagesEl.appendChild(
            createMessageEl(data.reply || "No recibí respuesta del asistente.", "bot")
          );
          if (Array.isArray(data.products) && data.products.length > 0) {
            messagesEl.appendChild(createProductCardsEl(data.products));
          }
        }
      } catch (_err) {
        loadingEl.remove();
        messagesEl.appendChild(
          createMessageEl(
            "Error de conexión con la tienda. Verifica tu internet e intenta nuevamente.",
            "error"
          )
        );
      } finally {
        sending = false;
        inputEl.disabled = false;
        sendBtn.disabled = false;
        inputEl.focus();
        scrollToBottom();
      }
    });
  }

  document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll("[data-lumia-widget]").forEach(initWidget);
  });
})();
