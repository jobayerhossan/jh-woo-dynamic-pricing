<?php
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || get_bloginfo('name') !== 'JH Pricing Test Store' ) throw new RuntimeException('Isolated test store required.');
use JH\WooDynamicPricing\Rules\Validator;
use JH\WooDynamicPricing\Rules\Repository;
use JH\WooDynamicPricing\Core\Settings;
wp_set_current_user(0);
WC()->initialize_session(); WC()->initialize_cart(); WC()->cart->empty_cart();
update_option('jh_wdp_settings',Settings::defaults(),false);
$parent=new WC_Product_Variable(); $parent->set_name('Fictional Everyday Tumbler'); $parent->set_status('publish');
$a=new WC_Product_Attribute(); $a->set_name('Color'); $a->set_options(array('Sage','Slate')); $a->set_visible(true); $a->set_variation(true);
$parent->set_attributes(array($a)); $parent->save();
$ids=array();
foreach(array('Sage','Slate') as $color){
    $v=new WC_Product_Variation(); $v->set_parent_id($parent->get_id()); $v->set_attributes(array('color'=>$color)); $v->set_regular_price('40'); $v->set_status('publish'); $v->save(); $ids[]=$v->get_id();
}
WC_Product_Variable::sync($parent->get_id());
$repo=new Repository(); $rules=$repo->all();
$rule=Validator::normalize(array('name'=>'Tumbler bundle','enabled'=>true,'target'=>'products','products'=>array($parent->get_id()),'mode'=>'parent','tiers'=>array(array('min'=>3,'value'=>15))));
$rules['qa-variants']=$rule; $repo->save($rules);
$one=WC()->cart->add_to_cart($parent->get_id(),1,$ids[0],array('attribute_color'=>'Sage'));
$two=WC()->cart->add_to_cart($parent->get_id(),2,$ids[1],array('attribute_color'=>'Slate'));
if (!$one||!$two) throw new RuntimeException('Could not add variations.');
WC()->cart->calculate_totals();
foreach(array($one,$two) as $key) if(abs((float)WC()->cart->get_cart_item($key)['data']->get_price()-34)>0.01) throw new RuntimeException('Combined variant quantities failed.');
WC()->cart->remove_cart_item($two); WC()->cart->calculate_totals();
if(abs((float)WC()->cart->get_cart_item($one)['data']->get_price()-40)>0.01) throw new RuntimeException('Removed variation did not restore price.');
WC()->cart->empty_cart();
WP_CLI::success('Combined variation quantities and restoration after removal passed. Product ID: '.$parent->get_id());
