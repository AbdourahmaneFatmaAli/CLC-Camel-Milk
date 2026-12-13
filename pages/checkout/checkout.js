/*
 * Contribution:
 * individual: 70%
 * AI Assistance: 30%
 *
 * Implemented the checkout delivery method
 * selection and the logic for displaying and requiring
 * delivery address fields. AI assistance was used for
 * guidance, code review, and debugging.
 */
document.addEventListener("DOMContentLoaded", () => {

    const methods = document.querySelectorAll('[name="delivery_method"]');
    const fields = document.getElementById("delivery-fields");
    const address = document.getElementById("delivery_address");
    const city = document.getElementById("city");

    function updateDeliveryFields() {
        const delivery = document.querySelector(
            '[name="delivery_method"]:checked'
        ).value === "delivery";

        fields.style.display = delivery ? "block" : "none";

        address.required = delivery;
        city.required = delivery;
    }

    methods.forEach(method =>
        method.addEventListener("change", updateDeliveryFields)
    );

    updateDeliveryFields();

});
