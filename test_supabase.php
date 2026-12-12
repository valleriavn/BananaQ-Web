
<?php

define("BANANAQ_APP", true);
require_once __DIR__ . "/config/supabase.php";

$tables = [
    "user_sessions",
    "scans",
    "feedback"
];

foreach ($tables as $table) {

    $url = SUPABASE_REST_URL . "/" . $table . "?select=*&limit=5";

    $curl = curl_init($url);

    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            "apikey: " . SUPABASE_KEY,
            "Authorization: Bearer " . SUPABASE_KEY,
            "Accept: application/json"
        ],
        CURLOPT_TIMEOUT => 20
    ]);

    $response = curl_exec($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $error = curl_error($curl);

    if ($response === false) {
        echo "<h3>" . htmlspecialchars($table) . "</h3>";
        echo "Connection error: " . htmlspecialchars($error);
        continue;
    }

    $records = json_decode($response, true);

    echo "<h3>" . htmlspecialchars($table) . "</h3>";

    if ($httpCode === 200 && is_array($records)) {
        echo "Access successful!<br>";
        echo "Records retrieved: " . count($records);
    } else {
        echo "Request failed. HTTP Status: " . $httpCode;
        echo "<pre>" . htmlspecialchars($response) . "</pre>";
    }

    echo "<hr>";
}

?>
