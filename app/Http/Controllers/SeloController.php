<?php

namespace App\Http\Controllers;

use App\Services\SeloAssistant;
use Illuminate\Http\Request;

class SeloController extends Controller
{
    public function __invoke(Request $request, SeloAssistant $assistant)
    {
        $data = $request->validate(['message' => ['required', 'string', 'max:500']]);

        $context = $request->session()->get('selo.catalog_context', []);
        $answer = $assistant->answer($data['message'], is_array($context) ? $context : []);
        if (isset($answer['context'])) {
            $request->session()->put('selo.catalog_context', $answer['context']);
            unset($answer['context']);
        } else {
            $request->session()->forget('selo.catalog_context');
        }

        return response()->json($answer)->header('Cache-Control', 'no-store, private');
    }
}
