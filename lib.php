<?php

const IP_DATA_FILE   = __DIR__ . '/ip-data.json';
const VLAN_DATA_FILE = __DIR__ . '/vlan-data.json';

function getAllowedLocations(): array { return ['HYDE', 'HYDW']; }
function getAllowedZones(): array     { return ['ZONE1', 'ZONE2']; }

function validateLocationZone(string $location, string $zone): void
{
    if (!in_array($location, getAllowedLocations(), true))
        throw new InvalidArgumentException('Location must be HYDE or HYDW.');
    if (!in_array($zone, getAllowedZones(), true))
        throw new InvalidArgumentException('Zone must be ZONE1 or ZONE2.');
}

function getConfig(): array
{
    static $cfg = null;
    if (is_array($cfg)) return $cfg;
    $defaults = [
        'DB_DRIVER'  => 'mysql',
        'DB_HOST'    => '127.0.0.1',
        'DB_PORT'    => '3306',
        'DB_NAME'    => 'ip_inventory',
        'DB_USER'    => 'root',
        'DB_PASS'    => '',
        'DB_CHARSET' => 'utf8mb4',
    ];
    $file   = __DIR__ . '/config.php';
    $custom = file_exists($file) ? require $file : [];
    $cfg    = array_merge($defaults, is_array($custom) ? $custom : []);
    return $cfg;
}

function usingMysql(): bool
{
    static $checked = false, $ready = false;
    if (strtolower((string)(getConfig()['DB_DRIVER'] ?? 'mysql')) !== 'mysql') return false;
    if ($checked) return $ready;
    try { db(); $ready = true; } catch (Throwable) { $ready = false; }
    $checked = true;
    return $ready;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $c   = getConfig();
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $c['DB_HOST'], $c['DB_PORT'], $c['DB_NAME'], $c['DB_CHARSET']);
    $pdo = new PDO($dsn, (string)$c['DB_USER'], (string)$c['DB_PASS'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    ensureMysqlSchema($pdo);
    return $pdo;
}

function ensureMysqlSchema(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS vlan_data (
        id        INT AUTO_INCREMENT PRIMARY KEY,
        vlan_id   VARCHAR(50)  NOT NULL,
        vlan_name VARCHAR(255) NULL,
        status    VARCHAR(20)  NOT NULL DEFAULT 'Active',
        location  VARCHAR(10)  NOT NULL,
        zone      VARCHAR(10)  NOT NULL,
        UNIQUE KEY uniq_vlan_scope (vlan_id, location, zone)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS ip_data (
        id       INT AUTO_INCREMENT PRIMARY KEY,
        ip       VARCHAR(45)  NOT NULL,
        hostname VARCHAR(255) NULL,
        device   VARCHAR(255) NULL,
        location VARCHAR(10)  NOT NULL,
        zone     VARCHAR(10)  NOT NULL,
        vlan     VARCHAR(50)  NOT NULL,
        os       VARCHAR(255) NULL,
        status   VARCHAR(20)  NOT NULL DEFAULT 'Free',
        owner    VARCHAR(255) NULL,
        remarks  TEXT         NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

/* ── JSON fallback ─────────────────────────────────────────── */
function ensureJsonFiles(): void
{
    if (!file_exists(IP_DATA_FILE))   file_put_contents(IP_DATA_FILE,   "[]\n", LOCK_EX);
    if (!file_exists(VLAN_DATA_FILE)) file_put_contents(VLAN_DATA_FILE, "[]\n", LOCK_EX);
}

function readJson(string $file): array
{
    ensureJsonFiles();
    $raw = file_get_contents($file);
    if ($raw === false || trim($raw) === '') return [];
    $d = json_decode($raw, true);
    return is_array($d) ? $d : [];
}

function writeJson(string $file, array $rows): void
{
    ensureJsonFiles();
    file_put_contents(
        $file,
        json_encode(array_values($rows), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL,
        LOCK_EX
    );
}

/* ── Normalizers ───────────────────────────────────────────── */
function normalizeStatus(?string $s): string
{
    return match (strtolower(trim((string)$s))) {
        'free'     => 'Free',
        'reserved' => 'Reserved',
        'static'   => 'Static',
        default    => 'Free',          // BUG FIX: was 'Used', default now 'Free'
    };
}

function normalizeVlanStatus(?string $s): string
{
    return strtolower(trim((string)$s)) === 'inactive' ? 'Inactive' : 'Active';
}

/* ── Helpers ───────────────────────────────────────────────── */
function compareIps(string $a, string $b): int
{
    $pa = array_map('intval', explode('.', $a));
    $pb = array_map('intval', explode('.', $b));
    for ($i = 0; $i < 4; $i++) {
        $d = ($pa[$i] ?? 0) <=> ($pb[$i] ?? 0);
        if ($d !== 0) return $d;
    }
    return 0;
}

function nextId(array $rows): int
{
    $m = 0;
    foreach ($rows as $r) $m = max($m, (int)($r['id'] ?? 0));
    return $m + 1;
}

/* ── VLAN reads ────────────────────────────────────────────── */
function getVlanData(): array
{
    $rows = usingMysql()
        ? db()->query('SELECT id,vlan_id,vlan_name,status,location,zone FROM vlan_data ORDER BY location,zone,vlan_id')->fetchAll()
        : readJson(VLAN_DATA_FILE);

    foreach ($rows as &$r) {
        $r['status']   = normalizeVlanStatus((string)($r['status']   ?? 'Active'));
        $r['location'] = strtoupper(trim((string)($r['location'] ?? '')));
        $r['zone']     = strtoupper(trim((string)($r['zone']     ?? '')));
    }
    unset($r);
    return $rows;
}

function getVlansForScope(string $location, string $zone): array
{
    $location = strtoupper(trim($location));
    $zone     = strtoupper(trim($zone));
    return array_values(array_filter(
        getVlanData(),
        fn($v) => $v['location'] === $location && $v['zone'] === $zone
    ));
}

function vlanExistsInScope(string $vlanId, string $location, string $zone): bool
{
    foreach (getVlansForScope($location, $zone) as $v)
        if ((string)$v['vlan_id'] === $vlanId) return true;
    return false;
}

function ipExistsInScopeVlan(string $ip, string $loc, string $zone, string $vlan, ?int $ignoreId = null): bool
{
    foreach (getIpData() as $row) {
        if ($ignoreId !== null && (int)($row['id'] ?? 0) === $ignoreId) continue;
        if ((string)($row['ip']       ?? '') === $ip
            && (string)($row['location'] ?? '') === $loc
            && (string)($row['zone']     ?? '') === $zone
            && (string)($row['vlan']     ?? '') === $vlan) return true;
    }
    return false;
}

/* ── VLAN writes ───────────────────────────────────────────── */
function addVlan(array $p): void
{
    $location = strtoupper(trim((string)($p['location'] ?? '')));
    $zone     = strtoupper(trim((string)($p['zone']     ?? '')));
    $vlanId   = trim((string)($p['vlan_id']   ?? ''));
    $vlanName = trim((string)($p['vlan_name'] ?? ''));
    validateLocationZone($location, $zone);
    if ($vlanId   === '') throw new InvalidArgumentException('VLAN ID is required.');
    if ($vlanName === '') throw new InvalidArgumentException('VLAN Name is required.');

    if (usingMysql()) {
        try {
            db()->prepare(
                'INSERT INTO vlan_data (vlan_id,vlan_name,status,location,zone) VALUES (?,?,?,?,?)'
            )->execute([
                $vlanId, $vlanName,
                normalizeVlanStatus((string)($p['status'] ?? 'Active')),
                $location, $zone,
            ]);
        } catch (\PDOException $e) {
            if ($e->getCode() == 23000)
                throw new InvalidArgumentException('VLAN already exists for this location/zone.');
            throw $e;
        }
        return;
    }

    $rows = getVlanData();
    foreach ($rows as $r)
        if ((string)$r['vlan_id'] === $vlanId && $r['location'] === $location && $r['zone'] === $zone)
            throw new InvalidArgumentException('VLAN already exists for this location/zone.');

    $rows[] = [
        'id'        => nextId($rows),
        'vlan_id'   => $vlanId,
        'vlan_name' => $vlanName,
        'status'    => normalizeVlanStatus((string)($p['status'] ?? 'Active')),
        'location'  => $location,
        'zone'      => $zone,
    ];
    writeJson(VLAN_DATA_FILE, $rows);
}

function updateVlan(int $id, array $p): void
{
    $location = strtoupper(trim((string)($p['location'] ?? '')));
    $zone     = strtoupper(trim((string)($p['zone']     ?? '')));
    validateLocationZone($location, $zone);

    if (usingMysql()) {
        $s = db()->prepare('SELECT * FROM vlan_data WHERE id=?');
        $s->execute([$id]);
        $ex = $s->fetch();
        if (!$ex) throw new InvalidArgumentException('VLAN not found.');

        $newId = trim((string)($p['vlan_id'] ?? $ex['vlan_id']));
        if ($newId === '') throw new InvalidArgumentException('VLAN ID is required.');

        $dup = db()->prepare('SELECT COUNT(*) FROM vlan_data WHERE vlan_id=? AND location=? AND zone=? AND id<>?');
        $dup->execute([$newId, $location, $zone, $id]);
        if ((int)$dup->fetchColumn() > 0)
            throw new InvalidArgumentException('VLAN already exists for this location/zone.');

        db()->prepare('UPDATE vlan_data SET vlan_id=?,vlan_name=?,status=?,location=?,zone=? WHERE id=?')
            ->execute([
                $newId,
                trim((string)($p['vlan_name'] ?? $ex['vlan_name'])) ?: null,
                normalizeVlanStatus((string)($p['status'] ?? $ex['status'])),
                $location, $zone, $id,
            ]);
        // cascade vlan rename to ip_data
        db()->prepare('UPDATE ip_data SET vlan=?,location=?,zone=? WHERE vlan=? AND location=? AND zone=?')
            ->execute([$newId, $location, $zone,
                       (string)$ex['vlan_id'], (string)$ex['location'], (string)$ex['zone']]);
        return;
    }

    $rows     = getVlanData();
    $existing = null;
    foreach ($rows as $r) if ((int)($r['id'] ?? 0) === $id) { $existing = $r; break; }
    if (!$existing) throw new InvalidArgumentException('VLAN not found.');

    $newId = trim((string)($p['vlan_id'] ?? $existing['vlan_id']));
    if ($newId === '') throw new InvalidArgumentException('VLAN ID is required.');
    foreach ($rows as $r)
        if ((int)$r['id'] !== $id && (string)$r['vlan_id'] === $newId
            && $r['location'] === $location && $r['zone'] === $zone)
            throw new InvalidArgumentException('VLAN already exists for this location/zone.');

    foreach ($rows as &$r) {
        if ((int)$r['id'] !== $id) continue;
        $r['vlan_id']   = $newId;
        $r['vlan_name'] = trim((string)($p['vlan_name'] ?? $r['vlan_name'] ?? '')) ?: null;
        $r['status']    = normalizeVlanStatus((string)($p['status'] ?? $r['status']));
        $r['location']  = $location;
        $r['zone']      = $zone;
        writeJson(VLAN_DATA_FILE, $rows);
        // cascade
        $ips = getIpData();
        foreach ($ips as &$ip)
            if ((string)($ip['vlan'] ?? '') === (string)$existing['vlan_id']
                && (string)($ip['location'] ?? '') === (string)$existing['location']
                && (string)($ip['zone'] ?? '') === (string)$existing['zone'])
                { $ip['vlan'] = $newId; $ip['location'] = $location; $ip['zone'] = $zone; }
        unset($ip);
        writeJson(IP_DATA_FILE, $ips);
        return;
    }
    unset($r);
    throw new InvalidArgumentException('VLAN not found.');
}

function deleteVlan(int $id): void
{
    if (usingMysql()) {
        $pdo = db();
        $s   = $pdo->prepare('SELECT vlan_id,location,zone FROM vlan_data WHERE id=?');
        $s->execute([$id]);
        $v = $s->fetch();
        if (!$v) return;
        $pdo->beginTransaction();
        try {
            $pdo->prepare(
                'DELETE FROM ip_data WHERE TRIM(vlan)=? AND UPPER(TRIM(location))=? AND UPPER(TRIM(zone))=?'
            )->execute([
                trim((string)$v['vlan_id']),
                strtoupper(trim((string)$v['location'])),
                strtoupper(trim((string)$v['zone'])),
            ]);
            $pdo->prepare('DELETE FROM vlan_data WHERE id=?')->execute([$id]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
        return;
    }

    $vlans  = getVlanData();
    $target = null;
    foreach ($vlans as $row) if ((int)($row['id'] ?? 0) === $id) { $target = $row; break; }
    if (!$target) return;

    $vlans = array_values(array_filter($vlans, fn($r) => (int)$r['id'] !== $id));
    writeJson(VLAN_DATA_FILE, $vlans);

    $ips = array_values(array_filter(getIpData(), fn($r) =>
        !((string)($r['vlan']     ?? '') === (string)$target['vlan_id']
          && (string)($r['location'] ?? '') === (string)$target['location']
          && (string)($r['zone']     ?? '') === (string)$target['zone'])
    ));
    writeJson(IP_DATA_FILE, $ips);
}

/* ── IP reads ──────────────────────────────────────────────── */
function getIpData(): array
{
    $rows = usingMysql()
        ? db()->query('SELECT id,ip,hostname,device,location,zone,vlan,os,status,owner,remarks FROM ip_data')->fetchAll()
        : readJson(IP_DATA_FILE);

    foreach ($rows as &$r) {
        $r['status']   = normalizeStatus((string)($r['status']   ?? 'Free'));
        $r['location'] = strtoupper(trim((string)($r['location'] ?? '')));
        $r['zone']     = strtoupper(trim((string)($r['zone']     ?? '')));
    }
    unset($r);
    usort($rows, fn($a, $b) => compareIps((string)($a['ip'] ?? ''), (string)($b['ip'] ?? '')));
    return $rows;
}

/* ── IP writes ─────────────────────────────────────────────── */
function addIp(array $p): void
{
    $ip       = trim((string)($p['ip']       ?? ''));
    $location = strtoupper(trim((string)($p['location'] ?? '')));
    $zone     = strtoupper(trim((string)($p['zone']     ?? '')));
    $vlan     = trim((string)($p['vlan']     ?? ''));

    if ($ip   === '') throw new InvalidArgumentException('IP is required.');
    validateLocationZone($location, $zone);
    if ($vlan === '') throw new InvalidArgumentException('VLAN is required.');
    if (!vlanExistsInScope($vlan, $location, $zone))
        throw new InvalidArgumentException('Selected VLAN does not exist in this location/zone.');
    if (ipExistsInScopeVlan($ip, $location, $zone, $vlan))
        throw new InvalidArgumentException('Duplicate IP is not allowed in the same VLAN/location/zone.');

    $status   = normalizeStatus((string)($p['status']   ?? 'Free'));
    $hostname = trim((string)($p['hostname'] ?? '')) ?: null;
    $device   = trim((string)($p['device']   ?? '')) ?: null;
    $os       = trim((string)($p['os']       ?? '')) ?: null;
    $owner    = trim((string)($p['owner']    ?? '')) ?: null;
    $remarks  = trim((string)($p['remarks']  ?? '')) ?: null;

    if (usingMysql()) {
        db()->prepare(
            'INSERT INTO ip_data (ip,hostname,device,location,zone,vlan,os,status,owner,remarks)
             VALUES (?,?,?,?,?,?,?,?,?,?)'
        )->execute([$ip, $hostname, $device, $location, $zone, $vlan, $os, $status, $owner, $remarks]);
        return;
    }

    $rows   = getIpData();
    $rows[] = compact('ip','hostname','device','location','zone','vlan','os','status','owner','remarks')
              + ['id' => nextId($rows)];
    writeJson(IP_DATA_FILE, $rows);
}

function updateIp(int $id, array $p): void
{
    if ($id <= 0) throw new InvalidArgumentException('Invalid IP id.');

    if (usingMysql()) {
        $s = db()->prepare('SELECT * FROM ip_data WHERE id=?');
        $s->execute([$id]);
        $e = $s->fetch();
        if (!$e) throw new InvalidArgumentException('IP not found.');

        $location = strtoupper(trim((string)($p['location'] ?? $e['location'])));
        $zone     = strtoupper(trim((string)($p['zone']     ?? $e['zone'])));
        $vlan     = trim((string)($p['vlan']     ?? $e['vlan']));
        $newIp    = trim((string)($p['ip']       ?? $e['ip']));

        validateLocationZone($location, $zone);
        if (!vlanExistsInScope($vlan, $location, $zone))
            throw new InvalidArgumentException('Selected VLAN does not exist in this location/zone.');
        if (ipExistsInScopeVlan($newIp, $location, $zone, $vlan, $id))
            throw new InvalidArgumentException('Duplicate IP is not allowed in the same VLAN/location/zone.');

        db()->prepare(
            'UPDATE ip_data SET ip=?,hostname=?,device=?,location=?,zone=?,vlan=?,os=?,status=?,owner=?,remarks=? WHERE id=?'
        )->execute([
            $newIp,
            trim((string)($p['hostname'] ?? $e['hostname'] ?? '')) ?: null,
            trim((string)($p['device']   ?? $e['device']   ?? '')) ?: null,
            $location, $zone, $vlan,
            trim((string)($p['os']       ?? $e['os']       ?? '')) ?: null,
            normalizeStatus((string)($p['status'] ?? $e['status'])),
            trim((string)($p['owner']    ?? $e['owner']    ?? '')) ?: null,
            trim((string)($p['remarks']  ?? $e['remarks']  ?? '')) ?: null,
            $id,
        ]);
        return;
    }

    $rows = getIpData();
    foreach ($rows as &$r) {
        if ((int)$r['id'] !== $id) continue;
        $location = strtoupper(trim((string)($p['location'] ?? $r['location'])));
        $zone     = strtoupper(trim((string)($p['zone']     ?? $r['zone'])));
        $vlan     = trim((string)($p['vlan']     ?? $r['vlan']));
        $newIp    = trim((string)($p['ip']       ?? $r['ip']));
        validateLocationZone($location, $zone);
        if (!vlanExistsInScope($vlan, $location, $zone))
            throw new InvalidArgumentException('Selected VLAN does not exist in this location/zone.');
        if (ipExistsInScopeVlan($newIp, $location, $zone, $vlan, $id))
            throw new InvalidArgumentException('Duplicate IP is not allowed in the same VLAN/location/zone.');
        $r = array_merge($r, [
            'ip'       => $newIp,
            'hostname' => trim((string)($p['hostname'] ?? $r['hostname'] ?? '')) ?: null,
            'device'   => trim((string)($p['device']   ?? $r['device']   ?? '')) ?: null,
            'location' => $location, 'zone' => $zone, 'vlan' => $vlan,
            'os'       => trim((string)($p['os']       ?? $r['os']       ?? '')) ?: null,
            'status'   => normalizeStatus((string)($p['status'] ?? $r['status'])),
            'owner'    => trim((string)($p['owner']    ?? $r['owner']    ?? '')) ?: null,
            'remarks'  => trim((string)($p['remarks']  ?? $r['remarks']  ?? '')) ?: null,
        ]);
        writeJson(IP_DATA_FILE, $rows);
        return;
    }
    unset($r);
    throw new InvalidArgumentException('IP not found.');
}

function deleteIp(int $id): void
{
    if (usingMysql()) {
        db()->prepare('DELETE FROM ip_data WHERE id=?')->execute([$id]);
        return;
    }
    $rows = array_values(array_filter(getIpData(), fn($r) => (int)$r['id'] !== $id));
    writeJson(IP_DATA_FILE, $rows);
}

/* ── Stats ─────────────────────────────────────────────────── */
function getStats(): array
{
    $rows = getIpData();
    $s    = ['totalIPs' => count($rows), 'free' => 0, 'reserved' => 0, 'static' => 0];
    foreach ($rows as $r) {
        $k = strtolower(normalizeStatus((string)($r['status'] ?? '')));
        if (isset($s[$k])) $s[$k]++;
    }
    return $s;
}

function getLocationStats(): array
{
    $rows = getIpData();
    $out  = [];
    foreach ($rows as $r) {
        $loc = (string)$r['location'];
        if (!isset($out[$loc]))
            $out[$loc] = ['location' => $loc, 'total' => 0, 'free' => 0, 'reserved' => 0, 'static' => 0];
        $out[$loc]['total']++;
        $k = strtolower((string)$r['status']);
        if (isset($out[$loc][$k])) $out[$loc][$k]++;
    }
    ksort($out);
    return array_values($out);
}

/* ── Redirect helper ───────────────────────────────────────── */
function redirectWithMessage(string $to, string $msg, string $type = 'success'): never
{
    $sep = str_contains($to, '?') ? '&' : '?';
    header('Location: ' . $to . $sep . 'msg=' . urlencode($msg) . '&type=' . urlencode($type));
    exit;
}
