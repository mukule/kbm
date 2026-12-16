<?php

namespace App\Controllers;

use App\Models\RoleModel;
use App\Models\UserModel;

/**
 * Manage Roles (System menu). Route permissions, as in merishaw-sims:
 *   roles.view, roles.create, roles.edit, roles.delete
 *
 * Guards:
 *   - You can only grant permissions you hold yourself, and only edit or delete
 *     roles whose permissions you hold in full (no privilege escalation).
 *   - You cannot change the permissions of your own role (no self-lockout).
 *   - Super Admin always has every permission; its switches are locked.
 *   - Built-in (system) roles cannot be deleted and their type is fixed.
 *   - A role that still has users cannot be deleted.
 *
 * Permissions themselves are defined in code (PermissionSeeder) because routes
 * and views refer to them by key; this screen only assigns them to roles.
 */
class RoleController extends BaseController
{
    private const PER_PAGE = 10;

    private RoleModel $roles;

    public function __construct()
    {
        $this->roles = model(RoleModel::class);
    }

    public function index()
    {
        $filters = ['search' => trim((string) $this->request->getGet('search'))];

        $roles = $this->roles->getRolesQuery($filters)->paginate(self::PER_PAGE);
        $pager = $this->roles->pager;

        foreach ($roles as &$role) {
            $role['manageable'] = $this->canManage($role);
        }
        unset($role);

        return view('roles/index', [
            'title'       => 'Manage Roles',
            'roles'       => $roles,
            'filters'     => $filters,
            'pager'       => $pager,
            'pagerOffset' => ($pager->getCurrentPage() - 1) * self::PER_PAGE,
        ]);
    }

    public function add()
    {
        if ($this->request->getMethod() === 'POST') {
            if (! $this->validate($this->rules())) {
                return redirect()->back()->withInput()->with('error', $this->validator->getErrors());
            }

            $label = trim((string) $this->request->getPost('name'));
            $key   = $this->machineName($label);

            if ($key === '' || $this->roles->findByName($key)) {
                return redirect()->back()->withInput()->with('error', 'A role with that name already exists.');
            }

            $roleId = (int) $this->roles->insert([
                'name'        => $key,
                'label'       => $label,
                'description' => $this->request->getPost('description') ?: null,
                'is_staff'    => $this->request->getPost('is_staff') === '0' ? 0 : 1,
                'is_system'   => 0,
            ]);

            if (! $roleId) {
                return redirect()->back()->withInput()->with('error', 'Failed to create role in database.');
            }

            $this->roles->syncPermissions($roleId, $this->allowedSelection([]));

            return redirect()->to('/roles')->with('success', 'Role created successfully.');
        }

        return view('roles/role_form', $this->formData(null, []));
    }

    public function edit($id)
    {
        $role = $this->roles->find((int) $id);

        if (! $role || ! $this->canManage($role)) {
            return redirect()->to('/roles')->with('error', 'Role not found or not manageable by you.');
        }

        if ($this->request->getMethod() === 'POST') {
            if (! $this->validate($this->rules())) {
                return redirect()->back()->withInput()->with('error', $this->validator->getErrors());
            }

            $update = [
                'label'       => trim((string) $this->request->getPost('name')),
                'description' => $this->request->getPost('description') ?: null,
            ];

            if (! (int) $role['is_system']) {
                $update['is_staff'] = $this->request->getPost('is_staff') === '0' ? 0 : 1;
            }

            if (! $this->roles->update($role['id'], $update)) {
                return redirect()->back()->withInput()->with('error', 'Failed to update role in database.');
            }

            if ($this->permissionsLocked($role) === null) {
                $current = $this->roles->permissionIds((int) $role['id']);
                $this->roles->syncPermissions((int) $role['id'], $this->allowedSelection($current));
            }

            return redirect()->to('/roles')->with('success', 'Role updated successfully. Changes apply to its users immediately.');
        }

        return view('roles/role_form', $this->formData($role, $this->roles->permissionIds((int) $role['id'])));
    }

    public function delete($id)
    {
        $role = $this->roles->find((int) $id);

        if (! $role || ! $this->canManage($role)) {
            return redirect()->to('/roles')->with('error', 'Role not found or not manageable by you.');
        }

        if ((int) $role['is_system']) {
            return redirect()->to('/roles')->with('error', 'Built-in roles cannot be deleted.');
        }

        $users = model(UserModel::class)->where('role_id', $role['id'])->countAllResults();
        if ($users > 0) {
            return redirect()->to('/roles')->with('error', "Move the {$users} user(s) with this role to another role before deleting it.");
        }

        $this->roles->delete($role['id']); // role_permissions rows cascade

        return redirect()->to('/roles')->with('success', 'Role deleted successfully.');
    }

    // ------------------------------------------------------------------

    private function rules(): array
    {
        return [
            'name'          => 'required|min_length[3]|max_length[100]',
            'description'   => 'permit_empty|max_length[255]',
            'permissions.*' => 'permit_empty|is_natural_no_zero',
        ];
    }

    private function formData(?array $role, array $selected): array
    {
        return [
            'title'       => $role ? 'Edit Role Permissions' : 'Create New Role',
            'action'      => $role ? 'edit' : 'add',
            'role'        => $role,
            'permissions' => $this->roles->allPermissions(),
            'selected'    => $selected,
            'grantable'   => service('authz')->permissions(),    // keys the current user may switch
            'lockNote'    => $role ? $this->permissionsLocked($role) : null, // non-null => all switches locked
        ];
    }

    /** Why this role's permissions cannot be edited, or null if they can. */
    private function permissionsLocked(array $role): ?string
    {
        if ($role['name'] === 'superadmin') {
            return 'Super Admin always has every permission.';
        }

        if ((int) $role['id'] === (int) (current_user()['role_id'] ?? 0)) {
            return 'This is your own role. Ask another administrator to change its permissions, so you cannot lock yourself out.';
        }

        return null;
    }

    /**
     * Final permission ids for a role: what was switched on among the
     * permissions the current user holds, plus anything already on the role
     * that the current user cannot grant (left untouched).
     */
    private function allowedSelection(array $currentIds): array
    {
        $submitted = array_map('intval', (array) ($this->request->getPost('permissions') ?? []));
        $mineNames = service('authz')->permissions();

        $mineIds = [];
        foreach ($this->roles->allPermissions() as $perm) {
            if (in_array($perm['name'], $mineNames, true)) {
                $mineIds[] = (int) $perm['id'];
            }
        }

        $granted   = array_intersect($submitted, $mineIds);
        $untouched = array_diff($currentIds, $mineIds);

        return array_values(array_unique(array_merge($granted, $untouched)));
    }

    /** The current user may manage a role only if they hold all of its permissions. */
    private function canManage(array $role): bool
    {
        return array_diff(
            $this->roles->permissionNames((int) $role['id']),
            service('authz')->permissions()
        ) === [];
    }

    private function machineName(string $label): string
    {
        return substr(trim(preg_replace('/[^a-z0-9]+/', '_', strtolower($label)), '_'), 0, 50);
    }
}
