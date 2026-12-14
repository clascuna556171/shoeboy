<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Database command-line tools
    |--------------------------------------------------------------------------
    |
    | Snapshot and restore shell out to the database's own tools. They are
    | looked up on the PATH by default; set an absolute path when the runtime
    | does not expose them (a container with a stripped PATH, or Windows).
    |
    */

    'pg_dump' => env('PG_DUMP_PATH', 'pg_dump'),

    'psql' => env('PSQL_PATH', 'psql'),

    'mysqldump' => env('MYSQLDUMP_PATH', 'mysqldump'),

];
