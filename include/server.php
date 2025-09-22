<?php
    require_once __DIR__ . '/../vendor/autoload.php';

    use Workerman\Worker;
    use Workerman\Connection\TcpConnection;

    session_start();

    // Store active connections mapped by userId
    $uidConnections = [];

    /**
     * Filter text to block emails, phone numbers, and URLs
     */
    function filterMessage(string $text): string {
        // Remove emails
        $text = preg_replace('/[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}/i', '[blocked email]', $text);

        // Remove phone numbers (simple pattern for +123456789 or 08012345678)
        $text = preg_replace('/(\+?\d[\d\s\-]{7,})/', '[blocked phone]', $text);

        // Remove URLs
        $text = preg_replace('/https?:\/\/[^\s]+/i', '[blocked url]', $text);

        // Trim and limit length
        $text = substr(trim($text), 0, 500);

        return $text;
    }

    // WebSocket server
    $ws_worker = new Worker("websocket://0.0.0.0:2346");
    $ws_worker->count = 1;

    // When a client connects
    $ws_worker->onConnect = function(TcpConnection $connection) use (&$uidConnections) {
        if (isset($_SESSION['user_id'])) {
            $uid = $_SESSION['user_id'];
            $uidConnections[$uid] = $connection;

            $connection->send(json_encode([
                "type" => "system",
                "message" => "Connected as user $uid"
            ]));
        } else {
            $connection->send(json_encode([
                "type" => "error",
                "message" => "No session found, please login first"
            ]));
            $connection->close();
        }
    };

    // When a message is received
    $ws_worker->onMessage = function(TcpConnection $connection, $data) use (&$uidConnections) {
        $msg = json_decode($data, true);

        if (!$msg) {
            $connection->send(json_encode([
                "type" => "error",
                "message" => "Invalid JSON"
            ]));
            return;
        }

        switch ($msg['type'] ?? '') {
            case 'chat':
                $to   = $msg['to'] ?? null;
                $text = filterMessage($msg['text'] ?? '');
                $from = $_SESSION['user_id'] ?? 'unknown';

                if ($to && isset($uidConnections[$to])) {
                    $uidConnections[$to]->send(json_encode([
                        "type" => "chat",
                        "from" => $from,
                        "text" => $text
                    ]));
                }
                break;

            case 'buy':
                $owner = $msg['owner'] ?? null;
                $from  = $_SESSION['user_id'] ?? 'unknown';

                if ($owner && isset($uidConnections[$owner])) {
                    $uidConnections[$owner]->send(json_encode([
                        "type"    => "buy_click",
                        "from"    => $from,
                        "message" => "User $from clicked buy on your property"
                    ]));
                }
                break;
        }
    };

    // When a client disconnects
    $ws_worker->onClose = function(TcpConnection $connection) use (&$uidConnections) {
        if (isset($_SESSION['user_id'])) {
            unset($uidConnections[$_SESSION['user_id']]);
        }
    };

    // Run the worker
    Worker::runAll();
