<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Arm;
use App\Models\Hostel;
use App\Models\House;
use App\Models\SchoolClass;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * The "+ Add new" shortcut beside the Class, Arm, House and Hostel drop-downs: creates the entry on the spot
 * so staff never have to leave the form they are filling in.
 */
class QuickAddController extends Controller
{
    public function store(Request $request, string $resource): JsonResponse
    {
        $models = ['classes' => SchoolClass::class, 'arms' => Arm::class, 'houses' => House::class, 'hostels' => Hostel::class];
        abort_unless(isset($models[$resource]), 404);
        $model = $models[$resource];

        $data = $request->validate(['name' => ['required', 'string', 'max:80'], 'gender' => ['nullable', 'in:male,female,mixed']]);
        $name = trim(preg_replace('/\s+/', ' ', $data['name']));

        if ($model::query()->whereRaw('lower(name) = ?', [mb_strtolower($name)])->exists()) {
            throw ValidationException::withMessages(['name' => "\"{$name}\" already exists in this list."]);
        }

        $attributes = ['name' => $name];
        if ($resource === 'classes') {
            $attributes['level'] = ((int) SchoolClass::query()->max('level')) + 1;
        }
        if ($resource === 'hostels') {
            $attributes['gender'] = $data['gender'] ?? 'mixed';
        }
        $row = $model::create($attributes);

        return response()->json(['id' => $row->id, 'name' => $row->name]);
    }
}
