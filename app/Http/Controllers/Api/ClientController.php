<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ClientResource;
use App\Http\Resources\EnrollmentResource;
use App\Http\Resources\MembershipResource;
use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ClientController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $clients = Client::query()
            ->with('memberships')
            ->withCount('memberships')
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = $request->string('search')->toString();

                $query->where(function ($query) use ($search): void {
                    $query->where('last_name', 'like', "%{$search}%")
                        ->orWhere('first_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy('last_name')
            ->paginate(20)
            ->withQueryString();

        return ClientResource::collection($clients);
    }

    public function show(Client $client): ClientResource
    {
        $client->load([
            'memberships' => fn ($query) => $query->orderByDesc('ends_at'),
            'enrollments.training',
        ]);

        return new ClientResource($client);
    }

    public function memberships(Client $client): AnonymousResourceCollection
    {
        return MembershipResource::collection(
            $client->memberships()->orderByDesc('ends_at')->get(),
        );
    }

    public function enrollments(Client $client): AnonymousResourceCollection
    {
        return EnrollmentResource::collection(
            $client->enrollments()->with(['training', 'membership'])->latest()->get(),
        );
    }
}
