<?php

return [

    /*
     * Backup diário do SQLite (D24, D75): pasta das cópias e por quantos dias
     * elas são mantidas.
     */
    'backups' => [
        'pasta' => storage_path('app/backups'),
        'dias' => 14,
    ],

];
