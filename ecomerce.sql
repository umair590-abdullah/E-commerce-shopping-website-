-- SigmaBuys schema for MySQL / MariaDB (XAMPP). Import via phpMyAdmin or:
--   mysql -u root < ecommerce_mysql.sql
CREATE DATABASE IF NOT EXISTS sigmabuys CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sigmabuys;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS PasswordResets, SupportTickets, OrderItems, Orders, Users,
                     ShippingMethods, PaymentMethods, ContactMessages;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE Users (
    UserID       INT AUTO_INCREMENT PRIMARY KEY,
    FullName     VARCHAR(100) NOT NULL,
    Email        VARCHAR(150) NOT NULL,
    PasswordHash VARCHAR(255) NOT NULL,
    Phone        VARCHAR(20)  NULL,
    IsAdmin      TINYINT(1)   NOT NULL DEFAULT 0,
    CreatedAt    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT UQ_Users_Email UNIQUE (Email)
);

CREATE TABLE PaymentMethods (
    PaymentMethodID INT AUTO_INCREMENT PRIMARY KEY,
    Code         VARCHAR(20)  NOT NULL,
    Label        VARCHAR(50)  NOT NULL,
    Description  VARCHAR(150) NULL,
    Icon         VARCHAR(50)  NULL,
    RequiresCard TINYINT(1)   NOT NULL DEFAULT 0,
    ExtraFee     DECIMAL(10,2) NOT NULL DEFAULT 0,
    IsActive     TINYINT(1)   NOT NULL DEFAULT 1,
    SortOrder    INT          NOT NULL DEFAULT 0,
    CONSTRAINT UQ_PaymentMethods_Code UNIQUE (Code)
);

CREATE TABLE ShippingMethods (
    ShippingMethodID INT AUTO_INCREMENT PRIMARY KEY,
    Name           VARCHAR(50)  NOT NULL,
    Description    VARCHAR(150) NULL,
    Cost           DECIMAL(10,2) NOT NULL DEFAULT 0,
    FreeOverAmount DECIMAL(10,2) NULL,
    IsActive       TINYINT(1)   NOT NULL DEFAULT 1,
    SortOrder      INT          NOT NULL DEFAULT 0
);

CREATE TABLE Orders (
    OrderID   INT AUTO_INCREMENT PRIMARY KEY,
    UserID    INT NOT NULL,
    OrderDate DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FullName    VARCHAR(100) NOT NULL,
    Phone       VARCHAR(20)  NOT NULL,
    AddressLine VARCHAR(255) NOT NULL,
    City        VARCHAR(100) NOT NULL,
    PostalCode  VARCHAR(20)  NOT NULL,
    PaymentMethod      VARCHAR(20)  NOT NULL,
    CardHolderName     VARCHAR(100) NULL,
    CardLast4          CHAR(4)      NULL,
    PaymentFee         DECIMAL(10,2) NOT NULL DEFAULT 0,
    ShippingMethodID   INT NULL,
    ShippingMethodName VARCHAR(50)  NULL,
    Subtotal     DECIMAL(10,2) NOT NULL,
    ShippingCost DECIMAL(10,2) NOT NULL DEFAULT 0,
    Total        DECIMAL(10,2) NOT NULL,
    Status       VARCHAR(20)  NOT NULL DEFAULT 'Pending',
    StripePaymentID VARCHAR(200) NULL,
    UpdatedAt    DATETIME NULL,
    UpdatedBy    INT NULL,
    CONSTRAINT FK_Orders_Users FOREIGN KEY (UserID) REFERENCES Users(UserID),
    CONSTRAINT FK_Orders_PaymentMethod FOREIGN KEY (PaymentMethod) REFERENCES PaymentMethods(Code),
    CONSTRAINT FK_Orders_ShippingMethod FOREIGN KEY (ShippingMethodID)
        REFERENCES ShippingMethods(ShippingMethodID) ON DELETE SET NULL,
    INDEX IX_Orders_UserID (UserID),
    INDEX IX_Orders_StripePaymentID (StripePaymentID)
);

CREATE TABLE OrderItems (
    OrderItemID INT AUTO_INCREMENT PRIMARY KEY,
    OrderID     INT NOT NULL,
    ProductID   INT NOT NULL,
    ProductName VARCHAR(150) NOT NULL,
    UnitPrice   DECIMAL(10,2) NOT NULL,
    Quantity    INT NOT NULL,
    LineTotal   DECIMAL(10,2) NOT NULL,
    CONSTRAINT FK_OrderItems_Orders FOREIGN KEY (OrderID) REFERENCES Orders(OrderID) ON DELETE CASCADE,
    INDEX IX_OrderItems_OrderID (OrderID)
);

CREATE TABLE ContactMessages (
    MessageID INT AUTO_INCREMENT PRIMARY KEY,
    Name      VARCHAR(100) NOT NULL,
    Email     VARCHAR(150) NOT NULL,
    Subject   VARCHAR(150) NOT NULL,
    Message   TEXT NOT NULL,
    CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    IsRead    TINYINT(1) NOT NULL DEFAULT 0
);

CREATE TABLE SupportTickets (
    TicketID   INT AUTO_INCREMENT PRIMARY KEY,
    UserID     INT NULL,
    Name       VARCHAR(120) NOT NULL,
    Email      VARCHAR(200) NOT NULL,
    Subject    VARCHAR(300) NOT NULL,
    Category   VARCHAR(80)  NOT NULL DEFAULT 'General',
    Message    TEXT NOT NULL,
    Status     VARCHAR(20)  NOT NULL DEFAULT 'open',
    AdminReply TEXT NULL,
    CreatedAt  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UpdatedAt  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE PasswordResets (
    ResetID   INT AUTO_INCREMENT PRIMARY KEY,
    UserID    INT NOT NULL,
    TokenHash CHAR(64) NOT NULL,
    ExpiresAt DATETIME NOT NULL,
    UsedAt    DATETIME NULL,
    CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT FK_PasswordResets_Users FOREIGN KEY (UserID) REFERENCES Users(UserID) ON DELETE CASCADE,
    INDEX IX_PasswordResets_Token (TokenHash)
);

INSERT INTO PaymentMethods (Code, Label, Description, Icon, RequiresCard, ExtraFee, IsActive, SortOrder) VALUES
('cod',   'Cash on Delivery', 'Pay with cash when your order arrives',           'fa-solid fa-money-bill-wave', 0, 0, 1, 1),
('visa',  'Visa Card',        'Pay online with your Visa credit/charge card',    'fa-brands fa-cc-visa',        1, 0, 1, 2),
('debit', 'Debit Card',       'Pay online with your debit card',                 'fa-solid fa-credit-card',     1, 0, 1, 3);

INSERT INTO ShippingMethods (Name, Description, Cost, FreeOverAmount, IsActive, SortOrder) VALUES
('Standard Shipping', '5-7 business days', 6.99,  50.00, 1, 1),
('Express Shipping',  '1-2 business days', 14.99, NULL,  1, 2);

-- Admin: admin@sigmabuys.com. The password hash is a placeholder; run
-- fix_password.php (or register then set IsAdmin=1) to set a real bcrypt hash.
INSERT INTO Users (FullName, Email, PasswordHash, Phone, IsAdmin)
VALUES ('Store Admin', 'admin@sigmabuys.com', 'admin123', NULL, 1);
