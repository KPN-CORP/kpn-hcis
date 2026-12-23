<?php

namespace App\Imports;

use App\Models\HomeTrip;
use App\Models\Employee;
use App\Models\HomeTripPlanHistory;
use Maatwebsite\Excel\Concerns\ToModel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use App\Exceptions\ImportDataInvalidException;
use Illuminate\Support\Carbon;

class ImportHometripPlafond implements ToModel
{
    private $batchPlafonds = [];
    private $batchHistories = [];
    private $failedRows = [];

    public function __construct() {}

    public function model(array $row)
    {
        $now = Carbon::now();
        $formattedCurrentDate = $now->format('Y-m-d');

        $actorID = Employee::where("id", Auth::id())
            ->pluck("id")
            ->first();
        if (!$actorID) {
            throw new ImportDataInvalidException("Admin employee not found!");
        }

        if (
            strtolower($row[0]) == "no" &&
            strtolower($row[1]) == "employee name" &&
            strtolower($row[2]) == "employee id"
        ) {
            return null;
        }

        if (empty(array_filter($row))) {
            return null;
        }

        $errorMessage = null;

        $employeeNameDummy = "Write Employee Name Here";
        $employeeIDDummy = "01111111111";

        if (
            $row[1] == $employeeNameDummy ||
            $row[2] == $employeeIDDummy
        ) {
            throw new ImportDataInvalidException("You can't Import Dummy data to Database.");
        }

        if (!is_numeric($row[2])) {
            $errorMessage = "Employee ID harus berupa angka.";
        } elseif (strlen($row[2]) !== 11) {
            $errorMessage = "Jumlah digit NIK harus 11.";
        }

        if (!is_numeric($row[3])) {
            $errorMessage = "Period harus berupa tahun (angka).";
        } elseif ($row[3] < 0) {
            $errorMessage = "Period tidak boleh minus.";
        }

        if (!is_numeric($row[4])) {
            $errorMessage = "Quota harus berupa angka.";
        } elseif ($row[4] < 0) {
            $errorMessage = "Quota tidak boleh minus.";
        }

        $period = trim(explode('/', $row[3])[0]);
        $periodNextYear = $period + 1;
        $periodRange = $period . "/" . $periodNextYear;
        $quota = $row[4];

        $employee = Employee::where("employee_id", $row[2])->first();
        if (!$employee) {
            $errorMessage = "Employee ID '{$row[2]}' tidak ditemukan di database.";
        } elseif ($employee->fullname !== $row[1]) {
            $errorMessage = "Employee Name '{$row[1]}' tidak sesuai dengan '{$employee->fullname}' yang ber-employee ID '{$row[2]}'.";
        }

        $existingHomeTrip = HomeTrip::where("employee_id", $employee->employee_id)
            ->where("period", $period)
            ->where("relation_type", "Employee")
            ->whereNull("deleted_at")
            ->first();
        if ($existingHomeTrip) {
            $errorMessage = "Plafond Hometrip dengan Employee Name '{$employee->fullname}', Employee ID '{$employee->employee_id}' dan Period '{$period}' sudah ada.";
        }

        $validateErrorMessage = $this->validateEmployeeEligible($employee, $period);
        if (!empty($validateErrorMessage)) {
            $errorMessage = $validateErrorMessage;
        }

        if ($errorMessage) {
            $row[5] = $errorMessage;

            $this->failedRows[] = $row;

            return null;
        }

        $hometripPlanID = Str::uuid();

        $newHometripPlafond = new HomeTrip([
            'id ' => $hometripPlanID,
            'employee_id' => $employee->employee_id,
            'name' => $employee->fullname,
            'relation_type' => 'Employee',
            'quota' => $quota,
            'last_generate' => $formattedCurrentDate,
            'period' => $period,
            'period_range' => $periodRange,
            'created_by' => $actorID
        ]);

        $newHometripPlafondHistory = new HomeTripPlanHistory([
            'uuid' => Str::uuid(),
            'ht_plan_id' => $hometripPlanID,
            'employee_id_before' => $employee->employee_id,
            'employee_id_after' => $employee->employee_id,
            'name_before' => $employee->fullname,
            'name_after' => $employee->fullname,
            'relation_type_before' => 'Employee',
            'relation_type_after' => 'Employee',
            'quota_before' => $quota,
            'quota_after' => $quota,
            'period_before' => $period,
            'period_after' => $period,
            'last_generate_before' => $formattedCurrentDate,
            'last_generate_after' => $formattedCurrentDate,
            'period_range_before' => $periodRange,
            'period_range_after' => $periodRange,
            'created_by' => $actorID,
        ]);

        $this->batchPlafonds[] = $newHometripPlafond;
        $this->batchHistories[] = $newHometripPlafondHistory;

        return $newHometripPlafond;
    }

    public function afterImport()
    {
        foreach ($this->batchPlafonds as $index => $plafond) {
            $plafond->save();
            $this->batchHistories[$index]->save();
        }

        $this->batchPlafonds = [];
        $this->batchHistories = [];

        return $this->failedRows;
    }

    private function validateEmployeeEligible(Employee $employee, $period) {
        $dateNow = date('Y-m-d');
        $joiningDate = date_create($employee->date_of_joining);
        $joiningDateMonthDay = $joiningDate->format('m-d');
        $joiningDateEligibleYear = $joiningDate->format('Y') + 1;
        $eligibleDateThisYear = $period . '-' . $joiningDateMonthDay;

        if (!in_array(strtolower($employee->employee_type), [
            "permanent",
            "contract"
        ])) {
            return "This employee type (" . $employee->employee_type . ") is not eligible for hometrip";
        }

        if (!$employee->is_eligible_for_hometrip) {
            return "The employee \"Benefit In Kind - Home Trip\" is not eligible";
        }

        if (empty($employee->homebase) || !$employee->homebase) {
            return "The employee homebase is empty";
        }

        if ($joiningDateEligibleYear <= $period && $dateNow >= $eligibleDateThisYear ) {
            return "";
        }

        return "This employee is not eligible for hometrip at this period";
    }
}
