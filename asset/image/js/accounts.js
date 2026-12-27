(() => {
  const accountsKey = "patealawa_accounts";
  const legacyAccountKey = "patealawa_account";

  function normalizeIdentifier(value) {
    const identifier = String(value || "").trim();
    return identifier.includes("@")
      ? identifier.toLowerCase()
      : identifier.replace(/[^\d+]/g, "");
  }

  function getAccounts() {
    try {
      const savedAccounts = JSON.parse(localStorage.getItem(accountsKey) || "null");
      if (Array.isArray(savedAccounts)) return savedAccounts;

      const legacyAccount = JSON.parse(localStorage.getItem(legacyAccountKey) || "null");
      if (!legacyAccount || typeof legacyAccount !== "object") return [];

      const identifier = normalizeIdentifier(
        legacyAccount.identifier || legacyAccount.email || legacyAccount.phone
      );
      if (!identifier) return [];

      const migratedAccounts = [{
        ...legacyAccount,
        identifier,
        email: legacyAccount.email || (identifier.includes("@") ? identifier : ""),
        phone: legacyAccount.phone || (identifier.includes("@") ? "" : identifier)
      }];
      localStorage.setItem(accountsKey, JSON.stringify(migratedAccounts));
      return migratedAccounts;
    } catch {
      return [];
    }
  }

  function saveAccounts(accounts) {
    localStorage.setItem(accountsKey, JSON.stringify(accounts));
  }

  function findAccount(identifier) {
    const normalizedIdentifier = normalizeIdentifier(identifier);
    return getAccounts().find(account => normalizeIdentifier(
      account.identifier || account.email || account.phone
    ) === normalizedIdentifier);
  }

  window.PatealawaAccounts = { findAccount, getAccounts, normalizeIdentifier, saveAccounts };
})();
