<?php

return [
    // Add history validation for the authenticated trait user to Laravel's default password policy.
    // Disable when the app's default policy also edits other users; pass their model to the rule explicitly.
    'register_default_rule' => (bool) env('PASSWORD_HISTORY_REGISTER_DEFAULT_RULE', true),

    // Number of previous passwords remembered per model. Zero or a negative value keeps them all.
    'depth' => (int) env('PASSWORD_HISTORY_DEPTH', 10),

    // A hash made outside this application cannot be compared with the history, so changing to one is refused.
    'reject_hashed_updates' => (bool) env('PASSWORD_HISTORY_REJECT_HASHED_UPDATES', true),
];
