<?php

namespace App\Http\Controllers;

use App\Models\AuthConfig;
use App\Models\MasterAbsensi;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KioskController extends Controller
{
    public function index(Request $request): View
    {
        $config = AuthConfig::current();
        $initialMode = ($request->query('mode') === 'register' && $request->user()?->isAdmin())
            ? 'register'
            : 'online';

        $recentHistory = MasterAbsensi::with('user')
            ->whereDate('tanggal', today())
            ->orderByDesc('time_stamp')
            ->limit(10)
            ->get()
            ->map(function (MasterAbsensi $row) {
                $viaMap = [
                    'face' => 'Wajah',
                    'face_qr' => 'Wajah + QR',
                    'qr' => 'QR',
                    'manual' => 'Manual',
                ];

                return [
                    'time' => $row->time_stamp ? $row->time_stamp->format('H:i:s') : ($row->jam_masuk ?? '-'),
                    'ok' => true,
                    'nama' => $row->user?->nama_lengkap ?? $row->nomer_induk,
                    'nomer_induk' => $row->nomer_induk,
                    'metode' => $viaMap[$row->absen_via] ?? strtoupper((string) $row->absen_via),
                    'keterangan' => trim(($row->jam_keluar ? 'Absen Pulang' : 'Absen Masuk').' • '.$row->status),
                ];
            })
            ->values();

        return view('kiosk.index', compact('config', 'recentHistory', 'initialMode'));
    }
}
