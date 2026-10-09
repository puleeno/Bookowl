<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Contracts;

interface RouteResolverInterface
{
    public function resolveBySiteId(string $siteId): ?array;

    public function resolveByDomain(string $domain): ?array;

    public function resolveByPath(string $path): ?array;

    public function getStoreUrl(string $subsiteId, string $path = ''): string;
}
