<?php

namespace Vietiso\Core\SEOTool\Sitemap;

class Index
{
    protected $pointerResource = null;

    public function __construct(string $file)
    {
        $this->pointerResource = fopen($file, 'wb');
    }

    public function writeSiteMap(string $file): void
    {
        $this->write("<sitemap>\n");
        $this->write("<loc>{$file}</loc>\n");
        $this->write("</sitemap>\n");
    }
}