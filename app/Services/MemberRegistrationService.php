<?php

namespace App\Services;

use App\Models\Member;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MemberRegistrationService
{
    private const MAX_NIS_NUMBER = 99999;

    public function __construct(
        protected SequenceService $sequences,
    ) {}

    /**
     * @param  array{nis?: string|null, full_name: string, class_name?: string|null, graduation_year?: string|null}  $data
     */
    public function register(array $data, ?int $createdBy = null): Member
    {
        return DB::transaction(function () use ($data, $createdBy) {
            $nis = isset($data['nis']) ? trim((string) $data['nis']) : '';

            if ($nis === '') {
                do {
                    $number = $this->sequences->next('NIS-5');

                    if ($number > self::MAX_NIS_NUMBER) {
                        throw ValidationException::withMessages([
                            'nis' => 'Tidak ada nomor NIS otomatis yang tersedia dalam batas 5 digit.',
                        ]);
                    }

                    $candidate = sprintf('%05d', $number);
                } while (Member::where('nis', $candidate)->exists());

                $nis = $candidate;
            }

            $member = Member::create([
                'nis' => $nis,
                'full_name' => $data['full_name'],
                'class_name' => $data['class_name'] ?? null,
                'graduation_year' => $data['graduation_year'] ?? null,
                'status' => Member::STATUS_ACCOUNT_INACTIVE,
                'created_by' => $createdBy,
            ]);

            AuditLogService::record('member_registered', 'member', null, [
                'nis' => $member->nis,
                'full_name' => $member->full_name,
                'class_name' => $member->class_name,
                'graduation_year' => $member->graduation_year,
            ], $createdBy);

            return $member;
        });
    }
}
