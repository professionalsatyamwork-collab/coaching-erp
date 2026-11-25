<?php

return [
    'disk' => env('BACKUP_DISK', 'local'),
    'remote_directory' => env('BACKUP_DIRECTORY', 'database-backups'),
];
