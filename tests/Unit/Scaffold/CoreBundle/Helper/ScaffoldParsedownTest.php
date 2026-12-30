<?php

declare(strict_types=1);

namespace App\Tests\Unit\Scaffold\CoreBundle\Helper;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Scaffold\CoreBundle\Helper\ScaffoldParsedown;
use Symfony\Component\AssetMapper\AssetMapperInterface;

#[CoversClass(ScaffoldParsedown::class)]
final class ScaffoldParsedownTest extends TestCase
{
    public function testHeadingsGetIdsAndAreListedForQuickLinks(): void
    {
        $parser = new ScaffoldParsedown($this->createStub(AssetMapperInterface::class));

        $html = $parser->parse("## The `deploy` files\n\n### Production secrets\n\n#### Not listed\n");

        self::assertStringContainsString('<h2 id="the-deploy-files">', $html);
        self::assertStringContainsString('<h3 id="production-secrets">', $html);
        self::assertStringContainsString('<h4>Not listed</h4>', $html);

        $sections = $parser->getHeaderSections();
        self::assertCount(1, $sections);
        self::assertSame('The deploy files', $sections[0]->title);
        self::assertSame('#the-deploy-files', $sections[0]->url);
        self::assertCount(1, $sections[0]->children);
        self::assertSame('#production-secrets', $sections[0]->children[0]->url);
    }

    public function testSubheadingBeforeAnyHeadingIsStillListed(): void
    {
        $parser = new ScaffoldParsedown($this->createStub(AssetMapperInterface::class));

        $parser->parse("### Orphan\n");

        self::assertSame('#orphan', $parser->getHeaderSections()[0]->url);
    }
}
