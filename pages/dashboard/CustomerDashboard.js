
/*
 * individual: 70%
 * AI Assistance: 30%
 *
 * Implemented the dashboard sidebar interactions,
 * including opening and closing the mobile navigation menu,
 * AI assistance was used for closing the sidebar after selecting a navigation link,
 * and supporting the Escape key to close the menu., code review,
 * and debugging.
 */

document.addEventListener("DOMContentLoaded", function () {

    const menuToggle = document.getElementById("menuToggle");
    const dashboardSidebar = document.getElementById("dashboardSidebar");



    if (menuToggle && dashboardSidebar) {

        menuToggle.addEventListener("click", function () {

            dashboardSidebar.classList.toggle("open");

        });

    }



    if (dashboardSidebar) {

        const navigationLinks = dashboardSidebar.querySelectorAll(".nav-link");

        navigationLinks.forEach(function (link) {

            link.addEventListener("click", function () {

                dashboardSidebar.classList.remove("open");

            });

        });

    }


    document.addEventListener("keydown", function (event) {

        if (event.key === "Escape" && dashboardSidebar) {

            dashboardSidebar.classList.remove("open");

        }

    });

});
