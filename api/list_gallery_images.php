<?php
$directory = dirname(__DIR__) . '/gallery';
$images = array_diff(scandir($directory), array('..', '.'));
$images = array_values(array_filter($images, function($image) use ($directory) {
    return preg_match('/\.(jpe?g|png|webp)$/i', $image);
}));

// Sort images by filename and last modified date
usort($images, function($a, $b) use ($directory) {
    $aStartsWithTeam = stripos($a, 'team') === 0;
    $bStartsWithTeam = stripos($b, 'team') === 0;

    if ($aStartsWithTeam && !$bStartsWithTeam) {
        return -1;
    } elseif (!$aStartsWithTeam && $bStartsWithTeam) {
        return 1;
    } else {
        return filemtime($directory . '/' . $b) - filemtime($directory . '/' . $a);
    }
});

header('Content-Type: application/json');
echo json_encode($images);
?>