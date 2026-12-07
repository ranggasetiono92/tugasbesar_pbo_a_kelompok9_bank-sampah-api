<?php

namespace App\Http\Controllers;

use App\Contracts\MemberRepositoryInterface;
use App\Services\WasteBankService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class MemberController extends Controller
{
    public function __construct(
        private readonly MemberRepositoryInterface $memberRepo,
        private readonly WasteBankService $wasteBankService
    ) {
    }

    public function index(): JsonResponse
    {
        $members = array_map(
            static fn ($member) => $member->toArray(),
            $this->memberRepo->getAll()
        );

        return $this->jsonResponse($members, 'Daftar nasabah berhasil diambil.');
    }

    public function show(int $id): JsonResponse
    {
        $member = $this->memberRepo->findById($id);
        if ($member === null) {
            return $this->jsonError("Nasabah dengan ID {$id} tidak ditemukan.", 404);
        }

        return $this->jsonResponse($member->toArray(), 'Detail data nasabah berhasil diambil.');
    }

    public function store(Request $request): JsonResponse
    {
        $input = $request->all();
        $name = $input['name'] ?? $input['nama'] ?? null;
        $phoneNumber = $input['phone_number'] ?? $input['no_hp'] ?? null;
        $street = $input['street'] ?? $input['alamat'] ?? null;
        foreach (['email' => $input['email'] ?? null, 'nama' => $name, 'no_hp' => $phoneNumber, 'alamat' => $street] as $field => $value) {
            if (!is_string($value) || trim($value) === '') {
                return $this->jsonError("Field '{$field}' wajib diisi.", 422);
            }
        }

        try {
            $member = $this->wasteBankService->registerMember(
                $name,
                $input['email'],
                $phoneNumber,
                $street,
                $input['city'] ?? '-',
                $input['province'] ?? '-',
                $input['postal_code'] ?? '-'
            );

            return $this->jsonResponse($member->toArray(), 'Nasabah baru berhasil didaftarkan.', 201);
        } catch (Throwable $exception) {
            return $this->jsonError($exception->getMessage(), 400);
        }
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $input = $request->all();
        if (empty($input)) {
            return $this->jsonError('Data pembaruan tidak boleh kosong.', 422);
        }
        if (isset($input['nama'])) {
            $input['name'] = $input['nama'];
        }
        if (isset($input['no_hp'])) {
            $input['phone_number'] = $input['no_hp'];
        }
        if (isset($input['alamat'])) {
            $input['street'] = $input['alamat'];
        }

        try {
            $member = $this->wasteBankService->updateMember($id, $input);

            return $this->jsonResponse($member->toArray(), 'Data nasabah berhasil diperbarui.');
        } catch (Throwable $exception) {
            $status = str_contains($exception->getMessage(), 'tidak ditemukan') ? 404 : 400;

            return $this->jsonError($exception->getMessage(), $status);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        try {
            $this->wasteBankService->deleteMember($id);

            return $this->jsonResponse(
                ['deleted_id' => $id],
                "Nasabah dengan ID {$id} berhasil dihapus dari sistem."
            );
        } catch (Throwable $exception) {
            $status = str_contains($exception->getMessage(), 'tidak ditemukan') ? 404 : 400;

            return $this->jsonError($exception->getMessage(), $status);
        }
    }
}
