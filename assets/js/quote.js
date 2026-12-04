"use strict";
(() => {
  // assets/ts/config.ts
  var STRING_KEYS = [
    "added",
    "inQuote",
    "basketFull",
    "storageError",
    "empty",
    "product",
    "quantity",
    "remove",
    "removed",
    "required",
    "fixErrors",
    "sending",
    "success",
    "rateLimited",
    "serverError",
    "networkError"
  ];
  function isRecord(value) {
    return typeof value === "object" && value !== null && !Array.isArray(value);
  }
  function isStrings(value) {
    return isRecord(value) && STRING_KEYS.every((key) => typeof value[key] === "string");
  }
  function readConfig() {
    const config2 = window.dgwqrConfig;
    if (!isRecord(config2)) {
      return null;
    }
    const { restUrl, maxItems, maxQuantity, i18n } = config2;
    if (typeof restUrl !== "string" || typeof maxItems !== "number" || typeof maxQuantity !== "number" || !isStrings(i18n)) {
      return null;
    }
    return { restUrl, maxItems, maxQuantity, i18n };
  }
  function format(template, value) {
    return template.replace(/%[sd]/, () => String(value));
  }

  // assets/ts/basket.ts
  var STORAGE_KEY = "dgwqr_basket";
  var VERSION = 1;
  function isPositiveInteger(value) {
    return typeof value === "number" && Number.isInteger(value) && value >= 1;
  }
  function isBasketItem(value) {
    return isRecord(value) && isPositiveInteger(value.product_id) && isPositiveInteger(value.quantity) && typeof value.name === "string";
  }
  function load() {
    try {
      const raw = window.localStorage.getItem(STORAGE_KEY);
      if (raw === null) {
        return [];
      }
      const data = JSON.parse(raw);
      if (isRecord(data) && data.v === VERSION && Array.isArray(data.items)) {
        const items = data.items;
        return items.filter(isBasketItem);
      }
    } catch {
    }
    return [];
  }
  function save(items) {
    try {
      window.localStorage.setItem(STORAGE_KEY, JSON.stringify({ v: VERSION, items }));
      return true;
    } catch {
      return false;
    }
  }
  function add(items, productId, name, maxItems, maxQuantity) {
    if (items.some((item) => item.product_id === productId)) {
      return {
        ok: true,
        items: items.map(
          (item) => item.product_id === productId ? { ...item, quantity: Math.min(item.quantity + 1, maxQuantity) } : item
        )
      };
    }
    if (items.length >= maxItems) {
      return { ok: false };
    }
    return { ok: true, items: [...items, { product_id: productId, quantity: 1, name }] };
  }

  // assets/ts/button.ts
  function initButtons(config2) {
    const buttons = document.querySelectorAll(".dgwqr-add-to-quote");
    buttons.forEach((button) => {
      button.addEventListener("click", () => {
        const productId = Number(button.dataset.productId);
        if (!Number.isInteger(productId) || productId < 1) {
          return;
        }
        const name = button.dataset.productName ?? "";
        const status = button.closest(".dgwqr-quote")?.querySelector(".dgwqr-quote-status");
        const result = add(load(), productId, name, config2.maxItems, config2.maxQuantity);
        let message;
        if (!result.ok) {
          message = format(config2.i18n.basketFull, config2.maxItems);
        } else if (!save(result.items)) {
          message = config2.i18n.storageError;
        } else {
          message = `${config2.i18n.added} ${format(config2.i18n.inQuote, result.items.length)}`;
        }
        if (status) {
          status.textContent = message;
        }
      });
    });
  }

  // assets/ts/quote.ts
  var config = readConfig();
  if (config === null) {
    console.warn("woo-quote-request: missing or invalid dgwqrConfig");
  } else {
    initButtons(config);
  }
})();
