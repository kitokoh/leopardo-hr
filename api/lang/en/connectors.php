<?php

declare(strict_types=1);

// Connectors module messages (BC-14).
return [
    'schema_violation' => 'The configuration does not match the connector schema.',
    'type_removed' => 'This connector type no longer exists in the catalogue: the connection can no longer be modified.',
    'not_ai' => 'This connection is not an AI model: there is no token usage to track.',
    'usage_invalid' => 'Token counters must be positive integers or zero.',
    'smtp_test_required' => 'Successfully test this SMTP connection within the last 24 hours before activating it.',
    'whatsapp_test_required' => 'Successfully verify the WhatsApp Business token and phone number within the last 24 hours before activation.',
];
