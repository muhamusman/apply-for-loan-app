@component('mail::message')
# High risk application

A new high-risk loan application was received. Details:

- Name: {{ $application->first_name }} {{ $application->last_name }}
- Email: {{ $application->email }}
- Phone: {{ $application->phone }}
- Employment: {{ $application->employment_type }}
- Monthly income: {{ $application->monthly_income }}
- Loan amount: {{ $application->loan_amount }}

@component('mail::button', ['url' => config('app.url') . '/admin/applications'])
Open dashboard
@endcomponent

Thanks,
{{ config('app.name') }}
@endcomponent
