"use strict";

window.PaTealawaMenu = {
    async products() {
        const result = await window.PatealawaApi.request("menu-products", "GET");
        return result.products || [];
    }
};
