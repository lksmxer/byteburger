<?php
/**
 * ByteBurger Captive Portal – segédfüggvények
 * HTML-escape, biztonsági ellenőrzés, ipset műveletek, menü renderelés.
 */

/* ---------- Kimenet-biztonság ---------- */

/** HTML-eszképelés kimenethez. */
function h($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

/** Bemenet tisztítása (trimmelés + címkék eltávolítása). */
function e_clean($s) {
    return trim(strip_tags((string)$s));
}

/* ---------- IP-cím ellenőrzés ---------- */

/** Érvényes IPv4/IPv6 cím visszaadása, egyébként null. */
function validate_ip($ip) {
    $ip = trim((string)$ip);
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : null;
}

/* ---------- CSRF védelem ---------- */

function csrf_token() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

function csrf_check() {
    return isset($_POST['csrf'], $_SESSION['csrf'])
        && is_string($_POST['csrf'])
        && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}

/* ---------- Flash üzenetek (PRG minta) ---------- */

function flash_set($type, $msg) {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function flash_get() {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

/* ---------- ipset műveletek ---------- */

/** Barátságos üzenet, ha az ipset nem elérhető (pl. helyi tesztkörnyezet). */
function ipset_environment_error() {
    return 'Hálózati hiba: az ipset parancs nem elérhető ezen a környezeten. (Csak Raspberry Pi-n működik)';
}

/**
 * Nyolcas ipset parancs futtatása sudo-val (www-data).
 * A hibákat kecsesen kezeli: ha az exec tiltott, a bináris hiányzik,
 * vagy a parancs nem található, akkor `unavailable` jelzőt ad vissza
 * nyers PHP-hiba helyett.
 *
 * Visszaad: ['code' => kilépési kód, 'output' => kimenet, 'unavailable' => bool].
 */
function ipset_run($args) {
    if (!function_exists('exec')) {
        return ['code' => -1, 'output' => '', 'unavailable' => true];
    }

    $cmd = 'sudo ' . escapeshellarg(IPSET_BIN) . ' ' . $args . ' 2>&1';
    $output = [];
    $code = 0;
    @exec($cmd, $output, $code);

    $out = implode("\n", $output);

    $unavailable = ($code === 127)
        || stripos($out, 'command not found') !== false
        || stripos($out, 'no such file or directory') !== false;

    return ['code' => $code, 'output' => $out, 'unavailable' => $unavailable];
}

/** IP hozzáadása az engedélyezett halmazhoz. */
function ipset_add($ip) {
    $ip = validate_ip($ip);
    if ($ip === null) {
        return ['ok' => false, 'msg' => 'Érvénytelen IP-cím.'];
    }
    $r = ipset_run('add ' . escapeshellarg(IPSET_NAME) . ' ' . escapeshellarg($ip) . ' -exist');
    if (!empty($r['unavailable'])) {
        return ['ok' => false, 'msg' => ipset_environment_error()];
    }
    if ($r['code'] === 0) {
        return ['ok' => true, 'msg' => 'Az IP-cím engedélyezve: ' . $ip, 'ip' => $ip];
    }
    return ['ok' => false, 'msg' => 'Nem sikerült engedélyezni az IP-címet.', 'detail' => $r['output']];
}

/** IP törlése (tiltás) az engedélyezett halmazból. */
function ipset_del($ip) {
    $ip = validate_ip($ip);
    if ($ip === null) {
        return ['ok' => false, 'msg' => 'Érvénytelen IP-cím.'];
    }
    $r = ipset_run('del ' . escapeshellarg(IPSET_NAME) . ' ' . escapeshellarg($ip));
    if (!empty($r['unavailable'])) {
        return ['ok' => false, 'msg' => ipset_environment_error()];
    }
    if ($r['code'] === 0) {
        return ['ok' => true, 'msg' => 'Az IP-cím tiltva: ' . $ip, 'ip' => $ip];
    }
    if (stripos($r['output'], 'not added') !== false || stripos($r['output'], 'not in') !== false) {
        return ['ok' => false, 'msg' => 'Az IP-cím nem volt a halmazban (' . $ip . ').'];
    }
    return ['ok' => false, 'msg' => 'Hiba a törlés során.', 'detail' => $r['output']];
}

/** Annak ellenőrzése, hogy egy IP már a halmazban van-e. */
function ipset_test($ip) {
    $ip = validate_ip($ip);
    if ($ip === null) {
        return false;
    }
    $r = ipset_run('test ' . escapeshellarg(IPSET_NAME) . ' ' . escapeshellarg($ip));
    if (!empty($r['unavailable'])) {
        return false;
    }
    return $r['code'] === 0;
}

/**
 * Az engedélyezett halmaz IP-címeinek listázása.
 * Visszaad: ['ok' => true, 'ips' => [...]] vagy barátságos hibát.
 */
function ipset_list_members() {
    $r = ipset_run('list ' . escapeshellarg(IPSET_NAME) . ' -output plain');
    if (!empty($r['unavailable'])) {
        return ['ok' => false, 'msg' => ipset_environment_error()];
    }
    if ($r['code'] !== 0) {
        return ['ok' => false, 'msg' => 'Nem sikerült lekérdezni a halmazt.', 'detail' => $r['output']];
    }
    $ips = [];
    foreach (preg_split('/\r?\n/', $r['output']) as $line) {
        $line = trim($line);
        if (validate_ip($line) !== null) {
            $ips[] = $line;
        }
    }
    return ['ok' => true, 'ips' => $ips];
}

/* ---------- Formázás ---------- */

function format_price_hu($n) {
    return number_format((int)$n, 0, ',', ' ') . ' Ft';
}

/* ---------- Menü renderelés ---------- */

/** Egy menüelem legkisebb ára az options tömbből. */
function menu_from_price($item) {
    $min = null;
    foreach ($item['options'] as $o) {
        if ($min === null || $o['price'] < $min) {
            $min = $o['price'];
        }
    }
    return $min;
}

/**
 * Egy menüelem kártyájának renderelése HTML-re.
 * A "Kosárba" gomb data-id attribútumot kap; a méretválasztás
 * a kliensoldali kioszk modálban történik (assets/app.js).
 */
function render_menu_card($item) {
    $id     = h($item['id']);
    $name   = h($item['name']);
    $desc   = h($item['description']);
    $emoji  = h($item['emoji']);
    $image  = h($item['image']);
    $min    = menu_from_price($item);
    $multi  = count($item['options']) > 1;
    $priceLabel = format_price_hu($min) . ($multi ? '-tól' : '');

    $html  = '<article class="card menu-card" data-category="' . h($item['category']) . '">';
    $html .= '<div class="item-image">';
    $html .= '<span class="item-emoji">' . $emoji . '</span>';
    $html .= '<img src="' . $image . '" alt="' . $name . '" loading="lazy" onerror="this.style.display=\'none\'">';
    $html .= '</div>';
    $html .= '<div class="item-body">';
    $html .= '<div class="item-title-row">';
    $html .= '<h3 class="item-name">' . $name . '</h3>';
    $html .= '<span class="item-price">' . $priceLabel . '</span>';
    $html .= '</div>';
    $html .= '<p class="item-desc">' . $desc . '</p>';

    if (!empty($item['badge'])) {
        $html .= '<span class="badge-gold">' . h($item['badge']) . '</span>';
    }

    $html .= '<button type="button" class="btn btn-primary item-cta" data-id="' . $id . '">Kosárba</button>';
    $html .= '</div>';
    $html .= '</article>';
    return $html;
}
