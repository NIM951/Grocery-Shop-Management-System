CREATE DATABASE IF NOT EXISTS grocery_shop_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE grocery_shop_db;

CREATE TABLE IF NOT EXISTS users (
    User_ID VARCHAR(10) NOT NULL,
    Username VARCHAR(50) NOT NULL,
    Password VARCHAR(255) NOT NULL,
    Full_Name VARCHAR(100) NOT NULL,
    Email VARCHAR(100) DEFAULT NULL,
    Role VARCHAR(30) NOT NULL,
    Contact_Number VARCHAR(15) DEFAULT NULL,
    PRIMARY KEY (User_ID),
    UNIQUE KEY users_username_unique (Username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;