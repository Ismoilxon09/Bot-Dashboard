<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Database configuration - BU YERGA O'Z MA'LUMOTLARINGIZNI KIRITING
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'telegram_bot'); // O'z database nomingizni kiriting

// Telegram Bot Token - BU YERGA BOT TOKENINGIZNI KIRITING
define('BOT_TOKEN', 'YOUR_BOT_TOKEN');

// Connect to database
function getDB() {
    static $db = null;
    if ($db === null) {
        $db = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($db->connect_error) {
            die(json_encode(['error' => 'Database connection failed: ' . $db->connect_error]));
        }
        $db->set_charset('utf8mb4');
    }
    return $db;
}

// Get action
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'stats':
        getStats();
        break;
    case 'subscribers':
        getSubscribers();
        break;
    case 'messages':
        getMessages();
        break;
    case 'broadcast':
        sendBroadcast();
        break;
    default:
        echo json_encode(['error' => 'Invalid action']);
}

// Get statistics
function getStats() {
    $db = getDB();
    
    // Jami foydalanuvchilar
    $totalUsers = $db->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
    
    // Bugungi yangi foydalanuvchilar
    $todayUsers = $db->query("SELECT COUNT(*) as count FROM users WHERE DATE(created) = CURDATE()")->fetch_assoc()['count'];
    
    // Jami fikrlar
    $totalMessages = $db->query("SELECT COUNT(*) as count FROM fikr")->fetch_assoc()['count'];
    
    echo json_encode([
        'total_users' => $totalUsers,
        'today_users' => $todayUsers,
        'total_messages' => $totalMessages
    ]);
}

// Get subscribers list
function getSubscribers() {
    $db = getDB();
    
    $result = $db->query("SELECT id, chat_id, username, firstname, 
                          DATE_FORMAT(created, '%d.%m.%Y %H:%i') as created_at 
                          FROM users 
                          ORDER BY created DESC 
                          LIMIT 100");
    
    $subscribers = [];
    while ($row = $result->fetch_assoc()) {
        $subscribers[] = [
            'user_id' => $row['chat_id'],
            'first_name' => $row['firstname'] ?? 'Noma\'lum',
            'last_name' => '',
            'username' => $row['username'] ?? '',
            'created_at' => $row['created_at'],
            'is_active' => 1 // Hamma faol deb hisoblaymiz
        ];
    }
    
    echo json_encode($subscribers);
}

// Get messages from users
function getMessages() {
    $db = getDB();
    
    $result = $db->query("SELECT id, chat_id, username, firstname, comment,
                          DATE_FORMAT(created, '%d.%m.%Y %H:%i') as created_at
                          FROM fikr
                          ORDER BY created DESC 
                          LIMIT 100");
    
    $messages = [];
    while ($row = $result->fetch_assoc()) {
        $messages[] = [
            'first_name' => $row['firstname'] ?? 'Noma\'lum',
            'last_name' => '',
            'username' => $row['username'] ?? '',
            'message_text' => $row['comment'],
            'message_type' => 'text',
            'created_at' => $row['created_at']
        ];
    }
    
    echo json_encode($messages);
}

// Send broadcast message
function sendBroadcast() {
    $input = json_decode(file_get_contents('php://input'), true);
    $text = $input['text'] ?? '';
    $image = $input['image'] ?? '';
    
    if (empty($text)) {
        echo json_encode(['error' => 'Text is required']);
        return;
    }
    
    $db = getDB();
    $result = $db->query("SELECT chat_id FROM users");
    
    $success = 0;
    $failed = 0;
    
    while ($row = $result->fetch_assoc()) {
        if (sendTelegramMessage($row['chat_id'], $text, $image)) {
            $success++;
            usleep(50000); // 50ms kutish (rate limit uchun)
        } else {
            $failed++;
        }
    }
    
    echo json_encode([
        'success' => $success,
        'failed' => $failed
    ]);
}

// Send message via Telegram API
function sendTelegramMessage($chatId, $text, $image = '') {
    if (!empty($image)) {
        $url = "https://api.telegram.org/bot" . BOT_TOKEN . "/sendPhoto";
        $data = [
            'chat_id' => $chatId,
            'photo' => $image,
            'caption' => $text,
            'parse_mode' => 'HTML'
        ];
    } else {
        $url = "https://api.telegram.org/bot" . BOT_TOKEN . "/sendMessage";
        $data = [
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => 'HTML'
        ];
    }
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    
    $result = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return $httpCode == 200 && $result !== false;
}
?>