<?php
if (!defined('WP_CLI') || !WP_CLI || get_bloginfo('name')!=='JH Pricing Test Store') throw new RuntimeException('Isolated test store required.');
wp_set_current_user(0); WC()->initialize_session(); WC()->initialize_cart(); WC()->cart->empty_cart();
update_option('woocommerce_calc_taxes','yes'); update_option('woocommerce_prices_include_tax','no'); update_option('woocommerce_tax_based_on','billing');
$rate=WC_Tax::_insert_tax_rate(array('tax_rate_country'=>'US','tax_rate_state'=>'','tax_rate'=>'10.0000','tax_rate_name'=>'QA Tax','tax_rate_priority'=>1,'tax_rate_compound'=>0,'tax_rate_shipping'=>0,'tax_rate_order'=>0,'tax_rate_class'=>''));
WC()->customer->set_billing_country('US'); WC()->customer->set_billing_state('OR'); WC()->customer->set_billing_postcode('97035');
$key=WC()->cart->add_to_cart(10,3); WC()->cart->calculate_totals();
$line=WC()->cart->get_cart_item($key);
if(abs((float)$line['line_subtotal']-537.30)>0.01 || abs((float)$line['line_subtotal_tax']-53.73)>0.01) throw new RuntimeException('Tax mismatch: '.json_encode(array($line['line_subtotal'],$line['line_subtotal_tax'])));
WC()->cart->empty_cart(); WC_Tax::_delete_tax_rate($rate); update_option('woocommerce_calc_taxes','no');
WP_CLI::success('10% tax on discounted subtotal: $537.30 + $53.73.');
