# ReMarket – Second Hand Marketplace

A complete classified-ads website (inspired by OLX) built with **HTML5, CSS3, JavaScript, Core PHP and MySQL**.
No frameworks are used. All database access uses PDO prepared statements.

---

## 1. How to run it with XAMPP (Windows / macOS / Linux)

1. **Install XAMPP** (PHP 7.4 or newer – PHP 8.x recommended) from https://www.apachefriends.org
2. Open the **XAMPP Control Panel** and click **Start** next to **Apache** and **MySQL**.
3. **Copy the project folder** `ReMarket` into XAMPP's web root:
   - Windows: `C:\xampp\htdocs\ReMarket`
   - macOS: `/Applications/XAMPP/htdocs/ReMarket`
   - Linux: `/opt/lampp/htdocs/ReMarket`
4. **Create the database** with phpMyAdmin:
   1. Open http://localhost/phpmyadmin
   2. Click the **Import** tab → **Choose file** → select `ReMarket/database/remarket_db.sql`
   3. Click **Import** (at the bottom). This creates the `remarket_db` database, all tables, the categories and demo data.
5. **Open the site:** http://localhost/ReMarket/

If your MySQL root user has a password, edit `config/database.php` (`DB_USER`, `DB_PASS`).

### Demo accounts (password for all: `Demo@123`)

| Name          | Email               |
|---------------|---------------------|
| Aarav Sharma  | aarav@example.com   |
| Priya Verma   | priya@example.com   |
| Rohan Mehta   | rohan@example.com   |
| Sneha Patel   | sneha@example.com   |

Log in as Aarav to see unread messages, My Ads and the message thread with Priya.
You can also register a brand-new account.

### Troubleshooting

| Problem | Fix |
|---|---|
| "Database connection failed" | Start MySQL in XAMPP and import `database/remarket_db.sql`. |
| Image upload fails | Make sure the `uploads/` folder exists and is writable (Linux/macOS: `chmod 775 uploads`). |
| Icons / fonts missing | The site loads Font Awesome and Google Fonts from a CDN – an internet connection is needed for them. |
| Port 80 / 3306 in use | Change the port in XAMPP, then use `http://localhost:PORT/ReMarket/`. |

---

## 2. Folder structure

```
ReMarket/
├── index.php            Home page (hero search, categories, featured, recent, recently viewed)
├── login.php            Login (session based, "remember my email" cookie)
├── register.php         Registration (duplicate-email check, password_hash)
├── logout.php           Destroys the session
├── about.php            About Us + features + FAQ + contact form
├── contact.php          Contact Us (saves to contact_messages)
├── categories.php       All categories with ad counts
├── listings.php         Browse ads: search, category, price, condition, sort, pagination
├── ad-details.php       Single ad: image, seller, contact, send message, related ads
├── post-ad.php          Create ad (+ image upload)
├── edit-ad.php          Update ad / replace image / change status (owner only)
├── my-ads.php           Dashboard: view, edit, delete, mark sold/available (owner only)
├── messages.php         Inbox, sent, conversation view, reply, read/unread
├── config/
│   └── database.php     PDO connection + constants
├── includes/
│   ├── header.php       Navigation bar (shared)
│   ├── footer.php       Footer (shared)
│   ├── auth.php         Sessions, login guard, login/logout helpers
│   ├── functions.php    Helpers: escaping, CSRF, flash, cookies, image upload, validation
│   ├── ad-form.php      Shared form for post-ad.php / edit-ad.php
│   └── contact-form.php Shared contact form
├── assets/
│   ├── css/style.css    Complete responsive stylesheet
│   ├── js/script.js     Validation, menu, filters, previews, confirmations
│   └── images/
├── uploads/             Uploaded product photos (script execution blocked via .htaccess)
└── database/
    └── remarket_db.sql  Tables + categories + sample data
```

---

## 3. Database (`remarket_db`)

| Table | Purpose | Key relationships |
|---|---|---|
| `users` | Registered users (hashed passwords, unique email) | – |
| `categories` | 9 categories | – |
| `ads` | Advertisements | `user_id → users.id`, `category_id → categories.id` |
| `messages` | Buyer ↔ seller messages with `is_read` | `sender_id`, `receiver_id → users.id`, `ad_id → ads.id` |
| `contact_messages` | Contact form submissions | – |

Notes
* The "condition" column is named **`item_condition`** because `CONDITION` is a reserved word in MySQL.
* `ads` also has `is_featured` and `views` columns (used for the Featured section and view counter).
* Deleting a user deletes their ads and messages; deleting an ad deletes its messages (`ON DELETE CASCADE`).

---

## 4. Where each requirement is implemented

| Requirement | File(s) |
|---|---|
| Registration, duplicate-email check, `password_hash()` | `register.php` |
| Login, `password_verify()`, session, redirect after login | `login.php`, `includes/auth.php` |
| Logout | `logout.php` |
| Protected pages (login required) | `require_login()` in `post-ad.php`, `my-ads.php`, `edit-ad.php`, `messages.php` |
| Ad CRUD | create `post-ad.php` · read `listings.php`, `ad-details.php`, `my-ads.php` · update `edit-ad.php` · delete `my-ads.php` |
| Owner-only edit / delete | SQL always filters `WHERE id = ? AND user_id = ?` |
| Search / filter / sort | `listings.php` |
| Image upload (type + size check, random file name) | `handle_image_upload()` in `includes/functions.php` |
| Messaging (send, reply, read/unread, access control) | `messages.php` |
| Contact form | `contact.php`, `includes/contact-form.php` |
| **Cookies** | `recent_ads` (recently viewed ads on Home), `pref_category` (last category browsed – "Continue browsing" chip), `remember_email` (login form) |
| **Sessions** | `$_SESSION` for login state, flash messages, CSRF token |
| JavaScript validation | `assets/js/script.js` (`data-validate` / `data-rules` on forms) |
| Delete confirmation | `data-confirm` forms in `my-ads.php` |

### Security measures included
* PDO **prepared statements** everywhere (no SQL injection)
* `htmlspecialchars()` on all output (no XSS)
* **CSRF tokens** on every POST form
* `password_hash()` / `password_verify()`, `session_regenerate_id()` on login
* Image uploads: real content check (`getimagesize` + `finfo`), 5 MB limit, random file names, PHP execution disabled in `uploads/`
* `.htaccess` files block direct access to `config/`, `includes/` and `database/`
* Server-side validation duplicates all JavaScript validation

---

## 5. Testing checklist

1. Register a new user → try the same email again (must be rejected).
2. Log in with a wrong password (error) and then correctly (welcome message, name in the navbar).
3. Post an ad with an image → it appears on Home and Browse Ads.
4. Use search, category, price range, condition and sort on Browse Ads.
5. Open an ad → reveal contact → send a message (log in as a different user first).
6. Log in as the seller → Messages → open the conversation → reply. Check the Unread/Read badges.
7. My Ads → Edit (change text/image), Mark as Sold, Delete (confirmation appears).
8. Try opening `edit-ad.php?id=<someone else's ad id>` → access is refused.
9. Resize the browser to phone width → hamburger menu, stacked layout.


---

## 6. Visual upgrade (v2)

* **Product photos** – demo ads use freely licensed photos from Wikimedia Commons, stored as `commons:File_name.jpg` in the existing `ads.image` column (no table changes).
  User-uploaded images still work exactly as before. If a photo fails to load, a coloured category placeholder is shown automatically.
* **Existing database?** Open `http://localhost/ReMarket/apply-sample-images.php` once to add the photos to the 18 demo ads, then delete that file.
  Use `?force=1` to overwrite photos already set. A fresh import of `database/remarket_db.sql` already includes them.
* **Swap a photo** – change the file name in `apply-sample-images.php` (demo ads) or in `category_meta()` in `includes/functions.php` (category tiles), using the name from the commons.wikimedia.org "File:" page.
* **Favourites** – the heart button saves ads in your browser (localStorage key `remarket_favs`).
* **Search** – the search boxes have `autocomplete="off"`, so the browser no longer lists previously typed searches. The site itself never stores search keywords.
