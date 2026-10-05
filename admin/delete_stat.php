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
    // Retrieve and sanitize form inputs
    $statId = mysqli_real_escape_string($con, $_POST['stat_id']);
    //$gameStat = mysqli_real_escape_string($con, $_POST['game_stat']);    
    //$playerStat = mysqli_real_escape_string($con, $_POST['player_stat']);
    //$stat = mysqli_real_escape_string($con, $_POST['stat']);
    //$assistedBy = mysqli_real_escape_string($con, $_POST['assisted_by']);

    // Combine date and time into a single datetime value
    //echo "statID: ".$statId."<br>";
    //echo "gameStat: ".$gameStat."<br>";
    //echo "playerStat: ".$playerStat."<br>";
    //echo "stat: ".$stat."<br>";
    //echo "assistedBy: ".$assistedBy."<br>";



    // Update data in the database
   
        $sql = "DELETE FROM stats WHERE stat_id ='$statId'";
  
    if (mysqli_query($con, $sql)) {
        // Redirect back to the admin page after successful update
        echo "New record deleted successfully"; 
        header("Location: index.php");
        exit();
    } else {
        echo "<pre>";
        echo "Error: " . $sql . "<br>" . mysqli_error($con);
        echo "</pre>";
    }
}

mysqli_close($con);
?>