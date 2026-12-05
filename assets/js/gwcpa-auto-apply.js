jQuery(function ($) {
    var isBlockCart = $('.wp-block-woocommerce-cart, .wp-block-woocommerce-checkout').length > 0;
    var timer;

    function getCartStore() {
        if (!window.wp || !window.wp.data || typeof window.wp.data.select !== 'function') {
            return null;
        }
        return window.wp.data.select('wc/store/cart') || null;
    }

    function updateStatus() {
        var coupons = [];
        if (isBlockCart) {
            var store = getCartStore();
            var cart = store && typeof store.getCartData === 'function' ? store.getCartData() : null;
            coupons = (cart && cart.coupons ? cart.coupons : []).map(function (coupon) { return String(coupon.code).toLowerCase(); });
        } else {
            $('.woocommerce-remove-coupon').each(function () {
                coupons.push(String($(this).attr('data-coupon') || '').toLowerCase());
            });
        }
        $('.gwcpa-apply-coupon-trigger').each(function () {
            var trigger = $(this);
            var code = String(trigger.attr('data-coupon-code') || '');
            var applied = coupons.indexOf(code.toLowerCase()) !== -1;
            if (!trigger.hasClass('gwcpa-loading')) {
                trigger.text(applied ? gwcpa_ajax_vars.applied_text : code);
            }
            trigger.toggleClass('gwcpa-applied', applied).attr('aria-disabled', applied ? 'true' : 'false');
        });
    }

    function scheduleStatus() {
        clearTimeout(timer);
        timer = setTimeout(updateStatus, 100);
    }

    function showError(trigger) {
        var status = trigger.closest('.gwcpa-banner-wrapper').find('.gwcpa-coupon-status');
        if (!status.length) {
            status = $('<p class="gwcpa-coupon-status" role="alert"></p>').appendTo(trigger.closest('.gwcpa-banner-wrapper'));
        }
        status.text(gwcpa_ajax_vars.error_text);
    }

    updateStatus();
    $(document.body).on('updated_cart_totals updated_checkout applied_coupon removed_coupon', scheduleStatus);
    if (isBlockCart && getCartStore() && typeof window.wp.data.subscribe === 'function') {
        window.wp.data.subscribe(scheduleStatus, 'wc/store/cart');
    }

    $(document.body).on('click', '.gwcpa-apply-coupon-trigger', function (event) {
        event.preventDefault();
        var trigger = $(this);
        var code = String(trigger.attr('data-coupon-code') || '');
        if (trigger.hasClass('gwcpa-loading') || trigger.hasClass('gwcpa-applied')) {
            return;
        }
        if (isBlockCart && (!getCartStore() || typeof window.wp.data.dispatch !== 'function')) {
            showError(trigger);
            return;
        }
        trigger.closest('.gwcpa-banner-wrapper').find('.gwcpa-coupon-status').remove();
        trigger.addClass('gwcpa-loading').attr('aria-busy', 'true').text(gwcpa_ajax_vars.applying_text);
        var request;
        if (isBlockCart) {
            request = Promise.resolve().then(function () {
                var actions = window.wp.data.dispatch('wc/store/cart');
                if (!actions || typeof actions.applyCoupon !== 'function') {
                    throw new Error('cart_store_unavailable');
                }
                return actions.applyCoupon(code);
            });
        } else {
            request = $.ajax({
                type: 'POST',
                url: gwcpa_ajax_vars.ajax_url,
                dataType: 'json',
                data: { action: 'gwcpa_apply_coupon', coupon_code: code, security: gwcpa_ajax_vars.nonce }
            }).then(function (response) {
                if (!response || !response.success) {
                    throw new Error('coupon_rejected');
                }
                $(document.body).trigger($('body').hasClass('woocommerce-cart') ? 'wc_update_cart' : 'update_checkout');
            });
        }
        Promise.resolve(request).catch(function () {
            showError(trigger);
        }).then(function () {
            trigger.removeClass('gwcpa-loading').attr('aria-busy', 'false');
            updateStatus();
        });
    });
});
