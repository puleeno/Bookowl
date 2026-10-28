<?php

declare(strict_types=1);

namespace PrestoWorld\Core\SyncCore\Domain\Dto;

use PrestoWorld\Core\SyncCore\Domain\Enums\ScopeType;

/**
 * Value object describing which "slice" of the sync system a job/settings
 * row belongs to.
 *
 * - global  : site-wide credentials & data (admin flows, CLI) — the default.
 * - account : one Bookowl user account (scope_id = auth user_id).
 *
 * Scope travels through three channels:
 *  1. columns on sync_settings / sync_jobs / sync_mappings (persistence),
 *  2. job options['scope'] injected by SyncEngine at run time,
 *  3. this object, passed to connectors/pullers at run time.
 */
final class SyncScope
{
    public function __construct(
        public readonly ScopeType $type,
        public readonly string $id = '',
    ) {
    }

    public static function global(): self
    {
        return new self(ScopeType::GLOBAL, '');
    }

    public static function account(string $userId): self
    {
        return new self(ScopeType::ACCOUNT, (string) $userId);
    }

    public function isGlobal(): bool
    {
        return $this->type === ScopeType::GLOBAL;
    }

    public function isAccount(): bool
    {
        return $this->type === ScopeType::ACCOUNT;
    }

    /**
     * True when both scopes address the same slice of data.
     */
    public function isSame(SyncScope $other): bool
    {
        return $this->type === $other->type && $this->id === $other->id;
    }

    /**
     * @return array{type: string, id: string}
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type->value,
            'id' => $this->id,
        ];
    }

    /**
     * @param array<string, mixed>|null $data
     */
    public static function fromArray(?array $data): self
    {
        $type = (string) ($data['type'] ?? ScopeType::GLOBAL->value);
        $id = (string) ($data['id'] ?? '');

        if ($type !== ScopeType::ACCOUNT->value || $id === '') {
            return self::global();
        }

        return self::account($id);
    }

    /**
     * Rebuild the scope stored in a job's options by SyncEngine::run().
     *
     * @param array<string, mixed> $options
     */
    public static function fromOptions(array $options): self
    {
        $scope = $options['scope'] ?? null;

        if (is_array($scope)) {
            return self::fromArray($scope);
        }

        return self::global();
    }
}
