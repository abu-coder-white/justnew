<?php
// ==== Telegram Italy Bot (PHP + JSON storage) ====
// InfinityFree uchun moslangan (session o‘rniga JSON fayl)

// === SETTINGS ===
$BOT_TOKEN = "7725093392:AAGCZj2DIQtOi6kFwjnf5E06if0XR37MSWA";
$ADMIN_ID = "2067201732";
$API_URL = "https://api.telegram.org/bot$BOT_TOKEN/";
$DATA_FILE = __DIR__ . "/users.json"; // ma’lumotlar shu yerga yoziladi

// === Helper: JSON o‘qish / yozish ===
function readData() {
    global $DATA_FILE;
    if (!file_exists($DATA_FILE)) return [];
    $json = file_get_contents($DATA_FILE);
    return json_decode($json, true) ?: [];
}

function writeData($data) {
    global $DATA_FILE;
    file_put_contents($DATA_FILE, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

// === Helper: sendMessage ===
function sendMessage($chat_id, $text, $keyboard = null) {
    global $API_URL;
    $payload = [
        'chat_id' => $chat_id,
        'text' => $text,
        'parse_mode' => 'HTML'
    ];
    if ($keyboard) $payload['reply_markup'] = json_encode($keyboard);
    file_get_contents($API_URL . "sendMessage?" . http_build_query($payload));
}

// === Update olish ===
$content = file_get_contents("php://input");
file_put_contents("log.txt", $content . PHP_EOL, FILE_APPEND); // kelgan update’ni yozib borish
$update = json_decode($content, true);
if (!$update) exit;

$chat_id = $update['message']['chat']['id'] ?? null;
$text = trim($update['message']['text'] ?? '');
$username = $update['message']['from']['username'] ?? '';
$user_id = $update['message']['from']['id'] ?? '';

$data = readData();
if (!isset($data[$user_id])) $data[$user_id] = [];
$step = $data[$user_id]['step'] ?? '';

// === /start ===
if ($text == "/start") {
    $keyboard = [
        "keyboard" => [
            [["text" => "📝 Ro'yxatdan o'tish / Register"]]
        ],
        "resize_keyboard" => true
    ];
    sendMessage($chat_id, "Assalomu alaykum, @" . ($username ?: "foydalanuvchi") . " 🙂\n\nTanlang:", $keyboard);
    $data[$user_id]['step'] = 'start';
    writeData($data);
    exit;
}

// === Step 1: Registration ===
if ($text == "📝 Ro'yxatdan o'tish / Register") {
    sendMessage($chat_id, "Iltimos, ism va familyangizni kiriting!");
    $data[$user_id]['step'] = 'name';
    writeData($data);
    exit;
}

// === Step 2: Name ===
if ($step == 'name') {
    $data[$user_id]['name'] = $text;
    $data[$user_id]['step'] = 'birth';
    sendMessage($chat_id, "Tug'ilgan sana (kun-oy-yil) ni kiriting!");
    writeData($data);
    exit;
}

// === Step 3: Birth ===
if ($step == 'birth') {
    $data[$user_id]['birth'] = $text;
    $data[$user_id]['step'] = 'phone';
    $keyboard = [
        "keyboard" => [
            [["text" => "📱 Telefon raqamni yuborish", "request_contact" => true]]
        ],
        "resize_keyboard" => true
    ];
    sendMessage($chat_id, "Telefon raqamingizni yuboring yoki kiriting (+998...)", $keyboard);
    writeData($data);
    exit;
}

// === Step 4: Phone ===
if ($step == 'phone') {
    $phone = $update['message']['contact']['phone_number'] ?? $text;
    $data[$user_id]['phone'] = $phone;
    $data[$user_id]['step'] = 'degree';
    $keyboard = [
        "keyboard" => [
            [["text" => "🎓 Bachelor's"], ["text" => "🎓 Master's"]]
        ],
        "resize_keyboard" => true
    ];
    sendMessage($chat_id, "Qaysi darajada o‘qimoqchisiz?", $keyboard);
    writeData($data);
    exit;
}

// === Step 5: IELTS ===
if ($step == 'degree') {
    $data[$user_id]['degree'] = $text;
    $data[$user_id]['step'] = 'ielts';
    sendMessage($chat_id, "IELTS balingiz nechchi?");
    writeData($data);
    exit;
}

// === Step 6: Confirm ===
if ($step == 'ielts') {
    $data[$user_id]['ielts'] = $text;
    $data[$user_id]['step'] = 'confirm';
    $info = $data[$user_id];

    $confirm = "Tasdiqlang:\n\n"
        . "👤 Ism: {$info['name']}\n"
        . "🎂 Tug‘ilgan sana: {$info['birth']}\n"
        . "📞 Tel: {$info['phone']}\n"
        . "🎓 Daraja: {$info['degree']}\n"
        . "🧾 IELTS: {$info['ielts']}";
    $keyboard = [
        "keyboard" => [
            [["text" => "✅ Tasdiqlash / Confirm"]]
        ],
        "resize_keyboard" => true
    ];
    sendMessage($chat_id, $confirm, $keyboard);
    writeData($data);
    exit;
}

// === Step 7: Final confirm ===
if (strpos($text, "Tasdiqlash") !== false) {
    $info = $data[$user_id] ?? [];
    if (!$info) {
        sendMessage($chat_id, "Avval /start buyrug‘ini yuboring.");
        exit;
    }

    $score = floatval($info['ielts']);
    if ($score >= 5.5) {
        sendMessage($chat_id, "✅ Rahmat! Siz bizning talablarimizga to‘g‘ri kelasiz.");
        $admin_text = "📩 Yangi ro‘yxatdan o‘tuvchi:\n\n"
            . "👤 Ism: {$info['name']}\n"
            . "🎂 Tug‘ilgan sana: {$info['birth']}\n"
            . "📞 Tel: {$info['phone']}\n"
            . "🎓 Daraja: {$info['degree']}\n"
            . "🧾 IELTS: {$info['ielts']}\n"
            . "👤 Telegram: @$username";
        file_get_contents($API_URL . "sendMessage?chat_id=$GLOBALS[ADMIN_ID]&text=" . urlencode($admin_text));
    } else {
        sendMessage($chat_id, "😔 Afsus, IELTS 5.5 dan past. Qabul qilinmaydi.");
    }

    unset($data[$user_id]);
    writeData($data);
    exit;
}
?>
