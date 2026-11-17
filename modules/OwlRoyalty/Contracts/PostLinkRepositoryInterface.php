<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty\Contracts;

/**
 * Links between a royalty site and the platform posts (bow_posts) shown in
 * the storefront home's "Bài viết" section.
 */
interface PostLinkRepositoryInterface
{
    /**
     * Published posts linked to the royalty site, ordered for display.
     *
     * @return list<array<string, mixed>> rows of bow_posts (id, title, slug,
     *                                          excerpt, content, published_at, created_at)
     */
    public function getActivePosts(string $royaltyExternalId, int $limit): array;
}
