<?php
// TaskFlow DB Setup — http://localhost/Assignment-4/setup_db.php
mysqli_report(MYSQLI_REPORT_OFF);  // disable exceptions — use old-style error codes

$host = 'localhost';
$user = 'root';

$passwords = ['', 'root', '1234', 'password', 'admin', 'xampp', '123456'];
$conn = null;
$foundPass = null;

foreach ($passwords as $p) {
    $c = new mysqli();
    $c->init();
    $c->options(MYSQLI_OPT_CONNECT_TIMEOUT, 3);
    @$c->real_connect($host, $user, $p);
    if ($c->connect_errno === 0) {
        $conn = $c;
        $foundPass = $p;
        break;
    }
    @$c->close();
}

echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>TaskFlow DB Setup</title>';
echo '<style>
body{font-family:Consolas,monospace;background:#0f0f1a;color:#e2e8f0;padding:2rem;line-height:1.7}
h2{color:#6366f1} .ok{color:#10b981} .err{color:#ef4444}
pre{background:#1e1e3a;padding:1rem;border-radius:8px;border:1px solid rgba(255,255,255,.1);white-space:pre-wrap}
hr{border:1px solid rgba(255,255,255,.1);margin:1.5rem 0}
</style></head><body>';

echo '<h2>🚀 TaskFlow — Database Setup</h2>';

if (!$conn) {
    echo '<p class="err">❌ MySQL connection failed with all common passwords.</p>';
    echo '<p>Please open <b>XAMPP Control Panel → Shell</b> and run:</p>';
    echo '<pre>mysql -u root</pre>';
    echo '<p>If it needs a password, note it. Then tell me the password so I can update the setup.</p>';
    echo '</body></html>';
    exit;
}

echo '<p class="ok">✅ Connected as <b>root</b>';
echo ($foundPass !== '' ? " — password: <b>$foundPass</b>" : ' — <b>no password</b>');
echo '</p><hr>';

$sqls = [
    'Create database'    => "CREATE DATABASE IF NOT EXISTS mern_auth_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci",
    'Use database'       => "USE mern_auth_db",
    'Create users table' => "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        phone VARCHAR(20),
        password VARCHAR(255) NOT NULL,
        reset_token VARCHAR(255),
        reset_token_expiry DATETIME,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )",
    'Create items table' => "CREATE TABLE IF NOT EXISTS items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        title VARCHAR(255) NOT NULL,
        description TEXT,
        status ENUM('active','pending','completed') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )",
];

foreach ($sqls as $label => $sql) {
    if ($conn->query($sql) === TRUE) {
        echo "<p class='ok'>✅ $label — Done</p>";
    } else {
        echo "<p class='err'>❌ $label — " . $conn->error . "</p>";
    }
}

$conn->select_db('mern_auth_db');
$res = $conn->query("SHOW TABLES");
$tables = [];
while ($row = $res->fetch_array()) { $tables[] = $row[0]; }
echo '<br><p>📦 Tables in <b>mern_auth_db</b>: <b>' . implode(', ', $tables) . '</b></p><hr>';

echo '<h2>⚙️ Your .env file content (copy this):</h2>';
echo '<pre>PORT=5000

DB_HOST=localhost
DB_USER=root
DB_PASSWORD=' . htmlspecialchars($foundPass) . '
DB_NAME=mern_auth_db

JWT_SECRET=mern_auth_super_secret_key_2024
JWT_EXPIRES_IN=1d

EMAIL_USER=your_email@gmail.com
EMAIL_PASS=your_app_password</pre>';

echo '<p class="ok">✅ Database ready! Next: update backend/.env, then run <code>npm run dev</code> in the backend folder.</p>';
$conn->close();
echo '</body></html>';
?>
