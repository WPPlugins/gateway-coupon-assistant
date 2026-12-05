jQuery(function ($) {
    var emailField = $('#customer_email').closest('.form-field');
    var usernameField = $('#_gwcpa_allowed_usernames').closest('.form-field');
    if (emailField.length && usernameField.length) {
        usernameField.insertBefore(emailField);
    }

    $('#_gwcpa_allowed_usernames').selectWoo({
        width: '50%',
        placeholder: $('#_gwcpa_allowed_usernames').attr('data-placeholder'),
        minimumInputLength: 3,
        language: {
            inputTooShort: function (args) {
                var remaining = args.minimum - args.input.length;
                return remaining === 1 ? wc_enhanced_select_params.i18n_input_too_short_1 : wc_enhanced_select_params.i18n_input_too_short_n.replace('%qty%', remaining);
            },
            noResults: function () { return wc_enhanced_select_params.i18n_no_matches; },
            searching: function () { return wc_enhanced_select_params.i18n_searching; },
            errorLoading: function () { return wc_enhanced_select_params.i18n_searching; }
        },
        ajax: {
            url: gwcpa_user_search.url,
            dataType: 'json',
            delay: 300,
            data: function (params) {
                return { action: 'gwcpa_search_usernames', term: params.term, security: gwcpa_user_search.nonce };
            },
            processResults: function (data) { return data; }
        }
    });

    function toggleDiscountCapField() {
        $('.gwcpa_discount_cap_wrapper').toggle($('#discount_type').val() === 'percent');
    }
    toggleDiscountCapField();
    $('#discount_type').on('change', toggleDiscountCapField);
});
