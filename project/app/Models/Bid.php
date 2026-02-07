<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Bid extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'contractor_id',
        'details',
        'amount',
        'conditions',
        'technical_hash',
        'on_chain_hash',
        'transaction_hash',
        'encrypted_file_path',
        'decrypted_file_path',
        'file_extension',
        'bid_code',
        'bid_hash',
        'chain_block_number',
        'encrypted_key',
        'encryption_iv',
        'technical_status',
        'status',
    ];

    protected function casts(): array{
        return [
            'technical_status' => 'integer',
            'status' => 'integer',
        ];
    }

    /**
     * Get technical status constants
     */
    public const TECHNICAL_STATUS_PENDING = 0;
    public const TECHNICAL_STATUS_MATCHED = 1;
    public const TECHNICAL_STATUS_NOT_MATCHED = 2;


    public const STATUS_PENDING = 0;
    public const STATUS_WINNER = 1;
    public const STATUS_LOOSER = 2;




    /**
     * Check if bid is pending technical evaluation
     */
    public function isPending(): bool
    {
        return $this->technical_status === self::TECHNICAL_STATUS_PENDING;
    }

    /**
     * Check if bid is matched with specifications
     */
    public function isMatched(): bool
    {
        return $this->technical_status === self::TECHNICAL_STATUS_MATCHED;
    }

    /**
     * Check if bid is not matched with specifications
     */
    public function isNotMatched(): bool
    {
        return $this->technical_status === self::TECHNICAL_STATUS_NOT_MATCHED;
    }

    /**
     * Check if bid has been evaluated
     */
    public function isEvaluated(): bool
    {
        return $this->technical_status !== self::TECHNICAL_STATUS_PENDING;
    }

    /**
     * Get technical status label
     */
    public function getTechnicalStatusLabelAttribute(): string
    {
        switch ($this->technical_status) {
            case self::TECHNICAL_STATUS_PENDING:
                return translate('pending');
            case self::TECHNICAL_STATUS_MATCHED:
                return translate('matched_with_specifications');
            case self::TECHNICAL_STATUS_NOT_MATCHED:
                return translate('not_matched');
            default:
                return translate('unknown');
        }
    }
    /**
     * Get technical status label
     */
    public function getBidStatusLabelAttribute(): string
    {
        switch ($this->status) {
            case self::STATUS_PENDING:
                return translate('pending');
            case self::STATUS_WINNER:
                return translate('winner');
            case self::STATUS_LOOSER:
                return translate('loser');
            default:
                return translate('unknown');
        }
    }


    public function project(){
        return $this->belongsTo(Project::class, 'project_id');
    }


    public function contractor(){
        return $this->belongsTo(Contractor::class, 'contractor_id');
    }
}
