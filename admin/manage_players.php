<?php
// Admin only — see admin_auth.php.
require_once __DIR__ . '/../lib/admin_auth.php';
admin_require_login();
error_reporting(E_ALL);
ini_set('display_errors', 'on');

require __DIR__ . '/../dbConfig.php';

$con = mysqli_connect($localhost, $DBusername, $DBpassword, $database);
if (!$con) {
    die("Failed to connect to the database: " . mysqli_connect_error());
}

echo "<pre>";
print_r($_POST);
echo "</pre>";

// Check if the form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if(isset($_POST['add-player'])) {
        $newPlayerId = mysqli_real_escape_string($con, $_POST['new-player-id']);
        $newPlayerName = mysqli_real_escape_string($con, $_POST['new-player-name']);
        
        $addSql = "INSERT INTO players (player_id, player_name, status) VALUES ('$newPlayerId', '$newPlayerName', '1')";
        if (mysqli_query($con, $addSql)) {
            // Redirect back to the admin page after successful update
            header("Location: index.php");
            exit();
        } else {
            echo "Error: " . $addSql . "<br>" . mysqli_error($con);
        }
    }
    else if(isset($_POST['delete-player'])) {
        $deletePlayerId = mysqli_real_escape_string($con, $_POST['delete-player-id']);

        $removeSql = "UPDATE players SET status='0' WHERE player_id='$deletePlayerId'";
        if (mysqli_query($con, $removeSql)) {
            // Redirect back to the admin page after successful update
            header("Location: index.php");
            exit();
        } else {
            echo "Error: " . $removeSql . "<br>" . mysqli_error($con);
        }
    }
    else if(isset($_POST['ressurect-player'])) {
        $ressurectPlayerId = mysqli_real_escape_string($con, $_POST['ressurect-player-id']);

        $ressurectSql = "UPDATE players SET status='1' WHERE player_id='$ressurectPlayerId'";
        if (mysqli_query($con, $ressurectSql)) {
            // Redirect back to the admin page after successful update
            header("Location: index.php");
            exit();
        } else {
            echo "Error: " . $ressurectSql . "<br>" . mysqli_error($con);
        }
    }
   
}

mysqli_close($con);
?>