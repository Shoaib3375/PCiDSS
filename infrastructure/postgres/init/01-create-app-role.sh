#!/bin/sh
# Creates SecureScope's application role and databases.
#
# The application never connects as a superuser: PostgreSQL superusers and
# roles with BYPASSRLS ignore Row-Level Security, which SecureScope uses for
# tenant isolation.
#
# The postgres image runs this script on its first start (empty data volume),
# and CI runs it against its service container. Required variables:
#   POSTGRES_USER      superuser that runs the script
#   APP_DB_NAME        application database; "<name>_testing" is created too
#   APP_DB_USER        application role
#   APP_DB_PASSWORD    application role password
# Standard libpq variables (PGHOST, PGPORT, PGPASSWORD) select the server.
#
# The image may source this file instead of executing it, so it avoids
# "set -u" and exit traps that would leak into the image's entrypoint.
set -e

if [ -z "${APP_DB_NAME:-}" ] || [ -z "${APP_DB_USER:-}" ] || [ -z "${APP_DB_PASSWORD:-}" ]; then
    echo "01-create-app-role.sh: APP_DB_NAME, APP_DB_USER and APP_DB_PASSWORD must be set." >&2
    exit 1
fi

psql -v ON_ERROR_STOP=1 \
    --username "${POSTGRES_USER:-postgres}" \
    --dbname "${POSTGRES_DB:-postgres}" \
    --set app_db_name="$APP_DB_NAME" \
    --set app_test_db_name="${APP_DB_NAME}_testing" \
    --set app_db_user="$APP_DB_USER" \
    --set app_db_password="$APP_DB_PASSWORD" <<'SQL'
CREATE ROLE :"app_db_user" WITH LOGIN PASSWORD :'app_db_password'
    NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION NOBYPASSRLS;

CREATE DATABASE :"app_db_name" OWNER :"app_db_user";
CREATE DATABASE :"app_test_db_name" OWNER :"app_db_user";

-- Only the owner (the application role) and superusers may connect.
REVOKE ALL ON DATABASE :"app_db_name" FROM PUBLIC;
REVOKE ALL ON DATABASE :"app_test_db_name" FROM PUBLIC;
SQL

echo "01-create-app-role.sh: created role ${APP_DB_USER} and databases ${APP_DB_NAME}, ${APP_DB_NAME}_testing."
