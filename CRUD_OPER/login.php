<?php
declare(strict_types=1);

require __DIR__ . '/config.php';

if (current_user()) {
    header('Location: dashboard.php');
    exit;
}

$errors = [];
$success_message = '';
$signup_email = '';

// Check for signup success message
if (isset($_GET['signup']) && $_GET['signup'] === 'success' && isset($_SESSION['signup_success'])) {
    $signup_email = $_SESSION['signup_email'] ?? '';
    $success_message = 'Registration successful! Your account has been created. Please sign in below.';
    unset($_SESSION['signup_success'], $_SESSION['signup_email']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = trim($_POST['password'] ?? '');
    $remember = !empty($_POST['remember']);

    if ($email === '' || $password === '') {
        $errors[] = 'Email and password are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    } else {
        $conn = get_db_connection();
        $stmt = $conn->prepare('SELECT id, name, email, password_hash FROM users WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($password, $user['password_hash'])) {
            login_user($conn, $user, $remember);
            $target = $_SESSION['redirect_to'] ?? 'dashboard.php';
            unset($_SESSION['redirect_to']);
            header('Location: ' . $target);
            exit;
        }

        $errors[] = 'Invalid email or password.';
        forget_user_cookie();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Company Portal | Login</title>
    <style>
    
        
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: var(--bg);
            background-attachment: fixed;
            color: var(--text);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .card {
            background:rgb(188, 183, 198);
            border-radius: 24px;
            box-shadow: 0 25px 50px -12px rgba(68, 66, 66, 0.88);
            width: 100%;
            max-width: 440px;
            padding: 48px 40px;
            position: relative;
            overflow: hidden;
        }
        .card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
        }
        h1 {
            margin: 0 0 8px;
            font-size: 32px;
            font-weight: 700;
            color: var(--text);
            letter-spacing: -0.5px;
        }
        p.subtitle {
            margin: 0 0 36px;
            color: var(--text-light);
            font-size: 15px;
            line-height: 1.5;
        }
        .field {
            margin-bottom: 24px;
            position: relative;
        }
        label {
            font-weight: 600;
            display: block;
            margin-bottom: 8px;
            color: var(--text);
            font-size: 14px;
            letter-spacing: 0.2px;
        }
        .input-wrapper {
            position: relative;
        }
        .input-icon {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            width: 20px;
            height: 20px;
            color: var(--text-light);
            pointer-events: none;
            transition: color 0.2s;
            z-index: 1;
        }
        input[type="email"],
        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 14px 16px 14px 48px;
            border-radius: 12px;
            border: 2px solid var(--border);
            font-size: 15px;
            transition: all 0.2s ease;
            background: #ffffff;
            color: var(--text);
        }
        input[type="email"]:focus,
        input[type="text"]:focus,
        input[type="password"]:focus {
            border-color: var(--border-focus);
            outline: none;
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.1);
        }
        .input-wrapper:focus-within .input-icon {
            color: var(--primary);
        }
        .checkbox-wrapper {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 28px;
            cursor: pointer;
        }
        .checkbox-wrapper input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: var(--primary);
        }
        .checkbox-wrapper label {
            margin: 0;
            font-weight: 500;
            font-size: 14px;
            color: var(--text);
            cursor: pointer;
            user-select: none;
        }
        button {
            width: 100%;
            padding: 14px 20px;
            border: none;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: #ffffff;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
            letter-spacing: 0.3px;
        }
        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(37, 99, 235, 0.4);
        }
        button:active {
            transform: translateY(0);
        }
        .errors {
            background: var(--error-bg);
            color: var(--error-text);
            border: 2px solid var(--error-border);
            border-radius: 12px;
            padding: 14px 18px;
            margin-bottom: 24px;
            font-size: 14px;
        }
        .errors ul {
            margin: 0;
            padding-left: 20px;
            list-style: none;
        }
        .errors li::before {
            content: "⚠ ";
            margin-right: 6px;
        }
        .success {
            background: #f0fdf4;
            color: #166534;
            border: 2px solid #86efac;
            border-radius: 12px;
            padding: 14px 18px;
            margin-bottom: 24px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .success::before {
            content: "✓";
            font-size: 18px;
            font-weight: bold;
            color: #16a34a;
        }
        .hint {
            margin-top: 28px;
            font-size: 14px;
            color: var(--text-light);
            text-align: center;
            line-height: 1.6;
        }
        .hint a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            transition: color 0.2s;
        }
        .hint a:hover {
            color: var(--primary-dark);
            text-decoration: underline;
        }
        @media (max-width: 480px) {
            .card {
                padding: 36px 28px;
                border-radius: 20px;
            }
            h1 {
                font-size: 28px;
            }
        }
    </style>
</head>
<body>
    <section class="card">
        <h1>Welcome back</h1>
        <p class="subtitle">Sign in to manage employee records.</p>

        <?php if (!empty($success_message)) : ?>
            <div class="success">
                <?php echo e($success_message); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)) : ?>
            <div class="errors">
                <ul style="margin:0; padding-left:18px;">
                    <?php foreach ($errors as $error) : ?>
                        <li><?php echo e($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" novalidate>
            <div class="field">
                <label for="email">Email</label>
                <div class="input-wrapper">
                    <input type="email" id="email" name="email" value="<?php echo e($_POST['email'] ?? ($signup_email ?? '')); ?>" placeholder="Enter your email" required>
                    <svg class="input-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                    </svg>
                </div>
            </div>
            <div class="field">
                <label for="password">Password</label>
                <div class="input-wrapper">
                    <input type="password" id="password" name="password" placeholder="Enter your password" required>
                    <svg class="input-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                    </svg>
                </div>
            </div>
            <div class="checkbox-wrapper">
                <input type="checkbox" id="remember" name="remember" <?php echo !empty($_POST['remember']) ? 'checked' : ''; ?>>
                <label for="remember">Keep me signed in</label>
            </div>
            <button type="submit">Sign in</button>
        </form>
        <p class="hint">
            Don't have an account?
            <a href="signup.php">Create one</a>
        </p>
    </section>
</body>
</html>

