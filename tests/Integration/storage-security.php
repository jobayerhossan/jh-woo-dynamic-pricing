<?php
// Only run against the isolated QA store.
if (!defined('WP_CLI') || !WP_CLI || get_bloginfo('name')!=='JH Pricing Test Store') throw new RuntimeException('Isolated test store required.');
use JH\WooDynamicPricing\Core\OptionStore;
use JH\WooDynamicPricing\Rules\Repository;
use JH\WooDynamicPricing\Rules\Validator;
$repo=new Repository();
$original=$repo->all();
$rule=Validator::normalize(array('name'=>'QA concurrency','enabled'=>false,'tiers'=>array(array('min'=>3,'value'=>10))));
$a=$original; $a['qa-a']=$rule; $b=$original; $b['qa-b']=$rule;
if(!$repo->save($a,$original)) throw new RuntimeException('Initial CAS failed.');
try {
    if($repo->save($b,$original)) throw new RuntimeException('Stale write accepted.');
    if($repo->all()!==$a) throw new RuntimeException('Concurrent rule lost.');
    $saved=get_option('jh_wdp_settings',array());
    $next=$saved; $next['heading']='QA CAS heading';
    if(!OptionStore::save('jh_wdp_settings',$next,$saved)) throw new RuntimeException('Settings CAS failed.');
    try { if(OptionStore::save('jh_wdp_settings',$saved,$saved)) throw new RuntimeException('Stale settings accepted.'); }
    finally { OptionStore::save('jh_wdp_settings',$saved,$next); }
} finally { $repo->save($original,$repo->all()); }
if(!WP_Block_Type_Registry::get_instance()->is_registered('jh-wdp/pricing-table')) throw new RuntimeException('Block not registered.');
WP_CLI::success('Atomic rule and settings writes reject stale snapshots; native block registered.');
