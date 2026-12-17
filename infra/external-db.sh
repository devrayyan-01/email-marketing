#!/bin/bash
# Called by the postgres image on an empty data volume only.
psql -v ON_ERROR_STOP=1 --username postgres --dbname marketing <<'SQL'
\getenv app_password DB_PASSWORD
CREATE ROLE marketing LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE PASSWORD :'app_password';
REVOKE CREATE ON SCHEMA public FROM PUBLIC;
GRANT USAGE, CREATE ON SCHEMA public TO marketing;
SQL
