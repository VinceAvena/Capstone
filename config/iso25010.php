<?php

/*
|--------------------------------------------------------------------------
| ISO/IEC 25010:2023 evaluation questionnaire
|--------------------------------------------------------------------------
| The nine product quality characteristics of ISO/IEC 25010:2023, each with
| statements respondents rate from 1 (Poor) to 5 (Excellent). The
| Evaluation module reads this file to build the form and the results.
*/

return [
    'functional_suitability' => [
        'label' => 'Functional Suitability',
        'items' => [
            'The system provides the necessary functions for posting, comparing, and analyzing prices.',
            'The system correctly compares a posted or reported price against its reference price.',
            'The system provides the functions needed to verify and resolve price complaints.',
        ],
    ],
    'performance_efficiency' => [
        'label' => 'Performance Efficiency',
        'items' => [
            'Pages load quickly.',
            'Price trends and comparisons are shown without noticeable delay.',
            'Reports are generated in a reasonable time.',
        ],
    ],
    'compatibility' => [
        'label' => 'Compatibility',
        'items' => [
            'The system works correctly in different web browsers.',
            'Downloaded reports open correctly in spreadsheet software.',
            'The system works without conflict with other software on my computer.',
        ],
    ],
    'interaction_capability' => [
        'label' => 'Interaction Capability',
        'items' => [
            'The system is easy to learn.',
            'The menus and buttons are clear and easy to find.',
            'Charts and price comparisons are easy to understand.',
        ],
    ],
    'reliability' => [
        'label' => 'Reliability',
        'items' => [
            'The system works without errors.',
            'Prices and complaints I save are kept correctly.',
            'The system is available whenever I need it.',
        ],
    ],
    'security' => [
        'label' => 'Security',
        'items' => [
            'Only authorized users can access their own pages.',
            'Photo evidence and personal information are kept private.',
            'Actions such as verifying complaints are recorded with the user who did them.',
        ],
    ],
    'maintainability' => [
        'label' => 'Maintainability',
        'items' => [
            'Commodities, stalls, and users can be updated without changing the program.',
            'Thresholds for alerts can be changed from the Settings page.',
            'The system can be updated without losing data.',
        ],
    ],
    'flexibility' => [
        'label' => 'Flexibility',
        'items' => [
            'The system works on different desktop and laptop computers.',
            'The system can handle more stalls, commodities, and users as the market grows.',
            'The system can be installed on a different web hosting server.',
        ],
    ],
    'safety' => [
        'label' => 'Safety',
        'items' => [
            'The system does not publicly label a vendor before a complaint is verified.',
            'The system asks for confirmation before actions that cannot be undone.',
            'Potential overpricing flags are shown only to the market office and inspectors.',
        ],
    ],
];
