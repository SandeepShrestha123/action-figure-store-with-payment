# Action Figure Store

A PHP and MySQL e-commerce website for browsing and ordering action figures. It includes customer accounts, a shopping cart, order tracking, an admin product dashboard, and eSewa sandbox checkout.

## Features

- Customer registration and login
- Product browsing and category filtering
- Shopping cart and order placement
- Customer dashboard with order history
- Admin login and product management (add, edit, delete)
- eSewa ePay v2 sandbox payment flow with signed requests and payment verification
- MySQL schema included in [`database.sql`](database.sql)

## Requirements

- PHP 8.0+ with the `mysqli` extension
- MySQL 5.7+ or MariaDB
- Apache (XAMPP is suitable for local development)
- Internet access for the eSewa sandbox and externally hosted font/icon assets

## Local setup (XAMPP)

1. Clone or copy this repository into your XAMPP `htdocs` folder. For example:

   ```text
   C:\xampp\htdocs\actionfig_store
   ```

2. Start Apache and MySQL from the XAMPP control panel.
3. Import [`database.sql`](database.sql) using phpMyAdmin or the MySQL command line. This creates the `action_figure_store` database and its tables.
4. Check the connection values in [`php/db_connect.php`](php/db_connect.php). The defaults use `localhost`, the MySQL `root` user, and an empty password, as commonly configured in XAMPP.
5. If the project folder or host differs, update `BASE_URL` in [`php/esewa_config.php`](php/esewa_config.php) so eSewa can return to this installation.
6. Open the app at:

   ```text
   http://localhost/actionfig_store/
   ```

   The customer registration/login page is `index.php`; the admin login page is `admin_login.php`.

## Admin account

The SQL file inserts a starter admin account:

- Email: `admin@store.com`
- Password: `Admin@123`

Change or remove this account immediately after importing the database. Do not deploy the starter credentials to a public or production site.

## eSewa sandbox

Checkout is configured for eSewa's test endpoint with the public sandbox product code and test key. Use eSewa's current test customer details when trying a payment. To configure a merchant account, update `php/esewa_config.php` with the appropriate credentials and production endpoint, and set `BASE_URL` to a publicly reachable HTTPS URL. Never commit private merchant credentials.

## Project structure

```text
.
├── index.php                 # Customer registration and login
├── user_dashboard.php        # Store, cart, and customer orders
├── product_detail.php        # Product details
├── admin_login.php           # Admin sign-in
├── admin_dashboard.php       # Product and order administration
├── database.sql              # Database and starter admin account
├── style.css                 # Shared styling
├── php/
│   ├── db_connect.php        # MySQL connection
│   ├── register.php          # Customer registration handler
│   ├── login.php             # Login handler
│   ├── add_to_cart.php       # Cart and order handlers
│   ├── place_order.php
│   ├── checkout_cart.php
│   └── esewa_*.php           # eSewa checkout and return handlers
└── uploads/                  # Product image uploads
```

## Security note

This project is intended as a learning/demo application. Before using it with real customers, replace the starter admin credentials, implement password hashing, review authentication and input handling, restrict uploaded files, use HTTPS, and configure production database credentials and payment secrets outside the repository. The current login and registration handlers store passwords in plain text.

## License

No license has been added yet. Add a `LICENSE` file before publishing if you want to grant others explicit permission to use, modify, or distribute the project.
