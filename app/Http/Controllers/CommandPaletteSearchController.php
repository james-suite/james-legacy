<?php

namespace App\Http\Controllers;

use App\Support\CommandPaletteSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CommandPaletteSearchController extends Controller
{
    public function __invoke(Request $request, CommandPaletteSearch $search): JsonResponse
    {
        return response()->json(
            $search->search((string) $request->string('q')),
        );
    }
}
