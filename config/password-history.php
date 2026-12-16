<?php

return [
    // Number of previous passwords remembered per model. Zero or a negative value keeps them all.
    // @phpstan-ignore-next-line
    'depth' => (int) env('PASSWORD_HISTORY_DEPTH', 10),

    // An already hashed password cannot be compared with the history, so changing it to one is refused.
    // @phpstan-ignore-next-line
    'reject_hashed_updates' => (bool) env('PASSWORD_HISTORY_REJECT_HASHED_UPDATES', true),
];
