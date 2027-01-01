USE grocery_shop_db;

INSERT INTO users (
    User_ID,
    Username,
    Password,
    Full_Name,
    Email,
    Role,
    Contact_Number,
    Status
) VALUES (
    'DEMO000001',
    'demo',
    '$2y$10$SLeFNVFSLwWIP3fdqUmXcufgNJcrzqROE67MdbqCr6fRvMy/WFc0m',
    'Fieldstock Demo',
    'demo@example.local',
    'Admin',
    NULL,
    'Active'
);
