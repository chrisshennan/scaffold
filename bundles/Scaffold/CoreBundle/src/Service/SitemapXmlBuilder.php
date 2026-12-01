<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Service;

use Scaffold\CoreBundle\DTO\SitemapUrl;
use XMLWriter;

final class SitemapXmlBuilder
{
    /**
     * @param list<SitemapUrl> $urls
     */
    public function build(array $urls): string
    {
        $writer = new XMLWriter();
        $writer->openMemory();
        $writer->startDocument('1.0', 'UTF-8');
        $writer->startElement('urlset');
        $writer->writeAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');

        foreach ($urls as $url) {
            $writer->startElement('url');
            $writer->writeElement('loc', $url->loc);

            if ($url->lastModified !== null) {
                $writer->writeElement('lastmod', $url->lastModified->format('Y-m-d'));
            }

            $writer->endElement();
        }

        $writer->endElement();
        $writer->endDocument();

        return $writer->outputMemory();
    }
}
