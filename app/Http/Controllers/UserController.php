<?php

namespace App\Http\Controllers;

use App\Contracts\MemberRepositoryInterface;
use App\Contracts\TransactionRepositoryInterface;
use App\Exceptions\InsufficientBalanceException;
use App\Exceptions\InvalidWasteWeightException;
use App\Exceptions\WasteItemInactiveException;
use App\Models\DepositTransaction;
use App\Models\WithdrawalTransaction;
use App\Services\WasteBankService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(
        private readonly MemberRepositoryInterface $memberRepo,
        private readonly TransactionRepositoryInterface $transactionRepo,
        private readonly WasteBankService $wasteBankService
    ) {
    }

    public function profile(Request $request): JsonResponse
    {
        $user = $request->attributes->get('api_account');
        $member = $user['member_id'] === null
            ? null
            : $this->memberRepo->findById((int) $user['member_id']);

        return $this->jsonResponse([
            'id' => (int) $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'account_type' => $request->attributes->get('api_account_type'),
            'member' => $member?->toArray(),
        ], 'Profil user berhasil diambil.');
    }

    public function transactions(Request $request): JsonResponse
    {
        $user = $request->attributes->get('api_account');
        if ($user['member_id'] === null) {
            return $this->jsonError('Akun ini belum terhubung ke data nasabah.', 409);
        }

        $transactions = array_map(
            static fn ($transaction) => $transaction->toArray(),
            $this->transactionRepo->getByMemberId((int) $user['member_id'])
        );

        return $this->jsonResponse($transactions, 'Riwayat transaksi user berhasil diambil.');
    }

    public function deposits(Request $request): JsonResponse
    {
        return $this->historyByType($request, DepositTransaction::class, 'Riwayat setoran berhasil diambil.');
    }

    public function withdrawals(Request $request): JsonResponse
    {
        return $this->historyByType($request, WithdrawalTransaction::class, 'Riwayat penarikan berhasil diambil.');
    }

    public function deposit(Request $request): JsonResponse
    {
        $memberId = $this->getMemberId($request);
        if ($memberId === null) {
            return $this->jsonError('Akun user belum terhubung ke data nasabah.', 409);
        }

        $items = $request->input('items', $request->input('detail_setoran'));
        if (!is_array($items) || $items === []) {
            return $this->jsonError("Field 'items' harus berisi minimal satu jenis sampah.", 422);
        }

        $normalizedItems = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                return $this->jsonError('Setiap detail setoran harus berupa objek.', 422);
            }

            $itemId = $item['waste_item_id'] ?? $item['jenis_sampah_id'] ?? null;
            $weight = $item['weight_kg'] ?? $item['berat'] ?? null;
            if (!is_numeric($itemId) || (int) $itemId < 1 || !is_numeric($weight) || (float) $weight <= 0) {
                return $this->jsonError("Setiap detail wajib memiliki 'jenis_sampah_id' dan 'berat' positif.", 422);
            }

            $normalizedItems[] = [
                'waste_item_id' => (int) $itemId,
                'weight_kg' => (float) $weight,
            ];
        }

        try {
            $deposit = $this->wasteBankService->depositWaste($memberId, $normalizedItems);

            return $this->jsonResponse(
                $deposit->toArray(),
                'Setoran berhasil dicatat dan saldo nasabah bertambah.',
                201
            );
        } catch (InvalidWasteWeightException $exception) {
            return $this->jsonError($exception->getMessage(), 422, $exception->getContextData());
        } catch (WasteItemInactiveException $exception) {
            return $this->jsonError($exception->getMessage(), 422, $exception->getContextData());
        } catch (\Throwable $exception) {
            return $this->jsonError($exception->getMessage(), 400);
        }
    }

    public function requestWithdrawal(Request $request): JsonResponse
    {
        $memberId = $this->getMemberId($request);
        if ($memberId === null) {
            return $this->jsonError('Akun user belum terhubung ke data nasabah.', 409);
        }

        $amount = $request->input('jumlah', $request->input('amount'));
        if (!is_numeric($amount) || (float) $amount <= 0) {
            return $this->jsonError("Field 'jumlah' harus berupa angka lebih besar dari 0.", 422);
        }

        try {
            $withdrawal = $this->wasteBankService->requestWithdrawal(
                $memberId,
                (float) $amount,
                (string) $request->input('withdrawal_method', 'CASH'),
                $request->input('bank_name'),
                $request->input('account_number'),
                $request->input('notes')
            );

            return $this->jsonResponse(
                $withdrawal->toArray(),
                'Permintaan penarikan berhasil dibuat dengan status pending.',
                201
            );
        } catch (\InvalidArgumentException $exception) {
            return $this->jsonError($exception->getMessage(), 422);
        } catch (InsufficientBalanceException $exception) {
            return $this->jsonError($exception->getMessage(), 422, $exception->getContextData());
        } catch (\Throwable $exception) {
            return $this->jsonError($exception->getMessage(), 400);
        }
    }

    private function historyByType(Request $request, string $transactionClass, string $message): JsonResponse
    {
        $memberId = $this->getMemberId($request);
        if ($memberId === null) {
            return $this->jsonError('Akun user belum terhubung ke data nasabah.', 409);
        }

        $transactions = array_map(
            static fn ($transaction) => $transaction->toArray(),
            array_values(array_filter(
                $this->transactionRepo->getByMemberId($memberId),
                static function ($transaction) use ($transactionClass): bool {
                    return $transaction instanceof $transactionClass;
                }
            ))
        );

        return $this->jsonResponse($transactions, $message);
    }

    private function getMemberId(Request $request): ?int
    {
        $memberId = $request->attributes->get('api_account')['member_id'] ?? null;

        return $memberId === null ? null : (int) $memberId;
    }
}
