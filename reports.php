<?php
include 'config.php';

if (!isLoggedIn()) {
    $_SESSION['user_id'] = 1;
}

$userId = getUserId();

// Get filter parameters
$month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
$category_filter = isset($_GET['category']) ? intval($_GET['category']) : 0;

// Get months available
$monthsResult = $conn->query("
    SELECT DISTINCT DATE_FORMAT(expense_date, '%Y-%m') as month
    FROM expenses
    WHERE user_id = $userId
    ORDER BY month DESC
");

// Get all categories for filter dropdown
$categoriesResult = $conn->query("SELECT id, name FROM categories WHERE user_id = $userId ORDER BY name");

// Build expense query
$query = "
    SELECT e.id, e.amount, e.description, e.expense_date, c.name, c.color
    FROM expenses e
    JOIN categories c ON e.category_id = c.id
    WHERE e.user_id = $userId
    AND DATE_FORMAT(e.expense_date, '%Y-%m') = '$month'
";

if ($category_filter > 0) {
    $query .= " AND e.category_id = $category_filter";
}

$query .= " ORDER BY e.expense_date DESC";

$expensesResult = $conn->query($query);

// Get summary data
$summaryQuery = "
    SELECT 
        COUNT(*) as total_count,
        SUM(e.amount) as total_amount,
        MIN(e.amount) as min_amount,
        MAX(e.amount) as max_amount,
        AVG(e.amount) as avg_amount
    FROM expenses e
    WHERE e.user_id = $userId
    AND DATE_FORMAT(e.expense_date, '%Y-%m') = '$month'
";

if ($category_filter > 0) {
    $summaryQuery .= " AND e.category_id = $category_filter";
}

$summaryResult = $conn->query($summaryQuery);
$summary = $summaryResult->fetch_assoc();

// Get category breakdown
$categoryBreakdownQuery = "
    SELECT c.id, c.name, c.color, COUNT(e.id) as count, SUM(e.amount) as total
    FROM categories c
    LEFT JOIN expenses e ON c.id = e.category_id 
    AND e.user_id = $userId 
    AND DATE_FORMAT(e.expense_date, '%Y-%m') = '$month'
    WHERE c.user_id = $userId
    GROUP BY c.id
    HAVING total > 0
    ORDER BY total DESC
";

$categoryBreakdownResult = $conn->query($categoryBreakdownQuery);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Expense Tracker</title>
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
        .subtitle { color: #6b7280; font-size: 15px; margin-bottom: 20px; }

        .filters {
            display: flex;
            gap: 15px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }

        .filter-group {
            flex: 1;
            min-width: 200px;
        }

        label { display: block; color: #4b5563; font-weight: 600; margin-bottom: 8px; font-size: 14px; }
        select {
            width: 100%;
            padding: 12px 14px;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            font-size: 14px;
            font-family: inherit;
        }
        select:focus { outline: none; border-color: #7c9473; }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 28px;
        }
        .stat-box {
            background: #f5f5f4;
            padding: 16px;
            border-radius: 12px;
            border-left: 4px solid #7c9473;
        }
        .stat-label { color: #6b7280; font-size: 12px; text-transform: uppercase; margin-bottom: 5px; font-weight: 600; letter-spacing: 0.06em; }
        .stat-value { color: #374151; font-size: 20px; font-weight: bold; }

        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
        }

        h2 {
            color: #374151;
            margin-bottom: 18px;
            font-size: 18px;
            border-bottom: 2px solid #e5e7eb;
            padding-bottom: 12px;
            font-weight: 700;
        }

        .expense-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px;
            border-bottom: 1px solid #e5e7eb;
        }

        .expense-row:last-child {
            border-bottom: none;
        }

        .expense-left {
            flex: 1;
        }

        .expense-category {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 12px;
            color: white;
            margin-bottom: 5px;
            margin-right: 10px;
        }

        .expense-description { color: #4b5563; font-weight: 500; margin-bottom: 3px; }
        .expense-date { color: #6b7280; font-size: 12px; }
        .expense-amount { font-weight: bold; color: #b91c1c; font-size: 16px; }
        .category-item {
            display: flex;
            align-items: center;
            padding: 14px;
            margin-bottom: 10px;
            background: #f5f5f4;
            border-radius: 12px;
            border-left: 4px solid #7c9473;
        }

        .category-color {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            margin-right: 15px;
        }

        .category-info {
            flex: 1;
        }

        .category-name { color: #374151; font-weight: 600; }
        .category-count { color: #6b7280; font-size: 12px; }
        .category-amount { font-weight: bold; color: #374151; font-size: 14px; }
        .empty-state { text-align: center; padding: 40px 20px; color: #6b7280; }

        .pie-chart {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
            margin-top: 15px;
        }

        .chart-item {
            background: #fdf2f8;
            padding: 12px;
            border-radius: 10px;
            border-left: 4px solid #ec4899;
        }
        .chart-item-label { font-size: 12px; color: #9d174d; }
        .chart-item-percent { font-size: 18px; font-weight: bold; color: #831843; }

        @media (max-width: 768px) {
            .content-grid {
                grid-template-columns: 1fr;
            }

            .filters {
                flex-direction: column;
            }

            .filter-group {
                min-width: auto;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="back-link">
            <a href="index.php">Back to Dashboard</a>
        </div>

        <div class="card">
            <h1>📊 Reports</h1>
            <p class="subtitle">See where your money went — by month and category</p>

            <div class="filters">
                <div class="filter-group">
                    <label for="month">Month</label>
                    <select name="month" id="month" onchange="applyFilters()">
                        <?php while ($month_row = $monthsResult->fetch_assoc()): ?>
                            <option value="<?php echo $month_row['month']; ?>" 
                                    <?php echo ($month_row['month'] == $month) ? 'selected' : ''; ?>>
                                <?php echo date('F Y', strtotime($month_row['month'] . '-01')); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label for="category">Category</label>
                    <select name="category" id="category" onchange="applyFilters()">
                        <option value="">All</option>
                        <?php while ($cat = $categoriesResult->fetch_assoc()): ?>
                            <option value="<?php echo $cat['id']; ?>" 
                                    <?php echo ($cat['id'] == $category_filter) ? 'selected' : ''; ?>>
                                <?php echo esc($cat['name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>

            <?php if ($summary['total_count'] > 0): ?>
                <div class="stats-grid">
                    <div class="stat-box">
                        <div class="stat-label">Number of expenses</div>
                        <div class="stat-value"><?php echo $summary['total_count']; ?></div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-label">Total spent</div>
                        <div class="stat-value"><?php echo formatMoney($summary['total_amount']); ?></div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-label">Average per expense</div>
                        <div class="stat-value"><?php echo formatMoney($summary['avg_amount']); ?></div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-label">Biggest single expense</div>
                        <div class="stat-value"><?php echo formatMoney($summary['max_amount']); ?></div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="content-grid">
            <div class="card">
                <h2>List of expenses</h2>
                <?php if ($expensesResult->num_rows > 0): ?>
                    <?php while ($expense = $expensesResult->fetch_assoc()): ?>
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
                            <div class="expense-amount"><?php echo formatMoney($expense['amount']); ?></div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <p>No expenses for this month or category</p>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card">
                <h2>By category</h2>
                <?php if ($categoryBreakdownResult->num_rows > 0): ?>
                    <?php 
                    $total = 0;
                    $categories_data = [];
                    while ($cat = $categoryBreakdownResult->fetch_assoc()) {
                        $total += $cat['total'];
                        $categories_data[] = $cat;
                    }
                    ?>
                    <div style="margin-bottom: 20px;">
                        <?php foreach ($categories_data as $cat): 
                            $percent = ($total > 0) ? ($cat['total'] / $total * 100) : 0;
                        ?>
                            <div class="category-item">
                                <div class="category-color" style="background-color: <?php echo esc($cat['color']); ?>;"></div>
                                <div class="category-info">
                                    <div class="category-name"><?php echo esc($cat['name']); ?></div>
                                    <div class="category-count"><?php echo round($percent, 1); ?>% • <?php echo $cat['count']; ?> transaction<?php echo $cat['count'] != 1 ? 's' : ''; ?></div>
                                </div>
                                <div class="category-amount"><?php echo formatMoney($cat['total']); ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <p>No spending in categories yet</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function applyFilters() {
            const month = document.getElementById('month').value;
            const category = document.getElementById('category').value;
            let url = 'reports.php?month=' + month;
            if (category) {
                url += '&category=' + category;
            }
            window.location.href = url;
        }
    </script>
</body>
</html>

<?php
$conn->close();
?>
