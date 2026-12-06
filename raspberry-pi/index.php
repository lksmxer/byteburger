<?php
/**
 * ByteBurger Captive Portal – fő belépési pont
 * Mesterremek 13. Hálózatos rendszergazda – MacMesterek
 *
 * Egyetlen oldal, három nézettel:
 *   1. Főoldal  – nyilvános weboldal (hős, rólunk, csapat, menü, rendelés)
 *   2. Vendég Portál – Wi-Fi feltételek elfogadása (ipset engedélyezés)
 *   3. Admin – jelszóval védett irányítópult
 */

session_start();

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

/* ---------- Kijelentkezés (GET) ---------- */
if (isset($_GET['logout'])) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    header('Location: index.php?view=admin');
    exit;
}

/* ---------- POST feldolgozás (PRG minta) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action   = $_POST['action'] ?? '';
    $redirect = $_POST['redirect'] ?? 'home';

    if (!csrf_check()) {
        flash_set('error', 'Érvénytelen kérés (CSRF-védelem). Kérlek, próbáld újra.');
        header('Location: index.php?view=' . urlencode($redirect));
        exit;
    }

    if ($action === 'login') {
        $pw = $_POST['password'] ?? '';
        if (password_verify($pw, ADMIN_PASSWORD_HASH)) {
            $_SESSION['admin'] = true;
            session_regenerate_id(true);
            flash_set('success', 'Sikeres bejelentkezés. Üdv az admin irányítópulton!');
        } else {
            flash_set('error', 'Hibás jelszó.');
        }
        header('Location: index.php?view=admin');
        exit;
    }

    if ($action === 'accept') {
        $res = ipset_add($_SERVER['REMOTE_ADDR']);
        flash_set($res['ok'] ? 'success' : 'error',
            $res['msg'] . (isset($res['detail']) ? ' (' . $res['detail'] . ')' : ''));
        header('Location: index.php?view=portal');
        exit;
    }

    /* Admin-műveletek – csak bejelentkezés után */
    if (empty($_SESSION['admin'])) {
        flash_set('error', 'Ehhez a művelethez adminisztrátori jogosultság szükséges.');
        header('Location: index.php?view=admin');
        exit;
    }

    if ($action === 'add_ip') {
        $res = ipset_add(e_clean($_POST['ip'] ?? ''));
        flash_set($res['ok'] ? 'success' : 'error',
            $res['msg'] . (isset($res['detail']) ? ' (' . $res['detail'] . ')' : ''));
        header('Location: index.php?view=admin');
        exit;
    }

    if ($action === 'del_ip') {
        $res = ipset_del(e_clean($_POST['ip'] ?? ''));
        flash_set($res['ok'] ? 'success' : 'error',
            $res['msg'] . (isset($res['detail']) ? ' (' . $res['detail'] . ')' : ''));
        header('Location: index.php?view=admin');
        exit;
    }
}

/* ---------- Nézet kiválasztása ---------- */
$allowedViews = ['home', 'portal', 'admin'];
$view = $_GET['view'] ?? 'home';
if (!in_array($view, $allowedViews, true)) {
    $view = 'home';
}

$flash   = flash_get();
$isAdmin = !empty($_SESSION['admin']);
$guestIp = $_SERVER['REMOTE_ADDR'] ?? 'ismeretlen';
?>
<!DOCTYPE html>
<html lang="hu">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ByteBurger – Vendég Portál | MacMesterek</title>
  <meta name="description" content="ByteBurger vendég Wi-Fi portál és adminisztrációs felület. Mesterremek vizsgaprojekt.">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="assets/style.css">
</head>
<body>

  <!-- ============ Fejléc + szegmentált vezérlő ============ -->
  <header class="site-header">
    <div class="container">
      <nav class="nav" aria-label="Fő navigáció">
        <a href="index.php?view=home" class="brand">
          <img src="assets/images/byteburger-logo.png" alt="ByteBurger Logó" class="header-logo-img">
        </a>
        <span class="brand-tag">Vendég Portál</span>
      </nav>

      <div class="segmented" role="tablist" aria-label="Oldal nézetek">
        <button type="button" class="seg-btn<?= $view === 'home' ? ' active' : '' ?>" data-view="home">Főoldal</button>
        <button type="button" class="seg-btn<?= $view === 'portal' ? ' active' : '' ?>" data-view="portal">Vendég Portál</button>
        <button type="button" class="seg-btn<?= $view === 'admin' ? ' active' : '' ?>" data-view="admin">Admin</button>
      </div>
    </div>
  </header>

  <main>
    <!-- ============ Flash üzenet ============ -->
    <?php if ($flash): ?>
    <div class="container">
      <div class="flash flash-<?= h($flash['type']) ?>"><?= h($flash['msg']) ?></div>
    </div>
    <?php endif; ?>

    <!-- ================================================================
         NÉZET 1: FŐOLDAL (nyilvános weboldal)
    ================================================================ -->
    <section class="view" id="view-home" data-panel="home" <?= $view !== 'home' ? 'hidden' : '' ?>>

      <!-- Hős -->
      <div class="hero">
        <div class="container hero-inner">
          <div>
            <span class="hero-kicker">MacMesterek bemutatja</span>
            <h1>ByteBurger.<br>A jövő gyorsétterme.</h1>
            <p class="hero-sub">
              Frissen sült burgerek, ropogós krumpli és hűsítő italok –
              minden egy helyen, gyorsan és minőségben.
            </p>
            <div class="hero-actions">
              <a href="#menu" class="btn btn-primary">Menü megtekintése</a>
              <a href="#rolunk" class="btn btn-outline">Ismerj meg minket</a>
            </div>
          </div>
          <div class="hero-visual">
            <span class="big-burger" role="img" aria-label="Burger">🍔</span>
          </div>
        </div>
      </div>

      <!-- Rólunk -->
      <div class="section section-white" id="rolunk">
        <div class="container">
          <div class="section-head">
            <h2>Rólunk</h2>
            <p>A ByteBurger egy fiatalos, technológia-központú gyorsétterem-lánc, amely a friss alapanyagokat és a gyors kiszolgálást ötvözi.</p>
          </div>
          <div class="about-grid">
            <article class="card feature-item">
              <span class="fi-icon">🥩</span>
              <div><h3>Friss alapanyagok</h3><p>Naponta frissen érkező húsok, zöldségek és pékáru – soha nem fagyasztott pogácsák.</p></div>
            </article>
            <article class="card feature-item">
              <span class="fi-icon">⚡</span>
              <div><h3>Gyors kiszolgálás</h3><p>Digitális rendelés és okos konyhai folyamatok, hogy kevesebbet várj.</p></div>
            </article>
            <article class="card feature-item">
              <span class="fi-icon">🌱</span>
              <div><h3>Mindenkinek</h3><p>Húsos és vegetáriánus opciók, hogy mindenki megtalálja a kedvencét.</p></div>
            </article>
            <article class="card feature-item">
              <span class="fi-icon">📶</span>
              <div><h3>Ingyenes Wi-Fi</h3><p>Üzleteinkben gyors, vendégbarát Wi-Fi hálózat fogad – csak fogadd el a feltételeket.</p></div>
            </article>
          </div>
        </div>
      </div>

      <!-- Csapat (MacMesterek) -->
      <div class="section section-cream" id="csapat">
        <div class="container">
          <img src="assets/images/macmesterek-logo.png" alt="MacMesterek Logó" class="macmesterek-logo">
          <div class="section-head">
            <h2>A csapatunk</h2>
            <p>Ismerd meg a MacMesterek csapatát, akik a ByteBurger hálózatát és rendszereit tervezik, építik és üzemeltetik.</p>
          </div>
          <div class="team-grid">
            <article class="card team-card">
              <img src="assets/images/csapattag1.jpg" alt="Lestyán Balázs" class="team-avatar-img">
              <h3 class="team-name">Lestyán Balázs</h3>
              <p class="team-role">Vezető Hálózati Mérnök</p>
              <p class="team-quote">„Az én feladatom a topológia létrehozása és konfigurálása"</p>
              <ul class="team-skills">
                <li>Cisco Routing</li><li>VLAN</li><li>IoT Szenzorok</li><li>Linux(Debian/Ubuntu)</li>
              </ul>
            </article>
            <article class="card team-card">
              <img src="assets/images/csapattag2.jpg" alt="Erdővölgyi Bendegúz" class="team-avatar-img">
              <h3 class="team-name">Erdővölgyi Bendegúz</h3>
              <p class="team-role">Rendszeradminisztrátor</p>
              <p class="team-quote">„Az én feladatom, a gerinc kiépítése"</p>
              <ul class="team-skills">
                <li>Windows Server</li><li>Cisco Routing</li><li>Linux (Debian/Ubuntu)</li><li>IoT Szenzorok</li><li>Active Directory</li>
              </ul>
            </article>
            <article class="card team-card">
              <img src="assets/images/csapattag3.jpg" alt="Szabó Gergely" class="team-avatar-img">
              <h3 class="team-name">Szabó Gergely</h3>
              <p class="team-role">IT Támogató / Tesztelő</p>
              <p class="team-quote">„Én felelek a Dokumentációért, tesztelésért és a kliens gépek konfigurálásáért."</p>
              <ul class="team-skills">
                <li>IoT Tesztelés</li><li>Kliens gépek</li><li>Dokumentáció</li>
              </ul>
            </article>
          </div>
        </div>
      </div>

      <!-- Sötét sáv -->
      <div class="feature-band">
        <div class="container">
          <div class="section-head">
            <h2>Számokban a ByteBurger</h2>
            <p class="band-sub">A minőség és a gyorsaság mérhető eredményei.</p>
          </div>
          <div class="band-grid">
            <div class="band-stat"><div class="stat-value">25+</div><div class="stat-label">menüelem a kínálatban</div></div>
            <div class="band-stat"><div class="stat-value">~3 perc</div><div class="stat-label">átlagos várakozási idő</div></div>
            <div class="band-stat"><div class="stat-value">100%</div><div class="stat-label">friss alapanyag</div></div>
          </div>
        </div>
      </div>

      <!-- Menü -->
      <div class="section section-white" id="menu">
        <div class="container">
          <div class="section-head">
            <h2>Menü</h2>
            <p>Válassz kedvedre a friss kínálatunkból, majd tedd a kosaradba!</p>
          </div>
          <div class="filter-bar" id="filterBar" role="tablist" aria-label="Kategória szűrő">
            <button type="button" class="filter-pill active" data-filter="all">Összes</button>
            <?php foreach ($MENU_CATEGORIES as $cat): ?>
            <button type="button" class="filter-pill" data-filter="<?= h($cat['id']) ?>"><?= h($cat['emoji']) ?> <?= h($cat['label']) ?></button>
            <?php endforeach; ?>
          </div>
          <div class="menu-grid" id="menuGrid">
            <?php foreach ($MENU as $item): ?>
              <?= render_menu_card($item) ?>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <!-- Rendelés -->
      <div class="section order-zone section-ceramic" id="rendeles">
        <div class="container">
          <div class="section-head">
            <h2>Rendelés</h2>
            <p>Íme a kosarad tartalma. Ha kész, add le a rendelést!</p>
          </div>
          <div class="order-summary">
            <div class="card order-card">
              <h3>Rendelésed</h3>
              <div id="orderList"></div>
              <div class="order-total"><span>Végösszeg</span><span id="orderTotal">0 Ft</span></div>
            </div>
            <div class="card order-card">
              <h3>Kész vagy?</h3>
              <p class="empty-note">A kosár a böngésződben tárolódik, így nem vesznek el a tételek.</p>
              <button class="btn btn-primary mt-16" id="orderSubmit">Rendelés leadása</button>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ================================================================
         NÉZET 2: VENDÉG PORTÁL
    ================================================================ -->
    <section class="view section-cream" id="view-portal" data-panel="portal" <?= $view !== 'portal' ? 'hidden' : '' ?>>
      <div class="container portal-wrap">
        <?php $guestAllowed = ipset_test($guestIp); ?>
        <div class="section-head">
          <h2>Vendég Wi-Fi portál</h2>
          <p>Csatlakozz a ByteBurger ingyenes Wi-Fi hálózatához.</p>
        </div>

        <div class="portal-grid">
          <div class="card admin-card">
            <h3>Csatlakozási adatok</h3>
            <dl class="kv-list">
              <div class="kv-row"><dt>IP-címed</dt><dd><?= h($guestIp) ?></dd></div>
              <div class="kv-row"><dt>Portál szerver</dt><dd><?= h(PORTAL_IP) ?></dd></div>
              <div class="kv-row"><dt>Állapot</dt>
                <dd><?= $guestAllowed ? '<span class="status-ok">✔ Már engedélyezve</span>' : '<span class="status-pending">⏳ Engedélyezésre vár</span>' ?></dd>
              </div>
            </dl>
          </div>

          <div class="card admin-card">
            <h3>Használati feltételek</h3>
            <div class="terms">
              <p>A hálózat használatával elfogadod az alábbi feltételeket:</p>
              <ul>
                <li>A szolgáltatás kizárólag jogszerű célokra használható.</li>
                <li>Tilos a hálózat túlterhelése vagy más felhasználók zavarása.</li>
                <li>A ByteBurger nem vállal felelősséget a szolgáltatás kieséséért.</li>
                <li>A kapcsolat az elfogadás után 24 óráig érvényes.</li>
              </ul>
            </div>
          </div>

          <div class="card admin-card">
            <h3>Csatlakozás</h3>
            <?php if ($guestAllowed): ?>
              <p class="empty-note">Ez az eszköz már csatlakozott. Jó szórakozást! 🎉</p>
            <?php else: ?>
              <p class="empty-note">A „Feltételek elfogadása" gombbal engedélyezed az eszközöd internet-hozzáférését.</p>
              <form method="post" action="index.php" class="mt-16">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="accept">
                <input type="hidden" name="redirect" value="portal">
                <button type="submit" class="btn btn-primary" style="width:100%">Feltételek elfogadása és Csatlakozás</button>
              </form>
            <?php endif; ?>
          </div>
        </div>

        <p class="portal-note">
          💡 Technikai háttér: elfogadás után a szerver az
          <code>sudo ipset add engedelyezett &lt;IP&gt; -exist</code> paranccsal engedélyezi az eszközt,
          amit az <code>iptables</code> szabály enged tovább az internetre.
        </p>
      </div>
    </section>

    <!-- ================================================================
         NÉZET 3: ADMIN
    ================================================================ -->
    <section class="view section-cream" id="view-admin" data-panel="admin" <?= $view !== 'admin' ? 'hidden' : '' ?>>
      <div class="container admin-wrap">

        <?php if (!$isAdmin): ?>
          <div class="section-head">
            <h2>Admin belépés</h2>
            <p>Jelentkezz be az irányítópult eléréséhez.</p>
          </div>

          <div class="card admin-card login-card">
            <form method="post" action="index.php">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="login">
              <input type="hidden" name="redirect" value="admin">
              <label class="field-label" for="password">Jelszó</label>
              <input class="field-input" type="password" id="password" name="password" autocomplete="current-password" required>
              <button type="submit" class="btn btn-sky mt-16" style="width:100%">Belépés</button>
            </form>
            <p class="demo-note mt-16">
              ℹ️ <strong>Demó jelszó:</strong> <code>AdminTest123</code>
              (vizsgaprojekt – valós telepítésnél mindenképp cseréld le!)
            </p>
          </div>

        <?php else: ?>
          <div class="section-head">
            <h2>Admin irányítópult</h2>
            <p>Engedélyezett IP-címek kezelése az <code>engedelyezett</code> ipset halmazban.</p>
          </div>

          <div class="admin-actions">
            <span class="welcome">Bejelentkezve ✅</span>
            <a class="btn btn-ghost" href="index.php?logout=1">Kijelentkezés</a>
          </div>

          <div class="admin-grid">
            <div class="card admin-card admin-card-lg">
              <h3>Engedélyezett IP-címek</h3>
              <?php $list = ipset_list_members(); ?>
              <?php if (!$list['ok']): ?>
                <p class="flash flash-error"><?= h($list['msg']) ?></p>
                <?php if (isset($list['detail']) && $list['detail'] !== ''): ?>
                  <pre class="pre-box"><?= h($list['detail']) ?></pre>
                <?php endif; ?>
              <?php elseif (count($list['ips']) === 0): ?>
                <p class="empty-note">Jelenleg nincs engedélyezett IP-cím.</p>
              <?php else: ?>
                <ul class="ip-list">
                  <?php foreach ($list['ips'] as $ip): ?>
                    <li class="ip-row">
                      <span class="ip-addr"><?= h($ip) ?></span>
                      <form method="post" action="index.php" class="ip-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="del_ip">
                        <input type="hidden" name="redirect" value="admin">
                        <input type="hidden" name="ip" value="<?= h($ip) ?>">
                        <button type="submit" class="btn btn-ghost btn-danger" onclick="return confirm('Biztosan tiltod ezt az IP-címet?');">Tiltás</button>
                      </form>
                    </li>
                  <?php endforeach; ?>
                </ul>
              <?php endif; ?>
            </div>

            <div class="card admin-card admin-card-lg">
              <h3>IP-cím manuális engedélyezése</h3>
              <form method="post" action="index.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add_ip">
                <input type="hidden" name="redirect" value="admin">
                <label class="field-label" for="ip">IP-cím</label>
                <input class="field-input" type="text" id="ip" name="ip" placeholder="pl. 192.168.10.42" pattern="^[0-9a-fA-F:.]+$" required>
                <button type="submit" class="btn btn-primary mt-16" style="width:100%">Engedélyezés</button>
              </form>
              <p class="demo-note mt-16">
                💡 Ez a művelet a <code>sudo ipset add engedelyezett &lt;IP&gt; -exist</code> parancsot futtatja.
              </p>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </section>
  </main>

  <!-- ============ Lábléc ============ -->
  <footer class="site-footer">
    <div class="container">
      <div class="footer-grid">
        <div>
          <h4>🍔 ByteBurger</h4>
          <p>A jövő gyorsétterme. Frissen, gyorsan, minőségben.</p>
        </div>
        <div>
          <h4>Elérhetőség</h4>
          <ul class="footer-links">
            <li><a href="mailto:info@byteburger.hu">info@byteburger.hu</a></li>
            <li><a href="tel:+3612345678">+36 1 234 5678</a></li>
          </ul>
        </div>
        <div>
          <h4>Hálózat</h4>
          <ul class="footer-links">
            <li><span>Portál IP: <?= h(PORTAL_IP) ?></span></li>
            <li><span>ipset: <?= h(IPSET_NAME) ?></span></li>
          </ul>
        </div>
      </div>
      <div class="footer-bottom">
        © 2026 ByteBurger – MacMesterek · Mesterremek 13. Hálózatos rendszergazda.
        Captive portál demó (Raspberry Pi + Apache2 + PHP + ipset/iptables).
      </div>
    </div>
  </footer>

  <!-- ============ Lebegő kosár gomb ============ -->
  <button class="cart-fab" id="cartFab" aria-label="Kosár megnyitása">
    🛒 <span class="cart-count" id="cartCount">0</span>
  </button>

  <!-- ============ Kosár fiók ============ -->
  <div class="cart-overlay" id="cartOverlay"></div>
  <aside class="cart-drawer" id="cartDrawer" aria-label="Kosár">
    <div class="cart-head">
      <h3>A kosarad</h3>
      <button class="cart-close" id="cartClose" aria-label="Bezárás">×</button>
    </div>
    <div class="cart-items" id="cartItems"></div>
    <div class="cart-foot">
      <div class="cf-total"><span>Végösszeg</span><span id="cartTotal">0 Ft</span></div>
      <button class="btn btn-primary" id="checkoutBtn">Rendelés leadása</button>
    </div>
  </aside>

  <!-- ============ Kioszk modál (termékválasztás) ============ -->
  <div class="kiosk-overlay" id="kioskOverlay">
    <div class="kiosk-modal" id="kioskContent"></div>
  </div>

  <!-- ============ Modál (rendelés összegzés) ============ -->
  <div class="modal-overlay" id="modalOverlay">
    <div class="modal" id="modalContent"></div>
  </div>

  <script>const MENU = <?= json_encode($MENU, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
  <script src="assets/app.js"></script>
</body>
</html>
