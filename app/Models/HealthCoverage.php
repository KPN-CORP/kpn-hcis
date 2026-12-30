<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;

class HealthCoverage extends Model
{
    use HasFactory, HasUuids;
    use SoftDeletes;
    protected $primaryKey = 'usage_id';
    protected $table = 'mdc_transactions';

    protected $fillable = [
        'usage_id',
        'employee_id',
        'contribution_level_code',
        'no_medic',
        'no_invoice',
        'hospital_name',
        'patient_name',
        'disease',
        'date',
        'coverage_detail',
        'period',
        'medical_type',
        'balance',
        'balance_uncoverage',
        'balance_uncoverage_company',
        'balance_verif',
        'balance_bpjs',
        'verif_by',
        'verif_at',
        'approved_by',
        'approved_at',
        'reject_info',
        'admin_notes',
        'rejected_by',
        'rejected_at',
        'created_by',
        'status',
        'medical_proof',
        'submission_type',
        'deleted_at',
        'elog_insert_first_receipt_sync_date',
        'paid_date',
        'paid_amount',
        'reason',
        'doc_status',
        'doc_status_previous',
        'doc_received_by',
        'doc_received_at',
        'is_revise',
        'revise_info',
        'employee_covered_amount',
        'company_covered_amount',
        'elog_medical_type',
        'elog_vendor',
        'billing_type',
        'plafond_amount_before',
        'elog_insert_first_receipt_sync_date',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id', 'employee_id');
    }

    public function employee_approve()
    {
        return $this->belongsTo(Employee::class, 'approved_by', 'employee_id');
    }

    public function company()
    {
        return $this->belongsTo(Company::class, 'contribution_level_code', 'contribution_level_code');
    }

    public function employee_verified()
    {
        return $this->belongsTo(Employee::class, 'verif_by', 'employee_id');
    }

    public function employee_approved()
    {
        return $this->belongsTo(Employee::class, 'approved_by', 'employee_id');
    }

    public function employee_received()
    {
        return $this->belongsTo(Employee::class, 'doc_received_by', 'employee_id');
    }
}
