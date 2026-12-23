# Pharma Finder – Medicine Search Assistance Website

Pharma Finder is a dynamic website that helps people **find a medicine and the nearby pharmacies that sell it**, and helps **pharmacists make their pharmacy visible online**.

- A **visitor** searches for a medicine, reads its details and sees on a map which pharmacies near them have it in stock.
- A **pharmacist** creates an account, fills in their pharmacy's information (name, address, GPS position) and keeps the list of products and quantities they sell up to date.
- An **administrator** validates pharmacist sign-ups, manages the pharmacists, and manages the catalogue of medicines/products and their categories.

The site's interface is in **French**.

Built with plain **PHP** and **MySQL**, Bootstrap 4, and Leaflet + OpenStreetMap for the maps.

---

## Table of contents

1. [Features](#1-features)
2. [Installation and running](#2-installation-and-running)
3. [Project structure](#3-project-structure)
4. [Database](#4-database)
5. [Screenshots](#5-screenshots)
6. [Author](#6-author)

---

## 1. Features

### Visitor (no account)
- Search medicines and products by name
- Browse all products and see one product's details
- See on a map the pharmacies that have a product in stock
- Browse all pharmacies and see one pharmacy's address, phone and location
- Sign up as a pharmacist

### Pharmacist (account)
- Choose the products sold in their pharmacy and enter the quantity of each
- Edit their personal and pharmacy information (name, address, phone, GPS position…)

How a pharmacist joins:

```mermaid
stateDiagram-v2
    [*] --> Pending : Sign up
    Pending --> Validated : Admin accepts
    Pending --> [*] : Admin refuses
    Validated --> Deactivated : Admin deactivates
    Deactivated --> Validated : Admin reactivates
```

A pending pharmacist cannot log in. Once validated, their pharmacy appears on the public maps.

### Administrator
- Accept or refuse new pharmacist sign-ups (menu *Demandes*)
- Activate or deactivate pharmacists (menu *Pharmaciens*)
- Add, edit, activate or deactivate products (menu *Produits*)
- See product categories

> Products and pharmacists are **deactivated instead of deleted**, so a product a pharmacy already sells is never lost.

---

## 2. Installation and running

You need **WampServer 3.x** (PHP 7.4 or 8.x): <https://www.wampserver.com>. On Linux or macOS, use XAMPP, MAMP or LAMP instead.

### Step 1 – Get the code
Clone the repository (or download the ZIP) into the web folder of WampServer:

```bash
cd C:\wamp64\www
git clone https://github.com/lyersou/pharma-finder.git pharma-finder
```

### Step 2 – Start WampServer
Launch WampServer and wait until its tray icon is **green**.

### Step 3 – Create the database
1. Open phpMyAdmin: <http://localhost/phpmyadmin>
2. Create a new database named **`pharmaa`**.
3. Select it, open the **Import** tab, choose `database/pharmaa.sql`, then click **Import**.

> Already have a database from an older copy of the project? Run `database/upgrade.sql` in its **SQL** tab to bring it up to date. It keeps your data; importing `pharmaa.sql` again would replace everything with the sample data.

### Step 4 – Check the database connection
The connection is set at the top of [`config.php`](config.php). Change it if needed:

| Setting | Default value | Change it if… |
|---|---|---|
| Port | `3307` | Your MySQL runs on the usual port **3306** → use `3306` |
| Password | *(empty)* | Your MySQL `root` has a password |

> WampServer often runs MariaDB on 3306 and MySQL on 3307. Click the WampServer icon → *MySQL* to see which port your MySQL uses.

### Step 5 – Open the site

| Area | URL |
|---|---|
| Public site | <http://localhost/pharma-finder/> |
| Pharmacist area | <http://localhost/pharma-finder/pharmacist/login.php> |
| Admin area | <http://localhost/pharma-finder/admin/login.php> |

### Test accounts (from the sample data)

| Role | Username | Password | State |
|---|---|---|---|
| Admin | `pharma_admin` | `Admin#Demo2023` | — |
| Pharmacist | `pharmacist01` | `Pharma#Demo2023` | Validated and active: shows on the maps |
| Pharmacist | `pharmacist07` | `Pharma#Demo2023` | Pending: waits in the admin's *Demandes* list |
| Pharmacist | `pharmacist02` | `Pharma#Demo2023` | Deactivated: cannot log in |

The sample data has 10 pharmacist accounts, `pharmacist01` to `pharmacist10`, all with the password `Pharma#Demo2023`. All names, addresses, emails and phone numbers in it are fake.

> ⚠️ These are **demo accounts for local testing only**. They are published in this README, so change every password (and create your own admin) before putting the site on a real server.

### Troubleshooting

| Problem | Fix |
|---|---|
| *Connexion à la base de données impossible* | Wrong port in `config.php` (3307 vs 3306), or MySQL is not started |
| `Unknown database 'pharmaa'` | Create the database and import `database/pharmaa.sql` (Step 3) |
| Maps do not show | You are offline: the maps come from the internet |
| A pharmacist cannot log in | Their sign-up is still pending – accept it in *Demandes* – or the account is deactivated – reactivate it in *Pharmaciens* |
| A pharmacy does not appear on the maps | It must be **validated** (*Demandes*) **and** active |
| *Internal Server Error* on every page | In WampServer, *Apache* → *httpd.conf*, set `AllowOverride All` for the `www` folder. Do not delete `.htaccess`: it protects the database file and the `.git` folder |

---

## 3. Project structure

```
pharma-finder/
├── *.php          Public pages (home, search, products, pharmacies, maps)
├── config.php     Database connection and shared functions
├── pharmacist/    Pharmacist area (sign-up, login, dashboard, profile)
├── admin/         Administration area
├── assets/        CSS, JavaScript and images (uploaded product images go in assets/images/)
├── database/      pharmaa.sql (structure + sample data), upgrade.sql (updates an older database)
└── docs/          UML diagrams and screenshots
```

---

## 4. Database

Database **`pharmaa`**, file [`database/pharmaa.sql`](database/pharmaa.sql). The table names are in French:

| Table | Content |
|---|---|
| `admin` | Administrator accounts |
| `categorie` | Product categories |
| `produit` | Medicines and products (each belongs to one category) |
| `pharmacien` | Pharmacists and their pharmacy (name, address, GPS position, status) |
| `produit_dans_pharmacie` | Which pharmacy sells which product, and the quantity in stock |
| `login_attempts` | Recent failed logins, to slow down password guessing |

The UML diagrams (use cases, class diagram, relational schema, sequence diagrams) are in [`docs/diagrams/`](docs/diagrams/).

---

## 5. Screenshots

| | |
|---|---|
| **Search** ![Search](docs/screenshots/search.jpg) | **Search results** ![Search results](docs/screenshots/search-results.jpg) |
| **Product details** ![Product](docs/screenshots/product-details.jpg) | **Pharmacies that have the product** ![Map](docs/screenshots/product-nearby-map.jpg) |
| **Pharmacies list** ![Pharmacies](docs/screenshots/pharmacies.jpg) | **Pharmacy details** ![Pharmacy](docs/screenshots/pharmacy-details.jpg) |
| **Nearby pharmacies** ![Nearby](docs/screenshots/nearby-pharmacies.jpg) | **Pharmacist sign-up** ![Register](docs/screenshots/register-1.jpg) |
| **Pharmacist: products and quantities** ![Quantity](docs/screenshots/pharmacist-quantity.jpg) | **Pharmacist: edit profile** ![Edit profile](docs/screenshots/pharmacist-edit-profile-1.jpg) |
| **Admin: sign-up requests** ![Requests](docs/screenshots/admin-requests.jpg) | **Admin: pharmacists** ![Pharmacists](docs/screenshots/admin-pharmacists.jpg) |
| **Admin: products** ![Products](docs/screenshots/admin-products.jpg) | **Admin: add / edit product** ![Add product](docs/screenshots/admin-add-product.jpg) |

---

## 6. Author

**Ilyes Ouarem** – [@lyersou](https://github.com/lyersou)
