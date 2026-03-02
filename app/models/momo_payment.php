<?php
// momo_payment.php
require_once __DIR__ . '/helper_momo.php';

function processMoMoPayment($total, $donHangId, $config) {
    $momo_endpoint = $config['momo']['endpoint'];
    $partnerCode = $config['momo']['partnerCode'];
    $accessKey = $config['momo']['accessKey'];
    $secretKey = $config['momo']['secretKey'];
    $redirectUrl = $config['momo']['redirectUrl'];
    $ipnUrl = $config['momo']['ipnUrl'];
    $orderInfo = "Thanh toán đơn hàng #$donHangId";
    $amount = (int)$total;
    $orderId = $donHangId . "_" . time();
    $requestId = (string)time();
    $extraData = base64_encode("order_id=$donHangId");

    $rawHash = "accessKey=$accessKey&amount=$amount&extraData=$extraData&ipnUrl=$ipnUrl&orderId=$orderId&orderInfo=$orderInfo&partnerCode=$partnerCode&redirectUrl=$redirectUrl&requestId=$requestId&requestType=payWithATM";
    $signature = hash_hmac("sha256", $rawHash, $secretKey);

    $data = [
        'partnerCode' => $partnerCode,
        'partnerName' => "VinFast",
        'storeId' => "Store1",
        'requestId' => $requestId,
        'amount' => $amount,
        'orderId' => $orderId,
        'orderInfo' => $orderInfo,
        'redirectUrl' => $redirectUrl,
        'ipnUrl' => $ipnUrl,
        'lang' => 'vi',
        'extraData' => $extraData,
        'requestType' => 'payWithATM',
        'signature' => $signature
    ];

    // Use helper function to make POST request
    $response = execPostRequest($momo_endpoint, $data);

    if ($response === false) {
        error_log("MoMo API call failed - execPostRequest returned false");
        return [
            'success' => false,
            'message' => 'Không thể kết nối với MoMo'
        ];
    }

    // Log response for debugging
    file_put_contents(__DIR__ . '/../../momo_response.log', $response . PHP_EOL, FILE_APPEND);
    
    $result = json_decode($response, true);
    
    if (!$result) {
        error_log("MoMo API response invalid JSON: " . $response);
        return [
            'success' => false,
            'message' => 'Phản hồi từ MoMo không hợp lệ'
        ];
    }
    
    file_put_contents(__DIR__ . '/../../momo_result.log', print_r($result, true) . PHP_EOL, FILE_APPEND);

    if (isset($result['payUrl'])) {
        return [
            'success' => true,
            'momo_url' => $result['payUrl'],
            'message' => "Vui lòng quét mã QR để thanh toán qua MoMo."
        ];
    } else {
        $errorMsg = $result['message'] ?? 'Không xác định';
        error_log("MoMo Error: " . $errorMsg . " | Raw Response: " . $response);
        return [
            'success' => false,
            'message' => "Lỗi MoMo: " . $errorMsg
        ];
    }
}