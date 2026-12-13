<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Frontend;

use App\Services\Frontend\FeedDataProvider;
use Cycle\Database\DatabaseInterface;
use Cycle\Database\Query\DeleteQuery;
use Cycle\Database\Query\InsertQuery;
use Cycle\Database\Query\SelectQuery;
use Cycle\Database\StatementInterface;
use PHPUnit\Framework\TestCase;
use PrestoWorld\Modules\Schema\PostRepository;

class FeedDataProviderTest extends TestCase
{
    public function testFeedUsesSocialPostsWhenAvailable(): void
    {
        $db = $this->createMock(DatabaseInterface::class);
        $db->method('hasTable')->willReturn(true);
        
        $query = $this->createMock(SelectQuery::class);
        $query->method('from')->willReturnSelf();
        $query->method('where')->willReturnSelf();
        $query->method('orderBy')->willReturnSelf();
        $query->method('limit')->willReturnSelf();
        $query->method('fetchAll')->willReturn([
            [
                'id' => 1,
                'external_id' => 'social-test-1',
                'user_name' => 'BookOwl',
                'user_avatar' => 'https://example.com/avatar.jpg',
                'content' => '<p>Hello World</p>',
                'type' => 'status',
                'images' => '[]',
                'payload' => '{"books":[]}',
                'like_count' => 5,
                'comment_count' => 2,
                'share_count' => 1,
                'created_at' => time() - 600,
            ],
        ]);
        
        $db->method('select')->willReturn($query);
        
        $repo = $this->createMock(PostRepository::class);
        $provider = new FeedDataProvider($repo, $db);
        
        $feed = $provider->feed(3);
        
        $this->assertNotEmpty($feed);
        $this->assertSame('social-test-1', $feed[0]['id']);
        $this->assertSame('BookOwl', $feed[0]['author']['name']);
        $this->assertSame('Hello World', $feed[0]['content']);
        $this->assertSame(5, $feed[0]['stats']['likes']);
        $this->assertSame(2, $feed[0]['stats']['commentsCount']);
    }
    
    public function testFeedStripsHtmlTags(): void
    {
        $db = $this->createMock(DatabaseInterface::class);
        $db->method('hasTable')->willReturn(true);
        
        $query = $this->createMock(SelectQuery::class);
        $query->method('from')->willReturnSelf();
        $query->method('where')->willReturnSelf();
        $query->method('orderBy')->willReturnSelf();
        $query->method('limit')->willReturnSelf();
        $query->method('fetchAll')->willReturn([
            [
                'id' => 2,
                'external_id' => 'social-test-2',
                'user_name' => 'Test',
                'user_avatar' => '',
                'content' => '<p>Test content</p><div>More</div>',
                'type' => 'status',
                'images' => '[]',
                'payload' => '{}',
                'like_count' => 0,
                'comment_count' => 0,
                'share_count' => 0,
                'created_at' => time(),
            ],
        ]);
        
        $db->method('select')->willReturn($query);
        
        $repo = $this->createMock(PostRepository::class);
        $provider = new FeedDataProvider($repo, $db);
        
        $feed = $provider->feed(1);
        
        $this->assertSame('Test contentMore', $feed[0]['content']);
    }
    
    public function testFeedMapsSocialPostFields(): void
    {
        $db = $this->createMock(DatabaseInterface::class);
        $db->method('hasTable')->willReturn(true);
        
        $query = $this->createMock(SelectQuery::class);
        $query->method('from')->willReturnSelf();
        $query->method('where')->willReturnSelf();
        $query->method('orderBy')->willReturnSelf();
        $query->method('limit')->willReturnSelf();
        $query->method('fetchAll')->willReturn([
            [
                'id' => 3,
                'external_id' => 'social-video-1',
                'user_name' => 'Sách & Cuộc Sống',
                'user_avatar' => 'https://example.com/avatar2.jpg',
                'content' => 'Review Sách',
                'type' => 'video',
                'images' => '["https://example.com/thumb.jpg"]',
                'media_url' => 'https://youtube.com/watch?v=test',
                'payload' => '{"subtitle":"Test subtitle"}',
                'like_count' => 342,
                'comment_count' => 86,
                'share_count' => 0,
                'created_at' => time() - 10800,
            ],
        ]);
        
        $db->method('select')->willReturn($query);
        
        $repo = $this->createMock(PostRepository::class);
        $provider = new FeedDataProvider($repo, $db);
        
        $feed = $provider->feed(1);

        $this->assertSame('social-video-1', $feed[0]['id']);
        $this->assertSame('video', $feed[0]['type']);
        $this->assertSame('https://youtube.com/watch?v=test', $feed[0]['media_url']);
        $this->assertSame('https://example.com/thumb.jpg', $feed[0]['thumbnail_url']);
        $this->assertSame('Test subtitle', $feed[0]['payload']['subtitle']);
    }

    public function testFeedWithBlocksInterleavesBookBlocksAfterEveryFourthPost(): void
    {
        $rows = [];
        for ($i = 1; $i <= 9; $i++) {
            $rows[] = [
                'id' => $i,
                'external_id' => 'social-block-' . $i,
                'user_name' => 'Reader ' . $i,
                'user_avatar' => '',
                'content' => 'Post ' . $i,
                'type' => 'status',
                'images' => '[]',
                'payload' => '{}',
                'like_count' => 0,
                'comment_count' => 0,
                'share_count' => 0,
                'created_at' => time() - ($i * 60),
            ];
        }

        $db = $this->createMock(DatabaseInterface::class);
        $db->method('hasTable')->willReturn(true);

        $query = $this->createMock(SelectQuery::class);
        $query->method('from')->willReturnSelf();
        $query->method('where')->willReturnSelf();
        $query->method('orderBy')->willReturnSelf();
        $query->method('limit')->willReturnSelf();
        $query->method('fetchAll')->willReturn($rows);
        $db->method('select')->willReturn($query);

        $repo = $this->createMock(PostRepository::class);
        $provider = new FeedDataProvider($repo, $db);

        $items = $provider->feedWithBlocks(8, 0);

        // Blocks after global indexes 3 and 7 → item positions 4 and 9.
        $blockPositions = [];
        foreach ($items as $position => $item) {
            if (($item['type'] ?? '') === 'books_block') {
                $blockPositions[] = $position;
            }
        }
        $this->assertSame([4, 9], $blockPositions);

        $block = $items[4];
        $this->assertSame('Sách Mới & Nổi Bật', $block['title']);
        $this->assertNotEmpty($block['books']);
        $this->assertArrayHasKey('title', $block['books'][0]);
        $this->assertArrayHasKey('price', $block['books'][0]);

        // Blocks never advance pagination: raw post count is unchanged
        // (page limit 8 — socialFeedPosts stops at the limit).
        $postCount = count(array_filter(
            $items,
            static fn (array $item): bool => ($item['type'] ?? '') !== 'books_block',
        ));
        $this->assertSame(8, $postCount);
        $this->assertCount(10, $items);
    }

    public function testFeedWithBlocksAppendsSingleTailBlockOnShortLastPage(): void
    {
        $repo = $this->createMock(PostRepository::class);
        $provider = new FeedDataProvider($repo, null);

        // No DB → demo feed (3 posts): shorter than the page limit and no
        // block lands on index 3, so exactly ONE tail block is appended.
        $items = $provider->feedWithBlocks(8, 0);

        $this->assertCount(4, $items);
        $this->assertNotSame('books_block', $items[0]['type'] ?? 'status');
        $this->assertSame('books_block', $items[3]['type']);
        $this->assertNotEmpty($items[3]['books']);

        $blockCount = count(array_filter(
            $items,
            static fn (array $item): bool => ($item['type'] ?? '') === 'books_block',
        ));
        $this->assertSame(1, $blockCount);
    }

    public function testFeedByAuthorUsesDemoPostsOfThatAuthorOnly(): void
    {
        $provider = new FeedDataProvider(null, null);

        $feed = $provider->feed(8, 0, null, 'author-1');

        $this->assertCount(1, $feed);
        $this->assertSame('post-1', $feed[0]['id']);
        $this->assertSame('author-1', $feed[0]['author']['id']);
    }

    public function testFeedWithBlocksByAuthorSkipsBookBlocks(): void
    {
        $provider = new FeedDataProvider(null, null);

        $items = $provider->feedWithBlocks(8, 0, null, 'author-2');

        $this->assertCount(1, $items);
        $this->assertSame('post-2', $items[0]['id']);
    }

    public function testAuthorProfileForDemoAuthor(): void
    {
        $provider = new FeedDataProvider(null, null);

        $profile = $provider->authorProfile('author-1');

        $this->assertNotNull($profile);
        $this->assertSame('author-1', $profile['id']);
        $this->assertSame('Quán Sách Tri Thức', $profile['name']);
        $this->assertSame('Nhà sách uy tín', $profile['badge']);
        $this->assertSame(1, $profile['postCount']);
        $this->assertSame(0, $profile['followerCount']);
        $this->assertSame(0, $profile['followingCount']);
        $this->assertFalse($profile['isFollowing']);
        $this->assertFalse($profile['isSelf']);
        $this->assertCount(1, $profile['posts']);
        $this->assertSame(1, $profile['feedOffset']);
        $this->assertStringContainsString('photo-1544716278', $profile['cover']);
    }

    public function testAuthorProfileReturnsNullForUnknownAuthor(): void
    {
        $provider = new FeedDataProvider(null, null);

        $this->assertNull($provider->authorProfile('nope-xyz'));
    }

    public function testToggleFollowUnknownAuthorReturns404(): void
    {
        $provider = new FeedDataProvider(null, null);

        $result = $provider->toggleFollow('nope-xyz');

        $this->assertFalse($result['ok']);
        $this->assertSame(404, $result['status']);
    }

    public function testToggleFollowWithoutFollowsTableReturns503(): void
    {
        $provider = new FeedDataProvider(null, null);

        $result = $provider->toggleFollow('author-1');

        $this->assertFalse($result['ok']);
        $this->assertSame(503, $result['status']);
    }

    public function testFeedByAuthorFiltersSocialPostsByUserId(): void
    {
        $db = $this->createMock(DatabaseInterface::class);
        $db->method('hasTable')->willReturn(true);

        $query = $this->createMock(SelectQuery::class);
        $query->method('from')->willReturnSelf();
        $query->method('orderBy')->willReturnSelf();
        $query->method('limit')->willReturnSelf();

        $whereCalls = [];
        $query->method('where')->willReturnCallback(
            function (...$args) use (&$whereCalls, $query) {
                $whereCalls[] = $args;

                return $query;
            },
        );

        $query->method('fetchAll')->willReturn([
            [
                'id' => 'uuid-user7-1',
                'external_id' => 'social-user7-1',
                'user_id' => 'user-7',
                'user_name' => 'Tác Giả Bảy',
                'user_avatar' => '',
                'content' => 'Bài viết của user-7',
                'type' => 'status',
                'images' => '[]',
                'payload' => '{}',
                'like_count' => 0,
                'comment_count' => 0,
                'share_count' => 0,
                'created_at' => time() - 600,
            ],
        ]);
        $db->method('select')->willReturn($query);

        $repo = $this->createMock(PostRepository::class);
        $provider = new FeedDataProvider($repo, $db);

        $feed = $provider->feed(5, 0, null, 'user-7');

        $this->assertCount(1, $feed);
        $this->assertSame('user-7', $feed[0]['author']['id']);
        $this->assertContains(['status', 'published'], $whereCalls);
        $this->assertContains(['business_id', ''], $whereCalls);
        $this->assertContains(['user_id', 'user-7'], $whereCalls);
    }

    public function testAuthorProfileFromDatabaseAuthor(): void
    {
        $db = $this->createMock(DatabaseInterface::class);
        $db->method('hasTable')->willReturn(true);

        $statement = $this->createMock(StatementInterface::class);
        $statement->method('fetch')->willReturn($this->currentUserRow(9));

        $query = $this->selectQueryMock($statement);

        // fetchAll() call order inside authorProfile():
        // findAuthor, joined lookup, author feed, post count,
        // follower count, following count, currentFollowingIds.
        $query->method('fetchAll')->willReturnOnConsecutiveCalls(
            [[
                'user_id' => 'user-7',
                'user_name' => 'Tác Giả Bảy',
                'user_avatar' => 'https://example.com/seven.jpg',
            ]],
            [[
                'id' => 'user-7',
                'display_name' => 'Tác Giả Bảy',
                'username' => 'user7',
                'avatar_attachment' => null,
                'created_at' => '2026-01-15 10:00:00',
            ]],
            [[
                'id' => 'uuid-user7-1',
                'external_id' => 'social-user7-1',
                'user_id' => 'user-7',
                'user_name' => 'Tác Giả Bảy',
                'user_avatar' => 'https://example.com/seven.jpg',
                'content' => 'Bài viết của user-7',
                'type' => 'status',
                'images' => '["https://example.com/cover.jpg"]',
                'payload' => '{}',
                'like_count' => 0,
                'comment_count' => 0,
                'share_count' => 0,
                'created_at' => time() - 600,
            ]],
            [['id' => 'uuid-user7-1']],
            [['id' => 1], ['id' => 2], ['id' => 3]],
            [['id' => 4], ['id' => 5]],
            [['following_id' => 'user-7']],
        );
        $db->method('select')->willReturn($query);

        $repo = $this->createMock(PostRepository::class);
        $provider = new FeedDataProvider($repo, $db);

        $profile = $provider->authorProfile('user-7');

        $this->assertNotNull($profile);
        $this->assertSame('user-7', $profile['id']);
        $this->assertSame('Tác Giả Bảy', $profile['name']);
        $this->assertSame('https://example.com/seven.jpg', $profile['avatar']);
        $this->assertSame('https://example.com/cover.jpg', $profile['cover']);
        $this->assertSame('', $profile['bio']);
        $this->assertSame('Tham gia tháng 01/2026', $profile['joinedLabel']);
        $this->assertSame(1, $profile['postCount']);
        $this->assertSame(3, $profile['followerCount']);
        $this->assertSame(2, $profile['followingCount']);
        $this->assertTrue($profile['isFollowing']);
        $this->assertFalse($profile['isSelf']);
        $this->assertCount(1, $profile['posts']);
        $this->assertSame(1, $profile['feedOffset']);
    }

    public function testToggleFollowInsertsRowWhenNotFollowing(): void
    {
        $db = $this->createMock(DatabaseInterface::class);
        $db->method('hasTable')->willReturn(true);

        $statement = $this->createMock(StatementInterface::class);
        $statement->method('fetch')->willReturnOnConsecutiveCalls(
            $this->currentUserRow(5),
            false,
        );

        $query = $this->selectQueryMock($statement);
        $query->method('fetchAll')->willReturnOnConsecutiveCalls(
            [['id' => 1]],
        );
        $db->method('select')->willReturn($query);

        $inserted = null;
        $insert = $this->createMock(InsertQuery::class);
        $insert->expects($this->once())
            ->method('values')
            ->willReturnCallback(
                function (array $values) use (&$inserted, $insert) {
                    $inserted = $values;

                    return $insert;
                },
            );
        $db->method('insert')->willReturn($insert);

        $repo = $this->createMock(PostRepository::class);
        $provider = new FeedDataProvider($repo, $db);

        $result = $provider->toggleFollow('author-1');

        $this->assertTrue($result['ok']);
        $this->assertSame(200, $result['status']);
        $this->assertTrue($result['following']);
        $this->assertSame(1, $result['followers']);
        $this->assertSame('', $result['error']);

        $this->assertIsArray($inserted);
        $this->assertSame('5', $inserted['follower_id']);
        $this->assertSame('author-1', $inserted['following_id']);
        $this->assertSame('', $inserted['business_id']);
        $this->assertStringStartsWith('follow_', (string) $inserted['external_id']);
        $this->assertIsInt($inserted['created_at']);
        $this->assertGreaterThan(0, $inserted['created_at']);
    }

    public function testToggleFollowDeletesExistingRowWhenFollowing(): void
    {
        $db = $this->createMock(DatabaseInterface::class);
        $db->method('hasTable')->willReturn(true);

        $statement = $this->createMock(StatementInterface::class);
        $statement->method('fetch')->willReturnOnConsecutiveCalls(
            $this->currentUserRow(5),
            ['id' => 11],
        );

        $query = $this->selectQueryMock($statement);
        $query->method('fetchAll')->willReturnOnConsecutiveCalls(
            [],
        );
        $db->method('select')->willReturn($query);

        $delete = $this->createMock(DeleteQuery::class);
        $delete->method('where')->willReturnSelf();
        $delete->expects($this->once())->method('run')->willReturn(1);
        $db->method('delete')->willReturn($delete);
        $db->expects($this->never())->method('insert');

        $repo = $this->createMock(PostRepository::class);
        $provider = new FeedDataProvider($repo, $db);

        $result = $provider->toggleFollow('author-1');

        $this->assertTrue($result['ok']);
        $this->assertSame(200, $result['status']);
        $this->assertFalse($result['following']);
        $this->assertSame(0, $result['followers']);
    }

    public function testToggleFollowSelfReturns422(): void
    {
        $db = $this->createMock(DatabaseInterface::class);
        $db->method('hasTable')->willReturn(true);
        $db->expects($this->never())->method('insert');
        $db->expects($this->never())->method('delete');

        $statement = $this->createMock(StatementInterface::class);
        $statement->method('fetch')->willReturn($this->currentUserRow('author-1'));

        $query = $this->selectQueryMock($statement);
        $db->method('select')->willReturn($query);

        $repo = $this->createMock(PostRepository::class);
        $provider = new FeedDataProvider($repo, $db);

        $result = $provider->toggleFollow('author-1');

        $this->assertFalse($result['ok']);
        $this->assertSame(422, $result['status']);
        $this->assertStringContainsString('tự theo dõi', $result['error']);
    }

    public function testToggleFollowGuestReturns401(): void
    {
        $db = $this->createMock(DatabaseInterface::class);
        $db->method('hasTable')->willReturn(true);
        $db->expects($this->never())->method('insert');
        $db->expects($this->never())->method('delete');

        $statement = $this->createMock(StatementInterface::class);
        $statement->method('fetch')->willReturn(false);

        $query = $this->selectQueryMock($statement);
        $db->method('select')->willReturn($query);

        $repo = $this->createMock(PostRepository::class);
        $provider = new FeedDataProvider($repo, $db);

        $result = $provider->toggleFollow('author-1');

        $this->assertFalse($result['ok']);
        $this->assertSame(401, $result['status']);
        $this->assertStringContainsString('đăng nhập', $result['error']);
    }

    /**
     * Fluent SelectQuery mock: chainable builders return themselves and
     * run() hands back the given statement (Cycle's run() contract).
     */
    private function selectQueryMock(?StatementInterface $statement = null): SelectQuery
    {
        $query = $this->createMock(SelectQuery::class);
        $query->method('from')->willReturnSelf();
        $query->method('where')->willReturnSelf();
        $query->method('orderBy')->willReturnSelf();
        $query->method('limit')->willReturnSelf();
        if ($statement !== null) {
            $query->method('run')->willReturn($statement);
        }

        return $query;
    }

    /**
     * @return array{id: mixed, display_name: string, username: string, avatar_attachment: string}
     */
    private function currentUserRow(mixed $id): array
    {
        return [
            'id' => $id,
            'display_name' => 'Reader',
            'username' => 'reader',
            'avatar_attachment' => '',
        ];
    }
}
