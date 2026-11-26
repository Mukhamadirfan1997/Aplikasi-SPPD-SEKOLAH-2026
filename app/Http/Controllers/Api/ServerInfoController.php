<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Informasi alamat server untuk halaman Pengaturan (akses LAN).
 */
class ServerInfoController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $port = (int) ($request->server('SERVER_PORT') ?: $request->getPort() ?: 8000);
        $daftarIp = $this->ipLokal();
        $ip = $daftarIp[0] ?? null;
        $alamatLokal = 'http://127.0.0.1:'.$port;

        return response()->json([
            'data' => [
                'nama_komputer' => gethostname() ?: 'komputer-host',
                'port' => $port,
                'alamat_lokal' => $alamatLokal,
                'alamat_lan' => $ip ? 'http://'.$ip.':'.$port : null,
                'alamat_api_lan' => $ip ? 'http://'.$ip.':'.$port.'/api' : null,
                // Bila komputer punya beberapa adapter (Wi-Fi, hotspot, kabel),
                // tampilkan semuanya agar pengguna memilih yang sesuai jaringan sekolah.
                'alamat_lan_semua' => array_map(
                    fn (string $satu): string => 'http://'.$satu.':'.$port,
                    $daftarIp
                ),
                'catatan_firewall' => 'Saat Windows Firewall menampilkan izin jaringan, pilih "Jaringan privat" '
                    .'agar perangkat lain di Wi-Fi/LAN sekolah dapat membuka alamat ini.',
            ],
        ]);
    }

    /**
     * Cari semua alamat IPv4 privat milik komputer host, terurut dari yang
     * paling mungkin dipakai jaringan sekolah.
     *
     * @return list<string>
     */
    private function ipLokal(): array
    {
        $kandidat = [];

        $hostname = gethostname();
        if ($hostname) {
            foreach (gethostbynamel($hostname) ?: [] as $ip) {
                $kandidat[] = $ip;
            }
        }

        $serverAddr = $_SERVER['SERVER_ADDR'] ?? null;
        if ($serverAddr) {
            $kandidat[] = $serverAddr;
        }

        $kandidat = array_unique(array_filter($kandidat, function (string $ip): bool {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                return false;
            }

            return $ip !== '127.0.0.1'
                && ! str_starts_with($ip, '169.254.')
                && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
        }));

        // 192.168.137.1 hampir selalu adapter hotspot Windows, jadi ditaruh
        // paling akhir. Setelah itu utamakan 192.168.x.x, lalu 10.x.x.x.
        $bobot = function (string $ip): int {
            if ($ip === '192.168.137.1') {
                return 3;
            }

            return str_starts_with($ip, '192.168.') ? 0
                : (str_starts_with($ip, '10.') ? 1 : 2);
        };

        usort($kandidat, fn (string $a, string $b): int => $bobot($a) <=> $bobot($b));

        return array_values($kandidat);
    }
}
