CREATE DATABASE IF NOT EXISTS pharmacy_sales_system
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE pharmacy_sales_system;




CREATE TABLE IF NOT EXISTS users (
    user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    full_name VARCHAR(120) NOT NULL,

    email VARCHAR(150) NOT NULL UNIQUE,

    phone VARCHAR(20),

    password_hash VARCHAR(255) NOT NULL,

    role ENUM(
        'ADMIN',
        'PHARMACIST',
        'STAFF'
    ) NOT NULL DEFAULT 'STAFF',

    status ENUM(
        'ACTIVE',
        'INACTIVE'
    ) NOT NULL DEFAULT 'ACTIVE',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;



CREATE TABLE IF NOT EXISTS customers (
    customer_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    customer_name VARCHAR(120) NOT NULL,

    phone VARCHAR(20) NOT NULL UNIQUE,

    email VARCHAR(150),

    address VARCHAR(255),

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;



CREATE TABLE IF NOT EXISTS medicines (
    medicine_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    medicine_code VARCHAR(50) NOT NULL UNIQUE,

    medicine_name VARCHAR(150) NOT NULL,

    category VARCHAR(100),

    description TEXT,

    quantity INT NOT NULL DEFAULT 0,

    unit_price DECIMAL(12,2) NOT NULL,

    expiry_date DATE NOT NULL,

    status ENUM(
        'AVAILABLE',
        'OUT_OF_STOCK',
        'EXPIRED'
    ) NOT NULL DEFAULT 'AVAILABLE',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;



CREATE TABLE IF NOT EXISTS sales (
    sale_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    invoice_number VARCHAR(50) NOT NULL UNIQUE,

    customer_id INT UNSIGNED NOT NULL,

    sold_by INT UNSIGNED NOT NULL,

    sale_date DATETIME DEFAULT CURRENT_TIMESTAMP,

    total_amount DECIMAL(12,2) NOT NULL DEFAULT 0,

    payment_method ENUM(
        'CASH',
        'MOBILE_MONEY',
        'CARD',
        'BANK'
    ) NOT NULL DEFAULT 'CASH',

    status ENUM(
        'COMPLETED',
        'CANCELLED'
    ) NOT NULL DEFAULT 'COMPLETED',

    notes TEXT,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_sales_customer
        FOREIGN KEY (customer_id)
        REFERENCES customers(customer_id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,

    CONSTRAINT fk_sales_user
        FOREIGN KEY (sold_by)
        REFERENCES users(user_id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB;



CREATE TABLE IF NOT EXISTS sale_items (
    sale_item_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    sale_id INT UNSIGNED NOT NULL,

    medicine_id INT UNSIGNED NOT NULL,

    quantity INT NOT NULL,

    unit_price DECIMAL(12,2) NOT NULL,

    subtotal DECIMAL(12,2) NOT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_sale_items_sale
        FOREIGN KEY (sale_id)
        REFERENCES sales(sale_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    CONSTRAINT fk_sale_items_medicine
        FOREIGN KEY (medicine_id)
        REFERENCES medicines(medicine_id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB;


