# Expense Tracker - Setup Guide

A simple and intuitive PHP-based expense tracker application for managing and categorizing your expenses.

## Features

✅ **Dashboard** - View at-a-glance summary of your finances
- Monthly salary display
- Total expenses for the month
- Remaining balance calculation
- Recent expenses list
- Expenses breakdown by category

✅ **Add Expenses** - Easy expense recording
- Multiple expense categories
- Custom descriptions
- Date selection
- Real-time updates

✅ **Manage Categories** - Create and organize expense types
- Custom category names
- Color coding for easy identification
- Edit and delete categories
- Default categories included

✅ **Reports & Analytics** - Detailed spending insights
- Filter by month and category
- Expense statistics (total, average, min, max)
- Category breakdown with percentages
- Transaction history

✅ **Settings** - Personalize your experience
- Update profile information
- Set monthly salary
- Track your financial goals

## Installation Steps

### 1. Database Setup

1. Open **phpMyAdmin** (http://localhost/phpmyadmin)
2. Click "New" to create a new database
3. Enter database name: `expense_tracker`
4. Click "Create"
5. Select the new database
6. Click the "Import" tab
7. Choose the `database.sql` file from this project
8. Click "Go/Import"

**Alternatively**, you can import using MySQL command line:
```bash
mysql -u root < database.sql
```

### 2. File Structure

Make sure all PHP files are in `C:\xampp\htdocs\expense-tracker\`:
```
expense-tracker/
├── index.php           (Dashboard/Home)
├── add-expense.php     (Add new expense)
├── categories.php      (Manage categories)
├── reports.php         (View reports and analytics)
├── settings.php        (User settings)
├── config.php          (Database configuration)
├── database.sql        (Database schema)
└── README.md          (This file)
```

### 3. Access the Application

1. Start XAMPP (Apache and MySQL must be running)
2. Open your browser and navigate to: `http://localhost/expense-tracker/`
3. The app uses a demo user by default (no login required)

## Configuration

### Database Credentials

**If you cloned from GitHub:** copy `config.example` to `config.php`, then edit.  
Otherwise edit `config.php` if your MySQL credentials differ:

```php
define('DB_HOST', 'localhost');    // MySQL host
define('DB_USER', 'root');         // MySQL username
define('DB_PASS', '');             // MySQL password
define('DB_NAME', 'expense_tracker'); // Database name
```

### Gmail Notifications (optional)

When she enters her Gmail on the setup page:
- **First time:** she gets an email saying *"Oy ga save na oh!"*
- **When she adds an expense:** she gets an email with **goals and progress** (monthly target, spent toward goals, left to put in, and a per-goal table).

To enable sending:

1. **Install PHPMailer** (in the project folder):
   ```bash
   composer install
   ```
   If you don't have Composer, download it from https://getcomposer.org/ or skip this; the app still works, but emails won't send until SMTP is configured.

2. **Use a Gmail account to send from** (e.g. your own Gmail):
   - Turn on 2-Step Verification for that Google account.
   - Create an **App Password**: Google Account → Security → 2-Step Verification → App passwords → generate one for "Mail".

3. **Edit `config.php`** and set:
   ```php
   define('MAIL_ENABLED', true);
   define('MAIL_FROM_EMAIL', 'yourapp@gmail.com');  // the Gmail that will send
   define('MAIL_SMTP_USER', 'yourapp@gmail.com');
   define('MAIL_SMTP_PASS', 'xxxx xxxx xxxx xxxx'); // the 16-char App Password
   ```

Leave `MAIL_FROM_EMAIL` and `MAIL_SMTP_PASS` empty if you don't want emails; the app will run normally and just won't send.

## Usage Tips

### Adding an Expense
1. Click "➕ Add Expense" button
2. Select a category from the dropdown
3. Enter the amount
4. Choose the date (defaults to today)
5. (Optional) Add a description for notes
6. Click "Save Expense"

### Creating Categories
1. Go to "📂 Manage Categories"
2. Enter a category name
3. Choose a color (click the color picker)
4. Click "➕ Add Category"
5. View all your categories below

### Viewing Reports
1. Click "📊 View Reports"
2. Filter by month using the dropdown
3. (Optional) Filter by specific category
4. View detailed breakdown and statistics

### Updating Profile
1. Click "⚙️ Settings"
2. Update your name
3. Enter your monthly salary
4. Click "Save Changes"

## Features Explanation

### Dashboard Statistics
- **Monthly Salary**: Total income you set in settings
- **Total Expenses**: Sum of all expenses this month
- **Remaining Balance**: Salary minus total expenses

### Category Breakdown
Shows which categories you're spending most on with:
- Category color indicator
- Total amount spent
- Number of transactions
- Percentage of total spending

### Reports Section
- **Month Filter**: View any month's data
- **Category Filter**: Focus on specific spending categories
- **Statistics**: See average, highest, and lowest expenses
- **Detailed List**: All individual transactions with dates and descriptions

## Tips for Your Girlfriend

1. **Weekly Habit**: Check expenses every Sunday to stay updated
2. **Budget Planning**: Set a monthly salary and watch the remaining balance
3. **Category Organization**: Create meaningful categories that match her lifestyle
4. **Monthly Review**: Use reports page monthly to identify spending patterns
5. **Regular Input**: Add expenses the same day they occur for accuracy

## Browser Support

- Chrome ✓
- Firefox ✓
- Edge ✓
- Safari ✓
- Mobile browsers (responsive design)

## Troubleshooting

**Q: I see a database connection error**
- Make sure MySQL is running in XAMPP
- Check that the database name in `config.php` matches your setup
- Verify MySQL username and password are correct

**Q: My expenses aren't showing**
- Ensure you're viewing the correct month
- Check the category hasn't been deleted (expenses require a valid category)

**Q: Can't add an expense**
- Make sure at least one category exists
- All required fields must be filled (category, amount, date)

**Q: The page looks broken**
- Clear your browser cache
- Try a different browser
- Make sure JavaScript is enabled

## Future Enhancements

Potential features to add:
- User authentication/login
- Multiple user accounts
- Budget alerts and notifications
- Recurring expense automation
- PDF/CSV export functionality
- Charts and graphs visualization
- Mobile app version

---

**Made with ❤️ for your girlfriend's financial tracking needs!**
