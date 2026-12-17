<?php
/* Shared persistence layer. MySQL is preferred; JSON files keep the app usable
   with PHP's built-in server when MySQL is unavailable. */
const ELISTA_DB_HOST = '127.0.0.1';
const ELISTA_DB_NAME = 'elista_db';
const ELISTA_DB_USER = 'root';
const ELISTA_DB_PASS = '';

function db_pdo(): ?PDO {
    static $pdo = false;
    if ($pdo !== false) return $pdo;
    try {
        $pdo = new PDO('mysql:host='.ELISTA_DB_HOST.';dbname='.ELISTA_DB_NAME.';charset=utf8mb4', ELISTA_DB_USER, ELISTA_DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        db_mysql_schema($pdo);
    } catch (Throwable $e) { $pdo = null; }
    return $pdo;
}

function db_mysql_schema(PDO $pdo): void {
    $tables = [
        'users' => 'CREATE TABLE IF NOT EXISTS users (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120) NOT NULL, username VARCHAR(120) NOT NULL UNIQUE, email VARCHAR(190) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP)',
        'patients' => 'CREATE TABLE IF NOT EXISTS patients (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(160) NOT NULL, type VARCHAR(30) NOT NULL, contact VARCHAR(80) DEFAULT "", address VARCHAR(255) DEFAULT "", next_visit VARCHAR(40) DEFAULT "", archived TINYINT(1) DEFAULT 0, history JSON NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP)',
        'dentists' => 'CREATE TABLE IF NOT EXISTS dentists (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(160) NOT NULL, specialization VARCHAR(160) NOT NULL, contact VARCHAR(80) DEFAULT "", email VARCHAR(190) DEFAULT "", status VARCHAR(30) DEFAULT "active", created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP)',
        'appointments' => 'CREATE TABLE IF NOT EXISTS appointments (id INT AUTO_INCREMENT PRIMARY KEY, patient VARCHAR(160) NOT NULL, type VARCHAR(30) NOT NULL, service VARCHAR(160) NOT NULL, datetime VARCHAR(40) NOT NULL, status VARCHAR(30) DEFAULT "pending", created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP)',
        'services' => 'CREATE TABLE IF NOT EXISTS services (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(160) NOT NULL, description TEXT NOT NULL, price VARCHAR(40) DEFAULT "", category VARCHAR(160) NOT NULL, archived TINYINT(1) DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP)'
    ];
    foreach ($tables as $sql) $pdo->exec($sql);
    $count = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE username='Admin'")->fetchColumn();
    if (!$count) {
        $s = $pdo->prepare('INSERT INTO users (name, username, email, password_hash) VALUES (?, ?, ?, ?)');
        $s->execute(['Admin', 'Admin', 'Admin', password_hash('1234', PASSWORD_DEFAULT)]);
    }
}

function json_path(string $table): string { return __DIR__.'/data/'.$table.'.json'; }
function json_defaults(string $table): array {
    $defaults = [
        'users' => [['id'=>1,'name'=>'Admin','username'=>'Admin','email'=>'Admin','password_hash'=>password_hash('1234', PASSWORD_DEFAULT)]],
        'patients' => [
            ['id'=>1,'name'=>'Mariel Quinez','type'=>'new','next_visit'=>'','contact'=>'09171234567','address'=>'123 Main St','archived'=>false,'history'=>[]],
            ['id'=>2,'name'=>'James Gonzales','type'=>'existing','next_visit'=>'','contact'=>'09179876543','address'=>'456 Elm St','archived'=>false,'history'=>['2024-12-15: Root canal']],
            ['id'=>3,'name'=>'Paul Parohinog','type'=>'active','next_visit'=>'','contact'=>'09171231234','address'=>'789 Oak St','archived'=>false,'history'=>['2025-05-01: Braces fitted','2025-06-01: Adjustment']],
            ['id'=>4,'name'=>'Francine Murro','type'=>'follow','next_visit'=>'','contact'=>'09175678901','address'=>'321 Pine St','archived'=>false,'history'=>['2025-04-10: Tooth extraction']]
        ],
        'dentists' => [
            ['id'=>1,'name'=>'Dr. Joy F. Bernabe','specialization'=>'General Dentistry','contact'=>'09171234567','email'=>'joy@example.com','status'=>'active'],
            ['id'=>2,'name'=>'Dr. Anna Cruz','specialization'=>'Orthodontics','contact'=>'09179876543','email'=>'anna@example.com','status'=>'active'],
            ['id'=>3,'name'=>'Dr. Mark Reyes','specialization'=>'Pediatric Dentistry','contact'=>'09177654321','email'=>'mark@example.com','status'=>'active'],
            ['id'=>4,'name'=>'Dr. Lisa Santos','specialization'=>'Cosmetic Dentistry','contact'=>'09171239876','email'=>'lisa@example.com','status'=>'archived']
        ],
        'appointments' => [
            ['id'=>1,'patient'=>'Mariel Quinez','type'=>'new','service'=>'Teeth Cleaning','datetime'=>'2025-11-25 09:30:00','status'=>'pending'],
            ['id'=>2,'patient'=>'James Gonzales','type'=>'existing','service'=>'Cavity Filling','datetime'=>'2025-11-26 11:00:00','status'=>'pending'],
            ['id'=>3,'patient'=>'Paul Parohinor','type'=>'active','service'=>'Braces Adjustment','datetime'=>'2025-11-28 14:00:00','status'=>'pending'],
            ['id'=>4,'patient'=>'Francine Murro','type'=>'follow-up','service'=>'Post-extraction Check','datetime'=>'2025-11-29 10:00:00','status'=>'pending']
        ],
        'services' => [
            ['id'=>1,'name'=>'Teeth Cleaning','description'=>'Professional cleaning','price'=>'','category'=>'Preventive Care','archived'=>false],
            ['id'=>2,'name'=>'Cavity Filling','description'=>'Restorative filling','price'=>'','category'=>'Restorative Dentistry','archived'=>false],
            ['id'=>3,'name'=>'Braces Adjustment','description'=>'Orthodontic adjustment','price'=>'','category'=>'Orthodontics','archived'=>false],
            ['id'=>4,'name'=>'Post-extraction Check','description'=>'Follow-up examination','price'=>'','category'=>'General Dentistry','archived'=>false]
        ]
    ];
    return $defaults[$table] ?? [];
}
function json_all(string $table): array {
    $path = json_path($table); $dir = dirname($path);
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    if (!file_exists($path)) json_write($table, json_defaults($table));
    $data = json_decode((string)file_get_contents($path), true);
    return is_array($data) ? $data : [];
}
function json_write(string $table, array $rows): bool {
    $path = json_path($table); if (!is_dir(dirname($path))) mkdir(dirname($path), 0775, true);
    $fp = fopen($path, 'c+'); if (!$fp) return false; flock($fp, LOCK_EX); ftruncate($fp, 0); rewind($fp); fwrite($fp, json_encode(array_values($rows), JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)); fflush($fp); flock($fp, LOCK_UN); fclose($fp); return true;
}
function records_all(string $table): array {
    $pdo = db_pdo();
    if ($pdo) { $allowed = ['users','patients','dentists','appointments','services']; if (!in_array($table,$allowed,true)) return []; $rows = $pdo->query("SELECT * FROM `$table`")->fetchAll(); foreach ($rows as &$r) { if ($table==='patients') $r['history']=json_decode($r['history'] ?: '[]', true); if (isset($r['archived'])) $r['archived']=(bool)$r['archived']; } return $rows; }
    return json_all($table);
}
function record_find(string $table, int $id): ?array { foreach (records_all($table) as $r) if ((int)$r['id']===$id) return $r; return null; }
function record_insert(string $table, array $row): int {
    $pdo=db_pdo(); if ($pdo) { $cols=array_keys($row); $vals=array_map(fn($c)=>$c==='history'?json_encode($row[$c]):$row[$c],$cols); $q=$pdo->prepare('INSERT INTO `'.$table.'` (`'.implode('`,`',$cols).'`) VALUES ('.implode(',',array_fill(0,count($cols),'?')).')'); $q->execute($vals); return (int)$pdo->lastInsertId(); }
    $rows=json_all($table); $row['id']=count($rows)?max(array_map(fn($r)=>(int)$r['id'],$rows))+1:1; $rows[]=$row; json_write($table,$rows); return $row['id'];
}
function record_update(string $table, int $id, array $fields): bool {
    $pdo=db_pdo(); if ($pdo) { $sets=[];$vals=[]; foreach($fields as $k=>$v){$sets[]="`$k`=?";$vals[]=$k==='history'?json_encode($v):$v;} $vals[]=$id; $q=$pdo->prepare('UPDATE `'.$table.'` SET '.implode(',',$sets).' WHERE id=?'); $q->execute($vals); return $q->rowCount()>0; }
    $rows=json_all($table);$ok=false;foreach($rows as &$r)if((int)$r['id']===$id){$r=array_merge($r,$fields);$ok=true;}if($ok)json_write($table,$rows);return $ok;
}
function record_delete(string $table, int $id): bool { $pdo=db_pdo(); if($pdo){$q=$pdo->prepare("DELETE FROM `$table` WHERE id=?");$q->execute([$id]);return $q->rowCount()>0;} $rows=array_values(array_filter(json_all($table),fn($r)=>(int)$r['id']!==$id));json_write($table,$rows);return true; }
function find_user(string $identity): ?array { foreach(records_all('users') as $u) if(strtolower($u['username'])===strtolower($identity)||strtolower($u['email'])===strtolower($identity)) return $u; return null; }
