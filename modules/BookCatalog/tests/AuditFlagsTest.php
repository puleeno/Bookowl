<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookCatalog\Tests;

use PrestoWorld\Modules\BookCatalog\Storage\BookCatalog\ProductMasterRepository;
use PrestoWorld\Modules\BookCatalog\Storage\BookCatalog\ProductAuthorRepository;
use PrestoWorld\Modules\BookCatalog\Storage\BookCatalog\ProductVariantRepository;
use PrestoWorld\Modules\BookCatalog\Storage\BookCatalog\ProductVariantOptionRepository;
use PrestoWorld\Modules\BookCatalog\Storage\BookCatalog\ChannelProductRepository;
use PrestoWorld\Modules\BookCatalog\Contracts\GroqClientInterface;
use PrestoWorld\Modules\BookCatalog\Services\AiAuditService;
use PrestoWorld\Modules\BookCatalog\Tests\RepositoryTestCase;
use PrestoWorld\Modules\BookCatalog\Tests\Headless\InMemoryGroqClient;

class AuditFlagsTest extends RepositoryTestCase
{
    protected const PREFIX = 'bookowl_';

    protected ProductMasterRepository $masters;
    protected ProductVariantRepository $variants;
    protected ProductVariantOptionRepository $variantOptions;
    protected ChannelProductRepository $channels;
    protected ProductAuthorRepository $authors;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTable(self::PREFIX . 'product_masters', function ($table): void {
            $table->string('business_id', 64);
            $table->string('external_id', 128);
            $table->string('sku', 64)->defaultValue('');
            $table->string('title', 255)->defaultValue('');
            $table->string('subtitle', 255)->nullable()->defaultValue(null);
            $table->text('authors')->nullable();
            $table->text('translators')->nullable();
            $table->string('publisher', 128)->nullable();
            $table->string('original_publisher', 128)->nullable();
            $table->integer('publication_year')->nullable();
            $table->string('isbn_13', 20)->nullable()->defaultValue(null);
            $table->string('isbn_10', 20)->nullable()->defaultValue(null);
            $table->string('issn', 20)->nullable();
            $table->string('qd_xb', 64)->nullable();
            $table->string('xn_dk_xb', 64)->nullable();
            $table->string('language', 8)->defaultValue('vi');
            $table->integer('page_count')->nullable();
            $table->string('dimensions', 64)->nullable();
            $table->string('weight', 32)->nullable();
            $table->string('binding_type', 32)->nullable();
            $table->string('cover_image', 512)->nullable();
            $table->text('cover_images')->nullable();
            $table->text('table_of_contents')->nullable();
            $table->text('description')->nullable();
            $table->text('description_short')->nullable();
            $table->text('tags')->nullable();
            $table->text('categories')->nullable();
            $table->text('subject_codes')->nullable();
            $table->string('slug', 255)->nullable();
            $table->string('meta_title', 255)->nullable();
            $table->text('meta_description')->nullable();
            $table->text('meta_keywords')->nullable();
            $table->string('status', 32)->defaultValue('draft');
            $table->text('payload')->nullable();
            $table->boolean('ai_audit')->defaultValue(false);
            $table->boolean('manual_audit')->defaultValue(false);
            $table->bigInteger('created_at');
            $table->bigInteger('updated_at');
            $table->bigInteger('published_at')->nullable()->defaultValue(null);
            $table->index(['business_id', 'external_id']);
        });

        $this->masters = new ProductMasterRepository($this->db, self::PREFIX);
        $this->variants = new ProductVariantRepository($this->db, self::PREFIX);
        $this->variantOptions = new ProductVariantOptionRepository($this->db, self::PREFIX);
        $this->channels = new ChannelProductRepository($this->db, self::PREFIX);
        $this->authors = new ProductAuthorRepository($this->db, self::PREFIX);
    }

    public function test_ai_audit_default_false(): void
    {
        $this->masters->save('biz1', [
            'external_id' => 'P1',
            'title' => 'Test Book',
        ]);

        $found = $this->masters->find('biz1', 'P1');

        $this->assertArrayHasKey('ai_audit', $found);
        $this->assertArrayHasKey('manual_audit', $found);
        $this->assertFalse((bool) $found['ai_audit']);
        $this->assertFalse((bool) $found['manual_audit']);
    }

    public function test_ai_audit_can_be_set_true(): void
    {
        $this->masters->save('biz1', [
            'external_id' => 'P1',
            'title' => 'Test Book',
            'ai_audit' => true,
        ]);

        $found = $this->masters->find('biz1', 'P1');

        $this->assertTrue((bool) $found['ai_audit']);
    }

    public function test_manual_audit_can_be_set_true(): void
    {
        $this->masters->save('biz1', [
            'external_id' => 'P1',
            'title' => 'Test Book',
            'manual_audit' => true,
        ]);

        $found = $this->masters->find('biz1', 'P1');

        $this->assertTrue((bool) $found['manual_audit']);
    }

    public function test_manual_audit_takes_precedence_over_ai(): void
    {
        $this->masters->save('biz1', [
            'external_id' => 'P1',
            'title' => 'Test Book',
            'manual_audit' => true,
        ]);

        $service = $this->makeService(new InMemoryGroqClient(['ok' => true, 'text' => '{}']));

        $result = $service->processPending('biz1', 10);

        $this->assertSame(0, $result['processed']);
    }

    public function test_ai_audit_skips_already_processed(): void
    {
        $this->masters->save('biz1', [
            'external_id' => 'P1',
            'title' => 'Test Book',
            'ai_audit' => true,
        ]);

        $service = $this->makeService(new InMemoryGroqClient(['ok' => true, 'text' => '{}']));

        $result = $service->processPending('biz1', 10);

        $this->assertSame(0, $result['processed']);
    }

    public function test_ai_audit_processes_when_not_flagged(): void
    {
        $this->masters->save('biz1', [
            'external_id' => 'P1',
            'title' => 'Test Book',
        ]);

        $groq = new InMemoryGroqClient(['ok' => true, 'text' => '{"title": "Corrected Title"}']);
        $service = $this->makeService($groq);

        $result = $service->processPending('biz1', 10);

        $this->assertSame(1, $result['processed']);

        $found = $this->masters->find('biz1', 'P1');
        $this->assertTrue((bool) $found['ai_audit']);
    }

    public function test_ai_audit_service_is_configured(): void
    {
        $groq = new InMemoryGroqClient(['ok' => true, 'text' => '{}']);
        $service = $this->makeService($groq);

        $this->assertTrue($service->isConfigured());
    }

    public function test_ai_audit_fails_when_groq_not_ok(): void
    {
        $this->masters->save('biz1', [
            'external_id' => 'P1',
            'title' => 'Test Book',
        ]);

        $groq = new InMemoryGroqClient(['ok' => false, 'text' => null]);
        $service = $this->makeService($groq);

        $result = $service->processPending('biz1', 10);

        $this->assertSame(1, $result['failed']);
    }

    private function makeService(InMemoryGroqClient $groq): AiAuditService
    {
        return new AiAuditService(
            $groq,
            $this->masters,
            $this->variants,
            $this->variantOptions,
            $this->channels,
            $this->authors,
        );
    }
}