"use strict";

window.PaTealawaCheckout = {
    async submit(order) {
        const result = await window.PatealawaApi.request("orders", "POST", order);
        return result.order;
    }
};
