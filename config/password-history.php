<?php

return [
    // Number of previous passwords remembered per model. Zero or a negative value keeps them all.
    // @phpstan-ignore-next-line
    'depth' => (int) env('PASSWORD_HISTORY_DEPTH', 10),

    // A hash made outside this application cannot be compared with the history, so changing to one is refused.
    // @phpstan-ignore-next-line
    'reject_hashed_updates' => (bool) env('PASSWORD_HISTORY_REJECT_HASHED_UPDATES', true),
];
