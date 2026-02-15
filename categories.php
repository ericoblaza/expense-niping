<?php
include 'config.php';

if (!isLoggedIn()) {
    $_SESSION['user_id'] = 1;
}

$userId = getUserId();
$message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'add') {
        $name = trim($_POST['name']);
        $color = $_POST['color'];

        if ($name) {
            $stmt = $conn->prepare("INSERT INTO categories (user_id, name, color) VALUES (?, ?, ?)");
            $stmt->bind_param("iss", $userId, $name, $color);

            if ($stmt->execute()) {
                $message = "<div class='success'>✓ Category added successfully!</div>";
            } else {
                $message = "<div class='error'>✗ Error adding category</div>";
            }
            $stmt->close();
        }
    } elseif (isset($_POST['action']) && $_POST['action'] === 'delete') {
        $category_id = intval($_POST['category_id']);
        
        // Check if category has expenses
        $checkResult = $conn->query("SELECT COUNT(*) as count FROM expenses WHERE category_id = $category_id AND user_id = $userId");
        $checkRow = $checkResult->fetch_assoc();
        
        if ($checkRow['count'] > 0) {
            $message = "<div class='error'>✗ Cannot delete category with existing expenses</div>";
        } else {
            $stmt = $conn->prepare("DELETE FROM categories WHERE id = ? AND user_id = ?");
            $stmt->bind_param("ii", $category_id, $userId);

            if ($stmt->execute()) {
                $message = "<div class='success'>✓ Category deleted successfully!</div>";
            } else {
                $message = "<div class='error'>✗ Error deleting category</div>";
            }
            $stmt->close();
        }
    }
}

// Get categories
$categoriesResult = $conn->query("SELECT id, name, color FROM categories WHERE user_id = $userId ORDER BY name");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Categories - Expense Tracker</title>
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
        input[type="text"], input[type="color"], select {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            font-size: 14px;
            font-family: inherit;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        input:focus, select:focus {
            outline: none;
            border-color: #7c9473;
            box-shadow: 0 0 0 4px rgba(124, 148, 115, 0.16);
        }

        .color-input-wrapper {
            display: flex;
            gap: 10px;
        }

        input[type="color"] {
            width: 60px;
            height: 45px;
            padding: 5px;
            cursor: pointer;
        }

        input[type="text"].color-input {
            flex: 1;
        }

        .button-group {
            display: flex;
            gap: 10px;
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
        .category-list { margin-top: 28px; }
        .category-item {
            display: flex;
            align-items: center;
            padding: 14px;
            background: #f5f5f4;
            border-radius: 12px;
            margin-bottom: 10px;
            border-left: 4px solid #7c9473;
        }

        .category-color {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            margin-right: 15px;
        }

        .category-info {
            flex: 1;
        }

        .category-name { color: #374151; font-weight: 600; }
        .delete-btn {
            padding: 8px 14px;
            background: #f7e0e4;
            color: #7c2d4f;
            border: 1px solid rgba(244, 114, 182, 0.25);
            border-radius: 10px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
        }
        .delete-btn:hover { background: #f4ccd5; }
        .message { padding: 14px; border-radius: 12px; margin-bottom: 20px; font-weight: 500; }
        .success { background: #e4ede4; color: #365a3c; border: 1px solid #c4d9c4; }
        .error { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
        .required { color: #dc2626; }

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
            <h1>📂 Categories</h1>
            <p class="subtitle">Group your spending (e.g. Food, Transport) so you can see where your money goes.</p>

            <?php echo $message; ?>

            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="form-group">
                    <label for="name">Category name <span class="required">*</span></label>
                    <input type="text" name="name" id="name" placeholder="e.g. Coffee, Shopping" required>
                </div>
                <div class="form-group">
                    <label for="color">Pick a color</label>
                    <div class="color-input-wrapper">
                        <input type="color" name="color" id="color" value="#ec4899">
                        <input type="text" class="color-input" id="color-value" value="#ec4899" readonly>
                    </div>
                </div>
                <div class="button-group">
                    <button type="submit" class="btn-primary">➕ Add category</button>
                </div>
            </form>
        </div>

        <div class="card">
            <h2 style="margin-bottom: 18px; color: #831843; font-size: 18px;">Your categories</h2>
            <div class="category-list">
                <?php if ($categoriesResult->num_rows > 0): ?>
                    <?php while ($category = $categoriesResult->fetch_assoc()): ?>
                        <div class="category-item">
                            <div class="category-color" style="background-color: <?php echo esc($category['color']); ?>;"></div>
                            <div class="category-info">
                                <div class="category-name"><?php echo esc($category['name']); ?></div>
                            </div>
                            <form method="POST" style="margin: 0;" onsubmit="return confirm('Delete this category?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="category_id" value="<?php echo $category['id']; ?>">
                                <button type="submit" class="delete-btn">Delete</button>
                            </form>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="color: #9d174d;">No categories yet — add one above!</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('color').addEventListener('change', function() {
            document.getElementById('color-value').value = this.value;
        });
    </script>
</body>
</html>

<?php
$conn->close();
?>
