<?php

return [
    // Live deletion is off until the owner turns it on. With this false,
    // leads:prune --force refuses to delete and only reports.
    'live' => (bool) env('LEAD_RETENTION_LIVE', false),
];
