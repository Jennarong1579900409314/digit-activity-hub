<?php

function validate_strong_password($password) {
    $minimumError = validate_minimum_password($password);
    if ($minimumError !== null) {
        return $minimumError;
    }

    if (!preg_match('/[a-z]/', (string)$password) || !preg_match('/[A-Z]/', (string)$password)) {
        return 'letter_case';
    }

    return null;
}

function validate_minimum_password($password, $minimumLength = 6) {
    if (strlen((string)$password) < $minimumLength) {
        return 'min_length';
    }

    return null;
}
