<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    use HasFactory;

    protected $fillable = [
        'on_chain_id',
        'transaction_hash',
        'open_tx_hash',
        'winner_tx_hash',
        'project_info_hash',
        'title',
        'description',
        'category',
        'sub_category',
        'deadline',
        'conditions',
        'condition_fields',
        'min_amount',
        'max_amount',
        'major',
        'client_id',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'deadline' => 'datetime',
            'status' => 'integer',
        ];
    }




    const STATUS_ACTIVE = 1;
    const STATUS_TECHNICAL_EVALUATION = 2;
    const STATUS_READY_FOR_OPENING = 3;
    const STATUS_COMPLETED = 10;

    /**
     * Check if project is in Active status
     */
    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * Check if project is in Technical Evaluation status
     */
    public function isTechnicalEvaluation(): bool
    {
        return $this->status === self::STATUS_TECHNICAL_EVALUATION;
    }

    /**
     * Check if project is Ready for Opening
     */
    public function isReadyForOpening(): bool
    {
        return $this->status === self::STATUS_READY_FOR_OPENING;
    }

    /**
     * Check if deadline has passed
     */
    public function deadlineHasPassed(): bool
    {
        if (!$this->deadline) {
            return false;
        }
        return \Carbon\Carbon::now()->greaterThan($this->deadline);
    }








    public function client(){
        return $this->belongsTo(Client::class, 'client_id');
    }




    public function bids(){
        return $this->hasMany(Bid::class, 'project_id');
    }


    public function archivedDocuments(){
        return $this->hasMany(ArchivedDocument::class, 'project_id');
    }



    public function getStatusLabelAttribute(): string{


        if ($this->status == self::STATUS_COMPLETED){
            return translate('completed');
        }
        elseif ($this->status == self::STATUS_TECHNICAL_EVALUATION || ($this->status == self::STATUS_ACTIVE && $this->deadline <= now())){
            return translate('technical_evaluation');
        }
        elseif ($this->status == self::STATUS_READY_FOR_OPENING ){
            return translate('ready_for_opening');
        }
        elseif ($this->status == self::STATUS_ACTIVE && $this->deadline > now()){
            return translate('running');
        }
        else {
            return translate('unknown');
        }

//        return match($this->status) {
//            self::STATUS_ACTIVE => translate('active'),
//            self::STATUS_TECHNICAL_EVALUATION => translate('technical_evaluation'),
//            self::STATUS_READY_FOR_OPENING => translate('ready_for_opening'),
//            default => translate('unknown'),
//        };
    }

    public function getWinnerBidAttribute(){
        return $this->bids()
            ->where("technical_status", Bid::TECHNICAL_STATUS_MATCHED)
            ->where("status", Bid::TECHNICAL_STATUS_MATCHED)
            ->first();
    }



}
