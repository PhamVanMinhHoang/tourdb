<?php

namespace Vietiso\Modules\Agent\Controllers;

use Vietiso\Core\Context\Context;
use Vietiso\Core\Http\Request;
use Vietiso\Core\Http\Response;
use Vietiso\Core\HttpClient\Facade\Http;
use Vietiso\Core\Route\Attributes\Get;
use Vietiso\Core\Route\Attributes\Group;
use Vietiso\Modules\Agent\Enums\InviteAgentStatus;
use Vietiso\Modules\Tour\Models\Agent;

#[Group('api/supplier')]
class SupplierController
{
    #[Get(
        uri: '',
        description: 'Lấy danh sách nhà cung cấp',
    )]
    public function getListSuppliers(Request $request)
    {
        $user = Context::get('user');
        $businessId = $user['business_id'];
        $inviteSuppliers = Agent::where('agent_id', $businessId)
            ->where('status', InviteAgentStatus::ACCEPTED->value)
            ->latest()
            ->get();

        $supplierIds = $inviteSuppliers
            ->unique('business_id')
            ->pluck('business_id')
            ->toArray();
        
        $res = Http::connect($request->getPreferredLanguage())
            ->post('/potential/get_detail_list', [
                'list_potential_ids' => $supplierIds
            ]);

        if ($res->successful()) {
            $suppliers = collect(array_values($res->json('list_potentials') ?? []));
            $suppliers = $suppliers->map(function ($agent) use ($inviteSuppliers) {
                foreach ($inviteSuppliers as $inviteSupplier) {
                    if ($inviteSupplier->business_id == $agent['id']) {
                        $agent['invite_date'] = $inviteSupplier->created_at;
                        break;
                    }
                }
                return $agent;
            });

            return Response::json([
                'message' => 'success',
                'suppliers' => $suppliers
            ]);
        }

        return Response::json([
            'message' => 'Server error',
        ], 500);
    }
}