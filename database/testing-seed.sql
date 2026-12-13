USE ediventures_db;

-- =========================================================
-- TEST VEHICLE 2
-- Used for availability/failover testing.
-- =========================================================

INSERT IGNORE INTO vehicles
(
    vehicleID,
    vehicleName,
    passengerCapacity,
    isActive,
    isArchived,
    isPrimaryVehicle,
    minimumNoticeHours,
    vehiclePriority
)
VALUES
(
    2,
    'Test Car 2',
    6,
    1,
    0,
    0,
    1,
    2
);

-- =========================================================
-- TEST VEHICLE 2 LUGGAGE CAPACITY
--
-- Same capacity as Vehicle 1 so this vehicle can be used
-- for availability/failover testing.
-- =========================================================

INSERT IGNORE INTO vehicle_luggage_rules
(
    vehicleID,
    passengers,
    largeCases,
    maxSmallBags
)
VALUES

-- 1 passenger
(2, 1, 0, 8),
(2, 1, 1, 8),
(2, 1, 2, 8),
(2, 1, 3, 6),
(2, 1, 4, 4),
(2, 1, 5, 2),
(2, 1, 6, 0),

-- 2 passengers
(2, 2, 0, 8),
(2, 2, 1, 8),
(2, 2, 2, 8),
(2, 2, 3, 6),
(2, 2, 4, 4),
(2, 2, 5, 2),
(2, 2, 6, 0),

-- 3 passengers
(2, 3, 0, 8),
(2, 3, 1, 8),
(2, 3, 2, 8),
(2, 3, 3, 6),
(2, 3, 4, 4),
(2, 3, 5, 2),
(2, 3, 6, 0),

-- 4 passengers
(2, 4, 0, 8),
(2, 4, 1, 8),
(2, 4, 2, 8),
(2, 4, 3, 6),
(2, 4, 4, 4),
(2, 4, 5, 2),
(2, 4, 6, 0),

-- 5 passengers
(2, 5, 0, 8),
(2, 5, 1, 8),
(2, 5, 2, 6),
(2, 5, 3, 4),
(2, 5, 4, 2),
(2, 5, 5, 0),

-- 6 passengers
(2, 6, 0, 8),
(2, 6, 1, 7),
(2, 6, 2, 5),
(2, 6, 3, 3),
(2, 6, 4, 0);


-- =========================================================
-- TEST PRICING FOR VEHICLE 2
--
-- Vehicle 2 is deliberately £5 more expensive than Vehicle 1.
-- This makes availability/failover testing easy to recognise.
--
-- Prices are created for every pricing period and every
-- airport-transfer passenger band currently configured.
-- =========================================================

INSERT IGNORE INTO airport_pricing
(
    vehicleID,
    airportID,
    zoneID,
    pricingPeriodID,
    passengerBandID,
    journeyType,
    basePrice,
    isActive
)
SELECT
    2,
    ap.airportID,
    ap.zoneID,
    ap.pricingPeriodID,
    ap.passengerBandID,
    ap.journeyType,
    ap.basePrice + 5.00,
    1
FROM airport_pricing ap
WHERE ap.vehicleID = 1;

USE ediventures_db;

-- =========================================================
-- TEST CUSTOMERS
-- Password for all three accounts during development:
-- 0123456789
-- DO NOT use these accounts in production.
-- =========================================================

INSERT IGNORE INTO customers
(
    fullName,
    email,
    phone,
    passwordHash,
    isActive
)
VALUES
(
    'Test User One',
    'one@one.com',
    '07000000001',
    '$2y$10$89RT9Hys4D5KiEztb8S/uONUlTVVu8/6/mvTPV.X7Vo6Ka5PLfSna',
    1
),
(
    'Test User Two',
    'two@two.com',
    '07000000002',
    '$2y$10$89RT9Hys4D5KiEztb8S/uONUlTVVu8/6/mvTPV.X7Vo6Ka5PLfSna',
    1
),
(
    'Test User Three',
    'three@three.com',
    '07000000003',
    '$2y$10$89RT9Hys4D5KiEztb8S/uONUlTVVu8/6/mvTPV.X7Vo6Ka5PLfSna',
    1
);


-- Give all test accounts the normal customer role
INSERT IGNORE INTO customer_roles (customerID, roleID)
SELECT c.customerID, r.roleID
FROM customers c
JOIN roles r
WHERE c.email IN (
    'one@one.com',
    'two@two.com',
    'three@three.com'
)
AND r.roleName = 'customer';

INSERT IGNORE INTO airport_journey_rules
(airportName, journeyType, blockMinutes, isActive)
VALUES
('Edinburgh Airport', 'pickup', 120, 1),
('Edinburgh Airport', 'dropoff', 60, 1),
('Glasgow Airport', 'pickup', 180, 1),
('Glasgow Airport', 'dropoff', 180, 1);