(function ($) {
    'use strict';
    function related(form, selector) {
        const id = form.attr('data-product_id') || form.find('[name=product_id]').val() || form.find('[name=add-to-cart]').val();
        const scope = form.closest('.product');
        let matches = form.find(selector);
        if (id && scope.length) matches = matches.add(scope.find(selector).filter(function () {
            return String($(this).attr('data-product-id')) === String(id);
        }));
        if (id && !scope.length) matches = matches.add($(selector).filter(function () {
            return String($(this).attr('data-product-id')) === String(id);
        }));
        return matches;
    }
    function highlight(form) {
        const qty = Number(form.find('input.qty').val() || 1);
        related(form, '.jh-wdp-tiers').find('.jh-wdp-tier').each(function () {
            const node = $(this), max = node.attr('data-max');
            const current = qty >= Number(node.attr('data-min')) && (max === '' || qty <= Number(max));
            node.toggleClass('is-current', current);
            if (current) node.attr('aria-current', 'true');
            else node.removeAttr('aria-current');
        });
    }
    $(document).on('input change', 'form.cart input.qty', function () { highlight($(this).closest('form.cart')); });
    $(document).on('found_variation', 'form.variations_form', function (event, variation) {
        related($(this), '.jh-wdp-variation').html(variation.jh_wdp_html || '');
        highlight($(this));
    });
    $(document).on('hide_variation reset_data', 'form.variations_form', function () { related($(this), '.jh-wdp-variation').empty(); });
    $(function () { $('form.cart').each(function () { highlight($(this)); }); });
}(jQuery));
