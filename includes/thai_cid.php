<?php

function validate_thai_cid($cid)
{
    $cid = trim((string)$cid);
    if (!is_plain_thai_cid($cid)) {
        return 'format';
    }

    $sum = 0;
    for ($i = 0; $i < 12; $i++) {
        $sum += (int)$cid[$i] * (13 - $i);
    }

    if ((11 - ($sum % 11)) % 10 !== (int)$cid[12]) {
        return 'checksum';
    }

    return null;
}

function is_plain_thai_cid($cid)
{
    $cid = trim((string)$cid);
    return strlen($cid) === 13 && ctype_digit($cid);
}

function is_exchange_student_status($status)
{
    $status = trim((string)$status);
    return strpos($status, 'แลกเปลี่ยน') !== false || stripos($status, 'exchange') !== false;
}

function is_exchange_student_document($documentId)
{
    $documentId = trim((string)$documentId);
    return (bool)preg_match('/^(?=.*[A-Za-z])[A-Za-z0-9][A-Za-z0-9\-\/]{3,31}$/', $documentId);
}

function normalize_nationality_type($nationalityType)
{
    $nationalityType = strtolower(trim((string)$nationalityType));
    if (in_array($nationalityType, ['foreign', 'foreigner'], true)) {
        return 'foreign';
    }
    if (in_array($nationalityType, ['thai', 'th'], true)) {
        return 'thai';
    }
    if (strpos($nationalityType, 'ต่างชาติ') !== false || stripos($nationalityType, 'foreign') !== false) {
        return 'foreign';
    }
    return 'thai';
}

function infer_nationality_type($documentId, $status = '')
{
    if (is_exchange_student_document($documentId) || is_exchange_student_status($status)) {
        return 'foreign';
    }
    return 'thai';
}
