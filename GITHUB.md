# Push This Project to GitHub

Your project is set up for Git: `.gitignore` and `config.example` are in place. **config.php** is not uploaded (so your passwords stay private).

## 1. Install Git (if needed)

- Download: https://git-scm.com/download/win  
- Run the installer (defaults are fine).  
- **Restart Cursor** or open a new terminal after installing.

## 2. Create the repo on GitHub

1. Go to **https://github.com** and sign in.  
2. Click **+** → **New repository**.  
3. Repository name: `expense-tracker` (or any name you like).  
4. Choose **Public**.  
5. **Do not** check "Add a README" (you already have one).  
6. Click **Create repository**.

## 3. Run these commands in your project folder

Open **PowerShell** or **Command Prompt**, then:

```bash
cd c:\xampp\htdocs\expense-tracker

git init
git add .
git commit -m "Initial commit: Expense Tracker app"

git branch -M main
git remote add origin https://github.com/YOUR_USERNAME/expense-tracker.git
git push -u origin main
```

Replace **YOUR_USERNAME** with your GitHub username, and **expense-tracker** with your repo name if you used something different.

## 4. After cloning elsewhere

- Copy `config.example` to `config.php` and set your database credentials.  
- Run `composer install` if you need email (PHPMailer).

---

Done. Your code will be on GitHub at:  
`https://github.com/YOUR_USERNAME/expense-tracker`
