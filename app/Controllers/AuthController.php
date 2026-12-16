<?php

namespace App\Controllers;

use App\Models\PasswordResetModel;
use App\Models\RoleModel;
use App\Models\UserModel;

class AuthController extends BaseController
{
    /** Max login attempts per username+IP, and per IP, per minute. */
    private const LOGIN_ATTEMPTS_PER_ACCOUNT = 5;
    private const LOGIN_ATTEMPTS_PER_IP      = 20;

    /**
     * Valid bcrypt hash of a random string. Checked when the username does not
     * exist so that a failed login takes the same time either way.
     */
    private const DUMMY_HASH = '$2y$10$PHPYAYgY.u8lGXK.4mUJxenw5B6eI8JX..qmy8FHzc2v5AKQX6mU.';

    protected $title;

    public function __construct()
    {
        helper('email');
    }

    public function login()
    {
        if ($this->request->getMethod() !== 'POST') {
            return view('auth/login', ['title' => 'Login']);
        }

        if (! $this->validate(['username' => 'required', 'password' => 'required'])) {
            return view('auth/login', [
                'validation' => $this->validator,
                'title'      => 'Login',
            ]);
        }

        $username = trim((string) $this->request->getPost('username'));
        $password = (string) $this->request->getPost('password');
        $ip       = $this->request->getIPAddress();

        $throttler = service('throttler');
        if (
            ! $throttler->check('login-ip-' . md5($ip), self::LOGIN_ATTEMPTS_PER_IP, MINUTE)
            || ! $throttler->check('login-acct-' . md5($ip . '|' . strtolower($username)), self::LOGIN_ATTEMPTS_PER_ACCOUNT, MINUTE)
        ) {
            return redirect()->back()->withInput()
                ->with('error', 'Too many login attempts. Please wait a minute and try again.');
        }

        $user = model(UserModel::class)
            ->groupStart()
                ->where('username', $username)
                ->orWhere('email', $username)
            ->groupEnd()
            ->first();

        $passwordOk = password_verify($password, $user['password'] ?? self::DUMMY_HASH);

        if (! $user || ! $passwordOk) {
            return redirect()->back()->withInput()->with('error', 'Invalid username or password.');
        }

        // Only reveal the account state once the password has been proven.
        if ((int) $user['active'] !== 1) {
            return redirect()->back()->withInput()
                ->with('error', 'Your account is inactive. Please contact the administrator.');
        }

        if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
            model(UserModel::class)->skipValidation(true)
                ->update($user['id'], ['password' => password_hash($password, PASSWORD_DEFAULT)]);
        }

        service('authz')->login($user);

        session()->setFlashdata('success', 'Welcome to ' . company()->name . ', ' . $user['username']);

        // /home sends each role to its own landing page.
        return redirect()->to('/home');
    }

    public function register()
    {
        if ($this->request->getMethod() !== 'POST') {
            return view('auth/sign_up', ['title' => 'Sign Up']);
        }

        $rules = [
            'username'         => 'required|min_length[3]|max_length[20]|alpha_numeric_punct|is_unique[users.username]',
            'email'            => 'required|valid_email|max_length[100]|is_unique[users.email]',
            'phone'            => 'permit_empty|numeric|min_length[10]|max_length[15]',
            'company'          => 'required|min_length[3]|max_length[100]',
            'location'         => 'permit_empty|max_length[100]',
            'password'         => 'required|strong_password',
            'confirm_password' => 'required|matches[password]',
        ];

        if (! $this->validate($rules, ['confirm_password' => ['matches' => 'Passwords do not match.']])) {
            return redirect()->back()->withInput()->with('error', $this->validator->getErrors());
        }

        $post     = $this->request->getPost();
        $customer = model(RoleModel::class)->findByName('customer');

        if (! $customer) {
            log_message('critical', 'Registration failed: "customer" role missing. Run RolesAndPermissionsSeeder.');

            return redirect()->back()->withInput()->with('error', 'Registration failed. Please try again later.');
        }

        $userData = [
            'username'   => $post['username'],
            'email'      => $post['email'],
            'phone'      => $post['phone'] ?? null,
            'password'   => password_hash($post['password'], PASSWORD_DEFAULT),
            'company'    => $post['company'],
            'location'   => $post['location'] ?? null,
            'role_id'    => $customer['id'],
            'access_lvl' => 0, // legacy column, no longer read
        ];

        if (! model(UserModel::class)->skipValidation(true)->insert($userData)) {
            return redirect()->back()->withInput()->with('error', 'Registration failed. Please try again.');
        }

        $body = '<p>Hello ' . esc($userData['username']) . ',</p>
                 <p>Your account has been successfully created for ' . esc($userData['company']) . '.</p>
                 <p>You can now log in using your username or email.</p>
                 <p><strong>' . esc(company()->name) . ' Team</strong></p>';

        sendEmail($userData['email'], 'Welcome to ' . company()->name . '!', $body);

        return redirect()->to('/login')
            ->with('success', 'Account created successfully. A confirmation email has been sent to your email address.');
    }

    public function userProfile()
    {
        $user = model(UserModel::class)->find(service('authz')->id());

        return view('auth/profile', [
            'title' => 'User Profile',
            'user'  => $user,
        ]);
    }

    public function updateUserProfile()
    {
        $userId = service('authz')->id();

        $rules = [
            'username'         => "required|min_length[3]|max_length[20]|alpha_numeric_punct|is_unique[users.username,id,{$userId}]",
            'email'            => "required|valid_email|max_length[100]|is_unique[users.email,id,{$userId}]",
            'phone'            => "required|min_length[10]|max_length[15]|is_unique[users.phone,id,{$userId}]",
            'password'         => 'permit_empty|strong_password',
            'current_password' => 'required',
        ];

        if (! $this->validate($rules, ['current_password' => ['required' => 'Enter your current password to save changes.']])) {
            return redirect()->back()->withInput()->with('error', $this->validator->getErrors());
        }

        $users = model(UserModel::class);
        $user  = $users->find($userId);
        $data  = $this->request->getPost();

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

        $users->skipValidation(true)->update($userId, $update);
        session()->set('username', $update['username']);

        if ($passwordChanged) {
            // Ends the user's sessions on other devices; keeps this one.
            service('authz')->bumpAuthVersion($userId);
        }

        return redirect()->to('/user/profile')->with('success', 'Profile updated successfully.');
    }

    public function logout()
    {
        service('authz')->logout();

        return redirect()->to('/login');
    }

    public function forgotPassword()
    {
        return view('auth/forgot_password', ['title' => 'Reset Password']);
    }

    public function sendPasswordResetEmail()
    {
        $email = (string) $this->request->getPost('email');

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect()->back()->withInput()->with('error', 'Please enter a valid email address.');
        }

        // Same answer whether or not the address exists, so accounts cannot be discovered.
        $genericMessage = 'If an account exists for that email, password reset instructions have been sent.';

        $throttler = service('throttler');
        if (! $throttler->check('pwreset-' . md5($this->request->getIPAddress()), 5, HOUR)) {
            return redirect()->to('/login')->with('success', $genericMessage);
        }

        $user = model(UserModel::class)->where('email', $email)->first();

        if (! $user || (int) $user['active'] !== 1) {
            return redirect()->to('/login')->with('success', $genericMessage);
        }

        $resets = new PasswordResetModel();
        $resets->where('email', $email)->delete();

        $token = bin2hex(random_bytes(32));

        // Only a hash of the token is stored; the raw token exists only in the email.
        $saved = $resets->insert([
            'email'        => $email,
            'token'        => hash('sha256', $token),
            'token_expiry' => date('Y-m-d H:i:s', strtotime('+30 minutes')),
            'created_at'   => date('Y-m-d H:i:s'),
        ]);

        if (! $saved) {
            log_message('error', 'Failed to store password reset request for user id ' . $user['id']);

            return redirect()->back()->withInput()->with('error', 'Failed to initiate password reset. Please try again.');
        }

        $resetLink = site_url('auth/reset_password?token=' . urlencode($token));
        $username  = esc($user['username']);

        $body = "
            <p>Dear {$username},</p>
            <p>We received a request to reset the password for your account. If you initiated this request, please click the button below to reset your password:</p>
            <p style='margin: 20px 0;'>
                <a href='{$resetLink}' style='background-color: #089DD5; color: #fff; padding: 10px 20px; text-decoration: none; border-radius: 4px;'>Reset Your Password</a>
            </p>
            <p>This link will expire in 30 minutes. If you did not request a password reset, please ignore this message. Your account remains secure.</p>
            <p>Kind regards,<br><strong>" . esc(company()->name) . "</strong></p>
        ";

        if (sendEmail($email, 'Password Reset Request', $body) !== 'Email sent successfully!') {
            log_message('error', 'Failed to send password reset email for user id ' . $user['id']);
        }

        return redirect()->to('/login')->with('success', $genericMessage);
    }

    public function resetPassword()
    {
        $token = trim((string) $this->request->getGet('token'));

        if ($token === '') {
            return redirect()->to('/login')->with('error', 'No token provided. Please check your reset link.');
        }

        $resets = new PasswordResetModel();
        $entry  = $resets->where('token', hash('sha256', $token))->first();

        if (! $entry || strtotime($entry['token_expiry']) < time()) {
            return redirect()->to('/login')->with('error', 'Invalid or expired link. Please request a new password reset.');
        }

        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'new_password'     => 'required|strong_password',
                'confirm_password' => 'required|matches[new_password]',
            ];

            if (! $this->validate($rules, ['confirm_password' => ['matches' => 'Passwords do not match.']])) {
                return redirect()->back()->with('error', $this->validator->getErrors());
            }

            $newPassword = (string) $this->request->getPost('new_password');

            $users = model(UserModel::class);
            $user  = $users->where('email', $entry['email'])->first();

            if (! $user) {
                $resets->delete($entry['id']);

                return redirect()->to('/login')->with('error', 'Invalid or expired link. Please request a new password reset.');
            }

            if (password_verify($newPassword, $user['password'])) {
                return redirect()->back()->with('error', 'New password cannot be the same as the old password.');
            }

            $users->skipValidation(true)->update($user['id'], ['password' => password_hash($newPassword, PASSWORD_DEFAULT)]);
            $resets->where('email', $entry['email'])->delete();

            // Log out every existing session for this account.
            service('authz')->bumpAuthVersion((int) $user['id']);

            log_message('info', 'Password reset completed for user id ' . $user['id']);

            return redirect()->to('/login')->with('success', 'Your password has been reset successfully. You can now log in.');
        }

        return view('auth/reset_password', [
            'token' => $token,
            'title' => 'Reset Password',
        ]);
    }
}
