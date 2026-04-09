<?php
namespace Vietiso\Modules\Province\Repositories\Interfaces;
interface ProvinceRepositoryInterface
{
    /*
     * Lấy tỉnh thành phố theo ID
     * @param int $id
     * @return array|null
     * @throws \Throwable
     */
    public function getProvinceById(int $id): ?array;


    /*
     * Lấy tỉnh thành phố theo mã
     * @param string $code
     * @return array|null
     * @throws \Throwable
     */
    public function getProvinceByCode(string $code): ?array;

}