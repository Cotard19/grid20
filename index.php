<?php
session_start();

const STORAGE_DIRECTORY = __DIR__ . '/storage';
const USERS_FILE = STORAGE_DIRECTORY . '/users.json';
const PILOTS_FILE = STORAGE_DIRECTORY . '/pilots.json';

function escapeHtml(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function redirectTo(string $location = 'index.php')
{
    header('Location: ' . $location);
    exit;
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function readJsonFile(string $filePath, array $defaultValue): array
{
    if (!file_exists($filePath)) {
        return $defaultValue;
    }

    $contents = file_get_contents($filePath);
    if ($contents === false) {
        throw new RuntimeException('Veri dosyası okunamadı. Dosya izinlerini kontrol edin.');
    }

    try {
        $decoded = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $exception) {
        throw new RuntimeException('JSON veri dosyası bozuk. Mevcut veri korunması için işlem durduruldu.');
    }

    if (!is_array($decoded)) {
        throw new RuntimeException('JSON dosyasının yapısı beklenenden farklı. Veri değiştirilmedi.');
    }

    return $decoded;
}

function writeJsonFile(string $filePath, array $data): void
{
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    $temporaryPath = $filePath . '.tmp';

    if (file_put_contents($temporaryPath, $json, LOCK_EX) === false) {
        throw new RuntimeException('Veri geçici dosyaya yazılamadı. Dosya izinlerini kontrol edin.');
    }

    if (!rename($temporaryPath, $filePath)) {
        unlink($temporaryPath);
        throw new RuntimeException('Yeni veri dosyası kaydedilemedi. Eski kayıtlar korundu.');
    }
}

function prepareStorage(): void
{
    if (!is_dir(STORAGE_DIRECTORY) && !mkdir(STORAGE_DIRECTORY, 0755, true) && !is_dir(STORAGE_DIRECTORY)) {
        throw new RuntimeException('Veri klasörü oluşturulamadı.');
    }

    $accessRules = "Require all denied\n";
    $rulesPath = STORAGE_DIRECTORY . '/.htaccess';
    if (!file_exists($rulesPath) && file_put_contents($rulesPath, $accessRules, LOCK_EX) === false) {
        throw new RuntimeException('Veri klasörü için erişim koruması oluşturulamadı.');
    }

    if (!file_exists(USERS_FILE)) {
        $demoUser = [[
            'username' => 'demo',
            'password_hash' => password_hash('grid20pit', PASSWORD_DEFAULT),
        ]];
        writeJsonFile(USERS_FILE, $demoUser);
    }

    if (!file_exists(PILOTS_FILE)) {
        writeJsonFile(PILOTS_FILE, []);
    }
}

function requireCsrfToken(): void
{
    $submittedToken = $_POST['csrf_token'] ?? '';
    $sessionToken = $_SESSION['csrf_token'] ?? '';

    if (!is_string($submittedToken) || !is_string($sessionToken) || !hash_equals($sessionToken, $submittedToken)) {
        throw new RuntimeException('Güvenlik doğrulaması başarısız oldu. Sayfayı yenileyip tekrar deneyin.');
    }
}

function getTextInput(array $input, string $fieldName): string
{
    $value = $input[$fieldName] ?? '';
    if (!is_string($value)) {
        throw new InvalidArgumentException('Form alanlarına metin veya tek bir sayı girilmelidir.');
    }

    return trim($value);
}

function validatePilotInput(array $input): array
{
    $pilot = [
        'name' => getTextInput($input, 'name'),
        'team' => getTextInput($input, 'team'),
        'number' => getTextInput($input, 'number'),
        'country' => getTextInput($input, 'country'),
    ];

    if ($pilot['name'] === '' || mb_strlen($pilot['name']) > 60) {
        throw new InvalidArgumentException('Pilot adı boş olamaz ve 60 karakteri geçemez.');
    }

    if ($pilot['team'] === '' || mb_strlen($pilot['team']) > 60) {
        throw new InvalidArgumentException('Takım adı boş olamaz ve 60 karakteri geçemez.');
    }

    if ($pilot['country'] === '' || mb_strlen($pilot['country']) > 50) {
        throw new InvalidArgumentException('Ülke boş olamaz ve 50 karakteri geçemez.');
    }

    if ($pilot['number'] === '' || !ctype_digit($pilot['number']) || (int) $pilot['number'] > 99) {
        throw new InvalidArgumentException('Araç numarası 0 ile 99 arasında bir tam sayı olmalıdır.');
    }

    $pilot['number'] = (int) $pilot['number'];
    return $pilot;
}

function findPilotIndex(array $pilots, string $id): ?int
{
    foreach ($pilots as $index => $pilot) {
        if (isset($pilot['id']) && hash_equals((string) $pilot['id'], $id)) {
            return $index;
        }
    }

    return null;
}

try {
    prepareStorage();
    $users = readJsonFile(USERS_FILE, []);
    $pilots = readJsonFile(PILOTS_FILE, []);
} catch (Throwable $exception) {
    $storageError = $exception->getMessage();
    $users = [];
    $pilots = [];
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($storageError)) {
    try {
        requireCsrfToken();
        $action = $_POST['action'] ?? '';

        if ($action === 'login') {
            $username = getTextInput($_POST, 'username');
            $password = $_POST['password'] ?? '';
            if (!is_string($password)) {
                throw new InvalidArgumentException('Parola alanı metin olmalıdır.');
            }
            $authenticatedUser = null;

            foreach ($users as $user) {
                if (($user['username'] ?? '') === $username && password_verify($password, $user['password_hash'] ?? '')) {
                    $authenticatedUser = $user;
                    break;
                }
            }

            if ($authenticatedUser === null) {
                throw new InvalidArgumentException('Kullanıcı adı veya parola hatalı.');
            }

            session_regenerate_id(true);
            $_SESSION['username'] = $authenticatedUser['username'];
            setFlash('success', 'GRID 20 arşivine giriş yaptın.');
            redirectTo();
        }

        if ($action === 'logout') {
            $_SESSION = [];
            session_regenerate_id(true);
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            setFlash('success', 'Oturumun kapatıldı.');
            redirectTo();
        }

        if (empty($_SESSION['username'])) {
            redirectTo();
        }

        if ($action === 'save_pilot') {
            $pilotData = validatePilotInput($_POST);
            $pilotId = getTextInput($_POST, 'id');

            if ($pilotId === '') {
                $pilotData['id'] = bin2hex(random_bytes(8));
                $pilotData['created_at'] = date(DATE_ATOM);
                $pilots[] = $pilotData;
                writeJsonFile(PILOTS_FILE, $pilots);
                setFlash('success', 'Pilot arşive eklendi.');
            } else {
                $pilotIndex = findPilotIndex($pilots, $pilotId);
                if ($pilotIndex === null) {
                    throw new InvalidArgumentException('Düzenlenecek pilot bulunamadı. Hiçbir kayıt değiştirilmedi.');
                }

                $pilotData['id'] = $pilots[$pilotIndex]['id'];
                $pilotData['created_at'] = $pilots[$pilotIndex]['created_at'] ?? date(DATE_ATOM);
                $pilots[$pilotIndex] = $pilotData;
                writeJsonFile(PILOTS_FILE, $pilots);
                setFlash('success', 'Pilot bilgileri güncellendi.');
            }

            redirectTo();
        }

        if ($action === 'delete_pilot') {
            $pilotId = getTextInput($_POST, 'id');
            $pilotIndex = findPilotIndex($pilots, $pilotId);

            if ($pilotIndex === null) {
                throw new InvalidArgumentException('Silinecek pilot bulunamadı. Hiçbir kayıt değiştirilmedi.');
            }

            array_splice($pilots, $pilotIndex, 1);
            writeJsonFile(PILOTS_FILE, $pilots);
            setFlash('success', 'Pilot arşivden silindi.');
            redirectTo();
        }

        throw new InvalidArgumentException('İstenen işlem tanınmadı.');
    } catch (Throwable $exception) {
        setFlash('error', $exception->getMessage());
        redirectTo();
    }
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$isLoggedIn = !empty($_SESSION['username']);
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>GRID 20 | Formula 1 Pilot Arşivi</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php if (isset($storageError)): ?>
        <main class="login-shell">
            <section class="login-card">
                <a class="brand" href="index.php"><span class="brand-mark">G</span> GRID <b>20</b></a>
                <h1>Veri klasörü açılamadı<span>.</span></h1>
                <p class="message error"><?= escapeHtml($storageError) ?></p>
                <p class="muted">Mevcut kayıtlar korunmak için değiştirilmedi. Klasör izinlerini ve JSON dosyalarını kontrol et.</p>
            </section>
        </main>
    <?php elseif (!$isLoggedIn): ?>
        <main class="login-shell">
            <section class="login-card">
                <a class="brand" href="index.php"><span class="brand-mark">G</span> GRID <b>20</b></a>
                <p class="eyebrow">FORMULA 1 · DRIVER DATABASE</p>
                <h1>Arşive giriş<span>.</span></h1>
                <p class="intro-copy">Pilot kayıtlarını yönetmek için lütfen giriş yap.</p>

                <?php if ($flash): ?>
                    <p class="message <?= escapeHtml($flash['type']) ?>"><?= escapeHtml($flash['message']) ?></p>
                <?php endif; ?>

                <form class="login-form" method="post" action="index.php">
                    <input type="hidden" name="csrf_token" value="<?= escapeHtml($_SESSION['csrf_token']) ?>">
                    <input type="hidden" name="action" value="login">
                    <label for="username">Kullanıcı adı</label>
                    <input id="username" name="username" type="text" autocomplete="username" required maxlength="40">
                    <label for="password">Parola</label>
                    <input id="password" name="password" type="password" autocomplete="current-password" required>
                    <button class="add-button full-button" type="submit">Giriş yap</button>
                </form>
                <p class="login-hint">Proje deneme hesabı README dosyasında bulunuyor</p>
            </section>
        </main>
    <?php else: ?>
        <main class="page-shell">
            <header class="topbar">
                <a class="brand" href="index.php"><span class="brand-mark">G</span> GRID <b>20</b></a>
                <div class="account-area">
                    <span class="season-label">PILOT ARCHIVE · 2026</span>
                    <form method="post" action="index.php">
                        <input type="hidden" name="csrf_token" value="<?= escapeHtml($_SESSION['csrf_token']) ?>">
                        <input type="hidden" name="action" value="logout">
                        <button class="quiet-button" type="submit">Çıkış</button>
                    </form>
                </div>
            </header>

            <section class="intro">
                <p class="eyebrow">FORMULA 1 · DRIVER DATABASE</p>
                <h1>Pilot arşivi<span>.</span></h1>
                <p class="intro-copy">Griddeki pilotların ismini , araç numaralarını ve takımını tek arayüzde görmeyi sağlayan bir tasarım</p>
            </section>

            <?php if ($flash): ?>
                <p class="message <?= escapeHtml($flash['type']) ?>" role="status"><?= escapeHtml($flash['message']) ?></p>
            <?php endif; ?>

            <section class="toolbar" aria-label="Pilot arşivi araçları">
                <label class="search-box">
                    <span aria-hidden="true">⌕</span>
                    <input id="pilot-search" type="search" placeholder="Pilot, takım veya ülke ara..." aria-label="Pilot ara">
                </label>
                <button class="theme-button" type="button" aria-label="Renk temasını değiştir">◐ <span>Tema</span></button>
                <button class="add-button" id="open-add-dialog" type="button">＋ Pilot ekle</button>
            </section>

            <section class="archive-panel" aria-labelledby="archive-title">
                <div class="panel-heading">
                    <div><p class="eyebrow">Grid Directory</p><h2 id="archive-title">Pilotlar <span class="count" id="pilot-count"><?= count($pilots) ?></span></h2></div>
                    <span class="panel-note">Kayıtlar json dosyasında bulunuyor</span>
                </div>

                <?php if ($pilots === []): ?>
                    <div class="empty-state" id="empty-state">
                        <div class="empty-icon">20</div>
                        <h3>Henüz pilot eklenmedi</h3>
                        <p>İlk pilot kaydını ekleyerek arşivini oluşturmaya başlayabilirsiniz</p>
                    </div>
                <?php else: ?>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>NUMARA</th><th>PİLOT</th><th>TAKIM</th><th>ÜLKE</th><th>İŞLEMLER</th></tr></thead>
                            <tbody id="pilot-list">
                                <?php foreach ($pilots as $pilot): ?>
                                    <tr class="pilot-row" data-search="<?= escapeHtml(mb_strtolower($pilot['name'] . ' ' . $pilot['team'] . ' ' . $pilot['country'], 'UTF-8')) ?>">
                                        <td><span class="number-badge">#<?= escapeHtml((string) $pilot['number']) ?></span></td>
                                        <td class="pilot-name"><?= escapeHtml($pilot['name']) ?></td>
                                        <td><?= escapeHtml($pilot['team']) ?></td>
                                        <td><?= escapeHtml($pilot['country']) ?></td>
                                        <td class="row-actions">
                                            <button class="edit-button" type="button"
                                                data-id="<?= escapeHtml($pilot['id']) ?>"
                                                data-name="<?= escapeHtml($pilot['name']) ?>"
                                                data-team="<?= escapeHtml($pilot['team']) ?>"
                                                data-number="<?= escapeHtml((string) $pilot['number']) ?>"
                                                data-country="<?= escapeHtml($pilot['country']) ?>">Düzenle</button>
                                            <form method="post" action="index.php" class="inline-form" onsubmit="return confirm('Bu pilotu silmek istediğine emin misin?')">
                                                <input type="hidden" name="csrf_token" value="<?= escapeHtml($_SESSION['csrf_token']) ?>">
                                                <input type="hidden" name="action" value="delete_pilot">
                                                <input type="hidden" name="id" value="<?= escapeHtml($pilot['id']) ?>">
                                                <button class="delete-button" type="submit">Sil</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <p class="no-results" id="no-results" hidden>Uygun pilot bulunamadı</p>
                <?php endif; ?>
            </section>

            <footer><span>GRID 20</span><span>Personal Driver Archive</span></footer>
        </main>

        <dialog class="pilot-dialog" id="pilot-dialog">
            <form method="post" action="index.php" id="pilot-form">
                <div class="dialog-heading">
                    <div><p class="eyebrow">Grid Directory</p><h2 id="dialog-title">Yeni pilot</h2></div>
                    <button class="close-dialog" id="close-dialog" type="button" aria-label="Formu kapat">×</button>
                </div>
                <input type="hidden" name="csrf_token" value="<?= escapeHtml($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="save_pilot">
                <input type="hidden" name="id" id="pilot-id" value="">
                <label for="pilot-name">Pilot adı</label>
                <input id="pilot-name" name="name" type="text" maxlength="60" required>
                <label for="pilot-team">Takım</label>
                <input id="pilot-team" name="team" type="text" maxlength="60" required>
                <label for="pilot-number">Araç numarası</label>
                <input id="pilot-number" name="number" type="number" min="0" max="99" required>
                <label for="pilot-country">Ülke</label>
                <input id="pilot-country" name="country" type="text" maxlength="50" required>
                <div class="dialog-actions">
                    <button class="quiet-button" id="cancel-dialog" type="button">İptal</button>
                    <button class="add-button" type="submit">Kaydet</button>
                </div>
            </form>
        </dialog>
    <?php endif; ?>
    <script src="app.js"></script>
</body>
</html>
