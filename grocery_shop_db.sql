-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 30, 2026 at 11:55 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `grocery_shop_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `Category_ID` varchar(10) NOT NULL,
  `Category_Name` varchar(100) NOT NULL,
  `Description` varchar(200) DEFAULT NULL,
  `Status` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`Category_ID`, `Category_Name`, `Description`, `Status`) VALUES
('CAT001', 'Rice and Grains', 'Rice and grain products', 'Active'),
('CAT002', 'Beverages', 'Drinks and beverages', 'Active'),
('CAT003', 'Dairy Products', 'Milk and dairy items', 'Active'),
('CAT004', 'Snacks', 'Biscuits and snacks', 'Active'),
('CAT005', 'Household Items', 'Daily household products', 'Active'),
('CAT006', 'Stationaries', 'books,pen,pensil', 'Active');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `Payment_ID` varchar(10) NOT NULL,
  `Sale_ID` varchar(10) NOT NULL,
  `Payment_Date` date NOT NULL,
  `Payment_Method` varchar(30) DEFAULT NULL,
  `Amount` decimal(10,2) NOT NULL,
  `Payment_Status` varchar(30) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`Payment_ID`, `Sale_ID`, `Payment_Date`, `Payment_Method`, `Amount`, `Payment_Status`) VALUES
('PAY001', 'S001', '2026-12-24', 'Cash', 500.00, 'Paid'),
('PAY002', 'S002', '2026-12-24', 'Card', 1200.00, 'Paid'),
('PAY003', 'S003', '2026-12-25', 'Cash', 300.00, 'Paid'),
('PAY004', 'S004', '2026-12-25', 'Card', 360.00, 'Paid'),
('PAY005', 'S005', '2026-12-26', 'Cash', 700.00, 'Paid');

-- --------------------------------------------------------

--
-- Table structure for table `product`
--

CREATE TABLE `product` (
  `Product_ID` varchar(10) NOT NULL,
  `Product_Name` varchar(100) NOT NULL,
  `Category_ID` varchar(10) DEFAULT NULL,
  `Supplier_ID` varchar(10) DEFAULT NULL,
  `Unit_Price` decimal(10,2) NOT NULL,
  `Quantity` int(11) NOT NULL DEFAULT 0,
  `Expiry_Date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product`
--

INSERT INTO `product` (`Product_ID`, `Product_Name`, `Category_ID`, `Supplier_ID`, `Unit_Price`, `Quantity`, `Expiry_Date`) VALUES
('P001', 'White Rice', 'CAT001', 'SUP001', 250.00, 100, '2027-06-30'),
('P002', 'Milk Powder', 'CAT003', 'SUP002', 1200.00, 50, '2027-05-30'),
('P003', 'Bottled Water', 'CAT002', 'SUP003', 100.00, 6, '2027-12-31'),
('P004', 'Biscuits', 'CAT004', 'SUP004', 180.00, 5, '2027-04-30'),
('P005', 'Dishwashing Liquid', 'CAT005', 'SUP005', 350.00, 9, '2027-10-31'),
('P006', 'Baby Soap', 'CAT005', 'SUP005', 135.00, 10, NULL),
('P007', 'SunLight Soap', 'CAT005', 'SUP003', 145.00, 12, NULL),
('P008', 'Green Tea', 'CAT002', 'SUP002', 450.00, 24, NULL),
('P009', 'Tomato Sauce', 'CAT004', 'SUP004', 320.00, 18, NULL),
('P010', 'Cooking Oil', 'CAT001', 'SUP001', 680.00, 20, NULL),
('P011', 'Corn Flakes', 'CAT004', 'SUP004', 550.00, 15, NULL),
('P012', 'Hand Wash', 'CAT005', 'SUP005', 275.00, 30, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `purchases`
--

CREATE TABLE `purchases` (
  `Purchase_ID` varchar(10) NOT NULL,
  `Supplier_ID` varchar(10) NOT NULL,
  `User_ID` varchar(10) NOT NULL,
  `Purchase_Date` date NOT NULL,
  `Total_Amount` decimal(10,2) NOT NULL,
  `Purchase_Status` varchar(30) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `purchases`
--

INSERT INTO `purchases` (`Purchase_ID`, `Supplier_ID`, `User_ID`, `Purchase_Date`, `Total_Amount`, `Purchase_Status`) VALUES
('PUR001', 'SUP001', 'U001', '2026-12-20', 25000.00, 'Received'),
('PUR002', 'SUP002', 'U003', '2026-12-21', 60000.00, 'Received'),
('PUR003', 'SUP003', 'U001', '2026-12-22', 15000.00, 'Received'),
('PUR004', 'SUP004', 'U005', '2026-12-23', 9000.00, 'Received'),
('PUR005', 'SUP005', 'U003', '2026-12-24', 14000.00, 'Received');

-- --------------------------------------------------------

--
-- Table structure for table `purchase_details`
--

CREATE TABLE `purchase_details` (
  `Purchase_Detail_ID` varchar(10) NOT NULL,
  `Purchase_ID` varchar(10) NOT NULL,
  `Product_ID` varchar(10) NOT NULL,
  `Quantity` int(11) NOT NULL,
  `Unit_Price` decimal(10,2) NOT NULL,
  `Sub_Total` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `purchase_details`
--

INSERT INTO `purchase_details` (`Purchase_Detail_ID`, `Purchase_ID`, `Product_ID`, `Quantity`, `Unit_Price`, `Sub_Total`) VALUES
('PD001', 'PUR001', 'P001', 100, 250.00, 25000.00),
('PD002', 'PUR002', 'P002', 50, 1200.00, 60000.00),
('PD003', 'PUR003', 'P003', 150, 100.00, 15000.00),
('PD004', 'PUR004', 'P004', 50, 180.00, 9000.00),
('PD005', 'PUR005', 'P005', 40, 350.00, 14000.00);

-- --------------------------------------------------------

--
-- Table structure for table `sale`
--

CREATE TABLE `sale` (
  `Sale_ID` varchar(10) NOT NULL,
  `User_ID` varchar(10) NOT NULL,
  `Sale_Date` date NOT NULL,
  `Total_Amount` decimal(10,2) NOT NULL,
  `Sale_Status` varchar(30) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sale`
--

INSERT INTO `sale` (`Sale_ID`, `User_ID`, `Sale_Date`, `Total_Amount`, `Sale_Status`) VALUES
('S001', 'U002', '2026-12-24', 500.00, 'Completed'),
('S002', 'U004', '2026-12-24', 1200.00, 'Completed'),
('S003', 'U002', '2026-12-25', 300.00, 'Completed'),
('S004', 'U004', '2026-12-25', 360.00, 'Completed'),
('S005', 'U002', '2026-12-26', 700.00, 'Completed');

-- --------------------------------------------------------

--
-- Table structure for table `sales_details`
--

CREATE TABLE `sales_details` (
  `Sale_Item_ID` varchar(10) NOT NULL,
  `Sale_ID` varchar(10) NOT NULL,
  `Product_ID` varchar(10) NOT NULL,
  `Quantity` int(11) NOT NULL,
  `Unit_Price` decimal(10,2) NOT NULL,
  `Sub_Total` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sales_details`
--

INSERT INTO `sales_details` (`Sale_Item_ID`, `Sale_ID`, `Product_ID`, `Quantity`, `Unit_Price`, `Sub_Total`) VALUES
('SD001', 'S001', 'P001', 2, 250.00, 500.00),
('SD002', 'S002', 'P002', 1, 1200.00, 1200.00),
('SD003', 'S003', 'P003', 3, 100.00, 300.00),
('SD004', 'S004', 'P004', 2, 180.00, 360.00),
('SD005', 'S005', 'P005', 2, 350.00, 700.00);

-- --------------------------------------------------------

--
-- Table structure for table `stock_transaction`
--

CREATE TABLE `stock_transaction` (
  `Transaction_ID` varchar(10) NOT NULL,
  `Product_ID` varchar(10) NOT NULL,
  `User_ID` varchar(10) NOT NULL,
  `Transaction_Type` varchar(20) NOT NULL,
  `Quantity` int(11) NOT NULL,
  `Transaction_Date` date NOT NULL,
  `Description` varchar(200) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `stock_transaction`
--

INSERT INTO `stock_transaction` (`Transaction_ID`, `Product_ID`, `User_ID`, `Transaction_Type`, `Quantity`, `Transaction_Date`, `Description`) VALUES
('ST001', 'P001', 'U001', 'IN', 100, '2026-12-20', 'Initial rice stock'),
('ST002', 'P002', 'U002', 'IN', 50, '2026-12-20', 'Milk powder received'),
('ST003', 'P003', 'U003', 'IN', 150, '2026-12-21', 'Water stock received'),
('ST004', 'P004', 'U004', 'OUT', 20, '2026-12-22', 'Biscuits sold'),
('ST005', 'P005', 'U005', 'IN', 40, '2026-12-23', 'Household items received');

-- --------------------------------------------------------

--
-- Table structure for table `suppliers`
--

CREATE TABLE `suppliers` (
  `Supplier_ID` varchar(10) NOT NULL,
  `Supplier_Name` varchar(100) NOT NULL,
  `Contact_Number` varchar(15) DEFAULT NULL,
  `Email` varchar(100) DEFAULT NULL,
  `Address` varchar(200) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `suppliers`
--

INSERT INTO `suppliers` (`Supplier_ID`, `Supplier_Name`, `Contact_Number`, `Email`, `Address`) VALUES
('SUP001', 'ABC Suppliers', '0771234567', 'abc@gmail.com', 'Colombo'),
('SUP002', 'Lanka Traders', '0712345678', 'lanka@gmail.com', 'Gampaha'),
('SUP003', 'City Distributors', '0763456789', 'city@gmail.com', 'Kurunegala'),
('SUP004', 'Green Foods', '0754567890', 'green@gmail.com', 'Puttalam'),
('SUP005', 'Fresh Products', '0785678901', 'fresh@gmail.com', 'Negombo');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `User_ID` varchar(10) NOT NULL,
  `Username` varchar(50) NOT NULL,
  `Password` varchar(255) NOT NULL,
  `Full_Name` varchar(100) NOT NULL,
  `Email` varchar(100) DEFAULT NULL,
  `Role` varchar(30) NOT NULL,
  `Contact_Number` varchar(15) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`User_ID`, `Username`, `Password`, `Full_Name`, `Email`, `Role`, `Contact_Number`) VALUES
('E62E2C2937', 'fieldadmin', '$2y$10$t.NsNpsxSfA6H/hCtYgelOpcI4HswCD/vcPDO1F1fHDX4zZRKl7/6', 'Store Admin', NULL, 'Admin', NULL),
('U001', 'admin01', 'demo_hash_001', 'Nimal Perera', 'nimal@gmail.com', 'Admin', '0771111111'),
('U002', 'cashier01', 'demo_hash_002', 'Kamal Silva', 'kamal@gmail.com', 'Cashier', '0772222222'),
('U003', 'manager01', 'demo_hash_003', 'Amal Fernando', 'amal@gmail.com', 'Manager', '0773333333'),
('U004', 'cashier02', 'demo_hash_004', 'Sunil Jayasuriya', 'sunil@gmail.com', 'Cashier', '0774444444'),
('U005', 'admin02', 'demo_hash_005', 'Saman Kumara', 'saman@gmail.com', 'Admin', '0775555555');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`Category_ID`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`Payment_ID`),
  ADD KEY `Sale_ID` (`Sale_ID`);

--
-- Indexes for table `product`
--
ALTER TABLE `product`
  ADD PRIMARY KEY (`Product_ID`),
  ADD KEY `Category_ID` (`Category_ID`),
  ADD KEY `Supplier_ID` (`Supplier_ID`);

--
-- Indexes for table `purchases`
--
ALTER TABLE `purchases`
  ADD PRIMARY KEY (`Purchase_ID`),
  ADD KEY `Supplier_ID` (`Supplier_ID`),
  ADD KEY `User_ID` (`User_ID`);

--
-- Indexes for table `purchase_details`
--
ALTER TABLE `purchase_details`
  ADD PRIMARY KEY (`Purchase_Detail_ID`),
  ADD KEY `Purchase_ID` (`Purchase_ID`),
  ADD KEY `Product_ID` (`Product_ID`);

--
-- Indexes for table `sale`
--
ALTER TABLE `sale`
  ADD PRIMARY KEY (`Sale_ID`),
  ADD KEY `User_ID` (`User_ID`);

--
-- Indexes for table `sales_details`
--
ALTER TABLE `sales_details`
  ADD PRIMARY KEY (`Sale_Item_ID`),
  ADD KEY `Sale_ID` (`Sale_ID`),
  ADD KEY `Product_ID` (`Product_ID`);

--
-- Indexes for table `stock_transaction`
--
ALTER TABLE `stock_transaction`
  ADD PRIMARY KEY (`Transaction_ID`),
  ADD KEY `Product_ID` (`Product_ID`),
  ADD KEY `User_ID` (`User_ID`);

--
-- Indexes for table `suppliers`
--
ALTER TABLE `suppliers`
  ADD PRIMARY KEY (`Supplier_ID`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`User_ID`),
  ADD UNIQUE KEY `Username` (`Username`);

--
-- Constraints for dumped tables
--

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`Sale_ID`) REFERENCES `sale` (`Sale_ID`);

--
-- Constraints for table `product`
--
ALTER TABLE `product`
  ADD CONSTRAINT `product_ibfk_1` FOREIGN KEY (`Category_ID`) REFERENCES `categories` (`Category_ID`),
  ADD CONSTRAINT `product_ibfk_2` FOREIGN KEY (`Supplier_ID`) REFERENCES `suppliers` (`Supplier_ID`);

--
-- Constraints for table `purchases`
--
ALTER TABLE `purchases`
  ADD CONSTRAINT `purchases_ibfk_1` FOREIGN KEY (`Supplier_ID`) REFERENCES `suppliers` (`Supplier_ID`),
  ADD CONSTRAINT `purchases_ibfk_2` FOREIGN KEY (`User_ID`) REFERENCES `users` (`User_ID`);

--
-- Constraints for table `purchase_details`
--
ALTER TABLE `purchase_details`
  ADD CONSTRAINT `purchase_details_ibfk_1` FOREIGN KEY (`Purchase_ID`) REFERENCES `purchases` (`Purchase_ID`),
  ADD CONSTRAINT `purchase_details_ibfk_2` FOREIGN KEY (`Product_ID`) REFERENCES `product` (`Product_ID`);

--
-- Constraints for table `sale`
--
ALTER TABLE `sale`
  ADD CONSTRAINT `sale_ibfk_1` FOREIGN KEY (`User_ID`) REFERENCES `users` (`User_ID`);

--
-- Constraints for table `sales_details`
--
ALTER TABLE `sales_details`
  ADD CONSTRAINT `sales_details_ibfk_1` FOREIGN KEY (`Sale_ID`) REFERENCES `sale` (`Sale_ID`),
  ADD CONSTRAINT `sales_details_ibfk_2` FOREIGN KEY (`Product_ID`) REFERENCES `product` (`Product_ID`);

--
-- Constraints for table `stock_transaction`
--
ALTER TABLE `stock_transaction`
  ADD CONSTRAINT `stock_transaction_ibfk_1` FOREIGN KEY (`Product_ID`) REFERENCES `product` (`Product_ID`),
  ADD CONSTRAINT `stock_transaction_ibfk_2` FOREIGN KEY (`User_ID`) REFERENCES `users` (`User_ID`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
