<?php
/**
 * คลาสสำหรับช่วยส่ง Push Notification ผ่าน OneSignal
 */
class OneSignalHelper {
    // 1. นำ App ID และ REST API Key จากเว็บ OneSignal มาใส่ตรงนี้
    private $appId = '3089e4d0-060c-409b-a475-1547a836fba3';
    private $restApiKey = 'YOUR_ONESIGNAL_REST_API_KEY_HERE';

    /**
     * ส่งแจ้งเตือนหานักศึกษาทุกคนที่เปิดรับการแจ้งเตือน
     */
    public function sendToAll($title, $message) {
        $content = ["en" => $message, "th" => $message];
        $headings = ["en" => $title, "th" => $title];

        $fields = [
            'app_id' => $this->appId,
            'included_segments' => ['Subscribed Users'], // ส่งหาทุกคน
            'contents' => $content,
            'headings' => $headings
        ];

        return $this->sendRequest($fields);
    }

    /**
     * ส่งแจ้งเตือนหาคนใดคนหนึ่ง (ส่งเฉพาะบุคคล)
     */
    public function sendToUser($userId, $title, $message) {
        $content = ["en" => $message, "th" => $message];
        $headings = ["en" => $title, "th" => $title];

        $fields = [
            'app_id' => $this->appId,
            'include_external_user_ids' => [(string)$userId], // เล็งเป้าเฉพาะ User ID
            'contents' => $content,
            'headings' => $headings
        ];

        return $this->sendRequest($fields);
    }

    private function sendRequest($fields) {
        if (empty($this->restApiKey) || $this->restApiKey === 'YOUR_ONESIGNAL_REST_API_KEY_HERE') {
            return false;
        }
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://onesignal.com/api/v1/notifications");
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json; charset=utf-8',
            'Authorization: Basic ' . $this->restApiKey
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        curl_setopt($ch, CURLOPT_POST, TRUE);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($fields));
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 1);
        curl_setopt($ch, CURLOPT_TIMEOUT, 2);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, TRUE);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        $bundledCa = __DIR__ . '/../config/cacert.pem';
        if (@is_file($bundledCa) && @is_readable($bundledCa)) {
            curl_setopt($ch, CURLOPT_CAINFO, $bundledCa);
        } elseif (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA') && empty(ini_get('curl.cainfo')) && empty(ini_get('openssl.cafile'))) {
            curl_setopt($ch, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA);
        } elseif (PHP_OS_FAMILY !== 'Windows' && empty(ini_get('curl.cainfo')) && empty(ini_get('openssl.cafile'))) {
            foreach (['/etc/ssl/certs/ca-certificates.crt', '/etc/pki/tls/certs/ca-bundle.crt', '/etc/ssl/ca-bundle.pem'] as $caPath) {
                if (@is_readable($caPath)) {
                    curl_setopt($ch, CURLOPT_CAINFO, $caPath);
                    break;
                }
            }
        }

        $response = curl_exec($ch);
        curl_close($ch);

        return $response;
    }
}
?>
