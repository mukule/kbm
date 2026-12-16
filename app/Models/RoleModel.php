<?php

namespace App\Models;

use CodeIgniter\Model;

class RoleModel extends Model
{
    protected $table          = 'roles';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useTimestamps  = true;
    protected $allowedFields  = ['name', 'label', 'description', 'is_staff', 'is_system'];

    /**
     * Query for the roles list (call ->paginate() on the result).
     * Filters: search (label, key or description).
     */
    public function getRolesQuery(array $filters = []): self
    {
        $this->select('roles.*,
                (SELECT COUNT(*) FROM users u WHERE u.role_id = roles.id) AS user_count,
                (SELECT COUNT(*) FROM role_permissions rp WHERE rp.role_id = roles.id) AS permission_count')
            ->orderBy('roles.is_system', 'DESC')
            ->orderBy('roles.label', 'ASC');

        if (! empty($filters['search'])) {
            $this->groupStart()
                ->like('roles.label', $filters['search'])
                ->orLike('roles.name', $filters['search'])
                ->orLike('roles.description', $filters['search'])
                ->groupEnd();
        }

        return $this;
    }

    /** All permissions, ordered by group then key. */
    public function allPermissions(): array
    {
        return $this->db->table('permissions')->orderBy('group')->orderBy('name')->get()->getResultArray();
    }

    /** Permission ids granted to a role. */
    public function permissionIds(int $roleId): array
    {
        return array_map('intval', array_column(
            $this->db->table('role_permissions')->select('permission_id')->where('role_id', $roleId)->get()->getResultArray(),
            'permission_id'
        ));
    }

    /** Replace a role's permissions with exactly $permissionIds. */
    public function syncPermissions(int $roleId, array $permissionIds): void
    {
        $permissionIds = array_values(array_unique(array_map('intval', $permissionIds)));

        $this->db->transStart();
        $this->db->table('role_permissions')->where('role_id', $roleId)->delete();
        if ($permissionIds) {
            $this->db->table('role_permissions')->insertBatch(array_map(
                static fn (int $pid) => ['role_id' => $roleId, 'permission_id' => $pid],
                $permissionIds
            ));
        }
        $this->db->transComplete();
    }

    public function findByName(string $name): ?array
    {
        return $this->where('name', $name)->first();
    }

    /** Roles that can be assigned to staff accounts. */
    public function staffRoles(): array
    {
        return $this->where('is_staff', 1)->orderBy('id')->findAll();
    }

    /** Permission names granted to a role. */
    public function permissionNames(int $roleId): array
    {
        $rows = $this->db->table('role_permissions rp')
            ->select('p.name')
            ->join('permissions p', 'p.id = rp.permission_id')
            ->where('rp.role_id', $roleId)
            ->get()
            ->getResultArray();

        return array_column($rows, 'name');
    }
}
