<?php

return [
    // Only a trusted Unix socket on this host. No document is sent to an external API.
    'clamd_socket' => env('ERP_CLAMD_SOCKET'),
];
