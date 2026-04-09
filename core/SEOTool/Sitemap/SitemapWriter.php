<?php

namespace Vietiso\Core\SEOTool\Sitemap;

class SitemapWriter
{
    protected int $countUrls = 0;

    protected int $currentFile = 0;

    protected $pointerResource = null;

    public function __construct(
        protected string $file,
        protected int $maxUrls,
        protected bool $pretty = false
    ) {}

    public function writeUrl(Url|array $url)
    {
        if (is_array($url)) {
            $url = Url::createFromArray($url);
        }

        if ($this->countUrls >= $this->maxUrls) {
            $this->closeFile();
            $this->countUrls = 0;
        }

        $buffer = '';
        if ($this->countUrls === 0) {
            $this->currentFile++;
            $this->createFile();
            $buffer = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\" xmlns:xhtml=\"http://www.w3.org/1999/xhtml\">";
        }

        $buffer .= $url->render($this->pretty);
        $this->write($buffer);
        $this->countUrls++;
    }

    protected function createFile(): void
    {
        $this->pointerResource = fopen($this->getIncrementedSitemapName($this->currentFile), 'wb');
    }

    protected function getIncrementedSitemapName(int $currentFile): string
    {
        $pathInfo = pathinfo($this->file);
        $dir = $pathInfo['dirname'];
        $filename = $pathInfo['filename'];
        $ext = isset($pathInfo['extension']) ? '.' . $pathInfo['extension'] : '';
        $newFilename = "{$filename}-{$currentFile}{$ext}";
        return rtrim($dir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $newFilename;
    }

    protected function closeFile(): void
    {
        if ($this->pointerResource) {
            if ($this->pretty) {
                $this->write("\n</urlset>");
            } else {
                $this->write("</urlset>");
            }
            fclose($this->pointerResource);
            $this->pointerResource = null;
        }
    }

    protected function write(string $buffer)
    {
        fwrite($this->pointerResource, $buffer);
    }

    public function close()
    {
        $this->closeFile();

        $oldFileName = $this->getIncrementedSitemapName($this->currentFile);
        rename($oldFileName, $this->file);
        // if ($this->currentFile == 1) {
        // } else {
        //     $sitemapIndex = new Index();
        //     for ($i = 1; $i <= $this->currentFile; $i++) {
        //         $sitemapIndex->writeSiteMap($this->getIncrementedSitemapName($i));
        //     }
        // }
    }

    public function __destruct()
    {
        if ($this->pointerResource !== null) {
            $this->closeFile();
        }
    }
}