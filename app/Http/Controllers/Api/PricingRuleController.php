<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PricingRule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PricingRuleController extends Controller
{
    public function index(): JsonResponse
    {
        $rules = PricingRule::with('creator')
            ->orderByDesc('effective_from')
            ->get();
        return response()->json($rules);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'            => 'required|string|max:255',
            'bill_type'       => 'required|in:air,kebersihan,keamanan',
            'base_price'      => 'required|numeric|min:0',
            'rule_type'       => 'required|in:fixed,percentage,tiered',
            'conditions'      => 'nullable|array',
            'modifier_value'  => 'nullable|numeric',
            'effective_from'  => 'required|date',
            'effective_until' => 'nullable|date|after:effective_from',
            'description'     => 'nullable|string|max:1000',
        ]);

        $rule = PricingRule::create([
            ...$data,
            'created_by' => Auth::id(),
            'is_active'  => true,
        ]);

        return response()->json([
            'message' => 'Aturan harga berhasil ditambahkan',
            'rule'    => $rule,
        ], 201);
    }

    public function show(PricingRule $pricingRule): JsonResponse
    {
        return response()->json($pricingRule->load('creator'));
    }

    public function update(Request $request, PricingRule $pricingRule): JsonResponse
    {
        $data = $request->validate([
            'name'            => 'sometimes|string|max:255',
            'base_price'      => 'sometimes|numeric|min:0',
            'modifier_value'  => 'sometimes|numeric',
            'effective_until' => 'nullable|date',
            'is_active'       => 'sometimes|boolean',
            'description'     => 'nullable|string|max:1000',
        ]);

        $pricingRule->update($data);

        return response()->json([
            'message' => 'Aturan harga berhasil diperbarui',
            'rule'    => $pricingRule,
        ]);
    }

    public function destroy(PricingRule $pricingRule): JsonResponse
    {
        $pricingRule->update(['is_active' => false]);
        return response()->json(['message' => 'Aturan harga dinonaktifkan']);
    }
}