<?php

error_reporting(E_ALL);

function expect_true($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$databaseFile = tempnam(sys_get_temp_dir(), 'proftpd-admin-');
if ($databaseFile === false) {
    throw new RuntimeException('Could not create the temporary SQLite database.');
}

register_shutdown_function(function () use ($databaseFile) {
    if (is_file($databaseFile)) {
        unlink($databaseFile);
    }
});

$database = new SQLite3($databaseFile);
$schema = file_get_contents(__DIR__ . '/../tables-sqlite3.sql');
expect_true($schema !== false && $database->exec($schema), 'Could not load the SQLite schema.');
$database->close();

require __DIR__ . '/../configs/config_example.php';

$cfg['db_type'] = 'sqlite3';
$cfg['db_path'] = dirname($databaseFile) . DIRECTORY_SEPARATOR;
$cfg['db_name'] = basename($databaseFile);
$cfg['passwd_encryption'] = 'pbkdf2';

require __DIR__ . '/../includes/AdminClass.php';

$admin = new AdminClass($cfg);
$group = array(
    $cfg['field_groupname'] => 'operators',
    $cfg['field_gid'] => 1000,
    $cfg['field_members'] => '',
);
expect_true($admin->add_group($group) === 1, 'Could not add a group.');
expect_true($admin->check_groupname('operators'), 'The new group was not found.');

$user = array(
    $cfg['field_userid'] => 'phpcompat',
    $cfg['field_uid'] => 1000,
    $cfg['field_ugid'] => 1000,
    $cfg['field_passwd'] => 'test-password',
    $cfg['field_homedir'] => '/srv/ftp/phpcompat',
    $cfg['field_shell'] => '/bin/false',
    $cfg['field_title'] => 'm',
    $cfg['field_name'] => 'PHP Compatibility',
    $cfg['field_company'] => '',
    $cfg['field_email'] => 'phpcompat@example.invalid',
    $cfg['field_comment'] => '',
    $cfg['field_disabled'] => '0',
);
expect_true($admin->add_user($user) === 1, 'Could not add a user.');
expect_true($admin->check_username('phpcompat'), 'The new user was not found.');
expect_true($admin->add_user_to_group('phpcompat', 1000), 'Could not add the user to the group.');

$memberships = $admin->parse_groups('phpcompat');
expect_true(isset($memberships[1000]) && $memberships[1000] === 'operators', 'Group membership was not parsed.');
expect_true($admin->get_group_count() === 1, 'Unexpected group count.');
expect_true($admin->get_user_count() === 1, 'Unexpected user count.');

require_once __DIR__ . '/../includes/ez_sql_mysql.php';
$legacyMysql = new ezSQL_mysql('user', 'password', 'database', 'localhost');
expect_true($legacyMysql instanceof ezSQL_mysqli, 'The legacy MySQL adapter does not use mysqli.');

echo 'Compatibility smoke test passed on PHP ' . PHP_VERSION . PHP_EOL;
