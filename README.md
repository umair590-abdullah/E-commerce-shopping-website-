# SigmaBuys – Online DIY Products Marketplace

An online marketplace for discovering, comparing, and purchasing DIY products, electronics kits, craft supplies, home decor, gardening products, and more.

## About the Project

SigmaBuys is a PHP and MySQL-based e-commerce platform designed to provide customers with a convenient and user-friendly shopping experience. It allows users to explore different product categories, search and filter products, manage wishlists, compare products, add items to their shopping carts, and manage orders.

The platform also supports seller information, product verification indicators, and administrative functionality for managing marketplace operations.

## Key Features

### Customer Features
- User registration and login.
- Product browsing with detailed product information.
- Category-based product navigation.
- Product search and filtering.
- Price and difficulty filters.
- Product sorting by price and latest products.
- Add products to wishlist and remove saved products.
- Compare up to three products.
- Add products to shopping cart.
- Order placement and order history.
- Customer profile management.
- Responsive shopping interface.

### Admin Features
- Administrative dashboard.
- Order management.
- Administrative access control.
- Separate customer and administrator permissions.

### User Experience and Accessibility
- Consistent product card layouts.
- Interactive shopping controls.
- Visible success and error notifications.
- Keyboard focus indicators.
- Filter reset with Undo functionality.
- Responsive interface.
- Font Awesome icons for navigation and categories.

## Technology Stack

| Technology | Purpose |
|---|---|
| HTML5 | Website structure |
| CSS3 | Styling and responsive layouts |
| JavaScript | Interactive functionality |
| PHP | Backend development |
| MySQL | Database management |
| PDO | Database connectivity |
| Font Awesome | Icons |
| Google Fonts | Typography |
| XAMPP | Local development environment |

## Project Structure

```text
SigmaBuys/
│
├── admin/
│   └── Administrative dashboard
│
├── assets/
│   ├── css/
│   │   ├── style.css
│   │   ├── shop.css
│   │   ├── compare.css
│   │   └── hci-enhancements.css
│   │
│   ├── js/
│   │   └── JavaScript functionality
│   │
│   └── images/
│       └── Product and website images
│
├── auth/
│   ├── login.php
│   ├── register.php
│   └── logout.php
│
├── public/
│   ├── shop.php
│   ├── product.php
│   ├── cart.php
│   ├── wishlist.php
│   ├── compare.php
│   ├── profile.php
│   ├── orders.php
│   └── messages.php
│
├── config.php
├── authhelper.php
└── README.md
```

*Note: This is a high-level project structure. Some files and directories may differ in your actual repository.*

## Installation and Setup

Follow these steps to run SigmaBuys locally.

### 1. Install XAMPP

Download and install XAMPP:

https://www.apachefriends.org/

Start the following services:
- Apache
- MySQL

### 2. Clone the Repository

```bash
git clone YOUR_GITHUB_REPOSITORY_URL
```

Alternatively, download the repository as a ZIP file.

### 3. Move the Project

Place the project folder inside:

```text
C:\xampp\htdocs\
```

### 4. Create the Database

1. Open phpMyAdmin:

   http://localhost/phpmyadmin

2. Create a MySQL database named:

```sql
ecommerce
```

3. Import the project's provided SQL database script, if available.

4. Verify that the required tables have been created.

### 5. Configure Database Connection

Open the database configuration file (`config.php`) and update the database credentials according to your local MySQL configuration.

Example:

```php
$host = "localhost";
$dbname = "ecommerce";
$username = "root";
$password = "";
```

Use the actual connection structure already present in your project when configuring it.

### 6. Configure the Application URL

Ensure that the application's `BASE_URL` points to the correct project directory.

For example:

```php
define('BASE_URL', '/your-project-folder');
```

### 7. Run the Application

Open your browser and navigate to:

```text
http://localhost/your-project-folder/
```

The SigmaBuys homepage should now be accessible.

## Database

SigmaBuys uses MySQL to store marketplace information.

The database includes functionality for managing:

- Users
- Products
- Orders
- Order items
- Shopping carts
- Wishlists
- Seller information
- Payment methods
- Shipping methods
- Support tickets
- Contact messages

The exact tables depend on the database schema included in the project.

## User Roles

### Customer
Customers can:
- Browse products.
- Search and filter products.
- Add products to their wishlist.
- Compare products.
- Add items to their cart.
- Place and manage orders.
- Update their account information.

### Administrator
Administrators have access to administrative functionality, including order management and dashboard operations.

Customer shopping functionality and administrative permissions are handled separately.

## HCI Principles Applied

SigmaBuys incorporates Human-Computer Interaction principles to improve usability.

| Principle | Application |
|---|---|
| Hick-Hyman Law | Category navigation and product filters reduce decision complexity. |
| Visibility of System Status | Cart updates and success/error notifications. |
| User Control and Freedom | Wishlist removal and filter Undo functionality. |
| Consistency | Consistent product cards and interface elements. |
| Recognition Rather Than Recall | Category icons, product images and visible labels. |
| Gestalt Proximity | Related product information is grouped together. |
| Gestalt Similarity | Product cards follow a consistent design. |
| Figure-Ground | Important buttons stand out against their backgrounds. |

## Security Considerations

The application incorporates server-side authentication and database interaction.

Security practices to maintain include:
- Password hashing.
- Prepared SQL statements using PDO.
- Session-based authentication.
- Role-based access control.
- Server-side input validation.
- CSRF protection for sensitive actions.
- Proper handling of user-generated data.

## Future Improvements

- Online payment gateway integration and verification.
- Advanced seller dashboard.
- Product recommendations.
- Customer reviews and ratings.
- Improved order tracking.
- Enhanced accessibility testing.
- Additional security testing.
- Deployment to a production hosting environment.

## Project Objectives

The main objectives of SigmaBuys are:

1. Develop an accessible and user-friendly online marketplace.
2. Simplify product discovery through categories and filters.
3. Help customers make informed purchasing decisions through product comparison.
4. Provide convenient shopping cart and wishlist functionality.
5. Improve marketplace transparency through seller information.
6. Apply HCI principles to enhance usability and user satisfaction.

## Contributors

**Umairazon UX Squad**

Developed as part of the Human-Computer Interaction (HCI) academic project.

## License

This project was developed for academic and educational purposes.
