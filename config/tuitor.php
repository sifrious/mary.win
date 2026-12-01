<?php

return [

    /*
    | The tuitor pages (/tuitor). See docs/tuitor-snapshot.md.
    |
    | install_command is blank until tuitor has a public release (Linear
    | MME-8169). While it is blank the pages say install instructions are
    | coming instead of printing a command that can't work. catalog is
    | optional: tuitor has a built-in catalog address.
    */

    // The one command that installs tuitor, shown as written.
    'install_command' => env('TUITOR_INSTALL_COMMAND'),

    // Optional: a catalog address (a URL) to use instead of tuitor's built-in one.
    'catalog' => env('TUITOR_CATALOG'),

    // Draft courses (any item not approved) are hidden unless this is on.
    // When on, they render with a "Draft, not approved" marker.
    'show_drafts' => (bool) env('TUITOR_SHOW_DRAFTS', false),

    // The committed snapshot: <course_id>/course.json, notes/, approvals.json.
    'courses_path' => resource_path('data/tuitor/courses'),

];
