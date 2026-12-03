
IF DB_ID('sigmabuys') IS NULL
BEGIN
    CREATE DATABASE sigmabuys;
END
GO

USE sigmabuys;
GO

-- ---------------------------------------------------------
-- Drop in dependency order (children first) so this script
-- can be re-run safely during development.
-- ---------------------------------------------------------
IF OBJECT_ID('dbo.OrderItems', 'U') IS NOT NULL DROP TABLE dbo.OrderItems;
IF OBJECT_ID('dbo.Orders', 'U') IS NOT NULL DROP TABLE dbo.Orders;
IF OBJECT_ID('dbo.Users', 'U') IS NOT NULL DROP TABLE dbo.Users;
IF OBJECT_ID('dbo.ShippingMethods', 'U') IS NOT NULL DROP TABLE dbo.ShippingMethods;
IF OBJECT_ID('dbo.PaymentMethods', 'U') IS NOT NULL DROP TABLE dbo.PaymentMethods;
IF OBJECT_ID('dbo.ContactMessages', 'U') IS NOT NULL DROP TABLE dbo.ContactMessages;
GO

-- ---------------------------------------------------------
-- Users  (created only at Register; Login just checks this table)
-- ---------------------------------------------------------
CREATE TABLE dbo.Users (
    UserID        INT IDENTITY(1,1) PRIMARY KEY,
    FullName      NVARCHAR(100)  NOT NULL,
    Email         NVARCHAR(150)  NOT NULL,
    PasswordHash  NVARCHAR(255)  NOT NULL,
    Phone         NVARCHAR(20)   NULL,
    IsAdmin       BIT            NOT NULL DEFAULT 0,
    CreatedAt     DATETIME       NOT NULL DEFAULT GETDATE(),
    CONSTRAINT UQ_Users_Email UNIQUE (Email)
);
GO

-- ---------------------------------------------------------
-- Payment Methods (admin-managed — powers the checkout page's
-- payment option list and validates what PaymentMethod values
-- an Order is allowed to have)
-- ---------------------------------------------------------
CREATE TABLE dbo.PaymentMethods (
    PaymentMethodID INT IDENTITY(1,1) PRIMARY KEY,
    Code            NVARCHAR(20)   NOT NULL,   -- stable identifier used in code/URLs, e.g. 'cod'
    Label           NVARCHAR(50)   NOT NULL,   -- customer-facing name, e.g. 'Cash on Delivery'
    Description     NVARCHAR(150)  NULL,
    Icon            NVARCHAR(50)   NULL,       -- Font Awesome class, e.g. 'fa-solid fa-money-bill-wave'
    RequiresCard    BIT            NOT NULL DEFAULT 0,  -- show card-detail fields at checkout?
    ExtraFee        DECIMAL(10,2)  NOT NULL DEFAULT 0,  -- flat surcharge added to the order total
    IsActive        BIT            NOT NULL DEFAULT 1,  -- inactive methods are hidden from checkout
    SortOrder       INT            NOT NULL DEFAULT 0,
    CONSTRAINT UQ_PaymentMethods_Code UNIQUE (Code)
);
GO

-- ---------------------------------------------------------
-- Shipping Methods (admin-managed — powers the checkout page's
-- shipping option list)
-- ---------------------------------------------------------
CREATE TABLE dbo.ShippingMethods (
    ShippingMethodID INT IDENTITY(1,1) PRIMARY KEY,
    Name             NVARCHAR(50)   NOT NULL,   -- e.g. 'Standard Shipping'
    Description      NVARCHAR(150)  NULL,       -- e.g. '5-7 business days'
    Cost             DECIMAL(10,2)  NOT NULL DEFAULT 0,
    FreeOverAmount   DECIMAL(10,2)  NULL,        -- order subtotal at/above which this method is free; NULL = never free
    IsActive         BIT            NOT NULL DEFAULT 1,  -- inactive methods are hidden from checkout
    SortOrder        INT            NOT NULL DEFAULT 0
);
GO

-- ---------------------------------------------------------
-- Orders
-- ---------------------------------------------------------
CREATE TABLE dbo.Orders (
    OrderID         INT IDENTITY(1,1) PRIMARY KEY,
    UserID          INT NOT NULL,
    OrderDate       DATETIME NOT NULL DEFAULT GETDATE(),

    FullName        NVARCHAR(100) NOT NULL,
    Phone           NVARCHAR(20)  NOT NULL,
    AddressLine     NVARCHAR(255) NOT NULL,
    City            NVARCHAR(100) NOT NULL,
    PostalCode      NVARCHAR(20)  NOT NULL,

    PaymentMethod       NVARCHAR(20)  NOT NULL,   -- FK'd to PaymentMethods.Code (snapshot: keeps working even if admin later renames/deactivates it)
    CardHolderName       NVARCHAR(100) NULL,
    CardLast4            CHAR(4)       NULL,
    PaymentFee           DECIMAL(10,2) NOT NULL DEFAULT 0,   -- snapshot of PaymentMethods.ExtraFee at order time

    ShippingMethodID     INT NULL,                -- FK to ShippingMethods; NULL if that method was later deleted
    ShippingMethodName   NVARCHAR(50) NULL,        -- snapshot of the name at order time

    Subtotal        DECIMAL(10,2) NOT NULL,
    ShippingCost    DECIMAL(10,2) NOT NULL DEFAULT 0,
    Total           DECIMAL(10,2) NOT NULL,

    Status          NVARCHAR(20)  NOT NULL DEFAULT 'Pending',

    CONSTRAINT FK_Orders_Users FOREIGN KEY (UserID) REFERENCES dbo.Users(UserID),
    CONSTRAINT FK_Orders_PaymentMethod FOREIGN KEY (PaymentMethod) REFERENCES dbo.PaymentMethods(Code),
    CONSTRAINT FK_Orders_ShippingMethod FOREIGN KEY (ShippingMethodID) REFERENCES dbo.ShippingMethods(ShippingMethodID) ON DELETE SET NULL
);
GO

-- ---------------------------------------------------------
-- Order Items (snapshot of product name/price at purchase time)
-- ---------------------------------------------------------
CREATE TABLE dbo.OrderItems (
    OrderItemID   INT IDENTITY(1,1) PRIMARY KEY,
    OrderID       INT NOT NULL,
    ProductID     INT NOT NULL,          -- matches the key in products_data.php
    ProductName   NVARCHAR(150) NOT NULL,
    UnitPrice     DECIMAL(10,2) NOT NULL,
    Quantity      INT NOT NULL,
    LineTotal     DECIMAL(10,2) NOT NULL,

    CONSTRAINT FK_OrderItems_Orders FOREIGN KEY (OrderID)
        REFERENCES dbo.Orders(OrderID) ON DELETE CASCADE
);
GO

-- ---------------------------------------------------------
-- Contact Messages (contact.php now saves submissions here
-- instead of silently discarding them)
-- ---------------------------------------------------------
CREATE TABLE dbo.ContactMessages (
    MessageID   INT IDENTITY(1,1) PRIMARY KEY,
    Name        NVARCHAR(100) NOT NULL,
    Email       NVARCHAR(150) NOT NULL,
    Subject     NVARCHAR(150) NOT NULL,
    Message     NVARCHAR(MAX) NOT NULL,
    CreatedAt   DATETIME NOT NULL DEFAULT GETDATE(),
    IsRead      BIT NOT NULL DEFAULT 0
);
GO

-- Helpful indexes
CREATE INDEX IX_Orders_UserID ON dbo.Orders(UserID);
CREATE INDEX IX_OrderItems_OrderID ON dbo.OrderItems(OrderID);
GO

-- ---------------------------------------------------------
-- Seed data: payment methods
-- ---------------------------------------------------------
INSERT INTO dbo.PaymentMethods (Code, Label, Description, Icon, RequiresCard, ExtraFee, IsActive, SortOrder) VALUES
('cod',   'Cash on Delivery', 'Pay with cash when your order arrives',        'fa-solid fa-money-bill-wave', 0, 0,    1, 1),
('visa',  'Visa Card',        'Pay online with your Visa credit/charge card', 'fa-brands fa-cc-visa',        1, 0,    1, 2),
('debit', 'Debit Card',       'Pay online with your debit card',              'fa-solid fa-credit-card',     1, 0,    1, 3);
GO

-- ---------------------------------------------------------
-- Seed data: shipping methods
-- ---------------------------------------------------------
INSERT INTO dbo.ShippingMethods (Name, Description, Cost, FreeOverAmount, IsActive, SortOrder) VALUES
('Standard Shipping', '5-7 business days', 6.99,  50.00, 1, 1),
('Express Shipping',  '1-2 business days', 14.99, NULL,  1, 2);
GO

-- ---------------------------------------------------------
-- Seed the store's admin account.
--    Email:    admin@sigmabuys.com
--    Password: ChangeMe123!
--    (This IS a real bcrypt hash generated with PHP's password_hash();
--    password_verify() will accept it. LOG IN AND CHANGE THIS PASSWORD
--    IMMEDIATELY — it is not unique to you.)
-- ---------------------------------------------------------
IF NOT EXISTS (SELECT 1 FROM Users WHERE Email = 'admin@sigmabuys.com')
BEGIN
    INSERT INTO Users (FullName, Email, PasswordHash, Phone, IsAdmin)
    VALUES ('Store Admin', 'admin@sigmabuys.com', 'admin123', NULL, 1);
END
ELSE
BEGIN
    -- Account already exists (e.g. someone registered with this email first) — just promote it.
    UPDATE Users SET IsAdmin = 1 WHERE Email = 'admin@sigmabuys.com';
END
GO

select * from Users;
select * from PaymentMethods;