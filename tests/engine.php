<?php
require __DIR__ . '/../includes/Rules/Validator.php';
require __DIR__ . '/../includes/Pricing/Engine.php';
use JH\WooDynamicPricing\Rules\Validator;
use JH\WooDynamicPricing\Pricing\Engine;
function eq( $actual, $expected ): void {
    if ( $actual !== $expected ) throw new RuntimeException( var_export( array( $actual, $expected ), true ) );
}
$r = Validator::normalize( array( 'name'=>'Bulk', 'enabled'=>true, 'tiers'=>array( array('min'=>3,'max'=>4,'value'=>10),array('min'=>5,'max'=>9,'value'=>15),array('min'=>10,'max'=>'','value'=>20) ) ) );
$item = array('product'=>1,'variation'=>0,'categories'=>array(2),'tags'=>array(),'eligible'=>true,'base'=>199.0);
$c = array('logged'=>false,'roles'=>array());
foreach ( array(1=>199.0, 2=>199.0, 3=>179.1, 4=>179.1, 5=>169.15, 9=>169.15, 10=>159.2) as $qty=>$price ) {
    $x=Engine::calculate(array('a'=>$r),array('line'=>$item+array('quantity'=>$qty)),$c,100);
    eq($x['line']['price']??199.0,$price);
}
eq(Engine::calculate(array('a'=>$r),array('line'=>$item+array('quantity'=>2)),$c,100),array());
eq(Engine::price(10,'amount',20),0.0);
eq(Engine::price(10,'price',15),10.0);
eq(Engine::price(10,'price',7),7.0);
eq(Engine::price(19.99,'percent',10),17.99);
$other=$r; $other['priority']=1; $other['tiers'][0]['value']=5.0;
eq(Engine::calculate(array('a'=>$r,'b'=>$other),array('line'=>$item+array('quantity'=>3)),$c,100)['line']['id'],'b');
eq(Engine::calculate(array('a'=>$r,'b'=>$other),array('line'=>$item+array('quantity'=>3)),$c,100,2,'best')['line']['id'],'a');
$r['exclude_categories']=array(2);
eq(Engine::calculate(array('a'=>$r),array('line'=>$item+array('quantity'=>3)),$c,100),array());
$r['exclude_categories']=array(); $r['mode']='rule';
eq(count(Engine::calculate(array('a'=>$r),array('x'=>$item+array('quantity'=>2),'y'=>$item+array('quantity'=>1)),$c,100)),2);
$r['start']=101; eq(Engine::status($r,100),'scheduled');
$r['end']=120; eq(Engine::status($r,120),'expired');
$r['start']=0; $r['end']=0; $r['customer']='logged';
eq(Engine::calculate(array('a'=>$r),array('line'=>$item+array('quantity'=>3)),$c,100),array());
try { Validator::normalize(array('name'=>'Bad','tiers'=>array(array('min'=>3,'max'=>5,'value'=>10),array('min'=>5,'value'=>10)))); throw new RuntimeException('Overlap accepted'); } catch ( InvalidArgumentException $e ) {}
echo "Engine tests passed\n";
