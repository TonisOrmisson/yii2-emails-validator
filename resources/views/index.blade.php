@php
    foreach (['apiBase', 'csrfToken', 'assetBase'] as $required) {
        if (!isset($$required) || !is_string($$required) || trim($$required) === '') {
            throw new \InvalidArgumentException("emailsvalidator view requires a non-empty {$required}.");
        }
    }
    // every text of the component, translated here; {count} and {duration} stay for the component to fill in
    $messages = [];
    foreach ([
        'Input', 'Show/hide', 'E-mail addresses', 'One e-mail address per line',
        'Display only e-mails with problems in results', 'Perform DNS check', 'Checking DNS will increase processing time',
        'Perform spoofing check', 'Validate', 'Results', 'E-mail address', 'Has spaces to be trimmed?', 'Is valid?',
        'In line with RFC standard?', 'No RFC warnings?', 'DNS check passed?', 'Spoof check OK?',
        'There were {count} e-mail addresses that failed validation!', 'Checked {count} e-mails in {duration}!',
        'Checking e-mail addresses...', 'Validation request was rejected.', 'Unable to validate the e-mail addresses.',
        'No addresses have problems.', 'Yes', 'No',
    ] as $message) {
        $messages[$message] = __($message);
    }
@endphp
<link rel="stylesheet" href="{{ rtrim($assetBase, '/') }}/emails-validator.css">
<emails-validator
    api-base="{{ $apiBase }}"
    csrf-token="{{ $csrfToken }}"
    asset-base="{{ $assetBase }}"
    display-flash-messages="{{ ($displayFlashMessages ?? true) ? '1' : '0' }}"
    messages="{{ json_encode($messages, JSON_THROW_ON_ERROR) }}"
></emails-validator>
<script src="{{ rtrim($assetBase, '/') }}/emails-validator.js" defer></script>
