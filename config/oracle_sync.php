<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Oracle Sync Table Mappings
    |--------------------------------------------------------------------------
    |
    | Each entry describes one MySQL -> Oracle bridge: the Oracle table name,
    | the column used to match/upsert rows, and which MySQL columns map to
    | which Oracle columns. Only fields listed here can ever be selected for
    | sync from the admin panel — this list is the allow-list that keeps
    | column names in OracleService's writes coming from trusted config
    | rather than user input.
    |
    | Add a new array here (and a matching sync service) to bridge another
    | table later; nothing about OracleService itself needs to change.
    |
    */

    'clientes' => [
        'oracle_table' => env('ORACLE_CLIENTES_TABLE', 'CLIENTES'),
        'unique_column' => 'UUID',
        'fields' => [
            'uuid' => 'UUID',
            'nombre' => 'NOMBRE',
            'cedula' => 'CEDULA',
            'ciudad' => 'CIUDAD',
            'origen' => 'ORIGEN',
        ],
    ],

];
