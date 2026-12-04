<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Assets\ReturnAssetAssignmentRequest;
use App\Http\Requests\Assets\StoreAssetAssignmentRequest;
use App\Http\Resources\AssetAssignmentResource;
use App\Models\AssetAssignment;
use App\Services\Assets\AssetAssignmentService;
use App\Services\Assets\AssetReturnService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AssetAssignmentController extends Controller
{
    public function __construct(
        private readonly AssetAssignmentService $assignmentService,
        private readonly AssetReturnService $returnService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', AssetAssignment::class);

        $query = AssetAssignment::query()
            ->with([
                'asset' => fn ($q) => $q->withTrashed()->with('item'),
                'employee' => fn ($q) => $q->withTrashed()->with('department'),
                'assignedBy' => fn ($q) => $q->withTrashed(),
                'returnedBy' => fn ($q) => $q->withTrashed(),
            ])
            ->latest('issued_at')
            ->latest('id');

        if ($request->filled('asset_id')) {
            $query->where('asset_id', $request->integer('asset_id'));
        }

        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->integer('employee_id'));
        }

        if ($request->has('active_only')) {
            if ($request->boolean('active_only')) {
                $query->whereNull('returned_at');
            } else {
                $query->whereNotNull('returned_at');
            }
        }

        return AssetAssignmentResource::collection($query->paginate($this->perPage($request)))
            ->additional(['message' => 'OK']);
    }

    public function show(AssetAssignment $assignment): JsonResponse
    {
        $this->authorize('view', $assignment);

        $assignment->load([
            'asset' => fn ($q) => $q->withTrashed()->with('item'),
            'employee' => fn ($q) => $q->withTrashed()->with('department'),
            'assignedBy' => fn ($q) => $q->withTrashed(),
            'returnedBy' => fn ($q) => $q->withTrashed(),
        ]);

        return response()->json([
            'data' => new AssetAssignmentResource($assignment),
            'message' => 'OK',
        ]);
    }

    public function store(StoreAssetAssignmentRequest $request): JsonResponse
    {
        $this->authorize('create', AssetAssignment::class);

        $assignment = $this->assignmentService->assign($request->validated(), $request->user());

        return response()->json([
            'data' => new AssetAssignmentResource($assignment),
            'message' => 'Aset berhasil ditugaskan kepada pegawai.',
        ], 201);
    }

    public function returnAsset(ReturnAssetAssignmentRequest $request, AssetAssignment $assignment): JsonResponse
    {
        $this->authorize('returnAsset', $assignment);

        $returned = $this->returnService->returnAsset($assignment, $request->validated(), $request->user());

        return response()->json([
            'data' => new AssetAssignmentResource($returned),
            'message' => 'Pengembalian aset berhasil dicatat.',
        ]);
    }
}
