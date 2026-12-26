<?php
// ตรวจและบันทึกไฟล์รูป: ดูจากเนื้อไฟล์จริง ไม่เชื่อชื่อหรือนามสกุลที่ผู้ใช้ส่งมา

// คืนนามสกุลที่ปลอดภัย หรือ null ถ้าไม่ใช่รูปที่รองรับ
function detect_image_extension($path) {
    $head = (string) @file_get_contents($path, false, null, 0, 12);

    // HEIC/HEIF/AVIF (รูปจาก iPhone) ซึ่ง getimagesize ในบางเวอร์ชันไม่รู้จัก
    if (substr($head, 4, 4) === 'ftyp') {
        $brand = substr($head, 8, 4);
        if (in_array($brand, ['heic', 'heix', 'hevc', 'hevx', 'heim', 'heis', 'mif1', 'msf1'], true)) return 'heic';
        if (in_array($brand, ['avif', 'avis'], true)) return 'avif';
        return null;
    }

    $info = @getimagesize($path);
    $types = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG  => 'png',
        IMAGETYPE_GIF  => 'gif',
        IMAGETYPE_WEBP => 'webp',
        IMAGETYPE_BMP  => 'bmp',
    ];
    return $info ? ($types[$info[2]] ?? null) : null;
}

// ใช้กับ input แบบเลือกหลายไฟล์: ไฟล์ที่อัปโหลดมาครบต้องเป็นรูปทั้งหมด
function all_uploads_are_images(array $files, $limit = 10) {
    $total = min(count($files['name']), $limit);
    for ($i = 0; $i < $total; $i++) {
        if ($files['error'][$i] === UPLOAD_ERR_OK && detect_image_extension($files['tmp_name'][$i]) === null) {
            return false;
        }
    }
    return true;
}

// บันทึกรูปลง uploads/ ด้วยชื่อที่ระบบตั้งเอง คืนชื่อไฟล์ หรือ false ถ้าไม่สำเร็จ
function store_uploaded_image($tmp_name, $prefix = '') {
    $ext = detect_image_extension($tmp_name);
    if ($ext === null) return false;

    $upload_dir = 'uploads/';
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

    $filename = $prefix . time() . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    return move_uploaded_file($tmp_name, $upload_dir . $filename) ? $filename : false;
}
