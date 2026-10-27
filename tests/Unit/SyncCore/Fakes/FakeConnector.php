<?php

declare(strict_types=1);

namespace Tests\Unit\SyncCore\Fakes;

use PrestoWorld\Core\SyncCore\Domain\Contracts\PlatformConnectorInterface;
use PrestoWorld\Core\SyncCore\Domain\Dto\ResourceDefinition;
use PrestoWorld\Core\SyncCore\Domain\Dto\SyncScope;
use PrestoWorld\Core\SyncCore\Domain\Dto\SyncSettings;
use PrestoWorld\Core\SyncCore\Domain\Contracts\SyncObserverInterface;

/**
 * Minimal platform connector used by SyncEngine scope tests. Captures what
 * the engine passes to runInbound() so tests can assert that the scope and
 * the business id travel with the job.
 */
final class FakeConnector implements PlatformConnectorInterface
{
    /** @var array{resource: string, options: array<string, mixed>, settings: SyncSettings}|null */
    public ?array $lastRun = null;

    public ?object $lastObserver = null;

    public function __construct(
        private string $key = 'nhanh',
        private string $direction = 'inbound',
    ) {
    }

    public function key(): string
    {
        return $this->key;
    }

    public function label(): string
    {
        return 'Fake Connector';
    }

    public function icon(): string
    {
        return 'Plug';
    }

    /**
     * @return array<string, ResourceDefinition>
     */
    public function resources(): array
    {
        return [
            'products' => ResourceDefinition::fromArray([
                'key' => 'products',
                'label' => 'Sản phẩm',
                'direction' => $this->direction,
            ]),
        ];
    }

    public function settingsSchema(): array
    {
        return [];
    }

    /**
     * @return array<string, mixed>
     */
    public function defaultSettings(): array
    {
        return ['credentials' => ['app_id' => '', 'business_id' => '', 'access_token' => '']];
    }

    /**
     * @param array<string, mixed> $options
     */
    public function runInbound(
        string $resource,
        array $options,
        SyncSettings $settings,
        SyncObserverInterface $observer,
    ): int {
        $this->lastRun = [
            'resource' => $resource,
            'options' => $options,
            'settings' => $settings,
        ];
        $this->lastObserver = $observer;

        return 0;
    }

    /**
     * @param array<string, mixed> $options
     */
    public function runOutbound(
        string $resource,
        array $options,
        SyncSettings $settings,
        SyncObserverInterface $observer,
    ): int {
        return $this->runInbound($resource, $options, $settings, $observer);
    }

    /**
     * @param array<string, mixed> $item
     */
    public function resolveLocalId(string $resource, array $item, ?SyncScope $scope = null): ?string
    {
        return null;
    }

    /**
     * @param array<string, mixed> $settings
     *
     * @return array<string, mixed>
     */
    public function validateSettings(array $settings): array
    {
        return $settings;
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function testConnection(SyncSettings $settings): array
    {
        return ['ok' => true, 'message' => 'fake ok'];
    }
}
