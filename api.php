<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/fetcher.php';
header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['ok'])) {
    http_response_code(401);
    exit(json_encode(['error' => 'Login karo']));
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(['error' => 'POST only']));
}
check_csrf();
session_write_close(); // lambi requests ke dauran session lock na rahe

$action = $_POST['action'] ?? '';
$id = (int)($_POST['id'] ?? 0);

function out(array $a): void
{
    echo json_encode($a, JSON_UNESCAPED_UNICODE);
    exit;
}

function get_lead(int $id): array
{
    $s = db()->prepare("SELECT * FROM leads WHERE id = ?");
    $s->execute([$id]);
    $r = $s->fetch();
    if (!$r) out(['error' => 'Lead nahi mili']);
    return $r;
}

switch ($action) {

    case 'fetch':
        try {
            out(['ok' => true] + run_fetch());
        } catch (Throwable $e) {
            out(['error' => $e->getMessage()]);
        }

    case 'add':
        $name = trim($_POST['name'] ?? '');
        if ($name === '') out(['error' => 'Naam likho']);
        $s = db()->prepare("INSERT OR IGNORE INTO leads (name, type, phone, address) VALUES (?,?,?,?)");
        $s->execute([$name, trim($_POST['type'] ?? ''), trim($_POST['phone'] ?? ''), trim($_POST['address'] ?? '')]);
        out(['ok' => true]);

    case 'status':
        $st = $_POST['status'] ?? '';
        if (!in_array($st, STATUSES, true)) out(['error' => 'Galat status']);
        db()->prepare("UPDATE leads SET status = ? WHERE id = ?")->execute([$st, $id]);
        out(['ok' => true]);

    case 'notes':
        db()->prepare("UPDATE leads SET notes = ? WHERE id = ?")->execute([trim($_POST['notes'] ?? ''), $id]);
        out(['ok' => true]);

    case 'save_pitch':
        db()->prepare("UPDATE leads SET pitch = ? WHERE id = ?")->execute([trim($_POST['pitch'] ?? ''), $id]);
        out(['ok' => true]);

    case 'delete':
        db()->prepare("DELETE FROM leads WHERE id = ?")->execute([$id]);
        out(['ok' => true]);

    case 'pitch':
        $lead = get_lead($id);
        if (GEMINI_API_KEY === 'PASTE_YOUR_GEMINI_API_KEY') out(['error' => 'config.php mein Gemini API key daalo']);

        $facts = "Naam: {$lead['name']}\n"
            . "Type: " . ($lead['type'] ?: 'unknown') . "\n"
            . "Area: " . ($lead['address'] ?: CITY_NAME) . "\n"
            . "Website status: " . ($lead['website_status'] ?: 'pata nahi') . "\n";
        if (!empty($lead['rating']) && (int)$lead['reviews'] > 0) {
            $facts .= "Google rating: {$lead['rating']} ({$lead['reviews']} reviews)\n";
        }

        $prompt = "Tum " . MY_NAME . " ho, " . MY_COMPANY . " (IT company, " . MY_CITY . ") se.\n"
            . "Services: " . MY_SERVICES . ".\n"
            . "Phone: " . MY_PHONE . "\n\n"
            . "Is business ko WhatsApp pe bhejne ke liye ek chhota pitch likho:\n"
            . $facts . "\n"
            . "Rules:\n"
            . "- Hinglish (Roman Hindi) mein, polite aur natural, 70-90 words.\n"
            . "- Type ke hisaab se ek specific fayda batao (hospital: online appointment aur patient trust; school: admission enquiry aur parent communication; coaching: admission leads; nursing home/clinic: Google pe dikhna).\n"
            . "- Sirf upar di gayi baatein use karo. Rating/reviews tabhi likho jab upar diye hon. Koi jhoothi baat, number ya statistic mat banao.\n"
            . "- Dabav ya jhootha urgency nahi. Aakhir mein ek chhota sawaal: kya 10 minute baat ya meeting ho sakti hai?\n"
            . "- Sirf message likho, koi heading ya explanation nahi.";

        $r = http_json(
            'https://generativelanguage.googleapis.com/v1beta/models/' . GEMINI_MODEL . ':generateContent',
            json_encode(['contents' => [['parts' => [['text' => $prompt]]]], 'generationConfig' => ['temperature' => 0.8]]),
            ['Content-Type: application/json', 'x-goog-api-key: ' . GEMINI_API_KEY],
            40
        );
        if ($r['code'] === 0) out(['error' => 'Network error: ' . $r['error']]);
        if ($r['code'] !== 200) out(['error' => 'Gemini error (' . $r['code'] . '): ' . ($r['data']['error']['message'] ?? 'unknown')]);
        $text = trim($r['data']['candidates'][0]['content']['parts'][0]['text'] ?? '');
        if ($text === '') out(['error' => 'AI ne khaali jawab diya, dobara try karo']);

        db()->prepare("UPDATE leads SET pitch = ? WHERE id = ?")->execute([$text, $id]);
        out(['ok' => true, 'pitch' => $text]);

    default:
        out(['error' => 'Unknown action']);
}
