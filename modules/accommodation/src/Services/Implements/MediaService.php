<?php

namespace Vietiso\Modules\Accommodation\Services\Implements;

use Exception;
use Vietiso\Core\Filesystem\Facade\Filesystem;
use Vietiso\Modules\Accommodation\Repositories\Interfaces\MediaRepositoryInterface;
use Vietiso\Modules\Accommodation\Services\Interfaces\MediaServiceInterface;

class MediaService implements MediaServiceInterface
{
    protected MediaRepositoryInterface $mediaRepository;

    public function __construct(MediaRepositoryInterface $mediaRepository)
    {
        $this->mediaRepository = $mediaRepository;
    }


    /**
     * Lấy url của media theo Id.
     * @param int $id
     * @return string|null
     */
    public function getUrlById(int $id): ?string
    {
        return $this->mediaRepository->getUrlById($id);
    }

    /**
     * @throws Exception
     */
    public function upload(mixed $file, int $businessId, string $category = 'default'): int
    {
        $disk = 'public';
        // Thư mục theo accommodation + năm/tháng
        $dir = 'accommodations/business_' . $businessId .'/'. $category .'/'. date('Y') .'/'. date('m');

        // Đặt tên file an toàn
        // Lấy phần mở rộng của file
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension());
        // Lấy tên gốc của file
        $base = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        // Chuyển đổi tên gốc thành slug an toàn, giới hạn độ dài và thêm tiền tố duy nhất
        $safeBase = str($base)->slug('_')->limit(100, '');
        // Tạo tên file mới với định dạng: {slug}_{uniqid}.{ext}
        $filename = $safeBase.'_'.uniqid().'.'.$ext;

        // Metadata cơ bản
        $mime  = $file->getClientMimeType();
        $size  = $file->getSize();

        // lấy kích thước ảnh
        $imageSize = getimagesize($file->getRealPath());
        $width = $imageSize[0] ?? null;
        $height = $imageSize[1] ?? null;

        // Lưu file vào thư mục đã chỉ định
        $path = $file->move($dir, $filename, $disk);

        $url = Filesystem::publicUrl($path ?? '');

        $data = [
            'business_id' => $businessId,
            'url'         => $url,
            'path'        => $path,
            'mime'        => $mime,
            'size_bytes'  => $size,
            'width'       => $width,
            'height'      => $height,
        ];

        return $this->mediaRepository->create($data);

    }

    /**
     * Xóa bản ghi media theo Id.
     * Gọi từ repository.
     * Sau đó xóa file vật lý.
     * @param int $id
     * @return bool
     * @throws Exception
     */
    public function deleteById(int $id): bool
    {
        $path = $this->mediaRepository->getPathById($id);
        if ($path) {
            // Xóa bản ghi trong database
            $deleted = $this->mediaRepository->deleteById($id);
            if ($deleted) {
                Filesystem::delete($path);
                return true;
            }
        }

        return false;
    }

}