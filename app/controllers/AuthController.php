<?php

require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/EmailVerificationModel.php';
require_once __DIR__ . '/../models/OtpModel.php';

class AuthController extends Controller
{
    private UserModel $users;
    private EmailVerificationModel $emailVerifications;
    private OtpModel $otps;
    private Mailer $mailer;

    public function __construct()
    {
        parent::__construct();
        $this->users = new UserModel();
        $this->emailVerifications = new EmailVerificationModel();
        $this->otps = new OtpModel();
        $this->mailer = new Mailer();
    }

    public function showRegister(): void
    {
        $this->view('register');
    }

    public function register(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            $this->redirect('register');
        }

        if (!$this->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            $this->setFlash('danger', 'Invalid CSRF token. Please try again.');
            $this->redirect('register');
        }

        $fullname = trim((string)($_POST['fullname'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');

        if ($fullname === '' || strlen($fullname) < 3) {
            $this->setFlash('danger', 'Please enter your full name (min 3 characters).');
            $this->redirect('register');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->setFlash('danger', 'Please enter a valid email address.');
            $this->redirect('register');
        }
        if (strlen($password) < 8) {
            $this->setFlash('danger', 'Password must be at least 8 characters.');
            $this->redirect('register');
        }
        if ($this->users->findByEmail($email)) {
            $this->setFlash('danger', 'That email is already registered.');
            $this->redirect('register');
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $userId = $this->users->create($fullname, $email, $passwordHash);

        $token = bin2hex(random_bytes(50));
        $this->emailVerifications->create($userId, $token);

        $verifyUrl = rtrim($this->config['app']['base_url'], '/') . '/verify-email?token=' . urlencode($token);
        $sent = $this->mailer->send(
            $email,
            $fullname,
            'Verify your email',
            '<p>Please verify your email by clicking this link:</p><p><a href="' . $verifyUrl . '">Verify Email</a></p>'
        );

        if (!$sent) {
            $this->setFlash('warning', 'Registered, but email could not be sent. Please configure SMTP and try again.');
            $this->redirect('login');
        }

        $this->setFlash('success', 'Registration successful! Please check your email to verify your account.');
        $this->redirect('login');
    }

    public function verifyEmail(): void
    {
        $token = (string)($_GET['token'] ?? '');
        $token = trim($token);

        $status = 'danger';
        $message = 'Invalid or expired verification link.';

        if ($token !== '' && preg_match('/^[a-f0-9]{100}$/', $token)) {
            $row = $this->emailVerifications->findByToken($token);
            if ($row) {
                $this->users->markVerified((int)$row['user_id']);
                $this->emailVerifications->deleteById((int)$row['id']);
                $status = 'success';
                $message = 'Email verified successfully. You can now log in.';
            }
        }

        $this->view('verify_email', [
            'status' => $status,
            'message' => $message,
        ]);
    }

    public function showLogin(): void
    {
        $this->view('login');
    }

    public function login(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            $this->redirect('login');
        }

        if (!$this->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            $this->setFlash('danger', 'Invalid CSRF token. Please try again.');
            $this->redirect('login');
        }

        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            $this->setFlash('danger', 'Please enter a valid email and password.');
            $this->redirect('login');
        }

        $user = $this->users->findByEmail($email);
        if (!$user || !password_verify($password, (string)$user['password'])) {
            $this->setFlash('danger', 'Invalid email or password.');
            $this->redirect('login');
        }

        if ((int)$user['is_verified'] !== 1) {
            $this->emailVerifications->deleteAllForUser((int)$user['id']);

            $token = bin2hex(random_bytes(50));
            $this->emailVerifications->create((int)$user['id'], $token);

            $verifyUrl = rtrim($this->config['app']['base_url'], '/') . '/verify-email?token=' . urlencode($token);
            $sent = $this->mailer->send(
                (string)$user['email'],
                (string)$user['fullname'],
                'Verify your email',
                '<p>You tried to sign in, but your email is not verified yet.</p><p>Please verify your email by clicking this link:</p><p><a href="' . $verifyUrl . '">Verify Email</a></p>'
            );

            if ($sent) {
                $this->setFlash('warning', 'Your email is not verified yet. We sent you a new verification link.');
            } else {
                $this->setFlash('warning', 'Please verify your email before logging in. (We could not send the verification email — check SMTP settings.)');
            }
            $this->redirect('login');
        }

        // Prepare OTP stage
        $_SESSION['pending_user_id'] = (int)$user['id'];
        $_SESSION['pending_fullname'] = (string)$user['fullname'];
        $this->otps->deleteAllForUser((int)$user['id']);

        $otp = (string)random_int(100000, 999999);
        $otpHash = password_hash($otp, PASSWORD_DEFAULT);
        $expiresAt = date('Y-m-d H:i:s', time() + 300);
        $this->otps->create((int)$user['id'], $otpHash, $expiresAt);

        $sent = $this->mailer->send(
            (string)$user['email'],
            (string)$user['fullname'],
            'Your OTP Code',
            '<p>Your OTP code is:</p><h2 style="letter-spacing:2px;">' . $otp . '</h2><p>This code expires in 5 minutes.</p>'
        );

        if (!$sent) {
            $this->setFlash('warning', 'OTP could not be sent. Please configure SMTP and try again.');
            $this->redirect('login');
        }

        $this->redirect('otp');
    }

    public function showOtp(): void
    {
        if (empty($_SESSION['pending_user_id'])) {
            $this->redirect('login');
        }

        $otpRow = $this->otps->getLatestForUser((int)$_SESSION['pending_user_id']);
        $remaining = 0;
        if ($otpRow) {
            $remaining = max(0, strtotime((string)$otpRow['expires_at']) - time());
        }

        $this->view('otp', [
            'remaining_seconds' => $remaining,
        ]);
    }

    public function verifyOtp(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            $this->redirect('otp');
        }

        if (empty($_SESSION['pending_user_id'])) {
            $this->redirect('login');
        }

        if (!$this->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            $this->setFlash('danger', 'Invalid CSRF token. Please try again.');
            $this->redirect('otp');
        }

        $code = preg_replace('/\D+/', '', (string)($_POST['otp_code'] ?? ''));
        if (strlen($code) !== 6) {
            $this->setFlash('danger', 'Please enter the 6-digit OTP.');
            $this->redirect('otp');
        }

        $otpRow = $this->otps->getLatestForUser((int)$_SESSION['pending_user_id']);
        if (!$otpRow) {
            $this->setFlash('danger', 'No OTP found. Please request a new OTP.');
            $this->redirect('otp');
        }

        if (strtotime((string)$otpRow['expires_at']) < time()) {
            $this->setFlash('danger', 'OTP expired. Please resend OTP.');
            $this->redirect('otp');
        }

        if (!password_verify($code, (string)$otpRow['otp_code'])) {
            $this->setFlash('danger', 'Invalid OTP. Please try again.');
            $this->redirect('otp');
        }

        $user = $this->users->findById((int)$_SESSION['pending_user_id']);
        if (!$user) {
            $this->setFlash('danger', 'User not found.');
            $this->redirect('login');
        }

        session_regenerate_id(true);

        $_SESSION['auth'] = [
            'user_id' => (int)$user['id'],
            'fullname' => (string)$user['fullname'],
            'email' => (string)$user['email'],
        ];

        unset($_SESSION['pending_user_id'], $_SESSION['pending_fullname']);
        $this->otps->deleteAllForUser((int)$user['id']);

        $this->redirect('home');
    }

    public function resendOtp(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            $this->redirect('otp');
        }

        if (empty($_SESSION['pending_user_id'])) {
            $this->redirect('login');
        }

        if (!$this->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            $this->setFlash('danger', 'Invalid CSRF token. Please try again.');
            $this->redirect('otp');
        }

        $user = $this->users->findById((int)$_SESSION['pending_user_id']);
        if (!$user) {
            $this->setFlash('danger', 'User not found.');
            $this->redirect('login');
        }

        $this->otps->deleteAllForUser((int)$user['id']);

        $otp = (string)random_int(100000, 999999);
        $otpHash = password_hash($otp, PASSWORD_DEFAULT);
        $expiresAt = date('Y-m-d H:i:s', time() + 300);
        $this->otps->create((int)$user['id'], $otpHash, $expiresAt);

        $sent = $this->mailer->send(
            (string)$user['email'],
            (string)$user['fullname'],
            'Your OTP Code (Resent)',
            '<p>Your new OTP code is:</p><h2 style="letter-spacing:2px;">' . $otp . '</h2><p>This code expires in 5 minutes.</p>'
        );

        if (!$sent) {
            $this->setFlash('warning', 'OTP could not be sent. Please configure SMTP and try again.');
            $this->redirect('otp');
        }

        $this->setFlash('success', 'A new OTP has been sent to your email.');
        $this->redirect('otp');
    }

    public function home(): void
    {
        if (empty($_SESSION['auth']['user_id'])) {
            $this->redirect('login');
        }

        $this->view('home', [
            'fullname' => (string)($_SESSION['auth']['fullname'] ?? 'User'),
        ]);
    }

    public function logout(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            $this->redirect('home');
        }

        if (!$this->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            $this->setFlash('danger', 'Invalid CSRF token.');
            $this->redirect('home');
        }

        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params['path'], $params['domain'],
                $params['secure'], $params['httponly']
            );
        }
        session_destroy();

        $this->redirect('login');
    }
}

