<?php

namespace Vietiso\Modules\Setting\Controllers;

use Vietiso\Core\Http\Request;
use Vietiso\Core\Http\Response;
use Vietiso\Core\Route\Attributes\Group;
use Vietiso\Core\Route\Attributes\Post;
use Vietiso\Core\Route\Attributes\Get;
use Vietiso\Core\HttpClient\Facade\Http;
use Vietiso\Modules\Setting\Enums\SubscribeNewsEnum;
use Vietiso\Core\Context\Context;
use Vietiso\Modules\Common\Middlewares\AuthMiddleware;
use Vietiso\Modules\Setting\DTOs\ProfileDTO;
use Vietiso\Modules\Setting\DTOs\UpdateProfileFieldDTO;
use Vietiso\Modules\Setting\DTOs\BusinessProfileDTO;
use Vietiso\Modules\Setting\DTOs\UpdateBusinessFieldDTO;
use Vietiso\Modules\Setting\DTOs\UpdateBusinessDTO;
use Vietiso\Modules\Setting\DTOs\UpdateSocialMediaDTO;


#[Group('api/settings', middlewares: [AuthMiddleware::class])]
class SettingController
{
    // ==================== PROFILE SETTINGS ====================

    /**
     * Lấy thông tin profile
     */
    #[Get('profile/get', description: 'Lấy thông tin profile')]
    public function getProfile(Request $request)
    {
        $langId = $this->getLangId();

        // Lấy thông tin user từ Context (đã được set bởi AuthMiddleware)
        $user = Context::get('user');

        if (!$user || !isset($user['user_id'])) {
            return Response::json([
                'msg' => 'error',
                'message' => 'User not authenticated'
            ], 401);
        }

        // Lấy thông tin profile từ API sử dụng dữ liệu thực tế
        $getdata = [
            'potential_contact_id' => $user['user_id']
        ];

        $response = Http::connect($langId)->post('contact/getOne', $getdata);

        if (!$response->successful()) {
            return Response::json([
                'msg' => 'error',
                'message' => 'Failed to get profile data'
            ], 400);
        }

        $responseData = $response->json();
        $onePotentialContact = $responseData['onePC'] ?? [];

        // Xử lý dữ liệu profile và tạo ProfileDTO
        $more_information = !empty($onePotentialContact['more_information'])
            ? (is_string($onePotentialContact['more_information']) ? json_decode($onePotentialContact['more_information'], true) : $onePotentialContact['more_information'])
            : [];

        $subscribeNewsValue = $onePotentialContact['subscribe_news'] ?? SubscribeNewsEnum::NONE->value;
        $subscribeNewsEnum = SubscribeNewsEnum::fromValue((int)$subscribeNewsValue) ?? SubscribeNewsEnum::NONE;

        // Tạo ProfileDTO với dữ liệu đã xử lý
        $profileData = [
            'id' => $onePotentialContact['id'] ?? $user['user_id'],
            'business_id' => $onePotentialContact['business_id'] ?? $user['business_id'],
            'name' => $onePotentialContact['name'] ?? '',
            'email' => $onePotentialContact['email'] ?? '',
            'phonenumber' => $onePotentialContact['phonenumber'] ?? '',
            'position' => $onePotentialContact['position'] ?? '',
            'image' => $onePotentialContact['image'] ?? '/images/default-avatar.png',
            'subscribe_news' => $onePotentialContact['subscribe_news'] ?? 0,
            'more_information' => $more_information,
            'zalo_phone' => $onePotentialContact['zalo_phone'] ?? ''
        ];

        $profileDTO = new ProfileDTO($profileData);
        $profile = $profileDTO->toArray();

        // Bổ sung thêm thông tin subscribe_news chi tiết
        $profile['subscribe_news'] = [
            'value' => $profile['subscribe_news'],
            'label' => $subscribeNewsEnum->getLabel(),
            'description' => $subscribeNewsEnum->getDescription()
        ];

        // Thêm raw_data để debug
        $profile['raw_data'] = $onePotentialContact;

        return Response::json([
            'msg' => 'ok',
            'data' => $profile
        ]);
    }

    /**
     * Lưu thông tin profile field
     */
    #[Post('profile/save')]
    public function saveProfile(Request $request)
    {
        $data = $request->all();

        // Lấy thông tin user từ Context
        $user = Context::get('user');
        if (!$user || !isset($user['user_id'])) {
            return Response::json([
                'msg' => 'error',
                'message' => 'User not authenticated'
            ], 401);
        }

        // Validate input data với UpdateProfileFieldDTO
        $updateDTO = new UpdateProfileFieldDTO($data);
        $validatedData = $updateDTO->toArray();

        $pField = $validatedData['p_field'];
        $value = $validatedData['value'];
        $oldPassword = $validatedData['old_password'] ?? '';
        $pFieldId = (int) ($validatedData['p_field_id'] ?? 0);

        // Xử lý upload ảnh nếu field là 'image'
        if ($pField === 'image' && ($file = $request->file('image'))) {
            $uploadResult = $this->uploadProfileImage($file, $user['user_id']);
            if (!$uploadResult['success']) {
                return Response::json(['msg' => 'error', 'message' => $uploadResult['message']], 400);
            }
            $value = $uploadResult['file_path'];
        }

        $langId = $this->getLangId();
        $res = Http::connect($langId)->post('potential/SavePotentialContactField', [
            'p_field' => $pField,
            'p_field_id' => $pFieldId,
            'old_password' => $oldPassword,
            'value' => $value,
            'potential_contact_id' => $user['user_id']
        ]);

        // Kiểm tra response và lấy data
        if (!$res->successful()) {
            return Response::json([
                'msg' => 'error',
                'message' => 'Failed to update profile',
                'data' => ['field' => $pField, 'value' => $value, 'field_id' => $pFieldId, 'user_id' => $user['user_id']]
            ], 400);
        }

        $responseData = $res->json();
        $returnData = ['field' => $pField, 'value' => $value, 'field_id' => $pFieldId, 'user_id' => $user['user_id']];

        // Nếu là upload ảnh, thêm thông tin file
        if ($pField === 'image' && $request->file('image')) {
            $returnData += [
                'image_url' => $value,
                'filename' => basename($value),
                'file_size' => $request->file('image')->getSize(),
                'mime_type' => $request->file('image')->getMimeType()
            ];
        }

        return Response::json([
            'msg' => $responseData['success'] ?? 'ok',
            'message' => $responseData['message'] ?? 'Profile updated successfully',
            'data' => $returnData
        ]);
    }

    // ==================== BUSINESS PROFILE SETTINGS ====================

    /**
     * Lấy thông tin business profile
     */
    #[Get('business/get')]
    public function getBusinessProfile(Request $request)
    {
        $langId = $this->getLangId();

        // Lấy thông tin user từ Context
        $user = Context::get('user');
        if (!$user || !isset($user['business_id'])) {
            return Response::json([
                'msg' => 'error',
                'message' => 'User not authenticated'
            ], 401);
        }

        // Lấy thông tin business cơ bản
        try {
            $businessProfile = $this->getBasicBusinessProfile($user['business_id'], $langId);
            if (empty($businessProfile)) {
                return Response::json([
                    'msg' => 'error',
                    'message' => 'Failed to get business profile'
                ], 400);
            }
        } catch (\Exception $e) {
            return Response::json([
                'msg' => 'error',
                'message' => 'Exception occurred while getting business profile: ' . $e->getMessage()
            ], 500);
        }

        // Bổ sung business_id từ user context
        $businessProfile['business_id'] = $user['business_id'];

        // Lấy và xử lý các danh sách cần thiết
        try {
            $this->enrichBusinessProfileWithLists($businessProfile, $langId);
        } catch (\Exception $e) {
            // Không return error, chỉ tiếp tục với dữ liệu cơ bản
        }

        // Xử lý các field đặc biệt
        try {
            $this->processSpecialFields($businessProfile, $langId);
        } catch (\Exception $e) {
            // Không return error, chỉ tiếp tục với dữ liệu cơ bản
        }

        // Tạo BusinessProfileDTO và validate dữ liệu
        try {
            $businessProfileDTO = new BusinessProfileDTO($businessProfile);
            $validatedBusinessProfile = $businessProfileDTO->toArray();
        } catch (\Exception $e) {
            return Response::json([
                'msg' => 'error',
                'message' => 'Error validating business profile data: ' . $e->getMessage()
            ], 500);
        }

        return Response::json([
            'msg' => 'ok',
            'data' => $validatedBusinessProfile
        ]);
    }

    /**
     * Lấy thông tin business profile cơ bản từ API
     */
    protected function getBasicBusinessProfile(int $businessId, int $langId): array
    {
        $response = Http::connect($langId)->get("potential/onePotential/?potential_id={$businessId}");

        if (!$response->successful()) {
            return [];
        }

        $responseData = $response->json();

        $oneProfile = $responseData['potential'] ?? [];

        // Xử lý more_information từ JSON string
        if (!empty($oneProfile['more_information'])) {
            $moreInformation = is_string($oneProfile['more_information'])
                ? json_decode($oneProfile['more_information'], true) ?: []
                : $oneProfile['more_information'];

            // Bổ sung field từ more_information nếu cần
            foreach ($moreInformation as $key => $value) {
                if (!isset($oneProfile[$key]) || empty($oneProfile[$key])) {
                    $oneProfile[$key] = $value;
                }
            }
        }

        return $oneProfile;
    }

    /**
     * Bổ sung các danh sách cần thiết vào business profile
     */
    protected function enrichBusinessProfileWithLists(array &$businessProfile, int $langId): void
    {
        $listConfigs = [
            'type_business_list' => ['endpoint' => 'potential/type_businesscat', 'key' => 'data'],
            'branch_list' => ['endpoint' => 'potential/branch/?&type=profile', 'key' => 'branch'],
            'city_list' => ['endpoint' => 'potential/list_city', 'method' => 'post', 'data' => ['keySearch' => ''], 'key' => 'lstCity'],
            'association_list' => ['endpoint' => 'potential/branch/?&type=profile', 'key' => 'association', 'method' => 'get'],
            'markets_list' => ['endpoint' => 'potential/get_markets', 'key' => 'markets']
        ];

        foreach ($listConfigs as $listKey => $config) {
            $businessProfile[$listKey] = $this->fetchListData($config, $langId);
        }
    }

    /**
     * Lấy dữ liệu danh sách từ API
     */
    protected function fetchListData(array $config, int $langId): array
    {
        $method = $config['method'] ?? 'get';
        $data = $config['data'] ?? [];
        $key = $config['key'] ?? null;

        if (!$key) {
            return [];
        }

        try {
            if ($method === 'post') {
                $response = Http::connect($langId)->post($config['endpoint'], $data);
            } else {
                $response = Http::connect($langId)->get($config['endpoint']);
            }

            if ($response->successful()) {
                $responseData = $response->json();
                $result = $responseData[$key] ?? [];

                return $result;
            }
        } catch (\Exception $e) {
            // Silent fail
        }

        return [];
    }

    /**
     * Xử lý các field đặc biệt
     */
    protected function processSpecialFields(array &$businessProfile, int $langId): void
    {
        // Xử lý social media
        $this->processSocialMedia($businessProfile);

        // Xử lý personnel
        $this->processPersonnelFieldForProfile($businessProfile, $langId);

        // Xử lý market fields
        $this->processMarketFields($businessProfile);
    }

    /**
     * Xử lý social media - loại bỏ giá trị "Notassigned"
     */
    protected function processSocialMedia(array &$businessProfile): void
    {
        if (empty($businessProfile['social'])) {
            return;
        }

        $cleanedSocial = [];
        foreach ($businessProfile['social'] as $platform => $socialData) {
            if (
                isset($socialData['value']) &&
                $socialData['value'] !== 'Notassigned' &&
                !empty(trim($socialData['value'])) &&
                $socialData['value'] !== 'null'
            ) {
                $cleanedSocial[$platform] = $socialData;
            }
        }
        $businessProfile['social'] = $cleanedSocial;
    }

    /**
     * Xử lý personnel field trong business profile
     */
    protected function processPersonnelFieldForProfile(array &$businessProfile, int $langId): void
    {
        $personnelList = $this->getPersonnelList($businessProfile['business_id'], $langId);

        $currentPersonnelId = $businessProfile['personnel'] ?? '';
        $currentPersonnelTitle = $businessProfile['title_personnel'] ?? '';
        $currentPersonnel = $this->findCurrentPersonnel($personnelList, $currentPersonnelId, $currentPersonnelTitle);

        $businessProfile['personnel_data'] = [
            'value' => $currentPersonnelTitle,
            'id' => $currentPersonnelId,
            'current' => $currentPersonnel,
            'options' => $personnelList
        ];
    }

    /**
     * Lấy danh sách personnel
     */
    protected function getPersonnelList(int $businessId, int $langId): array
    {
        // Thử lấy từ getOneField trước
        $personnelFieldResponse = Http::connect($langId)->get("potential/getOneField/?potential_id={$businessId}&p_field=personnel&p_field_id=0");

        if ($personnelFieldResponse->successful()) {
            $personnelFieldData = $personnelFieldResponse->json();
            $onePotentialPersonnel = $personnelFieldData['onePotential'] ?? [];

            if (!empty($onePotentialPersonnel['lstPersonnel'])) {
                return $onePotentialPersonnel['lstPersonnel'];
            }
        }

        // Fallback: lấy từ get_markets
        $personnelResponse = Http::connect($langId)->get('potential/get_markets');
        if ($personnelResponse->successful()) {
            $personnelData = $personnelResponse->json();
            return $personnelData['markets'] ?? [];
        }

        return [];
    }

    /**
     * Tìm personnel hiện tại trong danh sách
     */
    protected function findCurrentPersonnel(array $personnelList, string $currentPersonnelId, string $currentPersonnelTitle): ?array
    {
        if (empty($currentPersonnelId)) {
            return null;
        }

        // Tìm trong danh sách
        foreach ($personnelList as $personnel) {
            if (
                (isset($personnel['property_id']) && $personnel['property_id'] == $currentPersonnelId) ||
                (isset($personnel['id']) && $personnel['id'] == $currentPersonnelId)
            ) {
                return $personnel;
            }
        }

        // Tạo object giả nếu không tìm thấy
        return [
            'property_id' => $currentPersonnelId,
            'id' => $currentPersonnelId,
            'title' => $currentPersonnelTitle,
            'slug' => strtolower(str_replace(' ', '-', $currentPersonnelTitle))
        ];
    }

    /**
     * Xử lý market fields
     */
    protected function processMarketFields(array &$businessProfile): void
    {
        $marketsList = $businessProfile['markets_list'] ?? [];

        if (empty($marketsList)) {
            $businessProfile['key_market_data'] = ['value' => '', 'options' => []];
            $businessProfile['potential_market_data'] = ['value' => '', 'options' => []];
            return;
        }

        // Tạo data structure cho key_market
        $businessProfile['key_market_data'] = [
            'value' => $businessProfile['key_market'] ?? '',
            'options' => $marketsList
        ];

        // Tạo data structure cho potential_market
        $businessProfile['potential_market_data'] = [
            'value' => $businessProfile['potential_market'] ?? '',
            'options' => $marketsList
        ];

        // Chuyển đổi ID thành title để hiển thị
        if (!empty($businessProfile['key_market'])) {
            $businessProfile['key_market_display'] = $this->convertMarketIdsToTitles(
                $businessProfile['key_market'],
                $marketsList
            );
        }

        if (!empty($businessProfile['potential_market'])) {
            $businessProfile['potential_market_display'] = $this->convertMarketIdsToTitles(
                $businessProfile['potential_market'],
                $marketsList
            );
        }
    }

    /**
     * Cập nhật business profile field
     */
    #[Post('business/field/update')]
    public function updateBusinessField(Request $request)
    {
        $data = $request->all();

        // Lấy thông tin user từ Context
        $user = Context::get('user');
        if (!$user || !isset($user['business_id'])) {
            return Response::json([
                'msg' => 'error',
                'message' => 'User not authenticated'
            ], 401);
        }

        // Validate input data với UpdateBusinessFieldDTO
        $updateDTO = new UpdateBusinessFieldDTO($data);
        $validatedData = $updateDTO->toArray();

        $p_field = $validatedData['p_field'];
        $p_field_id = (int) ($validatedData['p_field_id'] ?? 0);
        $value = $validatedData['value'];

        // Xử lý giá trị đặc biệt
        $processedValue = $this->processBusinessFieldValue($p_field, $value, $data);

        $langId = $this->getLangId();

        // Xác định field type để gọi API phù hợp
        $apiFieldName = $p_field;
        $apiParams = [
            'potential_id' => $user['business_id'],
            'p_field_id' => $p_field_id,
            'p_field' => $apiFieldName,
            'p_value' => $processedValue
        ];

        // Validation đặc biệt cho city_id
        if ($p_field === 'city_id' && $processedValue === null) {
            return Response::json([
                'msg' => 'error',
                'message' => 'Invalid city value - city not found',
                'data' => [
                    'field' => $p_field,
                    'value' => $value,
                    'field_id' => $p_field_id,
                    'business_id' => $user['business_id']
                ]
            ], 400);
        }

        // Validation đặc biệt cho key_market và potential_market
        if (($p_field === 'key_market' || $p_field === 'potential_market') && empty($processedValue)) {
            return Response::json([
                'msg' => 'error',
                'message' => 'Market value cannot be empty',
                'data' => [
                    'field' => $p_field,
                    'value' => $value,
                    'field_id' => $p_field_id,
                    'business_id' => $user['business_id']
                ]
            ], 400);
        }

        // Verify field value để tránh mất dữ liệu
        if (!$this->verifyFieldValue($p_field, $value, $processedValue)) {
            return Response::json([
                'msg' => 'error',
                'message' => 'Invalid field value detected - preventing data loss',
                'data' => [
                    'field' => $p_field,
                    'value' => $value,
                    'field_id' => $p_field_id,
                    'business_id' => $user['business_id']
                ]
            ], 400);
        }

        // Xử lý các field đặc biệt
        if ($p_field === 'list_branch_id' && isset($validatedData['value_3'])) {
            $apiParams['value_3'] = $validatedData['value_3'];
        }

        // Gọi API để cập nhật
        $response = Http::connect($langId)->post('potential/updateField', $apiParams);

        if ($response->successful()) {
            $responseData = $response->json();

            // LUÔN trả về data đã được chuyển đổi ID thành tên cho market fields
            $returnData = [
                'field' => $p_field,
                'value' => $processedValue,
                'field_id' => $p_field_id,
                'business_id' => $user['business_id']
            ];

            // Xử lý display value cho các field đặc biệt
            $this->addDisplayValueToReturnData($p_field, $value, $processedValue, $returnData, (int)$langId);

            // Nếu cần trả về HTML cho frontend (is_td=1)
            if (isset($validatedData['is_td']) && $validatedData['is_td'] == '1') {
                $html = $this->generateFieldHtml($p_field, $processedValue, $user['business_id'], $p_field_id);
                return Response::json([
                    'msg' => 'ok',
                    'message' => 'Business field updated successfully',
                    'html' => $html,
                    'data' => $returnData
                ]);
            }

            return Response::json([
                'msg' => 'ok',
                'message' => 'Business field updated successfully',
                'data' => $returnData
            ]);
        } else {
            return Response::json([
                'msg' => 'error',
                'message' => 'Failed to update business field',
                'data' => [
                    'field' => $p_field,
                    'value' => $processedValue,
                    'field_id' => $p_field_id,
                    'business_id' => $user['business_id']
                ]
            ], 400);
        }
    }

    /**
     * Thêm display value vào return data cho các field đặc biệt
     */
    protected function addDisplayValueToReturnData(string $p_field, $value, $processedValue, array &$returnData, int $langId): void
    {
        $fieldProcessors = [
            'city_id' => function () use ($processedValue, $langId) {
                return $this->getCityDisplayValue($processedValue, $langId);
            },
            'key_market' => function () use ($processedValue, $langId) {
                return $this->getMarketDisplayValue($processedValue, $langId);
            },
            'potential_market' => function () use ($processedValue, $langId) {
                return $this->getMarketDisplayValue($processedValue, $langId);
            },
            'personnel' => function () use ($processedValue, $langId) {
                return $this->getPersonnelDisplayValue($processedValue, $langId);
            }
        ];

        if (isset($fieldProcessors[$p_field])) {
            $displayValue = $fieldProcessors[$p_field]();
            if ($displayValue !== null) {
                $returnData['display_value'] = $displayValue;
                $returnData['original_value'] = $value;
                $returnData['processed_value'] = $processedValue;
            }
        }
    }

    /**
     * Lấy display value cho city field
     */
    protected function getCityDisplayValue(string $cityId, int $langId): ?string
    {
        $cityListResponse = Http::connect($langId)->post('potential/list_city', [
            'keySearch' => ''
        ]);

        if ($cityListResponse->successful()) {
            $cityListData = $cityListResponse->json();
            $cityList = $cityListData['lstCity'] ?? [];

            foreach ($cityList as $city) {
                $cityIdFromAPI = $city['city_id'] ?? $city['id'] ?? '';
                if ($cityIdFromAPI == $cityId) {
                    $cityTitle = $city['name'] ?? $cityId;
                    return $cityTitle;
                }
            }
        }

        return null;
    }

    /**
     * Lấy display value cho market field
     */
    protected function getMarketDisplayValue(string $marketValue, int $langId): ?string
    {
        $marketsResponse = Http::connect($langId)->get('potential/get_markets');

        if ($marketsResponse->successful()) {
            $marketsData = $marketsResponse->json();
            $marketsList = $marketsData['markets'] ?? [];

            $displayValue = $this->convertMarketIdsToTitles($marketValue, $marketsList);
            return $displayValue;
        }

        return null;
    }

    /**
     * Lấy display value cho personnel field
     */
    protected function getPersonnelDisplayValue(string $personnelValue, int $langId): ?string
    {
        $personnelResponse = Http::connect($langId)->get('potential/get_markets');

        if ($personnelResponse->successful()) {
            $personnelData = $personnelResponse->json();
            $personnelList = $personnelData['markets'] ?? [];

            // Tìm personnel theo ID hoặc tên
            foreach ($personnelList as $personnel) {
                $personnelId = $personnel['id'] ?? $personnel['property_id'] ?? '';
                $personnelTitle = $personnel['title'] ?? $personnel['name'] ?? '';

                if ($personnelId == $personnelValue || strtolower($personnelTitle) === strtolower($personnelValue)) {
                    return $personnelTitle;
                }
            }
        }

        return $personnelValue; // Fallback to original value
    }

    /**
     * Generate HTML cho field update
     */
    protected function generateFieldHtml(string $p_field, $processedValue, int $businessId, int $pFieldId): string
    {
        $htmlGenerators = [
            'personnel' => function () use ($processedValue, $businessId, $pFieldId) {
                return $this->generatePersonnelHtml($processedValue, $businessId, $pFieldId);
            },
            'city_id' => function () use ($processedValue, $businessId, $pFieldId) {
                return $this->generateCityHtml($processedValue, $businessId, $pFieldId);
            },
            'key_market' => function () use ($p_field, $processedValue, $businessId, $pFieldId) {
                return $this->generateMarketHtml($p_field, $processedValue, $businessId, $pFieldId);
            },
            'potential_market' => function () use ($p_field, $processedValue, $businessId, $pFieldId) {
                return $this->generateMarketHtml($p_field, $processedValue, $businessId, $pFieldId);
            },
            'contact_phone' => function () use ($processedValue, $businessId, $pFieldId) {
                return $this->generatePhoneHtml($processedValue, $businessId, $pFieldId);
            },
            'zalo_phone' => function () use ($processedValue, $businessId, $pFieldId) {
                return $this->generatePhoneHtml($processedValue, $businessId, $pFieldId);
            },
            'contact_email' => function () use ($processedValue, $businessId, $pFieldId) {
                return $this->generateEmailHtml($processedValue, $businessId, $pFieldId);
            },
            'address' => function () use ($processedValue, $businessId, $pFieldId) {
                return $this->generateTextHtml($processedValue, $businessId, $pFieldId, 'address');
            },
            'description' => function () use ($processedValue, $businessId, $pFieldId) {
                return $this->generateTextHtml($processedValue, $businessId, $pFieldId, 'description');
            },
            'intro' => function () use ($processedValue, $businessId, $pFieldId) {
                return $this->generateTextHtml($processedValue, $businessId, $pFieldId, 'intro');
            },
            'companyname' => function () use ($processedValue, $businessId, $pFieldId) {
                return $this->generateTextHtml($processedValue, $businessId, $pFieldId, 'companyname');
            },
            'brand_name' => function () use ($processedValue, $businessId, $pFieldId) {
                return $this->generateTextHtml($processedValue, $businessId, $pFieldId, 'brand_name');
            },
            'business_code' => function () use ($processedValue, $businessId, $pFieldId) {
                return $this->generateTextHtml($processedValue, $businessId, $pFieldId, 'business_code');
            },
            'legal_representation' => function () use ($processedValue, $businessId, $pFieldId) {
                return $this->generateTextHtml($processedValue, $businessId, $pFieldId, 'legal_representation');
            },
            'position' => function () use ($processedValue, $businessId, $pFieldId) {
                return $this->generateTextHtml($processedValue, $businessId, $pFieldId, 'position');
            },
            'position_en' => function () use ($processedValue, $businessId, $pFieldId) {
                return $this->generateTextHtml($processedValue, $businessId, $pFieldId, 'position_en');
            }
        ];

        if (isset($htmlGenerators[$p_field])) {
            return $htmlGenerators[$p_field]();
        }

        // Fallback: HTML mặc định
        return '<div class="field-display">' . htmlspecialchars($processedValue) . '</div>';
    }

    /**
     * Cập nhật business profile
     */
    #[Post('business/save')]
    public function saveBusinessProfile(Request $request)
    {
        $data = $request->all();

        // Lấy thông tin user từ Context
        $user = Context::get('user');
        if (!$user || !isset($user['business_id'])) {
            return Response::json([
                'msg' => 'error',
                'message' => 'User not authenticated'
            ], 401);
        }

        // Validate input data với UpdateBusinessDTO
        $updateDTO = new UpdateBusinessDTO($data);
        $validatedData = $updateDTO->toArray();

        $langId = $this->getLangId();
        $businessId = $user['business_id'];

        // Cập nhật từng field một cách riêng biệt
        $updatedFields = [];
        $errors = [];

        foreach ($validatedData as $field => $value) {
            if ($value !== null && $value !== '') {
                try {
                    // Xử lý giá trị đặc biệt cho từng field
                    $processedValue = $this->processBusinessFieldValue($field, $value, $data);

                    // Gọi API để cập nhật field
                    $response = Http::connect($langId)->post('potential/updateField', [
                        'potential_id' => $businessId,
                        'p_field' => $field,
                        'p_field_id' => 0,
                        'p_value' => $processedValue
                    ]);

                    if ($response->successful()) {
                        $updatedFields[$field] = $processedValue;
                    } else {
                        $errors[$field] = 'Failed to update field: ' . $response->body();
                    }
                } catch (\Exception $e) {
                    $errors[$field] = 'Exception: ' . $e->getMessage();
                }
            }
        }

        if (empty($errors)) {
            return Response::json([
                'msg' => 'ok',
                'message' => 'Business profile updated successfully',
                'data' => [
                    'updated_fields' => $updatedFields,
                    'business_id' => $businessId
                ]
            ]);
        } else {
            return Response::json([
                'msg' => 'error',
                'message' => 'Some fields failed to update',
                'data' => [
                    'updated_fields' => $updatedFields,
                    'errors' => $errors,
                    'business_id' => $businessId
                ]
            ], 400);
        }
    }

    // ==================== API LICENSE INFO SETTINGS ====================

    /**
     * Lấy thông tin API license
     */
    #[Get('license/get', description: 'Lấy thông tin license')]
    public function getLicense(Request $request)
    {
        $langId = $this->getLangId();

        // Lấy thông tin user từ Context (đã được set bởi AuthMiddleware)
        $user = Context::get('user');

        if (!$user || !isset($user['user_id'])) {
            return Response::json([
                'msg' => 'error',
                'message' => 'User not authenticated'
            ], 401);
        }

        $profileId = $user['business_id']; // Dùng business_id thay vì user_id

        // Gọi API để lấy thông tin potential - giữ nguyên endpoint như cũ
        $response = Http::connect($langId)->get("potential/onePotential/?potential_id={$profileId}");

        // Chuyển response thành array
        $responseData = $response->json();

        // // Debug: Sử dụng dd() để xem response trực tiếp
        // dd([
        //     'profile_id' => $profileId,
        //     'user_id' => $user['user_id'],
        //     'business_id' => $user['business_id'],
        //     'lang_id' => $langId,
        //     'raw_response' => $responseData,
        //     'response_status' => $response->status(),
        //     'api_url' => "potential/onePotential/?potential_id={$profileId}"
        // ]);

        $potentialContact = [];
        $potential = [];
        $inforTypeBusiness = [];
        $moreInformation = [];

        // Xử lý response giống như code PHP cũ
        if (!empty($responseData['result']) && $responseData['result'] == 'success') {
            $potential = $responseData['potential'] ?? [];
            $potentialContact = $responseData['potential_contact'] ?? [];
            $inforTypeBusiness = !empty($potential['infor_type_business'])
                ? json_decode($potential['infor_type_business'], true) : [];
            $moreInformation = !empty($potential['more_information'])
                ? json_decode($potential['more_information'], true) : [];
        }

        // Trả về dữ liệu đã được xử lý
        return Response::json([
            'msg' => 'ok',
            'data' => [
                'potential' => $potential,
                'potential_contact' => $potentialContact,
                'infor_type_business' => $inforTypeBusiness,
                'more_information' => $moreInformation
            ]
        ]);
    }


    // ==================== API CONNECTION SETTINGS ====================

    /**
     * Lấy danh sách API connections
     */
    #[Get('apiconnect/get')]
    public function getApiConnections(Request $request)
    {
        // TODO: Implement get API connections logic
        $apiConnections = [
            [
                'id' => 1,
                'name' => 'VietISO Connect',
                'api_key' => '****-****-****-****',
                'api_secret' => '****-****-****-****',
                'base_url' => 'https://connect.itourism.vn',
                'status' => 'active',
                'created_at' => '2024-01-01 00:00:00'
            ]
        ];

        return Response::json([
            'msg' => 'ok',
            'data' => $apiConnections
        ]);
    }

    /**
     * Thêm API connection mới
     */
    #[Post('apiconnect/add')]
    public function addApiConnection(Request $request)
    {
        $data = $request->all();

        // Validate required fields
        $requiredFields = ['name', 'api_key', 'api_secret', 'base_url'];
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                return Response::json([
                    'msg' => 'error',
                    'message' => "Field {$field} is required"
                ], 400);
            }
        }

        // TODO: Implement add API connection logic
        $result = [
            'msg' => 'ok',
            'message' => 'API connection added successfully',
            'data' => [
                'id' => 2,
                'name' => $data['name'],
                'api_key' => $data['api_key'],
                'api_secret' => '****-****-****-****', // Masked for security
                'base_url' => $data['base_url'],
                'status' => 'active',
                'created_at' => date('Y-m-d H:i:s')
            ]
        ];

        return Response::json($result);
    }

    /**
     * Cập nhật API connection
     */
    #[Post('apiconnect/update')]
    public function updateApiConnection(Request $request)
    {
        $data = $request->all();

        if (!isset($data['id']) || empty($data['id'])) {
            return Response::json([
                'msg' => 'error',
                'message' => 'API connection ID is required'
            ], 400);
        }

        // TODO: Implement update API connection logic
        $result = [
            'msg' => 'ok',
            'message' => 'API connection updated successfully',
            'data' => [
                'id' => $data['id'],
                'updated_at' => date('Y-m-d H:i:s')
            ]
        ];

        return Response::json($result);
    }

    /**
     * Xóa API connection
     */
    #[Post('apiconnect/delete')]
    public function deleteApiConnection(Request $request)
    {
        $data = $request->all();

        if (!isset($data['id']) || empty($data['id'])) {
            return Response::json([
                'msg' => 'error',
                'message' => 'API connection ID is required'
            ], 400);
        }

        // TODO: Implement delete API connection logic
        $result = [
            'msg' => 'ok',
            'message' => 'API connection deleted successfully',
            'data' => [
                'id' => $data['id'],
                'deleted_at' => date('Y-m-d H:i:s')
            ]
        ];

        return Response::json($result);
    }

    // ==================== HELPER METHODS ====================

    /**
     * Xử lý cập nhật profile field
     */
    protected function processProfileFieldUpdate(string $pField, string $value, string $oldPassword, int $pFieldId): array
    {
        $arrayMoreInformation = ['name', 'phonenumber', 'zalo_phone', 'position'];

        if (in_array($pField, $arrayMoreInformation)) {
            return $this->updateBasicField($pField, $value);
        } elseif ($pField === 'subscribe_news') {
            return $this->updateSubscribeNews($value);
        } elseif ($pField === 'image') {
            return $this->updateImage($value);
        } else {
            return $this->updatePassword($value, $oldPassword);
        }
    }

    /**
     * Cập nhật field cơ bản
     */
    protected function updateBasicField(string $field, string $value): array
    {
        // TODO: Implement database update logic
        return [
            'success' => true,
            'message' => 'Field updated successfully'
        ];
    }

    /**
     * Cập nhật subscribe news
     */
    protected function updateSubscribeNews(string $value): array
    {
        $subscribeValue = (int) $value;

        // Kiểm tra giá trị có hợp lệ không
        if (!SubscribeNewsEnum::isValid($subscribeValue)) {
            return [
                'success' => false,
                'message' => 'Giá trị subscribe news không hợp lệ'
            ];
        }

        $enum = SubscribeNewsEnum::fromValue($subscribeValue);

        // TODO: Implement database update logic
        // $this->updateUserSubscribeNews($subscribeValue);

        return [
            'success' => true,
            'message' => 'Subscribe news updated to: ' . $enum->getLabel(),
            'data' => [
                'value' => $subscribeValue,
                'label' => $enum->getLabel(),
                'description' => $enum->getDescription(),
                'is_subscribed' => $enum->isSubscribed()
            ]
        ];
    }

    /**
     * Cập nhật hình ảnh
     */
    protected function updateImage(string $value): array
    {
        // TODO: Implement image upload logic
        return [
            'success' => true,
            'message' => 'Image updated successfully'
        ];
    }

    /**
     * Cập nhật mật khẩu
     */
    protected function updatePassword(string $newPassword, string $oldPassword): array
    {
        // TODO: Implement password validation and update logic
        if (empty($oldPassword)) {
            return [
                'success' => false,
                'message' => 'Old password is required'
            ];
        }

        return [
            'success' => true,
            'message' => 'Password updated successfully'
        ];
    }


    /**
     * Xử lý giá trị field đặc biệt trước khi gửi API
     */
    protected function processBusinessFieldValue(string $p_field, $value, array $data): mixed
    {
        $fieldProcessors = [
            'city_id' => fn($v, $d) => $this->processCityField($v, $d),
            'list_branch_id' => fn($v, $d) => $this->processBranchField($v, $d),
            'founding_date' => fn($v, $d) => $this->processDateField($v, $d),
            'website_url' => fn($v, $d) => $this->processWebsiteField($v, $d),
            'phone' => fn($v, $d) => $this->processPhoneField($v, $d),
            'license_file_1' => fn($v, $d) => $this->processFileField($v, $d),
            'license_file_2' => fn($v, $d) => $this->processFileField($v, $d),
            'license_file_3' => fn($v, $d) => $this->processFileField($v, $d),
            'oriented_development' => fn($v, $d) => $this->processTextareaField($v, $d),
            'oriented_development_en' => fn($v, $d) => $this->processTextareaField($v, $d),
            'key_market' => fn($v, $d) => $this->processMarketField($v, $d),
            'potential_market' => fn($v, $d) => $this->processMarketField($v, $d),
            'personnel' => fn($v, $d) => $this->processPersonnelField($v, $d),
            'social' => fn($v, $d) => $this->processSocialField($v, $d),
            'contact_phone' => fn($v, $d) => $this->processPhoneField($v, $d),
            'zalo_phone' => fn($v, $d) => $this->processPhoneField($v, $d),
            'contact_email' => fn($v, $d) => $this->processTextareaField($v, $d),
            'address' => fn($v, $d) => $this->processTextareaField($v, $d),
            'description' => fn($v, $d) => $this->processTextareaField($v, $d),
            'intro' => fn($v, $d) => $this->processTextareaField($v, $d),
            'companyname' => fn($v, $d) => $this->processTextareaField($v, $d),
            'brand_name' => fn($v, $d) => $this->processTextareaField($v, $d),
            'business_code' => fn($v, $d) => $this->processTextareaField($v, $d),
            'legal_representation' => fn($v, $d) => $this->processTextareaField($v, $d),
            'position' => fn($v, $d) => $this->processTextareaField($v, $d),
            'position_en' => fn($v, $d) => $this->processTextareaField($v, $d)
        ];

        return isset($fieldProcessors[$p_field]) ? $fieldProcessors[$p_field]($value, $data) : $value;
    }

    protected function processCityField($value, array $data): mixed
    {
        if (is_numeric($value)) {
            return $value;
        }

        if (is_string($value) && !empty($value)) {
            $cityId = $this->findCityIdByName($value, $data);
            if ($cityId) {
                return $cityId;
            }
            return null;
        }

        return empty($value) ? '' : null;
    }

    protected function processBranchField($value, array $data): string
    {
        $value = is_array($value) ? $value : [$value];
        return !empty($value) ? implode(',', $value) : '';
    }

    protected function processDateField($value, array $data): mixed
    {
        if (is_string($value) && !empty($value)) {
            $dateParts = explode('/', $value);
            if (count($dateParts) === 3) {
                return mktime(0, 0, 0, (int)$dateParts[1], (int)$dateParts[0], (int)$dateParts[2]);
            }
        }
        return $value;
    }

    protected function processWebsiteField($value, array $data): string
    {
        return ($data['protocol'] ?? '') . $value;
    }

    protected function processPhoneField($value, array $data): string
    {
        $countryCode = $data['country_code'] ?? '';
        return (!empty($countryCode) && !str_starts_with($value, $countryCode)) ? $countryCode . $value : $value;
    }

    protected function processFileField($value, array $data): mixed
    {
        return (isset($data['file_upload']) && $data['file_upload'] instanceof \Psr\Http\Message\UploadedFileInterface)
            ? $data['file_upload']->getStream()->getContents()
            : $value;
    }

    protected function processTextareaField($value, array $data): string
    {
        return $value;
    }

    /**
     * Xử lý market field
     */
    protected function processMarketField($value, array $data): mixed
    {
        if (is_string($value) && !empty($value) && !str_starts_with($value, '|')) {
            if (is_numeric($value)) {
                return $value;
            }

            $marketId = $this->findMarketIdByName($value, $data);
            if ($marketId) {
                return $marketId;
            } else {
                return $value;
            }
        }

        if (is_array($value)) {
            if (count($value) > 1) {
                return '|' . implode('|', $value) . '|';
            } else {
                return $value[0] ?? '';
            }
        }

        if (is_string($value) && strpos($value, ',') !== false) {
            $markets = array_map('trim', explode(',', $value));
            $marketIds = array_map(fn($name) => is_numeric($name) ? $name : ($this->findMarketIdByName($name, $data) ?: $name), $markets);

            return count($marketIds) > 1 ? '|' . implode('|', $marketIds) . '|' : ($marketIds[0] ?? '');
        }

        return (is_string($value) && (strpos($value, '|') !== false || !empty($value))) ? $value : '';
    }

    protected function processPersonnelField($value, array $data): mixed
    {
        return $value;
    }

    protected function processSocialField($value, array $data): mixed
    {
        return !empty($data['platform']) ? $value : $value; // TODO: Implement social media logic
    }

    /**
     * Generate HTML for personnel field update.
     */
    protected function generatePersonnelHtml(string $value, int $businessId, int $pFieldId): string
    {
        $personnelList = [];
        $langId = $this->getLangId();

        $personnelFieldResponse = Http::connect($langId)->get("potential/getOneField/?potential_id={$businessId}&p_field=personnel&p_field_id=0");
        if ($personnelFieldResponse->successful()) {
            $personnelFieldData = $personnelFieldResponse->json();
            $onePotentialPersonnel = $personnelFieldData['onePotential'] ?? [];

            // Lấy lstPersonnel từ response
            if (!empty($onePotentialPersonnel['lstPersonnel'])) {
                $personnelList = $onePotentialPersonnel['lstPersonnel'];
            } else {
                // Fallback: lấy từ get_markets nếu không có lstPersonnel
                $personnelResponse = Http::connect($langId)->get('potential/get_markets');
                if ($personnelResponse->successful()) {
                    $personnelData = $personnelResponse->json();
                    $personnelList = $personnelData['markets'] ?? [];
                }
            }
        } else {
            // Fallback: lấy từ get_markets nếu getOneField thất bại
            $personnelResponse = Http::connect($langId)->get('potential/get_markets');
            if ($personnelResponse->successful()) {
                $personnelData = $personnelResponse->json();
                $personnelList = $personnelData['markets'] ?? [];
            }
        }

        // Tìm personnel hiện tại
        $currentPersonnel = null;
        foreach ($personnelList as $personnel) {
            if (isset($personnel['property_id']) && $personnel['property_id'] == $value) {
                $currentPersonnel = $personnel;
                break;
            }
        }

        // Tạo HTML đơn giản
        if ($currentPersonnel) {
            $html = '<div class="">' . $currentPersonnel['title'] . '</div>';
        } else {
            $html = '<div class="">' . $value . '</div>';
        }

        $props = 'p_field="personnel" p_field_id="' . $pFieldId . '" p_id="' . $businessId . '" onclick="OpenPotentialField(this,{p_field:\'personnel\',p_id:\'' . $businessId . '\'});"';
        $html .= '<a class="OpenPotentialField" ' . $props . '>Sửa</a>';

        return $html;
    }

    /**
     * Generate HTML for city field update.
     */
    protected function generateCityHtml(string $value, int $businessId, int $pFieldId): string
    {
        // Lấy danh sách cities để map ID thành title
        $cityListResponse = Http::connect($this->getLangId())->post('potential/list_city', [
            'keySearch' => ''
        ]);

        if ($cityListResponse->successful()) {
            $cityListData = $cityListResponse->json();
            $cityList = $cityListData['lstCity'] ?? [];

            // ✅ SỬA: Tạo map từ city_id sang name (theo cấu trúc API thực tế)
            $cityMap = [];
            foreach ($cityList as $city) {
                $cityId = $city['city_id'] ?? $city['id'] ?? '';
                $cityName = $city['name'] ?? '';
                if (!empty($cityId) && !empty($cityName)) {
                    $cityMap[$cityId] = $cityName;
                }
            }
        } else {
            $cityMap = [];
        }

        // Tìm tên thành phố từ ID
        $cityTitle = $cityMap[$value] ?? $value;

        // Tạo HTML hiển thị tên thành phố
        $html = '<div class="city-display">' . htmlspecialchars($cityTitle) . '</div>';

        // Thêm nút Sửa
        $props = 'p_field="city_id" p_field_id="' . $pFieldId . '" p_id="' . $businessId . '" onclick="OpenPotentialField(this,{p_field:\'city_id\',p_id:\'' . $businessId . '\'});"';
        $html .= '<a class="OpenPotentialField" ' . $props . '>Sửa</a>';

        return $html;
    }

    /**
     * Generate HTML for market field update.
     */
    protected function generateMarketHtml(string $p_field, string $value, int $businessId, int $pFieldId): string
    {
        // Lấy danh sách markets để map ID thành title
        $marketsResponse = Http::connect($this->getLangId())->get('potential/get_markets');
        if ($marketsResponse->successful()) {
            $marketsData = $marketsResponse->json();
            $marketsList = $marketsData['markets'] ?? [];

            // Tạo map từ ID sang title
            $marketMap = [];
            foreach ($marketsList as $market) {
                $marketMap[$market['id']] = $market['title'] ?? $market['name'] ?? $market['id'];
            }
        } else {
            $marketMap = [];
        }

        // Xử lý value format |id1|id2|id3|
        $marketIds = [];
        if (is_string($value) && !empty($value)) {
            // Loại bỏ dấu | ở đầu và cuối, sau đó split theo |
            $cleanValue = trim($value, '|');
            if (!empty($cleanValue)) {
                $marketIds = array_filter(array_map('trim', explode('|', $cleanValue)));
            }
        }

        // Tạo HTML hiển thị các thị trường
        $html = '<div class="market-display">';
        if (!empty($marketIds)) {
            foreach ($marketIds as $marketId) {
                $marketTitle = $marketMap[$marketId] ?? $marketId;
                $html .= '<span class="market-tag">' . htmlspecialchars($marketTitle) . '</span>';
            }
        }
        $html .= '</div>';

        // Thêm nút Sửa
        $props = 'p_field="' . $p_field . '" p_field_id="' . $pFieldId . '" p_id="' . $businessId . '" onclick="OpenPotentialField(this,{p_field:\'' . $p_field . '\',p_id:\'' . $businessId . '\'});"';
        $html .= '<a class="OpenPotentialField" ' . $props . '>Sửa</a>';

        return $html;
    }

    /**
     * Generate HTML for phone field update.
     */
    protected function generatePhoneHtml(string $value, int $businessId, int $pFieldId): string
    {
        $html = '<div class="phone-display">' . htmlspecialchars($value) . '</div>';
        $props = 'p_field="phone" p_field_id="' . $pFieldId . '" p_id="' . $businessId . '" onclick="OpenPotentialField(this,{p_field:\'phone\',p_id:\'' . $businessId . '\'});"';
        $html .= '<a class="OpenPotentialField" ' . $props . '>Sửa</a>';
        return $html;
    }

    /**
     * Generate HTML for email field update.
     */
    protected function generateEmailHtml(string $value, int $businessId, int $pFieldId): string
    {
        $html = '<div class="email-display">' . htmlspecialchars($value) . '</div>';
        $props = 'p_field="email" p_field_id="' . $pFieldId . '" p_id="' . $businessId . '" onclick="OpenPotentialField(this,{p_field:\'email\',p_id:\'' . $businessId . '\'});"';
        $html .= '<a class="OpenPotentialField" ' . $props . '>Sửa</a>';
        return $html;
    }

    /**
     * Generate HTML for text field update.
     */
    protected function generateTextHtml(string $value, int $businessId, int $pFieldId, string $fieldName): string
    {
        $html = '<div class="text-display">' . htmlspecialchars($value) . '</div>';
        $props = 'p_field="' . $fieldName . '" p_field_id="' . $pFieldId . '" p_id="' . $businessId . '" onclick="OpenPotentialField(this,{p_field:\'' . $fieldName . '\',p_id:\'' . $businessId . '\'});"';
        $html .= '<a class="OpenPotentialField" ' . $props . '>Sửa</a>';
        return $html;
    }

    /**
     * Get language ID from request.
     */
    protected function getLangId(): int
    {
        return (int) Context::get('lang_id') ?? 1; // Default to 1 if not set
    }

    /**
     * Tìm city ID từ tên thành phố
     */
    protected function findCityIdByName(string $cityName, array $data): ?string
    {
        try {
            $langId = $this->getLangId();

            $cityListResponse = Http::connect($langId)->post('potential/list_city', [
                'keySearch' => ''
            ]);

            if ($cityListResponse->successful()) {
                $cityListData = $cityListResponse->json();
                $cityList = $cityListData['lstCity'] ?? [];

                // Tìm city theo tên - sử dụng cấu trúc data đúng từ API
                foreach ($cityList as $city) {
                    // Kiểm tra field 'name' trước (theo cấu trúc API thực tế)
                    $cityNameFromAPI = $city['name'] ?? '';
                    $cityId = $city['city_id'] ?? $city['id'] ?? '';

                    // So sánh chính xác tên thành phố
                    if (!empty($cityNameFromAPI) && strtolower(trim($cityNameFromAPI)) === strtolower(trim($cityName))) {
                        return $cityId;
                    }
                }
            }
        } catch (\Exception $e) {
            // Silent fail
        }

        return null;
    }

    /**
     * Tìm market ID từ tên thị trường
     */
    protected function findMarketIdByName(string $marketName, array $data): ?string
    {
        try {
            $langId = $this->getLangId();

            $marketsResponse = Http::connect($langId)->get('potential/get_markets');

            if ($marketsResponse->successful()) {
                $marketsData = $marketsResponse->json();
                $marketsList = $marketsData['markets'] ?? [];

                // Thử tìm theo nhiều cách khác nhau
                foreach ($marketsList as $market) {
                    // Kiểm tra các field có thể có tên market
                    $possibleNames = [
                        $market['title'] ?? '',
                        $market['name'] ?? '',
                        $market['label'] ?? '',
                        $market['text'] ?? ''
                    ];

                    $marketId = $market['id'] ?? $market['property_id'] ?? '';

                    foreach ($possibleNames as $name) {
                        if (!empty($name) && strtolower(trim($name)) === strtolower(trim($marketName))) {
                            return $marketId;
                        }
                    }
                }
            }
        } catch (\Exception $e) {
            // Silent fail
        }

        return null;
    }

    /**
     * Chuyển đổi market IDs thành titles để hiển thị
     */
    protected function convertMarketIdsToTitles(string $marketIds, array $marketsList): string
    {
        if (empty($marketIds) || empty($marketsList)) {
            return '';
        }

        // ✅ SỬA: Xử lý cả format |id1|id2| và ID đơn lẻ
        $marketIdsArray = [];

        if (strpos($marketIds, '|') !== false) {
            // Format |id1|id2|id3|
            $cleanValue = trim($marketIds, '|');
            if (!empty($cleanValue)) {
                $marketIdsArray = array_filter(array_map('trim', explode('|', $cleanValue)));
            }
        } else {
            // Format ID đơn lẻ
            $marketIdsArray = [$marketIds];
        }

        if (empty($marketIdsArray)) {
            return '';
        }

        // ✅ SỬA: Tạo map từ ID sang title - xử lý cấu trúc data đúng
        $marketMap = [];

        // Kiểm tra cấu trúc data từ API
        if (is_array($marketsList) && !empty($marketsList)) {
            // Thử cách 1: marketsList là array với key là ID
            foreach ($marketsList as $marketId => $marketData) {
                if (is_array($marketData)) {
                    $title = $marketData['title'] ?? $marketData['name'] ?? $marketId;
                    $marketMap[$marketId] = $title;
                }
            }
        }

        // Nếu không có data, thử cách khác
        if (empty($marketMap)) {
            // Thử cách 2: marketsList là array thông thường
            foreach ($marketsList as $market) {
                if (is_array($market) && isset($market['id'])) {
                    $title = $market['title'] ?? $market['name'] ?? $market['id'];
                    $marketMap[$market['id']] = $title;
                }
            }
        }

        // Chuyển đổi IDs thành titles
        $titles = [];
        foreach ($marketIdsArray as $marketId) {
            $title = $marketMap[$marketId] ?? $marketId;
            $titles[] = $title;
        }

        return implode(', ', $titles);
    }


    /**
     * Verify field value before update to prevent data loss
     */
    protected function verifyFieldValue(string $p_field, $value, $processedValue): bool
    {
        // Đặc biệt kiểm tra key_market và potential_market
        if (in_array($p_field, ['key_market', 'potential_market'])) {
            // ✅ SỬA: Nếu value gốc có dữ liệu và processed value cũng có dữ liệu, OK
            if (!empty($value) && !empty($processedValue)) {
                return true;
            }

            // ✅ SỬA: Nếu value gốc rỗng và processed value cũng rỗng, OK
            if (empty($value) && empty($processedValue)) {
                return true;
            }

            // ✅ SỬA: Nếu value gốc có dữ liệu nhưng processed value rỗng, có vấn đề
            if (!empty($value) && empty($processedValue)) {
                return false;
            }

            // ✅ SỬA: Kiểm tra format market - cho phép cả ID đơn lẻ, tên market, và |id1|id2|
            if (!empty($processedValue)) {
                // Nếu có dấu |, kiểm tra format |id1|id2|
                if (strpos($processedValue, '|') !== false) {
                    // Phải bắt đầu và kết thúc bằng |
                    if (!str_starts_with($processedValue, '|') || !str_ends_with($processedValue, '|')) {
                        return false;
                    }

                    // Kiểm tra nội dung giữa | không được rỗng
                    $cleanValue = trim($processedValue, '|');
                    if (empty($cleanValue)) {
                        return false;
                    }
                }
                // Nếu không có dấu |, kiểm tra đó là ID hoặc tên market hợp lệ (không rỗng)
                else {
                    if (empty(trim($processedValue))) {
                        return false;
                    }
                }
            }
        }

        return true;
    }

    /**
     * Helper method để upload ảnh profile
     */
    protected function uploadProfileImage($file, int $userId): array
    {
        try {
            // Validate file
            if (!$file->isValid()) {
                return [
                    'success' => false,
                    'message' => 'Invalid image file'
                ];
            }

            // Validate file type
            $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
            if (!in_array($file->getMimeType(), $allowedTypes)) {
                return [
                    'success' => false,
                    'message' => 'Only JPG, PNG and GIF images are allowed'
                ];
            }

            // Validate file size (max 5MB)
            if ($file->getSize() > 5 * 1024 * 1024) {
                return [
                    'success' => false,
                    'message' => 'Image size must be less than 5MB'
                ];
            }

            // Generate unique filename
            $extension = $file->getClientOriginalExtension();
            $filename = 'avatar_' . $userId . '_' . time() . '.' . $extension;

            // Create upload directory if not exists
            $uploadDir = storage_path('public/uploads/avatars');
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            // Move uploaded file
            $filePath = $uploadDir . '/' . $filename;
            if ($file->move($uploadDir, $filename)) {
                return [
                    'success' => true,
                    'file_path' => '/uploads/avatars/' . $filename,
                    'filename' => $filename,
                    'file_size' => $file->getSize(),
                    'mime_type' => $file->getMimeType()
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Failed to move uploaded file'
                ];
            }
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Upload error: ' . $e->getMessage()
            ];
        }
    }

    // ==================== LOCATION SETTINGS ====================

    /**
     * Lấy danh sách thành phố
     */
    #[Get('location/cities')]
    public function getCities(Request $request)
    {
        $langId = $this->getLangId();

        try {
            // Gọi API để lấy danh sách thành phố
            $response = Http::connect($langId)->post('list_city_homestay/1');

            if ($response->successful()) {
                $responseData = $response->json();

                if (isset($responseData['result']) && $responseData['result'] == 'ok') {
                    $cities = $responseData['lstCity'] ?? [];

                    return Response::json([
                        'msg' => 'ok',
                        'message' => 'Get cities successfully',
                        'data' => $cities
                    ]);
                } else {
                    return Response::json([
                        'msg' => 'error',
                        'message' => 'Failed to get cities from API',
                        'data' => []
                    ], 400);
                }
            } else {
                return Response::json([
                    'msg' => 'error',
                    'message' => 'API request failed',
                    'data' => []
                ], 400);
            }
        } catch (\Exception $e) {
            return Response::json([
                'msg' => 'error',
                'message' => 'Exception occurred: ' . $e->getMessage(),
                'data' => []
            ], 500);
        }
    }

    /**
     * Lấy danh sách quận/huyện theo city_id
     */
    #[Get('location/districts/{cityId}')]
    public function getDistricts(Request $request, int $cityId)
    {
        $langId = $this->getLangId();

        try {
            // Gọi API để lấy danh sách quận/huyện theo city_id
            $response = Http::connect($langId)->post('list_district_homestay', [
                'city_id' => $cityId
            ]);

            if ($response->successful()) {
                $responseData = $response->json();

                if (isset($responseData['result']) && $responseData['result'] == 'success') {
                    $districts = $responseData['lstDistrict'] ?? [];

                    return Response::json([
                        'msg' => 'ok',
                        'message' => 'Get districts successfully',
                        'data' => $districts
                    ]);
                } else {
                    return Response::json([
                        'msg' => 'error',
                        'message' => 'Failed to get districts from API',
                        'data' => []
                    ], 400);
                }
            } else {
                return Response::json([
                    'msg' => 'error',
                    'message' => 'API request failed',
                    'data' => []
                ], 400);
            }
        } catch (\Exception $e) {
            return Response::json([
                'msg' => 'error',
                'message' => 'Exception occurred: ' . $e->getMessage(),
                'data' => []
            ], 500);
        }
    }

    /**
     * Lấy danh sách quận/huyện theo city_id (alternative endpoint)
     */
    #[Get('location/districts-alt/{cityId}')]
    public function getDistrictsAlternative(Request $request, int $cityId)
    {
        $langId = $this->getLangId();

        try {
            // Gọi API alternative để lấy danh sách quận/huyện
            $response = Http::connect($langId)->post('list_district', [
                'city_id' => $cityId
            ]);

            if ($response->successful()) {
                $responseData = $response->json();

                // Xử lý response theo cấu trúc API
                $districts = [];
                if (isset($responseData['result']) && $responseData['result'] == 'success') {
                    $districts = $responseData['lstDistrict'] ?? [];
                } elseif (isset($responseData['districts'])) {
                    $districts = $responseData['districts'] ?? [];
                } elseif (isset($responseData['data'])) {
                    $districts = $responseData['data'] ?? [];
                }

                return Response::json([
                    'msg' => 'ok',
                    'message' => 'Get districts successfully',
                    'data' => $districts
                ]);
            } else {
                return Response::json([
                    'msg' => 'error',
                    'message' => 'API request failed',
                    'data' => []
                ], 400);
            }
        } catch (\Exception $e) {
            return Response::json([
                'msg' => 'error',
                'message' => 'Exception occurred: ' . $e->getMessage(),
                'data' => []
            ], 500);
        }
    }

    /**
     * Lấy cả city và district theo city_id trong một request
     */
    #[Get('location/city-districts/{cityId}')]
    public function getCityWithDistricts(Request $request, int $cityId)
    {
        $langId = $this->getLangId();

        try {
            // Lấy thông tin city
            $cityResponse = Http::connect($langId)->post('list_city_homestay/1');
            $cityData = [];
            $currentCity = null;

            if ($cityResponse->successful()) {
                $cityResponseData = $cityResponse->json();
                if (isset($cityResponseData['result']) && $cityResponseData['result'] == 'ok') {
                    $cityData = $cityResponseData['lstCity'] ?? [];

                    // Tìm city hiện tại
                    foreach ($cityData as $city) {
                        if (isset($city['city_id']) && $city['city_id'] == $cityId) {
                            $currentCity = $city;
                            break;
                        }
                    }
                }
            }

            // Lấy danh sách district
            $districtResponse = Http::connect($langId)->post('list_district_homestay', [
                'city_id' => $cityId
            ]);

            $districtData = [];
            if ($districtResponse->successful()) {
                $districtResponseData = $districtResponse->json();
                if (isset($districtResponseData['result']) && $districtResponseData['result'] == 'success') {
                    $districtData = $districtResponseData['lstDistrict'] ?? [];
                }
            }

            return Response::json([
                'msg' => 'ok',
                'message' => 'Get city and districts successfully',
                'data' => [
                    'city' => $currentCity,
                    'districts' => $districtData,
                    'all_cities' => $cityData
                ]
            ]);
        } catch (\Exception $e) {
            return Response::json([
                'msg' => 'error',
                'message' => 'Exception occurred: ' . $e->getMessage(),
                'data' => []
            ], 500);
        }
    }

    /**
     * Cập nhật social media cho business
     */
    #[Post('business/social/update')]
    public function updateSocialMedia(Request $request)
    {
        $data = $request->all();

        // Lấy thông tin user từ Context
        $user = Context::get('user');
        if (!$user || !isset($user['business_id'])) {
            return Response::json([
                'msg' => 'error',
                'message' => 'User not authenticated'
            ], 401);
        }

        // Validate input data với UpdateSocialMediaDTO
        $updateDTO = new UpdateSocialMediaDTO($data);
        $validatedData = $updateDTO->toArray();

        $platform = $validatedData['platform'];
        $value = $validatedData['value'];
        $businessId = $user['business_id'];

        $langId = $this->getLangId();

        try {
            // Lấy social media hiện tại
            $currentSocialResponse = Http::connect($langId)->get("potential/onePotential/?potential_id={$businessId}");

            if (!$currentSocialResponse->successful()) {
                return Response::json([
                    'msg' => 'error',
                    'message' => 'Failed to get current social media data'
                ], 400);
            }

            $currentSocialData = $currentSocialResponse->json();
            $currentSocial = $currentSocialData['potential']['social'] ?? [];

            // Cập nhật social media cho platform cụ thể
            if (is_string($currentSocial)) {
                $currentSocial = json_decode($currentSocial, true) ?: [];
            }

            // Cập nhật hoặc thêm mới platform
            if (empty($value) || $value === 'Notassigned') {
                unset($currentSocial[$platform]);
            } else {
                $currentSocial[$platform] = [
                    'value' => $value,
                    'updated_at' => date('Y-m-d H:i:s')
                ];
            }

            // Cập nhật field social trong database
            $response = Http::connect($langId)->post('potential/updateField', [
                'potential_id' => $businessId,
                'p_field' => 'social',
                'p_value' => json_encode($currentSocial)
            ]);

            if ($response->successful()) {
                return Response::json([
                    'msg' => 'ok',
                    'message' => 'Social media updated successfully',
                    'data' => [
                        'platform' => $platform,
                        'value' => $value,
                        'social_media' => $currentSocial,
                        'business_id' => $businessId
                    ]
                ]);
            } else {
                return Response::json([
                    'msg' => 'error',
                    'message' => 'Failed to update social media',
                    'data' => [
                        'platform' => $platform,
                        'value' => $value,
                        'business_id' => $businessId
                    ]
                ], 400);
            }
        } catch (\Exception $e) {
            return Response::json([
                'msg' => 'error',
                'message' => 'Exception occurred: ' . $e->getMessage(),
                'data' => [
                    'platform' => $platform,
                    'value' => $value,
                    'business_id' => $businessId
                ]
            ], 500);
        }
    }
}
