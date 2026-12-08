<?php
function normalize_phone($phone): string {
    $p = str_replace(' ', '', trim($phone));
    if (strpos($p, '0') === 0) return '+233' . substr($p, 1);
    if (strpos($p, '233') === 0) return '+' . $p;
    return $p;
}

// Returns 'sent', 'failed' or 'dry-run'.
function send_sms($phone, $message): string {
    $to = normalize_phone($phone);
    if (AT_USERNAME === '' || AT_API_KEY === '') {
        file_put_contents(__DIR__ . '/../sms-log.txt', date('c') . " to $to: $message\n", FILE_APPEND);
        return 'dry-run';
    }
    $ch = curl_init('https://api.sandbox.africastalking.com/version1/messaging');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query(['username' => AT_USERNAME, 'to' => $to, 'message' => $message]),
        CURLOPT_HTTPHEADER => ['apiKey: ' . AT_API_KEY, 'Accept: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
    ]);
    curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ($code === 200 || $code === 201) ? 'sent' : 'failed';
}
