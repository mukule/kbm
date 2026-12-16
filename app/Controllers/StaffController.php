<?php

namespace App\Controllers;

use App\Models\RoleModel;
use App\Models\UserModel;

/**
 * Staff accounts. Route permissions (see Config/Routes.php):
 *   staff.view, staff.create, staff.edit, staff.toggle_status, customers.view
 *
 * Escalation guard: a user may only assign a role, or manage a user holding a
 * role, whose permissions are all ones they hold themselves. So a role with
 * staff.create but not settings.manage cannot create a Super Admin.
 */
class StaffController extends BaseController
{
    private UserModel $users;
    private RoleModel $roles;

    public function __construct()
    {
        $this->users = model(UserModel::class);
        $this->roles = model(RoleModel::class);
    }

    public function index()
    {
        $users = $this->users
            ->select('users.*, roles.label AS role_label')
            ->join('roles', 'roles.id = users.role_id')
            ->where('roles.is_staff', 1)
            ->where('users.id !=', service('authz')->id())
            ->findAll();

        return view('staff/index', [
            'users' => $users,
            'title' => 'Staffs',
        ]);
    }

    public function create()
    {
        return view('staff/create', [
            'title' => 'Add Staff',
            'roles' => $this->assignableRoles(),
        ]);
    }

    public function store()
    {
        $roleIds = implode(',', array_column($this->assignableRoles(), 'id')) ?: '0';

        $rules = [
            'username' => 'required|min_length[3]|max_length[20]|alpha_numeric_punct|is_unique[users.username]',
            'email'    => 'required|valid_email|max_length[100]|is_unique[users.email]',
            'phone'    => 'required|min_length[10]|max_length[15]|is_unique[users.phone]',
            'role_id'  => "required|in_list[{$roleIds}]",
            'password' => 'required|strong_password',
        ];

        if (! $this->validate($rules, ['role_id' => ['in_list' => 'You cannot assign that role.']])) {
            return redirect()->back()->withInput()->with('error', $this->validator->getErrors());
        }

        $data = $this->request->getPost();

        $this->users->skipValidation(true)->insert([
            'username'   => $data['username'],
            'email'      => $data['email'],
            'phone'      => $data['phone'],
            'company'    => '', // NOT NULL column without default; not used for staff
            'role_id'    => (int) $data['role_id'],
            'password'   => password_hash($data['password'], PASSWORD_DEFAULT),
        ]);

        return redirect()->to('/staffs')
            ->with('success', 'Staff "' . $data['username'] . '" added successfully. Share the password with them securely.');
    }

    public function edit($encodedUserId)
    {
        $userId = $this->decodeId($encodedUserId);
        $staff  = $userId ? $this->users->find($userId) : null;

        if (! $staff || ! $this->canManage($staff)) {
            return redirect()->to('/staffs')->with('error', 'Staff not found or not manageable by you.');
        }

        return view('staff/edit', [
            'title' => 'Edit Staff',
            'staff' => $staff,
            'roles' => $this->assignableRoles(),
        ]);
    }

    public function update($id)
    {
        $id    = (int) $id;
        $staff = $this->users->find($id);

        if (! $staff || ! $this->canManage($staff)) {
            return redirect()->to('/staffs')->with('error', 'Staff not found or not manageable by you.');
        }

        $roleIds = implode(',', array_column($this->assignableRoles(), 'id')) ?: '0';

        $rules = [
            'username' => "required|min_length[3]|max_length[20]|alpha_numeric_punct|is_unique[users.username,id,{$id}]",
            'email'    => "required|valid_email|max_length[100]|is_unique[users.email,id,{$id}]",
            'phone'    => "required|min_length[10]|max_length[15]|is_unique[users.phone,id,{$id}]",
            'role_id'  => "required|in_list[{$roleIds}]",
            'password' => 'permit_empty|strong_password',
        ];

        if (! $this->validate($rules, ['role_id' => ['in_list' => 'You cannot assign that role.']])) {
            return redirect()->back()->withInput()->with('error', $this->validator->getErrors());
        }

        $data = $this->request->getPost();

        $update = [
            'username' => $data['username'],
            'email'    => $data['email'],
            'phone'    => $data['phone'],
            'role_id'  => (int) $data['role_id'],
        ];

        $passwordChanged = ! empty($data['password']);
        if ($passwordChanged) {
            $update['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }

        $this->users->skipValidation(true)->update($id, $update);

        // A new role or password ends the user's current sessions.
        if ($passwordChanged || (int) $staff['role_id'] !== (int) $update['role_id']) {
            service('authz')->bumpAuthVersion($id);
        }

        return redirect()->to('/staffs')->with('success', 'Staff updated successfully.');
    }

    public function staffProfile()
    {
        return view('staff/profile', [
            'title' => 'Staff Profile',
            'staff' => $this->users->find(service('authz')->id()),
        ]);
    }

    /** Updates the logged-in user's own profile only. */
    public function updateProfile()
    {
        $id = service('authz')->id();

        $rules = [
            'username'         => "required|min_length[3]|max_length[20]|alpha_numeric_punct|is_unique[users.username,id,{$id}]",
            'email'            => "required|valid_email|max_length[100]|is_unique[users.email,id,{$id}]",
            'phone'            => "required|min_length[10]|max_length[15]|is_unique[users.phone,id,{$id}]",
            'password'         => 'permit_empty|strong_password',
            'current_password' => 'required',
        ];

        if (! $this->validate($rules, ['current_password' => ['required' => 'Enter your current password to save changes.']])) {
            return redirect()->back()->withInput()->with('error', $this->validator->getErrors());
        }

        $data = $this->request->getPost();
        $user = $this->users->find($id);

        if (! password_verify((string) $data['current_password'], $user['password'])) {
            return redirect()->back()->withInput()->with('error', 'Current password is incorrect.');
        }

        $update = [
            'username' => $data['username'],
            'email'    => $data['email'],
            'phone'    => $data['phone'],
        ];

        $passwordChanged = ! empty($data['password']);
        if ($passwordChanged) {
            $update['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }

        $this->users->skipValidation(true)->update($id, $update);
        session()->set('username', $update['username']);

        if ($passwordChanged) {
            service('authz')->bumpAuthVersion($id);
        }

        return redirect()->to('/staff/profile')->with('success', 'Profile updated successfully.');
    }

    public function status($id)
    {
        $id   = (int) $id;
        $user = $this->users->find($id);

        if (! $user || ! $this->canManage($user)) {
            return redirect()->to('/staffs')->with('error', 'Staff not found or not manageable by you.');
        }

        $newStatus = ((int) $user['active'] === 1) ? 0 : 1;

        // Deactivation takes effect on the user's next request (Auth filter checks `active`).
        $this->users->skipValidation(true)->update($id, ['active' => $newStatus]);

        $statusText = $newStatus ? 'activated' : 'deactivated';

        return redirect()->to('/staffs')->with('success', "User has been {$statusText} successfully.");
    }

    public function registrants()
    {
        $users = $this->users
            ->select('users.id, users.username, users.email, users.phone, users.company, users.created_at')
            ->join('roles', 'roles.id = users.role_id', 'left')
            ->groupStart()
                ->where('roles.is_staff', 0)
                ->orWhere('users.role_id', null)
            ->groupEnd()
            ->findAll();

        return view('staff/registrants', [
            'users' => $users,
            'title' => 'Registrants',
        ]);
    }

    /**
     * Staff roles whose permissions the current user holds in full.
     */
    private function assignableRoles(): array
    {
        $mine = service('authz')->permissions();

        return array_values(array_filter(
            $this->roles->staffRoles(),
            fn (array $role) => array_diff($this->roles->permissionNames((int) $role['id']), $mine) === []
        ));
    }

    /**
     * May the current user edit / (de)activate $user?
     * Not themselves (use the profile page), only staff accounts,
     * and only roles they could assign.
     */
    private function canManage(array $user): bool
    {
        if ((int) $user['id'] === service('authz')->id() || empty($user['role_id'])) {
            return false;
        }

        return in_array((int) $user['role_id'], array_map('intval', array_column($this->assignableRoles(), 'id')), true);
    }

    /** IDs in staff URLs are base64url-encoded (cosmetic only, not a security measure). */
    private function decodeId(string $encoded): ?int
    {
        $b64 = strtr($encoded, '-_', '+/');
        $b64 = str_pad($b64, strlen($b64) + (4 - strlen($b64) % 4) % 4, '=', STR_PAD_RIGHT);
        $id  = base64_decode($b64, true);

        return ($id !== false && ctype_digit($id)) ? (int) $id : null;
    }
}
