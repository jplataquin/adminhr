<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Traits\HasUpdateLogs;
use App\Models\Traits\NormalizesHtmlEntities;
use App\Models\User;
use App\Models\LedgerEntry;
use App\Models\LedgerAccount;
use App\Models\LedgerType;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;


class Ledger extends Model
{
    
    use SoftDeletes, HasUpdateLogs, NormalizesHtmlEntities;

    protected $table = 'ledgers';

    protected array $normalizableFields = ['name', 'description', 'template', 'unit'];

    public function Entries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }

    public function Account(): BelongsTo
    {
        return $this->belongsTo(LedgerAccount::class,'ledger_account_id');
    }

    public function LedgerType(): BelongsTo
    {
        return $this->belongsTo(LedgerType::class, 'ledger_type_id')->withTrashed();
    }

    public static function ledger_type_options($key = null)
    {
        try {
            $opt = LedgerType::orderBy('id', 'asc')->pluck('text', 'id')->toArray();
        } catch (\Exception $e) {
            $opt = [];
        }

        if ($key !== null) {
            return isset($opt[$key]) ? $opt[$key] : '';
        }

        return (object) $opt;
    }

    public function CreatedByUser(){   

        $user = User::find($this->created_by);

        if(!$user){
            return User::defaultAttirbutes();
        }

        return $user;
    }

    
    public function ApprovedByUser(){   

        $user = User::find($this->approved_by);

        if(!$user){
            return User::defaultAttirbutes();
        }

        return $user;
    }

    public function RejectedByUser(){   

        $user = User::find($this->rejected_by);

        if(!$user){
            return User::defaultAttirbutes();
        }

        return $user;
    }

    public function ClosedByUser(){   

        $user = User::find($this->closed_by);

        if(!$user){
            return User::defaultAttirbutes();
        }

        return $user;
    }

    public function UpdatedByUser(){   
       
        $user = User::find($this->updated_by);

        if(!$user){
            return User::defaultAttirbutes();
        }

        return $user;
    }

    public function RequestDeleteByUser(){   

        $user = User::find($this->request_delete_by);

        if(!$user){
            return User::defaultAttirbutes();
        }

        return $user;
    }

    public function RejectDeleteByUser(){   

        $user = User::find($this->reject_request_delete_by);

        if(!$user){
            return User::defaultAttirbutes();
        }

        return $user;
    }

    public function ApproveDeleteByUser(){   

        $user = User::find($this->approve_request_delete_by);

        if(!$user){
            return User::defaultAttirbutes();
        }

        return $user;
    }

    public function getTotalCredit(Array $status = [],Array $tag = []){

        $entries = $this->Entries()->where('type','CRED');

        if($status){
            $entries = $entries->whereIn('status',$status);
        }

        if($tag){
            $entries = $entries->whereIn('tag',$tag);
        } 

        return $entries->sum(\DB::raw('quantity * unit_amount'));
    }

    public function getTotalDebit(Array $status = [],Array $tag = []){
        
        $entries = $this->Entries()->where('type','DEBI');
        
        if($status){
            $entries = $entries->whereIn('status',$status);
        }
        
        if($tag){
            $entries = $entries->whereIn('tag',$tag);
        } 

        return $entries->sum(\DB::raw('quantity * unit_amount'));
    }

    public function getTotalAmount(array $status = ['APRV'], array $tag = []): float
    {
        $credit = (float) $this->getTotalCredit($status, $tag);
        $debit = (float) $this->getTotalDebit($status, $tag);

        return $credit - $debit;
    }

    public function getTotalAmountFormatted(array $status = ['APRV'], array $tag = []): string
    {
        return number_format($this->getTotalAmount($status, $tag), 2);
    }


    public function getTotalQuantity(Array $status = [],Array $tag = []){
        
        $entries = $this->Entries();
        
        if($status){
            $entries = $entries->whereIn('status',$status);
        }
        
        if($tag){
            $entries = $entries->whereIn('tag',$tag);
        } 

        return $entries->sum('quantity');
    }

    public function getTotalEntries(array $status = [], array $tag = []): int
    {
        $entries = $this->Entries();

        if ($status) {
            $entries = $entries->whereIn('status', $status);
        }

        if ($tag) {
            $entries = $entries->whereIn('tag', $tag);
        }

        return $entries->count();
    }

}
