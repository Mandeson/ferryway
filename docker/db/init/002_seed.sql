INSERT INTO users (name, email, password_hash, role)
VALUES
    ('Demo User',  'demo@ferryway.test',
     '$2y$10$i27RV6Q50pMbv.jwqCxuAubS7rhQ8U3rirqJdwi/UdewK/uWEqOU2', 'USER'),
    ('Admin User', 'admin@ferryway.test',
     '$2y$10$.DtvFgAPCGuIqILAFfuUgu27FDgD4X4JDKB6JHrSDIH8uNN62Bjpu', 'ADMIN'),
    ('Demo Operator', 'operator@ferryway.test',
     '$2y$10$aR2tjfMP5z0Y4LL//uCtMOgWq.Yy7DzUf07Tyllg993J8hmkZlORy', 'FERRY_OPERATOR'),
    -- Additional demo operators so ferry ownership is visible in the panel.
    ('Northline Ferries', 'northline@ferryway.test',
     '$2y$10$oIG7W3isLgJTp9uymeCU6uKa5DuYMnMJGS/Q3QXSqkyA5ixfG3kHW', 'FERRY_OPERATOR'),
    ('Bluewater', 'bluewater@ferryway.test',
     '$2y$10$oIG7W3isLgJTp9uymeCU6uKa5DuYMnMJGS/Q3QXSqkyA5ixfG3kHW', 'FERRY_OPERATOR'),
    ('Atlantic Link', 'atlantic@ferryway.test',
     '$2y$10$oIG7W3isLgJTp9uymeCU6uKa5DuYMnMJGS/Q3QXSqkyA5ixfG3kHW', 'FERRY_OPERATOR')
ON CONFLICT DO NOTHING;

-- Ferries, resolved through the owning operator's email so the insert stays
-- idempotent without hard-coded foreign keys.
INSERT INTO ferries (operator_id, name)
SELECT u.id, f.name
FROM (VALUES
        ('operator@ferryway.test',   'Island Spirit'),
        ('northline@ferryway.test',  'Sea Aurora'),
        ('northline@ferryway.test',  'Coastal Star'),
        ('bluewater@ferryway.test',  'Ocean Swift'),
        ('atlantic@ferryway.test',   'Evening Tide')
     ) AS f (operator_email, name)
JOIN users u ON LOWER(u.email) = LOWER(f.operator_email)
ON CONFLICT DO NOTHING;

-- Each cabin carries its own place limit; a connection's available seats are
-- the sum of its ferry's cabin places.
INSERT INTO cabins (ferry_id, name, places, price)
SELECT fer.id, c.name, c.places, c.price
FROM (VALUES
        ('operator@ferryway.test',  'Island Spirit', 'Inside cabin',   24, 0),
        ('operator@ferryway.test',  'Island Spirit', 'Sea view cabin', 16, 30),
        ('northline@ferryway.test', 'Sea Aurora',     'Inside cabin',   40, 0),
        ('northline@ferryway.test', 'Sea Aurora',     'Sea view cabin', 24, 36),
        ('northline@ferryway.test', 'Sea Aurora',     'Panorama suite',  6, 84),
        ('northline@ferryway.test', 'Coastal Star',   'Inside cabin',   32, 0),
        ('northline@ferryway.test', 'Coastal Star',   'Sea view cabin', 18, 28),
        ('bluewater@ferryway.test', 'Ocean Swift',    'Inside cabin',   28, 0),
        ('bluewater@ferryway.test', 'Ocean Swift',    'Panorama suite',  8, 72),
        ('atlantic@ferryway.test',  'Evening Tide',   'Inside cabin',   36, 0),
        ('atlantic@ferryway.test',  'Evening Tide',   'Sea view cabin', 20, 32)
     ) AS c (operator_email, ferry_name, name, places, price)
JOIN users u ON LOWER(u.email) = LOWER(c.operator_email)
JOIN ferries fer ON fer.operator_id = u.id AND LOWER(fer.name) = LOWER(c.ferry_name)
ON CONFLICT DO NOTHING;

-- Scheduled crossings; dates sit in the future so the demo list looks alive.
INSERT INTO connections
    (ferry_id, departure_port, arrival_port, departure_date, departure_time, arrival_time, price)
SELECT fer.id, k.departure_port, k.arrival_port,
       k.departure_date::date, k.departure_time::time, k.arrival_time::time, k.price
FROM (VALUES
        ('northline@ferryway.test', 'Sea Aurora',    'Harbor Bay',   'Isle of Pines', '2027-05-22', '08:30', '10:45', 48),
        ('northline@ferryway.test', 'Sea Aurora',    'Harbor Bay',   'Isle of Pines', '2027-05-22', '14:40', '17:05', 52),
        ('bluewater@ferryway.test', 'Ocean Swift',   'Harbor Bay',   'Isle of Pines', '2027-05-22', '11:15', '13:10', 64),
        ('atlantic@ferryway.test',  'Evening Tide',  'Harbor Bay',   'Isle of Pines', '2027-05-22', '18:20', '20:30', 57),
        ('northline@ferryway.test', 'Coastal Star',  'South Port',   'Marina Cove',   '2027-05-23', '09:00', '11:30', 44),
        ('operator@ferryway.test',  'Island Spirit', 'East Dock',    'South Port',    '2027-05-23', '10:15', '12:00', 39),
        ('bluewater@ferryway.test', 'Ocean Swift',   'Marina Cove',  'Harbor Bay',    '2027-05-24', '16:00', '18:20', 55)
     ) AS k (operator_email, ferry_name, departure_port, arrival_port, departure_date, departure_time, arrival_time, price)
JOIN users u ON LOWER(u.email) = LOWER(k.operator_email)
JOIN ferries fer ON fer.operator_id = u.id AND LOWER(fer.name) = LOWER(k.ferry_name)
ON CONFLICT DO NOTHING;
