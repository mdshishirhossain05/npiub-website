<?php

/*
|--------------------------------------------------------------------------
| Branding / developer credit
|--------------------------------------------------------------------------
|
| The credit line shown in the site footer. This is intentionally kept in
| code (not in the admin panel) so that panel administrators — for example,
| clients of a resold deployment — cannot change or remove it. Only someone
| with access to the codebase can edit these values.
|
| It reads as one sentence: "Developed by <developer> at <studio>", the
| person who built it and the studio it was built at. Either half may be
| blank: with no studio the sentence stops after the name, and with no URL
| the name is still shown, just not as a link. So a deployment that has not
| been given a URL yet never ships a broken one.
|
*/

return [
    // The person. The URL is their professional profile — GitHub here.
    //
    // THIS IS WHERE THE GITHUB LINK IS CHANGED. Edit the line below, commit,
    // and deploy: there is no field for it in the admin panel, by design (see
    // the note above). Nothing else in the site reads it.
    'developer_name' => 'Md. Shishir Hossain',
    'developer_url' => 'https://github.com/mdshishirhossain',

    // The studio. Blank, at the owner's request — the footer then stops at
    // the name, which the credit line already handles without any change to
    // it. Put a name back here and the "at <studio>" half returns; add a URL
    // beside it and it becomes a link.
    'studio_name' => '',
    'studio_url' => '',
];
