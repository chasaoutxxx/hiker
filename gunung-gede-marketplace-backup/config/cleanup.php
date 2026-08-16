<?php

return [
    // Default retention period for bookings (in months). Change as needed.
    'booking_retention_months' => env('BOOKING_RETENTION_MONTHS', 12),
    // Default chunk size when pruning
    'prune_chunk_size' => env('BOOKING_PRUNE_CHUNK_SIZE', 200),
];
