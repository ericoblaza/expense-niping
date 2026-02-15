<?php
include 'config.php';

// Demo login - in production, you'd have proper authentication
if (!isLoggedIn()) {
    $_SESSION['user_id'] = 1; // Demo user
    $_SESSION['user_name'] = 'Ela';
}

$userId = getUserId();

// Handle remove expense
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_expense') {
    $expenseId = intval($_POST['expense_id'] ?? 0);
    if ($expenseId > 0) {
        $stmt = $conn->prepare("DELETE FROM expenses WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $expenseId, $userId);
        $stmt->execute();
        $stmt->close();
    }
    header('Location: index.php');
    exit;
}

// Get monthly salary - with fallback
$salaryResult = $conn->query("SELECT monthly_salary FROM users WHERE id = $userId");
if ($salaryResult && $salaryResult->num_rows > 0) {
    $salaryRow = $salaryResult->fetch_assoc();
    $monthlySalary = floatval($salaryRow['monthly_salary']);
} else {
    $monthlySalary = 15000; // Fallback default
}

// Get current month expenses
$currentMonth = date('Y-m');
$expensesResult = $conn->query("
    SELECT SUM(amount) as total FROM expenses 
    WHERE user_id = $userId 
    AND DATE_FORMAT(expense_date, '%Y-%m') = '$currentMonth'
");
$expensesRow = $expensesResult->fetch_assoc();
$totalExpenses = floatval($expensesRow['total'] ?? 0);

$remainingBalance = $monthlySalary - $totalExpenses;

// Get expenses by category
$categoryResult = $conn->query("
    SELECT c.id, c.name, c.color, SUM(e.amount) as total, COUNT(e.id) as count
    FROM categories c
    LEFT JOIN expenses e ON c.id = e.category_id 
    AND e.user_id = $userId 
    AND DATE_FORMAT(e.expense_date, '%Y-%m') = '$currentMonth'
    WHERE c.user_id = $userId
    GROUP BY c.id
    ORDER BY total DESC
");

// Get recent expenses
$recentResult = $conn->query("
    SELECT e.id, e.amount, e.description, e.expense_date, c.name, c.color
    FROM expenses e
    JOIN categories c ON e.category_id = c.id
    WHERE e.user_id = $userId
    AND DATE_FORMAT(e.expense_date, '%Y-%m') = '$currentMonth'
    ORDER BY e.expense_date DESC
    LIMIT 10
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Expense Tracker</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', 'Nunito', sans-serif;
            background: linear-gradient(135deg, #f9fafb 0%, #e5e7eb 40%, #ede9fe 100%);
            min-height: 100vh;
            padding: 20px;
            color: #374151;
        }
        .container { max-width: 1200px; margin: 0 auto; }
        header {
            background: #fdfdfc;
            padding: 28px 32px;
            border-radius: 20px;
            margin-bottom: 28px;
            box-shadow: 0 16px 40px rgba(15, 23, 42, 0.06), 0 4px 12px rgba(15,23,42,0.03);
            border: 1px solid rgba(148, 163, 184, 0.25);
        }
        header h1 { color: #374151; margin-bottom: 6px; font-size: 28px; font-weight: 700; letter-spacing: 0.02em; }
        header p { color: #6b7280; font-size: 15px; }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 28px;
        }
        .stat-card {
            background: #fdfdfc;
            padding: 24px;
            border-radius: 16px;
            box-shadow: 0 12px 30px rgba(15, 23, 42, 0.05);
            border: 1px solid rgba(148, 163, 184, 0.25);
        }
        .stat-label {
            color: #6b7280;
            font-size: 13px;
            margin-bottom: 8px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.06em;
        }
        .stat-value { font-size: 26px; font-weight: bold; color: #374151; }
        .stat-value.positive { color: #3f7d5a; }
        .stat-value.negative { color: #b91c1c; }
        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
            margin-bottom: 28px;
        }
        .card {
            background: #fdfdfc;
            padding: 26px;
            border-radius: 16px;
            box-shadow: 0 12px 30px rgba(15, 23, 42, 0.05);
            border: 1px solid rgba(148, 163, 184, 0.25);
        }
        .card h2 {
            color: #374151;
            margin-bottom: 18px;
            font-size: 18px;
            border-bottom: 2px solid #fce7f3;
            padding-bottom: 12px;
            font-weight: 700;
        }
        .btn-primary,
        .btn-secondary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 12px 20px;
            border-radius: 999px;
            border: none;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            gap: 6px;
            transition: background 0.2s ease, box-shadow 0.2s ease, transform 0.08s ease;
        }
        .btn-primary {
            background: linear-gradient(135deg, #ec4899 0%, #db2777 100%);
            color: #ffffff;
        }
        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(236, 72, 153, 0.3);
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
            box-shadow: 0 4px 12px rgba(244, 114, 182, 0.2);
            transform: translateY(-1px);
        }
        .category-item {
            display: flex;
            align-items: center;
            padding: 14px;
            margin-bottom: 10px;
            background: #f5f5f4;
            border-radius: 12px;
            border-left: 4px solid #7c9473;
        }
        .category-color { width: 22px; height: 22px; border-radius: 50%; margin-right: 14px; }
        .category-info { flex: 1; }
        .category-name { color: #374151; font-weight: 600; margin-bottom: 2px; }
        .category-count { color: #6b7280; font-size: 12px; }
        .category-amount { font-weight: bold; color: #374151; font-size: 16px; }
        .expense-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 14px 0;
            border-bottom: 1px solid #e5e7eb;
        }
        .expense-row:last-child { border-bottom: none; }
        .expense-left { flex: 1; }
        .expense-row-right { display: flex; align-items: center; gap: 12px; }
        .expense-remove-form { margin: 0; }
        .expense-remove-btn {
            background: #f7e0e4;
            color: #7c2d4f;
            border: 1px solid rgba(244, 114, 182, 0.25);
            width: 28px;
            height: 28px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            line-height: 1;
            padding: 0;
            transition: background 0.2s;
        }
        .expense-remove-btn:hover { background: #f4ccd5; }
        .expense-category {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 8px;
            font-size: 12px;
            color: white;
            margin-bottom: 4px;
        }
        .expense-description { color: #4b5563; font-weight: 500; }
        .expense-date { color: #6b7280; font-size: 12px; margin-top: 2px; }
        .expense-amount { font-weight: bold; color: #b91c1c; font-size: 16px; }
        .action-buttons { margin-top: 18px; display: flex; flex-wrap: wrap; gap: 10px; }
        .empty-state { text-align: center; padding: 40px 20px; color: #6b7280; }
        .empty-state p { margin-bottom: 8px; font-size: 15px; }
        @media (max-width: 768px) {
            .content-grid { grid-template-columns: 1fr; }
            .stats-grid { grid-template-columns: 1fr; }
            header { padding: 22px; }
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>🌸 Your Money at a Glance</h1>
            <p>See how much you have, what you spent, and what's left — all in one place</p>
        </header>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">💰 Monthly income</div>
                <div class="stat-value"><?php echo formatMoney($monthlySalary); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">📤 Spent this month</div>
                <div class="stat-value negative"><?php echo formatMoney($totalExpenses); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">✨ What's left</div>
                <div class="stat-value <?php echo $remainingBalance >= 0 ? 'positive' : 'negative'; ?>">
                    <?php echo formatMoney($remainingBalance); ?>
                </div>
            </div>
        </div>

        <div class="content-grid">
            <div class="card">
                <h2>📋 Latest expenses</h2>
                <?php if ($recentResult->num_rows > 0): ?>
                    <?php while ($expense = $recentResult->fetch_assoc()): ?>
                        <div class="expense-row">
                            <div class="expense-left">
                                <div>
                                    <span class="expense-category" style="background-color: <?php echo esc($expense['color']); ?>;">
                                        <?php echo esc($expense['name']); ?>
                                    </span>
                                </div>
                                <div class="expense-description"><?php echo esc($expense['description'] ?? 'No description'); ?></div>
                                <div class="expense-date"><?php echo formatDate($expense['expense_date']); ?></div>
                            </div>
                            <div class="expense-row-right">
                                <div class="expense-amount"><?php echo formatMoney($expense['amount']); ?></div>
                                <form method="POST" class="expense-remove-form" onsubmit="return confirm('Remove this expense?');">
                                    <input type="hidden" name="action" value="delete_expense">
                                    <input type="hidden" name="expense_id" value="<?php echo (int)$expense['id']; ?>">
                                    <button type="submit" class="expense-remove-btn" title="Remove">✕</button>
                                </form>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <p>No expenses yet — add your first one below!</p>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card">
                <h2>📂 Spending by category</h2>
                <?php if ($categoryResult->num_rows > 0): ?>
                    <?php while ($category = $categoryResult->fetch_assoc()): ?>
                        <?php if ($category['total'] > 0): ?>
                            <div class="category-item">
                                <div class="category-color" style="background-color: <?php echo esc($category['color']); ?>;"></div>
                                <div class="category-info">
                                    <div class="category-name"><?php echo esc($category['name']); ?></div>
                                    <div class="category-count"><?php echo $category['count']; ?> transaction<?php echo $category['count'] != 1 ? 's' : ''; ?></div>
                                </div>
                                <div class="category-amount"><?php echo formatMoney($category['total']); ?></div>
                            </div>
                        <?php endif; ?>
                    <?php endwhile; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <h2>✨ What do you want to do?</h2>
            <div class="action-buttons">
                <a href="add-expense.php" class="btn-primary">➕ Add an expense</a>
                <a href="categories.php" class="btn-secondary">📂 Categories</a>
                <a href="reports.php" class="btn-secondary">📊 Reports</a>
                <a href="goals.php" class="btn-secondary">🎯 Goals</a>
                <a href="settings.php" class="btn-secondary">⚙️ Settings</a>
            </div>
        </div>
    </div>
</body>
</html>

<?php
$conn->close();
?>
