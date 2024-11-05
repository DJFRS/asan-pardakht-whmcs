<?php
function asanpardakhtfrs_config()
{
	$configarray = array(
		"FriendlyName" => array("Type" => "System", "Value" => "درگاه آسان پرداخت"),
		"usr" => array("FriendlyName" => "Username", "Type" => "text", "Size" => "50",),
		"pwd" => array("FriendlyName" => "Password", "Type" => "text", "Size" => "50",),
		"MerchantId" => array("FriendlyName" => "MerchantId", "Type" => "text", "Size" => "50",),
		"MerchantConfigurationId" => array("FriendlyName" => "MerchantConfigurationId", "Type" => "text", "Size" => "50",),
	);
	return $configarray;
}
function getTime()
{
	$curl = curl_init();
	curl_setopt_array($curl, array(
		CURLOPT_URL => 'https://ipgrest.asanpardakht.ir/v1/Time',
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_ENCODING => '',
		CURLOPT_MAXREDIRS => 10,
		CURLOPT_TIMEOUT => 0,
		CURLOPT_FOLLOWLOCATION => true,
		CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
		CURLOPT_CUSTOMREQUEST => 'GET',
	));
	$response = curl_exec($curl);
	curl_close($curl);
	$response = str_replace('"', "", $response);
	$response = str_replace('"', "", $response);
	return $response;
}
function asanpardakhtfrs_link($params)
{
	$usr = $params["usr"];
	$pwd = $params["pwd"];
	$MerchantId = $params["MerchantId"];
	$MerchantConfigurationId = $params["MerchantConfigurationId"];
	$invoiceid = $params['invoiceid'];
	$description = $params["description"];
	$amount = $params['amount']; # Format: ##.##
	$amount = strtok($amount, '.');
	$callBackUrl = ($params['systemurl'] . '/modules/gateways/callback/asanpardakhtfrs.php?invoiceid=' . $invoiceid);
	$currentTime = getTime();
	$date = (new DateTime())->getTimestamp();
	logger($currentTime);
	$curl = curl_init();
	curl_setopt_array($curl, array(
		CURLOPT_URL => 'https://ipgrest.asanpardakht.ir/v1/Token',
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_ENCODING => '',
		CURLOPT_MAXREDIRS => 10,
		CURLOPT_TIMEOUT => 0,
		CURLOPT_FOLLOWLOCATION => true,
		CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
		CURLOPT_CUSTOMREQUEST => 'POST',
		CURLOPT_POSTFIELDS => '{
    "serviceTypeId": 1,
    "localInvoiceId": ' . $date . ' ,
    "amountInRials": ' . $amount . ',
    "localDate": "' . $currentTime . '",
    "callbackURL": "' . $callBackUrl . '",
    "paymentId": "0",
    "settlementPortions": [],
    "merchantConfigurationId": ' . $MerchantConfigurationId . '
}',
		CURLOPT_HTTPHEADER => array(
			'usr: ' . $usr,
			'pwd: ' . $pwd,
			'Content-Type: application/json'
		),
	));
	$response = curl_exec($curl);
	curl_close($curl);
	// return $response;
	@session_start();
	$_SESSION['token'] = $response;
	$token = $response;
	$code =  '<form method="post" action="https://asan.shaparak.ir" enctype="multipart/form-data"   >
										<input type="hidden"  name="RefID" value=' . $token . ' />
										<input type="submit" name="pay" value="پرداخت" />
									</form>';
	return $code;
}
function logger($response)
{
	$serializedArray = json_encode($response);
	$message = $serializedArray;
	$logFile = __DIR__ . '/custom_log.json';
	$current = $message;
	file_put_contents($logFile, $current);
}
