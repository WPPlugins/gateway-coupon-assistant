jQuery(function ($) {
    function triggerCartUpdate() {
        $(document.body).trigger('update_checkout');
        console.log('Payment method changed. Triggering checkout update.');
    }

    $(document.body).on('change', 'input[name="payment_method"]', triggerCartUpdate);
});