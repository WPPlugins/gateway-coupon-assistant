jQuery(function ($) {
    $(document.body).on('change', 'input[name="payment_method"]', function () {
        if (!$('.wp-block-woocommerce-checkout').length) {
            $(document.body).trigger('update_checkout');
        }
    });

    if (!$('.wp-block-woocommerce-checkout').length || !window.wp || !window.wp.data || typeof window.wp.data.select !== 'function' || typeof window.wp.data.subscribe !== 'function' || !window.wc || !window.wc.blocksCheckout || typeof window.wc.blocksCheckout.extensionCartUpdate !== 'function') {
        return;
    }

    var lastGateway;
    var pending = false;
    function syncGateway() {
        var store = window.wp.data.select('wc/store/payment');
        if (!store || typeof store.getActivePaymentMethod !== 'function') {
            return;
        }
        var gateway = store.getActivePaymentMethod();
        if (!gateway || gateway === lastGateway || pending) {
            return;
        }
        pending = true;
        lastGateway = gateway;
        window.wc.blocksCheckout.extensionCartUpdate({
            namespace: 'gateway-coupon-assistant',
            data: { payment_method: gateway }
        }).catch(function (error) {
            if (window.wc.wcBlocksData && window.wc.wcBlocksData.processErrorResponse) {
                window.wc.wcBlocksData.processErrorResponse(error);
            }
        }).finally(function () {
            pending = false;
            syncGateway();
        });
    }
    if (!window.wp.data.select('wc/store/payment')) {
        return;
    }
    window.wp.data.subscribe(syncGateway, 'wc/store/payment');
    syncGateway();
});
