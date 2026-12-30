<?php
session_start();
require_once 'common.php';

header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');

$mode_code = $_GET['mode_code'] ?? $_SESSION['mode_code'] ?? null;
$account = is_string($mode_code) ? getAccessAccount($mode_code) : null;
if (!$account || $account['mode_name'] !== 'admin') {
    http_response_code(403);
    die('Fehler: Zugriff verweigert.');
}
$_SESSION['mode_code'] = $mode_code;

if (empty($_SESSION['access_accounts_csrf'])) {
    $_SESSION['access_accounts_csrf'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['access_accounts_csrf'];
$accounts = getAllAccessAccounts();
$error = '';
$message = $_SESSION['access_accounts_message'] ?? '';
unset($_SESSION['access_accounts_message']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf'] ?? null;
    $action = $_POST['action'] ?? null;
    if (!is_string($token) || !hash_equals($csrf, $token)) {
        http_response_code(403);
        $error = 'Ungültige Anfrage. Bitte laden Sie die Seite erneut.';
    } elseif (!is_string($action) || !in_array($action, ['add', 'update', 'delete'], true)) {
        http_response_code(400);
        $error = 'Unbekannte Aktion.';
    } else {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $target = null;
        if ($action !== 'add') {
            foreach ($accounts as $entry) {
                if ((int)$entry['id'] === $id) {
                    $target = $entry;
                    break;
                }
            }
            if (!$target) {
                $error = 'Benutzer nicht gefunden.';
            } elseif ($action === 'delete' && $id === (int)$account['id']) {
                $error = 'Der eigene Zugang kann nicht gelöscht werden.';
            }
        }

        if ($error === '' && $action !== 'delete') {
            $user_name = $_POST['user_name'] ?? null;
            $mode_name = $_POST['mode_name'] ?? null;
            $marker_color = $_POST['marker_color'] ?? null;
            $active_input = $_POST['is_active'] ?? '0';
            $user_name = is_string($user_name) ? trim($user_name) : '';
            if (!preg_match('/^.{1,100}$/su', $user_name)) {
                $error = 'Der Name muss aus gültigem Text mit 1 bis 100 Zeichen bestehen.';
            } elseif (!is_string($mode_name) || !in_array($mode_name, ['view', 'normal', 'edit', 'admin'], true)) {
                $error = 'Ungültiger Zugriffsmodus.';
            } elseif (!is_string($marker_color) || !preg_match('/^#[0-9a-fA-F]{6}$/D', $marker_color)) {
                $error = 'Die Farbe muss dem Format #RRGGBB entsprechen.';
            } elseif (!is_string($active_input) || !in_array($active_input, ['0', '1'], true)) {
                $error = 'Ungültiger Aktivstatus.';
            } else {
                $is_active = (int)$active_input;
                $flag_mark = isset($_POST['flag_mark']) ? 1 : 0;
                $flag_shelf_admin = isset($_POST['flag_shelf_admin']) ? 1 : 0;
                $flag_shelf_image = isset($_POST['flag_shelf_image']) ? 1 : 0;
                $flag_rotate = isset($_POST['flag_rotate']) ? 1 : 0;
                if ($action === 'update' && $id === (int)$account['id'] && ($mode_name !== 'admin' || !$is_active)) {
                    $error = 'Der eigene Admin-Zugang kann nicht deaktiviert oder herabgestuft werden.';
                }
            }
        }

        if ($error === '') {
            try {
                if ($action === 'add') {
                    $success = addAccessAccount(bin2hex(random_bytes(20)), $mode_name, $user_name, $marker_color, $is_active, $flag_mark, $flag_shelf_admin, $flag_shelf_image, $flag_rotate);
                } elseif ($action === 'update') {
                    $success = updateAccessAccount($id, $mode_name, $user_name, $marker_color, $is_active, $flag_mark, $flag_shelf_admin, $flag_shelf_image, $flag_rotate);
                } else {
                    $success = deleteAccessAccount($id);
                }
                if ($success) {
                    $_SESSION['access_accounts_message'] = 'Benutzer erfolgreich gespeichert.';
                    header('Location: pflege_benutzer.php', true, 303);
                    exit;
                }
                $error = 'Die Änderung konnte nicht gespeichert werden.';
            } catch (mysqli_sql_exception $e) {
                error_log('Benutzerverwaltung: ' . $e->getMessage());
                $error = 'Datenbankfehler. Die Änderung konnte nicht gespeichert werden.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Benutzer verwalten - Bookshelf</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 20px; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: linear-gradient(135deg, #667eea, #764ba2); min-height: 100vh; }
        .container { max-width: 1000px; margin: auto; background: white; border-radius: 10px; overflow: hidden; }
        header { padding: 30px; color: white; background: #667eea; }
        header h1 { margin: 0 0 15px; }
        header a { color: white; }
        main { padding: 30px; }
        h2 { border-bottom: 3px solid #667eea; padding-bottom: 10px; }
        .account { border: 1px solid #ddd; border-radius: 5px; padding: 15px; margin-bottom: 15px; }
        .fields { display: flex; flex-wrap: wrap; gap: 15px; align-items: end; }
        .field { flex: 1 1 150px; }
        .code { flex: 2 1 300px; }
        label { display: block; font-weight: 500; margin-bottom: 5px; }
        input[type="text"], select { width: 100%; padding: 8px; border: 1px solid #aaa; border-radius: 5px; font: inherit; }
        input[type="color"] { width: 60px; height: 38px; }
        button { padding: 9px 16px; border: 0; border-radius: 5px; color: white; background: #5263c8; cursor: pointer; font: inherit; }
        .delete { background: #b52b20; margin-top: 12px; }
        .alert { padding: 15px; margin-bottom: 15px; border-radius: 5px; }
        .error { background: #f8d7da; color: #721c24; }
        .success { background: #d4edda; color: #155724; }
        .notice { color: #555; }
    </style>
</head>
<body>
<div class="container">
    <header>
        <h1>Benutzer verwalten</h1>
        <a href="index.php">← Zurück zur Übersicht</a>
    </header>
    <main>
        <?php if ($error !== ''): ?>
            <p class="alert error" role="alert"><?php echo htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></p>
        <?php elseif ($message !== ''): ?>
            <p class="alert success" role="status"><?php echo htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></p>
        <?php endif; ?>
        <p class="notice">Der Mode-Code ist der Zugangsschlüssel. Geben Sie ihn nur an die jeweilige Person weiter.</p>
        <p class="notice">Beim Löschen eines Benutzers werden auch alle zugehörigen Markierungen gelöscht. Deaktivierte Zugänge und ihre Markierungen bleiben erhalten.</p>

        <h2>Neuen Benutzer anlegen</h2>
        <form method="post" class="account">
            <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="action" value="add">
            <div class="fields">
                <div class="field"><label for="new-name">Name</label><input id="new-name" type="text" name="user_name" maxlength="100" required></div>
                <div class="field"><label for="new-mode">Modus</label><select id="new-mode" name="mode_name"><option value="view">Lesen</option><option value="edit">Bearbeiten</option><option value="admin">Admin</option></select></div>
                <div><label for="new-color">Markierungsfarbe</label><input id="new-color" type="color" name="marker_color" value="#e74c3c"></div>
                <div><label for="new-active">Aktiv</label><input id="new-active" type="checkbox" name="is_active" value="1" checked></div>
                <div><label for="new-flag-mark">Markieren</label><input id="new-flag-mark" type="checkbox" name="flag_mark" value="1"></div>
                <div><label for="new-flag-shelf-admin">Regale pflegen</label><input id="new-flag-shelf-admin" type="checkbox" name="flag_shelf_admin" value="1"></div>
                <div><label for="new-flag-shelf-image">Bilder hinzufügen/löschen</label><input id="new-flag-shelf-image" type="checkbox" name="flag_shelf_image" value="1"></div>
                <div><label for="new-flag-rotate">Bilder drehen</label><input id="new-flag-rotate" type="checkbox" name="flag_rotate" value="1"></div>
                <button type="submit">Anlegen</button>
            </div>
        </form>

        <h2>Vorhandene Benutzer</h2>
        <?php foreach ($accounts as $entry): ?>
            <?php $id = (int)$entry['id']; $self = $id === (int)$account['id']; ?>
            <div class="account">
                <form method="post">
                    <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="id" value="<?php echo $id; ?>">
                    <div class="fields">
                        <div class="field"><label for="name-<?php echo $id; ?>">Name<?php echo $self ? ' (Sie)' : ''; ?></label><input id="name-<?php echo $id; ?>" type="text" name="user_name" maxlength="100" required value="<?php echo htmlspecialchars($entry['user_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"></div>
                        <div class="field">
                            <label for="mode-<?php echo $id; ?>">Modus</label>
                            <select id="mode-<?php echo $id; ?>" name="mode_name">
                                <?php foreach (['view' => 'Lesen', 'normal' => 'Lesen (normal)', 'edit' => 'Bearbeiten', 'admin' => 'Admin'] as $value => $label): ?>
                                    <?php if ($value !== 'normal' || $entry['mode_name'] === 'normal'): ?>
                                    <option value="<?php echo $value; ?>"<?php echo $entry['mode_name'] === $value ? ' selected' : ''; ?>><?php echo $label; ?></option>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div><label for="color-<?php echo $id; ?>">Markierungsfarbe</label><input id="color-<?php echo $id; ?>" type="color" name="marker_color" value="<?php echo htmlspecialchars($entry['marker_color'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"></div>
                        <div><label for="active-<?php echo $id; ?>">Aktiv</label><input id="active-<?php echo $id; ?>" type="checkbox" name="is_active" value="1"<?php echo $entry['is_active'] ? ' checked' : ''; ?>></div>
                        <div><label for="fmark-<?php echo $id; ?>">Markieren</label><input id="fmark-<?php echo $id; ?>" type="checkbox" name="flag_mark" value="1"<?php echo $entry['flag_mark'] ? ' checked' : ''; ?>></div>
                        <div><label for="fshelf-<?php echo $id; ?>">Regale pflegen</label><input id="fshelf-<?php echo $id; ?>" type="checkbox" name="flag_shelf_admin" value="1"<?php echo $entry['flag_shelf_admin'] ? ' checked' : ''; ?>></div>
                        <div><label for="fimage-<?php echo $id; ?>">Bilder hinzufügen/löschen</label><input id="fimage-<?php echo $id; ?>" type="checkbox" name="flag_shelf_image" value="1"<?php echo $entry['flag_shelf_image'] ? ' checked' : ''; ?>></div>
                        <div><label for="frotate-<?php echo $id; ?>">Bilder drehen</label><input id="frotate-<?php echo $id; ?>" type="checkbox" name="flag_rotate" value="1"<?php echo $entry['flag_rotate'] ? ' checked' : ''; ?>></div>
                        <div class="code"><label for="code-<?php echo $id; ?>">Mode-Code</label><input id="code-<?php echo $id; ?>" type="text" readonly value="<?php echo htmlspecialchars($entry['mode_id'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"></div>
                        <button type="submit">Speichern</button>
                    </div>
                </form>
                <?php if (!$self): ?>
                <form method="post" onsubmit="return confirm('Benutzer und alle zugehörigen Markierungen wirklich löschen?');">
                    <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?php echo $id; ?>">
                    <button class="delete" type="submit">Benutzer löschen</button>
                </form>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </main>
</div>
</body>
</html>
