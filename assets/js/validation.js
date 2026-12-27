"use strict";

window.PaTealawaValidation = {
    isEmail(value) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(String(value || "").trim());
    },
    isPhone(value) {
        return /^\+?\d{7,15}$/.test(String(value || "").replace(/[^\d+]/g, ""));
    }
};
