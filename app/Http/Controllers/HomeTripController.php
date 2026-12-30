<?php
namespace App\Http\Controllers;

use App\Mail\HomeTripNotification;
use App\Models\Company;
use App\Models\Employee;
use App\Models\HomeTrip;
use App\Models\Location;
use App\Models\Tiket;
use App\Models\TiketApproval;
use App\Models\Designation;
use Illuminate\Http\Request;
use App\Models\Dependents;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Models\MatrixApproval;
use App\Models\TransportHub;
use App\Models\HomeTripPlanHistory;
use Illuminate\Support\Facades\Validator;
use App\Imports\ImportHometripPlafond;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ImportHometripPlafondFailedExport;

class HomeTripController extends Controller
{
    function findDepartmentHead($employee)
    {
        $manager = Employee::where('employee_id', $employee->manager_l1_id)->first();

        if (!$manager) {
            return null;
        }

        $designation = Designation::where('job_code', $manager->designation_code)->first();

        if ($designation->dept_head_flag == 'T') {
            return $manager;
        } else {
            return $this->findDepartmentHead($manager);
        }
        return null;
    }

    public function homeTrip(Request $request)
    {
        $parentLink = 'Reimbursement';
        $link = 'Home Trip';
        $userId = Auth::user()->id;

        $employee_id = Auth::user()->employee_id;
        $fullname = Employee::where('employee_id', $employee_id)->pluck('fullname')->first();
        $user_id = Auth::user()->id;
        $family = Dependents::orderBy('date_of_birth', 'asc')->where('employee_id', $employee_id)->get();

        $yearNow = Carbon::now()->year;
        $yearStart = $yearNow - 2;

        $plafonds = HomeTrip::where('employee_id', $employee_id)
            ->whereBetween('period', [$yearStart, $yearNow])
            ->orderBy('name')
            ->orderBy('period')
            ->get();

        $plafonds = $plafonds->groupBy('period');

        $latestTicketIds = Tiket::selectRaw('MAX(id) as id')
            ->where('user_id', $user_id)
            ->groupBy('no_tkt')
            ->pluck('id');

        $transactions = Tiket::whereIn('id', $latestTicketIds)
            ->where('jns_dinas_tkt', '=', 'Cuti')
            ->orderBy('created_at', 'desc')
            ->select('id', 'no_tkt', 'np_tkt', 'type_tkt', 'jenis_tkt', 'dari_tkt', 'ke_tkt', 'approval_status', 'jns_dinas_tkt', 'user_id', 'no_sppd', 'period', 'period_range')
            ->get();

        $tickets = Tiket::where('user_id', $user_id)
            ->orderBy('created_at', 'desc')
            ->get();
        $tiketIds = $tickets->pluck('id');

        $ticketApprovals = TiketApproval::whereIn('tkt_id', $tiketIds)
            ->where(function ($query) {
                $query->where('approval_status', 'Rejected');
            })
            ->get();

        $ticketApprovals = $ticketApprovals->keyBy('tkt_id');
        $employeeName = Employee::pluck('fullname', 'employee_id');

        $employeeIds = $tickets->pluck('user_id')->unique();

        $managerL1Names = 'Unknown';
        $managerL2Names = 'Unknown';

        foreach ($transactions as $transaction) {
            $employee = Employee::find($transaction->user_id);
            if ($employee) {
                $managerL1Id = $employee->manager_l1_id;
                $managerL2Id = $employee->manager_l2_id;

                $managerL1 = Employee::where('employee_id', $managerL1Id)->first();
                $managerL2 = Employee::where('employee_id', $managerL2Id)->first();

                $managerL1Names = $managerL1 ? $managerL1->fullname : 'Unknown';
                $managerL2Names = $managerL2 ? $managerL2->fullname : 'Unknown';
            }
        }

        $ticket = $tickets->groupBy('no_tkt');

        $ticketCounts = $tickets->groupBy('no_tkt')->mapWithKeys(function ($group, $key) {
            return [$key => ['total' => $group->count()]];
        });

        $dependents_fam = Dependents::where('employee_id', $employee_id)->get();
        $periods = HomeTrip::where('employee_id', $employee_id)->orderBy('period', 'desc')->pluck('period')->unique();

        $formatted_data = $periods->mapWithKeys(function ($period) use ($employee_id, $dependents_fam) {
            $data = ['employee' => HomeTrip::where('employee_id', $employee_id)->where('period', $period)->where('relation_type', 'Employee')->value('quota') ?? '-'];

            foreach ($dependents_fam as $dependent) {
                $data[$dependent->name] = HomeTrip::where('employee_id', $employee_id)
                    ->where('period', $period)
                    ->where('name', $dependent->name)
                    ->value('quota') ?? '-';
            }

            return [$period => $data];
        })->toArray();

        $currentYear = date('Y');
        $employees_cast = Employee::where('employee_id', $employee_id)->where('homebase', '!=', '')->get();

        foreach ($employees_cast as $employee) {
            $joiningDate = date_create($employee->date_of_joining);
            $monthDay = $joiningDate->format('m-d');

            if (in_array(strtolower($employee->group_company), [
                "downstream"
            ])) {
                $eligibleYear = (int) $joiningDate->format('Y') + 1;
                $eligibleDateThisYear = $currentYear . '-' . $monthDay;
                $isEligibleThisYear = false;

                if ($eligibleYear <= $currentYear && date('Y-m-d') >= $eligibleDateThisYear) {
                    $isEligibleThisYear = true;
                }

                $hasHomeTripThisPeriod = HomeTrip::where('employee_id', $employee->employee_id)
                    ->where('period', $currentYear)
                    ->where('relation_type', 'Employee')
                    ->exists();

                $hasEverHadHomeTrip = HomeTrip::where('employee_id', $employee->employee_id)
                    ->where('relation_type', 'Employee')
                    ->exists();

                $isProbation = $employee->employee_type == 'Probation';

                $spouse = Dependents::where('employee_id', $employee->employee_id)
                    ->where('relation_type', 'Spouse')
                    ->limit(1)
                    ->get();

                $children = Dependents::where('employee_id', $employee->employee_id)
                    ->where('relation_type', 'Child')
                    ->whereDate('date_of_birth', '>=', now()->subYears(21)->toDateString())
                    ->orderBy('date_of_birth', 'asc')
                    ->limit(3)
                    ->get();

                $dependents = $spouse->merge($children);

                $totalFamilyMembers = $dependents->count() + 1;

                $quota = $totalFamilyMembers * 2;

                if (
                    (!$hasEverHadHomeTrip && !$isProbation) ||
                    ($isEligibleThisYear && !$hasHomeTripThisPeriod && !$isProbation)
                ) {
                    $homeTrip = new HomeTrip();
                    $homeTrip->id = Str::uuid();
                    $homeTrip->employee_id = $employee->employee_id;
                    $homeTrip->name = $employee->fullname;
                    $homeTrip->relation_type = 'Employee';
                    $homeTrip->quota = $quota;
                    $homeTrip->last_generate = $eligibleDateThisYear;
                    $homeTrip->period = $currentYear;
                    $homeTrip->period_range = $currentYear . "/" . ($currentYear + 1);
                    $homeTrip->created_by = $userId;
                    $homeTrip->save();

                    session()->flash('refresh', true);
                }
            } else {
                $eligibleYear = (int) $joiningDate->format('Y') + 1;
                $eligibleDateThisYear = $currentYear . '-' . $monthDay;

                if ($eligibleYear <= $currentYear && date('Y-m-d') >= $eligibleDateThisYear) {
                    $dependents = Dependents::where('employee_id', $employee->employee_id)->get();
                    $totalFamilyMembers = $dependents->count() + 1;

                    $quota = $totalFamilyMembers * 2;

                    $existingHomeTrip = HomeTrip::where('employee_id', $employee->employee_id)
                        ->where('period', $currentYear)
                        ->where('relation_type', 'Employee')
                        ->first();

                    if (!$existingHomeTrip) {
                        $homeTrip = new HomeTrip();
                        $homeTrip->id = Str::uuid();
                        $homeTrip->employee_id = $employee->employee_id;
                        $homeTrip->name = $employee->fullname;
                        $homeTrip->relation_type = 'Employee';
                        $homeTrip->quota = $quota;
                        $homeTrip->last_generate = $eligibleDateThisYear;
                        $homeTrip->period = $currentYear;
                        $homeTrip->period_range = $currentYear . "/" . ($currentYear + 1);
                        $homeTrip->created_by = $userId;
                        $homeTrip->save();

                        session()->flash('refresh', true);
                    }
                }
            }

            /*
            |--------------------------------------------------------------------------
            | Handle existing employees before Home Trip feature was introduced
            |--------------------------------------------------------------------------
            */

            // $homeTripFeatureStartDate = '2025-01-01';

            // $firstEligibleDate = (clone $joiningDate)->modify('+1 year');

            // $hasEverHadHomeTrip = HomeTrip::where('employee_id', $employee->employee_id)
            //     ->where('relation_type', 'Employee')
            //     ->exists();

            // $isProbation = $employee->employee_type == 'Probation';

            // if (
            //     $firstEligibleDate < date_create($homeTripFeatureStartDate)
            //     && date('Y-m-d') >= $homeTripFeatureStartDate
            //     && !$hasEverHadHomeTrip
            //     && !$isProbation
            // ) {
            //     $dependents = Dependents::where('employee_id', $employee->employee_id)->get();
            //     $totalFamilyMembers = $dependents->count() + 1;

            //     $quota = $totalFamilyMembers * 2;

            //     $homeTrip = new HomeTrip();
            //     $homeTrip->id = Str::uuid();
            //     $homeTrip->employee_id = $employee->employee_id;
            //     $homeTrip->name = $employee->fullname;
            //     $homeTrip->relation_type = 'Employee';
            //     $homeTrip->quota = $quota;
            //     $homeTrip->last_generate = $homeTripFeatureStartDate;
            //     $homeTrip->period = $currentYear;
            //     $homeTrip->created_by = $userId;
            //     $homeTrip->save();

            //     session()->flash('refresh', true);
            // }
        }

        return view('hcis.reimbursements.homeTrip.homeTrip', compact(
            'parentLink',
            'link',
            'family',
            'transactions',
            'tickets',
            'ticket',
            'ticketApprovals',
            'employeeName',
            'ticketCounts',
            'managerL1Names',
            'managerL2Names',
            'dependents_fam',
            'employee_id',
            'formatted_data',
            'fullname',
            'plafonds',
        ));
    }

    public function homeTripForm()
    {
        $employee_id = Auth::user()->employee_id;
        $userId = Auth::user()->id;
        $currentYear = now()->year;

        $families = Dependents::orderBy('date_of_birth', 'desc')->where('employee_id', $employee_id)->get();

        $parentLink = 'Home Trip';
        $link = 'Home Trip Request';

        $employee_data = Employee::where('employee_id', $employee_id)->first();
        $employee_name = Employee::select('fullname')
            ->where('employee_id', $employee_id)
            ->first();
        $companies = Company::orderBy('contribution_level')->get();
        $locations = Location::orderBy('area')->get();
        $employees = Employee::orderBy('ktp')->get();

        $familyMembers = Dependents::where('employee_id', $employee_id)
            ->where('relation_type', '!=', 'employee')
            ->get();

        $employeeInHomeTrip = HomeTrip::where('employee_id', $employee_id)
            // ->where('quota', '>', 0)
            ->where('relation_type', '=', 'employee')
            ->whereNull('deleted_at')
            ->orderBy('period', 'desc')
            ->first();

        $hometripPeriod = '';
        $hometripPeriodRange = '';

        if ($employeeInHomeTrip) {
            $hometripPeriod = $employeeInHomeTrip->period ?? '';

            if (!empty($hometripPeriod)) {
                $hometripPeriodRange = $employeeInHomeTrip->period_range ?? $hometripPeriod . "/" . $hometripPeriod + 1;
            } else {
                $hometripPeriodRange = $employeeInHomeTrip->period_range ?? '';
            }
        }

        $transportHubs = TransportHub::where("is_active", true);

        if (in_array(strtolower($employee_data->group_company), [
            "downstream",
            "plantations",
            "kpn plantations"
        ])) {
            $transportHubs = $transportHubs->where("group_company", "Downstream");
        }

        $transportHubs = $transportHubs->pluck("name");

        return view('hcis.reimbursements.homeTrip.form.formHt', [
            'link' => $link,
            'parentLink' => $parentLink,
            'families' => $families,
            'familyMembers' => $familyMembers,
            'employeeInHomeTrip' => $employeeInHomeTrip,
            'companies' => $companies,
            'locations' => $locations,
            'employee_data' => $employee_data,
            'employees' => $employees,
            'employee_name' => $employee_name,
            'hometripPeriod' => $hometripPeriod,
            'hometripPeriodRange' => $hometripPeriodRange,
            "transport_hubs" => $transportHubs,
        ]);
    }

    public function homeTripCreate(Request $request)
    {
        $userId = Auth::id();
        $employee_id = Auth::user()->employee_id;

        $employee = Employee::where('employee_id', $employee_id)->first();
        if (!$employee) {
            return redirect()->back()
                ->with('error', "Employee not found")
                ->withInput();
        }

        $employeeName = $employee->fullname;
        $contribution_level_code = $employee->contribution_level_code;

        $deptHeadManager = $this->findDepartmentHead($employee);
        $managerL1 = $deptHeadManager->employee_id;
        $managerL2 = $deptHeadManager->manager_l1_id;

        $specialCaseApprovals = $this->specialCaseApproval($employee);
        if ($specialCaseApprovals) {
            $managerL1 = $specialCaseApprovals["l1"];
            $managerL2 = $specialCaseApprovals["l2"];
        }

        $isJobLevel = MatrixApproval::where('modul', 'businesstrip')
            ->where('group_company', 'like', '%' . $employee->group_company . '%')
            ->where('job_level', 'like', '%' . $employee->job_level . '%')
            ->get();

        $statusValue = $request->has('action_draft') ? 'Draft' : 'Pending L1';

        $totalQuotaExisting = HomeTrip::where('employee_id', $employee_id)
            ->orderBy('period', 'desc')
            ->first();

        $totalQuotaAvailable = $totalQuotaExisting?->quota ?? 0;

        $quotaNeeded = 0;
        foreach ($request->type_tkt as $type) {
            $quotaNeeded += ($type == 'Round Trip') ? 2 : 1;
        }

        if ($quotaNeeded > $totalQuotaAvailable) {
            return redirect()->back()
                ->with('error', "Total quota not enough. Needed: {$quotaNeeded}, Available: {$totalQuotaAvailable}")
                ->withInput();
        }

        $generatedNoTkt = $this->generateTicketNumber();
        $noTktList = [];
        $npTkt = [];
        $dariTkt = [];
        $keTkt = [];
        $tglBrktTkt = [];
        $jamBrktTkt = [];
        $tglPlgTkt = [];
        $jamPlgTkt = [];
        $tipeTkt = [];

        foreach ($request->np_tkt as $key => $selectedName) {
            if (empty($selectedName)) continue;

            $cleanName = trim($selectedName);

            $person = Employee::whereRaw('LOWER(fullname) = ?', [strtolower($cleanName)])->first();
            if (!$person) {
                $person = Dependents::where('employee_id', $employee_id)
                    ->whereRaw('LOWER(name) = ?', [strtolower($cleanName)])
                    ->first();
            }

            $gender = $person ? $person->gender : 'L';
            $phone = $person ? ($person->personal_mobile_number ?? $person->phone) : null;

            $tiket = new Tiket();
            $tiket->id = (string) Str::uuid();
            $tiket->no_tkt = $generatedNoTkt;
            $tiket->user_id = $userId;
            $tiket->manager_l1_id = $managerL1;
            $tiket->manager_l2_id = ($isJobLevel->count() == 1) ? '-' : $managerL2;
            $tiket->contribution_level_code = $contribution_level_code;
            $tiket->unit = $request->unit;
            $tiket->jk_tkt = $gender;
            $tiket->np_tkt = $selectedName;
            $tiket->noktp_tkt = $request->noktp_tkt[$key] ?? null;
            $tiket->tlp_tkt = $phone;
            $tiket->dari_tkt = $request->dari_tkt[$key] ?? null;
            $tiket->ke_tkt = $request->ke_tkt[$key] ?? null;
            $tiket->tgl_brkt_tkt = $request->tgl_brkt_tkt[$key] ?? null;
            $tiket->tgl_plg_tkt = $request->tgl_plg_tkt[$key] ?? null;
            $tiket->jam_brkt_tkt = $request->jam_brkt_tkt[$key] ?? null;
            $tiket->jam_plg_tkt = $request->jam_plg_tkt[$key] ?? null;
            $tiket->jenis_tkt = $request->jenis_tkt[$key] ?? null;
            $tiket->type_tkt = $request->type_tkt[$key] ?? null;
            $tiket->ket_tkt = $request->ket_tkt[$key] ?? null;
            $tiket->approval_status = $statusValue;
            $tiket->jns_dinas_tkt = 'Cuti';
            $tiket->tkt_only = 'Y';
            $tiket->no_sppd = '-';
            $tiket->period = $request->period;
            $tiket->period_range = $request->period_range;

            if (!empty($request->others_dari_tkt[$key])) {
                $tiket->dari_tkt = $request->others_dari_tkt[$key];
            }

            if (!empty($request->others_ke_tkt[$key])) {
                $tiket->ke_tkt = $request->others_ke_tkt[$key];
            }

            $tiket->save();

            $noTktList[] = $tiket->no_tkt;
            $npTkt[] = $selectedName;
            $dariTkt[] = $tiket->dari_tkt;
            $keTkt[] = $tiket->ke_tkt;
            $tipeTkt[] = $tiket->type_tkt;
            $tglBrktTkt[] = $tiket->tgl_brkt_tkt;
            $jamBrktTkt[] = $tiket->jam_brkt_tkt;
            $tglPlgTkt[] = $tiket->tgl_plg_tkt;
            $jamPlgTkt[] = $tiket->jam_plg_tkt;
        }

        if ($statusValue !== 'Draft') {
            $hometripPlan = HomeTrip::where('employee_id', $employee_id)
                ->orderBy('period', 'desc')
                ->whereNull('deleted_at')
                ->first();
            if ($hometripPlan) {
                $hometripPlan->quota -= $quotaNeeded;
                $hometripPlan->save();
            }

            $managerEmail = Employee::where('employee_id', $managerL1)->pluck('email')->first();
            $managerName = Employee::where('employee_id', $managerL1)->pluck('fullname')->first();

            if ($managerEmail) {
                try {
                    $imagePath = public_path('images/kop.jpg');
                    $base64Image = file_exists($imagePath) ? "data:image/png;base64," . base64_encode(file_get_contents($imagePath)) : null;

                    $details = [
                        'noTkt' => $noTktList,
                        'namaPenumpang' => $npTkt,
                        'dariTkt' => $dariTkt,
                        'keTkt' => $keTkt,
                        'tglBrktTkt' => $tglBrktTkt,
                        'jamBrktTkt' => $jamBrktTkt,
                        'approvalStatus' => $statusValue,
                        'tipeTkt' => $tipeTkt,
                        'tglPlgTkt' => $tglPlgTkt,
                        'jamPlgTkt' => $jamPlgTkt,
                        'managerName' => $managerName,
                        'employeeName' => $employeeName,
                        'base64Image' => $base64Image,
                        'textNotification' => "requesting a Home Trip and waiting for your Approval with the following details :",
                        'approvalLink' => route('approve.ticket', ['id' => urlencode($tiket->id), 'manager_id' => $managerL1, 'status' => 'Pending L2']),
                        'rejectionLink' => route('reject.ticket.link', ['id' => urlencode($tiket->id), 'manager_id' => $managerL1, 'status' => 'Rejected']),
                    ];

                    Mail::to($managerEmail)->bcc('dali.kewara@kpn-corp.com')->send(new HomeTripNotification($details));
                } catch (\Exception $e) {
                    Log::error('Email Create Home Trip error: ' . $e->getMessage());
                }
            }
        }

        return redirect()->route('home-trip')->with('success', 'The ticket request has been input successfully.');
    }

    public function homeTripFormUpdate($id)
    {
        $parentLink = 'Home Trip';
        $link = 'Edit Home Trip';

        $employee_id = Auth::user()->employee_id;
        $userId = Auth::user()->id;
        $currentYear = now()->year;

        $ticket = Tiket::findByRouteKey($id);
        $families = Dependents::orderBy('date_of_birth', 'desc')->where('employee_id', $employee_id)->get();

        $employee_data = Employee::where('employee_id', $employee_id)->first();
        $employee_name = Employee::select('fullname')
            ->where('employee_id', $employee_id)
            ->first();
        $companies = Company::orderBy('contribution_level')->get();
        $locations = Location::orderBy('area')->get();
        $employees = Employee::orderBy('ktp')->get();

        $familyMembers = HomeTrip::with('dependents')->where('employee_id', $employee_id)
            // ->where('period', $currentYear)
            // ->where('relation_type', '!=', 'employee')
            ->where('quota', '>', 0)
            ->first();
        // dd($familyMembers);
        $employeeInHomeTrip = HomeTrip::where('employee_id', $employee_id)
            // ->where('period', $currentYear)
            // ->where('quota', '>', 0)
            ->where('relation_type', '=', 'employee')
            ->whereNull('deleted_at')
            ->orderBy('period', 'desc')
            ->first();

        if (!$ticket) {
            return redirect()->route('ticket')->with('error', 'Ticket not found');
        }

        $tickets = Tiket::where('no_tkt', $ticket->no_tkt)->get();

        $transactions = $tickets;

        $ticketPeriod = '';
        $ticketPeriodRange = '';

        $ticketData = [];
        $ticketCount = $tickets->count();
        foreach ($tickets as $index => $ticket) {
            if (empty($ticketPeriod)) {
                $ticketPeriod = $ticket->period;
            }

            if (empty($ticketPeriodRange)) {
                $ticketPeriodRange = $ticket->period_range;
            }

            $ticketData[] = [
                'id' => $ticket->id,
                'noktp_tkt' => $ticket->noktp_tkt,
                'tlp_tkt' => $ticket->tlp_tkt,
                'jk_tkt' => $ticket->jk_tkt,
                'np_tkt' => $ticket->np_tkt,
                'dari_tkt' => $ticket->dari_tkt,
                'ke_tkt' => $ticket->ke_tkt,
                'tgl_brkt_tkt' => $ticket->tgl_brkt_tkt,
                'jam_brkt_tkt' => $ticket->jam_brkt_tkt,
                'jenis_tkt' => $ticket->jenis_tkt,
                'type_tkt' => $ticket->type_tkt,
                'tgl_plg_tkt' => $ticket->tgl_plg_tkt,
                'jam_plg_tkt' => $ticket->jam_plg_tkt,
                'ket_tkt' => $ticket->ket_tkt,
                'more_tkt' => ($index < $ticketCount - 1) ? 'Ya' : 'Tidak'
            ];
        }

        if (empty($ticketPeriod) || !$ticketPeriod) {
            if ($employeeInHomeTrip->period) {
                $ticketPeriod = $employeeInHomeTrip->period;
            } else {
                $ticketPeriod = '';
            }
        }

        if (empty($ticketPeriodRange) || !$ticketPeriodRange) {
            if (!empty($ticketPeriod)) {
                $ticketPeriodRange = $ticketPeriod . "/" . $ticketPeriod + 1;
            } else {
                $ticketPeriodRange = '';
            }
        }
        $transportHubs = TransportHub::where("is_active", true);

        if (in_array(strtolower($employee_data->group_company), [
            "downstream",
            "plantations",
            "kpn plantations"
        ])) {
            $transportHubs = $transportHubs->where("group_company", "Downstream");
        }

        $transportHubs = $transportHubs->pluck("name");

        // dd($AllMembers);
        return view('hcis.reimbursements.homeTrip.form.editFormHt', [
            'link' => $link,
            'parentLink' => $parentLink,
            'families' => $families,
            'familyMembers' => $familyMembers,
            'employeeInHomeTrip' => $employeeInHomeTrip,
            'companies' => $companies,
            'locations' => $locations,
            'employee_data' => $employee_data,
            'employees' => $employees,
            'employee_name' => $employee_name,
            'transactions' => $transactions,
            'ticketData' => $ticketData,
            'ticket' => $ticket,
            'ticketPeriod' => $ticketPeriod,
            'ticketPeriodRange' => $ticketPeriodRange,
            "transport_hubs" =>$transportHubs
        ]);
    }

    public function homeTripUpdate(Request $request, $id)
    {
        $userId = Auth::id();
        $employee_id = Auth::user()->employee_id;
        $employee = Employee::where('employee_id', $employee_id)->first();
        $employeeName = $employee->fullname;
        $currentYear = now()->year;

        $employee_data = Employee::where('id', $userId)->first();
        $contribution_level_code = Employee::where('id', $userId)->pluck('contribution_level_code')->first();

        $deptHeadManager = $this->findDepartmentHead($employee_data);

        $managerL1 = $deptHeadManager->employee_id;
        $managerL2 = $deptHeadManager->manager_l1_id;

        $specialCaseApprovals = $this->specialCaseApproval($employee_data);
        if ($specialCaseApprovals) {
            $managerL1 = $specialCaseApprovals["l1"];
            $managerL2 = $specialCaseApprovals["l2"];
        }

        $isJobLevel = MatrixApproval::where('modul', 'businesstrip')
            ->where('group_company', 'like', '%' . $employee->group_company . '%')
            ->where('job_level', 'like', '%' . $employee->job_level . '%')
            ->get();

        $npTkt = array_values($request->np_tkt);
        $selectedName = $npTkt[0] ?? null;

        $existingTickets = Tiket::where('id', $id)->get()->keyBy('id');
        $passengerRequests = [];
        foreach ($request->np_tkt as $key => $selectedName) {
            if (!isset($passengerRequests[$selectedName])) {
                $passengerRequests[$selectedName] = [
                    'tickets' => [],
                    'quota' => HomeTrip::where('employee_id', $employee_id)
                        ->orderByDesc('period')
                        ->limit(1)
                        ->pluck('quota')
                        ->first() ?? 0
                ];
            }
            $passengerRequests[$selectedName]['tickets'][] = $request->type_tkt[$key];
        }

        foreach ($passengerRequests as $passengerName => $data) {
            $quota = $data['quota'];
            $tickets = $data['tickets'];
            $quotaNeeded = 0;

            foreach ($tickets as $ticketType) {
                $quotaNeeded += ($ticketType == 'Round Trip') ? 2 : 1;
            }

            if ($quotaNeeded > $quota) {
                return redirect()->back()
                    ->with('error', "TThe trip requested for {$passengerName} exceeds the allocated quota")
                    ->withInput();
            }

            if (count($tickets) > 1) {
                foreach ($tickets as $ticketType) {
                    if ($ticketType == 'Round Trip') {
                        return redirect()->back()
                            ->with('error', "Round trip not allowed for {$passengerName} when requesting multiple tickets")
                            ->withInput();
                    }
                }
            }
        }

        if ($request->has('action_draft')) {
            $statusValue = 'Draft';
        } elseif ($request->has('action_submit')) {
            $statusValue = 'Pending L1';
        }

        $existingNoTkt = $existingTickets->first()->no_tkt ?? null;

        $noTktList = [];
        $npTkt = [];
        $dariTkt = [];
        $keTkt = [];
        $tglBrktTkt = [];
        $jamBrktTkt = [];
        $tglPlgTkt = [];
        $jamPlgTkt = [];
        $tipeTkt = [];

        foreach ($request->np_tkt as $key => $selectedName) {
            if (!empty($selectedName)) {
                if ($selectedName === $employeeName) {
                    $gender = $employee->gender;
                    $noTelp = $employee->personal_mobile_number;
                } else {
                    $dependent = Dependents::where('name', $selectedName)->first();
                    if ($dependent) {
                        $gender = $dependent->gender;
                        $noTelp = $dependent->phone;
                    } else {
                        $gender = null;
                        $noTelp = null;
                    }
                }

                $ticketData = [
                    'user_id' => Auth::id(),
                    'manager_l1_id' => $managerL1,
                    'manager_l2_id' => ($isJobLevel->count() == 1) ? '-' : $managerL2,
                    'contribution_level_code' => $contribution_level_code,
                    'unit' => $request->unit,
                    'noktp_tkt' => $request->noktp_tkt[$key] ?? null,
                    'dari_tkt' => $request->dari_tkt[$key] ?? null,
                    'ke_tkt' => $request->ke_tkt[$key] ?? null,
                    'tgl_brkt_tkt' => $request->tgl_brkt_tkt[$key] ?? null,
                    'jam_brkt_tkt' => $request->jam_brkt_tkt[$key] ?? null,
                    'jenis_tkt' => $request->jenis_tkt[$key] ?? null,
                    'type_tkt' => $request->type_tkt[$key] ?? null,
                    'tgl_plg_tkt' => $request->tgl_plg_tkt[$key] ?? null,
                    'jam_plg_tkt' => $request->jam_plg_tkt[$key] ?? null,
                    'ket_tkt' => $request->ket_tkt[$key] ?? null,
                    'jk_tkt' => $gender,
                    'np_tkt' => $request->np_tkt[$key] ?? null,
                    'tlp_tkt' => $noTelp,
                    'approval_status' => $statusValue,
                    'jns_dinas_tkt' => 'Cuti',
                    'tkt_only' => 'Y',
                    'no_sppd' => '-',
                    'period' => $request->period,
                    'period_range' => $request->period_range,
                ];

                if (!empty($request->others_dari_tkt[$key])) {
                    $ticketData['dari_tkt'] = $request->others_dari_tkt[$key];
                }

                if (!empty($request->others_ke_tkt[$key])) {
                    $ticketData['ke_tkt'] = $request->others_ke_tkt[$key];
                }

                if (isset($existingTickets[$selectedName])) {
                    $existingTicket = $existingTickets[$selectedName];
                    $ticketData['no_tkt'] = $existingTicket->no_tkt;
                    $existingTicket->update($ticketData);
                    $processedTicketIds[] = $existingTicket->id;
                } else {
                    $existingTicket = $existingTickets->first();
                    $ticketData['no_tkt'] = $existingTicket->no_tkt;
                    $newTiket = Tiket::create(array_merge($ticketData, [
                        'id' => (string) Str::uuid(),
                        'tkt_only' => 'Y',
                    ]));
                    $processedTicketIds[] = $newTiket->id;
                }

                $noTktList[] = $ticketData['no_tkt'];
                $npTkt[] = $ticketData['np_tkt'];
                $dariTkt[] = $ticketData['dari_tkt'];
                $keTkt[] = $ticketData['ke_tkt'];
                $tipeTkt[] = $ticketData['type_tkt'];
                $tglBrktTkt[] = $ticketData['tgl_brkt_tkt'];
                $jamBrktTkt[] = $ticketData['jam_brkt_tkt'];
                $tglPlgTkt[] = $ticketData['tgl_plg_tkt'];
                $jamPlgTkt[] = $ticketData['jam_plg_tkt'];
            }
        }

        Tiket::where('no_tkt', $existingNoTkt)
            ->whereNotIn('id', $processedTicketIds)
            ->delete();

        $ticketIdToUse = null;

        if (!empty($processedTicketIds)) {
            $ticketIdToUse = $processedTicketIds[0];
        } elseif (!empty($existingTickets)) {
            $ticketIdToUse = $existingTickets->first()->id;
        }

        if ($statusValue !== 'Draft') {
            $managerId = Employee::where('id', Auth::id())->pluck('manager_l1_id')->first();
            $managerEmail = "dali.kewara@kpn-corp.com";
            $managerName = Employee::where('employee_id', $managerId)->pluck('fullname')->first();
            $approvalLink = route('approve.ticket', [
                'id' => urlencode($ticketIdToUse),
                'manager_id' => $managerId,
                'status' => 'Pending L2'
            ]);

            $rejectionLink = route('reject.ticket.link', [
                'id' => urlencode($ticketIdToUse),
                'manager_id' => $managerId,
                'status' => 'Rejected'
            ]);

            $hometripPlan = HomeTrip::where('employee_id', $employee_id)
                ->orderBy('period', 'desc')
                ->whereNull('deleted_at')
                ->first();
            if ($hometripPlan) {
                $hometripPlan->quota -= $quotaNeeded;
                $hometripPlan->save();
            }

            if ($managerEmail) {
                try {
                    Mail::to($managerEmail)->bcc('dali.kewara@kpn-corp.com')->send(new HomeTripNotification([
                        'noTkt' => $noTktList,
                        'namaPenumpang' => $npTkt,
                        'dariTkt' => $dariTkt,
                        'keTkt' => $keTkt,
                        'tipeTkt' => $tipeTkt,
                        'tglBrktTkt' => $tglBrktTkt,
                        'jamBrktTkt' => $jamBrktTkt,
                        'tglPlgTkt' => $tglPlgTkt,
                        'jamPlgTkt' => $jamPlgTkt,
                        'approvalStatus' => $statusValue,
                        'managerName' => $managerName,
                        'approvalLink' => $approvalLink,
                        'rejectionLink' => $rejectionLink,
                    ]));
                } catch (\Exception $e) {
                    Log::error('Email Update Home Trip tidak terkirim: ' . $e->getMessage());
                }
            }
        }

        return redirect()->route('home-trip')->with('success', 'The ticket request has been updated successfully.');
    }

    public function homeTripDelete($id)
    {
        $ticket = Tiket::findByRouteKey($id);
        if (!$ticket) {
            return redirect()->back()->with("error", "Tiket not found.");
        }

        $ticketNpTkt = Tiket::where("no_tkt", $ticket->no_tkt)->pluck("np_tkt");
        $ticketEmployeeId = Employee::where("id", $ticket->user_id)
            ->pluck("employee_id")
            ->first();
        $currentYear = now()->year;
        $tiketYear = Carbon::parse($ticket->tgl_brkt_tkt)->year;

        if (
            $ticket->jns_dinas_tkt == "Cuti" &&
            ($ticket->approval_status == "Pending L1" || $ticket->approval_status == "Pending L2") &&
            $currentYear <= $tiketYear
        ) {
            $totalIncrement = 0;

            foreach ($ticketNpTkt as $name) {
                $ticketType = Tiket::where("user_id", $ticket->user_id)
                    ->where("no_tkt", $ticket->no_tkt)
                    ->where("tkt_only", "=", "Y")
                    ->where("np_tkt", $name)
                    ->value("type_tkt");

                if (!$ticketType) {
                    $ticketType = "One Way";
                }

                $incrementValue = $ticketType == "One Way" ? 1 : 2;
                $totalIncrement += $incrementValue;
            }

            $hometripPeriod = $tiketYear;

            if ($hometripPeriod > $currentYear) {
                $hometripPeriod = $currentYear;
            }

            $homeTrip = HomeTrip::where("employee_id", $ticketEmployeeId)
                ->where("period", $hometripPeriod)
                ->first();
            if ($homeTrip) {
                $homeTrip->increment("quota", $totalIncrement);
            }
        }

        Tiket::where('no_tkt', $ticket->no_tkt)->delete();

        return redirect()->route('home-trip')->with('success', 'Home Trip has been deleted');
    }

    private function generateTicketNumber()
    {
        $currentYear = date('Y');
        $currentMonth = date('n');
        $romanMonth = $this->getRomanMonth($currentMonth);

        $transactions = Tiket::whereYear('created_at', $currentYear)
            ->where('no_tkt', 'like', '%TKTC-HRD%')
            ->withTrashed()
            ->get();

        $lastNumber = 0;
        foreach ($transactions as $transaction) {
            if (preg_match('/(\d+)\/TKTC-HRD\/([IVX]+)\/\d{4}/', $transaction->no_tkt, $matches)) {
                $number = intval($matches[1]);
                if ($number > $lastNumber) {
                    $lastNumber = $number;
                }
            }
        }

        $newNumber = $lastNumber + 1;

        if ($newNumber < 1000) {
            $formattedNumber = str_pad($newNumber, 3, '0', STR_PAD_LEFT);
        } else {
            $formattedNumber = (string) $newNumber;
        }

        $newNoSppd = "$formattedNumber/TKTC-HRD/$romanMonth/$currentYear";

        return $newNoSppd;
    }

    public function getRomanMonth($month)
    {
        $romanMonths = [
            1 => 'I',
            2 => 'II',
            3 => 'III',
            4 => 'IV',
            5 => 'V',
            6 => 'VI',
            7 => 'VII',
            8 => 'VIII',
            9 => 'IX',
            10 => 'X',
            11 => 'XI',
            12 => 'XII'
        ];
        return $romanMonths[$month];
    }

    // ===================================================================
    // LEGACY - diganti oleh homeTripAdmin() + homeTripAdminData() di bawah.
    // Method ini dulu merender SELURUH karyawan hasil filter sekaligus lewat
    // foreach di blade, dan untuk tiap karyawan menjalankan tiga query lagi
    // (jumlah tanggungan, kuota tiket tahun berjalan, periode terakhir).
    // Baris tabel sekarang diambil per halaman lewat homeTripAdminData()
    // (DataTables server-side), dan ketiga nilai itu diambil sekali secara
    // dikelompokkan untuk baris di halaman itu saja.
    // Disimpan utuh sebagai pembanding.
    // ===================================================================
//    public function homeTripAdmin(Request $request)
//    {
//        $parentLink = 'Reimbursement';
//        $link = 'Home Trip';
//        $employee_id = Auth::user()->employee_id;
//        $userId = Auth::user()->id;
//
//        $userRole = auth()->user()->roles->first();
//        $roleRestriction = json_decode($userRole->restriction, true);
//        $restrictedWorkAreas = $roleRestriction['work_area_code'] ?? [];
//        $restrictedGroupCompanies = $roleRestriction['group_company'] ?? [];
//
//        if (!empty($restrictedWorkAreas)) {
//            $locations = Location::orderBy('area')->whereIn('work_area', $restrictedWorkAreas)->get();
//        } else {
//            $locations = Location::orderBy('area')->get();
//        }
//
//        $currentYear = date('Y');
//
//        $query = Employee::with(['employee', 'statusReqEmployee', 'statusSettEmployee']);
//
//        $ht_employee = collect();
//        $hasFilter = false;
//
//        if (request()->get('stat') == '') {
//        } else {
//            if ($request->has('stat') && $request->input('stat') !== '') {
//                $status = $request->input('stat');
//                $query->where('work_area_code', $status);
//                $hasFilter = true;
//            }
//        }
//
//        if (request()->get('customsearch') == '') {
//        } else {
//            if ($request->has('customsearch') && $request->input('customsearch') !== '') {
//                $customsearch = $request->input('customsearch');
//                if (!empty($restrictedWorkAreas)) {
//                    $query->where('fullname', 'LIKE', '%' . $customsearch . '%')
//                        ->where('work_area_code', $restrictedWorkAreas);
//                } else {
//                    $query->where('fullname', 'LIKE', '%' . $customsearch . '%');
//                }
//                $hasFilter = true;
//            }
//        }
//
//        if ($hasFilter) {
//            $ht_employee = $query->orderBy('created_at', 'desc')->where('homebase', '!=', '')->get();
//            foreach ($ht_employee as $ht_employees) {
//                $ht_employees->family_count = Dependents::where('employee_id', $ht_employees->employee_id)->count() + 1;
//
//                $ht_employees->ticket_count = HomeTrip::where('employee_id', $ht_employees->employee_id)
//                    ->where('period', $currentYear)
//                    ->sum('quota');
//
//                $latestPeriod = HomeTrip::where('employee_id', $ht_employees->employee_id)
//                    ->orderBy('period', 'desc')
//                    ->value('period');
//                $ht_employees->latest_period = $latestPeriod ? $latestPeriod : '-';
//            }
//        }
//
//        return view('hcis.reimbursements.homeTrip.admin.homeTripAdmin', compact(
//            'link',
//            'parentLink',
//            'ht_employee',
//            'locations',
//        ));
//    }
//

    /**
     * Halaman Home Trip (Admin).
     *
     * Sama seperti sebelumnya: selama filter belum diisi, tabelnya kosong.
     * Baris tabel tidak lagi dirender di sini, DataTables memintanya per
     * halaman ke homeTripAdminData(). Versi lama ada di atas (legacy).
     */
    public function homeTripAdmin(Request $request)
    {
        $parentLink = 'Reimbursement';
        $link = 'Home Trip';

        $locations = $this->homeTripAdminLocations();

        // Diisi oleh DataTables server-side.
        $ht_employee = collect();

        $isFilterApplied = $this->homeTripAdminFilterApplied($request);

        return view('hcis.reimbursements.homeTrip.admin.homeTripAdmin', compact(
            'link',
            'parentLink',
            'ht_employee',
            'locations',
            'isFilterApplied',
        ));
    }

    /**
     * Pilihan Unit Location, dibatasi work_area yang boleh dilihat role ini.
     */
    private function homeTripAdminLocations()
    {
        $userRole = auth()->user()->roles->first();
        $roleRestriction = json_decode($userRole->restriction, true);
        $restrictedWorkAreas = $roleRestriction['work_area_code'] ?? [];

        if (!empty($restrictedWorkAreas)) {
            return Location::orderBy('area')
                ->whereIn('work_area', $restrictedWorkAreas)
                ->get();
        }

        return Location::orderBy('area')->get();
    }

    /**
     * Tabel baru menampilkan data kalau Unit Location atau Employee Name
     * sudah diisi. Dipakai halaman dan endpoint DataTables-nya supaya
     * keduanya tidak pernah berbeda pendapat soal "sudah difilter atau belum".
     */
    private function homeTripAdminFilterApplied(Request $request): bool
    {
        $stat = $request->input('stat');
        $customsearch = $request->input('customsearch');

        // Versi lama: blade menyembunyikan semua baris kalau stat == '-'.
        if ($stat === '-') {
            return false;
        }

        return ($stat !== null && $stat !== '') ||
            ($customsearch !== null && $customsearch !== '');
    }

    /**
     * Query dasar daftar Home Trip Admin (builder, belum dieksekusi).
     */
    private function homeTripAdminQuery(Request $request)
    {
        $userRole = auth()->user()->roles->first();
        $roleRestriction = json_decode($userRole->restriction, true);
        $restrictedWorkAreas = $roleRestriction['work_area_code'] ?? [];

        $query = Employee::query()->where('homebase', '!=', '');

        $stat = $request->input('stat');
        if ($stat !== null && $stat !== '') {
            $query->where('work_area_code', $stat);
        }

        $customsearch = $request->input('customsearch');
        if ($customsearch !== null && $customsearch !== '') {
            $query->where('fullname', 'LIKE', '%' . $customsearch . '%');

            // Versi lama menulis where('work_area_code', $restrictedWorkAreas)
            // dengan $restrictedWorkAreas berupa ARRAY, yang membuat PDO
            // gagal mem-bind nilainya. Jadi pencarian nama oleh role yang
            // punya pembatasan work area sebenarnya error, bukan menyaring.
            // Di sini dipakai whereIn, sesuai maksud aslinya.
            if (!empty($restrictedWorkAreas)) {
                $query->whereIn('work_area_code', $restrictedWorkAreas);
            }
        }

        return $query;
    }

    /**
     * Sumber data DataTables server-side untuk halaman Home Trip (Admin).
     *
     * family_count / latest_period / ticket_count dulu dihitung satu query
     * per baris di dalam foreach (3 query x jumlah karyawan hasil filter).
     * Sekarang ketiganya diambil sekali secara dikelompokkan, hanya untuk
     * baris yang ada di halaman ini.
     */
    public function homeTripAdminData(Request $request)
    {
        $draw = (int) $request->input('draw', 0);

        if (!$this->homeTripAdminFilterApplied($request)) {
            return response()->json([
                'draw' => $draw,
                'recordsTotal' => 0,
                'recordsFiltered' => 0,
                'data' => [],
            ]);
        }

        $query = $this->homeTripAdminQuery($request);

        $recordsTotal = (clone $query)->count();

        $search = trim((string) $request->input('search.value', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                foreach (['ktp', 'employee_id', 'fullname'] as $column) {
                    $q->orWhere($column, 'LIKE', '%' . $search . '%');
                }
            });
        }

        $recordsFiltered = $search === '' ? $recordsTotal : (clone $query)->count();

        // Kolom 0 (No), 5 (Family Count), 6 (Period), 7 (Ticket Count) dan
        // 8 (Detail Plafond) dihitung di luar SQL, jadi tidak bisa diurutkan.
        $sortable = [
            1 => 'ktp',
            2 => 'employee_id',
            3 => 'fullname',
            4 => 'date_of_joining',
        ];

        $orderColumn = (int) $request->input('order.0.column', -1);
        $orderDir = strtolower($request->input('order.0.dir', 'asc')) === 'desc' ? 'desc' : 'asc';

        if (isset($sortable[$orderColumn])) {
            $query->orderBy($sortable[$orderColumn], $orderDir);
        } else {
            // Urutan bawaan versi lama.
            $query->orderBy('created_at', 'desc');
        }

        // Tiebreaker wajib: tanpa ini urutan baris dengan nilai sama tidak
        // stabil antar halaman, sehingga baris bisa terlewat atau dobel.
        $query->orderBy('id');

        $start = max(0, (int) $request->input('start', 0));
        $length = (int) $request->input('length', 10);

        if ($length > 0) {
            $query->offset($start)->limit($length);
        }

        $employees = $query->get();
        $employeeIds = $employees->pluck('employee_id')->filter()->unique();

        $currentYear = date('Y');

        $familyCounts = Dependents::whereIn('employee_id', $employeeIds)
            ->selectRaw('employee_id, COUNT(*) as total')
            ->groupBy('employee_id')
            ->pluck('total', 'employee_id');

        $ticketCounts = HomeTrip::whereIn('employee_id', $employeeIds)
            ->where('period', $currentYear)
            ->selectRaw('employee_id, SUM(quota) as total')
            ->groupBy('employee_id')
            ->pluck('total', 'employee_id');

        $latestPeriods = HomeTrip::whereIn('employee_id', $employeeIds)
            ->selectRaw('employee_id, MAX(period) as latest')
            ->groupBy('employee_id')
            ->pluck('latest', 'employee_id');

        $data = [];
        foreach ($employees as $i => $employee) {
            $id = $employee->employee_id;

            $data[] = [
                (string) ($start + $i + 1),
                e($employee->ktp),
                e($id),
                e($employee->fullname),
                e($employee->date_of_joining),
                // Versi lama: jumlah tanggungan + 1 (karyawannya sendiri).
                (string) (($familyCounts[$id] ?? 0) + 1),
                e($latestPeriods[$id] ?? '-'),
                (string) ($ticketCounts[$id] ?? 0),
                '<a href="' . e(route('home-trip.detail', encrypt($id))) .
                    '" class="btn btn-outline-warning" title="Edit">' .
                    '<i class="ri-edit-box-line"></i></a>',
            ];
        }

        return response()->json([
            'draw' => $draw,
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }
    public function homeTripAdminDetail(Request $request, $key)
    {
        $parentLink = 'Reimbursement';
        $link = 'Home Trip';
        $userId = Auth::user()->id;

        $employee_id = decrypt($key);
        $fullname = Employee::where('employee_id', $employee_id)->pluck('fullname')->first();
        $user_id = Employee::where('employee_id', $employee_id)->pluck('id')->first();
        $family = Dependents::orderBy('date_of_birth', 'asc')->where('employee_id', $employee_id)->get();

        $query = Tiket::where('user_id', $user_id)->orderBy('created_at', 'desc');

        $yearNow = Carbon::now()->year;
        $yearStart = $yearNow - 2;

        $plafonds = HomeTrip::where('employee_id', $employee_id)
            ->whereBetween('period', [$yearStart, $yearNow])
            ->orderBy('name')
            ->orderBy('period')
            ->get();

        $plafonds = $plafonds->groupBy('period');

        $latestTicketIds = Tiket::selectRaw('MAX(id) as id')
            ->where('user_id', $user_id)
            ->groupBy('no_tkt')
            ->pluck('id');

        $transactions = Tiket::whereIn('id', $latestTicketIds)
            ->where('jns_dinas_tkt', '=', 'Cuti')
            ->orderBy('created_at', 'desc')
            ->select('id', 'no_tkt', 'np_tkt', 'type_tkt', 'jenis_tkt', 'dari_tkt', 'ke_tkt', 'approval_status', 'jns_dinas_tkt', 'user_id', 'no_sppd')
            ->get();

        $tickets = Tiket::where('user_id', $user_id)
            ->orderBy('created_at', 'desc')
            ->get();
        $tiketIds = $tickets->pluck('id');

        $ticketApprovals = TiketApproval::whereIn('tkt_id', $tiketIds)
            ->where(function ($query) {
                $query->where('approval_status', 'Rejected');
            })
            ->get();

        $ticketApprovals = $ticketApprovals->keyBy('tkt_id');
        $employeeName = Employee::pluck('fullname', 'employee_id');

        $managerL1Names = 'Unknown';
        $managerL2Names = 'Unknown';

        $employeeIds = $tickets->pluck('user_id')->unique();
        foreach ($transactions as $transaction) {
            $employee = Employee::find($transaction->user_id);
            if ($employee) {
                $managerL1Id = $employee->manager_l1_id;
                $managerL2Id = $employee->manager_l2_id;

                $managerL1 = Employee::where('employee_id', $managerL1Id)->first();
                $managerL2 = Employee::where('employee_id', $managerL2Id)->first();

                $managerL1Names = $managerL1 ? $managerL1->fullname : 'Unknown';
                $managerL2Names = $managerL2 ? $managerL2->fullname : 'Unknown';
            }
        }

        $ticket = $tickets->groupBy('no_tkt');

        $ticketCounts = $tickets->groupBy('no_tkt')->mapWithKeys(function ($group, $key) {
            return [$key => ['total' => $group->count()]];
        });

        $dependents_fam = Dependents::where('employee_id', $employee_id)->get();
        $periods = HomeTrip::where('employee_id', $employee_id)->orderBy('period', 'desc')->pluck('period')->unique();

        $formatted_data = $periods->mapWithKeys(function ($period) use ($employee_id, $dependents_fam) {
            $data = ['employee' => HomeTrip::where('employee_id', $employee_id)->where('period', $period)->where('relation_type', 'Employee')->value('quota') ?? '-'];

            foreach ($dependents_fam as $dependent) {
                $data[$dependent->name] = HomeTrip::where('employee_id', $employee_id)
                    ->where('period', $period)
                    ->where('name', $dependent->name)
                    ->value('quota') ?? '-';
            }

            return [$period => $data];
        })->toArray();

        $currentYear = date('Y');
        $employees_cast = Employee::where('employee_id', $employee_id)->where('homebase', '!=', '')->get();

        foreach ($employees_cast as $employee) {
            $joiningDate = date_create($employee->date_of_joining);
            $monthDay = $joiningDate->format('m-d');
            $eligibleYear = (int) $joiningDate->format('Y') + 1;

            if ($eligibleYear <= $currentYear) {
                $dependents = Dependents::where('employee_id', $employee->employee_id)->get();
                $totalFamilyMembers = $dependents->count() + 1;

                $quota = $totalFamilyMembers * 2;

                $existingHomeTrip = HomeTrip::where('employee_id', $employee->employee_id)
                    ->where('period', $currentYear)
                    ->where('relation_type', 'Employee')
                    ->first();

                if (!$existingHomeTrip) {
                    $homeTrip = new HomeTrip();
                    $homeTrip->id = Str::uuid();
                    $homeTrip->employee_id = $employee->employee_id;
                    $homeTrip->name = $employee->fullname;
                    $homeTrip->relation_type = 'Employee';
                    $homeTrip->quota = $quota;
                    $homeTrip->last_generate = $currentYear . '-' . $monthDay;
                    $homeTrip->period = $currentYear;
                    $homeTrip->created_by = $userId;
                    $homeTrip->save();

                    session()->flash('refresh', true);
                }
            }
        }

        return view('hcis.reimbursements.homeTrip.admin.homeTripDetailAdmin', compact(
            'parentLink',
            'link',
            'family',
            'transactions',
            'tickets',
            'ticket',
            'ticketApprovals',
            'employeeName',
            'ticketCounts',
            'managerL1Names',
            'managerL2Names',
            'dependents_fam',
            'employee_id',
            'formatted_data',
            'fullname',
            'plafonds',
        ));
    }

    public function homeTripGetEligiblePeriods() {
        $now = Carbon::now();
        $lastYear = $now->year - 1;
        $currentYear = $now->year;
        $nextYear = $now->year + 1;

        return response()->json([
            "status" => true,
            "message" => "Ok",
            "data" => [
                $lastYear,
                $currentYear,
                $nextYear
            ]
        ], 200);
    }

    public function homeTripGetEligibleEmployees($period) {
        $userRole = auth()->user()->roles->first();
        $roleRestriction = json_decode($userRole->restriction, true);
        $restrictedWorkAreas = $roleRestriction['work_area_code'] ?? [];
        $restrictedGroupCompanies = $roleRestriction['group_company'] ?? [];

        $employeeQuery = Employee::whereNull("deleted_at")->orderBy("fullname", "asc");

        if (!empty($restrictedWorkAreas)) {
            $employeeQuery = $employeeQuery->whereIn("work_area_code", $restrictedWorkAreas);
        }

        if (!empty($restrictedGroupCompanies)) {
            $employeeQuery = $employeeQuery->whereIn("group_company", $restrictedGroupCompanies);
        }

        $employees = $employeeQuery->get();

        $rows = [];

        foreach($employees as $employee) {
            $isValid = true;
            $errorMessage = $this->validateEmployeeEligible($employee, $period);

            if (!empty($errorMessage)) {
                $isValid = false;
            }

            $rows[] = [
                "employee_id" => $employee->employee_id,
                "employee_name" => $employee->fullname,
                "is_valid" => $isValid,
                "error_message" => $errorMessage
            ];
        }

        return response()->json([
            "status" => true,
            "message" => "Ok",
            "data" => $rows
        ], 200);
    }

    public function homeTripPlafondAdd(Request $req) {
        $now = Carbon::now();
        $currentYear = $now->year;
        $formattedCurrentDate = $now->format('Y-m-d');
        $actorID = $req->actor_id ?: null;
        $employeeID = $req->employee_id ?: null;
        $period = $req->period ?: $currentYear;
        $periodNextYear = $period + 1;
        $periodRange = $period . "/" . $periodNextYear;
        $quota = $req->quota ?: 0;

        if (!$actorID) {
            return response()->json([
                "status" => false,
                "message" => "Actor ID can't be empty!"
            ], 400);
        }
        if (!$employeeID) {
            return response()->json([
                "status" => false,
                "message" => "Employee ID can't be empty!"
            ], 400);
        }

        $actor = Employee::where("id", $actorID)->first();
        if (!$actor) {
            return response()->json([
                "status" => false,
                "message" => "Actor not found!"
            ], 422);
        }

        $employee = Employee::where("employee_id", $employeeID)->first();
        if (!$employee) {
            return response()->json([
                "status" => false,
                "message" => "Employee not found!"
            ], 422);
        }

        $existingHomeTripPlan = HomeTrip::where('employee_id', $employee->employee_id)
            ->where('period', $period)
            ->where('relation_type', 'Employee')
            ->whereNull("deleted_at")
            ->first();
        if ($existingHomeTripPlan) {
            return response()->json([
                "status" => false,
                "message" => "Hometrip plafond for this period (" . $period . ") already exist!"
            ], 422);
        }

        $hometripPlanID = Str::uuid();

        HomeTrip::create([
            'id ' => $hometripPlanID,
            'employee_id' => $employee->employee_id,
            'name' => $employee->fullname,
            'relation_type' => 'Employee',
            'quota' => $quota,
            'last_generate' => $formattedCurrentDate,
            'period' => $period,
            'created_by' => $actorID,
            "period_range" => $periodRange
        ]);

        HomeTripPlanHistory::create([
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

        return response()->json([
            "status" => true,
            "message" => "Plafond successfully added"
        ], 200);
    }

    public function homeTripPlafondUpdate(Request $req) {
        $now = Carbon::now();
        $currentYear = $now->year;
        $actorID = $req->actor_id ?: null;
        $employeeID = $req->employee_id ?: null;
        $period = $req->period ?: $currentYear;
        $quota = $req->quota ?: 0;

        if (!$actorID) {
            return response()->json([
                "status" => false,
                "message" => "Admin ID can't be empty!"
            ], 400);
        }
        if (!$employeeID) {
            return response()->json([
                "status" => false,
                "message" => "Employee ID can't be empty!"
            ], 400);
        }

        $actor = Employee::where("id", $actorID)->first();
        if (!$actor) {
            return response()->json([
                "status" => false,
                "message" => "Admin not found!"
            ], 422);
        }

        $employee = Employee::where("employee_id", $employeeID)->first();
        if (!$employee) {
            return response()->json([
                "status" => false,
                "message" => "Employee not found!"
            ], 422);
        }

        $existingHomeTripPlan = HomeTrip::where('employee_id', $employee->employee_id)
            ->where("period", $period)
            ->where('relation_type', 'Employee')
            ->whereNull("deleted_at")
            ->first();
        if (!$existingHomeTripPlan) {
            return response()->json([
                "status" => false,
                "message" => "Hometrip plafond doesn't exist!"
            ], 422);
        }

        if ($existingHomeTripPlan->employee_id != $employee->employee_id) {
            return response()->json([
                "status" => false,
                "message" => "Hometrip employee doesn't match!"
            ], 422);
        }

        $employeeIDBefore = $existingHomeTripPlan->employee_id;
        $nameBefore = $existingHomeTripPlan->name;
        $relationTypeBefore = $existingHomeTripPlan->relation_type;
        $quotaBefore = $existingHomeTripPlan->quota;
        $periodBefore = $existingHomeTripPlan->period;
        $lastGenerateBefore = $existingHomeTripPlan->last_generate;
        $periodRangeBefore = $existingHomeTripPlan->period_range;

        $existingHomeTripPlan->quota = $quota;

        $existingHomeTripPlan->save();

        HomeTripPlanHistory::create([
            'uuid' => Str::uuid(),
            'ht_plan_id' => $existingHomeTripPlan->id,
            'employee_id_before' => $employeeIDBefore,
            'employee_id_after' => $existingHomeTripPlan->employee_id,
            'name_before' => $nameBefore,
            'name_after' => $existingHomeTripPlan->name,
            'relation_type_before' => $relationTypeBefore,
            'relation_type_after' => $existingHomeTripPlan->relation_type,
            'quota_before' => $quotaBefore,
            'quota_after' => $existingHomeTripPlan->quota,
            'period_before' => $periodBefore,
            'period_after' => $existingHomeTripPlan->period,
            'last_generate_before' => $lastGenerateBefore,
            'last_generate_after' => $existingHomeTripPlan->last_generate,
            'period_range_before' => $periodRangeBefore,
            'period_range_after' => $existingHomeTripPlan->period_range,
            'created_by' => $actorID,
        ]);

        return response()->json([
            "status" => true,
            "message" => "Plafond successfully adjusted"
        ], 200);
    }

    public function homeTripPlafondImport(Request $req) {
        $validator = Validator::make($req->all(), [
            "file" => "required|mimes:xlsx,xls",
            "attachment" => "nullable|mimes:pdf|max:3072",
        ]);

        if ($validator->fails()) {
            return response()->json([
                "status" => false,
                "message" => "Invalid file",
                "errors" => $validator->errors(),
            ], 400);
        }

        try {
            $import = new ImportHometripPlafond();

            Excel::import($import, $req->file("file"));

            $failedRows = $import->afterImport();

            $import->afterImport();

            if (!empty($failedRows)) {
                $filePath = "failed_imports/failed_import_hometrip_" . time() . ".xlsx";

                Excel::store(new ImportHometripPlafondFailedExport($failedRows), $filePath, "public");

                session()->put(
                    "failed_import_path",
                    asset("storage/" . $filePath),
                );

                return response()->json([
                    "status" => true,
                    "message" => "Transaction successfully added from Excel, but some of them failed."
                ], 200);
            } else {
                return response()->json([
                    "status" => true,
                    "message" => "Transaction successfully added from Excel."
                ], 200);
            }
        } catch (\App\Exceptions\ImportDataInvalidException $e) {
            return response()->json([
                "status" => false,
                "message" => "Import error: " . $e->getMessage(),
            ], 500);
        } catch (\Exception $e) {
            return response()->json([
                "status" => false,
                "message" => "An error occurred during import. Please check the file format.",
                "error" => $e->getMessage()
            ], 500);
        }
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
            return "The employee Benefit In Kind - Home Trip is not eligible";
        }

        if (empty($employee->homebase) || !$employee->homebase) {
            return "The employee homebase is empty";
        }

        if ($joiningDateEligibleYear <= $period && $dateNow >= $eligibleDateThisYear ) {
            return "";
        }

        return "This employee is not eligible for hometrip at this period";
    }

    private function specialCaseApproval($employee) {
        if (!$employee) {
            return false;
        }

        if ($employee->employee_id == "01126010017") {
            return [
                "l1" => "01126010012",
                "l2" => "-",
                "l3" => "-",
                "l4" => "-",
                "l5" => "-",
                "l6" => "-",
                "l7" => "-",
            ];
        } else if ($employee->employee_id == "01116020002") {
            return [
                "l1" => "01126010012",
                "l2" => "-",
                "l3" => "-",
                "l4" => "-",
                "l5" => "-",
                "l6" => "-",
                "l7" => "-",
            ];
        } else if ($employee->employee_id == "01112040001") {
            return [
                "l1" => "01126010012",
                "l2" => "-",
                "l3" => "-",
                "l4" => "-",
                "l5" => "-",
                "l6" => "-",
                "l7" => "-",
            ];
        } else if ($employee->employee_id == "02114020045") {
            return [
                "l1" => "01113090005",
                "l2" => "01123090014",
            ];
        } else if ($employee->employee_id == "01118120004") {
            return [
                "l1" => "03125040086",
                "l2" => "-",
                "l3" => "-",
                "l4" => "-",
                "l5" => "-",
                "l6" => "-",
                "l7" => "-",
            ];
        } else if ($employee->employee_id == "01110100001") {
            return [
                "l1" => "03125040086",
                "l2" => "-",
                "l3" => "-",
                "l4" => "-",
                "l5" => "-",
                "l6" => "-",
                "l7" => "-",
            ];
        } else if ($employee->employee_id == "03126010125") {
            return [
                "l1" => "03125040086",
                "l2" => "-",
                "l3" => "-",
                "l4" => "-",
                "l5" => "-",
                "l6" => "-",
                "l7" => "-",
            ];
        }

        return false;
    }
}
