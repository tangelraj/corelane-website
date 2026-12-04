
<?php

function uploadSettingsImage(
    string $field,
    ?string $existingImage = null
): ?string {

    if (
        !isset($_FILES[$field]) ||
        $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE
    ) {
        return $existingImage;
    }

    $file = $_FILES[$field];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException(
            'Image upload failed.'
        );
    }

    if ($file['size'] > 2 * 1024 * 1024) {
        throw new RuntimeException(
            'Image size must not exceed 2 MB.'
        );
    }

    if (!is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException(
            'Invalid uploaded file.'
        );
    }

    $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];

    $finfo = new finfo(FILEINFO_MIME_TYPE);

    $mimeType = $finfo->file(
        $file['tmp_name']
    );

    if (!isset($allowedTypes[$mimeType])) {
        throw new RuntimeException(
            'Only JPG, PNG and WEBP images are allowed.'
        );
    }

    $imageInfo = @getimagesize(
        $file['tmp_name']
    );

    if ($imageInfo === false) {
        throw new RuntimeException(
            'Invalid image file.'
        );
    }

    if (
        $imageInfo[0] > 4096 ||
        $imageInfo[1] > 4096
    ) {
        throw new RuntimeException(
            'Image dimensions must not exceed 4096 pixels.'
        );
    }

    $uploadDirectory =
        __DIR__ . '/../../uploads/settings/';

    if (!is_dir($uploadDirectory)) {

        if (!mkdir($uploadDirectory, 0755, true)) {
            throw new RuntimeException(
                'Unable to create upload folder.'
            );
        }

    }

    $fileName =
        bin2hex(random_bytes(16))
        . '.'
        . $allowedTypes[$mimeType];

    $destination =
        $uploadDirectory . $fileName;

    if (!move_uploaded_file(
        $file['tmp_name'],
        $destination
    )) {
        throw new RuntimeException(
            'Unable to save uploaded image.'
        );
    }

    return '/uploads/settings/' . $fileName;
}
