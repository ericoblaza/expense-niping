<?php
include 'config.php';

if (!isLoggedIn()) {
    $_SESSION['user_id'] = 1;
}

$userId = 1;
$error = '';

// Check if already set up (user exists and has salary set)
$userCheck = $conn->query("SELECT monthly_salary FROM users WHERE id = $userId");
$row = $userCheck ? $userCheck->fetch_assoc() : null;

if ($row && (float)$row['monthly_salary'] > 0) {
    header('Location: index.php');
    exit;
}

// Process form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $salary = floatval($_POST['salary'] ?? 0);
    $email = trim($_POST['email'] ?? '');
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $email = '';
    }
    
    if ($name !== '' && $salary > 0) {
        $userExists = ($row !== null);
        $emailToSave = $email !== '' ? $email : 'user@expense.local';
        if (!$userExists) {
            $stmt = $conn->prepare("INSERT INTO users (id, name, email, password, monthly_salary) VALUES (?, ?, ?, 'demo', ?)");
            $stmt->bind_param("issd", $userId, $name, $emailToSave, $salary);
        } else {
            $stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, monthly_salary = ? WHERE id = ?");
            $stmt->bind_param("ssdi", $name, $emailToSave, $salary, $userId);
        }
        if ($stmt->execute()) {
            $stmt->close();
            if ($email !== '') {
                include_once __DIR__ . '/mail_helper.php';
                $firstTime = !$userExists;
                $subject = $firstTime ? 'Oy ga save na oh! 🌸' : 'Your profile was updated';
                $body = $firstTime
                    ? '<p style="font-size:18px;">Oy ga save na oh!</p><p>You\'re all set. Start adding your expenses and we\'ll help you track your goals.</p><p>— Expense Tracker 💕</p>'
                    : '<p>Your name and monthly salary were updated. Keep saving!</p><p>— Expense Tracker 💕</p>';
                sendExpenseTrackerMail($email, $subject, $body);
            }
            header('Location: index.php');
            exit;
        }
        $stmt->close();
        $error = 'Something went wrong. Please try again.';
    } else {
        $error = 'Please enter your name and a valid monthly amount.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome - Expense Tracker</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', 'Nunito', sans-serif;
            background: linear-gradient(135deg, #f9fafb 0%, #e5e7eb 40%, #ede9fe 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            color: #374151;
        }
        .box {
            background: #fdfdfc;
            padding: 48px 40px;
            border-radius: 20px;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 16px 40px rgba(15, 23, 42, 0.06), 0 4px 12px rgba(15,23,42,0.03);
            border: 1px solid rgba(148, 163, 184, 0.25);
        }
        .welcome-emoji { font-size: 48px; text-align: center; margin-bottom: 12px; }
        h1 {
            color: #374151;
            font-size: 26px;
            text-align: center;
            margin-bottom: 8px;
            font-weight: 700;
            letter-spacing: 0.02em;
        }
        .intro {
            color: #6b7280;
            font-size: 15px;
            text-align: center;
            margin-bottom: 32px;
            line-height: 1.5;
        }
        .error {
            background: #fef2f2;
            color: #b91c1c;
            padding: 12px 16px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 14px;
            border: 1px solid #fecaca;
        }
        .form-group { margin-bottom: 20px; }
        label {
            display: block;
            color: #4b5563;
            font-weight: 600;
            font-size: 14px;
            margin-bottom: 8px;
        }
        .hint { color: #6b7280; font-size: 12px; margin-top: 4px; font-weight: 400; }
        input {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            font-size: 16px;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        input:focus {
            outline: none;
            border-color: #7c9473;
            box-shadow: 0 0 0 4px rgba(124, 148, 115, 0.16);
        }
        input::placeholder { color: #d1d5db; }
        .btn-primary {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #ec4899 0%, #db2777 100%);
            color: white;
            border: none;
            border-radius: 999px;
            font-size: 17px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: background 0.2s ease, box-shadow 0.2s ease, transform 0.08s ease;
        }
        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgba(236, 72, 153, 0.35);
        }
        .btn-primary:active {
            transform: translateY(0);
            box-shadow: 0 4px 12px rgba(236, 72, 153, 0.25);
        }
    </style>
</head>
<body>
    <div class="box">
        <div class="welcome-emoji">🌸</div>
        <h1>Hi! Let's get you started</h1>
        <p class="intro">We just need two things so you can start tracking your money easily.</p>
        <?php if ($error): ?>
            <div class="error"><?php echo esc($error); ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="form-group">
                <label for="name">Your name</label>
                <input type="text" name="name" id="name" placeholder="e.g. Ela" required>
                <div class="hint">What should we call you?</div>
            </div>
            <div class="form-group">
                <label for="salary">Monthly salary (₱)</label>
                <input type="number" name="salary" id="salary" placeholder="15000" step="0.01" min="0.01" required>
                <div class="hint">Your total income per month — we'll use this to show how much you have left.</div>
            </div>
            <div class="form-group">
                <label for="email">Gmail (optional)</label>
                <input type="email" name="email" id="email" placeholder="e.g. ela@gmail.com">
                <div class="hint">We'll send you a welcome note and updates when you add expenses (goals & progress).</div>
            </div>
            <button type="submit" class="btn-primary">Get started →</button>
        </form>
    </div>
</body>
</html>
<?php $conn->close(); ?>
