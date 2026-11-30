<?php

namespace App\Http\Controllers;

use App\Models\BenefitClaim;
use App\Models\BoardMember;
use App\Models\Complaint;
use App\Models\FundOperator;
use App\Models\Investment;
use App\Models\Lawsuit;
use App\Models\Loan;
use App\Models\MeetingMinute;
use App\Models\Member;

class LegalRegisterController extends Controller
{
    public function index()
    {
        // إحصائيات حية للسجلات القانونية المعتمدة (LEG-01)
        $stats = [
            'members_count' => Member::count(),
            'meeting_minutes_count' => MeetingMinute::count(),
            'investments_count' => Investment::count(),
            'claims_count' => BenefitClaim::count(),
            'active_loans_count' => Loan::where('status', 'active')->count(),
            'complaints_count' => Complaint::count(),
            'lawsuits_count' => Lawsuit::count(),
            'active_lawsuits_count' => Lawsuit::where('status', 'active')->count(),
            'board_members_count' => BoardMember::count(),
            'fund_operators_count' => FundOperator::count(),
        ];

        return view('legal_registers.index', compact('stats'));
    }
}
