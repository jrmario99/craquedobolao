<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserSearchController extends Controller
{
    public function search(Request $request): JsonResponse
    {
        $q = trim($request->input('q', ''));

        if (strlen($q) < 2) {
            return response()->json([]);
        }

        $users = User::where('id', '!=', $request->user()->id)
            ->where(function ($query) use ($q) {
                $query->where('name', 'ilike', "%{$q}%")
                      ->orWhere('handle', 'ilike', "%{$q}%");
            })
            ->limit(8)
            ->get(['id', 'name', 'handle']);

        return response()->json($users->map(fn ($u) => [
            'id'     => $u->id,
            'name'   => $u->name,
            'handle' => $u->handle ? "@{$u->handle}" : null,
            'initials' => strtoupper(substr($u->name, 0, 1)),
        ]));
    }
}
