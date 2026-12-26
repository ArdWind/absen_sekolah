<?php

namespace App\Http\Controllers;

use App\Models\MasterUser;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\JsonResponse;

class QrCardController extends Controller
{
    public function showJson(MasterUser $masterUser): JsonResponse
    {
        $masterUser->load(['userGroup', 'kelas']);

        return response()->json([
            'user' => [
                'nama_lengkap' => $masterUser->nama_lengkap,
                'nomer_induk' => $masterUser->nomer_induk,
                'group' => $masterUser->userGroup?->user_group ?? '-',
                'kelas' => $masterUser->kelas ? 'Kelas '.$masterUser->kelas->nama_kelas.' '.$masterUser->kelas->jurusan : '',
                'id_qr' => $masterUser->id_qr,
            ],
            'qr_svg' => $this->renderQrSvg($masterUser->id_qr),
        ]);
    }

    private function renderQrSvg(string $payload): string
    {
        $options = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'outputBase64' => false,
            'eccLevel' => EccLevel::M,
            'svgViewBoxSize' => 240,
            'addQuietzone' => true,
        ]);

        return (new QRCode($options))->render($payload);
    }
}
