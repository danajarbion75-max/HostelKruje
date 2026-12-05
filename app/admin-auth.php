<?php
declare(strict_types=1);

function signedInAdmin(): ?array
{
    $session = $_SESSION['admin'] ?? null;
    if (!$session || time() - $session['last'] > 1800 || time() - $session['issued'] > 43200) {
        unset($_SESSION['admin']);
        return null;
    }
    $admin = query('SELECT * FROM admins WHERE id = ? AND session_version = ?', [$session['id'], $session['version']])->fetch();
    if (!$admin) {
        unset($_SESSION['admin']);
        return null;
    }
    $_SESSION['admin']['last'] = time();
    return $admin;
}

function startAdminSession(array $admin): void
{
    session_regenerate_id(true);
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    $_SESSION['admin'] = ['id' => $admin['id'], 'version' => $admin['session_version'], 'last' => time(), 'issued' => time()];
}

function signOut(): never
{
    $_SESSION = [];
    $cookie = session_get_cookie_params();
    setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => '/', 'secure' => $cookie['secure'], 'httponly' => true, 'samesite' => 'Lax']);
    session_destroy();
    redirect('/admin/hyrje');
}

function newPassword(string $password): string
{
    if (length($password) < 12 || strlen($password) > 72 || str_contains($password, "\0")) {
        throw new DomainException('Fjalëkalimi duhet të ketë të paktën 12 karaktere dhe jo më shumë se 72 bajte.');
    }
    return password_hash($password, PASSWORD_DEFAULT);
}

function passwordInput(string $name): string
{
    return is_string($_POST[$name] ?? null) ? $_POST[$name] : '';
}

function updatePassword(array $admin): string
{
    if (!password_verify(passwordInput('current_password'), $admin['password_hash'])) {
        throw new DomainException('Fjalëkalimi aktual nuk është i saktë.');
    }
    $hash = newPassword(passwordInput('password'));
    $updated = query('UPDATE admins SET password_hash = ?, session_version = session_version + 1 WHERE id = ? AND session_version = ?',
        [$hash, $admin['id'], $admin['session_version']]);
    if (!$updated->rowCount()) {
        throw new DomainException('Hyni përsëri për të ndryshuar fjalëkalimin.');
    }
    $admin['session_version']++;
    startAdminSession($admin);
    return '/admin/cilesimet';
}

function authPage(string $path): void
{
    $setupKey = (string) (config()['setup_key'] ?? '');
    $setupAvailable = strlen($setupKey) >= 32 && !str_starts_with($setupKey, 'replace-') && !query('SELECT id FROM admins LIMIT 1')->fetch();
    $setup = $path === '/admin/aktivizim' && $setupAvailable;
    if (!in_array($path, ['/admin', '/admin/hyrje'], true) && !$setup) {
        redirect('/admin/hyrje');
    }

    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            if (!checkCsrf()) {
                throw new DomainException('Formulari ka skaduar. Provoni përsëri.');
            }
            $username = input('username');
            $password = passwordInput('password');
            if ($setup) {
                if (!hash_equals($setupKey, input('setup_key')) || !preg_match('/^[a-zA-Z0-9_.-]{3,80}$/D', $username)) {
                    throw new DomainException('Kontrolloni çelësin dhe emrin e përdoruesit.');
                }
                $hash = newPassword($password);
                transaction(static function () use ($username, $hash) {
                    if (query('SELECT id FROM admins LIMIT 1')->fetch()) {
                        throw new DomainException('Paneli është aktivizuar tashmë.');
                    }
                    query('INSERT INTO admins (username,password_hash) VALUES (?,?)', [$username, $hash]);
                });
            } else {
                $buckets = [
                    hash('sha256', 'ip:' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown')),
                    hash('sha256', 'user:' . strtolower($username)),
                ];
                foreach ($buckets as $bucket) {
                    query('INSERT INTO login_limits (bucket,attempts,window_start) VALUES (?,1,NOW())
                        ON DUPLICATE KEY UPDATE attempts = IF(window_start < NOW() - INTERVAL 15 MINUTE, 1, LEAST(attempts + 1, 1000)),
                        window_start = IF(window_start < NOW() - INTERVAL 15 MINUTE, NOW(), window_start)', [$bucket]);
                }
                $attempts = (int) query('SELECT MAX(attempts) FROM login_limits WHERE bucket IN (?,?)', $buckets)->fetchColumn();
                if ($attempts > 10) {
                    http_response_code(429);
                    throw new DomainException('Shumë tentativa hyrjeje. Provoni pas 15 minutash.');
                }
                if (random_int(1, 100) === 1) {
                    query('DELETE FROM login_limits WHERE window_start < NOW() - INTERVAL 1 DAY');
                }
            }
            $admin = query('SELECT * FROM admins WHERE username = ?', [$username])->fetch();
            $valid = password_verify($password, $admin['password_hash'] ?? '$2y$10$wH0Rz.Zq7h/gIT5iM5jVquTN1PZPa89BkLvHM5Bi8LmHt3/.HHNZy');
            if (!$admin || !$valid) {
                throw new DomainException('Emri i përdoruesit ose fjalëkalimi nuk është i saktë.');
            }
            if (!$setup) {
                query('DELETE FROM login_limits WHERE bucket IN (?,?)', $buckets);
            }
            startAdminSession($admin);
            redirect('/admin');
        } catch (DomainException $failure) {
            $error = $failure->getMessage();
        }
    }
    head($setup ? 'Aktivizimi' : 'Hyrja', '', true); ?>
    <main id="main" class="shell login-layout">
        <div class="login-card form-card">
            <img src="/assets/logo.svg" width="48" height="48" alt="">
            <h1><?= $setup ? 'Aktivizoni panelin' : 'Hyrja në administrim' ?></h1>
            <p>Hostel Krujë</p>
            <?php if ($error !== ''): ?><p class="notice error" role="alert"><?= e($error) ?></p><?php endif; ?>
            <form method="post" class="form-stack">
                <?= csrf() ?>
                <?php if ($setup): field('Çelësi i aktivizimit', 'setup_key', '', 'password', 'required autocomplete="off"'); endif; ?>
                <?php field('Emri i përdoruesit', 'username', input('username'), 'text', 'required autocomplete="username" maxlength="80"');
                field('Fjalëkalimi', 'password', '', 'password', $setup ? 'required autocomplete="new-password"' : 'required autocomplete="current-password"'); ?>
                <button class="button button-green"><?= $setup ? 'Aktivizo' : 'Hyr' ?></button>
            </form>
            <?php if ($setupAvailable && !$setup): ?><a class="text-link" href="/admin/aktivizim">Aktivizimi fillestar</a><?php endif; ?>
        </div>
    </main></body></html><?php
}
