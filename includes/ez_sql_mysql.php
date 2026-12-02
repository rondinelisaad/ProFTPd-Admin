<?php

/**
 * Backward-compatible adapter for installations that still load ezSQL_mysql.
 *
 * The ext/mysql API was removed from PHP 7. This class preserves the historic
 * ezSQL_mysql name while delegating all behavior to the supported mysqli
 * implementation.
 */

require_once __DIR__ . '/ez_sql_core.php';
require_once __DIR__ . '/ez_sql_mysqli.php';

class ezSQL_mysql extends ezSQL_mysqli
{
}
