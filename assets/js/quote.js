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
  function clear() {
    try {
      window.localStorage.removeItem(STORAGE_KEY);
    } catch {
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
  function remove(items, productId) {
    return items.filter((item) => item.product_id !== productId);
  }
  function setQuantity(items, productId, quantity, maxQuantity) {
    if (!Number.isInteger(quantity)) {
      return items;
    }
    const clamped = Math.min(Math.max(quantity, 1), maxQuantity);
    return items.map(
      (item) => item.product_id === productId ? { ...item, quantity: clamped } : item
    );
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

  // assets/ts/api.ts
  var DEFAULT_RETRY_AFTER = 3600;
  async function postQuote(url, payload) {
    let response;
    try {
      response = await fetch(url, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json"
        },
        credentials: "omit",
        body: JSON.stringify(payload)
      });
    } catch {
      return { kind: "offline" };
    }
    let body = null;
    try {
      body = await response.json();
    } catch {
    }
    if (response.status === 201 && isRecord(body) && typeof body.id === "number") {
      return { kind: "created", id: body.id };
    }
    if (response.status === 429) {
      const seconds = Number(response.headers.get("Retry-After"));
      return { kind: "rate_limited", retryAfter: seconds > 0 ? seconds : DEFAULT_RETRY_AFTER };
    }
    if (response.status === 400) {
      const fields = fieldErrors(body);
      if (Object.keys(fields).length > 0) {
        return { kind: "invalid", fields };
      }
    }
    return { kind: "failed" };
  }
  function fieldErrors(body) {
    if (!isRecord(body) || !isRecord(body.data)) {
      return {};
    }
    const params = body.data.params;
    if (Array.isArray(params)) {
      const names = params;
      return Object.fromEntries(
        names.filter((name) => typeof name === "string").map((name) => [name, ""])
      );
    }
    if (isRecord(params)) {
      return Object.fromEntries(
        Object.entries(params).filter(
          (entry) => typeof entry[1] === "string"
        )
      );
    }
    return {};
  }

  // assets/ts/form.ts
  var FIELD_KEYS = ["name", "email", "phone", "message"];
  function retryTime(seconds) {
    return new Date(Date.now() + seconds * 1e3).toLocaleTimeString(
      document.documentElement.lang || void 0,
      { hour: "2-digit", minute: "2-digit", hourCycle: "h23" }
    );
  }
  function initForm(root, config2) {
    const form = root.querySelector("#dgwqr-form");
    const submit = root.querySelector("#dgwqr-submit");
    const notice = root.querySelector("#dgwqr-notice");
    const heading = root.querySelector("#dgwqr-basket-title");
    const basketBox = root.querySelector("#dgwqr-basket");
    const itemsError = root.querySelector("#dgwqr-items-error");
    const basketStatus = root.querySelector("#dgwqr-basket-status");
    if (!(form instanceof HTMLFormElement) || !(submit instanceof HTMLButtonElement) || !(notice instanceof HTMLElement) || !(heading instanceof HTMLElement) || !(basketBox instanceof HTMLElement) || !(itemsError instanceof HTMLElement) || !(basketStatus instanceof HTMLElement)) {
      return;
    }
    const submitLabel = submit.textContent ?? "";
    let sending = false;
    const renderBasket = () => {
      const items = load();
      if (items.length === 0) {
        const empty = document.createElement("p");
        empty.textContent = config2.i18n.empty;
        basketBox.replaceChildren(empty);
        return;
      }
      const table = document.createElement("table");
      table.className = "shop_table dgwqr-basket-table";
      const headRow = table.createTHead().insertRow();
      for (const label of [config2.i18n.product, config2.i18n.quantity]) {
        const th = document.createElement("th");
        th.scope = "col";
        th.textContent = label;
        headRow.append(th);
      }
      const removeHeader = document.createElement("th");
      const removeLabel = document.createElement("span");
      removeHeader.scope = "col";
      removeLabel.className = "screen-reader-text";
      removeLabel.textContent = config2.i18n.remove;
      removeHeader.append(removeLabel);
      headRow.append(removeHeader);
      const tbody = table.createTBody();
      for (const item of items) {
        const row = tbody.insertRow();
        row.insertCell().textContent = item.name;
        const quantity = document.createElement("input");
        quantity.type = "number";
        quantity.min = "1";
        quantity.max = String(config2.maxQuantity);
        quantity.inputMode = "numeric";
        quantity.value = String(item.quantity);
        quantity.dataset.productId = String(item.product_id);
        quantity.setAttribute("aria-label", `${config2.i18n.quantity}: ${item.name}`);
        row.insertCell().append(quantity);
        const button = document.createElement("button");
        button.type = "button";
        button.className = "button-link dgwqr-remove";
        button.textContent = config2.i18n.remove;
        button.dataset.productId = String(item.product_id);
        button.setAttribute("aria-label", `${config2.i18n.remove}: ${item.name}`);
        row.insertCell().append(button);
      }
      basketBox.replaceChildren(table);
    };
    basketBox.addEventListener("change", (event) => {
      const input = event.target;
      if (!(input instanceof HTMLInputElement)) {
        return;
      }
      const productId = Number(input.dataset.productId);
      const items = setQuantity(load(), productId, input.valueAsNumber, config2.maxQuantity);
      const item = items.find((entry) => entry.product_id === productId);
      save(items);
      if (item) {
        input.value = String(item.quantity);
      }
    });
    basketBox.addEventListener("click", (event) => {
      const target = event.target;
      if (!(target instanceof Element)) {
        return;
      }
      const button = target.closest(".dgwqr-remove");
      if (!(button instanceof HTMLButtonElement)) {
        return;
      }
      const productId = Number(button.dataset.productId);
      const items = load();
      const index = items.findIndex((item) => item.product_id === productId);
      const removed = items[index];
      if (!removed) {
        return;
      }
      save(remove(items, productId));
      renderBasket();
      basketStatus.textContent = format(config2.i18n.removed, removed.name);
      const buttons = basketBox.querySelectorAll(".dgwqr-remove");
      const next = buttons[index] ?? buttons[buttons.length - 1];
      (next ?? heading).focus();
    });
    const showNotice = (text, type, focus) => {
      notice.textContent = text;
      notice.className = `dgwqr-notice dgwqr-notice--${type}`;
      if (focus) {
        notice.focus();
      }
    };
    const clearErrors = () => {
      for (const key of FIELD_KEYS) {
        root.querySelector(`#dgwqr-${key}`)?.removeAttribute("aria-invalid");
        const error = root.querySelector(`#dgwqr-${key}-error`);
        if (error) {
          error.textContent = "";
        }
      }
      itemsError.textContent = "";
      showNotice("", "error", false);
    };
    const showFieldErrors = (fields) => {
      let firstInvalid = null;
      for (const key of FIELD_KEYS) {
        const message = fields[key];
        if (message === void 0) {
          continue;
        }
        const control = root.querySelector(`#dgwqr-${key}`);
        const error = root.querySelector(`#dgwqr-${key}-error`);
        control?.setAttribute("aria-invalid", "true");
        if (error) {
          error.textContent = message || config2.i18n.required;
        }
        if (!firstInvalid) {
          firstInvalid = control;
        }
      }
      const itemsMessage = fields.items;
      if (itemsMessage !== void 0) {
        itemsError.textContent = itemsMessage || config2.i18n.required;
        if (!firstInvalid) {
          firstInvalid = heading;
        }
      }
      if (firstInvalid) {
        showNotice(config2.i18n.fixErrors, "error", false);
        firstInvalid.focus();
        return;
      }
      const general = Object.entries(fields).find(
        ([key]) => key !== "items" && !FIELD_KEYS.some((field) => field === key)
      );
      showNotice(general?.[1] || config2.i18n.serverError, "error", true);
    };
    const readPayload = () => {
      const data = new FormData(form);
      const text = (key) => {
        const value = data.get(key);
        return typeof value === "string" ? value.trim() : "";
      };
      return {
        name: text("dgwqr_name"),
        email: text("dgwqr_email"),
        phone: text("dgwqr_phone"),
        message: text("dgwqr_message"),
        items: load().map(({ product_id, quantity }) => ({ product_id, quantity })),
        website: text("website")
      };
    };
    const showResult = (result) => {
      switch (result.kind) {
        case "created":
          clear();
          form.reset();
          renderBasket();
          showNotice(format(config2.i18n.success, result.id), "success", true);
          break;
        case "invalid":
          showFieldErrors(result.fields);
          break;
        case "rate_limited":
          showNotice(format(config2.i18n.rateLimited, retryTime(result.retryAfter)), "error", true);
          break;
        case "failed":
          showNotice(config2.i18n.serverError, "error", true);
          break;
        case "offline":
          showNotice(config2.i18n.networkError, "error", true);
          break;
        default: {
          const unhandled = result;
          console.warn("woo-quote-request: unhandled result", unhandled);
        }
      }
    };
    const setSending = (on) => {
      sending = on;
      if (on) {
        submit.setAttribute("aria-disabled", "true");
        submit.textContent = config2.i18n.sending;
      } else {
        submit.removeAttribute("aria-disabled");
        submit.textContent = submitLabel;
      }
    };
    form.addEventListener("submit", async (event) => {
      event.preventDefault();
      if (sending) {
        return;
      }
      clearErrors();
      const payload = readPayload();
      setSending(true);
      const result = await postQuote(config2.restUrl, payload);
      setSending(false);
      showResult(result);
    });
    renderBasket();
  }

  // assets/ts/quote.ts
  var config = readConfig();
  if (config === null) {
    console.warn("woo-quote-request: missing or invalid dgwqrConfig");
  } else {
    initButtons(config);
    const root = document.querySelector(".dgwqr-form-wrap");
    if (root) {
      initForm(root, config);
    }
  }
})();
