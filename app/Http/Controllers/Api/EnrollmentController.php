<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreEnrollmentRequest;
use App\Http\Resources\EnrollmentResource;
use App\Models\Client;
use App\Models\ClientTraining;
use App\Models\Membership;
use App\Models\Training;
use App\Services\EnrollmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class EnrollmentController extends Controller
{
    public function index(Request $request, Training $training): AnonymousResourceCollection
    {
        $enrollments = $training->enrollments()
            ->with(['client', 'membership'])
            ->latest()
            ->get();

        return EnrollmentResource::collection($enrollments);
    }

    public function store(
        StoreEnrollmentRequest $request,
        Training $training,
        EnrollmentService $service,
    ): JsonResponse {
        $client = Client::findOrFail($request->integer('client_id'));
        $membership = $request->filled('membership_id')
            ? Membership::findOrFail($request->integer('membership_id'))
            : null;

        $enrollment = $service->enroll($client, $training, $membership);
        $enrollment->load(['client', 'training', 'membership']);

        return (new EnrollmentResource($enrollment))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED)
            ->header('Location', route('api.enrollments.show', $enrollment));
    }

    public function show(ClientTraining $clientTraining): EnrollmentResource
    {
        $clientTraining->load(['client', 'training', 'membership']);

        return new EnrollmentResource($clientTraining);
    }

    public function destroy(ClientTraining $clientTraining): Response
    {
        $clientTraining->delete();

        return response()->noContent();
    }
}
