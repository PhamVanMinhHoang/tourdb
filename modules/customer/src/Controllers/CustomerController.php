<?php
namespace Vietiso\Modules\Customer\Controllers;

use Vietiso\Core\Container\Scope;
use Vietiso\Core\Context\Context;
use Vietiso\Core\Http\JsonResponse;
use Vietiso\Core\Http\Request;
use Vietiso\Core\Http\Response;
use Vietiso\Core\Route\Attributes\Get;
use Vietiso\Core\Route\Attributes\Group;
use Vietiso\Core\Route\Attributes\Post;
use Vietiso\Core\Route\Attributes\Put;
use Vietiso\Modules\Common\Middlewares\AuthMiddleware;
use Vietiso\Modules\Customer\DTOs\EmailExistDTO;
use Vietiso\Modules\Customer\DTOs\LoginDTO;
use Vietiso\Modules\Customer\DTOs\RegisterCustomerDTO;
use Vietiso\Modules\Customer\DTOs\StoreCustomerDTO;
use Vietiso\Modules\Customer\Enums\CustomerStatus;
use Vietiso\Modules\Customer\Enums\PriorityLevel;
use Vietiso\Modules\Customer\Models\Customer;
use Vietiso\Modules\Customer\Services\Interfaces\CustomerServiceInterface;

#[Group(
    prefix: 'api/customers',
    middlewares: [AuthMiddleware::class]
)]
#[Scope(Scope::SINGLETON)]
class CustomerController
{
    public function __construct(protected CustomerServiceInterface $customerService) {}

    #[Get(
        uri: '/',
        description: 'Lấy danh sách khách hàng của doanh nghiệp.',
    )]
    public function index(Request $request): JsonResponse
    {
        $params = [
            'search' => $request->search ?? "",
            'priority' => $request->priority ?? "",
            'limit' => $request->limit ?? 10,
            'page' => $request->page ?? 1,
            'sort' => $request->sort ?? "",
            'order' => $request->order ?? "",
        ];

        $customer = $this->customerService->getByBusinessId($params);

        return Response::json([
            'data' => $customer,
            'message' => 'Get list Customer successful.'
        ]);
    }

    #[Post(
        uri: '/',
        description: 'Tạo 1 khách hàng.',
    )]
    public function store(StoreCustomerDTO $request): JsonResponse
    {
        $data = [
            'type' => $request->type ?? null,
            'full_name' => $request->full_name,
            'gender' => $request->gender ?? null,
            'dob' => $request->dob,
            'id_number' => $request->id_number,
            'id_issue_date' => $request->id_issue_date,
            'phone' => $request->phone,
            'email' => $request->email,
            'password' => 123456,
            'country_code' => $request->country_code ?? null,
            'province_code' => $request->province_code ?? null,
            'address' => $request->address ?? null,
            'status' => $request->status ?? CustomerStatus::ACTIVE,
            'created_by' => $request->created_by ?? Context::get('user.user_id'),
            'updated_by' => null,
        ];

        $pivotAttrs = [
            'priority_level' => $request->priority ?? PriorityLevel::URGENT,
            'note' => $request->note ?? null,
        ];

        $customer = $this->customerService->createCustomer($data, $pivotAttrs);

        return Response::json([
            'message' => 'Create Customer successful.',
            'data' => [
                'customer_id' => $customer['customerId'],
                'email' => $customer['email'],
                'name' => $customer['name'],
            ]
        ]);
    }

    #[Get(
        uri: '{customer:\d+}',
        description: 'Hiển thị chi tiết của 1 Customer'
    )]
    public function show(Customer $customer): JsonResponse
    {
        $customer = $this->customerService->getCustomerDetail($customer->id);

        return Response::json([
            'data' => $customer,
            'message' => 'Get Customer successful.'
        ]);
    }

    #[Put(
        uri: '{customer:\d+}',
        description: 'Cập nhật thông tin của 1 Customer'
    )]
    public function update(Customer $customer, StoreCustomerDTO $request): JsonResponse
    {
        $data = [
            'type' => $request->type ?? null,
            'full_name' => $request->full_name,
            'gender' => $request->gender ?? null,
            'dob' => $request->dob,
            'id_number' => $request->id_number,
            'id_issue_date' => $request->id_issue_date,
            'phone' => $request->phone,
            'email' => $request->email,
            'country_code' => $request->country_code ?? null,
            'province_code' => $request->province_code ?? null,
            'address' => $request->address ?? null,
            'status' => $request->status ?? CustomerStatus::ACTIVE,
            'updated_by' => $request->created_by ?? Context::get('user.user_id'),
        ];

        $pivotAttrs = [
            'priority_level' => $request->priority ?? PriorityLevel::URGENT,
            'note' => $request->note ?? null,
        ];

        $customer = $this->customerService->updateCustomer($customer->id, $data, $pivotAttrs);

        return Response::json([
            'message' => 'Update Customer successful.',
            'data' => [
                'customer_id' => $customer['customerId'],
            ]
        ]);
    }

    #[Get(
        uri: 'check-user-exists',
        description: 'Kiểm tra user có tồn tại thông qua email.',
        excludedMiddlewares: [AuthMiddleware::class]
    )]
    public function checkExistEmail(EmailExistDTO $emailExistDTO)
    {
        $exist = $this->customerService->checkExistEmail($emailExistDTO->email);
        if ($exist) {
            return Response::json([
                'message' => 'Email exist.',
            ]);
        }

        return Response::json([
            'message' => 'Email doesn\'t exist.',
        ], 404);
    }

    #[Post(
        uri: 'register',
        description: 'Đăng ký khách hàng mới.',
        excludedMiddlewares: [AuthMiddleware::class]
    )]
    public function registerCustomer(RegisterCustomerDTO $registerCustomerDTO)
    {
        $customer = $this->customerService->registerCustomer($registerCustomerDTO);

        if (empty($customer)) {
            return Response::json([
                'message' => 'Register Customer failed.',
            ], 500);
        }

        return Response::json([
            'message' => 'Register Customer successful.',
        ]);
    }

    #[Post(
        uri: 'forgot-password',
        description: 'Đăng ký khách hàng mới.',
        excludedMiddlewares: [AuthMiddleware::class]
    )]
    public function forgotPassword(RegisterCustomerDTO $registerCustomerDTO)
    {
        $customer = $this->customerService->registerCustomer($registerCustomerDTO);

        if (empty($customer)) {
            return Response::json([
                'message' => 'Register Customer failed.',
            ], 500);
        }

        return Response::json([
            'message' => 'Register Customer successful.',
        ]);
    }

    #[Post(
        uri: 'login',
        description: 'Đăng nhập khách hàng.',
        excludedMiddlewares: [AuthMiddleware::class]
    )]
    public function login(LoginDTO $loginDTO)
    {
        $customer = $this->customerService->login($loginDTO->email, $loginDTO->password);

        if (empty($customer)) {
            return Response::json([
                'message' => 'Register Customer failed.',
            ], 500);
        }

        return Response::json([
            'message' => 'Register Customer successful.',
            'user' => $customer
        ]);
    }
}