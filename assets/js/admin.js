jQuery(function ($) {
    $('.gwcpa-color-picker').wpColorPicker();
    var tabs = $('.gwcpa-settings-wrap .nav-tab');
    tabs.on('click', function (event) {
        event.preventDefault();
        tabs.removeClass('nav-tab-active');
        $(this).addClass('nav-tab-active');
        $('.gwcpa-settings-wrap .tab-content').removeClass('active');
        $(this.hash).addClass('active');
    });
});
