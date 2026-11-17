<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty\Storage\OwlRoyalty;

use PrestoWorld\Modules\OwlRoyalty\Contracts\PostLinkRepositoryInterface;

/**
 * owlroyalty_post_links ↔ bow_posts: which platform posts a royalty site
 * surfaces on its storefront home (the section renders client-side).
 */
final class PostLinkRepository extends AbstractRepository implements PostLinkRepositoryInterface
{
    public function getActivePosts(string $royaltyExternalId, int $limit): array
    {
        if ($royaltyExternalId === '' || $limit < 1) {
            return [];
        }

        $rows = $this->db->select('p.id, p.title, p.slug, p.excerpt, p.content, p.published_at, p.created_at')
            ->from($this->table('owlroyalty_post_links') . ' AS l')
            ->join('INNER', $this->table('posts'), 'p')
            ->on('p.id', 'l.post_id')
            ->where('l.royalty_external_id', $royaltyExternalId)
            ->where('l.is_active', 1)
            // Platform posts use type/status columns (not the WP-style
            // post_type/post_status names) — only live articles count.
            ->where('p.status', 'publish')
            ->where('p.type', 'post')
            ->orderBy('l.sort_order', 'ASC')
            ->orderBy('l.id', 'ASC')
            ->limit($limit)
            ->run()
            ->fetchAll();

        return is_array($rows) ? $rows : [];
    }
}
