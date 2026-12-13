/*
 * Contribution:
 * individual: 0%
 * AI Assistance: 100%
 *
 * AI assistance was used to implement the mobile navigation toggle,
 * including the menu button's aria-expanded state and the navigation
 * menu's open and close behavior.
 */
document.addEventListener("DOMContentLoaded", function () {

    const menuToggle = document.getElementById("menuToggle");
    const navigation = document.getElementById("mainNavigation");

    // Mobile navigation
    if (menuToggle && navigation) {

        menuToggle.addEventListener("click", function () {

            const isExpanded =
                menuToggle.getAttribute("aria-expanded") === "true";

            menuToggle.setAttribute(
                "aria-expanded",
                String(!isExpanded)
            );

            navigation.classList.toggle("is-open");

        });

    }

});
