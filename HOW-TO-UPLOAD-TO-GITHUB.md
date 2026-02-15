# How to Upload This Project to GitHub (Step by Step)

Follow these steps in order. Your **config.php** (with passwords) will **not** be uploaded—only safe files go to GitHub.

---

## Step 1: Install Git on your computer

1. Go to: **https://git-scm.com/download/win**
2. Download the Windows installer and run it.
3. Click **Next** through the setup (default options are fine).
4. When it finishes, **close Cursor completely and open it again** (or open a new terminal). This lets your PC recognize the `git` command.

---

## Step 2: Create a GitHub account (if you don’t have one)

1. Go to **https://github.com**
2. Click **Sign up** and create an account (email + password).

---

## Step 3: Create a new repository on GitHub

1. Log in to GitHub.
2. In the top-right, click the **+** icon, then **New repository**.
3. **Repository name:** type `expense-tracker` (or any name you like, e.g. `my-expense-app`).
4. **Description:** optional (e.g. "PHP expense tracker app").
5. Choose **Public**.
6. **Important:** leave these **unchecked**:
   - ❌ Add a README file  
   - ❌ Add .gitignore  
   - ❌ Choose a license  
   (You already have these in your project.)
7. Click **Create repository**.

You’ll see a page that says “Quick setup” and shows a URL like:  
`https://github.com/YOUR_USERNAME/expense-tracker.git`  
**Remember your GitHub username** — you’ll need it in Step 5.

---

## Step 4: Open terminal in your project folder

1. In Cursor, press **Ctrl + `** (backtick) to open the terminal, or use **Terminal → New Terminal**.
2. Make sure you’re in the expense-tracker folder. Type:

   ```bash
   cd c:\xampp\htdocs\expense-tracker
   ```

   Press **Enter**.

---

## Step 5: Run these Git commands (one by one)

Copy and run each command, then press **Enter**. Replace **YOUR_USERNAME** with your real GitHub username (and **expense-tracker** if you used a different repo name).

**5.1 – Turn this folder into a Git repo**
```bash
git init
```
You should see: `Initialized empty Git repository...`

**5.2 – Stage all files for upload**
```bash
git add .
```
(No message is normal.)

**5.3 – Save a “snapshot” with a message**
```bash
git commit -m "Initial commit: Expense Tracker app"
```
You should see a list of files and “X files changed”.

**5.4 – Name the main branch**
```bash
git branch -M main
```

**5.5 – Tell Git where your GitHub repo is**
```bash
git remote add origin https://github.com/YOUR_USERNAME/expense-tracker.git
```
Example: if your username is `juan123`, use:  
`https://github.com/juan123/expense-tracker.git`

**5.6 – Upload to GitHub**
```bash
git push -u origin main
```

- The **first time** you run `git push`, a browser or popup may ask you to **log in to GitHub** (or use a **Personal Access Token**). Sign in or create a token if GitHub asks.
- When it finishes, you should see something like: `Branch 'main' set up to track remote branch 'main' from 'origin'.`

---

## Step 6: Check that it worked

1. Open your browser and go to: **https://github.com/YOUR_USERNAME/expense-tracker**
2. You should see all your project files (index.php, settings.php, README.md, etc.).
3. **config.php** should **not** be there (it’s in .gitignore so your passwords stay private). That’s correct.

---

## What each command does (short)

| Command | What it does |
|--------|----------------|
| `git init` | Makes this folder a Git repository. |
| `git add .` | Marks all files (except .gitignore’d) to be committed. |
| `git commit -m "..."` | Saves a snapshot with a message. |
| `git branch -M main` | Names the main branch “main”. |
| `git remote add origin ...` | Links this folder to your GitHub repo. |
| `git push -u origin main` | Sends your commits to GitHub. |

---

## If something goes wrong

- **“git is not recognized”** → Install Git (Step 1) and restart Cursor, then try again.
- **“remote origin already exists”** → You already ran `git remote add`. Use:  
  `git remote set-url origin https://github.com/YOUR_USERNAME/expense-tracker.git`  
  then run `git push -u origin main` again.
- **GitHub asks for a password** → Use a **Personal Access Token**, not your GitHub password. On GitHub: **Settings → Developer settings → Personal access tokens → Generate new token**. Use that token when Git asks for a password.

Once you see your files on **https://github.com/YOUR_USERNAME/expense-tracker**, the upload is done.
