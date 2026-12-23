# Pharma Finder – Medicine Search Assistance Website

Pharma Finder is a dynamic website that helps people **find a medicine and the nearby pharmacies that sell it**, and helps **pharmacists make their pharmacy visible online**.

- A **visitor** searches for a medicine, reads its details and sees on a map which pharmacies near them have it in stock.
- A **pharmacist** creates an account, fills in their pharmacy's information (name, address, GPS position) and keeps the list of products and quantities they sell up to date.
- An **administrator** validates pharmacist sign-ups, manages the pharmacists, and manages the catalogue of medicines/products and their categories.

The site's interface is in **French**. Code, file names and this documentation are in English.

---

## Table of contents

1. [Features](#1-features)
2. [Tech stack](#2-tech-stack)
3. [Requirements (what you need to install)](#3-requirements-what-you-need-to-install)
4. [Installation and running](#4-installation-and-running)
5. [How to use the site](#5-how-to-use-the-site)
6. [Project structure](#6-project-structure)
7. [Architecture](#7-architecture)
8. [Database](#8-database)
9. [UML diagrams](#9-uml-diagrams)
10. [Screenshots](#10-screenshots)
11. [Author](#11-author)

---

## 1. Features

### Visitor (no account)
| Feature | Page |
|---|---|
| Search medicines / products by name | `index.php` → `search.php?term=` |
| Browse all products (paginated) | `products.php` |
| See one product's details | `product.php?id_prod=` |
| See on a map the pharmacies that have a product in stock | `nearby-pharmacies.php?id_prod=` |
| Browse all pharmacies and see one pharmacy's details | `pharmacies.php`, `pharmacy.php?id=` |
| Map of all pharmacies on the home page | `index.php` |
| Sign up as a pharmacist | `pharmacist/register.php` |

### Pharmacist (account)
| Feature | Page |
|---|---|
| Log in / log out | `pharmacist/login.php`, `pharmacist/logout.php` |
| Choose the products sold in their pharmacy and enter the quantity of each | `pharmacist/dashboard.php` |
| Edit their personal and pharmacy information (name, address, phone, GPS position…) | `pharmacist/edit-profile.php` |

### Administrator
| Feature | Page |
|---|---|
| Log in / log out | `admin/login.php`, `admin/logout.php` |
| Validate or refuse new pharmacist sign-up requests | `admin/requests.php` |
| List pharmacists, activate / deactivate them | `admin/pharmacists.php`, `admin/toggle-pharmacist.php` |
| Add products, list them, activate / deactivate (archive) them | `admin/products.php`, `admin/toggle-product.php` |
| Edit a product | `admin/edit-product.php?modifier=` |
| See product categories | `admin/categories.php` |

> Products and pharmacists are **deactivated instead of deleted** ("archiving"). This keeps the database consistent: a product a pharmacy already sells is never lost.

---

## 2. Tech stack

| Layer | Technology | Role |
|---|---|---|
| Server environment | **WampServer** (Windows + Apache + MySQL + PHP) | Runs everything locally |
| Web server | **Apache HTTP Server** | Serves the pages |
| Back end | **PHP** (procedural, `mysqli`) | Page logic, sessions, database queries |
| Database | **MySQL** + **phpMyAdmin** | Data storage and administration |
| Front end | **HTML5**, **CSS3**, **JavaScript** | Pages, style, interactivity |
| UI framework | **Bootstrap 4**, jQuery, Owl Carousel | Layout and components |
| Maps | **Leaflet** + **OpenStreetMap** tiles (loaded from a CDN) | Pharmacy maps |
| Modelling | **UML** | Use case, class and sequence diagrams |

There is no framework, no Composer and no npm: plain PHP files served by Apache.

---

## 3. Requirements (what you need to install)

| What | Why | Where to get it |
|---|---|---|
| **WampServer 3.x** (includes Apache, PHP 7.4/8.x, MySQL 8, phpMyAdmin) | Runs the site and the database | <https://www.wampserver.com> |
| A web browser | To use the site | Chrome, Firefox, Edge… |
| An internet connection | Bootstrap, Leaflet and map tiles are loaded from CDNs | — |
| *(optional)* Git | To clone the repository | <https://git-scm.com> |

On Linux or macOS, use **XAMPP**, **MAMP** or **LAMP** instead of WampServer: any Apache + PHP + MySQL setup works.

---

## 4. Installation and running

### Step 1 – Get the code
Clone the repository (or download the ZIP) into the web folder of WampServer:

```bash
cd C:\wamp64\www
git clone https://github.com/lyersou/pharma-finder.git pharma-finder
```

You should now have `C:\wamp64\www\pharma-finder\index.php`.

### Step 2 – Start WampServer
Launch WampServer and wait until its tray icon is **green** (all services running).

### Step 3 – Create the database
1. Open phpMyAdmin: <http://localhost/phpmyadmin>
2. Create a new database named **`pharmaa`** (collation `utf8mb4_general_ci` or the default).
3. Select it, open the **Import** tab, choose `database/pharmaa.sql`, then click **Import**.

This creates the 6 tables and fills them with sample data (categories, products, pharmacies and accounts).

> Already imported an older copy of `pharmaa.sql`? Run `database/upgrade.sql` in the **SQL** tab of the `pharmaa` database, or import `pharmaa.sql` again. The upgrade swaps back the reversed pharmacy coordinates, fixes product prices written with a comma, adds the `login_attempts` table and makes usernames and emails unique. It only changes what is still out of date, so it is safe to run again.

### Step 4 – Check the database connection
The connection is set in [`config.php`](config.php):

```php
$dbHost = getenv('DB_HOST') ?: 'localhost';
$dbPort = (int) (getenv('DB_PORT') ?: 3307);
$dbUser = getenv('DB_USER') ?: 'root';
$dbPass = getenv('DB_PASS') ?: '';
$dbName = getenv('DB_NAME') ?: 'pharmaa';
```

Change the value after `?:` on the line you need (or set the environment variable of the same name).

| Setting | Default value | Change it if… |
|---|---|---|
| Host | `localhost` | MySQL runs on another computer |
| Port | `3307` | Your MySQL runs on the usual port **3306** → use `3306` |
| User | `root` | You use another MySQL user |
| Password | *(empty)* | Your MySQL `root` has a password |
| Database | `pharmaa` | You named the database differently |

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

The sample data has 10 pharmacist accounts, `pharmacist01` to `pharmacist10`, all with the password `Pharma#Demo2023`. Emails and phone numbers in the sample data are fake (`…@example.com`, `000…`). Passwords are stored as hashes (`password_hash`): the plain-text passwords in the sample data are replaced by a hash the first time each account logs in.

> ⚠️ These are **demo accounts for local testing only**. They are published in this README, so change every password (and create your own admin) before putting the site on a real server.

### Troubleshooting

| Problem | Fix |
|---|---|
| *Connexion à la base de données impossible* | Wrong port in `config.php` (3307 vs 3306), or MySQL is not started |
| `Unknown database 'pharmaa'` | Create the database and import `database/pharmaa.sql` (Step 3) |
| Accents look broken (`Ã©`) | Import the SQL file with UTF-8 encoding |
| Maps or styles do not show | You are offline: Bootstrap and Leaflet come from CDNs |
| Uploaded product image does not show | Check that `assets/images/` is writable by Apache |
| A pharmacist cannot log in | Their account was deactivated by the admin (`pharmacie_activé = 0`) – reactivate it in *Pharmaciens* |
| A pharmacy does not appear on the maps | It must be **validated** by the admin (*Demandes*) **and** active |

### Tests and security checks

Every push to GitHub runs these automatically (tab **Actions**). They start a fresh MySQL with the sample data of `pharmaa.sql`, so they never touch your own database.

| Check | Tool | What it does | Where |
|---|---|---|---|
| PHP tests | PHPUnit (PHP's equivalent of Jest) | Tests the functions of `config.php`: password rules, escaping, search, form checks, login and its limits | `tests/Unit`, `tests/Database` |
| Browser tests | Playwright | Opens the site in Chrome and clicks through it like a visitor, a pharmacist and the admin | `tests/e2e` |
| Code scan | Semgrep | Looks for SQL injection, XSS and unsafe PHP in the code | `.github/workflows/security.yml` |
| Secrets | Gitleaks | Looks for API keys and tokens committed in the git history | `.gitleaks.toml` |
| Dependencies | composer audit, npm audit, Dependabot | Reports test tools with known vulnerabilities; Dependabot opens update pull requests | `.github/dependabot.yml` |
| Running site | OWASP ZAP (baseline) | Visits the running site and reports missing security headers, cookie flags and leaks (report in the run's *Artifacts*) | `.github/workflows/security.yml` |

**Run the browser tests on your computer** (WampServer started, [Node.js](https://nodejs.org) installed):

```bash
npm install
npx playwright install chromium
npx playwright test          # or: npx playwright test --ui
```

They use `http://localhost/pharma-finder/` and the demo accounts. They add a test pharmacist account (`pw_test_…`, pending) to your database on each run; delete them in *Demandes* when you want.

**Run the PHP tests on your computer** (needs PHP and [Composer](https://getcomposer.org) in your PATH, for example WampServer's `php.exe`):

```bash
composer install
vendor/bin/phpunit
```

> ⚠️ The PHP tests log in with the demo accounts and add login attempts. Run them on a copy of the database, or import `pharmaa.sql` again afterwards.

---

## 5. How to use the site

### Visitor: find a medicine
1. On the home page, type a medicine name in the search bar.
2. Open a result to see its details (category, type, price, description).
3. Click the button to see on a map the **pharmacies that have it in stock** (quantity > 0).
4. Open a pharmacy to see its address, phone number and location.

### Pharmacist: join and publish your stock
```mermaid
stateDiagram-v2
    [*] --> Pending : Sign up (pharmacist/register.php)
    Pending --> Validated : Admin accepts (admin/requests.php)
    Pending --> [*] : Admin refuses (request deleted)
    Validated --> Deactivated : Admin deactivates
    Deactivated --> Validated : Admin reactivates
    Validated --> Validated : Pharmacist updates products and profile
```
1. Sign up with your personal information, pharmacy name, address and GPS position (longitude / latitude). The request starts as **pending** (`état = 'en attente'`).
2. You can already log in and fill in your stock, but your pharmacy appears on the public maps only after the admin **validates** the request (`état = 'validé'`).
3. In your dashboard, pick the products you sell and enter their quantities.
4. Use *Edit profile* to change your information at any time.

### Admin: manage the platform
1. Log in at `admin/login.php`.
2. **Requests** (menu *Demandes*): accept or refuse new pharmacists.
3. **Pharmacists** (menu *Pharmaciens*): activate / deactivate pharmacists.
4. **Products** (menu *Produits*): add a product (name, category, type, price, description, image), edit it, activate / deactivate it.

> The menu labels are in French because the site's interface is in French.

---

## 6. Project structure

```
pharma-finder/
├── index.php                 Home page: search bar, latest products, map of pharmacies
├── products.php              List of all products (paginated)
├── product.php               One product's details            (?id_prod=)
├── search.php                Search results                   (?term=)
├── pharmacies.php            List of all pharmacies (paginated)
├── pharmacy.php              One pharmacy's details           (?id=)
├── nearby-pharmacies.php     Map of pharmacies that have a product (?id_prod=)
├── config.php                Database connection + session start (included by every page)
│
├── pharmacist/               Pharmacist area
│   ├── register.php          Create a pharmacist account (pending until the admin validates it)
│   ├── login.php
│   ├── dashboard.php         Manage the products and quantities of their pharmacy
│   ├── edit-profile.php      Edit pharmacist / pharmacy information
│   └── logout.php
│
├── admin/                    Administration area
│   ├── index.php             Admin dashboard / account
│   ├── login.php
│   ├── logout.php
│   ├── requests.php          Pending pharmacist sign-up requests (validate / delete)
│   ├── pharmacists.php       All pharmacists (activate / deactivate)
│   ├── products.php          Products management (add, list)
│   ├── edit-product.php      Edit a product                   (?modifier=)
│   ├── categories.php        Product categories
│   ├── toggle-pharmacist.php Action: activate / deactivate a pharmacist
│   ├── toggle-product.php    Action: activate / deactivate a product
│   └── includes/             Shared admin layout (top, navbar, sidebar, footer)
│
├── assets/
│   ├── css/                  Bootstrap, Owl Carousel, site style, admin dashboard style
│   ├── js/                   jQuery, Popper, Bootstrap
│   └── images/               Site images + product/pharmacy images (uploads are saved here)
│
├── database/
│   ├── pharmaa.sql           MySQL dump: structure + sample data
│   └── upgrade.sql           Brings a database imported from an older pharmaa.sql up to date
│
└── docs/
    ├── diagrams/             UML diagrams (original images)
    └── screenshots/          Screenshots of the main pages
```

**Path rules** (important if you add pages):
- Root pages use `config.php` and `assets/...`.
- Pages in `pharmacist/` and `admin/` use `../config.php` and `../assets/...`.
- Product images are stored in the database **by file name only** and served from `assets/images/`.

---

## 7. Architecture

The site is a classic **3-tier web application**: the browser shows the pages, Apache runs the PHP pages, and PHP reads and writes the MySQL database. Each PHP file is both the page and its controller (it handles its own form `POST` and then renders HTML).

```mermaid
flowchart LR
    subgraph Client["Client – Browser"]
        V["Visitor"]
        P["Pharmacist"]
        A["Admin"]
    end

    subgraph Server["Server – Apache + PHP (WampServer)"]
        PUB["Public pages<br/>index, search, products,<br/>product, pharmacies,<br/>pharmacy, nearby-pharmacies"]
        PH["pharmacist/*<br/>register, login,<br/>dashboard, edit-profile"]
        AD["admin/*<br/>requests, pharmacists,<br/>products, edit-product,<br/>categories, toggles"]
        CFG["config.php<br/>DB connection + session"]
        IMG[("assets/images<br/>uploaded images")]
    end

    DB[("MySQL<br/>database pharmaa")]
    CDN["CDNs<br/>Bootstrap, Leaflet,<br/>OpenStreetMap tiles"]

    V --> PUB
    P --> PH
    A --> AD
    PUB --> CFG
    PH --> CFG
    AD --> CFG
    CFG --> DB
    AD -- "upload product image" --> IMG
    Client -. "CSS / JS / map tiles" .-> CDN
```

**Sessions:** `config.php` starts the PHP session. The pharmacist login stores `$_SESSION['id']`, the admin login stores `$_SESSION['id_admin']`; protected pages redirect to their `login.php` when that value is missing.

---

## 8. Database

Database name: **`pharmaa`** – 6 tables. File: [`database/pharmaa.sql`](database/pharmaa.sql).

The database and the PHP code keep their original **French** names (renaming them would mean changing the code). Use this table to translate:

| English name (used in this doc) | Table in the database | Content |
|---|---|---|
| **Administrator** | `admin` | Administrator accounts |
| **Category** | `categorie` | Product categories (pain & fever, sleep, mouth & teeth, supplements, face…) |
| **Product** | `produit` | Medicines and products (each belongs to one category) |
| **Pharmacist** | `pharmacien` | Pharmacists and their pharmacy (name, address, GPS position, status) |
| **Product in pharmacy** (stock) | `produit_dans_pharmacie` | Which pharmacy sells which product, and the quantity in stock |
| **Login attempts** | `login_attempts` | Recent failed logins, to slow down password guessing (technical table, not shown in the diagrams) |

<details>
<summary><b>Column names glossary (French → English)</b></summary>

| Column | Meaning |
|---|---|
| `nom`, `prenom` | last name, first name |
| `nom_prod`, `nom_cat`, `nom_pharmacie` | product name, category name, pharmacy name |
| `prix_prod` | product price |
| `description_prod` | product description |
| `type_prod` | product type: medicine (`Médicament`) or biopharma |
| `img` | image file name |
| `adresse`, `num_tel` | address, phone number |
| `quantite` | quantity in stock |
| `produit_activé`, `pharmacie_activé` | is the product / pharmacy active (1) or archived (0) |
| `état` | sign-up status: `en attente` (pending) or `validé` (validated) |

</details>

### Relational schema (ER diagram)

```mermaid
erDiagram
    categorie ||--o{ produit : "contains"
    produit ||--o{ produit_dans_pharmacie : "is sold in"
    pharmacien ||--o{ produit_dans_pharmacie : "sells"

    admin {
        int id_admin PK
        varchar username
        varchar password
    }
    categorie {
        int id_cat PK
        varchar nom_cat
    }
    produit {
        int id_prod PK
        int id_cat FK
        varchar nom_prod
        varchar prix_prod
        varchar description_prod
        varchar img "image file name in assets/images"
        varchar type_prod "Medicament or Biopharma"
        tinyint produit_active "column produit_activé: 1 active, 0 archived"
    }
    pharmacien {
        int id PK
        varchar username
        varchar password
        varchar nom
        varchar prenom
        varchar adresse
        varchar email
        varchar num_tel
        int pharmacie_active "column pharmacie_activé: 1 active, 0 deactivated"
        varchar nom_pharmacie
        varchar longitude
        varchar latitude
        varchar etat "column état: en attente or validé"
    }
    produit_dans_pharmacie {
        int id_produit_dans_pharm PK
        int id FK "pharmacien.id"
        int id_prod FK "produit.id_prod"
        varchar quantite
    }
```

> Two columns have accents in their real names: `produit_activé`, `pharmacie_activé` and `état`. The diagram writes them without accents because Mermaid does not accept accents in names.

Foreign keys use `ON DELETE CASCADE`: deleting a category deletes its products, and deleting a pharmacist or a product deletes the matching stock rows.

Original image: [`docs/diagrams/relational-schema.png`](docs/diagrams/relational-schema.png)

---

## 9. UML diagrams

The system was modelled in **UML** (Unified Modeling Language) from three points of view:

| View | Diagram | What it shows |
|---|---|---|
| Functional | Use case diagrams | What each actor can do |
| Static | Class diagram (conceptual data model, MCD) | The data and how it is related |
| Dynamic | System sequence diagrams | How the actor and the system talk during one use case |

Below, each diagram is redrawn in **Mermaid** (GitHub shows it directly) with a link to the original diagram image.

### 9.1 Actors

| Actor | Type | Description |
|---|---|---|
| **Visitor** | External | Unknown to the site. Browses, searches, finds nearby pharmacies. |
| **Unregistered pharmacist** | External | A visitor who can also sign up as a pharmacist. |
| **Pharmacist** | External | Has an account. Manages their pharmacy's information and products. |
| **Administrator** | Internal | Manages products, categories, pharmacists and sign-up requests. |

> The original diagram images are in French: *Visiteur* = Visitor, *Pharmacien* = Pharmacist, *Gestionnaire* = Administrator, *Produit* = Product, *Catégorie* = Category.

### 9.2 Use case diagrams

#### Visitor and unregistered pharmacist
Original: [`docs/diagrams/use-case-visitor.png`](docs/diagrams/use-case-visitor.png)

```mermaid
flowchart LR
    V(["👤 Visitor"])
    NP(["👤 Unregistered<br/>pharmacist"])
    NP -- "is a" --> V

    subgraph S["Pharma Finder website"]
        UC1(["Search medicines or products"])
        UC2(["See a medicine's or product's details"])
        UC3(["Find nearby pharmacies"])
        UC4(["Sign up as a pharmacist"])
    end

    V --- UC1
    V --- UC2
    V --- UC3
    NP --- UC4
```

#### Registered pharmacist
Original: [`docs/diagrams/use-case-pharmacist.png`](docs/diagrams/use-case-pharmacist.png)

```mermaid
flowchart LR
    P(["👤 Registered<br/>pharmacist"])

    subgraph S["Pharma Finder website"]
        UC1(["Log in"])
        UC2(["Log out"])
        UC3(["Fill in and edit the information<br/>of their pharmacy"])
        UC4(["Update the products they sell<br/>and their quantities"])
    end

    P --- UC1
    P --- UC2
    P --- UC3
    P --- UC4
```

#### Administrator
Original: [`docs/diagrams/use-case-admin.png`](docs/diagrams/use-case-admin.png)

```mermaid
flowchart LR
    A(["👤 Administrator"])

    subgraph S["Pharma Finder website"]
        L1(["Log in"])
        L2(["Log out"])
        L3(["Edit their account"])

        M1(["Manage medicines and products"])
        M1a(["Add"]) -.-> M1
        M1b(["Edit"]) -.-> M1
        M1c(["Archive<br/>(activate / deactivate)"]) -.-> M1

        M2(["Manage pharmacists"])
        M2a(["Add"]) -.-> M2
        M2b(["Edit"]) -.-> M2
        M2c(["Archive<br/>(activate / deactivate)"]) -.-> M2

        M3(["Follow pharmacist<br/>sign-up requests"])
        M3a(["Accept"]) -.-> M3
        M3b(["Refuse"]) -.-> M3
    end

    A --- L1
    A --- L2
    A --- L3
    A --- M1
    A --- M2
    A --- M3
```

Dotted arrows are **specialisations**: "Add", "Edit" and "Archive" are kinds of "Manage…". Archiving deactivates an item instead of deleting it, so the database stays consistent.

### 9.3 Class diagram (conceptual data model)
Original: [`docs/diagrams/class-diagram.png`](docs/diagrams/class-diagram.png)

```mermaid
classDiagram
    direction LR

    class Category {
        id unique
        name
    }
    class Product {
        id unique
        name
        description
        price
        image
        type : ProductType
        isActive : bool
    }
    class ProductType {
        <<enumeration>>
        Medicine
        Biopharma
    }
    class Pharmacist {
        id unique
        username
        password
        lastName
        firstName
        address
        email
        phoneNumber
        isValidated : bool
        pharmacyName
        longitude
        latitude
    }
    class ProductInPharmacy {
        availableQuantity
    }
    class Administrator {
        id unique
        username
        password
    }

    Category "1" -- "0..*" Product : contains
    Product ..> ProductType
    Product "1" -- "0..*" ProductInPharmacy : is stocked as
    Pharmacist "1" -- "0..*" ProductInPharmacy : stocks
```

- A **Product** belongs to exactly one **Category**; a category has 0 or more products.
- A **Pharmacist** sells many products and a product is sold by many pharmacists (many-to-many). In the original diagram this is an association class; here it is drawn as **ProductInPharmacy**, which links one product to one pharmacist and stores the available quantity.
- **Administrator** is independent: it only holds the login.
- In the database this becomes the tables of [section 8](#8-database) (see the name mapping there).

### 9.4 System sequence diagrams

#### Log in (pharmacist)
Original: [`docs/diagrams/sequence-login.png`](docs/diagrams/sequence-login.png) – code: [`pharmacist/login.php`](pharmacist/login.php)

```mermaid
sequenceDiagram
    actor P as Pharmacist
    participant S as Website
    participant DB as Database

    P->>S: 1. Enter username and password
    S->>DB: 2. Check the account exists
    DB->>DB: 3. Check
    DB-->>S: 4. Result
    loop while username or password is wrong
        S-->>P: 5. Error message
        P->>S: 6. Enter username and password again
        S->>DB: 7. Check again
        DB->>DB: 8. Check
        DB-->>S: 9. Result
    end
    S-->>P: 10. Show the pharmacist's space (dashboard)
```

#### Add a medicine (administrator)
Original: [`docs/diagrams/sequence-add-product.png`](docs/diagrams/sequence-add-product.png) – code: [`admin/products.php`](admin/products.php)

```mermaid
sequenceDiagram
    actor A as Administrator
    participant S as Website
    participant DB as Database

    A->>S: 1. Open Products and click Add
    S-->>A: 2. Show the add form (categories loaded from the DB)
    A->>S: 3. Enter name, category, type, price, description, image
    S->>S: 4. Save the image in assets/images/
    S->>DB: 5. Is this product name already used?
    DB-->>S: 6. Result
    alt name already used
        S-->>A: 7a. Error message "name already taken"
    else new name
        S->>DB: 7b. INSERT the product (active)
        DB-->>S: 8. OK
        S-->>A: 9. Success message, updated product list
    end
```

#### Edit a medicine (administrator)
Original: [`docs/diagrams/sequence-edit-product.png`](docs/diagrams/sequence-edit-product.png) – code: [`admin/edit-product.php`](admin/edit-product.php)

```mermaid
sequenceDiagram
    actor A as Administrator
    participant S as Website
    participant DB as Database

    A->>S: 1. Click Edit on a product
    S->>DB: 2. Load the product
    DB-->>S: 3. Product data
    S-->>A: 4. Show the form filled with the current values
    A->>S: 5. Change the fields (optionally a new image)
    alt a new image is chosen
        S->>S: 6a. Save it in assets/images/
    else no new image
        S->>DB: 6b. Keep the current image name
    end
    S->>DB: 7. Is the new name already used?
    DB-->>S: 8. Result
    alt name already used
        S-->>A: 9a. Error message
    else ok
        S->>DB: 9b. UPDATE the product
        S-->>A: 10. Back to the product list
    end
```

---

## 10. Screenshots

| | |
|---|---|
| **Search** ![Search](docs/screenshots/search.jpg) | **Search results** ![Search results](docs/screenshots/search-results.jpg) |
| **Product details** ![Product](docs/screenshots/product-details.jpg) | **Pharmacies that have the product** ![Map](docs/screenshots/product-nearby-map.jpg) |
| **Pharmacies list** ![Pharmacies](docs/screenshots/pharmacies.jpg) | **Pharmacy details** ![Pharmacy](docs/screenshots/pharmacy-details.jpg) |
| **Nearby pharmacies** ![Nearby](docs/screenshots/nearby-pharmacies.jpg) | **Pharmacist sign-up** ![Register](docs/screenshots/register-1.jpg) |
| **Pharmacist: products and quantities** ![Quantity](docs/screenshots/pharmacist-quantity.jpg) | **Pharmacist: edit profile** ![Edit profile](docs/screenshots/pharmacist-edit-profile-1.jpg) |
| **Admin: sign-up requests** ![Requests](docs/screenshots/admin-requests.jpg) | **Admin: pharmacists** ![Pharmacists](docs/screenshots/admin-pharmacists.jpg) |
| **Admin: products** ![Products](docs/screenshots/admin-products.jpg) | **Admin: add / edit product** ![Add product](docs/screenshots/admin-add-product.jpg) |

All screenshots are in [`docs/screenshots/`](docs/screenshots/).

---

## 11. Author

**Ilyes Ouarem** – [@lyersou](https://github.com/lyersou)
