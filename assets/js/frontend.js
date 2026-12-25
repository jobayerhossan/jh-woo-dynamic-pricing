(function ($) {
    'use strict';
    function highlight(form) {
        const qty = Number(form.find('input.qty').val() || 1);
        form.find('.jh-wdp-tier').each(function () {
            const node = $(this), max = node.attr('data-max');
            node.toggleClass('is-current', qty >= Number(node.attr('data-min')) && (max === '' || qty <= Number(max)));
        });
    }
    $(document).on('input change', 'form.cart input.qty', function () { highlight($(this).closest('form.cart')); });
    $(document).on('found_variation', 'form.variations_form', function (event, variation) {
        $(this).find('.jh-wdp-variation').html(variation.jh_wdp_html || '');
        highlight($(this));
    });
    $(document).on('hide_variation reset_data', 'form.variations_form', function () { $(this).find('.jh-wdp-variation').empty(); });
    $(function () { $('form.cart').each(function () { highlight($(this)); }); });
}(jQuery));
