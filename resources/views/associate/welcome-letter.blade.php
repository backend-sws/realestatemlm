@php
    $companyName = $settings?->company_name ?? config('app.name');
    $officeAddress = $settings?->office_address ?? '';
    $supportPhone = $settings?->support_phone ?? '';
    $supportEmail = $settings?->support_email ?? '';
    $memberAddress = collect([
        $associate->address,
        $associate->landmark,
        $associate->city,
        $associate->district,
        $associate->state,
        $associate->pincode,
    ])->filter()->implode(', ');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome Letter - {{ $associate->associate_code }}</title>
    <style>
        body {
            font-family: Arial, Helvetica, sans-serif;
            background: #f8fafc;
            color: #111827;
            margin: 0;
            padding: 28px 16px;
        }
        .letter-container {
            max-width: 820px;
            margin: 0 auto;
            background: #ffffff;
            padding: 36px 44px;
            border: 1px solid #cbd5e1;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.06);
        }
        .header-row {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 32px;
            padding-bottom: 12px;
            border-bottom: 1.5px solid #111827;
        }
        .brand-logo img {
            max-height: 76px;
            max-width: 240px;
            width: auto;
            height: auto;
            object-fit: contain;
            display: block;
        }
        .brand-title-fallback {
            font-size: 22px;
            font-weight: 800;
            color: #034F2F;
        }
        .office-meta {
            font-size: 12px;
            line-height: 1.55;
            color: #111827;
            text-align: left;
            max-width: 360px;
        }
        .office-meta strong {
            font-size: 13.5px;
            display: block;
            margin-bottom: 2px;
        }
        .letter-heading {
            text-align: center;
            font-size: 14px;
            font-weight: 800;
            text-decoration: underline;
            letter-spacing: 0.04em;
            margin: 12px 0 16px;
        }
        table.member-meta {
            border-collapse: collapse;
            font-size: 12px;
            margin-bottom: 18px;
        }
        table.member-meta td {
            padding: 3px 8px 3px 0;
            vertical-align: top;
        }
        table.member-meta td.label {
            width: 96px;
            color: #334155;
        }
        table.member-meta td.val {
            font-weight: 700;
            color: #0f172a;
        }
        .salutation {
            font-size: 13px;
            margin-bottom: 14px;
        }
        .body-text {
            font-size: 12.5px;
            line-height: 1.75;
            color: #1e293b;
            text-align: justify;
        }
        .body-text p {
            margin: 0 0 14px;
        }
        .signature-row {
            margin-top: 32px;
            display: flex;
            justify-content: flex-end;
            text-align: right;
            font-size: 12.5px;
            line-height: 1.6;
        }
        .signatory-line {
            margin-top: 42px;
            font-weight: 600;
            color: #1e293b;
        }
        .actions-bar {
            margin-top: 26px;
            display: flex;
            justify-content: center;
            gap: 12px;
        }
        .btn-print {
            padding: 6px 24px;
            font-size: 13px;
            font-weight: 700;
            background: #f1f5f9;
            border: 1px solid #64748b;
            border-radius: 4px;
            cursor: pointer;
            color: #0f172a;
        }
        .btn-back {
            padding: 6px 18px;
            font-size: 13px;
            font-weight: 600;
            background: #034F2F;
            border: 1px solid #034F2F;
            border-radius: 4px;
            color: #ffffff;
            text-decoration: none;
        }
        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .letter-container {
                border: none;
                box-shadow: none;
                padding: 0;
            }
            .actions-bar {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <div class="letter-container">
        <div class="header-row">
            <div class="brand-logo">
                @if ($settings?->logo_path)
                    <img src="{{ route('brand.asset', ['type' => 'logo']) }}" alt="{{ $companyName }} Logo">
                @else
                    <div class="brand-title-fallback">{{ $companyName }}</div>
                @endif
            </div>
            <div class="office-meta">
                <strong>{{ $companyName }}</strong>
                @if ($officeAddress !== '')
                    <div>{!! nl2br(e($officeAddress)) !!}</div>
                @endif
                @if ($supportPhone !== '' || $supportEmail !== '')
                    <div>{{ collect([$supportPhone, $supportEmail])->filter()->implode(' | ') }}</div>
                @endif
            </div>
        </div>

        <div class="letter-heading">WELCOME LETTER</div>

        <table class="member-meta">
            <tr>
                <td class="label">Member ID</td>
                <td class="val">: {{ $associate->associate_code }}</td>
            </tr>
            <tr>
                <td class="label">Name</td>
                <td class="val">: {{ strtoupper((string) $user->name) }}</td>
            </tr>
            <tr>
                <td class="label">Address</td>
                <td class="val">: {{ $memberAddress !== '' ? strtoupper($memberAddress) : '—' }}</td>
            </tr>
            <tr>
                <td class="label">Contact no</td>
                <td class="val">: {{ $user->mobile }}</td>
            </tr>
        </table>

        <div class="salutation">Dear <strong>{{ $user->name }}</strong>,</div>

        <div class="body-text">
            <p>
                Our constant concern for the betterment of network marketing in this country has given us a common platform to join hands and lift the network marketing and the networkers along with it to new heights, which I believe is overdue! As per information, perhaps, India is one of the largest consumer markets in the world. It is the best country for networking concept provided it should suit the Indian values, presented to them in Indian manner and the business plan should cater to the requirements of the leaders, networkers and consumers.
            </p>
            <p>
                Every human being on this planet has dreams. He does every bit to fulfill those dreams. Is there any human who does not like living in luxuries and getting self-recognition? But, self-recognition and the best of finance demand the best of hard work, which in turn depends upon opportunity available. <strong>{{ $companyName }}</strong> aims to fulfill every Indian's dreams. We can convert our dream into reality by making <strong>{{ $companyName }}</strong> as one of the best network marketing companies, which will produce the maximum successful winners in India with complete freedom of health and wealth.
            </p>
            <p>
                I bring this amazing opportunity to you and invite one and all to the wonderful family of <strong>{{ $companyName }}</strong> to join the breathtaking journey forthwith.
            </p>
        </div>

        <div class="signature-row">
            <div>
                <div>For and on behalf of</div>
                <div><strong>{{ $companyName }}</strong></div>
                <div class="signatory-line">Authorized Signatory</div>
            </div>
        </div>

        <div class="actions-bar">
            <button type="button" class="btn-print" onclick="window.print()">PRINT</button>
            <a href="{{ route('associate.dashboard') }}" class="btn-back">Back to Dashboard</a>
        </div>
    </div>
</body>
</html>
