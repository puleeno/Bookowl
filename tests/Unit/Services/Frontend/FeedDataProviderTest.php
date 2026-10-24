<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Frontend;

use App\Services\Frontend\FeedDataProvider;
use Cycle\Database\DatabaseInterface;
use Cycle\Database\Query\SelectQuery;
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
}
