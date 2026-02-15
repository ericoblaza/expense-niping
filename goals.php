<?php
include 'config.php';

if (!isLoggedIn()) {
    $_SESSION['user_id'] = 1;
}

$userId = getUserId();
$message = '';

// Get current month and year
$currentMonth = date('n');
$currentYear = date('Y');

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'update') {
        $goal_id = intval($_POST['goal_id']);
        $monthly_target = floatval($_POST['monthly_target']);

        if ($monthly_target > 0) {
            $annual_target = $monthly_target * 12;
            $stmt = $conn->prepare("UPDATE goals SET monthly_target = ?, annual_target = ? WHERE id = ? AND user_id = ?");
            $stmt->bind_param("ddii", $monthly_target, $annual_target, $goal_id, $userId);

            if ($stmt->execute()) {
                $message = "<div class='success'>✓ Goal updated successfully!</div>";
            } else {
                $message = "<div class='error'>✗ Error updating goal</div>";
            }
            $stmt->close();
        }
    }
}

// Get all goals
$goalsResult = $conn->query("SELECT * FROM goals WHERE user_id = $userId ORDER BY goal_category, goal_name");
$goals = [];
while ($goal = $goalsResult->fetch_assoc()) {
    $goals[] = $goal;
}

// If no goals exist yet, create default ones so the page isn't all zeros
if (count($goals) === 0) {
    $defaults = [
        ['Savings', 'Savings', 1500, 18000],
        ['PAGIBIG MP2', 'Investment', 5000, 60000],
        ['Emergency Save', 'Emergency', 1000, 12000],
        ['Liquid $', 'Liquid', 1500, 18000],
        ['Cats', 'Pets', 3000, 36000],
    ];
    $stmt = $conn->prepare("INSERT INTO goals (user_id, goal_name, goal_category, monthly_target, annual_target) VALUES (?, ?, ?, ?, ?)");
    foreach ($defaults as $d) {
        $stmt->bind_param("issdd", $userId, $d[0], $d[1], $d[2], $d[3]);
        $stmt->execute();
    }
    $stmt->close();
    // Reload goals
    $goalsResult = $conn->query("SELECT * FROM goals WHERE user_id = $userId ORDER BY goal_category, goal_name");
    $goals = [];
    while ($goal = $goalsResult->fetch_assoc()) {
        $goals[] = $goal;
    }
}

// Calculate spent amounts for each goal
$spent = [];
foreach ($goals as $goal) {
    $goalName = $goal['goal_name'];
    $expensesResult = $conn->query("
        SELECT COALESCE(SUM(e.amount), 0) as total
        FROM expenses e
        JOIN categories c ON e.category_id = c.id
        WHERE e.user_id = $userId
        AND YEAR(e.expense_date) = $currentYear
        AND MONTH(e.expense_date) = $currentMonth
        AND c.name LIKE '%$goalName%'
    ");
    $row = $expensesResult->fetch_assoc();
    $spent[$goal['id']] = $row['total'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Financial Goals - Expense Tracker</title>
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
            max-width: 1000px;
            margin: 0 auto;
        }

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

        .message {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .success {
            background: #e4ede4;
            color: #365a3c;
            border: 1px solid #c4d9c4;
        }

        .error {
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
        }

        .goals-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .goal-card {
            background: linear-gradient(135deg, #7c9473 0%, #66785d 100%);
            color: white;
            padding: 20px;
            border-radius: 16px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 8px 24px rgba(102, 120, 93, 0.25);
        }

        .goal-card::before {
            content: '';
            position: absolute;
            top: 0;
            right: -50px;
            width: 150px;
            height: 150px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }

        .goal-content {
            position: relative;
            z-index: 1;
        }

        .goal-emoji {
            font-size: 32px;
            margin-bottom: 10px;
        }

        .goal-name {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .goal-category {
            font-size: 12px;
            opacity: 0.8;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .goal-stats {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.2);
        }

        .stat-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 14px;
        }

        .stat-label {
            opacity: 0.9;
        }

        .stat-value {
            font-weight: 600;
        }

        .progress-bar {
            background: rgba(255, 255, 255, 0.2);
            height: 8px;
            border-radius: 4px;
            margin: 15px 0;
            overflow: hidden;
        }

        .progress-fill {
            background: rgba(255, 255, 255, 0.9);
            height: 100%;
            border-radius: 4px;
            transition: width 0.3s ease;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }

        .summary-box {
            background: #f5f5f4;
            padding: 20px;
            border-radius: 14px;
            border-left: 4px solid #7c9473;
        }
        .summary-label { color: #6b7280; font-size: 12px; text-transform: uppercase; margin-bottom: 8px; font-weight: 600; letter-spacing: 0.06em; }
        .summary-value { color: #374151; font-size: 24px; font-weight: bold; }

        .edit-form {
            display: none;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid rgba(255, 255, 255, 0.2);
        }

        .edit-form.active {
            display: block;
        }

        .edit-form input {
            width: 100%;
            padding: 8px;
            border: none;
            border-radius: 4px;
            margin-bottom: 10px;
            font-size: 14px;
        }

        .edit-buttons {
            display: flex;
            gap: 10px;
        }

        .edit-buttons button {
            flex: 1;
            padding: 8px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
        }

        .btn-save { background: white; color: #db2777; }
        .btn-save:hover { background: #fdf2f8; }
        .btn-cancel { background: rgba(255, 255, 255, 0.2); color: white; }
        .btn-cancel:hover { background: rgba(255, 255, 255, 0.3); }
        .btn-edit {
            background: rgba(255, 255, 255, 0.25);
            color: white;
            border: none;
            padding: 8px 14px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
            margin-top: 10px;
            width: 100%;
        }
        .btn-edit:hover { background: rgba(255, 255, 255, 0.35); }

        .status-on-track {
            color: #27ae60;
            font-weight: 600;
        }

        .status-over-budget {
            color: #e74c3c;
            font-weight: 600;
        }

        .emoji-savings { color: #f1c40f; }
        .emoji-investment { color: #3498db; }
        .emoji-emergency { color: #e74c3c; }
        .emoji-liquid { color: #2ecc71; }
        .emoji-pets { color: #9b59b6; }
    </style>
</head>
<body>
    <div class="container">
        <div class="back-link">
            <a href="index.php">Back to Dashboard</a>
        </div>

        <div class="card">
            <h1>🎯 Your goals</h1>
            <p class="subtitle">See how much you're putting toward savings, emergency fund, and other targets</p>

            <?php echo $message; ?>

            <div class="summary-grid">
                <?php
                $totalMonthly = 0;
                $totalAnnual = 0;
                $totalSpent = 0;

                foreach ($goals as $goal) {
                    $totalMonthly += $goal['monthly_target'];
                    $totalAnnual += $goal['annual_target'];
                    $totalSpent += $spent[$goal['id']];
                }
                ?>
                <div class="summary-box">
                    <div class="summary-label">Monthly target (total)</div>
                    <div class="summary-value"><?php echo formatMoney($totalMonthly); ?></div>
                </div>
                <div class="summary-box">
                    <div class="summary-label">Yearly target (total)</div>
                    <div class="summary-value"><?php echo formatMoney($totalAnnual); ?></div>
                </div>
                <div class="summary-box">
                    <div class="summary-label">Spent toward goals this month</div>
                    <div class="summary-value"><?php echo formatMoney($totalSpent); ?></div>
                </div>
                <div class="summary-box">
                    <div class="summary-label">Left to put in this month</div>
                    <div class="summary-value"><?php echo formatMoney($totalMonthly - $totalSpent); ?></div>
                </div>
            </div>
        </div>

        <div class="goals-grid">
            <?php
            $emojis = [
                'Savings' => '💰',
                'PAGIBIG MP2' => '🏠',
                'Emergency Save' => '🆘',
                'Liquid $' => '💵',
                'Cats' => '🐱'
            ];

            foreach ($goals as $goal):
                $goalId = $goal['id'];
                $spentAmount = $spent[$goalId];
                $monthlyTarget = $goal['monthly_target'];
                $percentage = ($monthlyTarget > 0) ? ($spentAmount / $monthlyTarget * 100) : 0;
                $percentage = min(100, $percentage);
                $emoji = $emojis[$goal['goal_name']] ?? '📌';
            ?>
                <div class="goal-card">
                    <div class="goal-content">
                        <div class="goal-emoji"><?php echo $emoji; ?></div>
                        <div class="goal-name"><?php echo esc($goal['goal_name']); ?></div>
                        <div class="goal-category"><?php echo esc($goal['goal_category']); ?></div>

                        <div class="goal-stats">
                            <div class="stat-row">
                                <span class="stat-label">Goal this month:</span>
                                <span class="stat-value"><?php echo formatMoney($monthlyTarget); ?></span>
                            </div>
                            <div class="stat-row">
                                <span class="stat-label">Already put in:</span>
                                <span class="stat-value"><?php echo formatMoney($spentAmount); ?></span>
                            </div>
                            <div class="stat-row">
                                <span class="stat-label">Left:</span>
                                <span class="stat-value"><?php echo formatMoney(max(0, $monthlyTarget - $spentAmount)); ?></span>
                            </div>

                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?php echo $percentage; ?>%"></div>
                            </div>

                            <div class="stat-row">
                                <span class="stat-label">Progress:</span>
                                <span class="stat-value"><?php echo round($percentage, 1); ?>%</span>
                            </div>
                        </div>

                        <button class="btn-edit" onclick="toggleEdit(<?php echo $goalId; ?>)">✏️ Edit Target</button>

                        <div class="edit-form" id="edit-form-<?php echo $goalId; ?>">
                            <form method="POST">
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="goal_id" value="<?php echo $goalId; ?>">
                                <input type="number" name="monthly_target" step="0.01" value="<?php echo $monthlyTarget; ?>" required>
                                <div class="edit-buttons">
                                    <button type="submit" class="btn-save">Save</button>
                                    <button type="button" class="btn-cancel" onclick="toggleEdit(<?php echo $goalId; ?>)">Cancel</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <script>
        function toggleEdit(goalId) {
            const form = document.getElementById('edit-form-' + goalId);
            form.classList.toggle('active');
        }
    </script>
</body>
</html>

<?php
$conn->close();
?>
