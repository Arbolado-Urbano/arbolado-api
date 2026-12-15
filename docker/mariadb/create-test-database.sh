#!/bin/bash
# Crea la base de datos usada por la suite de tests (ver phpunit.xml).
# Solo se ejecuta al inicializar un volumen de MariaDB nuevo.
mariadb -u root <<SQL
CREATE DATABASE IF NOT EXISTS arbolado_test;
GRANT ALL PRIVILEGES ON arbolado_test.* TO '${MARIADB_USER}'@'%';
SQL
