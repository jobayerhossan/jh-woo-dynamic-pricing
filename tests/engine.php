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

// Release regression cases: role/schedule/target matching and malformed imports.
$rule = Validator::normalize(array('name'=>'Role offer','enabled'=>true,'customer'=>'roles','roles'=>array('customer'),'target'=>'tags','tags'=>array(5),'start'=>100,'end'=>200,'tiers'=>array(array('min'=>2,'value'=>25))));
$eligible = array('product'=>1,'variation'=>11,'categories'=>array(2),'tags'=>array(5),'eligible'=>true,'base'=>99.99,'quantity'=>2);
eq(Engine::calculate(array('a'=>$rule),array('line'=>$eligible),array('logged'=>false,'roles'=>array()),100),array());
eq(Engine::calculate(array('a'=>$rule),array('line'=>$eligible),array('logged'=>true,'roles'=>array('subscriber')),100),array());
eq(Engine::calculate(array('a'=>$rule),array('line'=>$eligible),array('logged'=>true,'roles'=>array('customer')),100)['line']['price'],74.99);
eq(Engine::calculate(array('a'=>$rule),array('line'=>$eligible),array('logged'=>true,'roles'=>array('customer')),200),array());
eq(Engine::price(100,'percent',100),0.0);
eq(Engine::price(12.345,'percent',10,3),11.111);
eq(Engine::price(99,'percent',15,0),84.0);
foreach (array(
    array('name'=>array('invalid')),
    array('name'=>'Bad','tiers'=>array(array('min'=>true,'value'=>10))),
    array('name'=>'Bad','tiers'=>array(array('min'=>1,'value'=>101))),
    array('name'=>'Bad','tiers'=>array(array('min'=>1,'value'=>INF))),
    array('name'=>'Bad','tiers'=>array(array('min'=>1,'value'=>-1))),
    array('name'=>'Bad','target'=>'products','products'=>array(1.5),'tiers'=>array(array('min'=>1,'value'=>10))),
    array('name'=>'Bad','products'=>range(1,501),'tiers'=>array(array('min'=>1,'value'=>10))),
) as $bad) {
    try { Validator::normalize($bad); throw new RuntimeException('Malformed rule accepted'); } catch (InvalidArgumentException $e) {}
}
echo "Release regression tests passed\n";
