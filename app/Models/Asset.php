<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Asset extends Model
{
    use HasFactory, SoftDeletes;

    public const OWNERSHIP_LABELS = [
        'mushola' => 'Mushola Baitus Sujud',
        'paguyuban' => 'Paguyuban PPMT',
        'fasum_psu' => 'Fasum / PSU Lingkungan',
    ];

    public const CATEGORY_LABELS = [
        'perlengkapan_ibadah' => 'Perlengkapan Ibadah',
        'audio_elektronik' => 'Audio & Elektronik',
        'alat_kerja' => 'Alat & Perlengkapan',
        'bangunan_fasilitas' => 'Bangunan & Fasilitas',
        'lainnya' => 'Lainnya',
    ];

    public const CONDITION_LABELS = [
        'baik' => 'Baik',
        'perlu_perbaikan' => 'Perlu Perbaikan',
        'rusak_berat' => 'Rusak Berat',
        'tidak_terpakai' => 'Tidak Terpakai',
    ];

    public const ACQUISITION_LABELS = [
        'kotak_amal' => 'Kotak Amal',
        'bantuan_pengembang' => 'Bantuan Pengembang',
        'kas_paguyuban' => 'Kas Paguyuban',
        'wakaf_hibah' => 'Wakaf / Hibah',
        'iuran_khusus' => 'Iuran Khusus',
        'lainnya' => 'Lainnya',
    ];

    protected $fillable = [
        'asset_code',
        'name',
        'ownership_type',
        'category',
        'quantity',
        'estimated_value',
        'custodian_user_id',
        'custodian_name',
        'recorded_at',
        'condition_status',
        'acquisition_source',
        'acquisition_detail',
        'location',
        'notes',
        'created_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'estimated_value' => 'integer',
            'recorded_at' => 'date',
        ];
    }

    public function custodian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'custodian_user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function getOwnershipLabelAttribute(): string
    {
        return self::OWNERSHIP_LABELS[$this->ownership_type] ?? (string) $this->ownership_type;
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORY_LABELS[$this->category] ?? (string) $this->category;
    }

    public function getConditionLabelAttribute(): string
    {
        return self::CONDITION_LABELS[$this->condition_status] ?? (string) $this->condition_status;
    }

    public function getAcquisitionLabelAttribute(): string
    {
        return self::ACQUISITION_LABELS[$this->acquisition_source] ?? (string) $this->acquisition_source;
    }

    public function getCustodianDisplayAttribute(): string
    {
        if ($this->relationLoaded('custodian') && $this->custodian) {
            return $this->custodian->profile?->display_name
                ?: $this->custodian->name
                ?: ($this->custodian_name ?: '-');
        }

        return $this->custodian_name ?: '-';
    }
}