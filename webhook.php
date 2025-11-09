<?php
// Telegram Bot Webhook Handler - Sizning jadvallaringiz bilan

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'telegram_bot'); // O'z database nomingizni kiriting
define('BOT_TOKEN', 'YOUR_BOT_TOKEN'); // Bot tokeningizni kiriting

// Get webhook data
$content = file_get_contents('php://input');
$update = json_decode($content, true);

if (!$update) {
    exit;
}

// Database connection
$db = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$db->set_charset('utf8mb4');

// Process update
if (isset($update['message'])) {
    $message = $update['message'];
    $chatId = $message['chat']['id'];
    $firstName = $message['from']['first_name'] ?? '';
    $username = $message['from']['username'] ?? '';
    $text = $message['text'] ?? '';
    
    // Save or update user
    saveUser($db, $chatId, $firstName, $username);
    
    // Handle commands
    if (strpos($text, '/start') === 0) {
        handleStart($chatId, $firstName);
    } elseif (strpos($text, '/help') === 0) {
        handleHelp($chatId);
    } elseif (strpos($text, '/stats') === 0) {
        handleStats($chatId, $db);
    } else {
        // Save user message/comment to fikr table
        if (!empty($text)) {
            saveFikr($db, $chatId, $username, $firstName, $text);
        }
        
        // Echo response
        sendMessage($chatId, "✅ Sizning fikringiz qabul qilindi!\n\nRahmat, {$firstName}!");
    }
}

// Save user to database
function saveUser($db, $chatId, $firstName, $username) {
    // Check if user exists
    $stmt = $db->prepare("SELECT id FROM users WHERE chat_id = ?");
    $stmt->bind_param('i', $chatId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 0) {
        // Insert new user
        $stmt = $db->prepare("INSERT INTO users (chat_id, username, firstname, created) VALUES (?, ?, ?, NOW())");
        $stmt->bind_param('iss', $chatId, $username, $firstName);
        $stmt->execute();
    } else {
        // Update existing user
        $stmt = $db->prepare("UPDATE users SET username = ?, firstname = ? WHERE chat_id = ?");
        $stmt->bind_param('ssi', $username, $firstName, $chatId);
        $stmt->execute();
    }
    
    $stmt->close();
}

// Save fikr (comment) to database
function saveFikr($db, $chatId, $username, $firstName, $comment) {
    $stmt = $db->prepare("INSERT INTO fikr (chat_id, username, firstname, comment, created) VALUES (?, ?, ?, ?, NOW())");
    $stmt->bind_param('isss', $chatId, $username, $firstName, $comment);
    $stmt->execute();
    $stmt->close();
}

// Handle /start command
function handleStart($chatId, $firstName) {
    $welcomeText = "👋 Assalomu alaykum, {$firstName}!\n\n";
    $welcomeText .= "Botimizga xush kelibsiz!\n\n";
    $welcomeText .= "📝 <b>Buyruqlar:</b>\n";
    $welcomeText .= "/help - Yordam\n";
    $welcomeText .= "/stats - Statistika\n\n";
    $welcomeText .= "💬 Menga o'z fikringizni yuboring, biz uni ko'rib chiqamiz!";
    
    sendMessage($chatId, $welcomeText);
}

// Handle /help command
function handleHelp($chatId) {
    $helpText = "ℹ️ <b>Yordam</b>\n\n";
    $helpText .= "Siz menga o'z fikr va mulohazalaringizni yuborishingiz mumkin.\n\n";
    $helpText .= "<b>Mavjud buyruqlar:</b>\n";
    $helpText .= "/start - Botni ishga tushirish\n";
    $helpText .= "/help - Yordam olish\n";
    $helpText .= "/stats - Bot statistikasi\n\n";
    $helpText .= "📨 Barcha fikrlaringiz admin tomonidan ko'rib chiqiladi!";
    
    sendMessage($chatId, $helpText);
}

// Handle /stats command
function handleStats($chatId, $db) {
    $totalUsers = $db->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
    $totalFikr = $db->query("SELECT COUNT(*) as count FROM fikr")->fetch_assoc()['count'];
    $todayFikr = $db->query("SELECT COUNT(*) as count FROM fikr WHERE DATE(created) = CURDATE()")->fetch_assoc()['count'];
    
    $statsText = "📊 <b>Bot Statistikasi</b>\n\n";
    $statsText .= "👥 Jami foydalanuvchilar: <b>{$totalUsers}</b>\n";
    $statsText .= "💬 Jami fikrlar: <b>{$totalFikr}</b>\n";
    $statsText .= "📝 Bugungi fikrlar: <b>{$todayFikr}</b>";
    
    sendMessage($chatId, $statsText);
}

// Send message to Telegram
function sendMessage($chatId, $text, $parseMode = 'HTML') {
    $url = "https://api.telegram.org/bot" . BOT_TOKEN . "/sendMessage";
    
    $data = [
        'chat_id' => $chatId,
        'text' => $text,
        'parse_mode' => $parseMode
    ];
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    
    curl_exec($ch);
    curl_close($ch);
}

$db->close();
?>