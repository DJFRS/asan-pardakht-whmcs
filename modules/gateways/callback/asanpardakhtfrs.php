<?php
if (file_exists("../../../dbconnect.php")) {
	include("../../../dbconnect.php");
} else {
	include("../../../init.php");
}
include("../../../includes/functions.php");
include("../../../includes/gatewayfunctions.php");
include("../../../includes/invoicefunctions.php");

$gatewayModuleName = basename(__FILE__, '.php');
$gatewayParams = getGatewayVariables($gatewayModuleName);
if (!$gatewayParams['type']) {
	die("Module Not Activated");
}
$invoiceid = $_GET['invoiceid'];
$invoiceid = checkCbInvoiceID($invoiceid, $GATEWAY["name"]);
$results = select_query("tblinvoices", "", array("id" => $invoiceid));
$data = mysql_fetch_array($results);
$db_amount = strtok($data['total'], '.');


if (isset($_POST['PayGateTranID'])) {
	$PayGateTranID = $_POST['PayGateTranID'];
	$fee = $_POST['<MerchantShaparakFee></MerchantShaparakFee>'];
	checkCbTransID($PayGateTranID);
	$curl = curl_init();
	curl_setopt_array($curl, array(
		CURLOPT_URL => 'https://ipgrest.asanpardakht.ir/v1/Verify',
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_ENCODING => '',
		CURLOPT_MAXREDIRS => 10,
		CURLOPT_TIMEOUT => 0,
		CURLOPT_FOLLOWLOCATION => true,
		CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
		CURLOPT_CUSTOMREQUEST => 'POST',
		CURLOPT_POSTFIELDS => '{
  "merchantConfigurationId": ' . $gatewayParams['MerchantConfigurationId'] . ',
  "payGateTranId": ' . $PayGateTranID . '
}',
		CURLOPT_HTTPHEADER => array(
			'usr: ' . $gatewayParams["usr"],
			'pwd: ' . $gatewayParams["pwd"],
			'Content-Type: application/json'
		),
	));

	$response = curl_exec($curl);
	$response = json_decode($response, JSON_OBJECT_AS_ARRAY);
	curl_close($curl);
	if (isset($response['error'])) {
		if ($response['error']['code'] === 1024) {
			$url = $CONFIG['SystemURL'] . '/viewinvoice.php?id=' . $invoiceid;
			Header('Location: ' . $CONFIG['SystemURL'] . '/viewinvoice.php?id=' . $invoiceid);
			die("<script>window.location='$url';</script>");
		}
	} else {
		addInvoicePayment($invoiceid, $PayGateTranID, $db_amount, $fee, $gatewayModuleName); # Apply Payment to Invoice: invoiceid,  transactionid, amount paid, fees, modulename
		logTransaction($gatewayModuleName, $_POST, "Successful");
		$url = $CONFIG['SystemURL'] . '/viewinvoice.php?id=' . $invoiceid;
		Header('Location: ' . $CONFIG['SystemURL'] . '/viewinvoice.php?id=' . $invoiceid);
		die("<script>window.location='$url';</script>");
	}
} else {
	logTransaction($gatewayModuleName, 0, "Unsuccessful");
	$url = $CONFIG['SystemURL'] . '/viewinvoice.php?id=' . $invoiceid;
	Header('Location: ' . $CONFIG['SystemURL'] . '/viewinvoice.php?id=' . $invoiceid);
	die("<script>window.location='$url';</script>");
}
