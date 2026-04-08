-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 10, 2025 at 06:11 AM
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
-- Database: `it6_proj`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `AddAuditLog` (IN `p_ProductID` INT, IN `p_ProductName` VARCHAR(255), IN `p_UnitPrice` DECIMAL(10,2), IN `p_UnitOfQuantity` VARCHAR(255), IN `p_CreatedByID` INT)   BEGIN
    INSERT INTO auditlog (productid, productname, unitprice, unitofquantity, createdbyid, createddate)
    VALUES (p_ProductID, p_ProductName, p_UnitPrice, p_UnitOfQuantity, p_CreatedByID, NOW());
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `AddCustomer` (IN `p_Name` VARCHAR(50), IN `p_Address` VARCHAR(255), IN `p_ContactNo` VARCHAR(20), IN `p_Email` VARCHAR(255), IN `p_CreatedByID` INT)   BEGIN
    INSERT INTO customer (name, address, contactno, email, createdbyid, createddate)
    VALUES (p_Name, p_Address, p_ContactNo, p_Email, p_CreatedByID, NOW());
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `AddOrder` (IN `p_CustomerID` INT, IN `p_OrderDate` DATE, IN `p_TotalAmount` DECIMAL(10,2), IN `p_ProcessedByID` INT)   BEGIN
    INSERT INTO orders (customerid, orderdate, totalamount, processedbyid)
    VALUES (p_CustomerID, p_OrderDate, p_TotalAmount, p_ProcessedByID);
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `AddProduct` (IN `p_ProductName` VARCHAR(100), IN `p_SupplierID` INT, IN `p_Price` DECIMAL(10,2), IN `p_StockQuantity` INT)   BEGIN
    INSERT INTO product (productname, supplierid, price, stockquantity)
    VALUES (p_ProductName, p_SupplierID, p_Price, p_StockQuantity);
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `AddStockAdjDetails` (IN `p_ProductID` INT, IN `p_Quantity` INT, IN `p_AdjustedByID` INT, IN `p_AdjustmentType` VARCHAR(50), IN `p_Reason` VARCHAR(255))   BEGIN
    INSERT INTO stockadjustment (productid, quantity, adjustedbyid, adjustmenttype, adjustmentdate, reason)
    VALUES (p_ProductID, p_Quantity, p_AdjustedByID, p_AdjustmentType, NOW(), p_Reason);
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `AddSupplier` (IN `p_SupplierName` VARCHAR(50), IN `p_ContactNo` VARCHAR(20), IN `p_Address` VARCHAR(255), IN `p_Email` VARCHAR(255), IN `p_CreatedByID` INT)   BEGIN
    INSERT INTO Supplier (suppliername, contactno, address, email, createdbyid, createddate)
    VALUES (p_SupplierName, p_ContactNo, p_Address, p_Email, p_CreatedByID, NOW());
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `DeleteAuditLog` (IN `p_AuditID` INT)   BEGIN
    -- Check if the AuditID exists before deletion
    IF (SELECT COUNT(*) FROM auditLog WHERE auditid = p_AuditID) > 0 THEN
        DELETE FROM auditLog WHERE auditid = p_AuditID;
    ELSE
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Audit ID not found';
    END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `DeleteCustomer` (IN `p_CustomerID` INT)   BEGIN
    -- Start transaction
    START TRANSACTION;

    -- Check if CustomerID exists
    IF (SELECT COUNT(*) FROM customer WHERE customerid = p_CustomerID) > 0 THEN

        -- Delete related records first to avoid foreign key constraint errors
        DELETE FROM orders WHERE customerid = p_CustomerID;
        DELETE FROM payment WHERE customerid = p_CustomerID;

        -- Finally, delete the customer
        DELETE FROM customer WHERE customerid = p_CustomerID;

        -- Commit changes
        COMMIT;
    ELSE
        -- Rollback if CustomerID not found
        ROLLBACK;
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Customer ID not found';
    END IF;

END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `DeleteOrder` (IN `p_OrderID` INT)   BEGIN
    -- Start transaction
    START TRANSACTION;

    -- Check if OrderID exists
    IF (SELECT COUNT(*) FROM orders WHERE orderID = p_OrderID) > 0 THEN

        -- Delete related records first
        DELETE FROM orderdetails WHERE orderid = p_OrderID;
        DELETE FROM payment WHERE orderid = p_OrderID;

        -- Finally, delete the order
        DELETE FROM orders WHERE orderid = p_OrderID;

        -- Commit transaction
        COMMIT;

    ELSE
        -- Rollback if OrderID does not exist
        ROLLBACK;
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Order ID not found';
    END IF;

END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `DeleteProduct` (IN `p_ProductID` INT)   BEGIN
    -- Start transaction for atomic deletion
    START TRANSACTION;

    -- Check if the ProductID exists before attempting deletion
    IF (SELECT COUNT(*) FROM product WHERE ProductID = p_ProductID) > 0 THEN
        
        -- Delete related records first
        DELETE FROM auditLog WHERE productid = p_ProductID;
        DELETE FROM orderdetails WHERE productid = p_ProductID;
        DELETE FROM stockdetails WHERE productid = p_ProductID;
        DELETE FROM stockadjustment WHERE productid = p_ProductID;

        -- Finally, delete the product
        DELETE FROM product WHERE productID = p_ProductID;

        -- Commit the transaction if all deletions are successful
        COMMIT;

    ELSE
        -- Rollback if ProductID does not exist
        ROLLBACK;
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Product ID not found';
    END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `DeleteStockAdjDetails` (IN `p_StockAdID` INT)   BEGIN
    -- Start transaction for data integrity
    START TRANSACTION;

    -- Check if StockAdID exists before deleting
    IF (SELECT COUNT(*) FROM stockadjustment WHERE stockadid = p_StockAdID) > 0 THEN
        
        -- Perform the delete operation
        DELETE FROM stockadjustment WHERE stockadid = p_StockAdID;
        
        -- Commit if successful
        COMMIT;

    ELSE
        -- Rollback transaction if StockAdID not found
        ROLLBACK;
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'StockAdID not found';
    END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `DeleteStockIn` (IN `p_StockInID` INT)   BEGIN
    -- Start transaction for safety
    START TRANSACTION;

    -- Check if StockInID exists before deleting
    IF (SELECT COUNT(*) FROM stockdetails WHERE stockid = p_StockInID) > 0 THEN
        
        -- Perform the delete operation
        DELETE FROM stockdetails WHERE stockid = p_StockInID;
        
        -- Commit transaction if successful
        COMMIT;
    
    ELSE
        -- Rollback transaction if StockInID is not found
        ROLLBACK;
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'StockInID not found';
    END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `DeleteSupplier` (IN `p_SupplierID` INT)   BEGIN
    -- Start transaction for safety
    START TRANSACTION;

    -- Check if SupplierID exists before deleting
    IF (SELECT COUNT(*) FROM supplier WHERE supplierid = p_SupplierID) > 0 THEN
        
        -- Delete stock-in details linked to supplier
        DELETE FROM stockdetails WHERE supplierid = p_SupplierID;
        
        -- Delete products linked to supplier
        DELETE FROM product WHERE supplierid = p_SupplierID;
        
        -- Delete the supplier
        DELETE FROM supplier WHERE supplierid = p_SupplierID;
        
        -- Commit transaction if everything is successful
        COMMIT;
    
    ELSE
        -- Rollback transaction if SupplierID is not found
        ROLLBACK;
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'SupplierID not found';
    END IF;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `auditlog`
--

CREATE TABLE `auditlog` (
  `auditid` int(11) NOT NULL,
  `productid` int(11) NOT NULL,
  `productname` varchar(255) NOT NULL,
  `unitprice` decimal(10,2) NOT NULL,
  `unitofquantity` varchar(255) NOT NULL,
  `createdbyid` int(11) NOT NULL,
  `createddate` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedbyid` int(11) DEFAULT NULL,
  `updateddate` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customer`
--

CREATE TABLE `customer` (
  `customerid` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `address` varchar(255) NOT NULL,
  `contactno` varchar(20) NOT NULL,
  `email` varchar(255) NOT NULL,
  `createdbyid` int(11) NOT NULL,
  `createddate` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedbyid` int(11) DEFAULT NULL,
  `updateddate` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customer`
--

INSERT INTO `customer` (`customerid`, `name`, `address`, `contactno`, `email`, `createdbyid`, `createddate`, `updatedbyid`, `updateddate`) VALUES
(1, 'Chenn Ryann M. Ombing', 'Capili Village', '09501299697', 'amimir@gmail.com', 1, '2025-03-10 05:07:42', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `employee`
--

CREATE TABLE `employee` (
  `employeeid` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `name` varchar(50) NOT NULL,
  `address` varchar(255) NOT NULL,
  `contactno` varchar(20) NOT NULL,
  `email` varchar(255) NOT NULL,
  `dateofbirth` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employee`
--

INSERT INTO `employee` (`employeeid`, `username`, `password`, `name`, `address`, `contactno`, `email`, `dateofbirth`) VALUES
(1, 'jdoe', 'P@ssw0rd!', 'John Doe', '123 Main St, City', '09123456789', 'johndoe@example.com', '1990-05-15');

-- --------------------------------------------------------

--
-- Table structure for table `orderdetails`
--

CREATE TABLE `orderdetails` (
  `orderdetailsid` int(11) NOT NULL,
  `orderid` int(11) NOT NULL,
  `productid` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `orderid` int(11) NOT NULL,
  `customerid` int(11) NOT NULL,
  `orderdate` date NOT NULL,
  `totalamount` decimal(10,2) NOT NULL,
  `processedbyid` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment`
--

CREATE TABLE `payment` (
  `paymentid` int(11) NOT NULL,
  `orderid` int(11) NOT NULL,
  `customerid` int(11) NOT NULL,
  `paymentmethodid` int(11) NOT NULL,
  `paymentdate` date NOT NULL,
  `paymentamount` decimal(10,2) NOT NULL,
  `discountamount` decimal(10,2) NOT NULL,
  `finalamount` decimal(10,2) NOT NULL,
  `processedbyid` int(11) NOT NULL,
  `processeddate` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `paymentmethod`
--

CREATE TABLE `paymentmethod` (
  `paymentmethodid` int(11) NOT NULL,
  `paymentmethodname` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `product`
--

CREATE TABLE `product` (
  `productid` int(11) NOT NULL,
  `productname` varchar(100) NOT NULL,
  `supplierid` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `stockquantity` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `stockadjustment`
--

CREATE TABLE `stockadjustment` (
  `stockadjid` int(11) NOT NULL,
  `productid` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `adjustedbyid` int(11) NOT NULL,
  `adjustmenttype` varchar(50) NOT NULL,
  `adjustmentdate` timestamp NOT NULL DEFAULT current_timestamp(),
  `reason` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `stockdetails`
--

CREATE TABLE `stockdetails` (
  `stockid` int(11) NOT NULL,
  `productid` int(11) NOT NULL,
  `supplierid` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `unitprice` decimal(10,2) NOT NULL,
  `stockindate` timestamp NOT NULL DEFAULT current_timestamp(),
  `createdbyid` int(11) NOT NULL,
  `createddate` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedbyid` int(11) DEFAULT NULL,
  `updateddate` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `supplier`
--

CREATE TABLE `supplier` (
  `supplierid` int(11) NOT NULL,
  `suppliername` varchar(50) NOT NULL,
  `contactno` varchar(20) NOT NULL,
  `address` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `createdbyid` int(11) NOT NULL,
  `createddate` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedbyid` int(11) DEFAULT NULL,
  `updateddate` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `supplier`
--

INSERT INTO `supplier` (`supplierid`, `suppliername`, `contactno`, `address`, `email`, `createdbyid`, `createddate`, `updatedbyid`, `updateddate`) VALUES
(1, 'GMCK', '0950129697', 'Farlands', 'zmyej10@gmail.com', 543556, '2025-03-06 06:48:16', NULL, NULL),
(2, 'ANIX', '09857811345', 'Dumoy', 'memoryeraser132@gmail.com', 1, '2025-03-08 17:12:05', NULL, NULL),
(3, 'BMCK', 'N/A', 'Cotabato', 'amimir@gmail.com', 1, '2025-03-09 00:53:53', NULL, NULL),
(4, 'SINEMAX', 'N/A', 'MA-A', 'maryannalvarado18@gmail.com', 1, '2025-03-09 04:00:21', NULL, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `auditlog`
--
ALTER TABLE `auditlog`
  ADD PRIMARY KEY (`auditid`),
  ADD KEY `productid` (`productid`);

--
-- Indexes for table `customer`
--
ALTER TABLE `customer`
  ADD PRIMARY KEY (`customerid`);

--
-- Indexes for table `employee`
--
ALTER TABLE `employee`
  ADD PRIMARY KEY (`employeeid`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `orderdetails`
--
ALTER TABLE `orderdetails`
  ADD PRIMARY KEY (`orderdetailsid`),
  ADD KEY `orderid` (`orderid`),
  ADD KEY `productid` (`productid`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`orderid`),
  ADD KEY `customerid` (`customerid`),
  ADD KEY `processedbyid` (`processedbyid`);

--
-- Indexes for table `payment`
--
ALTER TABLE `payment`
  ADD PRIMARY KEY (`paymentid`),
  ADD KEY `orderid` (`orderid`),
  ADD KEY `customerid` (`customerid`),
  ADD KEY `paymentmethodid` (`paymentmethodid`);

--
-- Indexes for table `paymentmethod`
--
ALTER TABLE `paymentmethod`
  ADD PRIMARY KEY (`paymentmethodid`);

--
-- Indexes for table `product`
--
ALTER TABLE `product`
  ADD PRIMARY KEY (`productid`),
  ADD KEY `supplierid` (`supplierid`);

--
-- Indexes for table `stockadjustment`
--
ALTER TABLE `stockadjustment`
  ADD PRIMARY KEY (`stockadjid`),
  ADD KEY `productid` (`productid`);

--
-- Indexes for table `stockdetails`
--
ALTER TABLE `stockdetails`
  ADD PRIMARY KEY (`stockid`),
  ADD KEY `productid` (`productid`),
  ADD KEY `supplierid` (`supplierid`);

--
-- Indexes for table `supplier`
--
ALTER TABLE `supplier`
  ADD PRIMARY KEY (`supplierid`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `auditlog`
--
ALTER TABLE `auditlog`
  MODIFY `auditid` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `customer`
--
ALTER TABLE `customer`
  MODIFY `customerid` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `employee`
--
ALTER TABLE `employee`
  MODIFY `employeeid` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `orderdetails`
--
ALTER TABLE `orderdetails`
  MODIFY `orderdetailsid` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `orderid` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payment`
--
ALTER TABLE `payment`
  MODIFY `paymentid` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `paymentmethod`
--
ALTER TABLE `paymentmethod`
  MODIFY `paymentmethodid` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `product`
--
ALTER TABLE `product`
  MODIFY `productid` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `stockadjustment`
--
ALTER TABLE `stockadjustment`
  MODIFY `stockadjid` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `stockdetails`
--
ALTER TABLE `stockdetails`
  MODIFY `stockid` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `supplier`
--
ALTER TABLE `supplier`
  MODIFY `supplierid` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `auditlog`
--
ALTER TABLE `auditlog`
  ADD CONSTRAINT `auditlog_ibfk_1` FOREIGN KEY (`productid`) REFERENCES `product` (`productid`) ON DELETE CASCADE;

--
-- Constraints for table `orderdetails`
--
ALTER TABLE `orderdetails`
  ADD CONSTRAINT `orderdetails_ibfk_1` FOREIGN KEY (`orderid`) REFERENCES `orders` (`orderid`) ON DELETE CASCADE,
  ADD CONSTRAINT `orderdetails_ibfk_2` FOREIGN KEY (`productid`) REFERENCES `product` (`productid`) ON DELETE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`customerid`) REFERENCES `customer` (`customerid`) ON DELETE CASCADE,
  ADD CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`processedbyid`) REFERENCES `employee` (`employeeid`) ON DELETE CASCADE;

--
-- Constraints for table `payment`
--
ALTER TABLE `payment`
  ADD CONSTRAINT `payment_ibfk_1` FOREIGN KEY (`orderid`) REFERENCES `orders` (`orderid`) ON DELETE CASCADE,
  ADD CONSTRAINT `payment_ibfk_2` FOREIGN KEY (`customerid`) REFERENCES `customer` (`customerid`) ON DELETE CASCADE,
  ADD CONSTRAINT `payment_ibfk_3` FOREIGN KEY (`paymentmethodid`) REFERENCES `paymentmethod` (`paymentmethodid`) ON DELETE CASCADE;

--
-- Constraints for table `product`
--
ALTER TABLE `product`
  ADD CONSTRAINT `product_ibfk_1` FOREIGN KEY (`supplierid`) REFERENCES `supplier` (`supplierid`) ON DELETE CASCADE;

--
-- Constraints for table `stockadjustment`
--
ALTER TABLE `stockadjustment`
  ADD CONSTRAINT `stockadjustment_ibfk_1` FOREIGN KEY (`productid`) REFERENCES `product` (`productid`) ON DELETE CASCADE;

--
-- Constraints for table `stockdetails`
--
ALTER TABLE `stockdetails`
  ADD CONSTRAINT `stockdetails_ibfk_1` FOREIGN KEY (`productid`) REFERENCES `product` (`productid`) ON DELETE CASCADE,
  ADD CONSTRAINT `stockdetails_ibfk_2` FOREIGN KEY (`supplierid`) REFERENCES `supplier` (`supplierid`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
