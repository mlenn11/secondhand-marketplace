# Luxe & Linen – Second-Hand Fashion Marketplace

Luxe & Linen is an online marketplace for pre-loved shoes, bags and jewelry. Customers can browse items by category, add them to a cart and place an order. An admin manages the products and marks orders as complete.

I built it for CSC574 at UiTM using PHP and MySQL.

---

## Features

### Customer
- **Register and log in.** Passwords must be at least 8 characters and include an uppercase letter, a lowercase letter, a number and a symbol. Every account also sets a security password.
- **Remember Me.** The login page keeps your email for 7 days.
- **Browse products** by category: All, Shoes, Bags and Jewelry.
- **Shopping cart.** Add or remove items. You can't add more than what is in stock.
- **Checkout.** Stock is checked again before the order is saved, then lowered automatically.
- **Order history.** See each order's date, total and status (Pending or Complete). Prices stay as they were on the day you bought.
- **Profile.** Update your username, email and password.

### Admin
- **Admin dashboard** with its own menu
- **Manage products.** Add a product with its name, price, quantity, category and image, or edit and delete one. A product that is already in an order can't be deleted, so order history stays correct.
- **Order history.** See every customer's orders, search by customer or order ID, filter by status, and mark orders as complete.

### Security
- Passwords are hashed with `password_hash()` and checked with `password_verify()`.
- All database queries use prepared statements, which protect against SQL injection.
- Admin pages check the user's role, so customers can't open them (and admins are kept out of the customer pages).
- Orders are saved in a database transaction, so an order is never half-saved.
- Only real image files can be uploaded, and scripts can't run from the `uploads` folder.
- Everything shown on the page is escaped with `htmlspecialchars()` to block XSS.

---

## Built with

- PHP (sessions and cookies)
- MySQL / MariaDB
- HTML and CSS
- XAMPP or Laragon for running it locally
