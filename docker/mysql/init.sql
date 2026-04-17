-- Runs once on first MySQL container startup (when the data volume is empty).
-- Grants inventory_user the ability to CREATE new tenant databases at runtime.

GRANT ALL PRIVILEGES ON *.* TO 'inventory_user'@'%' WITH GRANT OPTION;
FLUSH PRIVILEGES;
