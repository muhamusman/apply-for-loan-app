<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Mail\HighRiskAlert;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ApplicationController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:50',
            'loan_amount' => 'required|integer|min:0',
            'employment_type' => 'required|in:salaried,self-employed',
            'monthly_income' => 'required|integer|min:0',
            'consent' => 'required|accepted',
        ]);

        $riskReasons = [];

        // Benchmark from example: (50000 - 25000) / 50000 = 50%
        // Mark as high risk when incoming loan-income gap exceeds this benchmark.
        $referenceLoan = 50000;
        $referenceIncome = 25000;
        $referenceGapPercent = (($referenceLoan - $referenceIncome) / $referenceLoan) * 100;
        $incomingGapPercent = $data['loan_amount'] > 0
            ? (($data['loan_amount'] - $data['monthly_income']) / $data['loan_amount']) * 100
            : 0;

        if ($incomingGapPercent > $referenceGapPercent) {
            $riskReasons[] = 'Loan-income gap exceeds the 50% benchmark risk threshold.';
        }

        if ($data['employment_type'] === 'self-employed') {
            $riskReasons[] = 'Applicant is self-employed.';
        }

        $data['risk_flag'] = !empty($riskReasons);
        $data['notes'] = empty($riskReasons) ? null : implode(' ', $riskReasons);

        $application = Application::create($data);

        if ($application->risk_flag) {
            Mail::to(config('mail.admin_address', config('mail.from.address')))
                ->send(new HighRiskAlert($application));
        }

        return response()->json(['success' => true, 'data' => $application], 201);
    }

    public function index(Request $request)
    {
        $q = Application::query();

        if ($search = $request->query('search')) {
            $q->where(function ($w) use ($search) {
                $w->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $employmentType = $request->query('employment_type');
        if (!empty($employmentType)) {
            $q->where('employment_type', $employmentType);
        }

        if ($request->has('high_risk')) {
            $q->where('risk_flag', $request->boolean('high_risk'));
        }

        $perPage = min(100, max(1, (int)$request->query('per_page', 20)));
        $data = $q->orderBy('created_at', 'desc')->paginate($perPage);

        return response()->json($data);
    }
}
