-- ============================================================================
-- VoltKart - ECE & EEE Student Electronics Store
-- Complete MySQL / MariaDB Schema & Realistic Seed Data
-- Ready for direct import in ProFreeHost phpMyAdmin (no CREATE DATABASE / USE)
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+05:30';
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `reviews`;
DROP TABLE IF EXISTS `returns`;
DROP TABLE IF EXISTS `order_status_history`;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `cart_items`;
DROP TABLE IF EXISTS `product_images`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;

-- ----------------------------------------------------------------------------
-- Users (Google Sign-In / Role-Based Access)
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `google_uid` VARCHAR(128) NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(160) NOT NULL,
  `avatar_url` VARCHAR(500) DEFAULT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `role` ENUM('customer','admin','delivery') NOT NULL DEFAULT 'customer',
  `default_address` TEXT DEFAULT NULL,
  `city` VARCHAR(80) DEFAULT NULL,
  `state` VARCHAR(80) DEFAULT NULL,
  `pincode` VARCHAR(12) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_google_uid` (`google_uid`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Categories (8 Core ECE / EEE Categories)
-- ----------------------------------------------------------------------------
CREATE TABLE `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(80) NOT NULL,
  `slug` VARCHAR(90) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `icon_name` VARCHAR(40) NOT NULL DEFAULT 'cpu',
  `sort_order` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Products
-- ----------------------------------------------------------------------------
CREATE TABLE `products` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NOT NULL,
  `sku` VARCHAR(40) NOT NULL,
  `name` VARCHAR(160) NOT NULL,
  `slug` VARCHAR(160) NOT NULL,
  `brand` VARCHAR(60) NOT NULL DEFAULT 'VoltKart Lab',
  `short_desc` VARCHAR(260) NOT NULL,
  `description` TEXT NOT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `mrp` DECIMAL(10,2) NOT NULL,
  `stock` INT NOT NULL DEFAULT 0,
  `badge` VARCHAR(40) DEFAULT NULL,
  `rating_avg` DECIMAL(3,2) NOT NULL DEFAULT 4.50,
  `rating_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `specs_json` LONGTEXT DEFAULT NULL,
  `pinout_json` LONGTEXT DEFAULT NULL,
  `dimensions_mm` VARCHAR(80) DEFAULT '68.6 × 53.4 × 15 mm',
  `pcb_color` VARCHAR(20) DEFAULT '#0d4a6b',
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_products_sku` (`sku`),
  UNIQUE KEY `uq_products_slug` (`slug`),
  KEY `idx_products_cat` (`category_id`),
  KEY `idx_products_featured` (`is_featured`, `is_active`),
  CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Product Multi-Angle Images (Top, Bottom, Side, Pinout, In-Context)
-- ----------------------------------------------------------------------------
CREATE TABLE `product_images` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` INT UNSIGNED NOT NULL,
  `angle_type` ENUM('top','bottom','side','pinout','context') NOT NULL DEFAULT 'top',
  `label` VARCHAR(60) NOT NULL,
  `image_url` VARCHAR(500) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_prod_images_pid` (`product_id`, `sort_order`),
  CONSTRAINT `fk_prod_images_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Shopping Cart Items
-- ----------------------------------------------------------------------------
CREATE TABLE `cart_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cart_user_product` (`user_id`, `product_id`),
  CONSTRAINT `fk_cart_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cart_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Orders (with In-App 4-Digit Delivery OTP)
-- ----------------------------------------------------------------------------
CREATE TABLE `orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_number` VARCHAR(32) NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `delivery_partner_id` INT UNSIGNED DEFAULT NULL,
  `status` ENUM('Order Placed','Confirmed','Packed','Out for Delivery','Delivered','Cancelled') NOT NULL DEFAULT 'Order Placed',
  `payment_method` ENUM('UPI','Card','COD') NOT NULL DEFAULT 'UPI',
  `payment_status` ENUM('Paid','Pending','Failed') NOT NULL DEFAULT 'Paid',
  `payment_ref` VARCHAR(80) DEFAULT NULL,
  `coupon_code` VARCHAR(32) DEFAULT NULL,
  `subtotal` DECIMAL(10,2) NOT NULL,
  `discount_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `shipping_fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `gst_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total_amount` DECIMAL(10,2) NOT NULL,
  `shipping_name` VARCHAR(120) NOT NULL,
  `shipping_phone` VARCHAR(20) NOT NULL,
  `shipping_address` TEXT NOT NULL,
  `shipping_city` VARCHAR(80) NOT NULL,
  `shipping_state` VARCHAR(80) NOT NULL,
  `shipping_pincode` VARCHAR(12) NOT NULL,
  `delivery_otp` CHAR(4) DEFAULT NULL,
  `otp_generated_at` DATETIME DEFAULT NULL,
  `otp_verified_at` DATETIME DEFAULT NULL,
  `otp_attempts` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `notes` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_orders_number` (`order_number`),
  KEY `idx_orders_user` (`user_id`),
  KEY `idx_orders_partner` (`delivery_partner_id`),
  KEY `idx_orders_status` (`status`),
  CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_orders_partner` FOREIGN KEY (`delivery_partner_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Order Line Items
-- ----------------------------------------------------------------------------
CREATE TABLE `order_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `product_name` VARCHAR(160) NOT NULL,
  `product_sku` VARCHAR(40) NOT NULL,
  `product_image` VARCHAR(500) NOT NULL,
  `unit_price` DECIMAL(10,2) NOT NULL,
  `quantity` INT UNSIGNED NOT NULL,
  `line_total` DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_order_items_oid` (`order_id`),
  CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_order_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Order Status Timeline History
-- ----------------------------------------------------------------------------
CREATE TABLE `order_status_history` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `status` VARCHAR(40) NOT NULL,
  `note` VARCHAR(255) DEFAULT NULL,
  `updated_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_osh_order` (`order_id`),
  CONSTRAINT `fk_osh_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Return / Replacement Portal Requests
-- ----------------------------------------------------------------------------
CREATE TABLE `returns` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `return_number` VARCHAR(32) NOT NULL,
  `order_id` INT UNSIGNED NOT NULL,
  `order_item_id` INT UNSIGNED DEFAULT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `request_type` ENUM('Replacement','Return') NOT NULL DEFAULT 'Replacement',
  `reason` VARCHAR(120) NOT NULL,
  `details` TEXT NOT NULL,
  `status` ENUM('Requested','Approved','Rejected','Picked Up','Completed') NOT NULL DEFAULT 'Requested',
  `admin_note` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_returns_number` (`return_number`),
  KEY `idx_returns_order` (`order_id`),
  KEY `idx_returns_user` (`user_id`),
  CONSTRAINT `fk_returns_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_returns_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Student Product Reviews
-- ----------------------------------------------------------------------------
CREATE TABLE `reviews` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `rating` TINYINT UNSIGNED NOT NULL,
  `title` VARCHAR(120) NOT NULL,
  `comment` TEXT NOT NULL,
  `is_verified` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_reviews_product` (`product_id`),
  CONSTRAINT `fk_reviews_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reviews_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SEED DATA
-- ============================================================================

INSERT INTO `users` (`id`, `google_uid`, `name`, `email`, `avatar_url`, `phone`, `role`, `default_address`, `city`, `state`, `pincode`) VALUES
(1, 'demo_admin_uid_001', 'VoltKart Admin', 'admin@voltkart.edu', NULL, '9840011223', 'admin', 'Innovation Lab Block A, Anna University Campus', 'Chennai', 'Tamil Nadu', '600025'),
(2, 'demo_delivery_uid_001', 'Karthik Sundaram', 'karthik.delivery@voltkart.edu', NULL, '9840123456', 'delivery', 'Logistics Hub Gate 3, Guindy Industrial Estate', 'Chennai', 'Tamil Nadu', '600032'),
(3, 'demo_delivery_uid_002', 'Arjun Nair', 'arjun.delivery@voltkart.edu', NULL, '9840654321', 'delivery', 'Campus Express Desk, Taramani Link Rd', 'Chennai', 'Tamil Nadu', '600113'),
(4, 'demo_student_uid_001', 'Priya Krishnan', 'priya.ece@voltkart.edu', NULL, '9944012345', 'customer', 'Hostel Block C, Room 214, ECE Wing, Guindy', 'Chennai', 'Tamil Nadu', '600025');

INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `icon_name`, `sort_order`) VALUES
(1, 'Microcontrollers', 'microcontrollers', 'Arduino, ESP32, STM32 & Raspberry Pi dev boards', 'cpu', 1),
(2, 'Sensors', 'sensors', 'Ultrasonic, IR, temperature, humidity & gas modules', 'activity', 2),
(3, 'Motors & Drivers', 'motors-drivers', 'L298N H-bridge drivers, BO geared motors & servos', 'cog', 3),
(4, 'Breadboards', 'breadboards', 'Solderless prototyping boards & power rails', 'grid', 4),
(5, 'Jumper Wires', 'jumper-wires', 'M-M, M-F & F-F Dupont ribbon cables & hookups', 'cable', 5),
(6, 'Multimeters', 'multimeters', 'Auto-ranging DMMs, test probes & bench tools', 'gauge', 6),
(7, 'Soldering Kits', 'soldering-kits', 'Temperature-controlled irons, solder wire & pumps', 'flame', 7),
(8, 'Passive Components', 'passive-components', 'Resistors, ceramic & electrolytic caps, LEDs & diodes', 'layers', 8);

INSERT INTO `products` (`id`, `category_id`, `sku`, `name`, `slug`, `brand`, `short_desc`, `description`, `price`, `mrp`, `stock`, `badge`, `rating_avg`, `rating_count`, `specs_json`, `pinout_json`, `dimensions_mm`, `pcb_color`, `is_featured`, `is_active`) VALUES
(1, 1, 'VK-MCU-001', 'Arduino Uno R3 DIP (ATmega328P) Development Board', 'arduino-uno-r3-dip', 'Arduino Compatible', 'Classic 5V ATmega328P board with removable DIP IC, USB cable, and 14 digital I/O pins for ECE/EEE labs.', 'The benchmark microcontroller board for engineering students and lab coursework. Equipped with the socketed ATmega328P microcontroller, CH340G/ATmega16U2 USB bridge, 14 digital I/O pins (6 PWM), and 6 analog inputs. Ideal for mini-projects, embedded C labs, PID control demos, and IoT prototypes.', 499.00, 699.00, 48, 'Best Seller', 4.80, 142,
'{"Microcontroller":"ATmega328P (DIP-28 Socket)","Operating Voltage":"5V DC","Input Voltage (VIN)":"7V – 12V DC","Digital I/O Pins":"14 (6 PWM outputs)","Analog Input Pins":"6 (10-bit ADC)","Flash Memory":"32 KB (0.5 KB bootloader)","SRAM / EEPROM":"2 KB / 1 KB","Clock Speed":"16 MHz","Interface":"USB Type-B, UART, SPI, I2C","Compatibility":"Arduino IDE, PlatformIO, Tinkercad"}',
'[{"pin":"VIN","type":"POWER","desc":"External 7-12V DC input"},{"pin":"5V","type":"POWER","desc":"Regulated 5V output"},{"pin":"3.3V","type":"POWER","desc":"Regulated 3.3V (50mA)"},{"pin":"GND","type":"GND","desc":"Common ground reference"},{"pin":"A0–A5","type":"ANALOG","desc":"10-bit ADC inputs / I2C (A4/A5)"},{"pin":"D0/D1","type":"COMM","desc":"Hardware UART RX / TX"},{"pin":"D3,5,6,9,10,11","type":"PWM","desc":"8-bit PWM timer channels"},{"pin":"D10–D13","type":"COMM","desc":"SPI SS, MOSI, MISO, SCK"}]',
'68.6 × 53.4 × 15 mm', '#0d567a', 1, 1);

INSERT INTO `products` (`id`, `category_id`, `sku`, `name`, `slug`, `brand`, `short_desc`, `description`, `price`, `mrp`, `stock`, `badge`, `rating_avg`, `rating_count`, `specs_json`, `pinout_json`, `dimensions_mm`, `pcb_color`, `is_featured`, `is_active`) VALUES
(2, 1, 'VK-MCU-002', 'ESP32 DevKit V1 (30-Pin) Wi-Fi + Bluetooth Dual Core', 'esp32-devkit-v1-30pin', 'Espressif', '240 MHz dual-core Xtensa LX6 SoC with 2.4GHz Wi-Fi, BLE 4.2, 12-bit ADC, and capacitive touch pins.', 'Built for final-year IoT projects, smart energy meters, and wireless telemetry. The ESP-WROOM-32 module delivers blazing dual-core processing with ultra-low deep sleep current, onboard PCB antenna, CP2102 USB-UART chip, and native support for Arduino IDE, MicroPython, and ESP-IDF.', 429.00, 649.00, 62, 'IoT Favorite', 4.90, 198,
'{"SoC":"ESP-WROOM-32 (Xtensa LX6 Dual-Core)","Operating Voltage":"3.3V Logic (5V via USB)","Clock Frequency":"Up to 240 MHz","Connectivity":"802.11 b/g/n Wi-Fi + BLE 4.2","Flash / SRAM":"4 MB Flash / 520 KB SRAM","ADC Channels":"18 × 12-bit SAR ADC","DAC / Touch":"2 × 8-bit DAC / 10 Touch pins","Interfaces":"3× UART, 4× SPI, 2× I2C, I2S, CAN","Deep Sleep Current":"~10 µA","Compatibility":"Arduino IDE, MicroPython, ESP-IDF"}',
'[{"pin":"3V3","type":"POWER","desc":"3.3V regulated supply rail"},{"pin":"VIN","type":"POWER","desc":"5V USB / external input"},{"pin":"GND","type":"GND","desc":"Ground reference"},{"pin":"GPIO21/22","type":"COMM","desc":"Default I2C SDA / SCL"},{"pin":"GPIO16/17","type":"COMM","desc":"Hardware UART2 RX / TX"},{"pin":"GPIO32–35","type":"ANALOG","desc":"ADC1 channels (Wi-Fi safe)"},{"pin":"GPIO25/26","type":"ANALOG","desc":"True 8-bit DAC outputs"},{"pin":"EN / BOOT","type":"CTRL","desc":"Reset & flash boot strap"}]',
'51.4 × 28.3 × 13 mm', '#1a2433', 1, 1);

INSERT INTO `products` (`id`, `category_id`, `sku`, `name`, `slug`, `brand`, `short_desc`, `description`, `price`, `mrp`, `stock`, `badge`, `rating_avg`, `rating_count`, `specs_json`, `pinout_json`, `dimensions_mm`, `pcb_color`, `is_featured`, `is_active`) VALUES
(3, 1, 'VK-MCU-003', 'STM32F103C8T6 Blue Pill ARM Cortex-M3 Board', 'stm32-blue-pill-cortex-m3', 'STMicroelectronics', '72 MHz 32-bit ARM Cortex-M3 board with hardware timers, DMA, CAN bus, and SWD debug header.', 'Step up from 8-bit MCUs to industrial 32-bit embedded design. The Blue Pill brings 72 MHz deterministic execution, 12-bit dual ADCs, 7 DMA channels, hardware CAN controller, and STM32CubeIDE / Arduino STM32 support—perfect for motor control, DSP labs, and robotics.', 289.00, 449.00, 34, '32-Bit Power', 4.70, 74,
'{"Core":"ARM Cortex-M3 (32-bit RISC)","Clock Speed":"72 MHz (8 MHz external crystal)","Operating Voltage":"3.3V Logic (5V-tolerant I/O)","Flash / SRAM":"64 KB Flash / 20 KB SRAM","ADC":"2 × 12-bit (10 external channels)","Interfaces":"2× I2C, 2× SPI, 3× USART, USB, CAN","Debug Port":"4-pin SWD (ST-Link V2)","Timers":"4 × 16-bit (motor PWM capable)","Compatibility":"STM32CubeIDE, Keil, Arduino IDE"}',
'[{"pin":"3.3V","type":"POWER","desc":"3.3V regulated rail"},{"pin":"5V","type":"POWER","desc":"5V USB bus input"},{"pin":"GND","type":"GND","desc":"Ground reference"},{"pin":"PA0–PA7","type":"ANALOG","desc":"12-bit ADC inputs / Timer"},{"pin":"PB6/PB7","type":"COMM","desc":"I2C1 SCL / SDA"},{"pin":"PA9/PA10","type":"COMM","desc":"USART1 TX / RX"},{"pin":"PA11/PA12","type":"COMM","desc":"USB D- / D+ / CAN"},{"pin":"SWDIO/CLK","type":"CTRL","desc":"ST-Link V2 debug header"}]',
'52.8 × 22.8 × 12 mm', '#0d5082', 0, 1);

INSERT INTO `products` (`id`, `category_id`, `sku`, `name`, `slug`, `brand`, `short_desc`, `description`, `price`, `mrp`, `stock`, `badge`, `rating_avg`, `rating_count`, `specs_json`, `pinout_json`, `dimensions_mm`, `pcb_color`, `is_featured`, `is_active`) VALUES
(4, 1, 'VK-MCU-004', 'Raspberry Pi Pico W (RP2040 + CYW43439 Wi-Fi)', 'raspberry-pi-pico-w', 'Raspberry Pi', 'Dual-core ARM Cortex-M0+ microcontroller with Infineon 2.4GHz Wi-Fi and programmable I/O (PIO).', 'Powered by the custom RP2040 silicon with 8 programmable I/O (PIO) state machines for deterministic bit-banging and VGA/LED driving. Comes with soldered male headers ready for breadboard prototyping in MicroPython or C/C++.', 579.00, 749.00, 27, 'New Gen', 4.85, 89,
'{"Processor":"RP2040 Dual ARM Cortex-M0+","Clock Speed":"Up to 133 MHz","Wireless":"2.4 GHz 802.11n Wi-Fi + BLE 5.2","SRAM / Flash":"264 KB SRAM / 2 MB QSPI Flash","GPIO Pins":"26 multi-function (3 × 12-bit ADC)","PIO Blocks":"8 programmable state machines","Operating Voltage":"3.3V Logic (VSYS 1.8–5.5V)","Interface":"Micro-USB, 2× UART, 2× SPI, 2× I2C","Compatibility":"MicroPython, CircuitPython, C SDK"}',
'[{"pin":"VBUS/VSYS","type":"POWER","desc":"5V USB / 1.8-5.5V system input"},{"pin":"3V3(OUT)","type":"POWER","desc":"3.3V buck-boost output"},{"pin":"GND","type":"GND","desc":"Ground (8 pins)"},{"pin":"GP26–28","type":"ANALOG","desc":"12-bit ADC0–ADC2"},{"pin":"GP0/GP1","type":"COMM","desc":"UART0 TX / RX"},{"pin":"GP4/GP5","type":"COMM","desc":"I2C0 SDA / SCL"},{"pin":"GP16–19","type":"COMM","desc":"SPI0 RX/CS/SCK/TX"},{"pin":"RUN","type":"CTRL","desc":"Active-low reset pin"}]',
'51.0 × 21.0 × 11.5 mm', '#195f3c', 1, 1);

INSERT INTO `products` (`id`, `category_id`, `sku`, `name`, `slug`, `brand`, `short_desc`, `description`, `price`, `mrp`, `stock`, `badge`, `rating_avg`, `rating_count`, `specs_json`, `pinout_json`, `dimensions_mm`, `pcb_color`, `is_featured`, `is_active`) VALUES
(5, 1, 'VK-MCU-005', 'Raspberry Pi 4 Model B (4GB RAM) Single Board Computer', 'raspberry-pi-4-model-b-4gb', 'Raspberry Pi', 'Quad-core Cortex-A72 64-bit Linux SBC with dual 4K micro-HDMI, Gigabit Ethernet, USB 3.0 & 40-pin GPIO.', 'Flagship edge-AI and computer vision platform for capstone projects. Runs OpenCV, TensorFlow Lite, ROS 2, and local MQTT servers smoothly with 4GB LPDDR4 RAM, dual-band Wi-Fi, Bluetooth 5.0, and full 40-pin GPIO compatibility.', 5499.00, 6299.00, 6, 'Low Stock', 4.92, 64,
'{"CPU":"Broadcom BCM2711 Quad-Core A72 @ 1.8 GHz","RAM":"4 GB LPDDR4-3200","Display":"2 × micro-HDMI (4K60)","Networking":"Gigabit Ethernet, Dual-band Wi-Fi, BT 5.0","USB Ports":"2 × USB 3.0, 2 × USB 2.0","GPIO Header":"40-pin 3.3V standard HAT header","Storage":"microSD slot (UHS-I)","Power Input":"5V / 3A via USB Type-C","Compatibility":"Raspberry Pi OS, Ubuntu, OpenCV, ROS"}',
'[{"pin":"5V (2,4)","type":"POWER","desc":"5V DC power rail"},{"pin":"3V3 (1,17)","type":"POWER","desc":"3.3V regulated supply"},{"pin":"GND","type":"GND","desc":"8 ground header pins"},{"pin":"GPIO2/3","type":"COMM","desc":"I2C1 SDA / SCL"},{"pin":"GPIO14/15","type":"COMM","desc":"UART TXD / RXD"},{"pin":"GPIO10/9/11","type":"COMM","desc":"SPI0 MOSI/MISO/SCLK"},{"pin":"GPIO12/13/18","type":"PWM","desc":"Hardware PWM outputs"},{"pin":"CSI/DSI","type":"CTRL","desc":"Camera & Display ribbons"}]',
'85.0 × 56.0 × 17 mm', '#1b663e', 1, 1);

INSERT INTO `products` (`id`, `category_id`, `sku`, `name`, `slug`, `brand`, `short_desc`, `description`, `price`, `mrp`, `stock`, `badge`, `rating_avg`, `rating_count`, `specs_json`, `pinout_json`, `dimensions_mm`, `pcb_color`, `is_featured`, `is_active`) VALUES
(6, 2, 'VK-SNS-001', 'HC-SR04 Ultrasonic Distance Sensor Module (2–400cm)', 'hc-sr04-ultrasonic-sensor', 'VoltKart Lab', '40 kHz sonar ranging sensor with 3mm accuracy, 15° beam angle, ideal for obstacle-avoiding robots.', 'Reliable non-contact distance measurement from 2 cm to 400 cm using twin 40 kHz ultrasonic transducers. Simply send a 10 µs pulse to TRIG and read the flight duration on ECHO. Standard staple in robotics, water-level monitoring, and smart parking projects.', 79.00, 149.00, 120, 'Lab Essential', 4.75, 231,
'{"Operating Voltage":"5V DC","Operating Current":"15 mA","Measuring Range":"2 cm – 400 cm","Accuracy":"±3 mm","Measuring Angle":"15° effective cone","Ultrasonic Frequency":"40 kHz","Trigger Pulse":"10 µs TTL high","Interface":"4-pin (VCC, TRIG, ECHO, GND)","Compatibility":"Arduino, ESP32 (divider), STM32, RPi"}',
'[{"pin":"VCC","type":"POWER","desc":"5V DC power supply"},{"pin":"TRIG","type":"CTRL","desc":"10µs HIGH input trigger"},{"pin":"ECHO","type":"COMM","desc":"5V pulse width output"},{"pin":"GND","type":"GND","desc":"Ground reference"}]',
'45.0 × 20.0 × 15 mm', '#0d567a', 1, 1);

INSERT INTO `products` (`id`, `category_id`, `sku`, `name`, `slug`, `brand`, `short_desc`, `description`, `price`, `mrp`, `stock`, `badge`, `rating_avg`, `rating_count`, `specs_json`, `pinout_json`, `dimensions_mm`, `pcb_color`, `is_featured`, `is_active`) VALUES
(7, 2, 'VK-SNS-002', 'MQ-2 Gas & Smoke + DHT22 Precision Sensor Combo', 'mq2-gas-dht22-combo', 'VoltKart Lab', 'Dual environmental sensing bundle: detects LPG/smoke/methane plus ±0.5°C digital temperature & humidity.', 'Perfect pairing for smart safety, fire alarm, and indoor air-quality monitoring projects. MQ-2 provides both calibrated analog voltage and adjustable LM393 digital threshold output, while DHT22 delivers high-accuracy single-wire temperature and humidity readings.', 299.00, 479.00, 41, 'Combo Deal', 4.82, 95,
'{"MQ-2 Target Gases":"LPG, Propane, Methane, Smoke, H2","MQ-2 Supply / Output":"5V DC / Analog + Digital (LM393)","DHT22 Temp Range":"-40°C to +80°C (±0.5°C)","DHT22 Humidity Range":"0–100% RH (±2% RH)","DHT22 Supply":"3.3V – 5.5V DC","DHT22 Interface":"Single-wire digital bus","Preheat Time":"~20 seconds (MQ-2 heater)","Compatibility":"Arduino, ESP32, Raspberry Pi, STM32"}',
'[{"pin":"VCC","type":"POWER","desc":"5V (MQ-2) / 3.3-5V (DHT22)"},{"pin":"GND","type":"GND","desc":"Common ground"},{"pin":"AO (MQ-2)","type":"ANALOG","desc":"Continuous gas PPM voltage"},{"pin":"DO (MQ-2)","type":"CTRL","desc":"Comparator alarm output"},{"pin":"DATA (DHT22)","type":"COMM","desc":"Single-wire serial signal"}]',
'32.0 × 20.0 × 22 mm', '#0f4c6e', 1, 1);

INSERT INTO `products` (`id`, `category_id`, `sku`, `name`, `slug`, `brand`, `short_desc`, `description`, `price`, `mrp`, `stock`, `badge`, `rating_avg`, `rating_count`, `specs_json`, `pinout_json`, `dimensions_mm`, `pcb_color`, `is_featured`, `is_active`) VALUES
(8, 2, 'VK-SNS-003', 'IR Obstacle Avoidance Sensor Module (LM393 Comparator)', 'ir-obstacle-avoidance-sensor', 'VoltKart Lab', 'Adjustable 2–30 cm infrared proximity detector with active-LOW digital output & status LED.', 'Built around an LM393 voltage comparator with paired 940 nm IR emitter and photodiode. Turn the onboard potentiometer to tune detection range for line-following robots, automatic hand sanitizers, and object counters.', 49.00, 99.00, 180, 'Under ₹99', 4.60, 164,
'{"Operating Voltage":"3.3V – 5V DC","Detection Range":"2 cm – 30 cm (adjustable)","Detection Angle":"35°","Comparator IC":"LM393 dual op-amp","Output Logic":"Active LOW digital (OUT)","Indicators":"Power LED + Obstacle LED","Mounting":"3 mm M3 screw hole","Compatibility":"Arduino, ESP32, 8051, PIC, RPi"}',
'[{"pin":"VCC","type":"POWER","desc":"3.3V – 5V DC input"},{"pin":"GND","type":"GND","desc":"Ground reference"},{"pin":"OUT","type":"COMM","desc":"LOW when obstacle detected"}]',
'32.0 × 14.0 × 7 mm', '#104e73', 0, 1);

INSERT INTO `products` (`id`, `category_id`, `sku`, `name`, `slug`, `brand`, `short_desc`, `description`, `price`, `mrp`, `stock`, `badge`, `rating_avg`, `rating_count`, `specs_json`, `pinout_json`, `dimensions_mm`, `pcb_color`, `is_featured`, `is_active`) VALUES
(9, 3, 'VK-MOT-001', 'L298N Dual H-Bridge Motor Driver Module (2A/Channel)', 'l298n-dual-h-bridge-driver', 'STMicroelectronics', 'Drive two DC motors or one bipolar stepper motor up to 35V / 2A with onboard 5V regulator & heatsink.', 'Essential robotics power stage with heavy-duty black aluminum heatsink, flyback protection diodes, screw terminal blocks, and jumper-selectable onboard 5V logic regulator. Supports independent speed (PWM on ENA/ENB) and direction control (IN1–IN4).', 159.00, 249.00, 75, 'Top Rated', 4.78, 152,
'{"Driver IC":"L298N Dual Full-Bridge","Motor Supply (VS)":"5V – 35V DC","Peak Current":"2A per channel (3A peak)","Logic Voltage (VSS)":"5V (onboard 78M05 reg.)","Logic Input":"TTL High 2.3V–5V","Max Power":"25 W (with heatsink)","Terminals":"5.08 mm blue screw blocks","Control":"Direction (IN1–IN4) + PWM (ENA/ENB)","Compatibility":"Arduino, ESP32, STM32, RPi"}',
'[{"pin":"12V / VS","type":"POWER","desc":"External motor battery input"},{"pin":"5V","type":"POWER","desc":"Regulated 5V output/input"},{"pin":"GND","type":"GND","desc":"Common motor & MCU ground"},{"pin":"OUT1–OUT4","type":"POWER","desc":"DC Motor A & B terminals"},{"pin":"ENA / ENB","type":"PWM","desc":"Speed control PWM jumpers"},{"pin":"IN1–IN4","type":"CTRL","desc":"H-bridge direction inputs"}]',
'43.0 × 43.0 × 27 mm', '#8a2323', 1, 1);

INSERT INTO `products` (`id`, `category_id`, `sku`, `name`, `slug`, `brand`, `short_desc`, `description`, `price`, `mrp`, `stock`, `badge`, `rating_avg`, `rating_count`, `specs_json`, `pinout_json`, `dimensions_mm`, `pcb_color`, `is_featured`, `is_active`) VALUES
(10, 3, 'VK-MOT-002', 'BO Geared DC Motor + Wheel + SG90 Micro Servo Kit', 'bo-motor-wheel-sg90-kit', 'VoltKart Robotics', 'Complete chassis actuator bundle: 200 RPM dual-shaft BO motor, 65mm rubber wheel & 180° SG90 servo.', 'Kickstart your line-follower, Bluetooth rover, or ultrasonic radar turret. Includes a high-torque 3–6V 200 RPM plastic geared BO motor, high-grip 65mm wheel, and 9g SG90 micro servo with horns and mounting screws.', 219.00, 349.00, 52, 'Project Kit', 4.65, 88,
'{"BO Motor Voltage":"3V – 6V DC","BO Speed / Torque":"200 RPM @ 6V / 0.8 kg-cm","Wheel Diameter":"65 mm × 26 mm rubber grip","SG90 Operating Voltage":"4.8V – 6V DC","SG90 Rotation":"180° (50 Hz PWM 1–2 ms)","SG90 Stall Torque":"1.8 kg-cm @ 4.8V","Servo Weight":"9 grams","Compatibility":"L298N, L293D, Arduino Servo.h"}',
'[{"pin":"M+ / M-","type":"POWER","desc":"BO motor reversible DC leads"},{"pin":"RED (Servo)","type":"POWER","desc":"5V DC servo supply"},{"pin":"BROWN","type":"GND","desc":"Servo ground reference"},{"pin":"ORANGE","type":"PWM","desc":"50Hz PWM angle signal"}]',
'70.0 × 37.0 × 22 mm', '#a67b08', 0, 1);

INSERT INTO `products` (`id`, `category_id`, `sku`, `name`, `slug`, `brand`, `short_desc`, `description`, `price`, `mrp`, `stock`, `badge`, `rating_avg`, `rating_count`, `specs_json`, `pinout_json`, `dimensions_mm`, `pcb_color`, `is_featured`, `is_active`) VALUES
(11, 4, 'VK-BRD-001', '830-Point Solderless Breadboard + Jumper Combo', '830-point-breadboard-combo', 'VoltKart Lab', 'MB-102 full-size ABS breadboard with color-coded power rails, adhesive backing & 20 Dupont leads.', 'High-spring-tension phosphor bronze tie clips rated for thousands of insertions without loosening. Dual snap-fit power buses let you separate 5V and 3.3V rails neatly during analog/digital lab experiments.', 169.00, 269.00, 94, 'Student Pick', 4.81, 207,
'{"Tie Points":"830 (630 terminal + 200 power)","Grid Pitch":"2.54 mm (0.1 in standard)","Wire Gauge":"20–29 AWG solid core","Contact Material":"Nickel-plated phosphor bronze","Body Material":"White ABS plastic","Backing":"Self-adhesive EVA foam tape","Current Rating":"Max 1A / 36V DC","Interlocking":"Dovetail tabs for expansion"}',
'[{"pin":"RED (+)","type":"POWER","desc":"Positive supply bus rail"},{"pin":"BLUE (-)","type":"GND","desc":"Ground return bus rail"},{"pin":"A–E / F–J","type":"CTRL","desc":"5-hole vertical connected strips"},{"pin":"DIP Trench","type":"CTRL","desc":"7.62 mm IC isolation gap"}]',
'165.0 × 55.0 × 9.5 mm', '#cbd5e1', 1, 1);

INSERT INTO `products` (`id`, `category_id`, `sku`, `name`, `slug`, `brand`, `short_desc`, `description`, `price`, `mrp`, `stock`, `badge`, `rating_avg`, `rating_count`, `specs_json`, `pinout_json`, `dimensions_mm`, `pcb_color`, `is_featured`, `is_active`) VALUES
(12, 5, 'VK-JMP-001', '120-Piece Dupont Jumper Wire Kit (M-M, M-F, F-F)', 'dupont-jumper-wire-120pc', 'VoltKart Lab', 'Three 40-pin 20cm multicolor ribbon cables covering every breadboard-to-module connection need.', 'Never run out of the right connector during viva prep. Includes 40× Male-to-Male, 40× Male-to-Female, and 40× Female-to-Female 20 cm flexible copper-clad ribbons with 2.54 mm crimp housings that peel apart cleanly into any pin width.', 149.00, 229.00, 145, 'Value Pack', 4.84, 173,
'{"Total Pieces":"120 wires (3 × 40-pin ribbons)","Types Included":"40 M-M, 40 M-F, 40 F-F","Length":"20 cm (8 inches)","Connector Pitch":"2.54 mm (0.1 in Dupont)","Wire Gauge":"26 AWG stranded","Insulation":"Flexible PVC rainbow jacket","Rated Voltage":"Up to 30V / 1A","Compatibility":"Arduino, ESP32, RPi, Breadboards"}',
'[{"pin":"M–M","type":"CTRL","desc":"Breadboard to breadboard links"},{"pin":"M–F","type":"COMM","desc":"MCU board to male sensor pins"},{"pin":"F–F","type":"COMM","desc":"RPi GPIO to module headers"}]',
'200.0 × 52.0 × 6 mm', '#0284c7', 0, 1);

INSERT INTO `products` (`id`, `category_id`, `sku`, `name`, `slug`, `brand`, `short_desc`, `description`, `price`, `mrp`, `stock`, `badge`, `rating_avg`, `rating_count`, `specs_json`, `pinout_json`, `dimensions_mm`, `pcb_color`, `is_featured`, `is_active`) VALUES
(13, 6, 'VK-DMM-001', 'ProVolt DT-9205A True-RMS Digital Multimeter', 'provolt-digital-multimeter', 'ProVolt Instruments', 'Backlit LCD DMM measuring AC/DC voltage & current, resistance, capacitance, continuity buzzer & hFE.', 'Rugged rubber-holstered bench & field multimeter crafted for EEE power labs and PCB debugging. Crisp 3.5-digit backlit LCD, data hold, auto power-off, fused 10A/200mA current inputs, and flexible silicone-tipped red/black test probes.', 649.00, 999.00, 31, 'Pro Choice', 4.88, 118,
'{"DC Voltage":"200 mV – 1000 V (±0.5%)","AC Voltage":"200 mV – 750 V (±0.8%)","DC / AC Current":"20 µA – 10 A (fused)","Resistance":"200 Ω – 200 MΩ","Capacitance":"2 nF – 200 µF","Extras":"Diode test, Continuity Buzzer, hFE","Display":"Backlit 3.5-digit LCD (1999 counts)","Safety Rating":"CAT II 600V / Overload fuse","Power":"9V PP3 Battery (included)"}',
'[{"pin":"VΩmA","type":"ANALOG","desc":"Red probe: V, Ω, Cap, mA"},{"pin":"COM","type":"GND","desc":"Black probe common ground"},{"pin":"10A MAX","type":"POWER","desc":"High current fused jack"}]',
'186.0 × 86.0 × 41 mm', '#d97706', 1, 1);

INSERT INTO `products` (`id`, `category_id`, `sku`, `name`, `slug`, `brand`, `short_desc`, `description`, `price`, `mrp`, `stock`, `badge`, `rating_avg`, `rating_count`, `specs_json`, `pinout_json`, `dimensions_mm`, `pcb_color`, `is_featured`, `is_active`) VALUES
(14, 7, 'VK-SLD-001', '60W Digital Temperature-Controlled Soldering Iron Kit', '60w-digital-soldering-iron-kit', 'ProVolt Tools', 'Ceramic heater 180–480°C LCD iron with brass-wool stand, solder spool, desoldering pump & 3 tips.', 'Heats up in under 30 seconds with accurate PID temperature calibration visible on the crisp integrated LCD. Bundle ships with a heavy metal cradle, brass tip cleaner, rosin-core 63/37 solder spool, aluminum desoldering sucker, and 3 interchangeable precision tips.', 899.00, 1399.00, 19, 'Complete Kit', 4.91, 106,
'{"Power Rating":"60 W (220–240V AC)","Temperature Range":"180°C – 480°C (adjustable)","Heating Element":"Inner ceramic PID core","Heat-up Time":"~25 seconds to 350°C","Display":"Integrated crisp white LCD","Included Accessories":"Stand, Brass Cleaner, Solder, Pump","Spare Tips":"3 × 900M-T tips (chisel/bevel/fine)","Grip":"Heat-insulated ergonomic silicone"}',
'[{"pin":"TIP","type":"POWER","desc":"Replaceable 900M-T series"},{"pin":"LCD","type":"CTRL","desc":"Live °C setpoint readout"},{"pin":"+/- KEYS","type":"CTRL","desc":"5°C precision temp stepping"}]',
'225.0 × 28.0 × 28 mm', '#334155', 1, 1);

INSERT INTO `products` (`id`, `category_id`, `sku`, `name`, `slug`, `brand`, `short_desc`, `description`, `price`, `mrp`, `stock`, `badge`, `rating_avg`, `rating_count`, `specs_json`, `pinout_json`, `dimensions_mm`, `pcb_color`, `is_featured`, `is_active`) VALUES
(15, 8, 'VK-PAS-001', '600-Piece Ultimate Passive Components Lab Box', '600pc-passive-components-box', 'VoltKart Lab', 'Organized ESD tray: 1/4W metal-film resistors, ceramic & electrolytic caps, 5mm LEDs, diodes & pots.', 'Every student needs a rescue box before lab exams! Neatly sorted compartments containing 20 values of 1% metal-film resistors (10Ω–1MΩ), ceramic disc capacitors, 16V/50V electrolytic caps, diffused RGB/standard 5mm LEDs, 1N4007 & 1N4148 diodes, and DIP IC sockets.', 389.00, 599.00, 67, 'Exam Saver', 4.86, 154,
'{"Resistors":"300 pcs (1/4W, 1% metal film, 10Ω–1MΩ)","Electrolytic Caps":"60 pcs (1 µF – 470 µF, 16V–50V)","Ceramic Caps":"100 pcs (10 pF – 100 nF)","5mm LEDs":"60 pcs (Red, Green, Blue, Yellow, White)","Diodes":"40 pcs (1N4007, 1N4148, Zener)","Extras":"Trimpots (10kΩ), DIP-8 sockets, transistors","Storage Box":"15-compartment snap-lock matte tray"}',
'[{"pin":"R (1%)","type":"ANALOG","desc":"5-band precision axial leads"},{"pin":"C (ELEC)","type":"POWER","desc":"Polarized long leg = Anode (+)"},{"pin":"LED","type":"CTRL","desc":"Long leg Anode, flat rim Cathode"},{"pin":"1N4007","type":"POWER","desc":"Silver band marks Cathode"}]',
'195.0 × 130.0 × 35 mm', '#1e293b', 1, 1);

INSERT INTO `products` (`id`, `category_id`, `sku`, `name`, `slug`, `brand`, `short_desc`, `description`, `price`, `mrp`, `stock`, `badge`, `rating_avg`, `rating_count`, `specs_json`, `pinout_json`, `dimensions_mm`, `pcb_color`, `is_featured`, `is_active`) VALUES
(16, 4, 'VK-BRD-002', '400-Point Half-Size Breadboard + MB102 Power Supply', '400-point-breadboard-mb102', 'VoltKart Lab', 'Compact prototyping board paired with dual 3.3V/5V selectable breadboard power rail regulator.', 'Ideal for compact project enclosures and mini IoT nodes. Snap the MB102 module onto the rails to get jumper-selectable 3.3V or 5V regulated power straight from USB or a 9V DC barrel adapter.', 199.00, 299.00, 8, 'Low Stock', 4.72, 61,
'{"Breadboard Points":"400 tie points (half-size)","Power Module":"MB102 Dual Rail (3.3V / 5V)","Input Voltage":"6.5V–12V DC barrel or 5V USB","Max Output Current":"700 mA regulated","Switch":"Latching ON/OFF push button","Protection":"Green power indicator + independent jumpers"}',
'[{"pin":"JP1 / JP2","type":"CTRL","desc":"Select 3.3V, 5V or OFF per rail"},{"pin":"DC JACK","type":"POWER","desc":"6.5–12V center-positive input"},{"pin":"USB","type":"POWER","desc":"5V regulated passthrough"}]',
'82.0 × 55.0 × 21 mm', '#cbd5e1', 0, 1);

-- Multi-Angle Images for all 16 products (5 slides each: Top, Bottom, Side, Pinout, In-Context)
-- Top View uses crisp generated studio renders (or clean SVG for 3 compact parts);
-- Bottom/Side/Pinout/Context use dynamic product-specific technical blueprint SVG generator (api/angle_svg.php)
INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(1,'top','Top View','assets/images/products/arduino-uno.jpg',1);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(1,'bottom','Bottom View','api/angle_svg.php?slug=arduino-uno-r3-dip&angle=bottom',2);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(1,'side','Side Profile','api/angle_svg.php?slug=arduino-uno-r3-dip&angle=side',3);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(1,'pinout','Pinout Diagram','api/angle_svg.php?slug=arduino-uno-r3-dip&angle=pinout',4);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(1,'context','In-Context Usage','api/angle_svg.php?slug=arduino-uno-r3-dip&angle=context',5);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(2,'top','Top View','assets/images/products/esp32-devkit.jpg',1);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(2,'bottom','Bottom View','api/angle_svg.php?slug=esp32-devkit-v1-30pin&angle=bottom',2);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(2,'side','Side Profile','api/angle_svg.php?slug=esp32-devkit-v1-30pin&angle=side',3);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(2,'pinout','Pinout Diagram','api/angle_svg.php?slug=esp32-devkit-v1-30pin&angle=pinout',4);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(2,'context','In-Context Usage','api/angle_svg.php?slug=esp32-devkit-v1-30pin&angle=context',5);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(3,'top','Top View','assets/images/products/stm32-bluepill.jpg',1);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(3,'bottom','Bottom View','api/angle_svg.php?slug=stm32-blue-pill-cortex-m3&angle=bottom',2);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(3,'side','Side Profile','api/angle_svg.php?slug=stm32-blue-pill-cortex-m3&angle=side',3);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(3,'pinout','Pinout Diagram','api/angle_svg.php?slug=stm32-blue-pill-cortex-m3&angle=pinout',4);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(3,'context','In-Context Usage','api/angle_svg.php?slug=stm32-blue-pill-cortex-m3&angle=context',5);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(4,'top','Top View','assets/images/products/pico-w.jpg',1);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(4,'bottom','Bottom View','api/angle_svg.php?slug=raspberry-pi-pico-w&angle=bottom',2);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(4,'side','Side Profile','api/angle_svg.php?slug=raspberry-pi-pico-w&angle=side',3);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(4,'pinout','Pinout Diagram','api/angle_svg.php?slug=raspberry-pi-pico-w&angle=pinout',4);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(4,'context','In-Context Usage','api/angle_svg.php?slug=raspberry-pi-pico-w&angle=context',5);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(5,'top','Top View','assets/images/products/raspberry-pi-4.jpg',1);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(5,'bottom','Bottom View','api/angle_svg.php?slug=raspberry-pi-4-model-b-4gb&angle=bottom',2);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(5,'side','Side Profile','api/angle_svg.php?slug=raspberry-pi-4-model-b-4gb&angle=side',3);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(5,'pinout','Pinout Diagram','api/angle_svg.php?slug=raspberry-pi-4-model-b-4gb&angle=pinout',4);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(5,'context','In-Context Usage','api/angle_svg.php?slug=raspberry-pi-4-model-b-4gb&angle=context',5);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(6,'top','Top View','assets/images/products/hc-sr04.jpg',1);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(6,'bottom','Bottom View','api/angle_svg.php?slug=hc-sr04-ultrasonic-sensor&angle=bottom',2);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(6,'side','Side Profile','api/angle_svg.php?slug=hc-sr04-ultrasonic-sensor&angle=side',3);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(6,'pinout','Pinout Diagram','api/angle_svg.php?slug=hc-sr04-ultrasonic-sensor&angle=pinout',4);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(6,'context','In-Context Usage','api/angle_svg.php?slug=hc-sr04-ultrasonic-sensor&angle=context',5);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(7,'top','Top View','assets/images/products/gas-temp-sensors.jpg',1);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(7,'bottom','Bottom View','api/angle_svg.php?slug=mq2-gas-dht22-combo&angle=bottom',2);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(7,'side','Side Profile','api/angle_svg.php?slug=mq2-gas-dht22-combo&angle=side',3);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(7,'pinout','Pinout Diagram','api/angle_svg.php?slug=mq2-gas-dht22-combo&angle=pinout',4);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(7,'context','In-Context Usage','api/angle_svg.php?slug=mq2-gas-dht22-combo&angle=context',5);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(8,'top','Top View','assets/images/products/ir-sensor.svg',1);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(8,'bottom','Bottom View','api/angle_svg.php?slug=ir-obstacle-avoidance-sensor&angle=bottom',2);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(8,'side','Side Profile','api/angle_svg.php?slug=ir-obstacle-avoidance-sensor&angle=side',3);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(8,'pinout','Pinout Diagram','api/angle_svg.php?slug=ir-obstacle-avoidance-sensor&angle=pinout',4);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(8,'context','In-Context Usage','api/angle_svg.php?slug=ir-obstacle-avoidance-sensor&angle=context',5);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(9,'top','Top View','assets/images/products/l298n.jpg',1);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(9,'bottom','Bottom View','api/angle_svg.php?slug=l298n-dual-h-bridge-driver&angle=bottom',2);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(9,'side','Side Profile','api/angle_svg.php?slug=l298n-dual-h-bridge-driver&angle=side',3);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(9,'pinout','Pinout Diagram','api/angle_svg.php?slug=l298n-dual-h-bridge-driver&angle=pinout',4);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(9,'context','In-Context Usage','api/angle_svg.php?slug=l298n-dual-h-bridge-driver&angle=context',5);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(10,'top','Top View','assets/images/products/bo-motor-kit.svg',1);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(10,'bottom','Bottom View','api/angle_svg.php?slug=bo-motor-wheel-sg90-kit&angle=bottom',2);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(10,'side','Side Profile','api/angle_svg.php?slug=bo-motor-wheel-sg90-kit&angle=side',3);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(10,'pinout','Pinout Diagram','api/angle_svg.php?slug=bo-motor-wheel-sg90-kit&angle=pinout',4);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(10,'context','In-Context Usage','api/angle_svg.php?slug=bo-motor-wheel-sg90-kit&angle=context',5);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(11,'top','Top View','assets/images/products/breadboard-kit.jpg',1);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(11,'bottom','Bottom View','api/angle_svg.php?slug=830-point-breadboard-combo&angle=bottom',2);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(11,'side','Side Profile','api/angle_svg.php?slug=830-point-breadboard-combo&angle=side',3);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(11,'pinout','Pinout Diagram','api/angle_svg.php?slug=830-point-breadboard-combo&angle=pinout',4);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(11,'context','In-Context Usage','api/angle_svg.php?slug=830-point-breadboard-combo&angle=context',5);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(12,'top','Top View','assets/images/products/jumper-wires.svg',1);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(12,'bottom','Bottom View','api/angle_svg.php?slug=dupont-jumper-wire-120pc&angle=bottom',2);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(12,'side','Side Profile','api/angle_svg.php?slug=dupont-jumper-wire-120pc&angle=side',3);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(12,'pinout','Pinout Diagram','api/angle_svg.php?slug=dupont-jumper-wire-120pc&angle=pinout',4);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(12,'context','In-Context Usage','api/angle_svg.php?slug=dupont-jumper-wire-120pc&angle=context',5);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(13,'top','Top View','assets/images/products/multimeter.jpg',1);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(13,'bottom','Bottom View','api/angle_svg.php?slug=provolt-digital-multimeter&angle=bottom',2);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(13,'side','Side Profile','api/angle_svg.php?slug=provolt-digital-multimeter&angle=side',3);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(13,'pinout','Pinout Diagram','api/angle_svg.php?slug=provolt-digital-multimeter&angle=pinout',4);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(13,'context','In-Context Usage','api/angle_svg.php?slug=provolt-digital-multimeter&angle=context',5);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(14,'top','Top View','assets/images/products/soldering-kit.jpg',1);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(14,'bottom','Bottom View','api/angle_svg.php?slug=60w-digital-soldering-iron-kit&angle=bottom',2);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(14,'side','Side Profile','api/angle_svg.php?slug=60w-digital-soldering-iron-kit&angle=side',3);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(14,'pinout','Pinout Diagram','api/angle_svg.php?slug=60w-digital-soldering-iron-kit&angle=pinout',4);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(14,'context','In-Context Usage','api/angle_svg.php?slug=60w-digital-soldering-iron-kit&angle=context',5);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(15,'top','Top View','assets/images/products/passive-kit.jpg',1);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(15,'bottom','Bottom View','api/angle_svg.php?slug=600pc-passive-components-box&angle=bottom',2);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(15,'side','Side Profile','api/angle_svg.php?slug=600pc-passive-components-box&angle=side',3);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(15,'pinout','Pinout Diagram','api/angle_svg.php?slug=600pc-passive-components-box&angle=pinout',4);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(15,'context','In-Context Usage','api/angle_svg.php?slug=600pc-passive-components-box&angle=context',5);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(16,'top','Top View','assets/images/products/breadboard-kit.jpg',1);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(16,'bottom','Bottom View','api/angle_svg.php?slug=400-point-breadboard-mb102&angle=bottom',2);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(16,'side','Side Profile','api/angle_svg.php?slug=400-point-breadboard-mb102&angle=side',3);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(16,'pinout','Pinout Diagram','api/angle_svg.php?slug=400-point-breadboard-mb102&angle=pinout',4);

INSERT INTO `product_images` (`product_id`, `angle_type`, `label`, `image_url`, `sort_order`) VALUES
(16,'context','In-Context Usage','api/angle_svg.php?slug=400-point-breadboard-mb102&angle=context',5);

-- Sample Orders demonstrating Full Workflow + In-App Delivery OTP (4829)
INSERT INTO `orders` (`id`, `order_number`, `user_id`, `delivery_partner_id`, `status`, `payment_method`, `payment_status`, `payment_ref`, `coupon_code`, `subtotal`, `discount_amount`, `shipping_fee`, `gst_amount`, `total_amount`, `shipping_name`, `shipping_phone`, `shipping_address`, `shipping_city`, `shipping_state`, `shipping_pincode`, `delivery_otp`, `otp_generated_at`, `otp_verified_at`, `otp_attempts`, `notes`) VALUES
(1, 'VK-2026-1001', 4, 2, 'Out for Delivery', 'UPI', 'Paid', 'UPI-VK884210', 'ECE10', 1086.00, 108.60, 0.00, 175.93, 1153.33, 'Priya Krishnan', '9944012345', 'Hostel Block C, Room 214, ECE Wing, Guindy Campus', 'Chennai', 'Tamil Nadu', '600025', '4829', NOW(), NULL, 0, 'Demo active delivery: use OTP 4829 in Delivery Portal'),
(2, 'VK-2026-1002', 4, 2, 'Delivered', 'Card', 'Paid', 'CARD-VK771092', NULL, 649.00, 0.00, 0.00, 116.82, 765.82, 'Priya Krishnan', '9944012345', 'Hostel Block C, Room 214, ECE Wing, Guindy Campus', 'Chennai', 'Tamil Nadu', '600025', '7314', DATE_SUB(NOW(), INTERVAL 3 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY), 0, 'Delivered safely at hostel desk'),
(3, 'VK-2026-1003', 4, NULL, 'Packed', 'COD', 'Pending', 'COD-PENDING', NULL, 658.00, 0.00, 0.00, 118.44, 776.44, 'Priya Krishnan', '9944012345', 'Microprocessor Lab, 2nd Floor, ECE Dept', 'Chennai', 'Tamil Nadu', '600025', NULL, NULL, NULL, 0, 'Call 5 mins before lab delivery');

INSERT INTO `order_items` (`order_id`, `product_id`, `product_name`, `product_sku`, `product_image`, `unit_price`, `quantity`, `line_total`) VALUES
(1, 2, 'ESP32 DevKit V1 (30-Pin) Wi-Fi + Bluetooth Dual Core', 'VK-MCU-002', 'assets/images/products/esp32-devkit.jpg', 429.00, 2, 858.00),
(1, 6, 'HC-SR04 Ultrasonic Distance Sensor Module (2–400cm)', 'VK-SNS-001', 'assets/images/products/hc-sr04.jpg', 79.00, 1, 79.00),
(1, 12, '120-Piece Dupont Jumper Wire Kit (M-M, M-F, F-F)', 'VK-JMP-001', 'assets/images/products/jumper-wires.svg', 149.00, 1, 149.00),
(2, 13, 'ProVolt DT-9205A True-RMS Digital Multimeter', 'VK-DMM-001', 'assets/images/products/multimeter.jpg', 649.00, 1, 649.00),
(3, 1, 'Arduino Uno R3 DIP (ATmega328P) Development Board', 'VK-MCU-001', 'assets/images/products/arduino-uno.jpg', 499.00, 1, 499.00),
(3, 9, 'L298N Dual H-Bridge Motor Driver Module (2A/Channel)', 'VK-MOT-001', 'assets/images/products/l298n.jpg', 159.00, 1, 159.00);

INSERT INTO `order_status_history` (`order_id`, `status`, `note`, `updated_by`, `created_at`) VALUES
(1, 'Order Placed', 'Order received via UPI payment', 4, DATE_SUB(NOW(), INTERVAL 26 HOUR)),
(1, 'Confirmed', 'Stock verified at VoltKart Lab Hub', 1, DATE_SUB(NOW(), INTERVAL 22 HOUR)),
(1, 'Packed', 'ESD-safe bubble pack sealed with QC sticker', 1, DATE_SUB(NOW(), INTERVAL 12 HOUR)),
(1, 'Out for Delivery', 'Assigned to Karthik Sundaram. 4-digit OTP generated in student dashboard.', 1, DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(2, 'Order Placed', 'Order received via Card payment', 4, DATE_SUB(NOW(), INTERVAL 4 DAY)),
(2, 'Confirmed', 'Verified and billed', 1, DATE_SUB(NOW(), INTERVAL 4 DAY)),
(2, 'Packed', 'Calibrated probes & 9V battery included', 1, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(2, 'Out for Delivery', 'Assigned to Karthik Sundaram', 1, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(2, 'Delivered', 'Verified via student 4-digit delivery OTP', 2, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(3, 'Order Placed', 'Order placed (Cash on Delivery)', 4, DATE_SUB(NOW(), INTERVAL 8 HOUR)),
(3, 'Confirmed', 'COD order approved', 1, DATE_SUB(NOW(), INTERVAL 6 HOUR)),
(3, 'Packed', 'Ready for delivery partner assignment', 1, DATE_SUB(NOW(), INTERVAL 1 HOUR));

INSERT INTO `returns` (`return_number`, `order_id`, `order_item_id`, `user_id`, `request_type`, `reason`, `details`, `status`, `admin_note`) VALUES
('RET-2026-501', 2, 4, 4, 'Replacement', 'Missing pins / accessories', 'Black test probe cap arrived slightly loose during transit. Requesting quick probe replacement.', 'Approved', 'Replacement test probe set scheduled with next campus run.');

INSERT INTO `reviews` (`product_id`, `user_id`, `rating`, `title`, `comment`, `is_verified`) VALUES
(1, 4, 5, 'Clean solder joints, instant Arduino IDE detection', 'Bought this for our 4th-sem Embedded Systems lab. Worked right out of the anti-static pouch with zero driver issues and the pinout diagram on this page saved time during wiring.', 1),
(2, 4, 5, 'Super reliable Wi-Fi & BLE for final-year IoT project', 'Both ESP32 boards flashed smoothly over CP2102 at 921600 baud. Deep sleep current measured right on spec with the ProVolt DMM.', 1),
(13, 4, 5, 'Essential multimeter for EEE bench debugging', 'Crisp backlight, instant continuity beep, and solid silicone probes. Far better value than local market clones.', 1);

SET FOREIGN_KEY_CHECKS = 1;
