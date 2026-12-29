INSERT INTO users (name, email, password_hash, role)
VALUES
    ('Demo User',  'demo@ferryway.test',
     '$2y$10$i27RV6Q50pMbv.jwqCxuAubS7rhQ8U3rirqJdwi/UdewK/uWEqOU2', 'USER'),
    ('Admin User', 'admin@ferryway.test',
     '$2y$10$.DtvFgAPCGuIqILAFfuUgu27FDgD4X4JDKB6JHrSDIH8uNN62Bjpu', 'ADMIN'),
    ('Demo Operator', 'operator@ferryway.test',
     '$2y$10$aR2tjfMP5z0Y4LL//uCtMOgWq.Yy7DzUf07Tyllg993J8hmkZlORy', 'FERRY_OPERATOR')
ON CONFLICT DO NOTHING;
