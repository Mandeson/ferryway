INSERT INTO users (name, email, password_hash, role)
VALUES
    ('Demo User',  'demo@ferryway.test',
     '$2y$10$i27RV6Q50pMbv.jwqCxuAubS7rhQ8U3rirqJdwi/UdewK/uWEqOU2', 'USER'),
    ('Admin User', 'admin@ferryway.test',
     '$2y$10$.DtvFgAPCGuIqILAFfuUgu27FDgD4X4JDKB6JHrSDIH8uNN62Bjpu', 'ADMIN')
ON CONFLICT DO NOTHING;
