<?php
/**
 * Run ONLY on an isolated disposable test store using wp eval-file.
 * Creates fictional products and changes this plugin's rules/settings.
 */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || get_bloginfo( 'name' ) !== 'JH Pricing Test Store' ) {
    throw new RuntimeException( 'This smoke test requires the dedicated JH Pricing Test Store.' );
}
use JH\WooDynamicPricing\Rules\Validator;
use JH\WooDynamicPricing\Rules\Repository;
use JH\WooDynamicPricing\Core\Settings;

function expect_price( $key, float $expected ): void {
    $line = WC()->cart->get_cart_item( $key );
    $actual = (float) $line['data']->get_price();
    if ( abs( $actual - $expected ) > 0.001 ) throw new RuntimeException( "Expected {$expected}, got {$actual}" );
}
wp_set_current_user(0);
WC()->initialize_session();
WC()->initialize_cart();
WC()->cart->empty_cart();
update_option('jh_wdp_settings',Settings::defaults(),false);
$product = new WC_Product_Simple();
$product->set_name('Fictional Ceramic Mug');
$product->set_regular_price('199');
$product->set_status('publish');
$product->save();
$rule=Validator::normalize(array('name'=>'Smoke test bulk','enabled'=>true,'target'=>'products','products'=>array($product->get_id()),'tiers'=>array(array('min'=>3,'max'=>4,'value'=>10),array('min'=>5,'max'=>9,'value'=>15),array('min'=>10,'value'=>20))));
$repo=new Repository();
$repo->save(array('qa-smoke'=>$rule));
$key=WC()->cart->add_to_cart($product->get_id(),1);
if (!$key) throw new RuntimeException('Unable to add test product.');
foreach (array(1=>199.0,2=>199.0,3=>179.1,4=>179.1,5=>169.15,9=>169.15,10=>159.2) as $qty=>$expected) {
    WC()->cart->set_quantity($key,$qty);
    WC()->cart->calculate_totals();
    expect_price($key,$expected);
    WC()->cart->calculate_totals();
    expect_price($key,$expected);
}
WC()->cart->set_quantity($key,2);
expect_price($key,199.0);
WC()->cart->set_quantity($key,10);
expect_price($key,159.2);
$rule['enabled']=false;
$repo->save(array('qa-smoke'=>$rule));
WC()->cart->calculate_totals();
expect_price($key,199.0);
$rule['enabled']=true;
$repo->save(array('qa-smoke'=>$rule));
WC()->cart->calculate_totals();
expect_price($key,159.2);
$item=new WC_Order_Item_Product();
$line=WC()->cart->get_cart_item($key);
do_action('woocommerce_checkout_create_order_line_item',$item,$key,$line,new WC_Order());
if ($item->get_meta('_jh_wdp_rule_id')!=='qa-smoke') throw new RuntimeException('Order metadata missing.');
WC()->cart->empty_cart();
WP_CLI::success('Simple product thresholds, repeated calculations, quantity reduction, rule disable/enable, and checkout order item metadata passed.');
