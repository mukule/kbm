<?php

namespace App\Libraries;

use App\Models\RoleModel;
use App\Models\UserModel;

/**
 * Single place for "who is logged in and what may they do".
 *
 * Get it with service('authz') or the helpers in auth_helper.php
 * (authz(), can(), current_user()).
 *
 * The session only stores the user id and the auth_version it was created with.
 * On every request the user row is reloaded, so deactivating a user, changing
 * their role or resetting their password takes effect immediately.
 */
class Authorization
{
    private const SESSION_KEYS = ['user_id', 'username', 'auth_version', 'logged_in', 'login_at'];

    /**
     * Longest a login lasts, however active the user is (seconds).
     * The idle limit is Config\Session::$expiration (30 minutes).
     */
    public const MAX_SESSION_AGE = 12 * HOUR;

    private bool $resolved = false;
    private ?array $user = null;
    private ?array $permissions = null;

    /** @var array<int, bool> actsFor() answers for this request */
    private array $actsFor = [];

    /**
     * Start an authenticated session for $user (a row from users).
     * Regenerates the session id to prevent session fixation.
     */
    public function login(array $user): void
    {
        $session = session();
        $session->regenerate(true);

        $session->set([
            'user_id'      => (int) $user['id'],
            'username'     => $user['username'],
            'auth_version' => (int) ($user['auth_version'] ?? 0),
            'logged_in'    => true,
            'login_at'     => time(),
        ]);

        $this->reset();
    }

    /** Fully end the session (explicit logout). */
    public function logout(): void
    {
        session()->destroy();
        $this->reset();
    }

    /**
     * Drop the login from the session but keep the session itself,
     * so a flash message can still be shown on the login page.
     */
    public function revoke(): void
    {
        $session = session();
        $session->remove(self::SESSION_KEYS);
        $session->regenerate(true);
        $this->reset();
    }

    /** True when the session claims a login, valid or not. */
    public function hasSessionLogin(): bool
    {
        return (bool) session('logged_in');
    }

    /**
     * The current user, with role_name / role_label / role_is_staff,
     * or null if not logged in or the session is no longer valid.
     */
    public function user(): ?array
    {
        if ($this->resolved) {
            return $this->user;
        }
        $this->resolved = true;

        $session = session();
        $userId  = $session->get('user_id');

        if (! $session->get('logged_in') || ! $userId || ! $session->has('auth_version')) {
            return null;
        }

        $loginAt = (int) $session->get('login_at');
        if ($loginAt <= 0 || time() - $loginAt > self::MAX_SESSION_AGE) {
            return null;
        }

        $user = model(UserModel::class)
            ->select('users.id, users.username, users.email, users.active, users.role_id, users.auth_version,
                      roles.name AS role_name, roles.label AS role_label, roles.is_staff AS role_is_staff')
            ->join('roles', 'roles.id = users.role_id', 'left')
            ->where('users.id', $userId)
            ->first();

        if (
            ! $user
            || (int) $user['active'] !== 1
            || (int) $user['auth_version'] !== (int) $session->get('auth_version')
        ) {
            return null;
        }

        return $this->user = $user;
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function id(): ?int
    {
        $user = $this->user();

        return $user ? (int) $user['id'] : null;
    }

    public function isStaff(): bool
    {
        return (bool) ($this->user()['role_is_staff'] ?? false);
    }

    public function hasRole(string ...$roles): bool
    {
        $name = $this->user()['role_name'] ?? null;

        return $name !== null && in_array($name, $roles, true);
    }

    /** @return list<string> */
    public function permissions(): array
    {
        if ($this->permissions !== null) {
            return $this->permissions;
        }

        $user = $this->user();
        if (! $user || ! $user['role_id']) {
            return $this->permissions = [];
        }

        return $this->permissions = model(RoleModel::class)->permissionNames((int) $user['role_id']);
    }

    /** True if the user has ANY of the given permissions. */
    public function can(string ...$permissions): bool
    {
        return array_intersect($permissions, $this->permissions()) !== [];
    }

    /**
     * May the current user do what the customer $ownerId does with their own jobs (edit pieces,
     * check out, pay, billing details)? Yes for themselves, for sales staff whose client this is,
     * and for every client with clients.view_all.
     */
    public function actsFor(int $ownerId): bool
    {
        $me = $this->id();
        if ($me === null || $ownerId <= 0) {
            return false;
        }
        if ($ownerId === $me || $this->can('clients.view_all')) {
            return true;
        }
        if (! $this->can('clients.manage')) {
            return false;
        }

        return $this->actsFor[$ownerId] ??= model(UserModel::class)->builder()
            ->join('roles', 'roles.id = users.role_id', 'left')
            ->where('users.id', $ownerId)
            ->where('users.sales_rep_id', $me)
            ->groupStart()->where('roles.is_staff', 0)->orWhere('users.role_id', null)->groupEnd()
            ->countAllResults() > 0;
    }

    /** True if the user has ALL of the given permissions. */
    public function canAll(string ...$permissions): bool
    {
        return array_diff($permissions, $this->permissions()) === [];
    }

    /**
     * Invalidate every existing session of a user. Call after changing their
     * password, role or active status.
     *
     * If it is the current user (e.g. they changed their own password), their
     * session is moved to the new version so they stay logged in, and the
     * session id is regenerated.
     */
    public function bumpAuthVersion(int $userId): void
    {
        $users = model(UserModel::class);

        $users->builder()
            ->set('auth_version', 'auth_version + 1', false)
            ->where('id', $userId)
            ->update();

        if ($userId === (int) session('user_id')) {
            $row = $users->builder()->select('auth_version')->where('id', $userId)->get()->getRowArray();
            session()->regenerate(true);
            session()->set('auth_version', (int) ($row['auth_version'] ?? 0));
        }

        $this->reset();
    }

    private function reset(): void
    {
        $this->resolved    = false;
        $this->user        = null;
        $this->permissions = null;
        $this->actsFor     = [];
    }
}
