<?php

return [
    'fine_per_day' => (float) env('LIBRARY_FINE_PER_DAY', 5.00),

    'max_physical_books' => (int) env('LIBRARY_MAX_PHYSICAL_BOOKS', 3),
];
