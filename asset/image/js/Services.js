document.addEventListener("DOMContentLoaded", function () {

    /* =========================
       CART COUNT
    ========================= */

    const cartCount = document.getElementById("cartCount");

    function updateCartCount() {

        const cart =
            JSON.parse(localStorage.getItem(window.PatealawaStorage.key("patealawaCart"))) || [];

        let totalItems = 0;

        cart.forEach(function (item) {

            totalItems += Number(item.quantity) || 0;

        });

        if (cartCount) {

            cartCount.textContent = totalItems;

        }

    }


    /* =========================
       SERVICE CARD ANIMATION
    ========================= */

    const serviceCards =
        document.querySelectorAll(".service-card");


    if ("IntersectionObserver" in window) {

        const serviceObserver =
            new IntersectionObserver(function (entries, observer) {

                entries.forEach(function (entry) {

                    if (!entry.isIntersecting) {
                        return;
                    }

                    entry.target.classList.add("is-visible");

                    observer.unobserve(entry.target);

                });

            }, {
                threshold: 0.15
            });


        serviceCards.forEach(function (card, index) {

            card.style.transitionDelay =
                `${index * 100}ms`;

            serviceObserver.observe(card);

        });

    } else {

        serviceCards.forEach(function (card) {

            card.classList.add("is-visible");

        });

    }


    /* =========================
       CTA CLICK
    ========================= */

    const ctaButton =
        document.querySelector(".cta-button");

    const toast =
        document.getElementById("toast");


    if (ctaButton && toast) {

        ctaButton.addEventListener("click", function () {

            toast.textContent =
                "Opening the PaTealawa menu...";

            toast.classList.add("show");

            setTimeout(function () {

                toast.classList.remove("show");

            }, 1800);

        });

    }


    /* =========================
       START
    ========================= */

    updateCartCount();

});