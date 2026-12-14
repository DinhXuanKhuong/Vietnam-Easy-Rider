<?php

return [
    'admin_new_inquiry' => [
        'subject' => '[:reference] New inquiry: :service',
        'heading' => 'New guest inquiry received',
        'intro' => 'A new inquiry has been saved in the Vietnam Easy Rider inbox.',
        'fields' => [
            'reference' => 'Reference',
            'service' => 'Service',
            'item' => 'Selected item',
            'reference_price' => 'Reference price (VND)',
            'language' => 'Language',
            'guest_name' => 'Guest name',
            'email' => 'Email',
            'phone' => 'Phone',
            'dates' => 'Preferred dates',
            'party_size' => 'Party size',
            'message' => 'Message',
            'submitted_at' => 'Submitted at',
        ],
        'admin_cta' => 'Open in admin inbox',
        'reply_guest' => 'Email the guest',
        'footer_note' => 'Manage status and internal notes in the admin inbox.',
    ],
    'guest_acknowledgement' => [
        'subject' => '[:reference] We received your Vietnam Easy Rider inquiry',
        'greeting' => 'Hello :name,',
        'received_line' => 'Thank you for contacting Vietnam Easy Rider. We have received your inquiry and our team will get back to you shortly.',
        'not_confirmed_notice' => 'Please note: this email only confirms that we received your inquiry. It is not yet a confirmed booking.',
        'summary_heading' => 'Your inquiry summary',
        'fields' => [
            'reference' => 'Reference',
            'service' => 'Service',
            'item' => 'Selected item',
            'dates' => 'Preferred dates',
            'party_size' => 'Party size',
        ],
        'next_steps' => 'Please keep your reference number handy when replying or messaging us on WhatsApp/Zalo.',
        'signoff' => 'Safe rides, Vietnam Easy Rider',
    ],
    'demo' => [
        'subject' => '[:env] Vietnam Easy Rider SMTP test',
        'heading' => 'Vietnam Easy Rider SMTP verification email',
        'body' => 'This synthetic test message confirms outbound mail delivery, From address formatting, and SPF/DKIM/DMARC alignment for the :env environment. No real guest data was used.',
    ],
];
