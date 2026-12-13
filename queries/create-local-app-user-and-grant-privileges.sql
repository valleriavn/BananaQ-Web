
-- Create a dedicated BananaQ BI application account

CREATE USER IF NOT EXISTS
'bananaq_bi_app'@'127.0.0.1'
IDENTIFIED BY 'BananaQ0201.';

-- Grant access only to the BananaQ BI database

GRANT SELECT, INSERT, UPDATE, DELETE
ON bananaq_bi.*
TO 'bananaq_bi_app'@'127.0.0.1';

-- Verify account privileges

SHOW GRANTS FOR
'bananaq_bi_app'@'127.0.0.1';
