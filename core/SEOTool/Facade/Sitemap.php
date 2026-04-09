<?php

namespace Vietiso\Core\SEOTool\Facade;

use Vietiso\Core\Support\Facade;

/**
 * @method static \Vietiso\Core\SEOTool\Sitemap addStatic(\Vietiso\Core\SEOTool\Sitemap\Url $url)
 * @method static \Vietiso\Core\SEOTool\Sitemap addDynamic(string $model)
 * @method static void write()
 */
class Sitemap extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'sitemap';
    }
}
