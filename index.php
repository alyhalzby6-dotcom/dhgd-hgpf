<?php
// =========================================================
// ملف واحد يحتوي على جميع الثغرات (SQLi, XSS, LFI, RFI, DIR, Redirect)
// =========================================================

// تهيئة قاعدة بيانات SQLite (لثغرة SQL Injection)
$db = new SQLite3(':memory:');
$db->exec("CREATE TABLE users (id INTEGER PRIMARY KEY, username TEXT, password TEXT)");
$db->exec("INSERT INTO users (username, password) VALUES ('admin', 'admin123')");
$db->exec("INSERT INTO users (username, password) VALUES ('user', 'user123')");

// =========================================================
// دوال الثغرات
// =========================================================

// 1. SQL Injection
function sqli($id) {
    global $db;
    $result = $db->query("SELECT * FROM users WHERE id = $id");
    $output = "";
    while ($row = $result->fetchArray()) {
        $output .= "👤 User: " . $row['username'] . " | 🔑 Pass: " . $row['password'] . "<br>";
    }
    return $output ?: "❌ No user found";
}

// 2. XSS
function xss($q) {
    return "You searched for: " . $q;
}

// 3. LFI (Local File Inclusion)
function lfi($page) {
    $file = $page . ".php";
    return file_exists($file) ? "<pre>" . htmlspecialchars(file_get_contents($file)) . "</pre>" : "❌ File not found";
}

// 4. RFI (Remote File Inclusion)
function rfi($page) {
    $content = @file_get_contents($page);
    return $content ? "<pre>" . htmlspecialchars($content) . "</pre>" : "❌ Remote file not found";
}

// 5. Directory Traversal
function dir_traversal($file) {
    return file_exists($file) ? "<pre>" . htmlspecialchars(file_get_contents($file)) . "</pre>" : "❌ File not found";
}

// 6. Open Redirect
function redirect($url) {
    header("Location: $url");
    exit;
}

// =========================================================
// معالج الطلبات
// =========================================================

$action = isset($_GET['action']) ? $_GET['action'] : 'home';
$output = "";
$title = "";

switch($action) {
    case 'sqli':
        $id = isset($_GET['id']) ? $_GET['id'] : '1';
        $output = sqli($id);
        $title = "SQL Injection Test";
        break;
        
    case 'xss':
        $q = isset($_GET['q']) ? $_GET['q'] : 'test';
        $output = xss($q);
        $title = "XSS Test";
        break;
        
    case 'lfi':
        $page = isset($_GET['page']) ? $_GET['page'] : 'config';
        $output = lfi($page);
        $title = "LFI Test";
        break;
        
    case 'rfi':
        $page = isset($_GET['page']) ? $_GET['page'] : 'https://example.com';
        $output = rfi($page);
        $title = "RFI Test";
        break;
        
    case 'dir':
        $file = isset($_GET['file']) ? $_GET['file'] : 'config.txt';
        $output = dir_traversal($file);
        $title = "Directory Traversal Test";
        break;
        
    case 'redirect':
        $url = isset($_GET['url']) ? $_GET['url'] : 'https://google.com';
        redirect($url);
        break;
        
    default:
        $title = "🔓 Vulnerable Test Site";
        $output = "
            <h2>🔥 Welcome to the Vulnerable Test Site</h2>
            <p>اختر ثغرة لتجربتها:</p>
            <ul>
                <li><a href='?action=sqli&id=1'>SQL Injection (id=1)</a></li>
                <li><a href='?action=sqli&id=1%20OR%201=1'>SQL Injection (id=1 OR 1=1)</a></li>
                <li><a href='?action=xss&q=%3Cscript%3Ealert(%22XSS%22)%3C/script%3E'>XSS (alert)</a></li>
                <li><a href='?action=xss&q=%3Cimg%20src=x%20onerror=alert(1)%3E'>XSS (img)</a></li>
                <li><a href='?action=lfi&page=config'>LFI (config.php)</a></li>
                <li><a href='?action=rfi&page=https://raw.githubusercontent.com/BlackGhost/shell.txt'>RFI (shell.txt)</a></li>
                <li><a href='?action=dir&file=../../../../etc/passwd'>Directory Traversal (passwd)</a></li>
                <li><a href='?action=dir&file=..\..\..\..\windows\win.ini'>Directory Traversal (win.ini)</a></li>
                <li><a href='?action=redirect&url=https://evil.com'>Open Redirect (evil.com)</a></li>
            </ul>
            <hr>
            <h3>📄 ملف حساس (config.txt):</h3>
            <pre>
DB_PASSWORD = SuperSecret123!
API_KEY = sk-1234567890abcdef
SECRET_TOKEN = 9876543210xyz
            </pre>
        ";
}

// =========================================================
// عرض الصفحة
// =========================================================
?>
<!DOCTYPE html>
<html>
<head>
    <title><?php echo $title; ?></title>
    <style>
        body { font-family: Arial; background: #0b1a2e; color: #00ff88; padding: 30px; }
        .container { max-width: 900px; margin: auto; background: #111; padding: 25px; border-radius: 12px; border: 1px solid #00ff88; }
        a { color: #00ff88; text-decoration: none; }
        a:hover { text-decoration: underline; }
        .output { background: #1a1a2a; padding: 15px; border-radius: 6px; margin: 10px 0; border-left: 3px solid #00ff88; word-wrap: break-word; }
        ul { list-style: none; padding: 0; }
        li { margin: 6px 0; padding: 5px; background: #0a0a0f; border-radius: 4px; }
        hr { border-color: #00ff88; }
        pre { background: #0a0a0f; padding: 12px; border-radius: 6px; overflow-x: auto; white-space: pre-wrap; }
        .nav { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 15px; }
        .nav a { background: #0a0a0f; padding: 8px 15px; border-radius: 6px; border: 1px solid #00ff88; }
        .nav a:hover { background: #00ff88; color: #0a0a0f; }
        .title { font-size: 28px; text-align: center; }
    </style>
</head>
<body>
    <div class="container">
        <h1 class="title">🔓 <?php echo $title; ?></h1>
        <div class="nav">
            <a href="?action=home">🏠 Home</a>
            <a href="?action=sqli&id=1">SQLi</a>
            <a href="?action=xss&q=test">XSS</a>
            <a href="?action=lfi&page=config">LFI</a>
            <a href="?action=rfi&page=https://example.com">RFI</a>
            <a href="?action=dir&file=config.txt">DIR</a>
            <a href="?action=redirect&url=https://google.com">Redirect</a>
        </div>
        <hr>
        <div class="output">
            <?php echo $output; ?>
        </div>
        <hr>
        <p style="text-align:center; color:#446655;">⚠️ هذا الموقع مخصص للاختبار فقط. جميع الثغرات متعمدة.</p>
    </div>
</body>
</html>