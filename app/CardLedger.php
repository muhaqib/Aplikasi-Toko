<?php

namespace App;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class CardLedger
{
    public static function apply(array $input, ?int $expectedMember = null): array
    {
        $operation = $input['operation'];
        $write = $operation !== 'lookup';
        $card = DB::table('records')->where('kind', 'nfc')->where('identity', strtolower($input['code']))->lockForUpdate()->first();
        Inventory::check((bool) $card, 'ID kartu belum terdaftar.');
        $d = json_decode($card->data, true);
        $member = DB::table('records')->where('kind', 'member')->find($d['member'] ?? 0);
        Inventory::check((bool) $member, 'Hubungkan kartu dengan member terlebih dahulu.');
        if ($expectedMember !== null) {
            Inventory::check($expectedMember === $member->id, 'Kartu tidak sesuai dengan member.');
        }
        $person = json_decode($member->data, true);
        $revision = $card->revision;
        if ($write) {
            $ref = $input['reference'] ?? null;
            $amount = (int) $input['amount'];
            $prior = DB::table('card_entries')->where('token', $input['token'])->first();
            if ($prior) {
                Inventory::check($prior->actor === auth()->id() && $prior->card_id === $card->id && $prior->operation === $operation && $prior->amount === $amount && $prior->reference === $ref, 'Permintaan sudah dipakai.');
            } else {
                Inventory::check($d['status'] === 'Aktif', 'Kartu tidak aktif.');
                Inventory::check($expectedMember !== null || $revision == $input['revision'], 'Data kartu berubah. Pindai ulang.');
                Inventory::check(isset($d['pin']), 'Atur PIN kartu terlebih dahulu.');
                if ($operation === 'payment') {
                    $key = 'wallet-pin-'.$card->id;
                    Inventory::check(! RateLimiter::tooManyAttempts($key, 5), 'Terlalu banyak percobaan. Tunggu 5 menit.');
                    if (! Hash::check($input['pin'], $d['pin'])) {
                        RateLimiter::hit($key, 300);
                        Inventory::check(false, 'PIN kartu salah.');
                    }
                    RateLimiter::clear($key);
                }
                $start = (int) $d['balance'];
                $end = $start + ($operation !== 'payment' ? $amount : -$amount);
                Inventory::check($end >= 0, 'Saldo tidak cukup.');
                Inventory::check($end <= 999999999999, 'Saldo melebihi batas sistem.');
                try {
                    DB::table('card_entries')->insert(['card_id' => $card->id, 'member_id' => $member->id, 'actor' => auth()->id(), 'token' => $input['token'], 'operation' => $operation, 'amount' => $amount, 'opening' => $start, 'closing' => $end, 'reference' => $ref, 'created_at' => now()]);
                } catch (UniqueConstraintViolationException $e) {
                    Inventory::check(false, 'Nomor referensi atau permintaan sudah digunakan.');
                }
                $d['balance'] = $end;
                DB::table('records')->where('id', $card->id)->update(['data' => json_encode($d), 'revision' => ++$revision, 'updated_at' => now()]);
            }
        }

        return [$card, $person, $d, $revision];
    }
}
