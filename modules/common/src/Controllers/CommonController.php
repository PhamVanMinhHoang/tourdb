<?php

namespace Vietiso\Modules\Common\Controllers;

use Vietiso\Modules\Common\Services\ExchangeRateServiceInterface;
use Vietiso\Modules\Common\DTOs\UploadImageToFolderDTO;
use Vietiso\Modules\Common\DTOs\UploadOfficeFileDTO;
use Vietiso\Core\Filesystem\Facade\Filesystem;
use Vietiso\Modules\Tour\Models\Currency;
use Vietiso\Core\Route\Attributes\Group;
use Vietiso\Core\Route\Attributes\Post;
use Vietiso\Core\Route\Attributes\Get;
use Vietiso\Core\Cache\Facade\Cache;
use Vietiso\Core\Http\Response;

#[Group('api/common')]
class CommonController
{
    public function __construct(
        protected ExchangeRateServiceInterface $exchangeRateService,
    ) {}

    #[Post('upload-image')]
    public function uploadImage(UploadImageToFolderDTO $uploadImageToFolderDTO)
    {
        $image = $uploadImageToFolderDTO->image->move($uploadImageToFolderDTO->folder);
        if (!empty($image)) {
            return Response::json([
                'message' => 'Upload ảnh thành công',
                'image' => Filesystem::publicUrl($image)
            ], 200);
        }

        return Response::json([
            'message' => 'Upload ảnh thất bại',
        ], 500);
    }

    #[Post('upload-office-file')]
    public function uploadOfficeFile(UploadOfficeFileDTO $uploadOfficeFileDTO)
    {
        $file = $uploadOfficeFileDTO->file->move($uploadOfficeFileDTO->folder);
        if (!empty($file)) {
            return Response::json([
                'message' => 'Upload file thành công',
                'file' => Filesystem::publicUrl($file)
            ], 200);
        }

        return Response::json([
            'message' => 'Upload file thất bại',
        ], 500);
    }

    #[Get('currencies')]
    public function getCurrency()
    {
        return Response::json([
            'message' => 'Lấy danh sách tiền tệ thành công',
            'currencies' => Currency::get()
        ]);
    }

    #[Get('test-api')]
    public function testAPI()
    {
        dd(Cache::get('test'));
        Cache::set('test', 'test', 100);
    }

    #[Get('test-exchange-rate-vcb')]
    public function getExchangerateVCB()
    {
        $this->exchangeRateService->getExchangeRates();
        $usd = $this->exchangeRateService->convert('VND', 'USD', 1000000.00);
        $vnd = $this->exchangeRateService->convert('USD', 'VND', 100);

        return Response::json([
            '1,000,000 VND to USD' => $usd,
            '100 USD to VND'       => $vnd,
        ]);
    }
}
