"use strict";

window.PaTealawaCart = {
    async request(method, action, item) {
        return window.PatealawaApi.cartRequest(action, method, item);
    }
};
