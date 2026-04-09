<?php

namespace Vietiso\Modules\Agent\Controllers;

use Vietiso\Core\Context\Context;
use Vietiso\Core\Date\Date;
use Vietiso\Core\Http\Request;
use Vietiso\Core\Http\Response;
use Vietiso\Core\HttpClient\Facade\Http;
use Vietiso\Core\Route\Attributes\Delete;
use Vietiso\Core\Route\Attributes\Get;
use Vietiso\Core\Route\Attributes\Group;
use Vietiso\Core\Route\Attributes\Post;
use Vietiso\Modules\Agent\Enums\InviteAgentStatus;
use Vietiso\Modules\Tour\Models\Agent;

#[Group('api/agent')]
class AgentController
{
    #[Get(
        uri: '',
        description: 'Lấy danh sách agent',
    )]
    public function getListAgents(Request $request)
    {
        $user = Context::get('user');
        $businessId = $user['business_id'];
        $inviteAgents = Agent::where('business_id', $businessId)
            ->where('status', InviteAgentStatus::ACCEPTED->value)
            ->latest()
            ->get();

        $agentIds = $inviteAgents
            ->unique('agent_id')
            ->pluck('agent_id')
            ->toArray();

        $res = Http::connect($request->getPreferredLanguage())
            ->post('/potential/get_detail_list', [
                'list_potential_ids' => $agentIds
            ]);

        if ($res->successful()) {
            $agents = collect(array_values($res->json('list_potentials') ?? []));
            $agents = $agents->map(function ($agent) use ($inviteAgents) {
                foreach ($inviteAgents as $inviteSupplier) {
                    if ($inviteSupplier->business_id == $agent['id']) {
                        $agent['invite_date'] = $inviteSupplier->created_at;
                        break;
                    }
                }
                return $agent;
            });

            return Response::json([
                'message' => 'success',
                'agents' => $agents
            ]);
        }

        return Response::json([
            'message' => 'Server error',
        ], 500);



        $user = Context::get('user');
        $businessId = $user['business_id'];

        $keyword = $request->query('keyword');
        $res = Http::connect($request->getPreferredLanguage())
            ->post('/list_potential', [
                'keySearch' => $keyword,
                'search_type' => 'alliance'
            ]);

        if ($res->successful()) {
            $agents = collect($res->json('lstTourOperator') ?? []);
            $agentIds = [];
            foreach ($agents as $agent) {
                $agentIds[] = $agent['id'];
            }
            $inviteAgents = Agent::whereIn('agent_id', $agentIds)
                ->where('business_id', $businessId)
                ->whereNull('deleted_at')
                ->get();

            $agents = $agents->map(function ($agent) use ($inviteAgents) {
                $agent['status'] = InviteAgentStatus::NOT_INVITED->value;
                foreach ($inviteAgents as $inviteAgent) {
                    if ($inviteAgent['agent_id'] == $agent['id']) {
                        $agent['status'] = $inviteAgent['status'];
                        break;
                    }
                }
                return $agent;
            });

            return Response::json([
                'message' => 'success',
                'agents' => $agents
            ]);
        }

        return Response::json([
            'message' => 'Server error',
        ], 500);
    }

    #[Post(
        uri: 'invite/{agentId:\d+}',
        description: 'Gửi lời mời muốn doanh nghiệp khác làm đại lý',
    )]
    public function inviteBusinessAsAgent(int $agentId)
    {
        $agent = Agent::create([
            'agent_id' => $agentId,
            'status' => InviteAgentStatus::PENDING
        ]);
        if (!empty($agent)) {
            return Response::json([
                'message' => 'Invite success',
                'agent' => $agent
            ]);
        }

        return Response::json([
            'message' => 'Server error',
        ], 500);
    }

    #[Delete(
        uri: 'invite/{agentId:\d+}',
        description: 'Xóa lời mời muốn doanh nghiệp khác làm đại lý',
    )]
    public function cancelInviteBusinessAsAgent(int $agentId)
    {
        $user = Context::get('user');
        $businessId = $user['business_id'];
        $deleted = Agent::where('agent_id', $agentId)
            ->where('business_id', $businessId)
            ->update([
                'deleted_at' => Date::now()
            ]);

        if ($deleted) {
            return Response::json([
                'message' => 'Cancel invite success',
            ]);
        }

        return Response::json([
            'message' => 'Server error',
        ], 500);
    }

    #[Get(
        uri: 'invite/pending',
        description: 'Lấy danh sách lời mời muốn doanh nghiệp khác làm đại lý',
    )]
    public function getPendingAgentInvitations(Request $request)
    {
        $user = Context::get('user');
        $businessId = $user['business_id'];
        $inviteAgents = Agent::where('business_id', $businessId)
            ->where('status', InviteAgentStatus::PENDING->value)
            ->whereNull('deleted_at')
            ->get();
        $agentIds = $inviteAgents
            ->unique('agent_id')
            ->pluck('agent_id')
            ->toArray();

        $res = Http::connect($request->getPreferredLanguage())
            ->post('/potential/get_detail_list', [
                'list_potential_ids' => $agentIds
            ]);
        if ($res->successful()) {
            $agents = collect(array_values($res->json('list_potentials') ?? []));
            $agents = $agents->map(function ($agent) use ($inviteAgents) {
                foreach ($inviteAgents as $inviteAgent) {
                    if ($inviteAgent->agent_id == $agent['id']) {
                        $agent['invite_date'] = $inviteAgent->created_at;
                        break;
                    }
                }
                return $agent;
            });

            return Response::json([
                'message' => 'success',
                'agents' => $agents
            ]);
        }
    
        return Response::json([
            'message' => 'Server error',
        ], 500);
    }

    #[Get(
        uri: 'become-agent-invitations',
        description: 'Lấy danh sách lời mời muốn trở thành đại lý',
    )]
    public function getBecomeAgentInvitations(Request $request)
    {
        $user = Context::get('user');
        $businessId = $user['business_id'];
        $inviteAgents = Agent::where('agent_id', $businessId)
            ->where('status', InviteAgentStatus::PENDING->value)
            ->whereNull('deleted_at')
            ->get();

        $agentIds = $inviteAgents->unique('agent_id')
            ->pluck('agent_id')
            ->toArray();

        $res = Http::connect($request->getPreferredLanguage())
            ->post('/potential/get_detail_list', [
                'list_potential_ids' => $agentIds
            ]);
        if ($res->successful()) {
            $agents = collect(array_values($res->json('list_potentials') ?? []));
            $agents = $agents->map(function ($agent) use ($inviteAgents) {
                foreach ($inviteAgents as $inviteAgent) {
                    if ($inviteAgent->agent_id == $agent['id']) {
                        $agent['invite_date'] = $inviteAgent->created_at;
                        $agent['invite_id'] = $inviteAgent->id;
                        break;
                    }
                }
                return $agent;
            });

            return Response::json([
                'message' => 'success',
                'agents' => $agents
            ]);
        }

        return Response::json([
            'message' => 'Server error',
        ], 500);
    }

    #[Post('confirm-agent-invitation/{inviteAgent:\d+}')]
    public function confirmInviteAgent(Agent $inviteAgent)
    {
        $inviteAgent->status = InviteAgentStatus::ACCEPTED->value;
        if ($inviteAgent->save()) {
            return Response::json([
                'message' => 'Confirm invite success',
            ]);
        }

        return Response::json([
            'message' => 'Confirm invite failed',
        ], 500);
    }

    #[Delete('cancel-agent-invitation/{inviteAgent:\d+}')]
    public function cancelInviteAgent(Agent $inviteAgent)
    {
        $inviteAgent->status = InviteAgentStatus::DECLINED->value;
        $inviteAgent->deleted_at = Date::now();
        if ($inviteAgent->save()) {
            return Response::json([
                'message' => 'Confirm invite success',
            ]);
        }

        return Response::json([
            'message' => 'Confirm invite failed',
        ], 500);
    }
}