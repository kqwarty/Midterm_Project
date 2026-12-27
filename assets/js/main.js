"use strict";

window.PaTealawa = window.PaTealawa || {};

window.PaTealawa.escapeHtml = function (value) {
    const element = document.createElement("span");
    element.textContent = String(value ?? "");
    return element.innerHTML;
};
