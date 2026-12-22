# WebProject – Pharma
Dynamic Website for Medicine Search Assistance

In this project, we created a website to make it easier to search for medicines and to improve the relationship and communication between patients and pharmacies (pharmacists). We followed a clear process of analysis and design, starting with the identification of functional and non-functional requirements for the future users of our site. Then, we used the UML modeling language to represent the main parts of the system with different types of diagrams.

For the development of our website, we used several tools and languages such as WampServer, MySQL database, CSS3 style sheets, JavaScript, and PHP. We believe that this website is both practical and efficient, and that it can replace many of the traditional solutions that exist today.

## Project structure

```
Pharma/
├── index.php                 Home page: search bar, latest products, pharmacy map
├── products.php              List of all products (paginated)
├── product.php               One product's details  (?id_prod=)
├── search.php                Search results          (?term=)
├── pharmacies.php            List of all pharmacies (paginated)
├── pharmacy.php              One pharmacy's details  (?id=)
├── nearby-pharmacies.php     Map of pharmacies that have a product (?id_prod=)
├── config.php                Database connection + session start (included by every page)
│
├── pharmacist/               Pharmacist area
│   ├── register.php          Create a pharmacist account (must be validated by admin)
│   ├── login.php
│   ├── dashboard.php         Pharmacist space: manage the products of their pharmacy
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
│   ├── edit-product.php      Edit a product          (?modifier=)
│   ├── categories.php        Product categories
│   ├── toggle-pharmacist.php Action: activate / deactivate a pharmacist
│   ├── toggle-product.php    Action: activate / deactivate a product
│   └── includes/             Shared admin layout (top, navbar, sidebar, footer)
│
├── assets/
│   ├── css/                  Bootstrap, Owl Carousel, site style, admin dashboard style
│   ├── js/                   jQuery, Popper, Bootstrap
│   └── images/               Site images + product/pharmacy images (uploads go here)
│
└── database/
    └── pharmaa.sql           MySQL dump: tables admin, categorie, pharmacien,
                              produit, produit_dans_pharmacie
```

## Users of the site

| Role | Where | What they can do |
|------|-------|------------------|
| Visitor / patient | root pages | Search medicines, browse products and pharmacies, find a nearby pharmacy that has a product |
| Pharmacist | `pharmacist/` | Sign up, log in, manage the products available in their pharmacy, edit their profile |
| Admin | `admin/` | Validate pharmacist requests, activate/deactivate pharmacists and products, manage products and categories |

## Run it locally (WampServer)

1. Copy the `Pharma` folder into `C:\wamp64\www\`.
2. Start WampServer and open phpMyAdmin.
3. Create a database named `pharmaa` and import `database/pharmaa.sql`.
4. Check the connection settings in `config.php`
   (default: host `localhost:3307`, user `root`, no password, database `pharmaa`).
   Change the port to `3306` if your MySQL runs on the default port.
5. Open <http://localhost/Pharma/> in the browser.
   Admin area: <http://localhost/Pharma/admin/login.php>.

## Notes

- Pages use relative paths. Pages at the root use `assets/...`; pages in `pharmacist/` and `admin/` use `../assets/...` and `../config.php`.
- Product images are stored in the database by file name only and are served from `assets/images/`.
- `fonts/icomoon/style.css` and `assets/css/aos.css` are referenced by some pages but were never part of the project. The site works without them (only some icons are missing).
