<?php
// Notification settings. Edit this file, nothing else, to turn email or text messages on.
// IMPORTANT: this file holds secrets. Never share it or upload it to a public site.
return [
    // ---------- Email through a Gmail account (the SALON's account sends the emails) ----------
    'email_enabled'   => false,                    // change to true after you fill in the lines below
    'smtp_host'       => 'smtp.gmail.com',
    'smtp_port'       => 587,
    'smtp_user'       => 'yoursalon@gmail.com',    // the salon's Gmail address
    'smtp_pass'       => 'xxxx xxxx xxxx xxxx',    // a Gmail APP PASSWORD (not your normal password)
    'from_email'      => 'yoursalon@gmail.com',
    'from_name'       => 'Kayearner Salon',
    'smtp_skip_ssl_verify' => false,               // set to true ONLY if XAMPP shows a certificate error

    // ---------- Text message (SMS) to the client's contact number ----------
    // SMS needs a paid SMS service. This code is written for Semaphore (semaphore.co).
    'sms_enabled'     => false,
    'sms_api_key'     => '',
    'sms_sender_name' => '',                       // optional, leave empty to use the default sender
];
