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

  // assets/ts/quote.ts
  var config = readConfig();
  if (config === null) {
    console.warn("woo-quote-request: missing or invalid dgwqrConfig");
  }
})();
