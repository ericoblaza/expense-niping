<?php
include 'config.php';

if (!isLoggedIn()) {
    $_SESSION['user_id'] = 1;
}

$userId = getUserId();
$message = '';

// Get user info
$userResult = $conn->query("SELECT name, email, monthly_salary FROM users WHERE id = $userId");
$user = $userResult->fetch_assoc();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $monthly_salary = floatval($_POST['monthly_salary']);
    $email = trim($_POST['email'] ?? '');
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $email = $user['email'] ?? '';
    }
    if ($email === '') {
        $email = 'user@expense.local';
    }

    if ($name && $monthly_salary >= 0) {
        $stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, monthly_salary = ? WHERE id = ?");
        $stmt->bind_param("ssdi", $name, $email, $monthly_salary, $userId);

        if ($stmt->execute()) {
            $message = "<div class='success'>✓ Settings updated successfully!</div>";
            $_SESSION['user_name'] = $name;
            $user['name'] = $name;
            $user['email'] = $email;
            $user['monthly_salary'] = $monthly_salary;
            if ($email !== '' && $email !== 'user@expense.local' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                include_once __DIR__ . '/mail_helper.php';
                $testBody = '<p>Your notification email is set! You\'ll get an email with <strong>goals & progress</strong> whenever you add an expense.</p><p>— Expense Tracker 💕</p>';
                $sent = sendExpenseTrackerMail($email, 'Notifications are on – Expense Tracker', $testBody);
                if ($sent) {
                    $message .= " <strong>Check your Gmail (and spam folder) for a test email.</strong>";
                } else {
                    $message .= " <strong>No email was sent.</strong> To get notifications, the app needs Gmail set up in <code>config.php</code> (see README).";
                }
            }
        } else {
            $message = "<div class='error'>✗ Error updating settings</div>";
        }
        $stmt->close();
    } else {
        $message = "<div class='error'>✗ Please fill in all fields correctly</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Expense Tracker</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', 'Nunito', sans-serif;
            background: linear-gradient(135deg, #f9fafb 0%, #e5e7eb 40%, #ede9fe 100%);
            min-height: 100vh;
            padding: 20px;
            color: #374151;
        }

        .container {
            max-width: 640px;
            margin: 0 auto;
        }

        .card {
            background: #fdfdfc;
            padding: 30px;
            border-radius: 20px;
            box-shadow: 0 16px 40px rgba(15, 23, 42, 0.06);
            border: 1px solid rgba(148, 163, 184, 0.25);
            margin-bottom: 20px;
        }
        h1 { color: #374151; margin-bottom: 8px; font-size: 24px; font-weight: 700; letter-spacing: 0.02em; }
        .subtitle { color: #6b7280; font-size: 15px; margin-bottom: 28px; }

        .form-group {
            margin-bottom: 20px;
        }

        label { display: block; color: #4b5563; font-weight: 600; margin-bottom: 8px; }
        input[type="text"], input[type="email"], input[type="number"] {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            font-size: 14px;
            font-family: inherit;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        input:focus {
            outline: none;
            border-color: #7c9473;
            box-shadow: 0 0 0 4px rgba(124, 148, 115, 0.16);
        }

        .button-group {
            display: flex;
            gap: 10px;
            margin-top: 30px;
        }

        .btn-primary,
        .btn-secondary {
            flex: 1;
            padding: 12px 20px;
            border: none;
            border-radius: 999px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: background 0.2s ease, box-shadow 0.2s ease, transform 0.08s ease;
        }

        .btn-primary {
            background: linear-gradient(135deg, #ec4899 0%, #db2777 100%);
            color: #ffffff;
        }
        .btn-primary:hover {
            box-shadow: 0 6px 16px rgba(236, 72, 153, 0.35);
            transform: translateY(-1px);
        }
        .btn-primary:active {
            transform: translateY(0);
            box-shadow: 0 3px 10px rgba(236, 72, 153, 0.25);
        }

        .btn-secondary {
            background: #fce7f3;
            color: #9d174d;
        }
        .btn-secondary:hover {
            background: #fbcfe8;
            box-shadow: 0 4px 12px rgba(244, 114, 182, 0.25);
            transform: translateY(-1px);
        }
        .message { padding: 14px; border-radius: 12px; margin-bottom: 20px; font-weight: 500; }
        .success { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
        .error { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
        .info-box {
            background: #f5f5f4;
            color: #4b5563;
            padding: 16px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 14px;
            border-left: 4px solid #7c9473;
        }
        .info-box code { background: rgba(148, 163, 184, 0.2); padding: 2px 6px; border-radius: 4px; font-size: 13px; }
        .form-note { font-size: 12px; color: #6b7280; margin-top: 5px; }

        .back-link {
            margin-bottom: 24px;
        }
        .back-link a {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            border-radius: 999px;
            font-size: 14px;
            font-weight: 500;
            color: #9d174d;
            text-decoration: none;
            background: #fdf2f8;
            box-shadow: 0 0 0 1px rgba(244, 114, 182, 0.25);
            transition: background 0.15s ease, color 0.15s ease, box-shadow 0.15s ease, transform 0.08s ease;
        }
        .back-link a::before {
            content: "←";
            font-size: 14px;
        }
        .back-link a:hover {
            background: #fce7f3;
            box-shadow: 0 3px 10px rgba(244, 114, 182, 0.35);
            transform: translateY(-1px);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="back-link">
            <a href="index.php">Back to Dashboard</a>
        </div>

        <div class="card">
            <h1>⚙️ Settings</h1>
            <p class="subtitle">Change your name and monthly income here — we use this to show how much you have left.</p>

            <div class="info-box">
                💡 Update your name and monthly salary anytime. Add your Gmail below to get notifications when you add expenses.
                <?php
                $mailConfigured = defined('MAIL_FROM_EMAIL') && trim(MAIL_FROM_EMAIL) !== '' && defined('MAIL_SMTP_PASS') && MAIL_SMTP_PASS !== '';
                if (!$mailConfigured): ?>
                    <br><br><strong>Not getting emails?</strong> The app needs a Gmail App Password in <code>config.php</code> (MAIL_FROM_EMAIL and MAIL_SMTP_PASS). See the README for steps.
                <?php endif; ?>
            </div>

            <?php echo $message; ?>

            <form method="POST">
                <div class="form-group">
                    <label for="name">Your name <span style="color: #dc2626;">*</span></label>
                    <input type="text" name="name" id="name" required
                           value="<?php echo esc($user['name'] ?? 'Ela'); ?>">
                    <div class="form-note">What we call you in the app</div>
                </div>
                <div class="form-group">
                    <label for="email">Gmail (for notifications)</label>
                    <input type="email" name="email" id="email" placeholder="e.g. ela@gmail.com"
                           value="<?php echo esc(($user['email'] ?? '') === 'user@expense.local' ? '' : ($user['email'] ?? '')); ?>">
                    <div class="form-note">We'll send welcome and goals & progress emails when you add expenses</div>
                </div>
                <div class="form-group">
                    <label for="monthly_salary">Monthly salary (₱) <span style="color: #dc2626;">*</span></label>
                    <input type="number" name="monthly_salary" id="monthly_salary" 
                           step="0.01" min="0" required
                           value="<?php echo esc($user['monthly_salary'] ?? 15000); ?>">
                    <div class="form-note">Your total income per month — used to show "what's left"</div>
                </div>
                <div class="button-group">
                    <button type="submit" class="btn-primary">💾 Save</button>
                    <a href="index.php" class="btn-secondary">Cancel</a>
                </div>
            </form>
        </div>

        <div class="card">
            <h2 style="color: #831843; margin-bottom: 16px; font-size: 18px;">About</h2>
            <p style="color: #9d174d; line-height: 1.6; margin-bottom: 12px;">
                <strong>Expense Tracker</strong> para maka save ka! labyou baby :> 💕
            </p>
            <p style="color: #be185d; font-size: 12px;">Version 1.0</p>
        </div>
    </div>
</body>
</html>

<?php
$conn->close();
?>
