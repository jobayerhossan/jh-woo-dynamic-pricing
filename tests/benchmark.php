<?php
require __DIR__ . '/../includes/Rules/Validator.php';
require __DIR__ . '/../includes/Pricing/Engine.php';
use JH\WooDynamicPricing\Rules\Validator;
use JH\WooDynamicPricing\Pricing\Engine;
$rules=array(); $items=array();
for($i=1;$i<=500;$i++) {
    $rules['rule'.$i]=Validator::normalize(array('name'=>'Rule '.$i,'enabled'=>true,'priority'=>$i,'target'=>'categories','categories'=>array($i%20+1),'tiers'=>array(array('min'=>2,'value'=>10))));
}
for($i=1;$i<=100;$i++) {
    $items['line'.$i]=array('product'=>$i,'variation'=>0,'categories'=>array($i%20+1),'tags'=>array(),'eligible'=>true,'base'=>199.0,'quantity'=>2);
}
$start=hrtime(true);
$result=Engine::calculate($rules,$items,array('logged'=>false,'roles'=>array()),time());
$elapsed=(hrtime(true)-$start)/1e6;
if(count($result)!==100 || $elapsed>5000) throw new RuntimeException('Large cart benchmark failed.');
printf("500 rules × 100 lines: %.2f ms; %d matching lines\n",$elapsed,count($result));
