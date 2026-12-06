USE retail_inventory_db;

INSERT INTO roles (name, description)
VALUES
    ('Administrator', 'Manages system users, configuration, and all inventory operations.'),
    ('Manager', 'Manages products and reviews inventory adjustment requests.'),
    ('Staff', 'Performs stock in and stock out and submits adjustment requests.')
ON DUPLICATE KEY UPDATE
    description = VALUES(description);
