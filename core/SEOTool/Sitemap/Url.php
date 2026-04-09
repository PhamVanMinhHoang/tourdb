<?php

namespace Vietiso\Core\SEOTool\Sitemap;

use DateTime;

class Url
{
    protected array $languages = [];

    protected float $priority = 0.5;

    protected DateTime|int|null $lastModificationDate = null;

    protected ?Frequency $frequency = null;

    protected function __construct(protected string $loc) {}

    public static function create(string $loc): static
    {
        return new static($loc);
    }

    public static function createFromArray(array $array): static
    {
        $url = new static($array['loc']);
        if (isset($array['changefreq'])) {
            $url->frequency(
                $array['changefreq'] instanceof Frequency
                    ? $array['changefreq']
                    : Frequency::from($array['changefreq'])
            );
        }
        if (isset($array['priority'])) {
            $url->priority($array['priority']);
        }
        if (isset($array['lastmod'])) {
            $url->lastModificationDate($array['lastmod']);
        }

        if (isset($array['languages'])) {
            $url->languages($array['languages']);
        }
        return $url;
    }

    public function languages(iterable $languages): static
    {
        foreach ($languages as $langId => $link) {
            $this->languages[$langId] = $link;
        }
        return $this;
    }

    public function priority(float $priority): static
    {
        $this->priority = $priority;
        return $this;
    }

    public function lastModificationDate(\DateTime|int $lastModificationDate): static
    {
        $this->lastModificationDate = $lastModificationDate;
        return $this;
    }

    public function frequency(Frequency $frequency): static
    {
        $this->frequency = $frequency;
        return $this;
    }

    public function render(bool $prettry = false)
    {
        $segments = [
            'loc' => "<loc>{$this->loc}</loc>"
        ];
        if (is_int($this->lastModificationDate)) {
            $date = date('c', $this->lastModificationDate);
            $segments['lastmod'] = "<lastmod>$date</lastmod>";
        }

        if (is_object($this->lastModificationDate)) {
            $date = $this->lastModificationDate->format('c');
            $segments['lastmod'] = "<lastmod>$date</lastmod>";
        }

        if (!is_null($this->frequency)) {
            $segments['frequency'] = "<changefreq>{$this->frequency->value}</changefreq>";
        }

        $segments['priority'] = "<priority>{$this->priority}</priority>";

        $separator = '';
        $escapeSequences = '';
        if ($prettry) {
            $separator = "\n\t\t";
            $escapeSequences = "\n\t";
        }

        if (!empty($this->languages)) {
            $segments['languages'] = [];
            foreach ($this->languages as $langId => $link) {
                $segments['languages'][]= "<xhtml:link rel=\"alternate\" hreflang=\"$langId\" href=\"$link\" />";
            }

            $segments['languages'] = join($separator, $segments['languages']);
        }

        $content = join($separator, $segments);
        return "$escapeSequences<url>$separator$content$escapeSequences</url>";
    }
}