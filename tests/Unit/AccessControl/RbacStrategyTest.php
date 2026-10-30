<?php

declare(strict_types=1);

namespace Tests\Unit\AccessControl;

use PHPUnit\Framework\TestCase;
use PrestoWorld\AccessControl\AccessControlManager;
use PrestoWorld\AccessControl\Contracts\AccessControlRepositoryInterface;
use PrestoWorld\AccessControl\Exception\PermissionNotFoundException;
use PrestoWorld\AccessControl\Exception\RoleNotFoundException;
use PrestoWorld\AccessControl\Rbac\RbacStrategy;

/**
 * In-memory repository cho unit test, không cần database.
 */
class MemoryAccessControlRepository implements AccessControlRepositoryInterface
{
    /** @var array<int, array{subject: string, role: string}> */
    public array $subjectRoles = [];
    /** @var array<int, array{role: string, permission: string}> */
    public array $rolePermissions = [];
    /** @var array<int, array{slug: string, name: string, description: string, resource: string}> */
    public array $permissions = [];
    /** @var array<int, array{slug: string, name: string, description: string}> */
    public array $roles = [];
    /** @var array<int, array{slug: string, name: string, description?: string, module: string}> */
    public array $dataResources = [];
    /** @var array<int, array{slug: string, name: string, description?: string, resource: string, module: string}> */
    public array $dataFeatures = [];
    /** @var array<int, array{slug: string, name: string, description?: string, module: string, feature?: string, resource?: string}> */
    public array $modulePermissions = [];
    /** @var array<int, array{slug: string, name: string, description?: string, module?: string, is_system: bool}> */
    public array $userGroups = [];
    /** @var array<int, array{group: string, role: string}> */
    public array $groupRoles = [];
    /** @var array<int, array{subject: string, group: string}> */
    public array $subjectGroups = [];
    /** @var array<int, array{module: string, role: string}> */
    public array $moduleRoles = [];
    /** @var array<int, array{module: string, feature: string}> */
    public array $moduleFeatures = [];

    /** @return array<int, array{subject: string, role: string}> */
    public function loadSubjectRoles(string $subject): array
    {
        if ($subject === '__all__') {
            return $this->subjectRoles;
        }

        return array_values(array_filter($this->subjectRoles, fn($r) => $r['subject'] === $subject));
    }

    /** @return array<int, array{role: string, permission: string}> */
    public function loadRolePermissions(string $roleSlug): array
    {
        return $this->rolePermissions;
    }

    /** @return array<int, array{slug: string, name: string, description: string, resource: string}> */
    public function loadPermissions(): array
    {
        return $this->permissions;
    }

    /** @return array<int, array{slug: string, name: string, description: string}> */
    public function loadRoles(): array
    {
        return $this->roles;
    }

    /**
     * @param array<string> $roles
     */
    public function saveSubjectRoles(string $subject, array $roles): void
    {
    }

    /**
     * @param array<string> $permissions
     */
    public function saveRolePermissions(string $roleSlug, array $permissions): void
    {
    }

    /**
     * @param array<string, mixed> $permission
     */
    public function savePermission(array $permission): void
    {
    }

    /**
     * @param array<string, mixed> $role
     */
    public function saveRole(array $role): void
    {
    }

    public function deletePermission(string $slug): void
    {
    }

    public function deleteRole(string $slug): void
    {
    }

    // ── Data Resources ──
    /**
     * @return array<int, array{slug: string, name: string, description?: string, module: string}>
     */
    public function loadDataResources(): array
    {
        return $this->dataResources;
    }

    /**
     * @param array<string, mixed> $resource
     */
    public function saveDataResource(array $resource): void
    {
    }

    public function deleteDataResource(string $slug): void
    {
    }

    // ── Data Features ──
    /**
     * @return array<int, array{slug: string, name: string, description?: string, resource: string, module: string}>
     */
    public function loadDataFeatures(string $resourceSlug = ''): array
    {
        return $this->dataFeatures;
    }

    /**
     * @param array<string, mixed> $feature
     */
    public function saveDataFeature(array $feature): void
    {
    }

    public function deleteDataFeature(string $slug): void
    {
    }

    // ── Module Permissions ──
    /**
     * @return array<int, array{slug: string, name: string, description?: string, module: string, feature?: string, resource?: string}>
     */
    public function loadModulePermissions(string $module = ''): array
    {
        return $this->modulePermissions;
    }

    /**
     * @param array<string, mixed> $permission
     */
    public function saveModulePermission(array $permission): void
    {
    }

    public function deleteModulePermission(string $slug): void
    {
    }

    // ── User Groups ──
    /**
     * @return array<int, array{slug: string, name: string, description?: string, module?: string, is_system: bool}>
     */
    public function loadUserGroups(string $module = ''): array
    {
        return $this->userGroups;
    }

    /**
     * @param array<string, mixed> $group
     */
    public function saveUserGroup(array $group): void
    {
    }

    public function deleteUserGroup(string $slug): void
    {
    }

    // ── Group → Role ──
    /**
     * @return array<int, array{group: string, role: string}>
     */
    public function loadGroupRoles(string $groupSlug = ''): array
    {
        return $this->groupRoles;
    }

    /**
     * @param array<string> $roles
     */
    public function saveGroupRoles(string $groupSlug, array $roles): void
    {
    }

    // ── Subject → Group ──
    /**
     * @return array<int, array{subject: string, group: string}>
     */
    public function loadSubjectGroups(string $subject): array
    {
        return array_values(array_filter($this->subjectGroups, fn($g) => $g['subject'] === $subject));
    }

    /**
     * @param array<string> $groups
     */
    public function saveSubjectGroups(string $subject, array $groups): void
    {
    }

    // ── Module → Role ──
    /**
     * @return array<int, array{module: string, role: string}>
     */
    public function loadModuleRoles(string $module = ''): array
    {
        return $this->moduleRoles;
    }

    public function saveModuleRole(string $module, string $roleSlug): void
    {
    }

    public function deleteModuleRole(string $module, string $roleSlug): void
    {
    }

    // ── Module → Feature ──
    /**
     * @return array<int, array{module: string, feature: string}>
     */
    public function loadModuleFeatures(string $module = ''): array
    {
        return $this->moduleFeatures;
    }

    public function saveModuleFeature(string $module, string $featureSlug): void
    {
    }

    public function deleteModuleFeature(string $module, string $featureSlug): void
    {
    }
}

class RbacStrategyTest extends TestCase
{
    protected RbacStrategy $rbac;
    protected MemoryAccessControlRepository $repo;

    protected function setUp(): void
    {
        $this->repo = new MemoryAccessControlRepository();
        $this->rbac = new RbacStrategy();
        $this->rbac->setRepository($this->repo);
        $this->rbac->initialize();
    }

    public function test_can_returns_allowed_when_subject_has_role_with_permission(): void
    {
        $this->rbac->createRole('editor', 'Editor', ['posts.edit', 'posts.read']);
        $this->rbac->assignRole('user-1', 'editor');

        $result = $this->rbac->can('user-1', 'posts.edit');

        $this->assertTrue($result['allowed']);
        $this->assertSame('rbac', $result['model']);
    }

    public function test_can_returns_false_when_subject_lacks_permission(): void
    {
        $this->rbac->createRole('subscriber', 'Subscriber', ['posts.read']);
        $this->rbac->assignRole('user-2', 'subscriber');

        $result = $this->rbac->can('user-2', 'posts.delete');

        $this->assertFalse($result['allowed']);
    }

    public function test_wildcard_permission_allows_all_actions(): void
    {
        $this->rbac->createRole('administrator', 'Administrator', ['*']);
        $this->rbac->assignRole('user-3', 'administrator');

        $this->assertTrue($this->rbac->can('user-3', 'anything.at.all')['allowed']);
    }

    public function test_get_subject_roles_returns_assigned_roles(): void
    {
        $this->rbac->createRole('author', 'Author', []);
        $this->rbac->createRole('editor', 'Editor', []);
        $this->rbac->assignRole('user-4', 'author');
        $this->rbac->assignRole('user-4', 'editor');

        $this->assertSame(['author', 'editor'], $this->rbac->getSubjectRoles('user-4'));
        $this->assertTrue($this->rbac->hasRole('user-4', 'author'));
        $this->assertFalse($this->rbac->hasRole('user-4', 'administrator'));
    }

    public function test_initialize_loads_groups_for_numeric_subject_ids(): void
    {
        $this->repo->subjectRoles[] = ['subject' => '1', 'role' => 'member'];
        $this->repo->subjectGroups[] = ['subject' => '1', 'group' => 'operators'];
        $this->repo->groupRoles[] = ['group' => 'operators', 'role' => 'root'];

        $rbac = new RbacStrategy();
        $rbac->setRepository($this->repo);
        $rbac->initialize();

        $this->assertTrue($rbac->hasRole('1', 'root'));
    }

    public function test_unassign_role_removes_it(): void
    {
        $this->rbac->createRole('editor', 'Editor', []);
        $this->rbac->assignRole('user-5', 'editor');
        $this->rbac->unassignRole('user-5', 'editor');

        $this->assertSame([], $this->rbac->getSubjectRoles('user-5'));
    }

    public function test_create_role_throws_if_exists(): void
    {
        $this->rbac->createRole('editor', 'Editor', []);

        $this->expectException(RoleNotFoundException::class);
        $this->rbac->createRole('editor', 'Editor Again', []);
    }

    public function test_grant_and_revoke_permission(): void
    {
        $this->rbac->createRole('editor', 'Editor', []);
        $this->rbac->grantPermission('editor', 'posts.edit');
        $this->rbac->assignRole('user-6', 'editor');

        $this->assertTrue($this->rbac->can('user-6', 'posts.edit')['allowed']);

        $this->rbac->revokePermission('editor', 'posts.edit');
        $this->assertFalse($this->rbac->can('user-6', 'posts.edit')['allowed']);
    }

    public function test_create_permission_and_list(): void
    {
        $this->rbac->createPermission('posts.edit', 'Sửa bài viết', 'Cho phép sửa bài', 'posts');

        $perms = $this->rbac->listPermissions();
        $this->assertCount(1, $perms);
        $this->assertSame('posts.edit', $perms[0]['slug']);
    }

    public function test_new_permissions_are_granted_to_root_role(): void
    {
        $this->rbac->createPermission('posts.read', 'Read posts');
        $this->rbac->createRole('root', 'Root', ['*']);
        $this->rbac->createPermission('posts.publish', 'Publish posts');
        $this->rbac->assignRole('root-user', 'root');

        $this->assertTrue($this->rbac->can('root-user', 'posts.read')['allowed']);
        $this->assertTrue($this->rbac->can('root-user', 'posts.publish')['allowed']);
    }

    public function test_delete_permission_removes_from_roles(): void
    {
        $this->rbac->createPermission('posts.edit', 'Sửa bài viết', '', 'posts');
        $this->rbac->createRole('editor', 'Editor', ['posts.edit']);
        $this->rbac->assignRole('user-7', 'editor');

        $this->assertTrue($this->rbac->can('user-7', 'posts.edit')['allowed']);

        $this->rbac->deletePermission('posts.edit');
        $this->assertFalse($this->rbac->can('user-7', 'posts.edit')['allowed']);
    }

    public function test_delete_role_removes_from_subjects(): void
    {
        $this->rbac->createRole('editor', 'Editor', ['posts.edit']);
        $this->rbac->assignRole('user-8', 'editor');

        $this->assertTrue($this->rbac->can('user-8', 'posts.edit')['allowed']);

        $this->rbac->deleteRole('editor');
        $this->assertFalse($this->rbac->can('user-8', 'posts.edit')['allowed']);
        $this->assertSame([], $this->rbac->getSubjectRoles('user-8'));
    }

    public function test_model_and_version(): void
    {
        $this->assertSame('rbac', $this->rbac->model());
        $this->assertSame('1.1.0', $this->rbac->version());
        $this->assertTrue($this->rbac->isReady());
    }

    public function test_actions_returns_map(): void
    {
        $this->rbac->createRole('editor', 'Editor', ['posts.edit', 'posts.read']);
        $this->rbac->assignRole('user-9', 'editor');

        $actions = $this->rbac->actions('user-9');
        $this->assertTrue($actions['posts.edit'] ?? false);
        $this->assertTrue($actions['posts.read'] ?? false);
    }

    public function test_unknown_subject_returns_empty(): void
    {
        $result = $this->rbac->can('nonexistent-user', 'posts.edit');
        $this->assertFalse($result['allowed']);
    }

    public function test_grant_permission_to_nonexistent_role_throws(): void
    {
        $this->expectException(RoleNotFoundException::class);
        $this->rbac->grantPermission('no-such-role', 'posts.edit');
    }
}
