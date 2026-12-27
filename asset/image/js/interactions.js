(() => {
    const currentScript = document.currentScript;
    if (currentScript && currentScript.src) {
        const stylesheet = document.createElement("link");
        stylesheet.rel = "stylesheet";
        stylesheet.href = new URL("../css/interactions.css", currentScript.src).href;
        document.head.appendChild(stylesheet);
    }

    const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    const revealSelector = "main > section, .product, .product-card, .feature, .service-card, .panel, .metric, .content-panel";

    async function loadStoreSettings() {
        const footer = document.querySelector("footer");
        const settingFields = document.querySelectorAll("[data-store-setting]");
        if (!footer && !settingFields.length) return;

        try {
            const response = await fetch("http://localhost:8000/api/v1/store/settings", {
                credentials: "include",
                headers: { Accept: "application/json" }
            });
            if (!response.ok) return;
            const result = await response.json();
            const settings = result.settings;
            if (!settings) return;

            settingFields.forEach(field => {
                const value = settings[field.dataset.storeSetting];
                if (typeof value === "string" && value.trim()) field.textContent = value;
            });

            const announcement = String(settings.announcement || "").trim();
            if (footer && announcement) {
                const banner = document.createElement("section");
                banner.className = "store-announcement";
                banner.setAttribute("aria-label", "Store announcement");
                const heading = document.createElement("strong");
                heading.textContent = "Announcement";
                const message = document.createElement("p");
                message.textContent = announcement;
                banner.append(heading, message);
                footer.before(banner);
            }
        } catch (error) {
            return;
        }
    }

    function initializeMotion() {
        void loadStoreSettings();
        document.body.classList.add("motion-enhanced");
        const revealObserver = !reducedMotion && "IntersectionObserver" in window
            ? new IntersectionObserver(entries => {
                entries.forEach(entry => {
                    if (!entry.isIntersecting) return;
                    entry.target.classList.add("motion-visible");
                    revealObserver.unobserve(entry.target);
                });
            }, { threshold: 0.08 })
            : null;

        function prepareReveal(root) {
            const candidates = [];
            if (root instanceof Element && root.matches(revealSelector)) candidates.push(root);
            if (root.querySelectorAll) candidates.push(...root.querySelectorAll(revealSelector));
            candidates.forEach((element, index) => {
                if (element.dataset.motionPrepared) return;
                element.dataset.motionPrepared = "true";
                element.classList.add("motion-card");
                if (reducedMotion || !revealObserver || getComputedStyle(element).animationName !== "none") {
                    return;
                }
                element.classList.add("motion-reveal");
                element.style.setProperty("--motion-delay", `${(index % 5) * 55}ms`);
                revealObserver.observe(element);
            });
        }

        prepareReveal(document);
        const contentObserver = new MutationObserver(records => {
            records.forEach(record => record.addedNodes.forEach(node => {
                if (node instanceof Element) prepareReveal(node);
            }));
        });
        contentObserver.observe(document.body, { childList: true, subtree: true });

        document.querySelectorAll("button, input[type='submit'], a.btn, a.button, .form-button").forEach(element => {
            element.classList.add("motion-action");
        });

        const header = document.querySelector("header");
        const nav = header && header.querySelector("nav");
        if (header && nav && nav.querySelectorAll("a").length) {
            header.classList.add("motion-responsive-nav");
            const toggle = document.createElement("button");
            toggle.type = "button";
            toggle.className = "motion-menu-toggle";
            toggle.textContent = "Menu";
            toggle.setAttribute("aria-label", "Toggle navigation");
            toggle.setAttribute("aria-expanded", "false");
            header.insertBefore(toggle, nav);
            toggle.addEventListener("click", () => {
                const open = toggle.getAttribute("aria-expanded") !== "true";
                toggle.setAttribute("aria-expanded", String(open));
                nav.classList.toggle("motion-nav-open", open);
            });
            nav.addEventListener("click", event => {
                if (!(event.target instanceof Element) || !event.target.closest("a")) return;
                toggle.setAttribute("aria-expanded", "false");
                nav.classList.remove("motion-nav-open");
            });

            const currentPath = window.location.pathname.replace(/\/+$/, "").toLowerCase();
            nav.querySelectorAll("a[href]").forEach(link => {
                const linkUrl = new URL(link.href, window.location.href);
                if (linkUrl.pathname.replace(/\/+$/, "").toLowerCase() === currentPath) {
                    link.classList.add("motion-current-link");
                    link.setAttribute("aria-current", "page");
                }
            });
        }

        const cartCount = document.getElementById("cartCount");
        if (cartCount) {
            new MutationObserver(() => {
                cartCount.classList.remove("motion-cart-pulse");
                void cartCount.offsetWidth;
                cartCount.classList.add("motion-cart-pulse");
            }).observe(cartCount, { childList: true, characterData: true, subtree: true });
        }

        const scrollButton = document.createElement("button");
        scrollButton.type = "button";
        scrollButton.className = "motion-scroll-top";
        scrollButton.textContent = "↑";
        scrollButton.setAttribute("aria-label", "Scroll to top");
        document.body.appendChild(scrollButton);
        scrollButton.addEventListener("click", () => {
            window.scrollTo({ top: 0, behavior: reducedMotion ? "auto" : "smooth" });
        });
        const updateScrollButton = () => {
            scrollButton.classList.toggle("motion-scroll-visible", window.scrollY > 420);
        };
        window.addEventListener("scroll", updateScrollButton, { passive: true });
        updateScrollButton();
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", initializeMotion, { once: true });
    } else {
        initializeMotion();
    }
})();
