(function (blocks, element, editor, i18n) {
    'use strict';
    var el = element.createElement, __ = i18n.__;
    blocks.registerBlockType('jh-wdp/pricing-table', {
        apiVersion: 3,
        title: __('Bulk pricing table', 'jh-woo-dynamic-pricing'),
        description: __('Displays eligible quantity discounts in the current product context.', 'jh-woo-dynamic-pricing'),
        icon: 'table-col-after',
        category: 'woocommerce',
        usesContext: ['postId', 'postType'],
        supports: {html: false},
        edit: function () {
            return el('div', editor.useBlockProps(), el('strong', null, __('Bulk pricing table', 'jh-woo-dynamic-pricing')), el('p', null, __('Live pricing appears on the storefront for eligible products and customers.', 'jh-woo-dynamic-pricing')));
        },
        save: function () { return null; }
    });
}(window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.i18n));
