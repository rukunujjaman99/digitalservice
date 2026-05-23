<?php
/**
 * Admin helpers — image upload + slug generation, kept DRY across modules.
 */

/**
 * Slugify a string for use as a URL slug.
 */
function admin_slugify(string $s): string
{
    $s = strtolower(trim($s));
    $s = preg_replace('/[^a-z0-9]+/', '-', $s);
    $s = trim($s, '-');
    return $s !== '' ? $s : 'item-' . substr(md5(microtime()), 0, 6);
}

/**
 * Handle a single image upload field. Returns saved filename or null.
 *
 * @param string $field   Name of the $_FILES key
 * @param string $folder  Sub-directory under /uploads (e.g. 'hero', 'projects')
 * @param string $prefix  Filename prefix
 * @return string|null
 */
function admin_upload_image(string $field, string $folder, string $prefix = 'img'): ?string
{
    if (empty($_FILES[$field]['name']) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    $ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
        flash('Invalid image type (jpg/png/webp/gif only).', 'error');
        return null;
    }
    if ($_FILES[$field]['size'] > 5 * 1024 * 1024) {
        flash('Image too large (max 5MB).', 'error');
        return null;
    }
    $name = $prefix . '_' . time() . '_' . random_int(1000, 9999) . '.' . $ext;
    $dest = __DIR__ . '/../uploads/' . $folder . '/' . $name;
    if (!is_dir(dirname($dest))) {
        @mkdir(dirname($dest), 0755, true);
    }
    if (!move_uploaded_file($_FILES[$field]['tmp_name'], $dest)) {
        flash('Image upload failed.', 'error');
        return null;
    }
    // Record into media library too (best effort)
    try {
        $w = $h = null;
        $info = @getimagesize($dest);
        if ($info) {
            $w = $info[0];
            $h = $info[1];
        }
        db()->prepare(
            'INSERT INTO media (filename, alt_text, size_bytes, width, height)
             VALUES (?,?,?,?,?)'
        )->execute([$name, $prefix, filesize($dest) ?: 0, $w, $h]);
    } catch (Throwable $ex) {
        // table may not exist yet on bare schema.sql; ignore
    }
    return $name;
}

/**
 * Handle multiple image uploads (returns array of saved filenames).
 */
function admin_upload_multi(string $field, string $folder, string $prefix = 'img'): array
{
    $saved = [];
    if (empty($_FILES[$field]['name']) || !is_array($_FILES[$field]['name'])) {
        return $saved;
    }
    $count = count($_FILES[$field]['name']);
    for ($i = 0; $i < $count; $i++) {
        if ($_FILES[$field]['error'][$i] !== UPLOAD_ERR_OK) {
            continue;
        }
        $ext = strtolower(pathinfo($_FILES[$field]['name'][$i], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            continue;
        }
        if ($_FILES[$field]['size'][$i] > 5 * 1024 * 1024) {
            continue;
        }
        $name = $prefix . '_' . time() . '_' . $i . '_' . random_int(1000, 9999) . '.' . $ext;
        $dest = __DIR__ . '/../uploads/' . $folder . '/' . $name;
        if (!is_dir(dirname($dest))) {
            @mkdir(dirname($dest), 0755, true);
        }
        if (move_uploaded_file($_FILES[$field]['tmp_name'][$i], $dest)) {
            $saved[] = $name;
            try {
                db()->prepare(
                    'INSERT INTO media (filename, alt_text, size_bytes) VALUES (?,?,?)'
                )->execute([$name, $prefix, filesize($dest) ?: 0]);
            } catch (Throwable $ex) { /* ignore */ }
        }
    }
    return $saved;
}
