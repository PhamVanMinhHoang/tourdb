<?php

namespace Vietiso\Core\SEOTool\Sitemap;

use Vietiso\Core\Database\Model\Builder;

interface Sitemapable
{
    public function toSitemapTag(): Url;

    public static function sitemapQuery(Builder $builder): void;
}