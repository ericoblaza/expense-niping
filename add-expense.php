<?php
include 'config.php';

if (!isLoggedIn()) {
    $_SESSION['user_id'] = 1;
}

$userId = getUserId();
$message = '';

// Ensure user exists in DB (e.g. they completed setup); otherwise creating categories would fail
$userExists = $conn->query("SELECT 1 FROM users WHERE id = $userId");
if (!$userExists || $userExists->num_rows === 0) {
    header('Location: setup.php');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category_id = intval($_POST['category_id']);
    $amount = floatval($_POST['amount']);
    $description = $_POST['description'];
    $expense_date = $_POST['expense_date'];

    if ($amount > 0 && $category_id > 0 && $expense_date) {
        $stmt = $conn->prepare("INSERT INTO expenses (user_id, category_id, amount, description, expense_date) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iidss", $userId, $category_id, $amount, $description, $expense_date);

        if ($stmt->execute()) {
            $message = "<div class='success'>✓ Expense added successfully!</div>";
            $_POST = []; // Clear form

            // Notify to Gmail: goals and progress
            $userRow = $conn->query("SELECT email FROM users WHERE id = $userId")->fetch_assoc();
            $userEmail = $userRow['email'] ?? '';
            if ($userEmail !== '' && $userEmail !== 'user@expense.local' && filter_var($userEmail, FILTER_VALIDATE_EMAIL)) {
                $currentMonth = (int) date('n');
                $currentYear = (int) date('Y');
                $goalsRes = $conn->query("SELECT id, goal_name, goal_category, monthly_target, annual_target FROM goals WHERE user_id = $userId ORDER BY goal_category, goal_name");
                $goalsList = [];
                while ($g = $goalsRes->fetch_assoc()) {
                    $goalsList[] = $g;
                }
                $spent = [];
                foreach ($goalsList as $goal) {
                    $goalName = $conn->real_escape_string($goal['goal_name']);
                    $sumRes = $conn->query("SELECT COALESCE(SUM(e.amount), 0) as total FROM expenses e JOIN categories c ON e.category_id = c.id WHERE e.user_id = $userId AND YEAR(e.expense_date) = $currentYear AND MONTH(e.expense_date) = $currentMonth AND c.name LIKE '%$goalName%'");
                    $spent[$goal['id']] = $sumRes && ($r = $sumRes->fetch_assoc()) ? (float) $r['total'] : 0;
                }
                $totalMonthly = 0;
                $totalSpent = 0;
                $rows = '';
                foreach ($goalsList as $goal) {
                    $totalMonthly += (float) $goal['monthly_target'];
                    $s = $spent[$goal['id']] ?? 0;
                    $totalSpent += $s;
                    $pct = ($goal['monthly_target'] > 0) ? min(100, round($s / $goal['monthly_target'] * 100, 1)) : 0;
                    $rows .= '<tr><td>' . htmlspecialchars($goal['goal_name']) . '</td><td>' . formatMoney($goal['monthly_target']) . '</td><td>' . formatMoney($s) . '</td><td>' . $pct . '%</td></tr>';
                }
                $left = $totalMonthly - $totalSpent;
                $monthName = date('F Y');
                $html = '<div style="font-family:sans-serif;max-width:500px;">';
                $html .= '<h2 style="color:#831843;">Goals & progress</h2>';
                $html .= '<p>You added an expense. Here\'s where you stand for <strong>' . $monthName . '</strong>.</p>';
                $html .= '<p><strong>Monthly target (total):</strong> ' . formatMoney($totalMonthly) . '<br><strong>Spent toward goals this month:</strong> ' . formatMoney($totalSpent) . '<br><strong>Left to put in:</strong> ' . formatMoney($left) . '</p>';
                $html .= '<table style="width:100%;border-collapse:collapse;"><tr style="background:#fce7f3;"><th style="text-align:left;padding:8px;">Goal</th><th style="padding:8px;">Target</th><th style="padding:8px;">Spent</th><th style="padding:8px;">Progress</th></tr>' . $rows . '</table>';
                $html .= '<p style="margin-top:20px;color:#9d174d;">Keep it up! 💕</p></div>';
                include_once __DIR__ . '/mail_helper.php';
                sendExpenseTrackerMail($userEmail, 'Goals & progress – ' . $monthName, $html);
            }
        } else {
            $message = "<div class='error'>✗ Error adding expense: " . $stmt->error . "</div>";
        }
        $stmt->close();
    } else {
        $message = "<div class='error'>✗ Please fill in all required fields correctly</div>";
    }
}

// Get categories
$categoriesResult = $conn->query("SELECT id, name, color FROM categories WHERE user_id = $userId ORDER BY name");

// If no categories exist, create default ones
if ($categoriesResult->num_rows === 0) {
    $defaultCategories = [
        ['Food', '#e74c3c'],
        ['Transport', '#3498db'],
        ['Entertainment', '#9b59b6'],
        ['Utilities', '#f39c12'],
        ['Shopping', '#1abc9c'],
        ['Savings', '#2ecc71'],
        ['Emergency', '#e67e22'],
        ['Cats', '#9b59b6'],
        ['Other', '#95a5a6']
    ];
    
    foreach ($defaultCategories as $cat) {
        $stmt = $conn->prepare("INSERT INTO categories (user_id, name, color) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $userId, $cat[0], $cat[1]);
        $stmt->execute();
        $stmt->close();
    }
    
    // Refresh categories list
    $categoriesResult = $conn->query("SELECT id, name, color FROM categories WHERE user_id = $userId ORDER BY name");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Expense - Expense Tracker</title>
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
            max-width: 540px;
            margin: 0 auto;
        }

        .card {
            background: #fdfdfc;
            padding: 30px;
            border-radius: 20px;
            box-shadow: 0 16px 40px rgba(15, 23, 42, 0.06);
            border: 1px solid rgba(148, 163, 184, 0.25);
        }

        h1 { color: #374151; margin-bottom: 8px; font-size: 24px; font-weight: 700; letter-spacing: 0.02em; }
        .subtitle { color: #6b7280; font-size: 15px; margin-bottom: 28px; }

        .form-group {
            margin-bottom: 20px;
        }

        label { display: block; color: #4b5563; font-weight: 600; margin-bottom: 8px; font-size: 14px; }
        input[type="text"],
        input[type="number"],
        input[type="date"],
        select,
        textarea {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            font-size: 14px;
            font-family: inherit;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #7c9473;
            box-shadow: 0 0 0 4px rgba(124, 148, 115, 0.16);
        }

        textarea {
            resize: vertical;
            min-height: 100px;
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

        .message {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .success { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
        .error { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
        .required { color: #dc2626; }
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
            <h1>➕ Add an expense</h1>
            <p class="subtitle">What did you spend on? Fill this in and we'll remember it.</p>

            <?php echo $message; ?>

            <form method="POST">
                <div class="form-group">
                    <label for="category_id">What category? <span class="required">*</span></label>
                    <select name="category_id" id="category_id" required>
                        <option value="">— Pick one —</option>
                        <?php while ($category = $categoriesResult->fetch_assoc()): ?>
                            <option value="<?php echo $category['id']; ?>" 
                                    data-color="<?php echo esc($category['color']); ?>">
                                <?php echo esc($category['name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="amount">How much? (₱) <span class="required">*</span></label>
                    <input type="number" name="amount" id="amount" 
                           step="0.01" min="0" placeholder="0.00" required
                           value="<?php echo isset($_POST['amount']) ? esc($_POST['amount']) : ''; ?>">
                    <div class="form-note">The amount you spent</div>
                </div>

                <div class="form-group">
                    <label for="expense_date">When? <span class="required">*</span></label>
                    <input type="date" name="expense_date" id="expense_date" required
                           value="<?php echo isset($_POST['expense_date']) ? esc($_POST['expense_date']) : date('Y-m-d'); ?>">
                    <div class="form-note">Date of this expense</div>
                </div>

                <div class="form-group">
                    <label for="description">Note (optional)</label>
                    <textarea name="description" id="description" 
                              placeholder="e.g. Lunch with friends"><?php echo isset($_POST['description']) ? esc($_POST['description']) : ''; ?></textarea>
                    <div class="form-note">Anything to remember this by</div>
                </div>

                <div class="button-group">
                    <button type="submit" class="btn-primary">💾 Save</button>
                    <a href="index.php" class="btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>

<?php
$conn->close();
?>
