<?php
// Isolated tests of update metadata, routing, caching and package integrity.
define('ABSPATH', __DIR__);
define('JH_WDP_VERSION', '1.1.0');
define('JH_WDP_FILE', __FILE__);
define('MINUTE_IN_SECONDS', 60);
define('HOUR_IN_SECONDS', 3600);
class WP_Error {
    public function __construct(public string $code, public string $message='') {}
}
function is_wp_error($v) { return $v instanceof WP_Error; }
function sanitize_textarea_field($v) { return strip_tags($v); }
function esc_html($v) { return htmlspecialchars($v, ENT_QUOTES); }
function esc_html__($v, $domain) { return esc_html($v); }
function __($v, $domain) { return $v; }
function wpautop($v) { return '<p>'.$v.'</p>'; }
function get_site_transient($key) { return $GLOBALS['cache'][$key] ?? false; }
function set_site_transient($key, $value, $ttl) { $GLOBALS['cache'][$key]=$value; $GLOBALS['ttl']=$ttl; }
function delete_site_transient($key) { unset($GLOBALS['cache'][$key]); }
function wp_safe_remote_get($url, $args) {
    $GLOBALS['requests'][]=$url;
    return $GLOBALS['response'];
}
function wp_remote_retrieve_response_code($response) { return $response['code']; }
function wp_remote_retrieve_body($response) { return json_encode($response['body']); }
function download_url($url, $timeout) {
    $file=tempnam(sys_get_temp_dir(), 'jh-wdp-');
    file_put_contents($file, $GLOBALS['download']);
    $GLOBALS['last_file']=$file;
    return $file;
}
function wp_delete_file($file) { unlink($file); }
require __DIR__.'/../includes/Core/Updater.php';
use JH\WooDynamicPricing\Core\Updater as U;
function check($ok, $name) { if (!$ok) throw new RuntimeException($name); }
$tag='v1.2.0';
$package=U::REPOSITORY.'/releases/download/'.$tag.'/'.U::ASSET;
$download='valid package bytes';
$release=['tag_name'=>$tag,'draft'=>false,'prerelease'=>false,'body'=>'<script>alert(1)</script> Notes', 'assets'=>[
    ['name'=>U::ASSET,'state'=>'uploaded','browser_download_url'=>$package,'digest'=>'sha256:'.hash('sha256',$download)]
]];
$parsed=U::normalize($release);
check($parsed['version']==='1.2.0' && $parsed['package']===$package,'valid release');
foreach (['draft'=>true,'prerelease'=>true,'tag_name'=>'v1.2.0-rc.1','assets'=>[]] as $key=>$value) {
    $bad=$release;$bad[$key]=$value;check(U::normalize($bad)===null,'invalid '.$key);
}
foreach (['digest'=>'sha256:bad','browser_download_url'=>'https://example.org/plugin.zip','state'=>'new','name'=>'source.zip'] as $key=>$value) {
    $bad=$release;$bad['assets'][0][$key]=$value;check(U::normalize($bad)===null,'invalid asset '.$key);
}
$header=['UpdateURI'=>U::REPOSITORY,'Version'=>'1.1.0'];
$response=['code'=>200,'body'=>$release];$requests=[];$cache=[];
check(U::update('unchanged',$header,'other/plugin.php')==='unchanged' && !$requests,'other plugins ignored');
check(U::update(false,$header,U::FILE)['version']==='1.2.0','update response');
check(U::update(false,$header,U::FILE)['package']===$package && count($requests)===1,'cached response');
$details=U::details(false,'plugin_information',(object)['slug'=>U::SLUG]);
check($details->version==='1.2.0' && !str_contains($details->sections['changelog'],'<script>'),'safe details');
U::clear_cache();$response=['code'=>403,'body'=>[]];
check(U::update(false,$header,U::FILE)===false && $ttl===900,'rate-limit failure cached');
U::clear_cache();$response=['code'=>200,'body'=>$release];
check(U::update(false,$header,U::FILE)['version']==='1.2.0','recovers after cache reset');
$extra=['plugin'=>U::FILE,'action'=>'update'];
check(U::verify_download(false,'https://example.org/plugin.zip',null,$extra)->code==='jh_wdp_update_source','unexpected URL rejected');
$file=U::verify_download(false,$package,null,$extra);
check(is_string($file) && file_get_contents($file)===$download,'verified single update');unlink($file);
$download='corrupt bytes';
check(U::verify_download(false,$package,null,['plugin'=>U::FILE])->code==='jh_wdp_update_checksum' && !file_exists($last_file),'bulk checksum failure deletes temp');
$download='valid package bytes';
$file=U::verify_download(false,$package,null,['plugin'=>U::FILE]);
check(is_string($file),'verified bulk update');unlink($file);
check(U::verify_download(false,'https://example.org/other.zip',null,['plugin'=>'another/plugin.php'])===false,'other downloads untouched');
echo "Updater tests passed: stable-only, canonical URL, cache backoff, safe details, single/bulk checksum and isolation.\n";
