<?php
declare(strict_types=1);

require __DIR__ . '/config.php';

if (current_user()) {
    header('Location: login.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['password_confirmation'] ?? '';
    $remember = !empty($_POST['remember']);

    if ($name === '' || strlen($name) < 2) {
        $errors[] = 'Name must be at least 2 characters.';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        try {
            $conn = get_db_connection();

            $stmt = $conn->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            if (!$stmt) {
                throw new Exception('Database error: ' . $conn->error);
            }
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $errors[] = 'That email address is already registered.';
            }
            $stmt->close();

            if (empty($errors)) {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $conn->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
                if (!$stmt) {
                    throw new Exception('Database error: ' . $conn->error);
                }
                $stmt->bind_param('sss', $name, $email, $hash);
                $stmt->execute();

                if ($stmt->affected_rows > 0) {
                    $stmt->close();
                    $_SESSION['signup_success'] = true;
                    $_SESSION['signup_email'] = $email;
                    header('Location: login.php?signup=success');
                    exit;
                } else {
                    $errors[] = 'Unable to create account. Please try again.';
                }

                $stmt->close();
            }
        } catch (Exception $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account | Company Portal</title>
    <style>
        :root {
            --primary: #16a34a;
            --primary-dark: #15803d;
            --bg: #f3f4f6;
            --text: #111827;
            --muted: #6b7280;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .card {
            background: #fff;
            border-radius: 18px;
            box-shadow: 0 20px 60px rgba(15, 23, 42, 0.12);
            width: min(500px, 92vw);
            padding: 48px;
        }
        h1 {
            margin: 0 0 8px;
            font-size: 28px;
        }
        p.subtitle {
            margin: 0 0 32px;
            color: var(--muted);
        }
        label {
            font-weight: 600;
            display: block;
            margin-bottom: 6px;
        }
        input[type="text"],
        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 12px 14px;
            border-radius: 10px;
            border: 1px solid #d1d5db;
            font-size: 15px;
            margin-bottom: 18px;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        input:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.15);
        }
        button {
            width: 100%;
            padding: 12px 18px;
            border: none;
            border-radius: 10px;
            background: var(--primary);
            color: #fff;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s, transform 0.2s;
        }
        button:hover {
            background: var(--primary-dark);
            transform: translateY(-1px);
        }
        .errors {
            background: #fee2e2;
            color: #b91c1c;
            border: 1px solid #fecaca;
            border-radius: 10px;
            padding: 12px 16px;
            margin-bottom: 16px;
        }
        .checkbox {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            color: var(--muted);
            margin-bottom: 20px;
        }
        .checkbox input {
            width: auto;
        }
        .hint {
            margin-top: 20px;
            font-size: 13px;
            color: var(--muted);
            text-align: center;
        }
        .hint a {
            color: var(--primary-dark);
            text-decoration: none;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <section class="card">
        <h1>Create your account</h1>
        <p class="subtitle">Sign up to access the employee dashboard.</p>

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
            <label for="name">Full name</label>
            <input type="text" id="name" name="name" value="<?php echo e($_POST['name'] ?? ''); ?>" required>

            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?php echo e($_POST['email'] ?? ''); ?>" required>

            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>

            <label for="password_confirmation">Confirm password</label>
            <input type="password" id="password_confirmation" name="password_confirmation" required>

            <label class="checkbox">
                <input type="checkbox" name="remember" <?php echo !empty($_POST['remember']) ? 'checked' : ''; ?>>
                Keep me signed in after registration
            </label>

            <button type="submit">Create account</button>
        </form>

        <p class="hint">
            Already registered?
            <a href="login.php">Sign in</a>
        </p>
    </section>
</body>
</html>

