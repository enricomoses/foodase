<?php
declare(strict_types=1);

namespace App\Core;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ValidationException;
use PDOException;
use Throwable;

/**
 * BaseController — menyediakan guard terpusat (HTTP method, role, CSRF),
 * validasi, dan pemetaan AppException menjadi JSON Response yang konsisten.
 */
abstract class BaseController
{
    /**
     * Eksekusi aksi API dengan guard terpusat dan penanganan exception seragam.
     *
     * @param callable          $action Callback aksi controller.
     * @param string|array|null $method HTTP method yang diizinkan ('GET', 'POST', dll.).
     * @param string[]|null     $roles  Role yang diizinkan (null = publik, [] = login wajib tanpa filter role).
     * @param bool              $csrf   Wajib validasi CSRF token (otomatis true untuk POST jika tidak dimatikan).
     */
    protected function handleApi(
        callable $action,
        string|array|null $method = null,
        ?array $roles = null,
        ?bool $csrf = null
    ): void {
        if ($method !== null) {
            Request::requireMethod($method);
        }

        if ($roles !== null) {
            if ($roles === []) {
                Auth::requireLogin();
            } else {
                Auth::requireRole($roles);
            }
        }

        $shouldCheckCsrf = $csrf ?? ($method === 'POST' || (is_array($method) && in_array('POST', $method, true)));
        if ($shouldCheckCsrf) {
            Csrf::guard();
        }

        try {
            $action();
        } catch (AppException $e) {
            Response::error($e->getMessage(), $e->statusCode(), $e->errors());
        } catch (PDOException $e) {
            log_error($e);
            [$status, $message] = self::mapPdoException($e);
            Response::error($message, $status);
        } catch (Throwable $e) {
            log_error($e);
            Response::error('Terjadi kesalahan internal pada server. Silakan coba beberapa saat lagi.', 500);
        }
    }

    /**
     * Petakan PDOException menjadi HTTP status code dan pesan ramah pengguna tanpa membocorkan detail SQL.
     *
     * @return array{0: int, 1: string}
     */
    public static function mapPdoException(PDOException $e): array
    {
        $sqlState   = (string) ($e->errorInfo[0] ?? $e->getCode());
        $driverCode = (int) ($e->errorInfo[1] ?? 0);

        // Gangguan koneksi / layanan database tidak aktif
        if (
            in_array($driverCode, [2002, 2003, 2006, 2013, 1045, 1049], true)
            || str_starts_with($sqlState, '08')
        ) {
            return [503, 'Layanan database sedang tidak tersedia. Pastikan database aktif dan coba lagi.'];
        }

        // Pelanggaran constraint integritas
        if ($sqlState === '23000') {
            if ($driverCode === 1062) {
                return [409, 'Data sudah terdaftar atau duplikat.'];
            }
            if ($driverCode === 1451) {
                return [409, 'Data tidak dapat dihapus karena masih digunakan oleh data lain.'];
            }
            if ($driverCode === 1452) {
                return [422, 'Referensi data tidak valid atau tidak ditemukan.'];
            }
        }

        // Data terlalu panjang
        if ($sqlState === '22001' || $driverCode === 1406) {
            return [422, 'Data teks yang dimasukkan terlalu panjang.'];
        }

        // Deadlock atau lock wait timeout
        if ($sqlState === '40001' || in_array($driverCode, [1205, 1213], true)) {
            return [503, 'Server sedang sibuk memproses transaksi lain. Silakan coba lagi.'];
        }

        return [500, 'Terjadi kesalahan pada basis data. Silakan coba beberapa saat lagi.'];
    }

    /**
     * Validasi input menggunakan Validator dan lempar ValidationException jika gagal.
     *
     * @param array<string, mixed>  $data
     * @param array<string, string|array<int, string>> $rules
     * @param array<string, string> $messages
     * @return array<string, mixed>
     */
    protected function validate(array $data, array $rules, array $messages = []): array
    {
        $validator = Validator::make($data, $rules, $messages);
        if ($validator->fails()) {
            $firstErrors = $validator->firstErrors();
            $firstMsg    = reset($firstErrors);
            $summary     = is_string($firstMsg) && $firstMsg !== ''
                ? $firstMsg
                : 'Periksa kembali data yang Anda masukkan.';
            throw new ValidationException($summary, $firstErrors);
        }

        return $validator->validated();
    }
}
