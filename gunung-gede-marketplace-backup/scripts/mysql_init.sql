CREATE USER IF NOT EXISTS 'villapu3_gede'@'localhost' IDENTIFIED BY 'CHANGE_ME';
GRANT ALL PRIVILEGES ON villapu3_gede.* TO 'villapu3_gede'@'localhost';
GRANT ALL PRIVILEGES ON *.* TO 'villapu3_gede'@'localhost' WITH GRANT OPTION;
FLUSH PRIVILEGES;
