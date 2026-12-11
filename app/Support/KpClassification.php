<?php

namespace App\Support;

use App\Models\Internship;
use Carbon\Carbon;

class KpClassification
{
    public const KEY_APPLYING = 'applying';

    public const KEY_IN_PROGRESS = 'in_progress';

    public const KEY_COMPLETED = 'completed';

    public const KEY_REJECTED = 'rejected';

    /**
     * Classify an internship into one of the three core KP lifecycle phases:
     * - applying: administration & acceptance preparation before field KP starts
     * - in_progress: active field KP (~2 months) with daily logbook tracking
     * - completed: post-field KP (final report & defense) through completed & testimonial
     *
     * @return array{
     *     key: string,
     *     substage: string,
     *     label: string,
     *     detail_label: string,
     *     pill_class: string
     * }
     */
    public static function classify(
        string $status,
        ?string $endDate = null,
        bool $hasSidang = false,
        ?string $companyConfirmationStatus = null,
        ?string $companyConfirmationType = null,
    ): array {
        if ($status === 'rejected') {
            return [
                'key' => self::KEY_REJECTED,
                'substage' => 'rejected',
                'label' => 'Ditolak',
                'detail_label' => 'Pengajuan tidak disetujui',
                'pill_class' => 'rejected',
            ];
        }

        if ($status === 'completed') {
            return [
                'key' => self::KEY_COMPLETED,
                'substage' => 'completed_all',
                'label' => 'Selesai',
                'detail_label' => 'KP selesai · Siap testimoni ulasan',
                'pill_class' => 'completed',
            ];
        }

        if ($status === 'pending') {
            return [
                'key' => self::KEY_APPLYING,
                'substage' => 'pending_verification',
                'label' => 'Mengajukan KP',
                'detail_label' => 'Menunggu verifikasi berkas Admin',
                'pill_class' => 'pending',
            ];
        }

        if ($status === 'letter_issued') {
            if ($companyConfirmationStatus === 'pending') {
                return [
                    'key' => self::KEY_APPLYING,
                    'substage' => 'confirmation_pending',
                    'label' => 'Mengajukan KP',
                    'detail_label' => $companyConfirmationType === 'rejected'
                        ? 'Konfirmasi penolakan · Menunggu verifikasi Admin'
                        : 'Konfirmasi diterima · Menunggu verifikasi Admin',
                    'pill_class' => 'pending',
                ];
            }

            return [
                'key' => self::KEY_APPLYING,
                'substage' => 'letter_issued',
                'label' => 'Mengajukan KP',
                'detail_label' => 'Surat rekomendasi terbit · Menunggu konfirmasi instansi',
                'pill_class' => 'approved',
            ];
        }

        $pastEndDate = self::isPastEndDate($endDate);

        if ($status === 'approved' && ! $hasSidang && ! $pastEndDate) {
            return [
                'key' => self::KEY_APPLYING,
                'substage' => 'approved_prep',
                'label' => 'Mengajukan KP',
                'detail_label' => 'Diterima instansi · Persiapan mulai KP',
                'pill_class' => 'approved',
            ];
        }

        if ($pastEndDate || $hasSidang) {
            return [
                'key' => self::KEY_COMPLETED,
                'substage' => 'post_kp',
                'label' => 'Selesai',
                'detail_label' => 'Selesai KP · Fokus laporan & sidang',
                'pill_class' => 'completed',
            ];
        }

        return [
            'key' => self::KEY_IN_PROGRESS,
            'substage' => 'field_work',
            'label' => 'Sedang Berjalan',
            'detail_label' => 'Pelaksanaan KP & logbook harian',
            'pill_class' => 'in_progress',
        ];
    }

    /**
     * Classify an Eloquent Internship model instance.
     *
     * @return array{
     *     key: string,
     *     substage: string,
     *     label: string,
     *     detail_label: string,
     *     pill_class: string
     * }
     */
    public static function forModel(Internship $internship): array
    {
        $hasSidang = $internship->relationLoaded('sidang')
            ? $internship->sidang !== null
            : $internship->sidang()->exists();

        return self::classify(
            (string) $internship->status,
            $internship->end_date?->format('Y-m-d'),
            $hasSidang,
            $internship->company_confirmation_status,
            $internship->company_confirmation_type,
        );
    }

    private static function isPastEndDate(?string $endDate): bool
    {
        if ($endDate === null || trim($endDate) === '') {
            return false;
        }

        return Carbon::parse($endDate, 'Asia/Jakarta')
            ->startOfDay()
            ->lt(Carbon::today('Asia/Jakarta'));
    }
}
