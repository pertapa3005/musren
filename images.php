<?php
/**
 * Simpan gambar usulan yang diupload (opsional, bisa lebih dari satu).
 * Mengembalikan pesan error, atau null jika berhasil/tidak ada file.
 */
function saveUsulanImages(mysqli $conn, int $usulanId, array $file): ?string
{
    if (!isset($file['name']) || !is_array($file['name'])) {
        return null;
    }

    $names  = $file['name'];
    $tmps   = $file['tmp_name'];
    $errors = $file['error'];
    $sizes  = $file['size'];
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $valid = [];

    foreach ($names as $i => $name) {
        if (($errors[$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        if (($errors[$i] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            return 'Upload gambar gagal (kode ' . $errors[$i] . ')';
        }
        if (($sizes[$i] ?? 0) > 5 * 1024 * 1024) {
            return 'Ukuran gambar ' . $name . ' melebihi 5 MB';
        }
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed, true)) {
            return 'Format gambar ' . $name . ' harus JPG, PNG, GIF, atau WEBP';
        }
        if (@getimagesize($tmps[$i]) === false) {
            return 'File ' . $name . ' bukan gambar yang valid';
        }
        $valid[$i] = $ext;
    }

    if (empty($valid)) {
        return null;
    }

    $dir = __DIR__ . '/uploads';
    if (!is_dir($dir) && !mkdir($dir, 0777, true)) {
        return 'Folder uploads tidak dapat dibuat';
    }
    if (!is_writable($dir)) {
        return 'Folder uploads tidak dapat ditulis';
    }

    foreach ($valid as $i => $ext) {
        $nama = uniqid('img_', true) . '.' . $ext;
        if (!move_uploaded_file($tmps[$i], $dir . '/' . $nama)) {
            return 'Gagal menyimpan gambar ' . $names[$i];
        }
        $stmt = $conn->prepare("INSERT INTO usulan_warga_gambar (usulan_warga_id, nama_file) VALUES (?, ?)");
        $stmt->bind_param("is", $usulanId, $nama);
        if (!$stmt->execute()) {
            $err = $stmt->error;
            $stmt->close();
            @unlink($dir . '/' . $nama);
            return 'Gagal menyimpan data gambar: ' . $err;
        }
        $stmt->close();
    }

    return null;
}

function getUsulanImages(mysqli $conn, int $usulanId): array
{
    $images = [];
    $stmt = $conn->prepare("SELECT id, nama_file FROM usulan_warga_gambar WHERE usulan_warga_id = ? ORDER BY id");
    $stmt->bind_param("i", $usulanId);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $images[] = $row;
    }
    $stmt->close();
    return $images;
}
