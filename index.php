<?php
declare(strict_types=1);
session_start();

/** InvenTienda: prototipo académico de inventario y ventas, organizado con POO. */
final class Database {
    private PDO $pdo;
    public function __construct(string $file) {
        $this->pdo = new PDO('sqlite:' . $file, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        $this->pdo->exec('PRAGMA foreign_keys = ON');
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS users(id INTEGER PRIMARY KEY, username TEXT UNIQUE, password TEXT, role TEXT)');
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS products(id INTEGER PRIMARY KEY, code TEXT UNIQUE, name TEXT, category TEXT, price REAL, stock INTEGER DEFAULT 0, min_stock INTEGER DEFAULT 0, expiry TEXT, active INTEGER DEFAULT 1)');
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS movements(id INTEGER PRIMARY KEY, product_id INTEGER REFERENCES products(id), type TEXT, quantity INTEGER, unit_price REAL, created_at TEXT DEFAULT CURRENT_TIMESTAMP)');
        if (!$this->one('SELECT id FROM users LIMIT 1')) $this->run('INSERT INTO users(username,password,role) VALUES(?,?,?)', ['admin', password_hash('admin123', PASSWORD_DEFAULT), 'admin']);
    }
    public function run(string $sql, array $params = []): PDOStatement { $s=$this->pdo->prepare($sql); $s->execute($params); return $s; }
    public function all(string $sql, array $params = []): array { return $this->run($sql,$params)->fetchAll(); }
    public function one(string $sql, array $params = []): ?array { $r=$this->run($sql,$params)->fetch(); return $r ?: null; }
    public function transaction(callable $fn): mixed { $this->pdo->beginTransaction(); try { $v=$fn(); $this->pdo->commit(); return $v; } catch(Throwable $e) { $this->pdo->rollBack(); throw $e; } }
}
final class InventoryService {
    public function __construct(private Database $db) {}
    public function product(int $id): ?array { return $this->db->one('SELECT * FROM products WHERE id=? AND active=1',[$id]); }
    public function products(string $q=''): array { return $this->db->all('SELECT * FROM products WHERE active=1 AND (name LIKE ? OR code LIKE ? OR category LIKE ?) ORDER BY name', ["%$q%","%$q%","%$q%"]); }
    public function saveProduct(array $v): void {
        if (trim($v['name']??'')==='' || trim($v['code']??'')==='' || (int)($v['price']??0)<0) throw new InvalidArgumentException('Completa nombre, código y precio válido.');
        $id=(int)($v['id']??0); $data=[trim($v['code']),trim($v['name']),trim($v['category']??''),(float)$v['price'],max(0,(int)($v['stock']??0)),max(0,(int)($v['min_stock']??0)),($v['expiry']??'')?:null];
        if($id) $this->db->run('UPDATE products SET code=?,name=?,category=?,price=?,stock=?,min_stock=?,expiry=? WHERE id=?', [...$data,$id]);
        else $this->db->run('INSERT INTO products(code,name,category,price,stock,min_stock,expiry) VALUES(?,?,?,?,?,?,?)',$data);
    }
    public function deactivate(int $id): void { $this->db->run('UPDATE products SET active=0 WHERE id=?',[$id]); }
    public function movement(int $id,int $qty,string $type): void {
        if($qty<1) throw new InvalidArgumentException('La cantidad debe ser mayor que cero.');
        $this->db->transaction(function() use($id,$qty,$type) { $p=$this->product($id); if(!$p) throw new RuntimeException('Producto no disponible.'); if($type==='sale' && $p['stock']<$qty) throw new RuntimeException('No hay existencias suficientes.');
            $delta=$type==='sale' ? -$qty : $qty; $this->db->run('UPDATE products SET stock=stock+? WHERE id=?',[$delta,$id]); $this->db->run('INSERT INTO movements(product_id,type,quantity,unit_price) VALUES(?,?,?,?)',[$id,$type,$qty,$p['price']]); });
    }
    public function inventoryForExport(): array {
        return $this->db->all('SELECT code,name,category,price,stock,min_stock,expiry FROM products WHERE active=1 ORDER BY name');
    }
    public function salesForExport(): array {
        return $this->db->all("SELECT m.created_at,p.code,p.name,p.category,m.quantity,m.unit_price,(m.quantity*m.unit_price) total FROM movements m JOIN products p ON p.id=m.product_id WHERE m.type='sale' ORDER BY m.created_at DESC");
    }
    public function alerts(): array { return $this->db->all("SELECT * FROM products WHERE active=1 AND (stock<=min_stock OR (expiry IS NOT NULL AND expiry<=date('now','+30 day'))) ORDER BY expiry"); }
    public function sales(): array { return $this->db->all("SELECT date(m.created_at) day,p.name,SUM(m.quantity) quantity,SUM(m.quantity*m.unit_price) total FROM movements m JOIN products p ON p.id=m.product_id WHERE m.type='sale' GROUP BY date(m.created_at),p.id ORDER BY day DESC LIMIT 100"); }
}
function h(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
$db=new Database(__DIR__.'/inventienda.sqlite'); $service=new InventoryService($db); $error=''; $message='';
if (isset($_GET['export']) && isset($_SESSION['user'])) {
    $type = (string)$_GET['export'];
    $headers = $type === 'sales'
        ? ['Fecha','Código','Producto','Categoría','Cantidad','Precio unitario','Total']
        : ['Código','Producto','Categoría','Precio','Existencias','Stock mínimo','Vencimiento'];
    $rows = $type === 'sales' ? $service->salesForExport() : ($type === 'inventory' ? $service->inventoryForExport() : null);
    if ($rows !== null) {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="inventienda_'.$type.'.csv"');
        echo "\xEF\xBB\xBF";
        $output = fopen('php://output', 'w');
        fputcsv($output, $headers, ';', '"', '\\');
        foreach ($rows as $row) fputcsv($output, array_values($row), ';', '"', '\\');
        fclose($output);
        exit;
    }
}
if(isset($_POST['login'])) { $u=$db->one('SELECT * FROM users WHERE username=?',[$_POST['username']??'']); if($u && password_verify($_POST['password']??'',$u['password'])) { $_SESSION['user']=$u['username']; $_SESSION['role']=$u['role']; } else $error='Usuario o contraseña incorrectos.'; }
if(isset($_GET['logout'])) { session_destroy(); header('Location: index.php'); exit; }
if(isset($_SESSION['user']) && $_SERVER['REQUEST_METHOD']==='POST' && !isset($_POST['login'])) {
 try { if(isset($_POST['save'])) $service->saveProduct($_POST); if(isset($_POST['entry'])) $service->movement((int)$_POST['product_id'],(int)$_POST['quantity'],'entry'); if(isset($_POST['sale'])) $service->movement((int)$_POST['product_id'],(int)$_POST['quantity'],'sale'); if(isset($_POST['deactivate'])) $service->deactivate((int)$_POST['id']); $message='Cambios guardados correctamente.'; }
 catch(Throwable $e) { $error=$e->getMessage(); }
}
$logged=isset($_SESSION['user']); $items=$logged?$service->products($_GET['q']??''):[]; $alerts=$logged?$service->alerts():[]; $sales=$logged?$service->sales():[];
?><!doctype html><html lang="es"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>InvenTienda</title>
<style>body{font:16px Arial,sans-serif;background:#f4f6f7;color:#243342;margin:0}header{background:#176b58;color:white;padding:18px 5%;display:flex;justify-content:space-between}main{max-width:1100px;margin:24px auto;padding:0 16px}.box{background:white;padding:18px;margin:14px 0;border-radius:8px;box-shadow:0 1px 5px #ccd}input,select,button{padding:9px;margin:4px;border:1px solid #bbc;border-radius:4px}button{background:#176b58;color:white;cursor:pointer}table{width:100%;border-collapse:collapse;background:white}td,th{padding:9px;border-bottom:1px solid #ddd;text-align:left}.alert{color:#a43}small{color:#567}</style>
<header><strong>InvenTienda</strong><?php if($logged): ?><span><?=h($_SESSION['user'])?> · <a style="color:white" href="?logout=1">Salir</a></span><?php endif ?></header><main>
<?php if($error): ?><p class="alert"><?=h($error)?></p><?php endif ?><?php if($message): ?><p><?=h($message)?></p><?php endif ?>
<?php if(!$logged): ?><section class="box"><h1>Control sencillo para tu tienda</h1><form method="post"><input name="username" placeholder="Usuario" required><input type="password" name="password" placeholder="Contraseña" required><button name="login">Iniciar sesión</button></form><small>Acceso inicial: admin / admin123. Cambia esta clave antes de usar datos reales.</small></section>
<?php else: ?><section class="box"><h1>Inventario</h1><p><a href="?export=inventory">Descargar inventario en CSV</a></p><form><input name="q" placeholder="Buscar por nombre, código o categoría" value="<?=h($_GET['q']??'')?>"><button>Buscar</button></form>
<table><tr><th>Código</th><th>Producto</th><th>Categoría</th><th>Precio</th><th>Stock</th><th>Vence</th></tr><?php foreach($items as $p): ?><tr><td><?=h($p['code'])?></td><td><?=h($p['name'])?></td><td><?=h($p['category'])?></td><td>$<?=number_format((float)$p['price'],0,',','.')?></td><td><?=h($p['stock'])?></td><td><?=h($p['expiry']??'—')?></td></tr><?php endforeach ?></table></section>
<?php if(($_SESSION['role']??'')==='admin'): ?><section class="box"><h2>Crear producto</h2><form method="post"><input name="code" placeholder="Código" required><input name="name" placeholder="Nombre" required><input name="category" placeholder="Categoría"><input name="price" type="number" min="0" step="100" placeholder="Precio" required><input name="stock" type="number" min="0" placeholder="Stock inicial"><input name="min_stock" type="number" min="0" placeholder="Stock mínimo"><input name="expiry" type="date"><button name="save">Guardar producto</button></form></section><?php endif ?>
<section class="box"><h2>Registrar movimiento</h2><form method="post"><select name="product_id" required><?php foreach($items as $p): ?><option value="<?=h($p['id'])?>"><?=h($p['name'])?> (stock <?=h($p['stock'])?>)</option><?php endforeach ?></select><input name="quantity" type="number" min="1" value="1" required><button name="entry">Registrar entrada</button><button name="sale">Registrar venta</button></form></section>
<section class="box"><h2>Alertas</h2><?php if(!$alerts): ?>No hay productos con alertas activas.<?php else: ?><ul><?php foreach($alerts as $p): ?><li class="alert"><?=h($p['name'])?> — stock <?=h($p['stock'])?> (mínimo <?=h($p['min_stock'])?>), vence <?=h($p['expiry']??'sin fecha')?></li><?php endforeach ?></ul><?php endif ?></section>
<section class="box"><h2>Ventas recientes</h2><p><a href="?export=sales">Descargar ventas en CSV</a></p><table><tr><th>Fecha</th><th>Producto</th><th>Cantidad</th><th>Total</th></tr><?php foreach($sales as $s): ?><tr><td><?=h($s['day'])?></td><td><?=h($s['name'])?></td><td><?=h($s['quantity'])?></td><td>$<?=number_format((float)$s['total'],0,',','.')?></td></tr><?php endforeach ?></table></section><?php endif ?></main></html>
