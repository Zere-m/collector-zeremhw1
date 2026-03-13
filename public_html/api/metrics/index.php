<?php
// CORS headers to allow other sites on my domain
$origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';
$allowed_domains = [
    'https://reporting.zeremhw1.site', 
    'https://test.zeremhw1.site'
];

//allow requests from trusted sites
if (in_array($origin, $allowed_domains)) {
    header("Access-Control-Allow-Origin: " . $origin);
}

header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

// answer browser's automatic security verification request 
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// PULLS IN SECURE DATABASE CONNECTION!
// $pdo is automatically created and ready to use after this line.
require_once $_SERVER['DOCUMENT_ROOT'] . '/db.php';

try {
    // GET request meaning the dashboard is asking for data
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $stmt = $pdo->query("SELECT * FROM metrics ORDER BY id DESC LIMIT 100");
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        http_response_code(200);
        echo json_encode($data);
        exit();
    }

    // POST meaning the collector is sending data
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $rawJson = file_get_contents("php://input");
        $payload = json_decode($rawJson, true);

        if (!$payload) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "No JSON payload received"]);
            exit();
        }

        $stmt = $pdo->prepare("
            INSERT INTO metrics (session_id, metric_name, metric_data, event_properties, navigator_info, vitals_score) 
            VALUES (:session_id, :metric_name, :metric_data, :event_properties, :navigator_info, :vitals_score)
        ");

        $stmt->execute([
            ':session_id'       => $payload['sessionId'] ?? 'unknown',
            ':metric_name'      => $payload['metricName'] ?? 'unknown',
            ':metric_data'      => isset($payload['data']) ? json_encode($payload['data']) : null,
            ':event_properties' => isset($payload['eventProperties']) ? json_encode($payload['eventProperties']) : null,
            ':navigator_info'   => isset($payload['navigatorInformation']) ? json_encode($payload['navigatorInformation']) : null,
            ':vitals_score'     => $payload['vitalsScore'] ?? null
        ]);
        
        http_response_code(200);
        echo json_encode(["status" => "success"]);
        exit();
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Query Error: " . $e->getMessage()]);
}
?>
