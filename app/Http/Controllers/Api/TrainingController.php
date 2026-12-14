<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TrainingResource;
use App\Models\Training;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TrainingController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $trainings = Training::query()
            ->withCount('enrollments')
            ->when($request->boolean('upcoming'), fn (Builder $query): Builder => $query->upcoming())
            ->when($request->filled('trainer'), fn (Builder $query): Builder => $query->where('trainer_name', 'like', '%'.$request->string('trainer').'%'))
            ->orderBy('starts_at')
            ->paginate(20)
            ->withQueryString();

        return TrainingResource::collection($trainings);
    }

    public function show(Training $training): TrainingResource
    {
        $training->loadCount('enrollments');

        return new TrainingResource($training);
    }
}
