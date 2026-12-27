(() => {
    const currentAccountKey = "patealawaCurrentAccount";

    window.PatealawaStorage = {
        key(name) {
            const identifier = localStorage.getItem(currentAccountKey);
            return identifier
                ? `${name}:${encodeURIComponent(identifier.trim().toLowerCase())}`
                : name;
        }
    };
})();
