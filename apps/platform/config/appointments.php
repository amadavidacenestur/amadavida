<?php

return [
    // Keep currency amounts as decimal strings, in USD.
    'initial_interview_price_usd' => (string) env('APPOINTMENT_INITIAL_INTERVIEW_PRICE_USD', '20.00'),
    'session_price_usd' => (string) env('APPOINTMENT_SESSION_PRICE_USD', '20.00'),
];
