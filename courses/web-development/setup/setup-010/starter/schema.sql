SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    price INT NOT NULL
) CHARACTER SET utf8mb4;

-- INSERT IGNORE: druhé spuštění řádky nezdvojí.
INSERT IGNORE INTO services (id, name, price) VALUES
    (1, 'Oprava kapajícího kohoutku', 450),
    (2, 'Výměna zámku', 700),
    (3, 'Montáž police', 300);
