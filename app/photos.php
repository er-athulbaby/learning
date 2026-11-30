<?php
declare(strict_types=1);

const PHOTO_MAX_BYTES = 5 * 1024 * 1024;

/** Validates, resizes (if GD is available) and stores an uploaded photo. Returns path relative to UPLOADS. */
function save_photo(array $file): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) throw new RuntimeException('Upload failed. Please try again.');
    if ($file['size'] > PHOTO_MAX_BYTES) throw new RuntimeException('Photo is too large (max 5 MB).');
    $info = @getimagesize($file['tmp_name']);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) throw new RuntimeException('Please upload a JPEG or PNG photo.');
    if ($info[0] * $info[1] > 40_000_000) throw new RuntimeException('Photo is too large. Please take a normal phone photo.');

    $rel = date('Y/m') . '/' . bin2hex(random_bytes(16)) . '.jpg';
    $abs = UPLOADS . '/' . $rel;
    if (!is_dir(dirname($abs))) mkdir(dirname($abs), 0750, true);

    if (function_exists('imagecreatefromstring')) {
        $img = imagecreatefromstring((string)file_get_contents($file['tmp_name']));
        if (!$img) throw new RuntimeException('Could not read that photo.');
        $w = imagesx($img);
        $h = imagesy($img);
        $scale = min(1, 1600 / max($w, $h));
        if ($scale < 1) $img = imagescale($img, (int)round($w * $scale), (int)round($h * $scale));
        if ($img === false || !imagejpeg($img, $abs, 85)) throw new RuntimeException('Could not save the photo.');
    } else {
        // ponytail: no GD (local dev) → keep the browser-resized JPEG as-is; GD path re-encodes on real hosts
        if ($info[2] !== IMAGETYPE_JPEG) throw new RuntimeException('Please upload a JPEG photo.');
        if (!move_uploaded_file($file['tmp_name'], $abs)) throw new RuntimeException('Could not save the photo.');
    }
    return $rel;
}

function photo_b64(string $rel): string
{
    $data = @file_get_contents(UPLOADS . '/' . $rel);
    if ($data === false) throw new RuntimeException('Photo file is missing.');
    return base64_encode($data);
}
