<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Employee extends Model
{
    use HasFactory;

    protected $fillable = [
        // Kolom-kolom lainnya,
        'access_menu',
        'id',
        'employee_id',
        'fullname',
        'gender',
        'email',
        'group_company',
        'designation',
        'designation_code',
        'designation_name',
        'job_level',
        'company_name',
        'contribution_level_code',
        'work_area_code',
        'office_area',
        'manager_l1_id',
        'manager_l2_id',
        'employee_type',
        'unit',
        'date_of_joining',
        'users_id',
        'personal_email',
        'personal_mobile_number',
        'date_of_birth',
        'place_of_birth',
        'nationality',
        'religion',
        'marital_status',
        'citizenship_status',
        'ethnic_group',
        'homebase',
        'current_address',
        'current_city',
        'permanent_address',
        'permanent_city',
        'blood_group',
        'tax_status',
        'bpjs_tk',
        'bpjs_ks',
        'ktp',
        'kk',
        'npwp',
        'mother_name',
        'bank_name',
        'bank_account_number',
        'bank_account_name',
        'cost_center',
        'cost_center_code',
        'bank_account_name_payroll',
        'wrong_cost_center_email_sent_date',
        'bank_account_name_payroll',
        'direct_reportees_employee_id',
        'old_employee_id_(rehired)',
        'is_eligible_for_hometrip'
    ];

    protected $keyType = 'string';
    public $incrementing = false;

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            if (empty($model->{$model->getKeyName()})) {
                $model->{$model->getKeyName()} = Str::uuid()->toString();
            }
        });
    }

    public function getRouteKey()
    {
        return encrypt($this->getKey());
    }

    public static function findByRouteKey($key)
    {
        try {
            $employee_id = decrypt($key);

            return self::findOrFail($employee_id);
        } catch (\Exception $e) {
            abort(404);
        }
    }

    /**
     * Employees who have not left. deleted_at holds the exit date from Darwinbox;
     * this model does not use SoftDeletes, so it has to be filtered explicitly.
     */
    public function scopeActive($query)
    {
        return $query->whereNull('deleted_at');
    }

    /**
     * Rehired employees have several rows with the same KTP: prefer the active one,
     * then the most recent.
     */
    public static function findByKtp($ktp)
    {
        if (empty($ktp)) {
            return null;
        }

        return self::where('ktp', $ktp)
            ->orderByRaw('deleted_at IS NULL DESC')
            ->orderByDesc('date_of_joining')
            ->first();
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'users_id', 'id');
    }
    public function businessTripsAsManager1()
    {
        return $this->hasMany(BusinessTrip::class, 'manager_l1_id', 'employee_id');
    }

    public function businessTripsAsManager2()
    {
        return $this->hasMany(BusinessTrip::class, 'manager_l2_id', 'employee_id');
    }

    public function approvals()
    {
        return $this->hasMany(BTApproval::class, 'employee_id', 'employee_id');
    }
    public function businessTrip()
    {
        return $this->belongsTo(BusinessTrip::class, 'user_id', 'id');
    }
    public function taksi()
    {
        return $this->belongsTo(Taksi::class, 'user_id', 'id');
    }
    public function hotel()
    {
        return $this->belongsTo(Hotel::class, 'user_id', 'id');
    }
    public function tiket()
    {
        return $this->belongsTo(Tiket::class, 'user_id', 'id');
    }
    public function goal()
    {
        return $this->belongsTo(Goal::class, 'employee_id', 'employee_id');
    }

    public function approvalRequest()
    {
        return $this->hasMany(ApprovalRequest::class, 'employee_id', 'employee_id');
    }

    public function approvalLayer()
    {
        return $this->hasMany(ApprovalLayer::class, 'employee_id', 'id');
    }
    public function approvalManager()
    {
        return $this->hasMany(ApprovalRequest::class, 'employee_id', 'current_approval_id');
    }

    public function healthCoverage()
    {
        return $this->hasMany(HealthCoverage::class, 'employee_id', 'employee_id');
    }
    public function healthPlans()
    {
        return $this->hasMany(HealthPlan::class, 'employee_id', 'employee_id');
    }
    public function creatorApproverLayer()
    {
        return $this->hasMany(ApprovalLayer::class, 'creator_id', 'id');
    }
    public function schedule()
    {
        return $this->belongsTo(Schedule::class, 'bisnis_unit', 'group_company')
            ->whereRaw("FIND_IN_SET('bisnis_unit', group_company)");
    }
    public static function getUniqueGroupCompanies()
    {
        // Ambil data group_company yang unik dari tabel employee
        return self::select('group_company')
            ->distinct()
            ->pluck('group_company');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'user_id', 'id');
    }
    public function statusReqEmployee()
    {
        return $this->belongsTo(Employee::class, 'status_id', 'employee_id');
    }
    public function statusSettEmployee()
    {
        return $this->belongsTo(Employee::class, 'sett_id', 'employee_id');
    }
    public function manager()
    {
        return $this->belongsTo(Employee::class, 'fullname', 'manager_l1_id');
    }
    public function location()
    {
        return $this->belongsTo(Location::class, 'work_area_code', 'work_area');
    }
    public function dependents()
    {
        return $this->hasMany(Dependents::class, 'employee_id', 'employee_id');
    }
    public function designationData()
    {
        return $this->belongsTo(Designation::class, 'job_code', 'designation_code');
    }
}
