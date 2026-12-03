<?php

namespace App\Http\Controllers;

use App\Models\PlaySession;
use Illuminate\Http\Request;

class AdminSessionAlertsController extends Controller
{
    public function __invoke(Request $request)
    {
        abort_unless($request->user()?->is_admin, 403);
        $sessions=PlaySession::where('status','running')->where('ends_at','<=',now())->with('catalogItem:id,name')->orderBy('ends_at')->limit(100)->get();
        return response()->json(['sessions'=>$sessions->map(fn ($s)=>['key'=>$s->id.':'.$s->ends_at->getTimestamp(),'customer'=>$s->customer_name,'console'=>$s->catalogItem?->name ?? 'Konsol','unit'=>$s->unit_number])])->header('Cache-Control','no-store, private');
    }
}
