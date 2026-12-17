<?php

class Image_Upload {

    private $id;
    private $companyId;
    private $table;
    private $image;

    public function __construct($array) {
        $this->id = (string) $array['ID'];
        $this->companyId = (string) $array['COM_ID'];
        $this->table = (string) $array['TABLE_NAME'];
        $this->image = (string) $array['IMAGE'];
    }

    public function upload() {
        if (!ctype_digit($this->companyId) || !preg_match('/^[a-z0-9_]+$/iD', $this->table)) {
            return ['STATUS' => -1, 'DATA' => 'Invalid image destination.'];
        }
        return $this->save('images/' . $this->companyId . '/' . strtolower($this->table));
    }

    public function upload_global() {
        return $this->save('images/global');
    }

    private function save($directory) {
        if (!preg_match('/^data:image\/[a-z0-9.+-]+;base64,/i', $this->image, $prefix)) {
            return ['STATUS' => -3, 'DATA' => 'Invalid image format.'];
        }

        $image = base64_decode(substr($this->image, strlen($prefix[0])), true);
        if ($image === false || $image === '') {
            return ['STATUS' => -4, 'DATA' => 'Invalid base64 image data.'];
        }

        $info = @getimagesizefromstring($image);
        $extensions = [
            IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif',
            IMAGETYPE_WEBP => 'webp', IMAGETYPE_BMP => 'bmp'
        ];
        if (!$info || !isset($extensions[$info[2]])) {
            return ['STATUS' => -2, 'DATA' => 'Unsupported image type.'];
        }

        $url = LocalImageStorage::save($directory, $this->table . '_' . $this->id, $extensions[$info[2]], $image);
        return $url !== ''
            ? ['STATUS' => 1, 'DATA' => $url]
            : ['STATUS' => -1, 'DATA' => 'There was an error saving the image.'];
    }
}
