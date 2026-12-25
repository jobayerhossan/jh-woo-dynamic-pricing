<?php
namespace JH\WooDynamicPricing\Core;
defined( 'ABSPATH' ) || exit;
final class Plugin {
    public static function boot(): void {
        (new \JH\WooDynamicPricing\Cart\Integration())->register();
        (new \JH\WooDynamicPricing\Admin\Screen())->register();
        (new \JH\WooDynamicPricing\Frontend\Display())->register();
    }
}
