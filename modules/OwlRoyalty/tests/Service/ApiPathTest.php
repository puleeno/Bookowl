<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty\Tests\Service;

use PrestoWorld\Modules\OwlRoyalty\Service\ApiPath;
use PrestoWorld\Modules\OwlRoyalty\Tests\TestCase;

final class ApiPathTest extends TestCase
{
    public function testGlobalNamespaceIsAlreadyCanonical(): void
    {
        $this->assertSame(
            ['owlroyalty', 'api', 'dashboard', 'site', 'cheephub'],
            ApiPath::canonicalSegments('/owlroyalty/api/dashboard/site/cheephub'),
        );
    }

    public function testSiteScopedPathFoldsOntoTheGlobalNamespace(): void
    {
        $this->assertSame(
            ['owlroyalty', 'api', 'dashboard', 'site', 'cheephub'],
            ApiPath::canonicalSegments('/bookpress/api/cheephub/owlroyalty/dashboard/site/cheephub'),
        );

        $this->assertSame(
            ['owlroyalty', 'api', 'gifts'],
            ApiPath::canonicalSegments('/bookpress/api/cheephub/owlroyalty/gifts'),
        );
    }

    public function testPathsOutsideTheApiNamespaceAreLeftAlone(): void
    {
        $this->assertSame(
            ['bookpress', 'api', 'cheephub', 'catalog', 'products'],
            ApiPath::canonicalSegments('/bookpress/api/cheephub/catalog/products'),
        );

        $this->assertSame(
            ['owlroyalty', 'api', 'royalties', 'or_1'],
            ApiPath::canonicalSegments('/owlroyalty/api/royalties/or_1/'),
        );
    }
}
