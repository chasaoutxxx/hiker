-- Buat user database khusus untuk aplikasi (bukan root)
-- Jalankan di MySQL console atau phpMyAdmin

CREATE USER IF NOT EXISTS 'gede_app'@'localhost' IDENTIFIED BY 'CHANGE_ME';
CREATE USER IF NOT EXISTS 'gede_app'@'%' IDENTIFIED BY 'CHANGE_ME';

GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP, REFERENCES ON villapu3_gede.* TO 'gede_app'@'localhost';
GRANT SELECT ON villapu3_gede.* TO 'gede_app'@'%'; -- read-only from external

FLUSH PRIVILEGES;

-- Setelah menjalankan ini, update .env:
-- DB_USERNAME=gede_app
-- DB_PASSWORD=CHANGE_ME
