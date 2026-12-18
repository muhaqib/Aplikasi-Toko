<?php

namespace App\Http\Controllers;

use App\CardLedger;
use App\MasterData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WalletController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        abort_unless(MasterData::allowed('nfc'), 403);
        $input = $request->validate(['code' => 'required|string|max:64', 'operation' => 'required|in:lookup,deposit,payment']);
        $operation = $input['operation'];
        $write = $operation !== 'lookup';
        if ($write) {
            abort_unless(MasterData::allowed('nfc', 'mutasi'), 403);
            $input += $request->validate(['token' => 'required|uuid', 'amount' => 'required|integer|min:1|max:999999999', 'reference' => ($operation === 'payment' ? 'required' : 'nullable').'|string|max:80', 'pin' => $operation === 'payment' ? 'required|string|digits:6' : 'nullable', 'revision' => 'required|integer']);
        }

        return DB::transaction(function () use ($input) {
            [$card,$person,$d,$revision] = CardLedger::apply($input);
            $entries = DB::table('card_entries')->join('users', 'users.id', '=', 'card_entries.actor')->where('card_id', $card->id)->orderByDesc('card_entries.id')->limit(50)->get(['card_entries.id', 'operation', 'amount', 'opening', 'closing', 'reference', 'card_entries.created_at', 'users.name as operator']);

            return response()->json(['code' => $d['code'], 'name' => $person['name'], 'member' => $person['code'], 'status' => $d['status'], 'balance' => $d['balance'], 'revision' => $revision, 'entries' => $entries])->header('Cache-Control', 'no-store');
        });
    }
}
