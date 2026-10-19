<?php
// Admin only — see admin_auth.php.
require_once __DIR__ . '/../lib/admin_auth.php';
admin_require_login(true);

/**
 * Players tab actions (POST, multipart so a photo can come along):
 *   action=add          name, positions (csv), gender, [photo] (file; default picture if none)
 *   action=update       player_id, name, positions, gender, [photo]
 *   action=set_status   player_id, status (1 = roster, 0 = former)
 *   action=delete       player_id — former players with no stats/attendance only
 *   action=setup_preview / setup_apply   the one-time photo/roster setup
 * Always answers JSON: {success, error?, player?, ...}
 */

header('Content-Type: application/json');
require __DIR__ . '/../dbConfig.php';
require_once __DIR__ . '/../lib/players_lib.php';

const VALID_POSITIONS = ['GK', 'RB', 'CB', 'LB', 'CDM', 'CM', 'CAM', 'RM', 'LM', 'RW', 'LW', 'ST', 'CF'];

function respond(array $data): void {
    echo json_encode($data);
    exit;
}

// Anything unexpected comes back as a readable JSON error instead of a bare
// 500 (production hides PHP error text, so "Server error (500): no details"
// was all the admin page could show).
set_exception_handler(static function (Throwable $e): void {
    if (!headers_sent()) {
        http_response_code(200);
    }
    echo json_encode(['success' => false, 'error' => 'Server error: ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')']);
});
register_shutdown_function(static function (): void {
    $err = error_get_last();
    if ($err !== null && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        if (!headers_sent()) {
            http_response_code(200);
            header('Content-Type: application/json');
        }
        echo json_encode(['success' => false, 'error' => 'Server error: ' . $err['message'] . ' (' . basename($err['file']) . ':' . $err['line'] . ')']);
    }
});

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(['success' => false, 'error' => 'POST only']);
}
// A photo bigger than the server's upload limit arrives as an empty POST.
if ($_POST === [] && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    respond(['success' => false, 'error' => 'That upload was too large for the server.']);
}

$con = mysqli_connect($localhost, $DBusername, $DBpassword, $database);
$action = (string) ($_POST['action'] ?? '');

/** @return array{0:?string,1:list<string>,2:string,3:string} [error, positions, gender, name] */
function read_player_fields(): array {
    $name = trim(preg_replace('/\s+/', ' ', (string) ($_POST['name'] ?? '')));
    // strlen, not mb_strlen: the mbstring extension isn't on every host
    // (it wasn't on ours — this crashed the add form with a bare 500).
    if ($name === '' || strlen($name) > 40) {
        return ['Enter a name (up to 40 characters).', [], '', $name];
    }
    if (players_special_status($name) !== null) {
        return ['"' . $name . '" is reserved.', [], '', $name];
    }
    $positions = array_values(array_unique(array_intersect(
        array_map('trim', explode(',', strtoupper((string) ($_POST['positions'] ?? '')))),
        VALID_POSITIONS
    )));
    $gender = in_array($_POST['gender'] ?? '', ['M', 'F'], true) ? $_POST['gender'] : '';

    return [null, $positions, $gender, $name];
}

/** The uploaded photo's temp path, or null if none was sent. Errors respond directly. */
function uploaded_photo(): ?string {
    $f = $_FILES['photo'] ?? null;
    if ($f === null || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
        respond(['success' => false, 'error' => 'The photo didn\'t upload (error ' . (int) $f['error'] . ').']);
    }

    return $f['tmp_name'];
}

function player_payload(mysqli $con, string $id): ?array {
    foreach (players_load($con, [PLAYER_STATUS_ROSTER, PLAYER_STATUS_FORMER]) as $p) {
        if ($p['player_id'] === $id) {
            return $p;
        }
    }

    return null;
}

switch ($action) {
    case 'add':
        [$err, $positions, $gender, $name] = read_player_fields();
        if ($err !== null) {
            respond(['success' => false, 'error' => $err]);
        }
        if ($positions === []) {
            respond(['success' => false, 'error' => 'Pick at least one position.']);
        }
        if (players_name_taken($con, $name)) {
            respond(['success' => false, 'error' => 'There\'s already a player named "' . $name . '". Use a different name (e.g. add an initial).']);
        }
        $id = players_new_id($con);
        // The photo is optional — without one they get the grey default
        // picture until one is added with Edit. If one was sent, save it
        // first: if that fails, nothing gets added half-way.
        $photo = uploaded_photo();
        if ($photo !== null) {
            $photoErr = players_save_photo($id, $photo);
            if ($photoErr !== '') {
                respond(['success' => false, 'error' => $photoErr]);
            }
        }
        $status = PLAYER_STATUS_ROSTER;
        $stmt = mysqli_prepare($con, 'INSERT INTO players (player_id, player_name, status) VALUES (?, ?, ?)');
        mysqli_stmt_bind_param($stmt, 'ssi', $id, $name, $status);
        if (!mysqli_stmt_execute($stmt)) {
            @unlink((string) players_photo_file($id));
            respond(['success' => false, 'error' => 'Couldn\'t save the player.']);
        }
        players_save_lineup_data($id, $positions, $gender);
        respond(['success' => true, 'player' => player_payload($con, $id)]);

    case 'update':
        $id = (string) ($_POST['player_id'] ?? '');
        $existing = players_find($con, $id);
        if ($existing === null || players_special_status($existing['player_name']) !== null) {
            respond(['success' => false, 'error' => 'Unknown player.']);
        }
        [$err, $positions, $gender, $name] = read_player_fields();
        if ($err !== null) {
            respond(['success' => false, 'error' => $err]);
        }
        if (players_name_taken($con, $name, $id)) {
            respond(['success' => false, 'error' => 'There\'s already a player named "' . $name . '".']);
        }
        $photo = uploaded_photo();
        if ($photo !== null) {
            $photoErr = players_save_photo($id, $photo);
            if ($photoErr !== '') {
                respond(['success' => false, 'error' => $photoErr]);
            }
        }
        if ($name !== $existing['player_name']) {
            $stmt = mysqli_prepare($con, 'UPDATE players SET player_name = ? WHERE player_id = ?');
            mysqli_stmt_bind_param($stmt, 'ss', $name, $id);
            mysqli_stmt_execute($stmt);
            // Before setup, the photo is still found by name — copy it over so a rename can't lose it.
            if (players_photo_file($id) === null) {
                $legacy = players_legacy_photo($existing['player_name']);
                if ($legacy !== null) {
                    players_save_photo($id, players_site_root() . '/' . $legacy);
                }
            }
        }
        players_save_lineup_data($id, $positions, $gender);
        respond(['success' => true, 'player' => player_payload($con, $id)]);

    case 'set_status':
        $id = (string) ($_POST['player_id'] ?? '');
        $status = (int) ($_POST['status'] ?? -1);
        $existing = players_find($con, $id);
        if ($existing === null || players_special_status($existing['player_name']) !== null
            || !in_array($status, [PLAYER_STATUS_ROSTER, PLAYER_STATUS_FORMER], true)) {
            respond(['success' => false, 'error' => 'Unknown player.']);
        }
        $stmt = mysqli_prepare($con, 'UPDATE players SET status = ? WHERE player_id = ?');
        mysqli_stmt_bind_param($stmt, 'is', $status, $id);
        mysqli_stmt_execute($stmt);
        respond(['success' => true, 'player' => player_payload($con, $id)]);

    case 'delete':
        $err = players_delete($con, (string) ($_POST['player_id'] ?? ''));
        respond($err === '' ? ['success' => true] : ['success' => false, 'error' => $err]);

    case 'setup_preview':
        $plan = players_setup_plan($con);
        respond(['success' => true, 'plan' => [
            'status_changes' => array_map(static fn($c) => $c['name'] . ': ' . players_status_label($c['from']) . ' → ' . players_status_label($c['to']), $plan['status_changes']),
            'new_players' => array_map(static fn($n) => $n['name'] . ' (' . players_status_label($n['status']) . ')', $plan['new_players']),
            'photos' => count($plan['photos']),
        ]]);

    case 'setup_apply':
        set_time_limit(300);
        respond(['success' => true, 'log' => players_setup_apply($con), 'support' => players_image_support()]);

    default:
        respond(['success' => false, 'error' => 'Unknown action.']);
}
